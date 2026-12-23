<?php

namespace App\Services;

use App\Models\Article;
use App\Models\InformedConsent;
use App\Models\Quiz_Catalog;
use App\Models\Quiz_Student_Result;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PlatformReportService
{
    public const TOPICS = [
        'all' => 'Comprehensive Platform & Counselling Summary',
        'counselling_activity' => 'Counselling Request Rates & Outcomes',
        'user_activity' => 'User Activity & Role Engagement',
        'wellbeing_literacy' => 'Wellbeing Check-ins & Literacy Engagement',
    ];

    public const PERIOD_LABELS = [
        'all' => 'All Recorded Activity',
        '7d' => 'Last 7 Days',
        '30d' => 'Last 30 Days',
        '90d' => 'Last 90 Days',
    ];

    public function __construct(
        protected AnonymizedActivitySummaryService $activitySummaryService
    ) {
    }

    /**
     * Build a structured, anonymized report payload for the chosen topic and period.
     *
     * @param  array{topic?: string, period?: string, sub_org?: string}  $params
     * @return array<string, mixed>
     */
    public function build(array $params = []): array
    {
        $topic = $this->normalizeTopic($params['topic'] ?? 'all');
        $period = $this->normalizePeriod($params['period'] ?? 'all');
        $subOrg = $this->sanitizeSubOrg($params['sub_org'] ?? '');

        $counsellingSummary = $this->activitySummaryService->summarize(['period' => $period]);
        $userMetrics = $this->buildUserMetrics($period);
        $wellbeingMetrics = $this->buildWellbeingAndLiteracyMetrics($period);

        $highlights = [];
        $charts = [];
        $tables = [];

        if (in_array($topic, ['all', 'counselling_activity'], true)) {
            $kpis = $counsellingSummary['kpis'];
            $highlights = array_merge($highlights, [
                [
                    'label' => 'Total Counselling Requests',
                    'value' => (string) $kpis['total_requests'],
                    'detail' => "{$kpis['first_time_count']} First-time ({$kpis['first_time_rate']}%) / {$kpis['follow_up_count']} Follow-up ({$kpis['follow_up_rate']}%)",
                ],
                [
                    'label' => 'Finished Session Rate',
                    'value' => "{$kpis['completion_rate']}%",
                    'detail' => "{$kpis['completed_count']} completed sessions",
                ],
                [
                    'label' => 'Cancellation Rate',
                    'value' => "{$kpis['cancellation_rate']}%",
                    'detail' => "{$kpis['cancelled_count']} cancelled / {$kpis['declined_count']} declined",
                ],
            ]);

            $charts[] = [
                'title' => 'Weekly Counselling Request Volume',
                'subtitle' => 'Aggregate weekly traffic over the last 5 weeks',
                'items' => array_map(function (array $week) {
                    return [
                        'label' => $week['label'] . ' (' . $week['range'] . ')',
                        'value' => (int) $week['total'],
                        'display_value' => $week['total'] . ' req',
                        'pct' => (int) $week['height_pct'],
                    ];
                }, $counsellingSummary['weekly_trend']),
            ];

            $charts[] = [
                'title' => 'Counselling Request Status Distribution',
                'subtitle' => 'Share of requests across operational lifecycle states',
                'items' => array_map(function (array $row) {
                    return [
                        'label' => $row['label'],
                        'value' => (int) $row['count'],
                        'display_value' => "{$row['count']} ({$row['rate']}%)",
                        'pct' => max(4, (int) round($row['rate'])),
                    ];
                }, $counsellingSummary['status_breakdown']),
            ];

            $tables[] = [
                'title' => 'Counselling Mode & Severity Breakdown (Anonymized)',
                'headers' => ['Category', 'Metric', 'Count', 'Share (%)'],
                'rows' => array_merge(
                    array_map(fn (array $m) => ['Session Mode', $m['label'], (string) $m['count'], $m['rate'] . '%'], $counsellingSummary['mode_breakdown']),
                    array_map(fn (array $s) => ['Severity Tier', $s['label'], (string) $s['count'], $s['rate'] . '%'], $counsellingSummary['severity_breakdown'])
                ),
            ];
        }

        if (in_array($topic, ['all', 'user_activity'], true)) {
            $highlights[] = [
                'label' => 'Registered Platform Users',
                'value' => (string) $userMetrics['total_users'],
                'detail' => "{$userMetrics['new_users_in_period']} joined in period • {$userMetrics['consent_rate']}% consent coverage",
            ];

            $roleMax = max(1, (int) collect($userMetrics['by_role'])->max('count'));
            $charts[] = [
                'title' => 'User Activity by Role & Consent Adoption',
                'subtitle' => 'Account distribution across institutional roles',
                'items' => array_map(function (array $row) use ($roleMax) {
                    return [
                        'label' => $row['label'],
                        'value' => $row['count'],
                        'display_value' => "{$row['count']} ({$row['rate']}%)",
                        'pct' => max(4, (int) round(($row['count'] / $roleMax) * 100)),
                    ];
                }, $userMetrics['by_role']),
            ];

            $tables[] = [
                'title' => 'User & Consent Participation Summary',
                'headers' => ['Indicator', 'Count', 'Rate / Context'],
                'rows' => [
                    ['Total Registered Users', (string) $userMetrics['total_users'], 'All active roles'],
                    ['New Registrations (Selected Period)', (string) $userMetrics['new_users_in_period'], self::PERIOD_LABELS[$period]],
                    ['Verified Counsellors', (string) $userMetrics['verified_counsellors'], $userMetrics['pending_counsellors'] . ' pending verification'],
                    ['Students with Informed Consent', (string) $userMetrics['consented_users'], $userMetrics['consent_rate'] . '% of student accounts'],
                ],
            ];
        }

        if (in_array($topic, ['all', 'wellbeing_literacy'], true)) {
            $highlights[] = [
                'label' => 'Wellbeing Check-ins Completed',
                'value' => (string) $wellbeingMetrics['total_checkins'],
                'detail' => "{$wellbeingMetrics['published_articles']} literacy articles • {$wellbeingMetrics['saved_bookmarks']} bookmarks",
            ];

            $distressMax = max(1, (int) collect($wellbeingMetrics['distress_breakdown'])->max('count'));
            $charts[] = [
                'title' => 'Self Check-in Distress Distribution',
                'subtitle' => 'Aggregate student wellbeing reflection outcomes (anonymized)',
                'items' => array_map(function (array $row) use ($distressMax) {
                    return [
                        'label' => $row['label'],
                        'value' => $row['count'],
                        'display_value' => "{$row['count']} ({$row['rate']}%)",
                        'pct' => max(4, (int) round(($row['count'] / $distressMax) * 100)),
                    ];
                }, $wellbeingMetrics['distress_breakdown']),
            ];

            $tables[] = [
                'title' => 'Wellbeing & Mental Health Literacy Summary',
                'headers' => ['Indicator', 'Count', 'Notes'],
                'rows' => [
                    ['Available Wellbeing Quizzes', (string) $wellbeingMetrics['quiz_count'], 'Self-assessment instruments'],
                    ['Completed Check-in Submissions', (string) $wellbeingMetrics['total_checkins'], self::PERIOD_LABELS[$period]],
                    ['Published Literacy Articles', (string) $wellbeingMetrics['published_articles'], 'Educational resources'],
                    ['Total Article Bookmarks', (string) $wellbeingMetrics['saved_bookmarks'], 'Saved by students'],
                ],
            ];
        }

        return [
            'meta' => [
                'title' => 'MindLink Platform Activity Report',
                'topic' => $topic,
                'topic_label' => self::TOPICS[$topic],
                'period' => $period,
                'period_label' => self::PERIOD_LABELS[$period],
                'sub_org' => $subOrg ?: 'Telkom University Student Wellbeing Unit',
                'generated_at' => now()->format('d M Y, H:i'),
                'privacy_notice' => 'Strictly anonymized aggregate data under UU PDP. No student identities or confidential notes included.',
            ],
            'highlights' => array_slice($highlights, 0, 4),
            'charts' => $charts,
            'tables' => $tables,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildUserMetrics(string $period): array
    {
        $totalUsers = User::count();
        $cutoff = $this->periodCutoff($period);

        $newUsers = $cutoff
            ? User::where('created_at', '>=', $cutoff)->count()
            : $totalUsers;

        $studentRoleIds = Role::whereIn('slug', ['user', 'student'])->pluck('id');
        $counsellorRoleIds = Role::whereIn('slug', ['counsellor', 'manager'])->pluck('id');
        $adminRoleIds = Role::where('slug', 'admin')->pluck('id');

        $studentsCount = User::where(function ($q) use ($studentRoleIds) {
            $q->whereIn('role_id', $studentRoleIds)->orWhere('role', 'student');
        })->count();

        $counsellorsCount = User::where(function ($q) use ($counsellorRoleIds) {
            $q->whereIn('role_id', $counsellorRoleIds)->orWhere('role', 'counsellor');
        })->count();

        $adminsCount = User::where(function ($q) use ($adminRoleIds) {
            $q->whereIn('role_id', $adminRoleIds)->orWhere('role', 'admin');
        })->count();

        $verifiedCounsellors = Schema::hasColumn('users', 'verification_status')
            ? User::where('role', 'counsellor')->where('verification_status', 'verified')->count()
            : $counsellorsCount;

        $pendingCounsellors = Schema::hasColumn('users', 'verification_status')
            ? User::where('role', 'counsellor')->where('verification_status', 'pending')->count()
            : 0;

        $consentedUsers = Schema::hasTable('informed_consents')
            ? InformedConsent::distinct('user_id')->count('user_id')
            : 0;

        return [
            'total_users' => $totalUsers,
            'new_users_in_period' => $newUsers,
            'verified_counsellors' => $verifiedCounsellors,
            'pending_counsellors' => $pendingCounsellors,
            'consented_users' => $consentedUsers,
            'consent_rate' => $studentsCount > 0 ? round(($consentedUsers / $studentsCount) * 100, 1) : 0.0,
            'by_role' => [
                [
                    'label' => 'Students',
                    'count' => $studentsCount,
                    'rate' => $totalUsers > 0 ? round(($studentsCount / $totalUsers) * 100, 1) : 0.0,
                ],
                [
                    'label' => 'Counsellors',
                    'count' => $counsellorsCount,
                    'rate' => $totalUsers > 0 ? round(($counsellorsCount / $totalUsers) * 100, 1) : 0.0,
                ],
                [
                    'label' => 'Administrators',
                    'count' => $adminsCount,
                    'rate' => $totalUsers > 0 ? round(($adminsCount / $totalUsers) * 100, 1) : 0.0,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildWellbeingAndLiteracyMetrics(string $period): array
    {
        $cutoff = $this->periodCutoff($period);

        $resultsQuery = Schema::hasTable('quiz_student_results')
            ? Quiz_Student_Result::query()->select(['id', 'distress_level', 'created_at'])
            : null;

        if ($resultsQuery && $cutoff) {
            $resultsQuery->where('created_at', '>=', $cutoff);
        }

        $results = $resultsQuery ? $resultsQuery->get() : collect();
        $totalCheckins = $results->count();

        $levels = ['Low' => 0, 'Mild' => 0, 'Moderate' => 0, 'High' => 0];
        foreach ($results as $row) {
            $raw = ucfirst(strtolower((string) $row->distress_level));
            if (str_contains($raw, 'High') || str_contains($raw, 'Severe')) {
                $levels['High']++;
            } elseif (str_contains($raw, 'Moderate')) {
                $levels['Moderate']++;
            } elseif (str_contains($raw, 'Mild')) {
                $levels['Mild']++;
            } else {
                $levels['Low']++;
            }
        }

        $distressBreakdown = [];
        foreach ($levels as $label => $count) {
            $distressBreakdown[] = [
                'label' => $label . ' Distress',
                'count' => $count,
                'rate' => $totalCheckins > 0 ? round(($count / $totalCheckins) * 100, 1) : 0.0,
            ];
        }

        $publishedArticles = Schema::hasTable('articles')
            ? (Schema::hasColumn('articles', 'status')
                ? Article::where('status', 'published')->count()
                : Article::count())
            : 0;

        $quizCount = Schema::hasTable('quiz_catalog') ? Quiz_Catalog::count() : 0;
        $savedBookmarks = Schema::hasTable('saved_articles') ? DB::table('saved_articles')->count() : 0;

        return [
            'total_checkins' => $totalCheckins,
            'quiz_count' => $quizCount,
            'published_articles' => $publishedArticles,
            'saved_bookmarks' => $savedBookmarks,
            'distress_breakdown' => $distressBreakdown,
        ];
    }

    protected function periodCutoff(string $period): ?\Illuminate\Support\Carbon
    {
        return match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            default => null,
        };
    }

    protected function normalizeTopic(string $topic): string
    {
        return array_key_exists($topic, self::TOPICS) ? $topic : 'all';
    }

    protected function normalizePeriod(string $period): string
    {
        return array_key_exists($period, self::PERIOD_LABELS) ? $period : 'all';
    }

    protected function sanitizeSubOrg(string $subOrg): string
    {
        $cleaned = trim(preg_replace('/\s+/', ' ', strip_tags($subOrg)) ?? '');

        return mb_substr($cleaned, 0, 100);
    }
}
