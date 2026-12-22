<?php

namespace App\Services;

use App\Models\Article;
use App\Models\CounsellingRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AnonymizedActivitySummaryService
{
    /**
     * Build a privacy-preserving, anonymized summary of counselling activity.
     *
     * Strictly excludes student names, emails, user IDs, student codes, concerns,
     * goals, and confidential counselling/assessment notes.
     *
     * @param  array{period?: string, mode?: string, request_type?: string}  $filters
     * @return array<string, mixed>
     */
    public function summarize(array $filters = []): array
    {
        $period = $this->normalizePeriod($filters['period'] ?? 'all');
        $mode = $this->normalizeMode($filters['mode'] ?? 'all');
        $requestTypeFilter = $this->normalizeRequestType($filters['request_type'] ?? 'all');

        // Fetch only non-note operational attributes needed to classify and aggregate.
        $allRequests = CounsellingRequest::query()
            ->select([
                'id',
                'user_id',
                'student_id',
                'appointment_date',
                'appointment_mode',
                'session_mode',
                'status',
                'priority',
                'severity_level',
                'urgency_flag',
                'follow_up_due',
                'created_at',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $firstTimeIds = $this->detectFirstTimeRequestIds($allRequests);

        $filtered = $allRequests
            ->filter(fn (CounsellingRequest $req) => $this->matchesPeriod($req, $period))
            ->filter(fn (CounsellingRequest $req) => $this->matchesMode($req, $mode))
            ->filter(function (CounsellingRequest $req) use ($requestTypeFilter, $firstTimeIds) {
                if ($requestTypeFilter === 'all') {
                    return true;
                }

                $isFollowUp = $this->isFollowUpRequest($req, $firstTimeIds);

                return $requestTypeFilter === 'follow_up' ? $isFollowUp : ! $isFollowUp;
            })
            ->values();

        return [
            'filters' => [
                'period' => $period,
                'mode' => $mode,
                'request_type' => $requestTypeFilter,
            ],
            'kpis' => $this->buildKpis($filtered, $firstTimeIds),
            'status_breakdown' => $this->buildStatusBreakdown($filtered),
            'mode_breakdown' => $this->buildModeBreakdown($filtered),
            'severity_breakdown' => $this->buildSeverityBreakdown($filtered),
            'weekly_trend' => $this->buildWeeklyTrend($allRequests),
            'content_metrics' => $this->buildContentMetrics(),
            'anonymized_records' => $this->buildAnonymizedRecords($filtered, $firstTimeIds),
        ];
    }

    /**
     * Identify each student's chronologically first counselling request ID (used internally only).
     *
     * @param  Collection<int, CounsellingRequest>  $requests
     * @return array<int, true>
     */
    protected function detectFirstTimeRequestIds(Collection $requests): array
    {
        $seenStudents = [];
        $firstTimeIds = [];

        foreach ($requests as $req) {
            $ownerKey = $req->user_id ?: $req->student_id;
            if ($ownerKey === null) {
                if ($req->priority !== 'Follow-up') {
                    $firstTimeIds[$req->id] = true;
                }
                continue;
            }

            if (! isset($seenStudents[$ownerKey])) {
                $seenStudents[$ownerKey] = true;
                if ($req->priority !== 'Follow-up') {
                    $firstTimeIds[$req->id] = true;
                }
            }
        }

        return $firstTimeIds;
    }

    protected function isFollowUpRequest(CounsellingRequest $req, array $firstTimeIds): bool
    {
        if ($req->priority === 'Follow-up') {
            return true;
        }

        return ! isset($firstTimeIds[$req->id]);
    }

    /**
     * @param  Collection<int, CounsellingRequest>  $requests
     * @param  array<int, true>  $firstTimeIds
     * @return array<string, int|float>
     */
    protected function buildKpis(Collection $requests, array $firstTimeIds): array
    {
        $total = $requests->count();

        $followUpCount = $requests->filter(fn (CounsellingRequest $r) => $this->isFollowUpRequest($r, $firstTimeIds))->count();
        $firstTimeCount = $total - $followUpCount;

        $completedCount = $requests->filter(fn (CounsellingRequest $r) => $this->normalizedStatus($r) === 'Completed')->count();
        $cancelledCount = $requests->filter(fn (CounsellingRequest $r) => $this->normalizedStatus($r) === 'Cancelled')->count();
        $declinedCount = $requests->filter(fn (CounsellingRequest $r) => $this->normalizedStatus($r) === 'Declined')->count();
        $activeCount = $requests->filter(fn (CounsellingRequest $r) => in_array($this->normalizedStatus($r), ['Under Review', 'Approved'], true))->count();
        $urgentCount = $requests->filter(fn (CounsellingRequest $r) => $r->is_urgent_flagged)->count();

        return [
            'total_requests' => $total,
            'first_time_count' => $firstTimeCount,
            'first_time_rate' => $this->percentage($firstTimeCount, $total),
            'follow_up_count' => $followUpCount,
            'follow_up_rate' => $this->percentage($followUpCount, $total),
            'completed_count' => $completedCount,
            'completion_rate' => $this->percentage($completedCount, $total),
            'cancelled_count' => $cancelledCount,
            'cancellation_rate' => $this->percentage($cancelledCount, $total),
            'declined_count' => $declinedCount,
            'declined_rate' => $this->percentage($declinedCount, $total),
            'active_pending_count' => $activeCount,
            'urgent_flagged_count' => $urgentCount,
            'urgent_rate' => $this->percentage($urgentCount, $total),
        ];
    }

    /**
     * @param  Collection<int, CounsellingRequest>  $requests
     * @return array<int, array{label: string, count: int, rate: float, tone: string}>
     */
    protected function buildStatusBreakdown(Collection $requests): array
    {
        $total = $requests->count();
        $buckets = [
            'Completed' => ['count' => 0, 'tone' => 'teal'],
            'Approved' => ['count' => 0, 'tone' => 'emerald'],
            'Under Review' => ['count' => 0, 'tone' => 'amber'],
            'Declined' => ['count' => 0, 'tone' => 'orange'],
            'Cancelled' => ['count' => 0, 'tone' => 'rose'],
        ];

        foreach ($requests as $req) {
            $status = $this->normalizedStatus($req);
            if (isset($buckets[$status])) {
                $buckets[$status]['count']++;
            }
        }

        $result = [];
        foreach ($buckets as $label => $meta) {
            $result[] = [
                'label' => $label,
                'count' => $meta['count'],
                'rate' => $this->percentage($meta['count'], $total),
                'tone' => $meta['tone'],
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, CounsellingRequest>  $requests
     * @return array<int, array{label: string, count: int, rate: float}>
     */
    protected function buildModeBreakdown(Collection $requests): array
    {
        $total = $requests->count();
        $inPerson = 0;
        $online = 0;

        foreach ($requests as $req) {
            if ($this->normalizedSessionMode($req) === 'Online') {
                $online++;
            } else {
                $inPerson++;
            }
        }

        return [
            ['label' => 'In person', 'count' => $inPerson, 'rate' => $this->percentage($inPerson, $total)],
            ['label' => 'Online', 'count' => $online, 'rate' => $this->percentage($online, $total)],
        ];
    }

    /**
     * @param  Collection<int, CounsellingRequest>  $requests
     * @return array<int, array{label: string, count: int, rate: float, tone: string}>
     */
    protected function buildSeverityBreakdown(Collection $requests): array
    {
        $total = $requests->count();
        $counts = [
            'Critical' => ['count' => 0, 'tone' => 'rose'],
            'High Urgency' => ['count' => 0, 'tone' => 'orange'],
            'Moderate' => ['count' => 0, 'tone' => 'amber'],
            'Standard' => ['count' => 0, 'tone' => 'slate'],
        ];

        foreach ($requests as $req) {
            $tier = $this->severityTier($req);
            $counts[$tier]['count']++;
        }

        $result = [];
        foreach ($counts as $label => $meta) {
            $result[] = [
                'label' => $label,
                'count' => $meta['count'],
                'rate' => $this->percentage($meta['count'], $total),
                'tone' => $meta['tone'],
            ];
        }

        return $result;
    }

    /**
     * Build a 5-week aggregate trend ending this week.
     *
     * @param  Collection<int, CounsellingRequest>  $requests
     * @return array<int, array{label: string, range: string, total: int, completed: int, cancelled: int, height_pct: int}>
     */
    protected function buildWeeklyTrend(Collection $requests): array
    {
        $weeks = [];
        $currentWeekStart = now()->startOfWeek();

        for ($offset = 4; $offset >= 0; $offset--) {
            $start = $currentWeekStart->copy()->subWeeks($offset);
            $end = $start->copy()->endOfWeek();

            $inWeek = $requests->filter(function (CounsellingRequest $req) use ($start, $end) {
                $timestamp = $req->created_at ?? Carbon::now();

                return $timestamp->betweenIncluded($start, $end);
            });

            $weeks[] = [
                'label' => 'W' . (5 - $offset),
                'range' => $start->format('d M') . '–' . $end->format('d M'),
                'total' => $inWeek->count(),
                'completed' => $inWeek->filter(fn (CounsellingRequest $r) => $this->normalizedStatus($r) === 'Completed')->count(),
                'cancelled' => $inWeek->filter(fn (CounsellingRequest $r) => $this->normalizedStatus($r) === 'Cancelled')->count(),
                'height_pct' => 0,
            ];
        }

        $maxTotal = max(1, (int) collect($weeks)->max('total'));

        return array_map(function (array $week) use ($maxTotal) {
            $week['height_pct'] = $week['total'] > 0
                ? max(12, (int) round(($week['total'] / $maxTotal) * 100))
                : 6;

            return $week;
        }, $weeks);
    }

    /**
     * @return array{published_articles: int, draft_articles: int, pending_counsellors: int}
     */
    protected function buildContentMetrics(): array
    {
        $hasArticleStatus = Schema::hasTable('articles') && Schema::hasColumn('articles', 'status');

        $publishedArticles = $hasArticleStatus
            ? Article::where('status', 'published')->count()
            : (Schema::hasTable('articles') ? Article::count() : 0);

        $draftArticles = $hasArticleStatus
            ? Article::where('status', 'draft')->count()
            : 0;

        $pendingCounsellors = Schema::hasColumn('users', 'verification_status')
            ? User::where('role', 'counsellor')->where('verification_status', 'pending')->count()
            : 0;

        return [
            'published_articles' => $publishedArticles,
            'draft_articles' => $draftArticles,
            'pending_counsellors' => $pendingCounsellors,
        ];
    }

    /**
     * Build anonymized case activity rows with zero PII or clinical content.
     *
     * @param  Collection<int, CounsellingRequest>  $requests
     * @param  array<int, true>  $firstTimeIds
     * @return array<int, array{anonymized_ref: string, request_type: string, session_mode: string, severity_tier: string, status: string, activity_date: string}>
     */
    protected function buildAnonymizedRecords(Collection $requests, array $firstTimeIds): array
    {
        return $requests
            ->sortByDesc(fn (CounsellingRequest $req) => ($req->created_at?->timestamp ?? 0) . '-' . str_pad((string) $req->id, 8, '0', STR_PAD_LEFT))
            ->take(25)
            ->map(function (CounsellingRequest $req) use ($firstTimeIds) {
                return [
                    'anonymized_ref' => $this->anonymizeRequestId((int) $req->id),
                    'request_type' => $this->isFollowUpRequest($req, $firstTimeIds) ? 'Follow-up' : 'First-time',
                    'session_mode' => $this->normalizedSessionMode($req),
                    'severity_tier' => $this->severityTier($req),
                    'status' => $this->normalizedStatus($req),
                    'activity_date' => $req->created_at?->format('Y-m-d') ?? ($req->appointment_date ?: '—'),
                ];
            })
            ->values()
            ->all();
    }

    protected function anonymizeRequestId(int $requestId): string
    {
        $secret = (string) config('app.key', 'mindlink-privacy-salt');

        return 'CASE-' . strtoupper(substr(hash_hmac('sha256', 'req:' . $requestId, $secret), 0, 8));
    }

    protected function normalizedStatus(CounsellingRequest $req): string
    {
        $status = (string) $req->status;

        if (in_array($status, ['Completed', 'Completed & Notified'], true) || $req->priority === 'Completed') {
            return 'Completed';
        }
        if (in_array($status, ['Approved', 'Confirmed'], true)) {
            return 'Approved';
        }
        if ($status === 'Cancelled') {
            return 'Cancelled';
        }
        if ($status === 'Declined') {
            return 'Declined';
        }

        return 'Under Review';
    }

    protected function normalizedSessionMode(CounsellingRequest $req): string
    {
        $mode = strtolower((string) ($req->appointment_mode ?: $req->session_mode));

        return str_contains($mode, 'online') ? 'Online' : 'In person';
    }

    protected function severityTier(CounsellingRequest $req): string
    {
        if ($req->severity_level === 'critical') {
            return 'Critical';
        }
        if ($req->severity_level === 'high' || $req->is_urgent_flagged) {
            return 'High Urgency';
        }
        if ($req->severity_level === 'moderate') {
            return 'Moderate';
        }

        return 'Standard';
    }

    protected function matchesPeriod(CounsellingRequest $req, string $period): bool
    {
        if ($period === 'all' || ! $req->created_at) {
            return true;
        }

        $days = match ($period) {
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            default => null,
        };

        return $days === null || $req->created_at->greaterThanOrEqualTo(now()->subDays($days));
    }

    protected function matchesMode(CounsellingRequest $req, string $mode): bool
    {
        if ($mode === 'all') {
            return true;
        }

        return $this->normalizedSessionMode($req) === $mode;
    }

    protected function normalizePeriod(string $period): string
    {
        return in_array($period, ['7d', '30d', '90d', 'all'], true) ? $period : 'all';
    }

    protected function normalizeMode(string $mode): string
    {
        return in_array($mode, ['all', 'In person', 'Online'], true) ? $mode : 'all';
    }

    protected function normalizeRequestType(string $type): string
    {
        return in_array($type, ['all', 'first_time', 'follow_up'], true) ? $type : 'all';
    }

    protected function percentage(int $part, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($part / $total) * 100, 1);
    }
}
