<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10pt; color: #1e293b; background: #fff; }

        /* Cover Page */
        .cover { width: 100%; height: 100%; min-height: 780px; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 60px 40px; background-color: {{ $cover['background_color'] ?? '#1e3a5f' }}; color: #fff; }
        .cover h1 { font-size: 28pt; font-weight: bold; margin-bottom: 12px; color: #fff; }
        .cover h2 { font-size: 14pt; font-weight: normal; color: rgba(255,255,255,0.8); margin-bottom: 40px; }
        .cover .meta { font-size: 9pt; color: rgba(255,255,255,0.6); margin-top: 60px; }
        .page-break { page-break-after: always; }

        /* Header / Footer */
        .page-header { padding: 8px 20px; border-bottom: 2px solid #e2e8f0; font-size: 8pt; color: #64748b; display: flex; justify-content: space-between; align-items: center; }
        .page-footer { padding: 8px 20px; border-top: 1px solid #e2e8f0; font-size: 8pt; color: #94a3b8; display: flex; justify-content: space-between; align-items: center; margin-top: 20px; }

        /* Content */
        .content { padding: 20px 20px 0; }

        /* Section / Block */
        .block { margin-bottom: 24px; }
        .block-title { font-size: 13pt; font-weight: bold; color: #1e3a5f; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 2px solid #3b82f6; }
        .block-subtitle { font-size: 9pt; color: #64748b; margin-bottom: 12px; }

        /* Data Table */
        table.data-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 16px; }
        table.data-table thead { background-color: #1e3a5f; color: #fff; }
        table.data-table thead th { padding: 7px 10px; text-align: left; font-weight: 600; white-space: nowrap; }
        table.data-table tbody tr:nth-child(even) { background-color: #f8fafc; }
        table.data-table tbody tr:nth-child(odd) { background-color: #fff; }
        table.data-table tbody td { padding: 6px 10px; border-bottom: 1px solid #e2e8f0; color: #334155; }

        /* Stats Block */
        .stats-grid { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
        .stat-card { flex: 1; min-width: 100px; background: #f1f5f9; border-left: 4px solid #3b82f6; padding: 12px 14px; border-radius: 4px; }
        .stat-card .stat-value { font-size: 18pt; font-weight: bold; color: #1e3a5f; }
        .stat-card .stat-label { font-size: 8pt; color: #64748b; margin-top: 2px; }

        /* Text Block */
        .text-block { font-size: 9.5pt; line-height: 1.6; color: #334155; margin-bottom: 16px; }

        /* TOC */
        .toc { margin-bottom: 24px; }
        .toc h2 { font-size: 14pt; font-weight: bold; margin-bottom: 14px; color: #1e3a5f; }
        .toc-item { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px dotted #cbd5e1; font-size: 9.5pt; }
        .toc-item .toc-page { color: #94a3b8; }
    </style>
</head>
<body>

{{-- Cover Page --}}
@if(!empty($cover['title']))
<div class="cover">
    <h1>{{ $cover['title'] }}</h1>
    @if(!empty($cover['subtitle']))
        <h2>{{ $cover['subtitle'] }}</h2>
    @endif
    <div class="meta">
        Generated on {{ now()->format('d F Y, H:i') }}<br>
        @if(!empty($cover['author'])) Prepared by: {{ $cover['author'] }} @endif
    </div>
</div>
<div class="page-break"></div>
@endif

{{-- Table of Contents --}}
@if($include_toc && count($blocks) > 0)
<div class="content">
    <div class="toc">
        <h2>Table of Contents</h2>
        @foreach($blocks as $i => $block)
            @if(!empty($block['title']))
            <div class="toc-item">
                <span>{{ ($i + 1) }}. {{ $block['title'] }}</span>
                <span class="toc-page">{{ $i + 2 }}</span>
            </div>
            @endif
        @endforeach
    </div>
</div>
<div class="page-break"></div>
@endif

{{-- Content Blocks --}}
@foreach($blocks as $block)
<div class="content">
    @if(!empty($header))
    <div class="page-header">
        <span>{{ $header['content'] ?? '' }}</span>
        @if(!empty($header['show_page_number'])) <span>{{ $loop->iteration + (($include_toc || !empty($cover['title'])) ? 1 : 0) }}</span> @endif
    </div>
    @endif

    <div class="block">
        @if(!empty($block['title']))
            <div class="block-title">{{ $block['title'] }}</div>
        @endif
        @if(!empty($block['subtitle']))
            <div class="block-subtitle">{{ $block['subtitle'] }}</div>
        @endif

        @php $type = $block['type'] ?? 'table'; @endphp

        @if($type === 'table' && !empty($block['rows']))
            <table class="data-table">
                <thead>
                    <tr>
                        @foreach($block['columns'] as $col)
                            <th>{{ $col['label'] ?? $col['key'] ?? $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($block['rows'] as $row)
                    <tr>
                        @foreach($block['columns'] as $col)
                            @php $key = $col['key'] ?? $col; @endphp
                            <td>{{ $row[$key] ?? '' }}</td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif($type === 'stats' && !empty($block['stats']))
            <div class="stats-grid">
                @foreach($block['stats'] as $stat)
                <div class="stat-card">
                    <div class="stat-value">{{ $stat['value'] }}</div>
                    <div class="stat-label">{{ $stat['label'] }}</div>
                </div>
                @endforeach
            </div>
        @elseif($type === 'text')
            <div class="text-block">{!! nl2br(e($block['content'] ?? '')) !!}</div>
        @endif
    </div>

    @if(!empty($footer))
    <div class="page-footer">
        <span>{{ $footer['content'] ?? '' }}</span>
        @if(!empty($footer['show_page_number'])) <span>Page {{ $loop->iteration }}</span> @endif
    </div>
    @endif
</div>
@if(!$loop->last)<div class="page-break"></div>@endif
@endforeach

</body>
</html>
