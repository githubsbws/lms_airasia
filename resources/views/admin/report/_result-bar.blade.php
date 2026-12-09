{{-- หัวตารางผล: จำนวน + ปุ่ม Export --}}
<div class="card-header d-flex flex-wrap align-items-center gap-2">
    <span class="fw-semibold">
        @if ($rows->total() > 0)
            {{ __('admin/report.table.showing', ['from' => number_format($rows->firstItem()), 'to' => number_format($rows->lastItem()), 'total' => number_format($rows->total())]) }}
        @else
            {{ __('admin/report.table.total', ['count' => 0]) }}
        @endif
    </span>
    @if ($rows->total() > 0)
        <div class="ms-auto">@include('admin.report._export-buttons')</div>
    @endif
</div>
