{{-- RP-03 / RP-05 / RP-06 รายงานผู้เรียน 3 แบบ ($report = by-course | by-lesson | by-user) --}}
@extends('admin.report._layout')

@section('content')
<div class="report-page">
    <p class="report-intro mb-3">{{ __('admin/report.intro.'.$report) }}</p>

    @include('admin.report._warnings')
    @include('admin.report._filters')

    @if ($matrix)
        @php $rows = $matrix->rows; @endphp
        <div class="card">
            @include('admin.report._result-bar')
            @if ($rows->total() > 0)
                <div class="px-3 pt-2">@include('admin.report._legend')</div>
            @endif
            <div class="table-responsive p-3">
                @include('admin.report._matrix-table', ['mode' => 'screen'])
            </div>
            @if ($rows->total() > 0)
                @include('admin.report._pager')
            @endif
        </div>
    @else
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>{{ __('admin/report.prompt.'.$report) }}</span>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    @include('admin.report._filter-scripts')
@endpush
