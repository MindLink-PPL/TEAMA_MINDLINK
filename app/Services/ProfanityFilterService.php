<?php

namespace App\Services;

class ProfanityFilterService
{
    /**
     * Find all banned words/phrases present in the given text.
     *
     * @return array<int, string>
     */
    public function findOffensiveWords(string $text): array
    {
        $words = config('profanity.words', []);

        if (empty($words) || trim($text) === '') {
            return [];
        }

        $lowercased = mb_strtolower($text, 'UTF-8');
        $normalized = $this->normalizeText($lowercased);

        $matches = [];

        foreach ($words as $word) {
            $cleanWord = trim(mb_strtolower((string) $word, 'UTF-8'));

            if ($cleanWord === '') {
                continue;
            }

            $pattern = '/\b' . preg_quote($cleanWord, '/') . '\b/iu';

            if (preg_match($pattern, $lowercased) === 1 || preg_match($pattern, $normalized) === 1) {
                $matches[] = $cleanWord;
            }
        }

        return array_values(array_unique($matches));
    }

    /**
     * Determine whether the given text contains any banned words/phrases.
     */
    public function containsOffensiveWords(string $text): bool
    {
        return ! empty($this->findOffensiveWords($text));
    }

    /**
     * Normalize common symbol/number substitutions (leetspeak) and extra whitespace.
     */
    protected function normalizeText(string $text): string
    {
        $replacements = [
            '@' => 'a',
            '4' => 'a',
            '3' => 'e',
            '1' => 'i',
            '!' => 'i',
            '0' => 'o',
            '$' => 's',
            '5' => 's',
            '7' => 't',
        ];

        $normalized = strtr($text, $replacements);

        return preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;
    }
}