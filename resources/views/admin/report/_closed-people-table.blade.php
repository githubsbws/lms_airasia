{{-- RP-30 รายชื่อของ schedule ที่ปิดแล้ว (ผลจาก TMS) — ผู้ผ่าน = ใบรายชื่อสองภาษา + ช่องลายเซ็น (ไฟล์) --}}
@use('App\Services\Report\ClosedSchedules', 'C')
@use('App\Services\Report\LearnerQuery')
@use('App\Services\Report\ReportFilters')
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.people.';
    $sheet = $list === C::PASSED;
    $h = fn (string $key) => $sheet ? __($t.'sheet.'.$key) : __($t.'columns.'.$key);
    $status = fn (string $s) => in_array($s, [C::PASS, C::FAIL, C::ABSENT], true)
        ? __('admin/report.closed.status.'.$s)
        : __('admin/report.closed.status.other', ['status' => $s !== '' ? $s : '-']);
    $date = function ($value) use ($options) {
        if ($value === null || $value === '') {
            return '-';
        }
        return ReportFilters::parseDate($value) ? $options->date($value) : (string) $value;
    };
@endphp
<table @if ($screen) class="table table-bordered table-sm table-hover align-middle report-table mb-0" @else border="1" cellspacing="0" cellpadding="4" class="report-table" @endif>
    <thead>
        <tr>
            <th class="text-center">{{ $h('no') }}</th>
            <th class="text-center">{{ $h('employee_id') }}</th>
            <th class="text-center">{{ $h('name') }}</th>
            <th class="text-center">{{ $h('email') }}</th>
            @if ($sheet)
                <th class="text-center">{{ $h('completed_at') }}</th>
                @unless ($screen)
                    <th class="text-center" style="width: 45mm;">{{ $h('signature') }}</th>
                @endunless
            @else
                <th class="text-center">{{ $h('tms_status') }}</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td class="text-center">{{ number_format($firstNumber + $loop->index) }}</td>
                <td @unless ($screen) class="text" @endunless>{{ ($row->user->employee_id ?? '') !== '' ? $row->user->employee_id : '-' }}</td>
                <td class="report-name">
                    @if ($row->user)
                        {{ LearnerQuery::displayName($row->user) }}
                    @else
                        {{ $row->username }}
                        <span class="small text-danger">({{ __('admin/report.closed.not_found') }})</span>
                    @endif
                </td>
                <td>{{ $row->user->email ?? '-' }}</td>
                @if ($sheet)
                    <td class="text-center">{{ $date($row->completed_at) }}</td>
                    @unless ($screen)
                        <td style="height: 9mm;">&nbsp;</td>
                    @endunless
                @else
                    <td class="text-center">{{ $status($row->status) }}</td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ $sheet ? ($screen ? 5 : 6) : 5 }}" class="text-center text-body-secondary py-4">{{ __($t.'empty') }}</td></tr>
        @endforelse
    </tbody>
</table>
