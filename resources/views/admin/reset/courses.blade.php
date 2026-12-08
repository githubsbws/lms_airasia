{{-- RS-01 / RS-02: แบบที่ 1 Reset ตามรายวิชา (ใหม่ — Yii ไม่มี) --}}
@extends('admin.reset._layout')

@section('title', __('admin/reset.pages.courses'))

@section('breadcrumb')
    @include('admin.reset._breadcrumb', ['current' => __('admin/reset.pages.courses')])
@endsection

@section('content')
    @include('admin.reset._flash')

    <div class="card card-outline card-primary mb-3">
        <div class="card-header">
            <h3 class="card-title mb-0"><i class="bi bi-journal-text"></i> {{ __('admin/reset.pages.courses') }}</h3>
        </div>
        <div class="card-body">
            <p class="text-body-secondary small mb-3">{{ __('admin/reset.intro.courses') }}</p>

            <form method="GET" action="{{ route('admin.reset.courses') }}" id="reset-search" class="row g-2 align-items-end reset-search">
                <div class="col-lg-6">
                    <label for="reset-course" class="form-label">{{ __('admin/reset.search.course') }}</label>
                    <select id="reset-course" name="course_id" class="form-select" data-tom-select data-autosubmit
                            data-reset-clears="name">
                        <option value="">{{ __('admin/reset.search.course_placeholder') }}</option>
                        @foreach ($courses as $option)
                            <option value="{{ $option->course_id }}" @selected($course && $option->course_id === $course->course_id)>
                                {{ $option->course_title }} ({{ $option->isTms() ? __('admin/reset.tms') : __('admin/reset.lms') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($course)
                    <div class="col-lg-4 col-md-8">
                        <label for="reset-name" class="form-label">{{ __('admin/reset.search.name') }}</label>
                        <input id="reset-name" type="search" name="name" value="{{ $filters['name'] }}" class="form-control"
                               maxlength="100" placeholder="{{ __('admin/reset.search.name_placeholder') }}">
                    </div>
                @endif

                <div class="col-lg-2 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill">
                        <i class="bi bi-search"></i> {{ __('admin/reset.search.submit') }}
                    </button>
                    @if ($filters['course_id'] || $filters['name'] !== '')
                        <a href="{{ route('admin.reset.courses') }}" class="btn btn-outline-secondary">{{ __('admin/reset.search.clear') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    @if ($courseMissing)
        <div class="alert alert-warning">{{ __('admin/reset.search.course_missing') }}</div>
    @endif

    @if ($course)
        @include('admin.reset._people', [
            'heading' => __('admin/reset.table.heading_course'),
            'courseId' => $course->course_id,
            'filtered' => $filters['name'] !== '',
        ])
    @elseif (! $courseMissing)
        <div class="alert alert-info"><i class="bi bi-info-circle"></i> {{ __('admin/reset.search.pick_course') }}</div>
    @endif

    @include('admin.reset._dialog')
    @include('admin.reset._search-scripts')
@endsection
