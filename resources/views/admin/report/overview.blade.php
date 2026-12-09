{{-- RP-21 … RP-27 รายงานภาพรวมของหลักสูตร (Schedule ที่กำลังเปิด) --}}
@extends('admin.report._layout')

@section('content')
<div class="report-page">
    <p class="report-intro mb-3">{{ __('admin/report.intro.overview') }}</p>

    @include('admin.report._warnings')
    @include('admin.report._filters')

    @if ($data)
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold">{{ __('admin/report.overview.courses_count', ['count' => number_format($data['courses'])]) }}</span>
                @if ($data['courses'] > 0)
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary" data-lessons-all="show">
                            <i class="bi bi-arrows-expand" aria-hidden="true"></i> {{ __('admin/report.overview.expand_all') }}
                        </button>
                        <button type="button" class="btn btn-outline-secondary" data-lessons-all="hide">
                            <i class="bi bi-arrows-collapse" aria-hidden="true"></i> {{ __('admin/report.overview.collapse_all') }}
                        </button>
                    </div>
                    <div class="ms-auto">@include('admin.report._export-buttons')</div>
                @endif
            </div>
            @if ($data['courses'] > 0)
                <div class="px-3 pt-2 small text-body-secondary report-legend">
                    <div>
                        <i class="bi bi-people" aria-hidden="true"></i> {{ __('admin/report.overview.registered_is') }}
                        {{ collect($data['sources'])->map(fn ($s) => __('admin/report.overview.source.'.$s))->implode(' · ') }}
                    </div>
                    <div>{{ __('admin/report.overview.legend') }}</div>
                    <div>{{ __('admin/report.overview.legend_tests') }}</div>
                </div>
            @endif
            <div class="table-responsive p-3">
                @include('admin.report._overview-table', ['mode' => 'screen'])
            </div>
        </div>
    @else
        <div class="alert alert-info d-flex align-items-center gap-2">
            <i class="bi bi-info-circle" aria-hidden="true"></i>
            <span>{{ __('admin/report.prompt.overview') }}</span>
        </div>
    @endif
</div>
@endsection

@push('styles')
    <style>
        .report-overview .report-category > th { background: var(--bs-secondary-bg); text-align: center; }
        .report-overview .report-course > td { font-weight: 600; }
        .report-overview .report-lesson > td:first-child { padding-left: 1.75rem; }
        .report-overview td.report-num { text-align: center; white-space: nowrap; }
        .report-overview .report-toggle { font-weight: 600; text-align: left; text-decoration: none; color: inherit; }
        .report-overview .report-toggle .bi { transition: transform .15s ease; display: inline-block; }
        .report-overview .report-toggle[aria-expanded="true"] .bi { transform: rotate(90deg); }
    </style>
@endpush

@push('scripts')
    @include('admin.report._filter-scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // RP-21 แสดง / ซ่อนบทเรียนของหลักสูตร
        function setOpen(button, open) {
            var target = document.getElementById(button.getAttribute('aria-controls'));
            if (!target) {
                return;
            }
            target.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        document.querySelectorAll('[data-lessons-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                setOpen(button, button.getAttribute('aria-expanded') !== 'true');
            });
        });
        document.querySelectorAll('[data-lessons-all]').forEach(function (button) {
            button.addEventListener('click', function () {
                var open = button.dataset.lessonsAll === 'show';
                document.querySelectorAll('[data-lessons-toggle]').forEach(function (b) { setOpen(b, open); });
            });
        });
    });
    </script>
@endpush
