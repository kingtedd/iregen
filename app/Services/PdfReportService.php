<?php

namespace App\Services;

use App\Models\ReportJobModel;
use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class PdfReportService
{
    private SourceResolverService $resolver;
    private ReportJobModel $jobs;

    public function __construct(?SourceResolverService $resolver = null, ?ReportJobModel $jobs = null)
    {
        $this->resolver = $resolver ?? new SourceResolverService();
        $this->jobs = $jobs ?? new ReportJobModel();
    }

    /**
     * @param array<string, mixed> $template
     * @param array<string, mixed> $job
     * @param array<string, mixed> $parameters
     */
    public function generate(array $template, array $job, array $parameters = []): string
    {
        $jobId = (string) ($job['id'] ?? '');
        if ($jobId === '') {
            throw new \InvalidArgumentException('Report job id is required.');
        }

        $this->jobs->update($jobId, [
            'status' => 'processing',
            'started_at' => date('Y-m-d H:i:s'),
            'error_message' => null,
        ]);

        try {
            // Check if template has ReportBro template
            $reportbroTemplate = $template['reportbro_template'] ?? null;
            
            if ($reportbroTemplate !== null && is_array($reportbroTemplate)) {
                // Use ReportBro template with mpdf
                $html = $this->renderReportBroTemplate($reportbroTemplate, $parameters);
                $binary = $this->buildPdfWithMpdf($html, $template);
            } else {
                // Fallback to legacy content blocks
                $blocks = $this->resolveBlocks($template['content_blocks'] ?? [], $parameters);
                $mergeFields = $this->buildTemplateMergeFields($blocks, $parameters);
                $text = $this->renderText($template, $blocks, $mergeFields);
                $binary = $this->buildPdfBinary($text);
            }

            $reportsDir = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'reports';
            if (! is_dir($reportsDir)) {
                mkdir($reportsDir, 0775, true);
            }

            $filename = $jobId . '.pdf';
            $absolutePath = $reportsDir . DIRECTORY_SEPARATOR . $filename;
            file_put_contents($absolutePath, $binary);

            $relativePath = 'reports/' . $filename;

            $this->jobs->update($jobId, [
                'status' => 'completed',
                'file_path' => $relativePath,
                'completed_at' => date('Y-m-d H:i:s'),
                'error_message' => null,
            ]);

            return $relativePath;
        } catch (\Throwable $exception) {
            $this->jobs->update($jobId, [
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'completed_at' => date('Y-m-d H:i:s'),
            ]);

            throw $exception;
        }
    }

    /**
     * @param mixed $rawBlocks
     * @param array<string, mixed> $parameters
     * @return list<array<string, mixed>>
     */
    private function resolveBlocks(mixed $rawBlocks, array $parameters): array
    {
        if (! is_array($rawBlocks)) {
            return [];
        }

        $blocks = [];

        foreach ($rawBlocks as $config) {
            if (! is_array($config)) {
                continue;
            }

            $type = (string) ($config['type'] ?? 'table');
            $sourceType = (string) ($config['source_type'] ?? 'static');
            $sourceId = (string) ($config['source_id'] ?? '');

            $block = [
                'type' => $type,
                'merge_key' => $this->sanitizeMergeKey((string) ($config['merge_key'] ?? '')),
                'title' => $config['title'] ?? null,
                'subtitle' => $config['subtitle'] ?? null,
                'columns' => [],
                'rows' => [],
                'stats' => [],
                'content' => (string) ($config['content'] ?? ''),
            ];

            if ($sourceType === 'static') {
                $block['rows'] = is_array($config['rows'] ?? null) ? $config['rows'] : [];
                $block['stats'] = is_array($config['stats'] ?? null) ? $config['stats'] : [];
                $block['columns'] = is_array($config['columns'] ?? null) ? $config['columns'] : [];
                $blocks[] = $block;
                continue;
            }

            if ($sourceId === '') {
                $block['content'] = 'Missing source id for block.';
                $blocks[] = $block;
                continue;
            }

            $resolved = $this->resolver->resolve($sourceType, $sourceId, $parameters);
            if ($resolved['error'] !== null) {
                $block['content'] = 'Data error: ' . $resolved['error'];
                $blocks[] = $block;
                continue;
            }

            $rows = $resolved['rows'];
            $detectedColumns = $resolved['columns'];

            $block['rows'] = $rows;
            $block['columns'] = $this->buildColumns($config['columns'] ?? [], $detectedColumns);

            if ($type === 'stats') {
                $block['stats'] = $this->rowsToStats($rows);
            }

            $blocks[] = $block;
        }

        return $blocks;
    }

    /**
     * @param mixed $configured
     * @param list<string> $detected
     * @return list<array<string, string>>
     */
    private function buildColumns(mixed $configured, array $detected): array
    {
        if (is_array($configured) && $configured !== []) {
            $columns = [];

            foreach ($configured as $column) {
                if (is_string($column)) {
                    $columns[] = [
                        'key' => $column,
                        'label' => ucwords(str_replace('_', ' ', $column)),
                    ];
                    continue;
                }

                if (is_array($column) && isset($column['key'])) {
                    $key = (string) $column['key'];
                    $columns[] = [
                        'key' => $key,
                        'label' => (string) ($column['label'] ?? ucwords(str_replace('_', ' ', $key))),
                    ];
                }
            }

            return $columns;
        }

        $columns = [];
        foreach ($detected as $key) {
            $columns[] = [
                'key' => $key,
                'label' => ucwords(str_replace('_', ' ', $key)),
            ];
        }

        return $columns;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function rowsToStats(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $firstRow = $rows[0];
        $stats = [];

        foreach ($firstRow as $key => $value) {
            $stats[] = [
                'label' => ucwords(str_replace('_', ' ', (string) $key)),
                'value' => $value,
            ];
        }

        return $stats;
    }

    /**
     * @param array<string, mixed> $template
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed> $mergeFields
     */
    private function renderText(array $template, array $blocks, array $mergeFields): string
    {
        $lines = [];

        $lines[] = 'Report';
        $lines[] = 'Generated: ' . date('Y-m-d H:i:s');
        $lines[] = 'Template: ' . (string) ($template['name'] ?? '-');
        $lines[] = str_repeat('-', 68);

        $cover = is_array($template['cover_page'] ?? null) ? $template['cover_page'] : [];
        if (($cover['title'] ?? '') !== '') {
            $lines[] = 'Title: ' . $this->replaceMergeFields((string) $cover['title'], $mergeFields);
        }

        if (($cover['subtitle'] ?? '') !== '') {
            $lines[] = 'Subtitle: ' . $this->replaceMergeFields((string) $cover['subtitle'], $mergeFields);
        }

        $lines[] = str_repeat('-', 68);

        foreach ($blocks as $index => $block) {
            $lines[] = 'Block ' . ($index + 1) . ': ' . (string) ($block['title'] ?? ('Section ' . ($index + 1)));

            if (($block['subtitle'] ?? '') !== '') {
                $lines[] = '  ' . $this->replaceMergeFields((string) $block['subtitle'], $this->blockMergeFields($block, $mergeFields));
            }

            $type = (string) ($block['type'] ?? 'table');
            $lines[] = '  Type: ' . $type;

            if ($type === 'text') {
                $text = trim($this->replaceMergeFields((string) ($block['content'] ?? ''), $this->blockMergeFields($block, $mergeFields)));
                $lines[] = $text === '' ? '  (empty text block)' : '  ' . $text;
                $lines[] = '';
                continue;
            }

            $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
            $lines[] = '  Rows: ' . count($rows);

            if ($type === 'stats') {
                $stats = is_array($block['stats'] ?? null) ? $block['stats'] : [];
                foreach ($stats as $stat) {
                    if (! is_array($stat)) {
                        continue;
                    }

                    $label = (string) ($stat['label'] ?? '-');
                    $value = $stat['value'] ?? null;
                    $lines[] = '  - ' . $label . ': ' . (is_scalar($value) || $value === null ? (string) $value : json_encode($value));
                }
            } else {
                $previewRows = array_slice($rows, 0, 5);
                foreach ($previewRows as $previewRow) {
                    if (! is_array($previewRow)) {
                        continue;
                    }

                    $lines[] = '  - ' . json_encode($previewRow);
                }
            }

            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function buildPdfBinary(string $text): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

        $contentLines = [];
        foreach ($lines as $line) {
            $chunks = str_split((string) $line, 95);
            if ($chunks === []) {
                $chunks = [''];
            }

            foreach ($chunks as $chunk) {
                $contentLines[] = $chunk;
            }
        }

        $streamParts = [
            'BT',
            '/F1 10 Tf',
            '14 TL',
            '40 800 Td',
        ];

        foreach ($contentLines as $line) {
            $streamParts[] = '(' . $this->escapePdfText($line) . ') Tj';
            $streamParts[] = 'T*';
        }

        $streamParts[] = 'ET';

        $stream = implode("\n", $streamParts);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . ' >>' . "\n" . 'stream' . "\n" . $stream . "\n" . 'endstream',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $objectNumber = $index + 1;
            $offsets[$objectNumber] = strlen($pdf);
            $pdf .= $objectNumber . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref' . "\n";
        $pdf .= '0 ' . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$i]) . "\n";
        }

        $pdf .= 'trailer' . "\n";
        $pdf .= '<< /Size ' . (count($objects) + 1) . ' /Root 1 0 R >>' . "\n";
        $pdf .= 'startxref' . "\n";
        $pdf .= $xrefOffset . "\n";
        $pdf .= '%%EOF';

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace('(', '\\(', $text);
        $text = str_replace(')', '\\)', $text);
        return preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', '?', $text) ?? '';
    }

    /**
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>
     */
    private function buildTemplateMergeFields(array $blocks, array $parameters): array
    {
        $fields = [];
        $fields['params'] = $parameters;

        foreach ($parameters as $key => $value) {
            if (! is_string($key) || $key === '' || ! $this->isMergeScalar($value)) {
                continue;
            }

            $normalized = $this->sanitizeMergeKey($key);
            if ($normalized === '') {
                continue;
            }

            $fields[$normalized] = $value;
            $fields['param_' . $normalized] = $value;
        }

        foreach ($blocks as $index => $block) {
            $prefixes = ['block' . ($index + 1)];
            $mergeKey = $this->sanitizeMergeKey((string) ($block['merge_key'] ?? ''));
            if ($mergeKey !== '') {
                $prefixes[] = $mergeKey;
            }

            $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
            $fields[$prefixes[0] . '_rows_count'] = count($rows);
            if ($mergeKey !== '') {
                $fields[$mergeKey . '_rows_count'] = count($rows);
            }

            $first = $rows[0] ?? null;
            $fields[$prefixes[0]] = [
                'rows_count' => count($rows),
                'first' => is_array($first) ? $first : [],
            ];
            if ($mergeKey !== '') {
                $fields[$mergeKey] = [
                    'rows_count' => count($rows),
                    'first' => is_array($first) ? $first : [],
                ];
            }
            if (! is_array($first)) {
                continue;
            }

            foreach ($first as $key => $value) {
                if (! is_string($key) || ! $this->isMergeScalar($value)) {
                    continue;
                }

                $normalized = $this->sanitizeMergeKey($key);
                if ($normalized === '') {
                    continue;
                }

                foreach ($prefixes as $prefix) {
                    $fields[$prefix . '_' . $normalized] = $value;
                }
            }
        }

        return $fields;
    }

    /**
     * @param array<string, mixed> $block
     * @param array<string, mixed> $global
     * @return array<string, mixed>
     */
    private function blockMergeFields(array $block, array $global): array
    {
        $fields = $global;
        $rows = is_array($block['rows'] ?? null) ? $block['rows'] : [];
        $fields['rows_count'] = count($rows);

        $first = $rows[0] ?? null;
        $fields['first'] = is_array($first) ? $first : [];
        if (! is_array($first)) {
            return $fields;
        }

        foreach ($first as $key => $value) {
            if (! is_string($key) || ! $this->isMergeScalar($value)) {
                continue;
            }

            $normalized = $this->sanitizeMergeKey($key);
            if ($normalized === '') {
                continue;
            }

            $fields[$normalized] = $value;
            $fields['first_' . $normalized] = $value;
        }

        return $fields;
    }

    /**
     * Supports both {field_key} and {{field_key}} placeholders.
     *
     * @param array<string, mixed> $fields
     */
    private function replaceMergeFields(string $text, array $fields): string
    {
        return (string) preg_replace_callback('/\{\{?\s*([a-zA-Z0-9_.]+)\s*\}?\}/', function (array $matches) use ($fields): string {
            $key = (string) ($matches[1] ?? '');
            if ($key === '') {
                return (string) ($matches[0] ?? '');
            }

            $value = $this->resolveMergeTokenValue($fields, $key);
            if ($value === null) {
                return (string) ($matches[0] ?? '');
            }

            return $value === null ? '' : (string) $value;
        }, $text);
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function resolveMergeTokenValue(array $fields, string $key): ?string
    {
        if (array_key_exists($key, $fields) && $this->isMergeScalar($fields[$key])) {
            $value = $fields[$key];
            return $value === null ? '' : (string) $value;
        }

        if (! str_contains($key, '.')) {
            return null;
        }

        $current = $fields;
        foreach (explode('.', $key) as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        if (! $this->isMergeScalar($current)) {
            return null;
        }

        return $current === null ? '' : (string) $current;
    }

    private function sanitizeMergeKey(string $value): string
    {
        $key = strtolower(trim($value));
        $key = preg_replace('/[^a-z0-9_]+/', '_', $key) ?? '';
        return trim($key, '_');
    }

    private function isMergeScalar(mixed $value): bool
    {
        return is_scalar($value) || $value === null;
    }

    // ── ReportBro + mpdf methods ─────────────────────────────────────────

    /**
     * Render a ReportBro template JSON into HTML for mpdf.
     *
     * @param array<string, mixed> $reportbroTemplate
     * @param array<string, mixed> $parameters
     */
    private function renderReportBroTemplate(array $reportbroTemplate, array $parameters): string
    {
        $report = $reportbroTemplate['report'] ?? $reportbroTemplate;
        $sections = $report['sections'] ?? [];
        $styles = $report['styles'] ?? [];
        $patternData = $report['patternData'] ?? [];

        $data = array_merge($patternData, $parameters);

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8">';
        $html .= '<style>';
        $html .= $this->buildReportBroCss($styles);
        $html .= '</style></head><body>';

        foreach ($sections as $section) {
            $html .= $this->renderReportBroSection($section, $data);
        }

        $html .= '</body></html>';

        return $html;
    }

    /**
     * Build CSS from ReportBro styles config.
     *
     * @param array<string, mixed> $styles
     */
    private function buildReportBroCss(array $styles): string
    {
        $css = '
            body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1e293b; margin: 0; padding: 0; }
            .rb-section { margin-bottom: 10px; }
            .rb-band { padding: 4px 0; }
            .rb-text { display: inline-block; }
            .rb-table { width: 100%; border-collapse: collapse; margin: 8px 0; }
            .rb-table th { background: #1e3a5f; color: #fff; padding: 6px 8px; text-align: left; font-size: 9pt; }
            .rb-table td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; font-size: 9pt; }
            .rb-table tr:nth-child(even) { background: #f8fafc; }
            .rb-image { max-width: 100%; }
            .rb-line { border-top: 1px solid #cbd5e1; margin: 6px 0; }
            .rb-page-break { page-break-after: always; }
            .rb-cover { text-align: center; padding: 80px 40px; }
            .rb-cover h1 { font-size: 28pt; color: #1e3a5f; margin-bottom: 12px; }
            .rb-cover h2 { font-size: 14pt; color: #64748b; font-weight: normal; }
            .rb-cover .meta { font-size: 9pt; color: #94a3b8; margin-top: 40px; }
            .rb-toc { margin: 20px 0; }
            .rb-toc h2 { font-size: 14pt; color: #1e3a5f; margin-bottom: 14px; }
            .rb-toc-item { display: block; padding: 4px 0; border-bottom: 1px dotted #cbd5e1; font-size: 10pt; }
            .rb-stats-grid { display: flex; gap: 12px; flex-wrap: wrap; margin: 10px 0; }
            .rb-stat-card { flex: 1; min-width: 100px; background: #f1f5f9; border-left: 4px solid #3b82f6; padding: 12px 14px; border-radius: 4px; }
            .rb-stat-value { font-size: 18pt; font-weight: bold; color: #1e3a5f; }
            .rb-stat-label { font-size: 8pt; color: #64748b; margin-top: 2px; }
        ';

        foreach ($styles as $name => $style) {
            if (is_array($style)) {
                $css .= '.' . $name . ' { ';
                foreach ($style as $prop => $val) {
                    $cssProp = $this->camelToKebab((string) $prop);
                    $css .= $cssProp . ': ' . $val . '; ';
                }
                $css .= '} ';
            }
        }

        return $css;
    }

    /**
     * Render a single ReportBro section.
     *
     * @param array<string, mixed> $section
     * @param array<string, mixed> $data
     */
    private function renderReportBroSection(array $section, array $data): string
    {
        $html = '';
        $bandType = (string) ($section['bandType'] ?? 'detail');
        $elements = $section['elements'] ?? [];

        if ($bandType === 'header' || $bandType === 'footer') {
            $html .= '<div class="rb-band rb-' . $bandType . '">';
        } else {
            $html .= '<div class="rb-section rb-' . $bandType . '">';
        }

        foreach ($elements as $element) {
            $html .= $this->renderReportBroElement($element, $data);
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Render a single ReportBro element.
     *
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderReportBroElement(array $element, array $data): string
    {
        $type = (string) ($element['type'] ?? 'text');
        $style = $this->buildInlineStyle($element);

        switch ($type) {
            case 'text':
                return $this->renderTextElement($element, $data, $style);

            case 'table':
                return $this->renderTableElement($element, $data, $style);

            case 'image':
                return $this->renderImageElement($element, $data, $style);

            case 'line':
                return '<div class="rb-line" style="' . $style . '"></div>';

            case 'page-break':
                return '<div class="rb-page-break"></div>';

            case 'section':
                $html = '';
                foreach ($element['elements'] ?? [] as $child) {
                    $html .= $this->renderReportBroElement($child, $data);
                }
                return $html;

            case 'cover':
                return $this->renderCoverElement($element, $data, $style);

            case 'toc':
                return $this->renderTocElement($element, $data, $style);

            case 'stats':
                return $this->renderStatsElement($element, $data, $style);

            default:
                return '';
        }
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderTextElement(array $element, array $data, string $style): string
    {
        $content = (string) ($element['content'] ?? $element['text'] ?? '');
        $content = $this->replaceMergeFields($content, $data);
        $tag = (string) ($element['tag'] ?? 'div');
        $class = (string) ($element['class'] ?? 'rb-text');

        return '<' . $tag . ' class="' . $class . '" style="' . $style . '">' . $content . '</' . $tag . '>';
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderTableElement(array $element, array $data, string $style): string
    {
        $columns = $element['columns'] ?? [];
        $sourceType = (string) ($element['source_type'] ?? 'static');
        $sourceId = (string) ($element['source_id'] ?? '');
        $rows = $element['rows'] ?? [];

        if ($sourceType !== 'static' && $sourceId !== '') {
            $resolved = $this->resolver->resolve($sourceType, $sourceId, $data);
            if ($resolved['error'] === null) {
                $rows = $resolved['rows'];
                if (empty($columns) && !empty($resolved['columns'])) {
                    $columns = array_map(fn($k) => ['key' => $k, 'label' => ucwords(str_replace('_', ' ', $k))], $resolved['columns']);
                }
            }
        }

        if (empty($rows)) {
            return '<div class="rb-text" style="' . $style . '">(No data)</div>';
        }

        $html = '<table class="rb-table" style="' . $style . '">';

        if (!empty($columns)) {
            $html .= '<thead><tr>';
            foreach ($columns as $col) {
                $label = is_array($col) ? ($col['label'] ?? $col['key'] ?? '') : $col;
                $html .= '<th>' . htmlspecialchars((string) $label) . '</th>';
            }
            $html .= '</tr></thead>';
        }

        $html .= '<tbody>';
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $html .= '<tr>';
            $cols = !empty($columns) ? $columns : array_keys($row);
            foreach ($cols as $col) {
                $key = is_array($col) ? ($col['key'] ?? '') : $col;
                $value = $row[$key] ?? '';
                $html .= '<td>' . htmlspecialchars((string) $value) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderImageElement(array $element, array $data, string $style): string
    {
        $src = (string) ($element['src'] ?? $element['url'] ?? '');
        $src = $this->replaceMergeFields($src, $data);
        $alt = (string) ($element['alt'] ?? '');
        $width = $element['width'] ?? '';
        $height = $element['height'] ?? '';

        $imgStyle = $style;
        if ($width) $imgStyle .= ' width: ' . $width . 'px;';
        if ($height) $imgStyle .= ' height: ' . $height . 'px;';

        return '<img class="rb-image" src="' . htmlspecialchars($src) . '" alt="' . htmlspecialchars($alt) . '" style="' . $imgStyle . '" />';
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderCoverElement(array $element, array $data, string $style): string
    {
        $title = $this->replaceMergeFields((string) ($element['title'] ?? ''), $data);
        $subtitle = $this->replaceMergeFields((string) ($element['subtitle'] ?? ''), $data);
        $author = $this->replaceMergeFields((string) ($element['author'] ?? ''), $data);
        $bgColor = (string) ($element['background_color'] ?? '#1e3a5f');

        $html = '<div class="rb-cover" style="background-color: ' . $bgColor . '; color: #fff; ' . $style . '">';
        if ($title) $html .= '<h1>' . $title . '</h1>';
        if ($subtitle) $html .= '<h2>' . $subtitle . '</h2>';
        $html .= '<div class="meta">';
        $html .= 'Generated on ' . date('d F Y, H:i');
        if ($author) $html .= '<br>Prepared by: ' . $author;
        $html .= '</div></div>';
        $html .= '<div class="rb-page-break"></div>';

        return $html;
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderTocElement(array $element, array $data, string $style): string
    {
        $title = (string) ($element['title'] ?? 'Table of Contents');
        $items = $element['items'] ?? [];

        $html = '<div class="rb-toc" style="' . $style . '">';
        $html .= '<h2>' . htmlspecialchars($title) . '</h2>';

        foreach ($items as $i => $item) {
            $label = is_array($item) ? ($item['label'] ?? $item['title'] ?? '') : $item;
            $page = is_array($item) ? ($item['page'] ?? ($i + 2)) : ($i + 2);
            $html .= '<span class="rb-toc-item">' . ($i + 1) . '. ' . htmlspecialchars((string) $label) . ' <span style="float:right;color:#94a3b8;">' . $page . '</span></span>';
        }

        $html .= '</div>';
        $html .= '<div class="rb-page-break"></div>';

        return $html;
    }

    /**
     * @param array<string, mixed> $element
     * @param array<string, mixed> $data
     */
    private function renderStatsElement(array $element, array $data, string $style): string
    {
        $stats = $element['stats'] ?? [];
        $sourceType = (string) ($element['source_type'] ?? 'static');
        $sourceId = (string) ($element['source_id'] ?? '');

        if ($sourceType !== 'static' && $sourceId !== '') {
            $resolved = $this->resolver->resolve($sourceType, $sourceId, $data);
            if ($resolved['error'] === null && !empty($resolved['rows'])) {
                $stats = $this->rowsToStats($resolved['rows']);
            }
        }

        if (empty($stats)) {
            return '<div class="rb-text" style="' . $style . '">(No stats data)</div>';
        }

        $html = '<div class="rb-stats-grid" style="' . $style . '">';
        foreach ($stats as $stat) {
            $label = (string) ($stat['label'] ?? '-');
            $value = $stat['value'] ?? '';
            $html .= '<div class="rb-stat-card">';
            $html .= '<div class="rb-stat-value">' . htmlspecialchars((string) $value) . '</div>';
            $html .= '<div class="rb-stat-label">' . htmlspecialchars($label) . '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Build inline CSS from element style config.
     *
     * @param array<string, mixed> $element
     */
    private function buildInlineStyle(array $element): string
    {
        $style = '';
        $styleConfig = $element['style'] ?? [];

        if (is_array($styleConfig)) {
            foreach ($styleConfig as $prop => $val) {
                $cssProp = $this->camelToKebab((string) $prop);
                $style .= $cssProp . ': ' . $val . '; ';
            }
        }

        if (isset($element['font_size'])) $style .= 'font-size: ' . $element['font_size'] . 'pt; ';
        if (isset($element['color'])) $style .= 'color: ' . $element['color'] . '; ';
        if (isset($element['background_color'])) $style .= 'background-color: ' . $element['background_color'] . '; ';
        if (isset($element['text_align'])) $style .= 'text-align: ' . $element['text_align'] . '; ';
        if (isset($element['width'])) $style .= 'width: ' . $element['width'] . 'px; ';
        if (isset($element['height'])) $style .= 'height: ' . $element['height'] . 'px; ';

        return $style;
    }

    /**
     * Build PDF using mpdf library.
     *
     * @param string $html
     * @param array<string, mixed> $template
     */
    private function buildPdfWithMpdf(string $html, array $template): string
    {
        $pageSize = (string) ($template['page_size'] ?? 'A4');
        $orientation = (string) ($template['orientation'] ?? 'portrait');

        $defaultConfig = (new ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $mpdfConfig = [
            'mode' => 'utf-8',
            'format' => $pageSize,
            'orientation' => $orientation === 'landscape' ? 'L' : 'P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 20,
            'margin_bottom' => 20,
            'margin_header' => 9,
            'margin_footer' => 9,
            'fontDir' => array_merge($fontDirs, [
                WRITEPATH . 'fonts',
            ]),
            'fontdata' => $fontData,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
        ];

        $mpdf = new Mpdf($mpdfConfig);

        // Set metadata
        $mpdf->SetTitle((string) ($template['name'] ?? 'Report'));
        $mpdf->SetAuthor('iRegen System');
        $mpdf->SetCreator('iRegen Report Generator');

        // Add header if configured
        $headerConfig = $template['header_config'] ?? [];
        if (!empty($headerConfig['content'])) {
            $headerHtml = '<div style="text-align: center; font-size: 9pt; color: #64748b;">';
            $headerHtml .= htmlspecialchars((string) $headerConfig['content']);
            $headerHtml .= '</div>';
            $mpdf->SetHTMLHeader($headerHtml);
        }

        // Add footer if configured
        $footerConfig = $template['footer_config'] ?? [];
        if (!empty($footerConfig['content'])) {
            $footerHtml = '<div style="text-align: center; font-size: 8pt; color: #94a3b8;">';
            $footerHtml .= htmlspecialchars((string) $footerConfig['content']);
            if (!empty($footerConfig['show_page_number'])) {
                $footerHtml .= ' | Page {PAGENO} of {nbpg}';
            }
            $footerHtml .= '</div>';
            $mpdf->SetHTMLFooter($footerHtml);
        } elseif (!empty($footerConfig['show_page_number'])) {
            $mpdf->SetHTMLFooter('<div style="text-align: center; font-size: 8pt; color: #94a3b8;">Page {PAGENO} of {nbpg}</div>');
        }

        // Write HTML content
        $mpdf->WriteHTML($html);

        // Output as string
        return $mpdf->Output('', 'S');
    }

    /**
     * Convert camelCase to kebab-case for CSS properties.
     */
    private function camelToKebab(string $str): string
    {
        return strtolower(preg_replace('/([a-z])([A-Z])/', '$1-$2', $str) ?? $str);
    }
}
