{{-- RP-11 รายงานการเข้าใช้งานผ่านอุปกรณ์ต่าง ๆ --}}
@extends('admin.report._layout')

@php
    $t = 'admin/report.devices.';
    $iconFor = function (string $label, array $map) {
        $lower = mb_strtolower($label);
        foreach ($map as $needle => $icon) {
            if ($needle !== '' && str_contains($lower, $needle)) {
                return $icon;
            }
        }

        return 'bi-question-circle';
    };
    $deviceIcons = ['desktop' => 'bi-pc-display', 'tablet' => 'bi-tablet', 'mobile' => 'bi-phone', 'phone' => 'bi-phone'];
    $browserIcons = [
        'edge' => 'bi-browser-edge', 'chrome' => 'bi-browser-chrome', 'firefox' => 'bi-browser-firefox',
        'uiwebview' => 'bi-compass', 'safari' => 'bi-browser-safari', 'android' => 'bi-android2',
        'opera' => 'bi-globe', 'internet explorer' => 'bi-globe', 'default browser' => 'bi-globe',
    ];
    $tables = [
        ['title' => __($t.'by_device'), 'head' => __($t.'device'), 'rows' => $devices, 'icons' => $deviceIcons],
        ['title' => __($t.'by_browser'), 'head' => __($t.'browser'), 'rows' => $browsers, 'icons' => $browserIcons],
    ];
@endphp

@section('content')
<div class="report-page">
    <p class="report-intro mb-3">{{ __('admin/report.intro.devices') }}</p>

    @unless ($available)
        <div class="alert alert-warning d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>{{ __($t.'missing_table') }}</span>
        </div>
    @else
        <div class="row g-3">
            @foreach ($tables as $table)
                @php $hitsTotal = max(1, $table['rows']->sum('hits')); @endphp
                <div class="col-xl-6">
                    <div class="card h-100">
                        <div class="card-header fw-semibold">{{ $table['title'] }}</div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 report-table">
                                <thead>
                                    <tr>
                                        <th>{{ $table['head'] }}</th>
                                        <th class="text-end text-nowrap">{{ __($t.'users') }}</th>
                                        <th class="text-end text-nowrap">{{ __($t.'hits') }}</th>
                                        <th style="width: 30%">{{ __($t.'share') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($table['rows'] as $row)
                                        @php
                                            $unknown = $row->label === '' || strcasecmp($row->label, 'unknown') === 0;
                                            $share = round($row->hits / $hitsTotal * 100, 1);
                                        @endphp
                                        <tr>
                                            <td>
                                                <i class="bi {{ $unknown ? 'bi-question-circle' : $iconFor($row->label, $table['icons']) }} me-1" aria-hidden="true"></i>
                                                {{ $unknown ? __($t.'unknown') : $row->label }}
                                            </td>
                                            <td class="text-end">{{ number_format($row->users) }}</td>
                                            <td class="text-end">{{ number_format($row->hits) }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1 report-share" role="progressbar" aria-valuenow="{{ $share }}" aria-valuemin="0" aria-valuemax="100">
                                                        <div class="progress-bar" style="width: {{ $share }}%"></div>
                                                    </div>
                                                    <small class="text-body-secondary text-nowrap">{{ $share }}%</small>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-body-secondary py-4">{{ __($t.'no_data') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="small text-body-secondary mt-2 mb-0">{{ __($t.'note') }}</p>
    @endunless
</div>
@endsection
