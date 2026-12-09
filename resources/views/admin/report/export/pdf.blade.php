{{-- RP-13 ไฟล์ PDF (mPDF) --}}
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-size: 9pt; }
        h3 { margin: 0 0 4px 0; font-size: 13pt; }
        .meta { font-size: 8.5pt; color: #444444; margin-bottom: 6px; }
        table.report-table { border-collapse: collapse; }
        table.report-table th, table.report-table td { border: 0.5px solid #888888; padding: 3px; vertical-align: middle; }
        table.report-table th { background-color: #e9ecef; font-weight: bold; text-align: center; }
        .text-center { text-align: center; }
        tr.report-category th { background-color: #dee2e6; }
        tr.report-course td { font-weight: bold; background-color: #f8f9fa; }
    </style>
</head>
<body>
    <h3>{{ $title }}@if ($part) <span style="font-size: 10pt; font-weight: normal;">({{ __('admin/report.export.part', ['range' => $part]) }})</span>@endif</h3>
    <div class="meta">
        @foreach ($summary as $item)
            <b>{{ $item['label'] }}:</b> {{ $item['value'] }} &nbsp;&nbsp;
        @endforeach
        <b>{{ __('admin/report.export.generated') }}:</b> {{ $generatedAt->format('d/m/Y H:i') }}
    </div>
    @include($table, $data)
</body>
</html>
