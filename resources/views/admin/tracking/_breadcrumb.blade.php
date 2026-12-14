{{-- TR-10 breadcrumb: ส่งเฉพาะ <li> แบบชุด Report / Member (ถ้า layout ไม่ได้ห่อ <ol class="breadcrumb"> ให้ห่อในไฟล์นี้) --}}
@php
    $homeUrl = url('/admin');
    foreach (['admin.dashboard', 'admin.index', 'admin.home'] as $homeRoute) {
        if (\Illuminate\Support\Facades\Route::has($homeRoute)) {
            $homeUrl = route($homeRoute);
            break;
        }
    }
    $current = $current ?? null;
@endphp
<li class="breadcrumb-item"><a href="{{ $homeUrl }}">{{ __('admin/tracking.breadcrumb.home') }}</a></li>
@if ($current)
    <li class="breadcrumb-item"><a href="{{ route('admin.tracking.index', $back ?? []) }}">{{ __('admin/tracking.title') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $current }}</li>
@else
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/tracking.title') }}</li>
@endif
