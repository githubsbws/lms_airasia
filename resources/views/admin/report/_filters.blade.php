{{-- RP-01 ฟอร์มค้นหากลางของทุกรายงาน — แสดงเฉพาะช่องที่รายงานนั้นใช้ ($filters->fields) --}}
@use('App\Services\Report\ReportFilters', 'F')
@php
    $t = 'admin/report.filters.';
    $courseRequired ??= ! in_array($report, ['by-course', 'overview'], true);
    $scheduleAllLabel ??= __($t.'schedule_all');
    $noSchedulesLabel ??= __($t.'no_schedules');
    $scheduleHint ??= __($t.'schedule_hint');
    $datesHint ??= __($t.'dates_hint.'.($report === 'pre-post-test' ? 'test' : 'learn'));
    $selectedLessons = $filters->lessons->map(fn ($l) => (int) $l->getKey())->all();
@endphp
<form method="GET" action="{{ route($route) }}" id="report-filters" class="card report-filters mb-3" data-report-form>
    <div class="card-header d-flex align-items-center gap-2">
        <i class="bi bi-funnel" aria-hidden="true"></i>
        <span class="fw-semibold">{{ __($t.'heading') }}</span>
    </div>
    <div class="card-body">
        <input type="hidden" name="run" value="1">
        @if ($filters->perPage !== (int) config('report.per_page', 25))
            <input type="hidden" name="per_page" value="{{ $filters->perPage }}">
        @endif

        <div class="row g-3">
            @if ($filters->uses(F::COURSE))
                <div class="col-lg-6">
                    <label class="form-label" for="report-course">
                        {{ __($t.'course') }} @if ($courseRequired)<span class="text-danger">*</span>@endif
                    </label>
                    <select name="course_id" id="report-course" class="form-select"
                            data-report-select data-autosubmit data-clears="schedule lessons[] learners"
                            data-placeholder="{{ $courseRequired ? __($t.'course_placeholder') : __($t.'all_courses') }}">
                        <option value="">{{ $courseRequired ? __($t.'course_placeholder') : __($t.'all_courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->getKey() }}" @selected($filters->course?->getKey() == $course->getKey())>
                                {{ $course->course_title }} ({{ $course->isTms() ? 'TMS' : 'LMS' }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __($t.'course_hint') }}</div>
                </div>
            @endif

            @if ($filters->uses(F::SCHEDULE))
                <div class="col-lg-6">
                    <label class="form-label" for="report-schedule">{{ __($t.'schedule') }}</label>
                    <select name="schedule" id="report-schedule" class="form-select" data-report-select
                            @disabled(! $filters->course || $schedules->isEmpty())
                            data-placeholder="{{ $scheduleAllLabel }}">
                        <option value="">
                            @if (! $filters->course)
                                {{ __($t.'schedule_pick_course') }}
                            @elseif ($schedules->isEmpty())
                                {{ $noSchedulesLabel }}
                            @else
                                {{ $scheduleAllLabel }}
                            @endif
                        </option>
                        @foreach ($schedules as $schedule)
                            <option value="{{ $schedule->getKey() }}" @selected($filters->schedule?->getKey() == $schedule->getKey())>
                                {{ $options->scheduleLabel($schedule) }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ $scheduleHint }}</div>
                </div>
            @endif

            @if ($filters->uses(F::COURSE_TYPE))
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="report-course-type">{{ __($t.'course_type') }}</label>
                    <select name="course_type" id="report-course-type" class="form-select">
                        <option value="">{{ __($t.'all') }}</option>
                        @foreach ($courseTypes as $value => $label)
                            <option value="{{ $value }}" @selected($filters->courseType === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __($t.'course_type_hint') }}</div>
                </div>
            @endif

            @if ($filters->uses(F::LESSONS))
                <div class="col-12">
                    <label class="form-label" for="report-lessons">
                        {{ __($t.'lessons') }} @unless ($lessonsInCourse)<span class="text-danger">*</span>@endunless
                    </label>
                    <select name="lessons[]" id="report-lessons" class="form-select" multiple data-report-select
                            @disabled($lessonsInCourse && ! $filters->course)
                            data-placeholder="{{ $lessonsInCourse ? ($filters->course ? __($t.'lessons_all') : __($t.'lessons_pick_course')) : __($t.'lessons_placeholder') }}">
                        @foreach ($lessonGroups as $group)
                            @if ($lessonsInCourse)
                                @foreach ($group['lessons'] as $lesson)
                                    <option value="{{ $lesson->id }}" @selected(in_array((int) $lesson->id, $selectedLessons, true))>{{ $lesson->title }}</option>
                                @endforeach
                            @else
                                <optgroup label="{{ $group['course']->course_title }}">
                                    @foreach ($group['lessons'] as $lesson)
                                        <option value="{{ $lesson->id }}" data-course="{{ $group['course']->course_title }}" @selected(in_array((int) $lesson->id, $selectedLessons, true))>{{ $lesson->title }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-text">{{ $lessonsInCourse ? __($t.'lessons_hint_course') : __($t.'lessons_hint') }}</div>
                </div>
            @endif

            @if ($filters->uses(F::SEARCH))
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="report-q">{{ __($t.'search') }}</label>
                    <input type="search" name="q" id="report-q" class="form-control" maxlength="100"
                           value="{{ $filters->search }}" placeholder="{{ __($t.'search_placeholder') }}">
                </div>
            @endif

            @if ($filters->uses(F::TYPE_USER) && $typeUsers !== [])
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="report-type-user">{{ __($t.'type_user') }}</label>
                    <select name="type_user" id="report-type-user" class="form-select">
                        <option value="">{{ __($t.'all') }}</option>
                        @foreach ($typeUsers as $value => $label)
                            <option value="{{ $value }}" @selected($filters->typeUser === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($filters->uses(F::LEARNERS))
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="report-learners">{{ __($t.'learners') }}</label>
                    <select name="learners" id="report-learners" class="form-select">
                        @foreach ([F::LEARNERS_STARTED, F::LEARNERS_ALL] as $value)
                            <option value="{{ $value }}" @selected($filters->learners === $value)>{{ __($t.'learners_options.'.$value) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if ($filters->uses(F::ORG))
                @foreach ($orgFilters as $name => $choices)
                    <div class="col-md-6 col-xl-4">
                        <label class="form-label" for="report-{{ $name }}">{{ __($t.'org.'.$name) }}</label>
                        <select name="{{ $name }}[]" id="report-{{ $name }}" class="form-select" multiple data-report-select
                                data-placeholder="{{ __($t.'all') }}">
                            @foreach ($choices as $id => $label)
                                <option value="{{ $id }}" @selected(in_array($id, $filters->org[$name] ?? [], true))>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            @endif

            @if ($filters->uses(F::DATES))
                <div class="col-md-6 col-xl-4">
                    <label class="form-label" for="report-date-from">{{ __($t.'dates') }}</label>
                    <div class="input-group">
                        <input type="date" name="date_from" id="report-date-from" class="form-control"
                               value="{{ $filters->dateFrom?->format('Y-m-d') }}" aria-label="{{ __($t.'date_from') }}">
                        <span class="input-group-text">–</span>
                        <input type="date" name="date_to" id="report-date-to" class="form-control"
                               value="{{ $filters->dateTo?->format('Y-m-d') }}" aria-label="{{ __($t.'date_to') }}">
                    </div>
                    <div class="form-text">{{ $datesHint }}</div>
                </div>
            @endif
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-search" aria-hidden="true"></i> {{ __($t.'submit') }}
        </button>
        <a href="{{ route($route) }}" class="btn btn-outline-secondary">
            <i class="bi bi-x-circle" aria-hidden="true"></i> {{ __($t.'reset') }}
        </a>
    </div>
</form>
