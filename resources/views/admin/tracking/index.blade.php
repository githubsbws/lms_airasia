{{-- ระบบติดตามผู้เรียน — หน้ารายการ (TR-01, TR-03) --}}
@extends('admin.tracking._layout')

@use('App\Services\Tracking\TrackingFormat')
@use('App\Services\Tracking\TrackingHighlight')

@section('title', __('admin/tracking.title'))

@section('breadcrumb')
    @include('admin.tracking._breadcrumb')
@endsection

@section('content')
    @include('admin.tracking._warnings', ['warnings' => $warnings])

    {{-- TR-01 ค้นหา + จำนวนแถว --}}
    <div class="card mb-3">
        <div class="card-body">
            <p class="text-body-secondary mb-3">{{ __('admin/tracking.intro') }}</p>

            <form method="get" action="{{ route('admin.tracking.index') }}" class="row g-2 align-items-end tracking-filters" role="search">
                <div class="col-12 col-md-7 col-lg-6">
                    <label for="tracking-q" class="form-label">{{ __('admin/tracking.search.label') }}</label>
                    <input type="search" name="q" id="tracking-q" class="form-control" value="{{ $filters->q }}"
                           maxlength="{{ (int) config('tracking.search_max_length', 100) }}"
                           placeholder="{{ __('admin/tracking.search.placeholder') }}"
                           aria-describedby="tracking-q-help" autocomplete="off">
                </div>
                <div class="col-6 col-md-2">
                    <label for="tracking-per-page" class="form-label">{{ __('admin/tracking.search.per_page') }}</label>
                    <select name="per_page" id="tracking-per-page" class="form-select" data-autosubmit>
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($option === $filters->perPage)>{{ __('admin/tracking.search.per_page_option', ['count' => $option]) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search" aria-hidden="true"></i> {{ __('admin/tracking.search.submit') }}
                    </button>
                    @if ($filters->q !== '')
                        <a href="{{ route('admin.tracking.index', $filters->perPageChosen ? ['per_page' => $filters->perPage] : []) }}" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg" aria-hidden="true"></i> {{ __('admin/tracking.search.clear') }}
                        </a>
                    @endif
                </div>
                <div class="col-12">
                    <div id="tracking-q-help" class="form-text">{{ __('admin/tracking.search.help') }}</div>
                </div>
            </form>
        </div>
    </div>

    {{-- TR-03 ตาราง ผู้เรียน × หลักสูตร --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 class="card-title h6 mb-0">{{ __('admin/tracking.table.heading') }}</h2>
            @if ($rows->total() > 0)
                <span class="text-body-secondary small">{{ __('admin/tracking.table.showing', [
                    'from' => number_format($rows->firstItem()),
                    'to' => number_format($rows->lastItem()),
                    'total' => number_format($rows->total()),
                ]) }}</span>
            @endif
        </div>

        @if ($rows->total() === 0)
            <div class="card-body text-center text-body-secondary py-5">
                <i class="bi bi-person-video3 d-block fs-2 mb-2" aria-hidden="true"></i>
                {{ $filters->searching() ? __('admin/tracking.table.no_match', ['q' => $filters->q]) : __('admin/tracking.table.empty') }}
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0 tracking-table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center" style="width: 4.5rem">{{ __('admin/tracking.columns.no') }}</th>
                            <th scope="col">{{ __('admin/tracking.columns.name') }}</th>
                            <th scope="col">{{ __('admin/tracking.columns.email') }}</th>
                            <th scope="col">{{ __('admin/tracking.columns.course') }}</th>
                            <th scope="col" class="text-center" style="width: 1%">{{ __('admin/tracking.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows->items() as $i => $row)
                            @php
                                $name = TrackingFormat::name($row);
                                $courseTitle = TrackingFormat::text($row->course_title);
                                $isTms = $row->cate_id !== null && (string) $row->cate_id === $tmsCategory;
                                $detailUrl = route('admin.tracking.show', array_filter([
                                    'userId' => $row->user_id,
                                    'courseId' => $row->course_id,
                                    'back' => $filters->toQuery() + ($rows->currentPage() > 1 ? ['page' => $rows->currentPage()] : []),
                                    // (ใช้หน้าปัจจุบันจริงของ paginator — ขอหน้าเกินจะถูกปรับเป็นหน้าสุดท้าย)
                                ]));
                            @endphp
                            <tr>
                                <td class="text-center text-body-secondary">{{ number_format($rows->firstItem() + $i) }}</td>
                                <td>{!! TrackingHighlight::make($name, $filters->terms) !!}</td>
                                <td class="text-break">
                                    @if ($row->email)
                                        <a href="mailto:{{ $row->email }}" class="link-body-emphasis text-decoration-none">{!! TrackingHighlight::make($row->email, $filters->terms) !!}</a>
                                    @else
                                        <span class="text-body-secondary">-</span>
                                    @endif
                                </td>
                                <td>
                                    {!! TrackingHighlight::make($courseTitle, $filters->terms) !!}
                                    @if ($row->cate_id !== null)
                                        <span class="badge tracking-course-badge {{ $isTms ? 'text-bg-info' : 'text-bg-light border' }}">{{ __('admin/tracking.course_type.'.($isTms ? 'tms' : 'lms')) }}</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <a href="{{ $detailUrl }}" class="btn btn-sm btn-outline-primary text-nowrap"
                                       data-tracking-detail data-title="{{ $name }} · {{ $courseTitle }}">
                                        <i class="bi bi-card-checklist" aria-hidden="true"></i> {{ __('admin/tracking.buttons.detail') }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <div class="card-footer tracking-pager">
                    @include('admin.tracking._pager', ['paginator' => $rows])
                </div>
            @endif
        @endif
    </div>

    @include('admin.tracking._dialog')
@endsection

@push('scripts')
    @include('admin.tracking._scripts')
@endpush
