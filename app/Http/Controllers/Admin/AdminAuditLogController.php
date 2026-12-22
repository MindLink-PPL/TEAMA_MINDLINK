<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataAccessAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAuditLogController extends Controller
{
    /**
     * Display data-access audit logs for administrators (PBI #32).
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $baseQuery = $this->applyFilters(DataAccessAuditLog::query(), $filters);

        $totalEvents = (clone $baseQuery)->count();
        $allowedCount = (clone $baseQuery)->where('outcome', 'allowed')->count();
        $deniedCount = (clone $baseQuery)->where('outcome', 'denied')->count();
        $uniqueActors = (clone $baseQuery)->whereNotNull('actor_id')->distinct('actor_id')->count('actor_id');

        $logs = $baseQuery
            ->orderByDesc('accessed_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'filters' => $filters,
            'kpis' => [
                'total_events' => $totalEvents,
                'allowed_count' => $allowedCount,
                'denied_count' => $deniedCount,
                'unique_actors' => $uniqueActors,
            ],
        ]);
    }

    /**
     * Export filtered data-access audit logs as CSV for security auditing.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $logs = $this->applyFilters(DataAccessAuditLog::query(), $filters)
            ->orderByDesc('accessed_at')
            ->orderByDesc('id')
            ->limit(2000)
            ->get();

        $filename = 'mindlink-audit-logs-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            fputcsv($handle, [
                'Timestamp',
                'Actor',
                'Role',
                'Action',
                'Resource Type',
                'Resource Ref',
                'Outcome',
                'Method',
                'Route',
                'IP Address',
                'Context Summary',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, $this->sanitizeCsvRow([
                    $log->accessed_at?->format('Y-m-d H:i:s') ?? '',
                    $log->actor_label ?? 'System',
                    $log->actor_role ?? 'unknown',
                    $log->action,
                    $log->resource_type,
                    $log->resource_ref ?? '-',
                    strtoupper($log->outcome),
                    $log->http_method,
                    $log->route_name ?? '-',
                    $log->ip_address ?? '-',
                    $log->context_summary ?? '',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{outcome: string, actor_role: string, period: string, search: string}
     */
    protected function extractFilters(Request $request): array
    {
        $outcome = (string) $request->query('outcome', 'all');
        $actorRole = (string) $request->query('actor_role', 'all');
        $period = (string) $request->query('period', 'all');
        $search = trim((string) $request->query('search', ''));

        return [
            'outcome' => in_array($outcome, ['all', 'allowed', 'denied'], true) ? $outcome : 'all',
            'actor_role' => in_array($actorRole, ['all', 'admin', 'counsellor', 'student', 'guest'], true) ? $actorRole : 'all',
            'period' => in_array($period, ['all', '24h', '7d', '30d'], true) ? $period : 'all',
            'search' => mb_substr($search, 0, 100),
        ];
    }

    /**
     * @param  array{outcome: string, actor_role: string, period: string, search: string}  $filters
     */
    protected function applyFilters(Builder $query, array $filters): Builder
    {
        if ($filters['outcome'] !== 'all') {
            $query->where('outcome', $filters['outcome']);
        }

        if ($filters['actor_role'] !== 'all') {
            $query->where('actor_role', $filters['actor_role']);
        }

        if ($filters['period'] !== 'all') {
            $cutoff = match ($filters['period']) {
                '24h' => now()->subHours(24),
                '7d' => now()->subDays(7),
                '30d' => now()->subDays(30),
                default => null,
            };

            if ($cutoff) {
                $query->where('accessed_at', '>=', $cutoff);
            }
        }

        if ($filters['search'] !== '') {
            $term = $filters['search'];
            $query->where(function (Builder $q) use ($term) {
                $q->where('actor_label', 'like', "%{$term}%")
                    ->orWhere('action', 'like', "%{$term}%")
                    ->orWhere('resource_type', 'like', "%{$term}%")
                    ->orWhere('resource_ref', 'like', "%{$term}%")
                    ->orWhere('route_name', 'like', "%{$term}%")
                    ->orWhere('context_summary', 'like', "%{$term}%");
            });
        }

        return $query;
    }

    /**
     * Neutralize spreadsheet formula prefixes to prevent CSV injection.
     *
     * @param  array<int, string>  $row
     * @return array<int, string>
     */
    protected function sanitizeCsvRow(array $row): array
    {
        return array_map(function (string $value): string {
            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }
}
