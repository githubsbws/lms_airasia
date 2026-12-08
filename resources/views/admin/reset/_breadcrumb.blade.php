{{-- RS-13: หน้าหลัก › ระบบรีเซ็ตผลการเรียนการสอบ › {หน้าปัจจุบัน} --}}
<ol class="breadcrumb float-sm-end mb-0">
    <li class="breadcrumb-item">
        @if (Route::has('admin.home'))
            <a href="{{ route('admin.home') }}">{{ __('admin/reset.home') }}</a>
        @else
            {{ __('admin/reset.home') }}
        @endif
    </li>
    <li class="breadcrumb-item">{{ __('admin/reset.menu') }}</li>
    <li class="breadcrumb-item active" aria-current="page">{{ $current }}</li>
</ol>
