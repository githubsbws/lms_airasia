{{-- RP-08 … RP-10 รายงานผลการสอบก่อนเรียนและหลังเรียน --}}
@extends('admin.report._layout')

@section('content')
<div class="report-page">
    <p class="report-intro mb-3">{{ __('admin/report.intro.pre-post-test') }}</p>

    @include('admin.report._warnings')
    @include('admin.report._filters')

    @if ($data)
        @php $rows = $data['rows']; @endphp
        <div class="card">
            @include('admin.report._result-bar')
            <div class="px-3 pt-2 small text-body-secondary">
                <i class="bi bi-people" aria-hidden="true"></i> {{ __('admin/report.test.source.'.$data['source']) }}
                · {{ __('admin/report.test.legend') }}
            </div>
            <div class="table-responsive p-3">
                @include('admin.report._pre-post-test-table', ['mode' => 'screen', 'course' => $filters->course])
            </div>
            @if ($rows->total() > 0)
                @include('admin.report._pager')
            @endif
        </div>
    @else
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>{{ __('admin/report.prompt.pre-post-test') }}</span>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @include('admin.report._filter-scripts')
@endpush
