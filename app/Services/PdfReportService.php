<?php

namespace App\Services;

use App\Models\ReportJob;
use App\Models\ReportTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Generates PDF reports from a ReportTemplate + resolved data blocks.
 *
 * Each content_block in the template has:
 *   type         – "table" | "stats" | "text"
 *   title        – section heading
 *   subtitle     – optional sub-heading
 *   source_type  – "table_view" | "manipulation" | "analysis" | "static"
 *   source_id    – UUID of the source record (for dynamic blocks)
 *   columns      – for type=table: [{key, label}]
 *   content      – for type=text: raw text string
 *   stats        – for type=stats: [{label, value}] (static) or auto-computed
 */
class PdfReportService
{
    public function __construct(private SourceResolverService $resolver) {}

    /**
     * Generate a PDF from a template, persist to storage, update job.
     */
    public function generate(ReportTemplate $template, ReportJob $job, array $parameters = []): string
    {
        $job->update(['status' => 'processing', 'started_at' => now()]);

        try {
            $blocks = $this->resolveBlocks($template->content_blocks ?? [], $parameters);

            $html = view('pdf.report', [
                'cover'       => $template->cover_page ?? [],
                'header'      => $template->header_config ?? [],
                'footer'      => $template->footer_config ?? [],
                'blocks'      => $blocks,
                'include_toc' => $template->include_toc ?? false,
            ])->render();

            $pdf = Pdf::loadHTML($html)
                ->setPaper($template->page_size ?? 'a4', $template->orientation ?? 'portrait');

            $filename = 'reports/' . $job->id . '.pdf';
            Storage::put($filename, $pdf->output());

            $job->update([
                'status'       => 'completed',
                'file_path'    => $filename,
                'completed_at' => now(),
            ]);

            return $filename;

        } catch (\Throwable $e) {
            $job->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Resolve each content block — fetch data rows from the configured source.
     */
    private function resolveBlocks(array $blockConfigs, array $parameters): array
    {
        $blocks = [];

        foreach ($blockConfigs as $cfg) {
            $block = [
                'type'     => $cfg['type'] ?? 'table',
                'title'    => $cfg['title'] ?? null,
                'subtitle' => $cfg['subtitle'] ?? null,
            ];

            $sourceType = $cfg['source_type'] ?? 'static';
            $sourceId   = $cfg['source_id'] ?? null;

            if ($sourceType === 'static') {
                // Static data embedded in template config
                $block['rows']    = $cfg['rows'] ?? [];
                $block['columns'] = $cfg['columns'] ?? [];
                $block['stats']   = $cfg['stats'] ?? [];
                $block['content'] = $cfg['content'] ?? '';
            } elseif ($sourceType === 'table_view') {
                // Fetch via TableView data endpoint logic
                $result = $this->resolver->resolve('manipulation', $sourceId, $parameters);
                $block['rows']    = $result['rows'];
                $block['columns'] = $this->buildColumns($cfg['columns'] ?? [], $result['columns']);
            } else {
                // manipulation / analysis / api
                $result = $this->resolver->resolve($sourceType, $sourceId, $parameters);
                $block['rows']    = $result['rows'];
                $block['columns'] = $this->buildColumns($cfg['columns'] ?? [], $result['columns']);

                // Auto-build stats from aggregation rows if type=stats
                if ($block['type'] === 'stats' && !empty($block['rows'])) {
                    $block['stats'] = $this->rowsToStats($block['rows']);
                }
            }

            $blocks[] = $block;
        }

        return $blocks;
    }

    private function buildColumns(array $configured, array $detected): array
    {
        if (!empty($configured)) {
            return array_map(fn ($c) => is_string($c) ? ['key' => $c, 'label' => ucwords(str_replace('_', ' ', $c))] : $c, $configured);
        }
        return array_map(fn ($k) => ['key' => $k, 'label' => ucwords(str_replace('_', ' ', $k))], $detected);
    }

    private function rowsToStats(array $rows): array
    {
        // Flatten first row key=>value pairs into stat cards
        $stats = [];
        foreach ($rows[0] ?? [] as $key => $value) {
            $stats[] = ['label' => ucwords(str_replace('_', ' ', $key)), 'value' => $value];
        }
        return $stats;
    }
}
