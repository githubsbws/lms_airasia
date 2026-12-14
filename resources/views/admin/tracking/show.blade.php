{{-- TR-04 หน้าเต็มของรายละเอียด (เปิดในแท็บใหม่ / เบราว์เซอร์ที่ไม่รองรับหน้าต่าง) --}}
@extends('admin.tracking._layout')

@use('App\Services\Tracking\TrackingFormat')

@section('title', __('admin/tracking.dialog.title'))

@section('breadcrumb')
    @include('admin.tracking._breadcrumb', ['current' => TrackingFormat::name($detail['user']), 'back' => $back])
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            @include('admin.tracking._detail', ['detail' => $detail])
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 tracking-no-print">
            <a href="{{ route('admin.tracking.index', $back) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('admin/tracking.buttons.back') }}
            </a>
            <button type="button" class="btn btn-outline-primary ms-auto" onclick="window.print()">
                <i class="bi bi-printer" aria-hidden="true"></i> {{ __('admin/tracking.buttons.print') }}
            </button>
        </div>
    </div>
@endsection
