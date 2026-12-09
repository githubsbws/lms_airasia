{{-- RP-12 / RP-13 ปุ่ม Export — Excel = ทุกแถว, PDF = ไฟล์ละ N คน (เกิน N คนแบ่งหลายไฟล์) --}}
@php
    $query = $exportQuery ?? ($filters->toQuery() + ['run' => 1]);
@endphp
<div class="d-flex flex-wrap gap-2 align-items-center">
    <a href="{{ route($exportRoute, ['format' => 'excel'] + $query) }}" class="btn btn-sm btn-success">
        <i class="bi bi-file-earmark-excel" aria-hidden="true"></i> {{ __('admin/report.export.excel') }}
    </a>
    @if (count($pdfParts) <= 1)
        <a href="{{ route($exportRoute, ['format' => 'pdf'] + $query) }}" class="btn btn-sm btn-danger" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('admin/report.export.pdf') }}
        </a>
    @else
        <details class="report-parts position-relative">
            <summary class="btn btn-sm btn-danger">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> {{ __('admin/report.export.pdf') }}
                <i class="bi bi-caret-down-fill small" aria-hidden="true"></i>
            </summary>
            <div class="report-parts-menu list-group shadow-sm mt-1">
                <div class="list-group-item small text-body-secondary">{{ __('admin/report.export.pdf_split', ['size' => config('report.export.pdf_rows_per_file', 300)]) }}</div>
                @foreach ($pdfParts as $part => $range)
                    <a href="{{ route($exportRoute, ['format' => 'pdf', 'part' => $part] + $query) }}" class="list-group-item list-group-item-action" target="_blank" rel="noopener">
                        {{ __('admin/report.export.pdf_part', ['from' => number_format($range['from']), 'to' => number_format($range['to'])]) }}
                    </a>
                @endforeach
            </div>
        </details>
    @endif
</div>
