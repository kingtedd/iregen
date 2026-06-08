<?php

namespace App\Services;

use App\Models\ReportJobModel;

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
            $blocks = $this->resolveBlocks($template['content_blocks'] ?? [], $parameters);
            $mergeFields = $this->buildTemplateMergeFields($blocks, $parameters);
            $text = $this->renderText($template, $blocks, $mergeFields);
            $binary = $this->buildPdfBinary($text);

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
}
