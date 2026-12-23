<?php

namespace App\Services;

class ConcernSeverityService
{
    /**
     * Critical safety or crisis phrases requiring immediate counsellor attention.
     *
     * @var array<int, string>
     */
    public const CRITICAL_INDICATORS = [
        'suicide',
        'suicidal',
        'kill myself',
        'end my life',
        'want to die',
        'self-harm',
        'self harm',
        'hurt myself',
        'harming myself',
        'cutting myself',
        'overdose',
        'not safe',
        'unsafe',
        'crisis',
        'emergency',
        'abuse',
        'assault',
        'cannot go on',
        "can't go on",
        'hopeless',
        'bunuh diri',
        'menyakiti diri',
    ];

    /**
     * High-distress indicators requiring priority triage and rapid support.
     *
     * @var array<int, string>
     */
    public const HIGH_INDICATORS = [
        'panic attack',
        'panic',
        'severe anxiety',
        'severe depression',
        'breakdown',
        'unbearable',
        'desperate',
        'immediate help',
        'immediate support',
        'urgent',
        'crying constantly',
        "can't sleep",
        'cannot sleep',
        'insomnia',
        'trauma',
        'flashback',
        'terrified',
        'depressed',
        'depression',
        'paranoia',
        'psychiatric',
    ];

    /**
     * Moderate distress indicators for routine counselling prioritization.
     *
     * @var array<int, string>
     */
    public const MODERATE_INDICATORS = [
        'anxious',
        'anxiety',
        'overwhelmed',
        'stressed',
        'stress',
        'burnout',
        'exhausted',
        'struggling',
        'lonely',
        'isolated',
        'sleep difficulty',
        'trouble sleeping',
        'difficulty concentrating',
        'grief',
        'worried',
        'pressure',
    ];

    /**
     * Assess a student's concern and goals to determine severity and urgency flags.
     *
     * @return array{
     *     severity_level: string,
     *     urgency_flag: bool,
     *     priority: string,
     *     follow_up_due: bool,
     *     flag_reason: ?string,
     *     matched_indicators: array<int, string>
     * }
     */
    public function assess(string $concern, ?string $goals = null, ?string $studentUrgency = 'auto'): array
    {
        $text = mb_strtolower(trim($concern . ' ' . ($goals ?? '')));
        $studentUrgency = $studentUrgency ?: 'auto';

        $criticalMatches = $this->findMatches($text, self::CRITICAL_INDICATORS);
        $highMatches = $this->findMatches($text, self::HIGH_INDICATORS);
        $moderateMatches = $this->findMatches($text, self::MODERATE_INDICATORS);

        $severity = 'normal';
        $matched = [];
        $reasons = [];

        if (! empty($criticalMatches)) {
            $severity = 'critical';
            $matched = $criticalMatches;
            $reasons[] = 'Immediate support flag: critical distress or safety indicators detected (' . implode(', ', array_slice($criticalMatches, 0, 3)) . ').';
        } elseif (! empty($highMatches)) {
            $severity = 'high';
            $matched = $highMatches;
            $reasons[] = 'High urgency flag: severe distress indicators detected (' . implode(', ', array_slice($highMatches, 0, 3)) . ').';
        } elseif (! empty($moderateMatches)) {
            $severity = 'moderate';
            $matched = $moderateMatches;
            $reasons[] = 'Moderate concern indicators detected (' . implode(', ', array_slice($moderateMatches, 0, 3)) . ').';
        }

        // Student self-reported urgency can escalate severity, but never suppresses safety detection.
        if ($studentUrgency === 'urgent') {
            if ($severity !== 'critical') {
                $severity = 'high';
            }
            $reasons[] = 'Student requested urgent / immediate support.';
        } elseif ($studentUrgency === 'moderate' && $severity === 'normal') {
            $severity = 'moderate';
            $reasons[] = 'Student indicated condition is affecting daily routine.';
        }

        $urgencyFlag = in_array($severity, ['critical', 'high'], true);

        return [
            'severity_level' => $severity,
            'urgency_flag' => $urgencyFlag,
            'priority' => $urgencyFlag ? 'High priority' : 'Scheduled',
            'follow_up_due' => $urgencyFlag,
            'flag_reason' => ! empty($reasons) ? implode(' ', $reasons) : null,
            'matched_indicators' => $matched,
        ];
    }

    /**
     * Expose indicator arrays for live client-side severity preview in the request wizard.
     *
     * @return array{critical: array<int, string>, high: array<int, string>, moderate: array<int, string>}
     */
    public static function clientIndicators(): array
    {
        return [
            'critical' => self::CRITICAL_INDICATORS,
            'high' => self::HIGH_INDICATORS,
            'moderate' => self::MODERATE_INDICATORS,
        ];
    }

    /**
     * Match indicator phrases against normalized text using word boundaries where applicable.
     *
     * @param  array<int, string>  $indicators
     * @return array<int, string>
     */
    protected function findMatches(string $normalizedText, array $indicators): array
    {
        $matches = [];
        foreach ($indicators as $phrase) {
            $pattern = '/\b' . preg_quote($phrase, '/') . '\b/iu';
            if (preg_match($pattern, $normalizedText) === 1) {
                $matches[] = $phrase;
            }
        }

        return $matches;
    }
}
