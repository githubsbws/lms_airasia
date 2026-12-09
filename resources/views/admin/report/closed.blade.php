{{-- RP-28 … RP-30 รายงานภาพรวมของหลักสูตร (Schedule ที่ปิดแล้ว) --}}
@extends('admin.report._layout')

@section('content')
<div class="report-page">
    <p class="report-intro mb-3">{{ __('admin/report.intro.closed') }}</p>

    @include('admin.report._warnings')
    @include('admin.report._filters')

    @if ($rows !== null)
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold">{{ $filters->course->course_title }}</span>
                @if ($rows)
                    <div class="ms-auto">@include('admin.report._export-buttons')</div>
                @endif
            </div>
            @if ($rows)
                <div class="px-3 pt-2 small text-body-secondary">{{ __('admin/report.closed.legend') }}</div>
            @endif
            <div class="table-responsive p-3">
                @include('admin.report._closed-table', ['mode' => 'screen', 'course' => $filters->course])
            </div>
        </div>
    @elseif (! in_array('log_api_missing', $filters->warnings, true))
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>{{ __('admin/report.prompt.closed') }}</span>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @include('admin.report._filter-scripts')
@endpush
