{{-- TR-05…TR-08 เนื้อหารายละเอียด ผู้เรียน 1 คน × หลักสูตร 1 หลักสูตร (ใช้ทั้งในหน้าต่างและหน้าเต็ม show.blade.php) --}}
@use('App\Services\Tracking\TrackingFormat')
@php
    $user = $detail['user'];
    $course = $detail['course'];
    $summary = $detail['summary'];
    $exam = $detail['exam'];
    $name = TrackingFormat::name($user);
    $courseTitle = TrackingFormat::text($course['course_title']);

    $learnBadge = ['pass' => 'text-bg-success', 'learning' => 'text-bg-primary', 'none' => 'text-bg-secondary'];
    $courseBadge = ['complete' => 'text-bg-success', 'learning' => 'text-bg-primary', 'not_started' => 'text-bg-secondary', 'no_lessons' => 'text-bg-light border'];
    $testBadge = ['passed' => 'text-bg-success', 'failed' => 'text-bg-danger', 'pending' => 'text-bg-warning', 'none' => 'text-bg-light border'];
@endphp
<div class="tracking-detail" data-tracking-detail-body>
    {{-- TR-05 ผู้เรียน + หลักสูตร --}}
    <div class="tracking-head">
        <div>
            <div class="tracking-head__name">{{ $name }}</div>
            @if (! empty($user['email']))
                <div class="small text-body-secondary text-break">
                    <i class="bi bi-envelope" aria-hidden="true"></i> {{ $user['email'] }}
                </div>
            @endif
        </div>
        <div class="tracking-head__course">
            <div class="small text-body-secondary">{{ __('admin/tracking.detail.course') }}</div>
            <div class="fw-semibold">
                {{ $courseTitle }}
                @if ($course['cate_id'] !== null)
                    <span class="badge tracking-course-badge {{ $detail['is_tms'] ? 'text-bg-info' : 'text-bg-light border' }}">{{ __('admin/tracking.course_type.'.($detail['is_tms'] ? 'tms' : 'lms')) }}</span>
                @endif
            </div>
        </div>
    </div>

    <dl class="tracking-meta">
        @if ($detail['schedules'] !== [])
            <div class="tracking-meta__wide">
                <dt>{{ __('admin/tracking.detail.registered') }}</dt>
                @foreach ($detail['schedules'] as $schedule)
                    <dd>
                        @if ($schedule['code'] !== null)
                            <span class="fw-medium">{{ __('admin/tracking.detail.schedule', ['code' => $schedule['code']]) }}</span>
                            · {{ __('admin/tracking.detail.training', ['start' => TrackingFormat::date($schedule['start']), 'end' => TrackingFormat::date($schedule['end'])]) }}
                        @else
                            <span class="text-body-secondary">{{ __('admin/tracking.detail.schedule_unknown') }}</span>
                        @endif
                        @if (TrackingFormat::carbon($schedule['registered_at']))
                            <span class="text-body-secondary">· {{ __('admin/tracking.detail.registered_on', ['date' => TrackingFormat::date($schedule['registered_at'])]) }}</span>
                        @endif
                    </dd>
                @endforeach
            </div>
        @endif
        <div>
            <dt>{{ __('admin/tracking.detail.started_at') }}</dt>
            <dd>{{ TrackingFormat::date($summary['started_at']) }}</dd>
        </div>
        <div>
            <dt>{{ __('admin/tracking.detail.last_at') }}</dt>
            <dd>{{ TrackingFormat::dateTime($summary['last_at']) }}</dd>
        </div>
        @if ($summary['completed_at'])
            <div>
                <dt>{{ __('admin/tracking.detail.completed_at') }}</dt>
                <dd>{{ TrackingFormat::date($summary['completed_at']) }}</dd>
            </div>
        @endif
    </dl>

    <div class="row g-3">
        {{-- TR-06 ความคืบหน้าการเรียน --}}
        <div class="col-md-6">
            <section class="tracking-stat" aria-labelledby="tracking-progress-label">
                <h3 class="tracking-stat__label" id="tracking-progress-label">{{ __('admin/tracking.detail.progress') }}</h3>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="tracking-stat__value">{{ __('admin/tracking.detail.progress_value', ['passed' => $summary['passed'], 'total' => $summary['total']]) }}</span>
                    <span class="badge {{ $courseBadge[$summary['status']] }}">{{ __('admin/tracking.course_status.'.$summary['status']) }}</span>
                </div>
                @if ($summary['total'] > 0)
                    <div class="progress" role="progressbar" aria-label="{{ __('admin/tracking.detail.progress_label', ['percent' => $summary['percent']]) }}"
                         aria-valuenow="{{ $summary['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: {{ $summary['percent'] }}%">{{ $summary['percent'] }}%</div>
                    </div>
                    <div class="small text-body-secondary">{{ __('admin/tracking.detail.progress_extra', ['learning' => $summary['learning'], 'not_started' => $summary['not_started']]) }}</div>
                @endif
            </section>
        </div>

        {{-- TR-08 สอบวัดผลหลักสูตร --}}
        <div class="col-md-6">
            <section class="tracking-stat" aria-labelledby="tracking-exam-label">
                <h3 class="tracking-stat__label" id="tracking-exam-label">{{ __('admin/tracking.detail.exam') }}</h3>
                @if (! $exam['available'])
                    <span class="text-body-secondary">{{ __('admin/tracking.detail.exam_unavailable') }}</span>
                @else
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="tracking-stat__value">{{ __('admin/tracking.test_state.'.$exam['state']) }}</span>
                        <span class="badge {{ $testBadge[$exam['state']] }}">
                            {{ $exam['max'] !== null
                                ? __('admin/tracking.detail.attempts_max', ['count' => $exam['count'], 'max' => $exam['max']])
                                : __('admin/tracking.detail.attempts', ['count' => $exam['count']]) }}
                        </span>
                    </div>
                    @if ($exam['score'] !== null || $exam['passed_on'] !== null || $exam['remaining'] !== null)
                        <ul class="small">
                            @if ($exam['score'] !== null)
                                <li>{{ __('admin/tracking.detail.score', ['score' => TrackingFormat::score($exam['score'])]) }}</li>
                            @endif
                            @if ($exam['passed_on'] !== null)
                                <li>{{ __('admin/tracking.detail.passed_on', ['no' => $exam['passed_on']]) }}</li>
                            @endif
                            @if ($exam['remaining'] !== null)
                                <li>{{ __('admin/tracking.detail.remaining', ['count' => $exam['remaining']]) }}</li>
                            @endif
                        </ul>
                    @endif
                @endif
            </section>
        </div>
    </div>

    {{-- TR-06, TR-07 บทเรียน --}}
    <h3 class="tracking-section">{{ __('admin/tracking.detail.lessons', ['count' => $summary['total']]) }}</h3>
    @if ($detail['lessons'] === [])
        <p class="text-body-secondary mb-0">{{ __('admin/tracking.detail.no_lessons') }}</p>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-1 tracking-lessons">
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-center" style="width: 3rem">{{ __('admin/tracking.lesson_columns.no') }}</th>
                        <th scope="col">{{ __('admin/tracking.lesson_columns.title') }}</th>
                        <th scope="col">{{ __('admin/tracking.lesson_columns.learn') }}</th>
                        <th scope="col">{{ __('admin/tracking.lesson_columns.pre') }}</th>
                        <th scope="col">{{ __('admin/tracking.lesson_columns.post') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detail['lessons'] as $i => $lesson)
                        <tr>
                            <td class="text-center text-body-secondary">{{ $i + 1 }}</td>
                            <td class="tracking-lessons__title">{{ TrackingFormat::text($lesson['title']) }}</td>
                            <td>
                                <span class="badge {{ $learnBadge[$lesson['status']] }}">{{ __('admin/tracking.learn_status.'.$lesson['status']) }}</span>
                                @if ($lesson['status'] === 'pass' && TrackingFormat::carbon($lesson['passed_at']))
                                    <span class="tracking-cell-sub">{{ __('admin/tracking.learn_date.passed', ['date' => TrackingFormat::date($lesson['passed_at'])]) }}</span>
                                @elseif ($lesson['status'] === 'learning' && TrackingFormat::carbon($lesson['started_at']))
                                    <span class="tracking-cell-sub">{{ __('admin/tracking.learn_date.started', ['date' => TrackingFormat::date($lesson['started_at'])]) }}</span>
                                @endif
                            </td>
                            {{-- TR-07 สอบก่อน / หลังเรียน: กติกาเดียวกัน --}}
                            @foreach (['pre', 'post'] as $type)
                                @php $test = $lesson[$type]; @endphp
                                <td>
                                    @if (in_array($test['state'], ['passed', 'failed'], true))
                                        <span class="badge {{ $testBadge[$test['state']] }}">{{ __('admin/tracking.test_state.'.$test['state']) }}</span>
                                        {{ TrackingFormat::score($test['score']) }}
                                        <span class="tracking-cell-sub">
                                            {{ __('admin/tracking.test.attempts', ['count' => $test['attempts']]) }}
                                            @if (TrackingFormat::carbon($test['score']['date']))
                                                · {{ TrackingFormat::date($test['score']['date']) }}
                                            @endif
                                        </span>
                                    @elseif ($test['state'] === 'pending')
                                        <span class="badge text-bg-warning">{{ __('admin/tracking.test_state.pending') }}</span>
                                    @else
                                        <span class="text-body-secondary">-</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-body-secondary mb-0">{{ __('admin/tracking.detail.legend') }}</p>
    @endif

    {{-- TR-08 ผลสอบวัดผลแต่ละครั้ง --}}
    @if ($exam['available'] && ($exam['attempts'] !== [] || $exam['state'] !== 'none'))
        <h3 class="tracking-section">{{ __('admin/tracking.detail.exam_attempts') }}</h3>
        @if ($exam['attempts'] === [])
            <p class="text-body-secondary mb-0">{{ __('admin/tracking.detail.no_attempts') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 tracking-attempts">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center" style="width: 5rem">{{ __('admin/tracking.attempt_columns.no') }}</th>
                            <th scope="col">{{ __('admin/tracking.attempt_columns.date') }}</th>
                            <th scope="col">{{ __('admin/tracking.attempt_columns.score') }}</th>
                            <th scope="col">{{ __('admin/tracking.attempt_columns.result') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($exam['attempts'] as $attempt)
                            <tr>
                                <td class="text-center">{{ $attempt['no'] }}</td>
                                <td>{{ TrackingFormat::dateTime($attempt['date']) }}</td>
                                <td>{{ TrackingFormat::score($attempt) }}</td>
                                <td><span class="badge {{ $attempt['passed'] ? 'text-bg-success' : 'text-bg-danger' }}">{{ __('admin/tracking.test_state.'.($attempt['passed'] ? 'passed' : 'failed')) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endif
</div>
