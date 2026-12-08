{{--
    RS-06: เนื้อหาหน้าต่าง Reset การเรียน (แทน Yii _modal_learn.php) — โหลดผ่าน fetch
    $groups: [{course: CourseOnline, lessons: [{key "course_id:lesson_id", lesson: Lesson, status, scores[]}]}]
--}}
<form method="POST" action="{{ route('admin.reset.users.learn', ['user' => $person->id]) }}" data-reset-form novalidate>
    @csrf
    @if ($courseId)
        <input type="hidden" name="course_id" value="{{ $courseId }}">
    @endif

    <div class="modal-body">
        @include('admin.reset._person-head')

        <div class="alert alert-danger d-none" role="alert" data-reset-errors></div>

        @if ($groups->isEmpty())
            <div class="alert alert-info mb-0">{{ __('admin/reset.dialog.no_learn') }}</div>
        @else
            <div class="table-responsive reset-options border rounded mb-3">
                <table class="table table-sm table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 6.5rem">
                                <div class="form-check d-inline-flex align-items-center gap-1 mb-0">
                                    <input class="form-check-input" type="checkbox" id="reset-check-all" data-check-all>
                                    <label class="form-check-label small" for="reset-check-all">{{ __('admin/reset.dialog.select_all') }}</label>
                                </div>
                            </th>
                            <th>{{ __('admin/reset.dialog.course_lesson') }}</th>
                            <th class="text-nowrap">{{ __('admin/reset.dialog.learn_status') }}</th>
                            <th>{{ __('admin/reset.dialog.lesson_scores') }}</th>
                        </tr>
                    </thead>
                    @foreach ($groups as $group)
                        @php($course = $group['course'])
                        <tbody>
                            <tr class="reset-group-row">
                                <td class="text-center">
                                    <input class="form-check-input" type="checkbox" id="reset-course-{{ $course->course_id }}"
                                           data-check-group="c{{ $course->course_id }}"
                                           aria-label="{{ $course->course_title }}">
                                </td>
                                <td colspan="3">
                                    <label for="reset-course-{{ $course->course_id }}" class="fw-semibold mb-0">{{ $course->course_title }}</label>
                                    <span class="badge {{ $course->isTms() ? 'text-bg-warning' : 'text-bg-info' }} ms-1">
                                        {{ $course->isTms() ? __('admin/reset.tms') : __('admin/reset.lms') }}
                                    </span>
                                </td>
                            </tr>
                            @foreach ($group['lessons'] as $item)
                                @php($inputId = 'reset-lesson-'.str_replace(':', '-', $item['key']))
                                <tr>
                                    <td class="text-center">
                                        <input class="form-check-input" type="checkbox" id="{{ $inputId }}" name="lessons[]"
                                               value="{{ $item['key'] }}" data-reset-item data-group="c{{ $course->course_id }}">
                                    </td>
                                    <td class="ps-4">
                                        <label for="{{ $inputId }}" class="mb-0">{{ $item['lesson']->title }}</label>
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($item['status'] === null)
                                            <span class="text-body-secondary">-</span>
                                        @elseif ($item['status'] === 'pass')
                                            <span class="badge text-bg-success">{{ __('admin/reset.lesson_status.pass') }}</span>
                                        @elseif ($item['status'] === 'learning')
                                            <span class="badge text-bg-primary">{{ __('admin/reset.lesson_status.learning') }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ $item['status'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @forelse ($item['scores'] as $score)
                                            <span class="badge text-bg-light border reset-score">
                                                {{ \Illuminate\Support\Facades\Lang::has('admin/reset.score_types.'.$score['type']) ? __('admin/reset.score_types.'.$score['type']) : $score['type'] }}
                                                {{ $score['number'] ?? '-' }}/{{ $score['total'] ?? '-' }}
                                            </span>
                                        @empty
                                            <span class="text-body-secondary">-</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            </div>

            <div class="alert alert-warning small py-2 mb-0">
                <i class="bi bi-exclamation-triangle"></i> {{ __('admin/reset.dialog.learn_effect') }}
            </div>

            @include('admin.reset._confirm-fields')
        @endif
    </div>

    <div class="modal-footer">
        <span class="me-auto small text-body-secondary" data-selected-count
              data-template="{{ __('admin/reset.dialog.selected', ['count' => ':count']) }}"></span>
        <button type="button" class="btn btn-secondary" data-reset-close>{{ __('admin/reset.buttons.close') }}</button>
        @if ($groups->isNotEmpty())
            <button type="submit" class="btn btn-danger" data-reset-submit>
                <i class="bi bi-arrow-counterclockwise"></i> {{ __('admin/reset.buttons.confirm_reset') }}
            </button>
        @endif
    </div>
</form>
