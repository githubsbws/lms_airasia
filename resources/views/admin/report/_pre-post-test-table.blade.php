{{-- ตารางผลสอบก่อน / หลังเรียน + สอบวัดผล — ใช้ทั้งหน้าจอ และ Excel / PDF (RP-09, RP-10, RP-12, RP-13) --}}
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.test.';
    $lessons = $data['lessons'];
    $attempts = $data['attempts'];
    $courseColspan = 1 + $lessons->count() * 2 + 1 + $attempts;
    $green = '#198754';
    $red = '#dc3545';

    $notTaken = $screen
        ? '<span class="text-danger small fw-semibold">'.e(__($t.'not_taken')).'</span>'
        : '<b style="color:'.$red.'">'.e(__($t.'not_taken')).'</b>';
    $noExam = $screen
        ? '<span class="text-body-secondary small">'.e(__($t.'no_exam')).'</span>'
        : e(__($t.'no_exam'));
    $dash = $screen ? '<span class="text-body-secondary">-</span>' : '-';

    // คะแนน: 8/10 · 80% · ผ่าน
    $scoreHtml = function (?array $s) use ($screen, $t, $green, $red) {
        if (! $s) {
            return null;
        }
        $fraction = e($s['number'].'/'.$s['total']);
        $percent = $s['percent'] === null ? '' : e($s['percent'].'%');
        $result = e(__($t.($s['passed'] ? 'passed' : 'failed')));
        if ($screen) {
            return '<div class="report-score"><div class="fw-semibold">'.$fraction.'</div>'
                .($percent !== '' ? '<div class="small">'.$percent.'</div>' : '')
                .'<div class="small fw-semibold '.($s['passed'] ? 'text-success' : 'text-danger').'">'.$result.'</div></div>';
        }

        return $fraction.'<br><b style="color:'.($s['passed'] ? $green : $red).'">'.($percent !== '' ? $percent.'<br>' : '').$result.'</b>';
    };
@endphp
<table @if ($screen) class="table table-bordered table-sm align-middle report-table mb-0" @else border="1" cellspacing="0" cellpadding="4" class="report-table" @endif>
    <thead>
        <tr>
            <th rowspan="3" class="text-center">{{ __('admin/report.table.no') }}</th>
            <th rowspan="3" class="text-center">{{ __('admin/report.table.employee_id') }}</th>
            <th rowspan="3" class="text-center">{{ __('admin/report.table.name') }}</th>
            <th colspan="{{ $courseColspan }}" class="report-group text-center">{{ $course->course_title }}</th>
        </tr>
        <tr>
            <th rowspan="2" class="report-col text-center">{{ __($t.'finished_date') }}</th>
            @foreach ($lessons as $lesson)
                <th colspan="2" class="report-col text-center">{{ $lesson->title }}</th>
            @endforeach
            <th colspan="{{ 1 + $attempts }}" @if ($attempts === 0) rowspan="2" @endif class="report-col text-center">{{ __($t.'course_exam') }}</th>
        </tr>
        <tr>
            @foreach ($lessons as $lesson)
                <th class="text-center">{{ __($t.'pre') }}</th>
                <th class="text-center">{{ __($t.'post') }}</th>
            @endforeach
            @if ($attempts > 0)
                <th class="text-center">{{ __($t.'latest') }}</th>
                @for ($i = 1; $i <= $attempts; $i++)
                    <th class="text-center text-nowrap">{{ __($t.'attempt', ['n' => $i]) }}</th>
                @endfor
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse ($data['rows'] as $row)
            @php
                $uid = (int) $row->id;
                $exams = $data['exams'][$uid] ?? [];
                $latest = $exams ? $exams[array_key_last($exams)] : null;
            @endphp
            <tr>
                <td class="text-center">{{ $data['firstNumber'] + $loop->index }}</td>
                <td class="text">{{ $row->employee_id }}</td>
                <td class="report-name">{{ \App\Services\Report\LearnerQuery::displayName($row) }}</td>
                <td class="text-center text-nowrap">
                    @if ($latest)
                        {{ $options->date($latest['date']) }}
                    @else
                        {!! $data['hasCourseExam'] ? $notTaken : $dash !!}
                    @endif
                </td>
                @foreach ($lessons as $lesson)
                    @php $lid = (int) $lesson->id; @endphp
                    <td class="text-center">{!! $scoreHtml($data['pre'][$uid][$lid] ?? null) ?? (isset($data['hasPre'][$lid]) ? $notTaken : $dash) !!}</td>
                    <td class="text-center">{!! $scoreHtml($data['post'][$uid][$lid] ?? null) ?? (isset($data['hasPost'][$lid]) ? $notTaken : $dash) !!}</td>
                @endforeach
                <td class="text-center">{!! $scoreHtml($latest) ?? ($data['hasCourseExam'] ? $notTaken : $noExam) !!}</td>
                @for ($i = 0; $i < $attempts; $i++)
                    <td class="text-center text-nowrap">
                        @isset ($exams[$i])
                            {{ $exams[$i]['number'] }}/{{ $exams[$i]['total'] }}
                        @else
                            {!! $dash !!}
                        @endisset
                    </td>
                @endfor
            </tr>
        @empty
            <tr>
                <td colspan="{{ 3 + $courseColspan }}" class="text-center text-body-secondary py-4">{{ __('admin/report.table.no_data') }}</td>
            </tr>
        @endforelse
    </tbody>
</table>
