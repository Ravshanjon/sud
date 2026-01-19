<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\Table;
use ZipArchive;
use App\Models\{Parents, Family};

class OCRFamilyService
{
    protected static function normalizeRelation(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        // Kirill variantlarni tekislash
        $map = [
            'ў' => 'у',
            'қ' => 'к',
            'ғ' => 'г',
            'ҳ' => 'х',
            'ё' => 'е',
            'й' => 'и',
        ];
        $text = strtr($text, $map);

        // tire va belgilar
        $text = str_replace(['-', '–', '—'], ' ', $text);
        $text = preg_replace('/[^\p{L}\s]/u', '', $text);

        // egalik qo‘shimchalari (MUHIM!)
        $text = preg_replace('/(сингилиси|синглиси|опаси|акаси|укаси|отаси|онаси|и|си)$/u', '', $text);

        // bo‘shliqlar
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }
    public static function extractFromDocx(string $relativePath, ?string $judgeId = null): array
    {
        // ✅ Faylning ABS yo'lini diskdan oling
        $fullPath = Storage::disk('public')->path($relativePath);

        if (! is_file($fullPath)) {
            logger()->error("❌ Fayl topilmadi: $fullPath");
            return ['error' => 'Fayl topilmadi'];
        }

        // ✅ DOC/DOCX tekshirish
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if ($ext === 'doc') {
            // Agar konvert qila olmasangiz – shu yerda xato qaytaring:
            // return ['error' => '.doc fayl qo‘llab-quvvatlanmaydi, .docx yuboring'];
            $converted = self::convertDocToDocx($fullPath);
            if (! $converted || ! is_file($converted)) {
                logger()->error('❌ .doc → .docx konversiya amalga oshmadi');
                return ['error' => '.doc → .docx konversiya amalga oshmadi'];
            }
            $fullPath = $converted;
        }

        // ✅ DOCX ZIP signatura (Zip error 19 oldini oladi)
        if (! self::isZipFile($fullPath)) {
            logger()->error("❌ DOCX noto‘g‘ri (ZIP emas): $fullPath");
            return ['error' => 'DOCX ZIP emas (haqiqiy .docx yuboring)'];
        }

        // ✅ DOCX strukturani tekshirish
        $zip = new ZipArchive();
        if ($zip->open($fullPath) !== true) {
            logger()->error("❌ ZipArchive ochilmadi: $fullPath");
            return ['error' => 'DOCX ochilmadi (ZipArchive)'];
        }
        $ok = $zip->locateName('[Content_Types].xml') !== false
            && $zip->locateName('word/document.xml') !== false;
        $zip->close();
        if (! $ok) {
            logger()->error("❌ Noto‘g‘ri DOCX struktura: $fullPath");
            return ['error' => 'Noto‘g‘ri DOCX struktura'];
        }

        try {
            // ✅ TO‘G‘RI reader (PhpWord)
            $phpWord = WordIOFactory::load($fullPath);

            $structuredRows = [];

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {

                    // Faqat jadval: obyektivka odatda table ichida bo‘ladi
                    if ($element instanceof Table) {
                        foreach ($element->getRows() as $row) {
                            $values = [];
                            foreach ($row->getCells() as $cell) {
                                $values[] = trim(self::collectCellText($cell));
                            }

                            // Kamida 5 ta ustun kutiladi (relationship, name, birth_place, working_place, live_place)
                            if (count($values) >= 5) {
                                $structuredRows[] = [
                                    'relationship'   => $values[0] ?? '',
                                    'name'           => $values[1] ?? '',
                                    'birth_place'    => $values[2] ?? '',
                                    'working_place'  => $values[3] ?? '',
                                    'live_place'     => $values[4] ?? '',
                                ];
                            }
                        }
                    }
                }
            }

            logger()->debug('🧾 Worddan ajratilgan rows', ['count' => count($structuredRows)]);

            // ✅ Saqlash (agar judgeId berilgan bo‘lsa)
            if ($judgeId) {
                foreach ($structuredRows as $row) {
                    $relationship = trim(mb_strtolower($row['relationship'] ?? '', 'UTF-8'));

                    // MySQL collation muammosi bo‘lmasligi uchun LOWER(?) bilan normalize
                    $parent = Parents::whereRaw('LOWER(name) = LOWER(?)', [$relationship])->first();

                    if (! $parent) {
                        logger()->warning("⚠️ Qarindoshlik topilmadi: {$row['relationship']}");
                        continue;
                    }

                    // birth_date ni matndan yildan taxminan olish (agar kerak bo‘lsa yaxshilang)
                    $birthDate = null;
                    if (!empty($row['birth_place']) && preg_match('/\b(19|20)\d{2}\b/u', $row['birth_place'], $m)) {
                        $birthDate = $m[0] . '-01-01';
                    }

                    Family::create([
                        'judge_id'       => $judgeId,
                        'parents_id'     => $parent->id,
                        'name'           => $row['name'] ?? null,
                        'birth_date'     => $birthDate,
                        'birth_place'    => $row['birth_place'] ?? null,
                        'working_place'  => $row['working_place'] ?? null,
                        'live_place'     => $row['live_place'] ?? null,
                    ]);
                }
            }

            return $structuredRows;

        } catch (\Throwable $e) {
            // ❗ Eng ko‘p uchraydigan xabar: "Unable to identify a reader for this file"
            // Sabab: PhpSpreadsheet IOFactory ishlatilgan bo‘lishi, yoki fayl DOCX emas,
            // yoki noto‘g‘ri path (URL) berilgan bo‘lishi mumkin.
            logger()->error("❌ Xatolik (DOCX o‘qish): " . $e->getMessage(), [
                'path' => $fullPath,
            ]);
            return ['error' => 'DOCX o‘qishda xato: ' . $e->getMessage()];
        }
    }

    /** --- Helpers --- */

    protected static function collectCellText($cell): string
    {
        $buf = '';
        foreach ($cell->getElements() as $el) {
            if ($el instanceof Text) {
                $buf .= $el->getText() . ' ';
            } elseif ($el instanceof TextRun) {
                foreach ($el->getElements() as $runEl) {
                    if ($runEl instanceof Text) {
                        $buf .= $runEl->getText() . ' ';
                    } elseif ($runEl instanceof TextBreak) {
                        $buf .= "\n";
                    }
                }
            } elseif (method_exists($el, 'getText')) {
                // fallback: boshqa text tiplar
                $buf .= $el->getText() . ' ';
            } elseif (method_exists($el, 'getElements')) {
                // ehtiyot chorasi: ichki elementlar bo‘lsa, rekursiya
                foreach ($el->getElements() as $child) {
                    if (method_exists($child, 'getText')) {
                        $buf .= $child->getText() . ' ';
                    }
                }
            }
        }
        // Normalize whitespace
        $buf = preg_replace("/\r\n|\r|\n/u", ' ', $buf);
        return trim(preg_replace('/\s+/u', ' ', $buf));
    }

    protected static function isZipFile(string $path): bool
    {
        $h = @fopen($path, 'rb'); if (! $h) return false;
        $sig = fread($h, 4); fclose($h);
        return $sig === "PK\x03\x04";
    }

    protected static function convertDocToDocx(string $absDoc): ?string
    {
        // Agar LibreOffice mavjud bo‘lsa, shu orqali .doc → .docx
        $outDir = dirname($absDoc);
        $soffice = 'soffice';
        @shell_exec(
            escapeshellcmd($soffice)
            . ' --headless --convert-to docx --outdir '
            . escapeshellarg($outDir) . ' ' . escapeshellarg($absDoc)
        );

        $docx = preg_replace('/\.doc$/i', '.docx', $absDoc);
        return is_file($docx) ? $docx : null;
    }
}
