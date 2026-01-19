<?php

namespace App\Services;

use App\Services\JudgeAIAnalyze; // 👈 bu import shart

class JudgeInsights
{
    // Faqat bitta property
    protected JudgeAIAnalyze $ai;

    public function __construct(JudgeAIAnalyze $ai)
    {
        $this->ai = $ai;
    }

    /**
     * Tavsiya etiladigan yangi nom.
     */
    public function analyzeFio(string $fio, array $llmOptions = []): array
    {
        return $this->ai->byFioWithDossier($fio, $llmOptions);
    }

    /**
     * Legacy alias — eski kodlarda JudgeInsights::byFio(...) bo‘lsa ishlasin.
     */
    public function byFio(string $fio, array $llmOptions = []): array
    {
        return $this->ai->byFioWithDossier($fio, $llmOptions);
    }

    /**
     * Statik proxy — agar kodda statik chaqiruv qolgan bo‘lsa.
     */
    public static function byFioStatic(string $fio, array $llmOptions = []): array
    {
        return app(self::class)->byFio($fio, $llmOptions);
    }

    /**
     * Legacy alias — kimdir to‘g‘ridan-to‘g‘ri shu nomni chaqirsa.
     */
    public function byFioWithDossier(string $fio, array $llmOptions = []): array
    {
        return $this->ai->byFioWithDossier($fio, $llmOptions);
    }
}
