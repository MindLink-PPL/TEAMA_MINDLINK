<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PlatformReportService;
use App\Services\SimplePdfBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    /**
     * Display the report builder and live preview for administrators (PBI #31).
     */
    public function index(Request $request, PlatformReportService $reportService): View
    {
        $report = $reportService->build([
            'topic' => (string) $request->query('topic', 'all'),
            'period' => (string) $request->query('period', 'all'),
            'sub_org' => (string) $request->query('sub_org', ''),
        ]);

        return view('admin.reports.index', [
            'report' => $report,
            'topics' => PlatformReportService::TOPICS,
            'periods' => PlatformReportService::PERIOD_LABELS,
        ]);
    }

    /**
     * Generate and download a PDF report with charts and anonymized tables.
     */
    public function exportPdf(
        Request $request,
        PlatformReportService $reportService,
        SimplePdfBuilder $pdfBuilder
    ): Response {
        $report = $reportService->build([
            'topic' => (string) $request->query('topic', 'all'),
            'period' => (string) $request->query('period', 'all'),
            'sub_org' => (string) $request->query('sub_org', ''),
        ]);

        $pdfBinary = $pdfBuilder->renderReport($report);
        $filename = sprintf('mindlink-report-%s-%s.pdf', $report['meta']['topic'], now()->format('Y-m-d'));

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($pdfBinary),
        ]);
    }

    /**
     * Generate and download an anonymized CSV report for spreadsheet auditing.
     */
    public function exportCsv(Request $request, PlatformReportService $reportService): StreamedResponse
    {
        $report = $reportService->build([
            'topic' => (string) $request->query('topic', 'all'),
            'period' => (string) $request->query('period', 'all'),
            'sub_org' => (string) $request->query('sub_org', ''),
        ]);

        $filename = sprintf('mindlink-report-%s-%s.csv', $report['meta']['topic'], now()->format('Y-m-d'));

        return response()->streamDownload(function () use ($report) {
            $handle = fopen('php://output', 'w');
            if (! $handle) {
                return;
            }

            $meta = $report['meta'];
            fputcsv($handle, $this->sanitizeCsvRow(['Report Title', $meta['title']]));
            fputcsv($handle, $this->sanitizeCsvRow(['Topic', $meta['topic_label']]));
            fputcsv($handle, $this->sanitizeCsvRow(['Period', $meta['period_label']]));
            fputcsv($handle, $this->sanitizeCsvRow(['Prepared For', $meta['sub_org']]));
            fputcsv($handle, $this->sanitizeCsvRow(['Generated At', $meta['generated_at']]));
            fputcsv($handle, $this->sanitizeCsvRow(['Privacy Notice', $meta['privacy_notice']]));
            fputcsv($handle, []);

            fputcsv($handle, ['KEY HIGHLIGHTS']);
            fputcsv($handle, ['Metric', 'Value', 'Detail']);
            foreach ($report['highlights'] as $highlight) {
                fputcsv($handle, $this->sanitizeCsvRow([
                    $highlight['label'],
                    $highlight['value'],
                    $highlight['detail'],
                ]));
            }
            fputcsv($handle, []);

            foreach ($report['charts'] as $chart) {
                fputcsv($handle, $this->sanitizeCsvRow([strtoupper($chart['title'])]));
                fputcsv($handle, ['Label', 'Count', 'Formatted Value']);
                foreach ($chart['items'] as $item) {
                    fputcsv($handle, $this->sanitizeCsvRow([
                        $item['label'],
                        (string) $item['value'],
                        $item['display_value'],
                    ]));
                }
                fputcsv($handle, []);
            }

            foreach ($report['tables'] as $table) {
                fputcsv($handle, $this->sanitizeCsvRow([strtoupper($table['title'])]));
                fputcsv($handle, $this->sanitizeCsvRow($table['headers']));
                foreach ($table['rows'] as $row) {
                    fputcsv($handle, $this->sanitizeCsvRow($row));
                }
                fputcsv($handle, []);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize spreadsheet formula prefixes (=, +, -, @) to prevent CSV injection.
     *
     * @param  array<int, string|int|float>  $row
     * @return array<int, string>
     */
    protected function sanitizeCsvRow(array $row): array
    {
        return array_map(function ($cell) {
            $value = (string) $cell;
            if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }
}
