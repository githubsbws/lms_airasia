{{-- RP-21 ตารางภาพรวมหลักสูตร — หน้าจอ ($mode = screen: บทเรียนซ่อนไว้ กดตัวเลขดูรายชื่อ) / Excel / PDF (แสดงทุกบทเรียน) --}}
@php
    $screen = $mode === 'screen';
    $t = 'admin/report.overview.';
    $columns = ['registered', 'learning', 'passed', 'percent', 'not_started', 'not_complete', 'test_passed', 'test_failed'];
    $listTitles = [];
    foreach (\App\Services\Report\CourseOverviewPeople::LISTS as $list) {
        $listTitles[$list] = __('admin/report.people.lists.'.$list);
    }
    // ตัวเลข 1 ช่อง: หน้าจอ + มากกว่า 0 = ลิงก์ไปหน้ารายชื่อ
    $cell = function (array $stats, string $key, array $params) use ($screen, $linkBase, $listTitles, $t) {
        if ($key === 'percent') {
            return $stats['percent'] === null ? '-' : number_format($stats['percent'], 2).'%';
        }
        $value = (int) $stats[$key];
        if (! $screen || $value === 0) {
            return number_format($value);
        }
        $url = route('admin.reports.overview.people', $linkBase + $params + ['list' => $key]);

        return '<a href="'.e($url).'" title="'.e(__($t.'view_list', ['list' => $listTitles[$key]])).'">'.number_format($value).'</a>';
    };
@endphp
<table @if ($screen) class="table table-bordered table-sm align-middle report-table report-overview mb-0" @else border="1" cellspacing="0" cellpadding="4" class="report-table report-overview" @endif>
    <thead>
        <tr>
            <th rowspan="2" class="text-center">{{ __($t.'columns.course') }}</th>
            @foreach (array_slice($columns, 0, 6) as $key)
                <th rowspan="2" class="text-center">{{ __($t.'columns.'.$key) }}</th>
            @endforeach
            <th colspan="2" class="text-center">{{ __($t.'columns.tests') }}</th>
        </tr>
        <tr>
            <th class="text-center">{{ __($t.'columns.test_passed') }}</th>
            <th class="text-center">{{ __($t.'columns.test_failed') }}</th>
        </tr>
    </thead>
    @forelse ($data['groups'] as $group)
        <tbody>
            <tr class="report-category">
                <th colspan="{{ count($columns) + 1 }}" class="text-center">{{ $group['title'] }}</th>
            </tr>
        </tbody>
        @foreach ($group['courses'] as $row)
            @php $courseId = $row['course']->getKey(); @endphp
            <tbody>
                <tr class="report-course">
                    <td>
                        @if ($screen)
                            <button type="button" class="btn btn-link btn-sm p-0 report-toggle" data-lessons-toggle
                                    aria-expanded="false" aria-controls="report-lessons-{{ $courseId }}"
                                    title="{{ __($t.'toggle', ['course' => $row['course']->course_title]) }}">
                                <i class="bi bi-caret-right-fill small" aria-hidden="true"></i> {{ $row['course']->course_title }}
                            </button>
                        @else
                            <b>{{ $row['course']->course_title }}</b>
                        @endif
                        <span class="small text-body-secondary">({{ $row['course']->isTms() ? 'TMS' : 'LMS' }})</span>
                    </td>
                    @foreach ($columns as $key)
                        <td class="report-num text-center">{!! $cell($row['stats'], $key, ['course_id' => $courseId]) !!}</td>
                    @endforeach
                </tr>
            </tbody>
            <tbody id="report-lessons-{{ $courseId }}" class="report-lessons" @if ($screen) hidden @endif>
                @forelse ($row['lessons'] as $item)
                    <tr class="report-lesson">
                        <td>@unless ($screen)&nbsp;&nbsp;&nbsp;» @endunless{{ $item['lesson']->title }}</td>
                        @foreach ($columns as $key)
                            <td class="report-num text-center">{!! $cell($item['stats'], $key, ['course_id' => $courseId, 'lesson' => $item['lesson']->id]) !!}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr class="report-lesson">
                        <td colspan="{{ count($columns) + 1 }}" class="text-body-secondary fst-italic">@unless ($screen)&nbsp;&nbsp;&nbsp;@endunless{{ __($t.'no_lessons') }}</td>
                    </tr>
                @endforelse
            </tbody>
        @endforeach
    @empty
        <tbody>
            <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-body-secondary py-4">{{ __($t.'no_courses') }}</td></tr>
        </tbody>
    @endforelse
</table>
