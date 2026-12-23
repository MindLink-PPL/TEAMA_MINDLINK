<?php

namespace App\Services;

class SimplePdfBuilder
{
    private const PAGE_WIDTH = 595;
    private const PAGE_HEIGHT = 842;
    private const MARGIN_X = 42;
    private const CONTENT_WIDTH = 511;

    /** @var array<int, string> */
    private array $pages = [];
    private string $currentStream = '';
    private float $cursorY = 795;

    /**
     * Render a structured platform report payload into a binary PDF 1.4 document.
     *
     * @param  array<string, mixed>  $report
     */
    public function renderReport(array $report): string
    {
        $this->pages = [];
        $this->startPage();

        $meta = $report['meta'] ?? [];
        $this->drawHeader($meta);
        $this->drawPrivacyNotice((string) ($meta['privacy_notice'] ?? ''));

        if (! empty($report['highlights'])) {
            $this->drawHighlights($report['highlights']);
        }

        foreach ($report['charts'] ?? [] as $chart) {
            $this->drawBarChart($chart);
        }

        foreach ($report['tables'] ?? [] as $table) {
            $this->drawTable($table);
        }

        $this->finishPage();

        return $this->compileDocument();
    }

    private function startPage(): void
    {
        $this->currentStream = '';
        $this->cursorY = self::PAGE_HEIGHT - 42;
    }

    private function finishPage(): void
    {
        if ($this->currentStream !== '') {
            $pageNum = count($this->pages) + 1;
            $this->drawText(
                self::MARGIN_X,
                26,
                "MindLink Platform Report - Anonymized Operational Summary (Page {$pageNum})",
                8,
                false,
                [0.45, 0.52, 0.60]
            );
            $this->pages[] = $this->currentStream;
            $this->currentStream = '';
        }
    }

    private function ensureSpace(float $neededHeight): void
    {
        if (($this->cursorY - $neededHeight) < 55) {
            $this->finishPage();
            $this->startPage();
        }
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function drawHeader(array $meta): void
    {
        $boxHeight = 82;
        $bottomY = $this->cursorY - $boxHeight;

        // Navy header banner (#0f2a4a)
        $this->fillRect(self::MARGIN_X, $bottomY, self::CONTENT_WIDTH, $boxHeight, [0.059, 0.165, 0.290]);

        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 24, (string) ($meta['title'] ?? 'MindLink Platform Report'), 16, true, [1, 1, 1]);
        $this->drawText(self::MARGIN_X + 16, $this->cursorY - 42, 'Topic: ' . ($meta['topic_label'] ?? 'Summary'), 10, false, [0.80, 0.94, 0.91]);
        $this->drawText(
            self::MARGIN_X + 16,
            $this->cursorY - 58,
            'Period: ' . ($meta['period_label'] ?? 'All') . '   |   Prepared for: ' . ($meta['sub_org'] ?? 'Telkom University'),
            9,
            false,
            [0.78, 0.84, 0.91]
        );
        $this->drawText(
            self::MARGIN_X + 16,
            $this->cursorY - 72,
            'Generated: ' . ($meta['generated_at'] ?? date('d M Y, H:i')),
            8,
            false,
            [0.65, 0.74, 0.84]
        );

        $this->cursorY = $bottomY - 12;
    }

    private function drawPrivacyNotice(string $notice): void
    {
        if ($notice === '') {
            return;
        }

        $boxHeight = 26;
        $bottomY = $this->cursorY - $boxHeight;
        $this->fillRect(self::MARGIN_X, $bottomY, self::CONTENT_WIDTH, $boxHeight, [0.902, 0.961, 0.941]);
        $this->strokeRect(self::MARGIN_X, $bottomY, self::CONTENT_WIDTH, $boxHeight, [0.655, 0.953, 0.816]);
        $this->drawText(self::MARGIN_X + 10, $bottomY + 9, 'PRIVACY: ' . $notice, 8.5, true, [0.059, 0.463, 0.431]);

        $this->cursorY = $bottomY - 16;
    }

    /**
     * @param  array<int, array{label: string, value: string, detail: string}>  $highlights
     */
    private function drawHighlights(array $highlights): void
    {
        $items = array_values($highlights);
        $count = count($items);
        if ($count === 0) {
            return;
        }

        $cols = min(4, $count);
        $gap = 8;
        $cardWidth = (self::CONTENT_WIDTH - ($gap * ($cols - 1))) / $cols;
        $cardHeight = 64;

        $this->ensureSpace($cardHeight + 16);
        $bottomY = $this->cursorY - $cardHeight;

        for ($i = 0; $i < $cols; $i++) {
            $item = $items[$i];
            $x = self::MARGIN_X + ($i * ($cardWidth + $gap));

            $this->fillRect($x, $bottomY, $cardWidth, $cardHeight, [0.973, 0.980, 0.988]);
            $this->strokeRect($x, $bottomY, $cardWidth, $cardHeight, [0.85, 0.89, 0.93]);

            $this->drawText($x + 8, $this->cursorY - 16, $this->truncate($item['label'], 24), 8, true, [0.35, 0.43, 0.52]);
            $this->drawText($x + 8, $this->cursorY - 36, $this->truncate($item['value'], 16), 15, true, [0.059, 0.165, 0.290]);
            $this->drawText($x + 8, $this->cursorY - 52, $this->truncate($item['detail'], 28), 7, false, [0.42, 0.49, 0.58]);
        }

        $this->cursorY = $bottomY - 18;
    }

