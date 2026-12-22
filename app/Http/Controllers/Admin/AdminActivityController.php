<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnonymizedActivitySummaryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminActivityController extends Controller
{
    /**
     * Display anonymized counselling activity summaries for administrators (PBI #30).
     */
    public function index(Request $request, AnonymizedActivitySummaryService $summaryService): View
    {
        $summary = $summaryService->summarize([
            'period' => (string) $request->query('period', 'all'),
            'mode' => (string) $request->query('mode', 'all'),
            'request_type' => (string) $request->query('request_type', 'all'),
        ]);

        return view('admin.activity.index', [
            'summary' => $summary,
            'filters' => $summary['filters'],
            'kpis' => $summary['kpis'],
            'statusBreakdown' => $summary['status_breakdown'],
            'modeBreakdown' => $summary['mode_breakdown'],
            'severityBreakdown' => $summary['severity_breakdown'],
            'weeklyTrend' => $summary['weekly_trend'],
            'anonymizedRecords' => $summary['anonymized_records'],
        ]);
    }
}
