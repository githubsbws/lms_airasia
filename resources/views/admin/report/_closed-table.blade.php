{{-- RP-28 ตาราง schedule ที่ปิดแล้ว — หน้าจอ (กดตัวเลขดูรายชื่อ) / Excel / PDF --}}
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.closed.';
    $columns = ['registered' => 'registered', 'passed' => 'passed', 'percent' => null, 'absent' => 'absent', 'not_passed' => 'not_passed'];
    $cell = function (array $stats, string $key, ?string $list, $schedule) use ($screen, $linkBase, $course, $t) {
        if ($key === 'percent') {
            return $stats['percent'] === null ? '-' : number_format($stats['percent'], 2).'%';
        }
        $value = (int) $stats[$key];
        if (! $screen || $value === 0) {
            return number_format($value);
        }
        $url = route('admin.reports.closed.people', $linkBase + [
            'course_id' => $course->getKey(),
            'schedule' => $schedule->getKey(),
            'list' => $list,
        ]);

        return '<a href="'.e($url).'" title="'.e(__($t.'lists.'.$list)).'">'.number_format($value).'</a>';
    };
@endphp
<table @if ($screen) class="table table-bordered table-sm table-hover align-middle report-table mb-0" @else border="1" cellspacing="0" cellpadding="4" class="report-table" @endif>
    <thead>
        <tr>
            <th class="text-center">{{ __($t.'columns.schedule') }}</th>
            <th class="text-center">{{ __($t.'columns.training') }}</th>
            @foreach (array_keys($columns) as $key)
                <th class="text-center">{{ __($t.'columns.'.$key) }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            <tr>
                <td class="text-center fw-semibold @unless ($screen) text @endunless">{{ $row['schedule']->schedule_id }}</td>
                <td class="text-center text-nowrap">{{ $options->date($row['schedule']->training_date_start) }} – {{ $options->date($row['schedule']->training_date_end) }}</td>
                @if ($row['stats'] === null)
                    <td colspan="{{ count($columns) }}" class="text-center text-body-secondary fst-italic">{{ __($t.'no_result') }}</td>
                @elseif (! $row['result']['valid'] && $row['stats']['registered'] === 0)
                    <td colspan="{{ count($columns) }}" class="text-center text-danger fst-italic">{{ __($t.'invalid_result') }}</td>
                @else
                    @foreach ($columns as $key => $list)
                        <td class="text-center">{!! $cell($row['stats'], $key, $list, $row['schedule']) !!}</td>
                    @endforeach
                @endif
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 2 }}" class="text-center text-body-secondary py-4">{{ __($t.'no_schedules') }}</td></tr>
        @endforelse
    </tbody>
</table>
