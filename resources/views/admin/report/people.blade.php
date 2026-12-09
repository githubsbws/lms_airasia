{{-- RP-25 / RP-30 หน้ารายชื่อเมื่อกดตัวเลขในรายงานภาพรวม --}}
@extends('admin.report._layout')

@section('content')
<div class="report-page">
    <div class="mb-3">
        <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('admin/report.people.back') }}
        </a>
    </div>

    @include('admin.report._warnings')

    <div class="card mb-3">
        <div class="card-body py-2">
            <dl class="row mb-0 small report-context">
                @foreach (array_merge($context, $summary) as $item)
                    <dt class="col-sm-4 col-lg-2">{{ $item['label'] }}</dt>
                    <dd class="col-sm-8 col-lg-10 mb-1">{{ $item['value'] }}</dd>
                @endforeach
            </dl>
        </div>
    </div>

    <div class="card">
        @include('admin.report._result-bar')
        <div class="table-responsive p-3">
            @include($tablePartial, ['mode' => 'screen', 'firstNumber' => $rows->firstItem() ?? 1])
        </div>
        @if ($rows->total() > 0)
            @include('admin.report._pager', [
                'pagerRoute' => request()->route()->getName(),
                'pagerQuery' => $pagerQuery,
            ])
        @endif
    </div>
</div>
@endsection

@push('scripts')
    @include('admin.report._filter-scripts')
@endpush
