<?php

namespace App\Services;

use App\Models\Family;
use App\Models\Parents;

class FamilyParserService
{
    public static function parseFromTable(array $rows, string $judgeId): void
    {
        $parents = Parents::all();

        foreach ($rows as $row) {

            // Himoya: kamida 2 ta column bo‘lishi shart
            if (count($row) < 2) {
                continue;
            }

            [$relationRaw, $fullName, $birthRaw, $note] = array_pad($row, 4, null);

            // 1️⃣ Qarindoshlikni parents jadvalidan topamiz
            $parent = self::matchParent($relationRaw, $parents);
            if (! $parent) {
                // xohlasangiz log
                continue;
            }

            // 2️⃣ Tug‘ilgan yil / joyni ajratish (oddiy)
            $birthDate = null;
            $birthPlace = null;

            if ($birthRaw) {
                if (preg_match('/(\d{4})/u', $birthRaw, $m)) {
                    $birthDate = $m[1] . '-01-01';
                }
                $birthPlace = trim(str_replace($m[0] ?? '', '', $birthRaw));
            }

            // 3️⃣ Family yozamiz
            Family::create([
                'judge_id'      => $judgeId,
                'parents_id'    => $parent->id,
                'name'          => trim($fullName),
                'birth_date'    => $birthDate,
                'birth_place'   => $birthPlace,
                'death_note'    => $note,
            ]);
        }
    }

    /* ========== HELPERS ========== */

    private static function matchParent(string $raw, $parents): ?Parents
    {
        $needle = self::normalize($raw);

        return $parents->first(fn ($p) =>
            self::normalize($p->name) === $needle
        );
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        $map = [
            'ў' => 'у',
            'қ' => 'к',
            'ғ' => 'г',
            'ҳ' => 'х',
            'ё' => 'е',
            'й' => 'и',
        ];
        $text = strtr($text, $map);

        $text = str_replace(['-', '–', '—'], ' ', $text);
        $text = preg_replace('/[^\p{L}\s]/u', '', $text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }
}