    /**
     * @param  array{title: string, subtitle?: string, items: array<int, array{label: string, value: int, display_value: string, pct: int}>}  $chart
     */
    private function drawBarChart(array $chart): void
    {
        $items = $chart['items'] ?? [];
        $rowHeight = 20;
        $needed = 44 + (count($items) * $rowHeight);
        $this->ensureSpace($needed);

        $this->drawText(self::MARGIN_X, $this->cursorY, (string) ($chart['title'] ?? 'Chart'), 11.5, true, [0.059, 0.165, 0.290]);
        $this->cursorY -= 13;

        if (! empty($chart['subtitle'])) {
            $this->drawText(self::MARGIN_X, $this->cursorY, (string) $chart['subtitle'], 8.5, false, [0.42, 0.49, 0.58]);
            $this->cursorY -= 14;
        }

        $labelWidth = 155;
        $valueWidth = 85;
        $trackWidth = self::CONTENT_WIDTH - $labelWidth - $valueWidth - 12;
        $trackX = self::MARGIN_X + $labelWidth;

        foreach ($items as $item) {
            $pct = max(0, min(100, (int) ($item['pct'] ?? 0)));
            $barWidth = ($pct / 100) * $trackWidth;
            $barY = $this->cursorY - 4;

            $this->drawText(self::MARGIN_X, $this->cursorY, $this->truncate((string) $item['label'], 28), 8.5, false, [0.20, 0.27, 0.35]);
            $this->fillRect($trackX, $barY, $trackWidth, 11, [0.93, 0.95, 0.97]);
            if ($barWidth > 0) {
                $this->fillRect($trackX, $barY, max(3, $barWidth), 11, [0.078, 0.722, 0.651]);
            }
            $this->drawText($trackX + $trackWidth + 8, $this->cursorY, $this->truncate((string) $item['display_value'], 18), 8.5, true, [0.059, 0.165, 0.290]);

            $this->cursorY -= $rowHeight;
        }

        $this->cursorY -= 12;
    }

    /**
     * @param  array{title: string, headers: array<int, string>, rows: array<int, array<int, string>>}  $table
     */
    private function drawTable(array $table): void
    {
        $headers = $table['headers'] ?? [];
        $rows = $table['rows'] ?? [];
        $colCount = max(1, count($headers));
        $colWidth = self::CONTENT_WIDTH / $colCount;

        $this->ensureSpace(56);
        $this->drawText(self::MARGIN_X, $this->cursorY, (string) ($table['title'] ?? 'Summary Table'), 11.5, true, [0.059, 0.165, 0.290]);
        $this->cursorY -= 16;

        // Table header row
        $this->fillRect(self::MARGIN_X, $this->cursorY - 5, self::CONTENT_WIDTH, 18, [0.059, 0.165, 0.290]);
        foreach ($headers as $idx => $header) {
            $x = self::MARGIN_X + ($idx * $colWidth) + 6;
            $this->drawText($x, $this->cursorY, $this->truncate((string) $header, 24), 8.5, true, [1, 1, 1]);
        }
        $this->cursorY -= 20;

        foreach ($rows as $rowIndex => $row) {
            $this->ensureSpace(22);
            if ($rowIndex % 2 === 0) {
                $this->fillRect(self::MARGIN_X, $this->cursorY - 5, self::CONTENT_WIDTH, 17, [0.973, 0.980, 0.988]);
            }

            foreach ($row as $idx => $cell) {
                $x = self::MARGIN_X + ($idx * $colWidth) + 6;
                $this->drawText($x, $this->cursorY, $this->truncate((string) $cell, 28), 8.5, false, [0.18, 0.24, 0.32]);
            }
            $this->cursorY -= 18;
        }

        $this->cursorY -= 12;
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function fillRect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->currentStream .= sprintf(
            "%.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $w,
            $h
        );
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function strokeRect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->currentStream .= sprintf(
            "%.3F %.3F %.3F RG 0.8 w %.2F %.2F %.2F %.2F re S\n",
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $w,
            $h
        );
    }

    /**
     * @param  array{0: float, 1: float, 2: float}  $rgb
     */
    private function drawText(float $x, float $y, string $text, float $size, bool $bold, array $rgb): void
    {
        $font = $bold ? '/F2' : '/F1';
        $safe = $this->escapePdfText($text);

        $this->currentStream .= sprintf(
            "BT %s %.1F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $safe
        );
    }

    private function escapePdfText(string $text): string
    {
        $ascii = str_replace(['•', '–', '—', '→', '’', '“', '”'], ['-', '-', '-', '->', "'", '"', '"'], $text);
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $ascii) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function truncate(string $text, int $max): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 3) . '...' : $text;
    }

    private function compileDocument(): string
    {
        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageRefs = [];
        $nextObj = 5;

        foreach ($this->pages as $stream) {
            $pageObjId = $nextObj++;
            $contentObjId = $nextObj++;
            $pageRefs[] = "{$pageObjId} 0 R";

            $objects[$pageObjId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %d %d] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>",
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentObjId
            );
            $objects[$contentObjId] = sprintf(
                "<< /Length %d >>\nstream\n%s\nendstream",
                strlen($stream),
                $stream
            );
        }

        $objects[2] = sprintf("<< /Type /Pages /Kids [%s] /Count %d >>", implode(' ', $pageRefs), count($pageRefs));
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjects = count($objects) + 1;

        $pdf .= "xref\n0 {$totalObjects}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjects; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjects} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
