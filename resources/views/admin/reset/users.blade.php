{{-- RS-05: แบบที่ 3 Reset รายบุคคล (แทน Yii Reset/index — แสดงตารางเมื่อมีคำค้น) --}}
@extends('admin.reset._layout')

@section('title', __('admin/reset.pages.users'))

@section('breadcrumb')
    @include('admin.reset._breadcrumb', ['current' => __('admin/reset.pages.users')])
@endsection

@section('content')
    @include('admin.reset._flash')

    <div class="card card-outline card-primary mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="bi bi-person-lines-fill"></i> {{ __('admin/reset.pages.users') }}</h3>
        </div>
        <div class="card-body">
            <p class="text-body-secondary small mb-3">{{ __('admin/reset.intro.users') }}</p>

            <form method="GET" action="{{ route('admin.reset.users') }}" id="reset-search" class="row g-2 align-items-end reset-search">
                <div class="col-lg-8">
                    <label for="reset-q" class="form-label">{{ __('admin/reset.search.keyword') }}</label>
                    <input id="reset-q" type="search" name="q" value="{{ $filters['q'] }}" class="form-control"
                           maxlength="100" placeholder="{{ __('admin/reset.search.keyword_placeholder') }}" autofocus>
                </div>
                <div class="col-lg-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i> {{ __('admin/reset.search.submit') }}
                    </button>
                    @if ($filters['q'] !== '')
                        <a href="{{ route('admin.reset.users') }}" class="btn btn-outline-secondary">{{ __('admin/reset.search.clear') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($people)
        @include('admin.reset._people', [
            'heading' => __('admin/reset.table.heading_users'),
            'courseId' => null,
            'filtered' => true,
        ])
    @else
        <div class="alert alert-info"><i class="bi bi-info-circle"></i> {{ __('admin/reset.search.type_keyword') }}</div>
    @endif

    @include('admin.reset._dialog')
    @include('admin.reset._search-scripts')
@endsection
