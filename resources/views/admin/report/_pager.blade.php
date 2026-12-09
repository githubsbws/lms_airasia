{{-- ท้ายตาราง: จำนวนแถวต่อหน้า + แบ่งหน้า --}}
<div class="card-footer d-flex flex-wrap align-items-center gap-3">
    @php
        // ค่าที่ต้องส่งต่อ (รองรับ array ซ้อน เช่น back[division][]) — หน้ารายชื่อส่ง $pagerQuery / $pagerRoute มาเอง
        $keep = \Illuminate\Support\Arr::except($pagerQuery ?? ($filters->toQuery() + ['run' => 1]), ['per_page', 'page']);
        $hidden = $keep ? array_map(fn ($pair) => array_map('urldecode', explode('=', $pair, 2) + [1 => '']), explode('&', http_build_query($keep))) : [];
    @endphp
    <form method="GET" action="{{ route($pagerRoute ?? $route) }}" class="d-flex align-items-center gap-2">
        @foreach ($hidden as [$name, $value])
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <label for="report-per-page" class="small text-nowrap mb-0">{{ __('admin/report.table.per_page') }}</label>
        <select name="per_page" id="report-per-page" class="form-select form-select-sm w-auto" data-submit-on-change>
            @foreach ($perPageOptions as $n)
                <option value="{{ $n }}" @selected($filters->perPage === (int) $n)>{{ $n }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">OK</button></noscript>
    </form>
    <div class="ms-auto">{{ $rows->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
</div>
