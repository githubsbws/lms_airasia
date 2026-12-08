{{--
    RS-08: เนื้อหาหน้าต่าง Reset การสอบวัดผล (แทน Yii _modal_exam.php) — โหลดผ่าน fetch
    $rows: [{course: CourseOnline, attempts: int}]
--}}
<form method="POST" action="{{ route('admin.reset.users.exam', ['user' => $person->id]) }}" data-reset-form novalidate>
    @csrf
    @if ($courseId)
        <input type="hidden" name="course_id" value="{{ $courseId }}">
    @endif

    <div class="modal-body">
        @include('admin.reset._person-head')

        <div class="alert alert-danger d-none" role="alert" data-reset-errors></div>

        @if ($rows->isEmpty())
            <div class="alert alert-info mb-0">{{ __('admin/reset.dialog.no_exam') }}</div>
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
                            <th>{{ __('admin/reset.dialog.course') }}</th>
                            <th class="text-nowrap text-center">{{ __('admin/reset.dialog.attempts') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php($course = $row['course'])
                            <tr>
                                <td class="text-center">
                                    <input class="form-check-input" type="checkbox" id="reset-exam-{{ $course->course_id }}" name="courses[]"
                                           value="{{ $course->course_id }}" data-reset-item
                                           @checked($courseId && (int) $courseId === (int) $course->course_id)>
                                </td>
                                <td>
                                    <label for="reset-exam-{{ $course->course_id }}" class="mb-0">{{ $course->course_title }}</label>
                                    <span class="badge {{ $course->isTms() ? 'text-bg-warning' : 'text-bg-info' }} ms-1">
                                        {{ $course->isTms() ? __('admin/reset.tms') : __('admin/reset.lms') }}
                                    </span>
                                </td>
                                <td class="text-center text-nowrap">{{ __('admin/reset.dialog.attempts_count', ['count' => $row['attempts']]) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="alert alert-warning small py-2 mb-0">
                <i class="bi bi-exclamation-triangle"></i> {{ __('admin/reset.dialog.exam_effect') }}
            </div>

            @include('admin.reset._confirm-fields')
        @endif
    </div>

    <div class="modal-footer">
        <span class="me-auto small text-body-secondary" data-selected-count
              data-template="{{ __('admin/reset.dialog.selected', ['count' => ':count']) }}"></span>
        <button type="button" class="btn btn-secondary" data-reset-close>{{ __('admin/reset.buttons.close') }}</button>
        @if ($rows->isNotEmpty())
            <button type="submit" class="btn btn-danger" data-reset-submit>
                <i class="bi bi-arrow-counterclockwise"></i> {{ __('admin/reset.buttons.confirm_reset') }}
            </button>
        @endif
    </div>
</form>
