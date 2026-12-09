{{-- RP-25 / RP-26 รายชื่อ (หน้าจอ / Excel / PDF) — คอลัมน์เสริมตามช่องที่กด; ผู้ผ่านหลักสูตร = ใบรายชื่อสองภาษา + ช่องลายเซ็น (ไฟล์) --}}
@use('App\Services\Report\CourseOverviewPeople', 'P')
@use('App\Services\Report\LearnerQuery')
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.people.';
    $sheet = $list === P::PASSED && ! $lesson;
    $learnCols = in_array($list, [P::REGISTERED, P::LEARNING, P::NOT_COMPLETE], true);
    $passedLesson = $list === P::PASSED && $lesson;
    $testCols = in_array($list, [P::TEST_PASSED, P::TEST_FAILED], true);
    $h = fn (string $key) => $sheet ? __($t.'sheet.'.$key) : __($t.'columns.'.$key);
    $extra = $sheet ? ($screen ? 1 : 2) : (($learnCols || $passedLesson || $testCols) ? 2 : 0);
    $number = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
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
            @elseif ($learnCols)
                <th class="text-center">{{ $h('started_at') }}</th>
                <th class="text-center">{{ $h('last_at') }}</th>
            @elseif ($passedLesson)
                <th class="text-center">{{ $h('started_at') }}</th>
                <th class="text-center">{{ $h('passed_at') }}</th>
            @elseif ($testCols)
                <th class="text-center">{{ $h('tested_at') }}</th>
                <th class="text-center">{{ $h('score') }}</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            @php $d = $details[(int) $row->id] ?? null; @endphp
            <tr>
                <td class="text-center">{{ number_format($firstNumber + $loop->index) }}</td>
                <td @unless ($screen) class="text" @endunless>{{ ($row->employee_id ?? '') !== '' ? $row->employee_id : '-' }}</td>
                <td class="report-name">{{ LearnerQuery::displayName($row) }}</td>
                <td>{{ $row->email }}</td>
                @if ($sheet)
                    <td class="text-center">{{ $options->dateTime($d->passed_at ?? null) }}</td>
                    @unless ($screen)
                        <td style="height: 9mm;">&nbsp;</td>
                    @endunless
                @elseif ($learnCols || $passedLesson)
                    <td class="text-center">{{ $options->dateTime($d->started_at ?? null) }}</td>
                    <td class="text-center">{{ $options->dateTime($passedLesson ? ($d->passed_at ?? null) : ($d->last_at ?? null)) }}</td>
                @elseif ($testCols)
                    <td class="text-center">{{ $options->dateTime($d->create_date ?? null) }}</td>
                    <td class="text-center text-nowrap">
                        @if ($d)
                            {{ $number($d->score_number) }}/{{ $number($d->score_total) }}
                            @if ((float) $d->score_total > 0)
                                ({{ number_format($d->score_number * 100 / $d->score_total, 2) }}%)
                            @endif
                        @else
                            -
                        @endif
                    </td>
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ 4 + $extra }}" class="text-center text-body-secondary py-4">{{ __($t.'empty') }}</td></tr>
        @endforelse
    </tbody>
</table>
