{{-- EX-16: $items = [[ข้อความ, url|null], ...] ต่อจาก หน้าหลัก › ข้อสอบ --}}
<ol class="breadcrumb float-sm-end mb-0">
    <li class="breadcrumb-item">
        <a href="{{ Route::has('admin.home') ? route('admin.home') : url('/') }}">{{ __('admin/exam.breadcrumb.home') }}</a>
    </li>
    <li class="breadcrumb-item">{{ __('admin/exam.breadcrumb.exam') }}</li>
    @foreach ($items as [$label, $url])
        @if ($url && ! $loop->last)
            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
        @endif
    @endforeach
</ol>
