{{-- TR-03 แบ่งหน้า: หน้าแรก / สุดท้าย / รอบหน้าปัจจุบัน ±2 (ลิงก์คงคำค้น + จำนวนแถว) --}}
@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $pages = array_unique(array_filter(
        [1, $current - 2, $current - 1, $current, $current + 1, $current + 2, $last],
        fn ($n) => $n >= 1 && $n <= $last,
    ));
    sort($pages);
@endphp
<nav aria-label="{{ __('admin/tracking.table.pagination') }}">
    <ul class="pagination pagination-sm justify-content-center">
        @if ($current > 1)
            <li class="page-item"><a class="page-link" href="{{ $paginator->url($current - 1) }}" rel="prev">&lsaquo; {{ __('admin/tracking.table.previous') }}</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">&lsaquo; {{ __('admin/tracking.table.previous') }}</span></li>
        @endif

        @php $previous = 0; @endphp
        @foreach ($pages as $page)
            @if ($page - $previous > 1)
                <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
            @endif
            @if ($page === $current)
                <li class="page-item active" aria-current="page"><span class="page-link">{{ number_format($page) }}</span></li>
            @else
                <li class="page-item"><a class="page-link" href="{{ $paginator->url($page) }}">{{ number_format($page) }}</a></li>
            @endif
            @php $previous = $page; @endphp
        @endforeach

        @if ($current < $last)
            <li class="page-item"><a class="page-link" href="{{ $paginator->url($current + 1) }}" rel="next">{{ __('admin/tracking.table.next') }} &rsaquo;</a></li>
        @else
            <li class="page-item disabled"><span class="page-link">{{ __('admin/tracking.table.next') }} &rsaquo;</span></li>
        @endif
    </ul>
</nav>
