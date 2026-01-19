<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Family extends Model
{
    protected static function booted()
    {
        static::saving(function ($family) {

            // 🔹 Ism-familiya normalizatsiyasi
            $family->name = self::normalizeFullName($family->name);

            // 🔹 Qarindoshlik normalizatsiyasi (ASOSIY)
            if ($family->relation) {
                $family->relation = self::detectRelation($family->relation);
            }
        });
    }

    /* ===========================
     * FULL NAME NORMALIZER
     * =========================== */
    public static function normalizeFullName($name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));

        // Katta harf boshlanishida probel
        $name = preg_replace('/(?<=\p{Cyrillic})(?=\p{Lu}\p{Ll})/u', ' ', $name);

        return $name;
    }

    /* ===========================
     * RELATION NORMALIZER
     * =========================== */
    protected static function normalizeRelation(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        // tire va belgilar → bo‘shliq
        $text = str_replace(['-', '–', '—'], ' ', $text);
        $text = preg_replace('/[^\p{L}\s]/u', '', $text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim($text);
    }

    /* ===========================
     * RELATION DETECTOR (SMART)
     * =========================== */
    protected static function detectRelation(string $raw): string
    {
        $key = self::normalizeRelation($raw);

        // === QARINDOSH (umumiy) ===
        if (str_contains($key, 'qarindosh')) {
            return 'qarindosh';
        }

        // === OTA-ONA ===
        if (str_contains($key, 'ota')) {
            return 'ota';
        }

        if (str_contains($key, 'ona')) {
            return 'ona';
        }

        // === AKA / OPA ===
        if (str_contains($key, 'aka')) {
            return 'aka';
        }

        if (str_contains($key, 'opa')) {
            return 'opa';
        }

        // === TURMUSH O‘RTOQ ===
        if (
            str_contains($key, 'turmush') ||
            str_contains($key, 'er') ||
            str_contains($key, 'xotin')
        ) {
            return 'turmush_o\'rtoq';
        }

        // === FARZAND ===
        if (str_contains($key, 'o\'gli') || str_contains($key, 'ogli')) {
            return 'o\'gli';
        }

        if (str_contains($key, 'qiz')) {
            return 'qiz';
        }

        // === QAYN TOMON ===
        if (str_contains($key, 'qayn')) {

            if (str_contains($key, 'ota')) {
                return 'qayn_ota';
            }

            if (str_contains($key, 'ona')) {
                return 'qayn_ona';
            }

            if (str_contains($key, 'aka')) {
                return 'qayn_aka';
            }

            if (str_contains($key, 'sing')) {
                return 'qayn_singil';
            }

            // fallback
            return 'qayn';
        }

        // === HECH QACHON YO‘QOLMAYDI ===
        return 'boshqa';
    }

    protected $fillable = [
        'judge_id',
        'parents_id',
        'name',
        'birth_date',
        'birth_place',
        'working_place',
        'live_place',
        'is_deceased',
        'relation',
        'death_note',
        'marriage_annulled',
        'annulment_note',
    ];

    public function judge()
    {
        return $this->belongsTo(Judges::class);
    }

    public function parents()
    {
        return $this->belongsTo(Parents::class, 'parents_id');
    }
}
