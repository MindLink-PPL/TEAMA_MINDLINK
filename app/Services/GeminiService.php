<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    private const DEFAULT_MODELS = ['gemini-flash-lite-latest', 'gemini-flash-latest'];

    private const EXCLUDED_MODEL_KEYWORDS = [
        'embedding',
        'image',
        'audio',
        'tts',
        'robotics',
        'computer-use',
    ];

    /**
     * Call Google Gemini REST API to generate a 2-paragraph personalized wellbeing summary.
     */
    public function generateSummary(
        string $quizTitle,
        int $totalScore,
        int $maxScore,
        string $distressLevel,
        array $answeredBreakdown = []
    ): string {
        $context = compact('quizTitle', 'totalScore', 'maxScore', 'distressLevel', 'answeredBreakdown');
        $fallbackSummary = $this->buildFallbackSummary($context);
        $apiKey = trim((string) (config('services.gemini.key') ?: env('GEMINI_API_KEY')));

        if (empty($apiKey)) {
            Log::warning('GeminiService: GEMINI_API_KEY is empty.');
            return $fallbackSummary;
        }

        $prompt = $this->buildPrompt($context);
        $modelsToTry = $this->resolveModelsToTry($apiKey);

        foreach ($modelsToTry as $model) {
            $summary = $this->requestModelSummary($model, $apiKey, $prompt);
            if ($summary !== null) {
                return $summary;
            }
        }

        return $fallbackSummary;
    }

    private function buildFallbackSummary(array $context): string
    {
        return "Based on your responses to the {$context['quizTitle']}, your score of {$context['totalScore']} out of {$context['maxScore']} points indicates a "
            . strtolower($context['distressLevel'])
            . " level of emotional distress. Taking time to pace your academic workload, practicing daily grounding routines, and reaching out to campus counselling services when needed can help maintain healthy emotional balance.";
    }

    private function buildPrompt(array $context): string
    {
        $breakdown = $context['answeredBreakdown'] ?? [];
        $answersContext = ! empty($breakdown)
            ? "\nStudent's exact responses:\n" . implode("\n", $breakdown)
            : '';

        return "You are an empathetic university wellbeing advisor on the MindLink platform. "
            . "A student just completed the '{$context['quizTitle']}' assessment and scored {$context['totalScore']} out of {$context['maxScore']} points "
            . "(classified as a {$context['distressLevel']} level of stress)."
            . $answersContext . "\n\n"
            . "Write a warm, personalized, and complete 2-paragraph reflection directly to the student ('you'). "
            . "Requirements:\n"
            . "1. Paragraph 1 (3 to 4 full sentences): Reflect on what their specific score ({$context['totalScore']}/{$context['maxScore']}) and response patterns suggest about how they are currently handling academic or emotional pressure.\n"
            . "2. Paragraph 2 (3 to 4 full sentences): Offer practical, student-friendly coping strategies tailored to a {$context['distressLevel']} stress level, and gently mention booking a MindLink campus consultation if they would like extra support.\n"
            . "3. Separate the two paragraphs with a blank line. Do NOT write a single-sentence summary, and do NOT use markdown, asterisks, bullet points, or headings.";
    }

    private function resolveModelsToTry(string $apiKey): array
    {
        $preferredModel = trim((string) (config('services.gemini.model') ?: env('GEMINI_MODEL', '')));
        $models = $preferredModel !== '' ? [$preferredModel] : [];

        foreach ($this->discoverAvailableFlashModels($apiKey) as $discovered) {
            if (! in_array($discovered, $models, true)) {
                $models[] = $discovered;
            }
        }

        return $models;
    }

    private function requestModelSummary(string $model, string $apiKey, string $prompt): ?string
    {
        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $client = Http::withoutVerifying()->timeout(20);
            $response = $client->withHeaders(['Content-Type' => 'application/json'])->post($endpoint, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature'     => 0.8,
                    'maxOutputTokens' => 2048,
                ],
            ]);

            if ($response->successful()) {
                $aiText = $this->extractResponseText(data_get($response->json(), 'candidates.0.content.parts', []));
                if ($aiText !== '') {
                    Log::info("GeminiService succeeded using model [{$model}].");
                    return trim(str_replace(['**', '*', '#'], '', $aiText));
                }
            }

            Log::warning("Gemini API attempt with model [{$model}] failed", [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
        } catch (\Throwable $e) {
            Log::error("GeminiService Exception on model [{$model}]: " . $e->getMessage());
        }

        return null;
    }

    private function extractResponseText(array $parts): string
    {
        $textChunks = [];
        foreach ($parts as $part) {
            if (empty($part['thought']) && ! empty($part['text'])) {
                $textChunks[] = $part['text'];
            }
        }

        return trim(implode("\n\n", $textChunks));
    }

    /**
     * Query Google's models endpoint to get active text-generation Gemini models enabled for this key.
     */
    private function discoverAvailableFlashModels(string $apiKey): array
    {
        try {
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");

            if (! $response->successful()) {
                return self::DEFAULT_MODELS;
            }

            return $this->filterFlashModels(data_get($response->json(), 'models', []));
        } catch (\Throwable $e) {
            Log::error('GeminiService model discovery exception: ' . $e->getMessage());
            return self::DEFAULT_MODELS;
        }
    }

    private function filterFlashModels(array $models): array
    {
        $liteModels = [];
        $flashModels = [];

        foreach ($models as $item) {
            $slug = $this->extractEligibleSlug($item);
            if ($slug === null) {
                continue;
            }

            if (str_contains($slug, 'flash-lite')) {
                $liteModels[] = $slug;
            } elseif (str_contains($slug, 'flash')) {
                $flashModels[] = $slug;
            }
        }

        $ordered = array_values(array_unique(array_merge($liteModels, $flashModels)));

        return ! empty($ordered) ? array_slice($ordered, 0, 4) : self::DEFAULT_MODELS;
    }

    private function extractEligibleSlug(array $item): ?string
    {
        $methods = $item['supportedGenerationMethods'] ?? [];
        if (! in_array('generateContent', $methods, true)) {
            return null;
        }

        $slug = str_replace('models/', '', (string) ($item['name'] ?? ''));
        if (! str_contains($slug, 'gemini')) {
            return null;
        }

        foreach (self::EXCLUDED_MODEL_KEYWORDS as $keyword) {
            if (str_contains($slug, $keyword)) {
                return null;
            }
        }

        return $slug;
    }
}