{{--
    RS-11: ประวัติการ Reset ของผู้เรียน (แทน Yii _reset_detail.php) — โหลดผ่าน fetch
    $logs: LogReset ล่าสุดก่อน, $courses/$lessons: keyBy id, $resetters: [users.id => ชื่อ]
--}}
<div class="modal-body">
    @include('admin.reset._person-head')

    @if ($logs->isEmpty())
        <div class="alert alert-info mb-0">{{ __('admin/reset.history.empty') }}</div>
    @else
        <div class="table-responsive">
            <table class="table table-sm table-striped table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center">{{ __('admin/reset.history.no') }}</th>
                        <th class="text-nowrap">{{ __('admin/reset.history.type') }}</th>
                        <th>{{ __('admin/reset.history.course') }}</th>
                        <th>{{ __('admin/reset.history.lesson') }}</th>
                        <th>{{ __('admin/reset.history.description') }}</th>
                        <th class="text-nowrap">{{ __('admin/reset.history.date') }}</th>
                        <th class="text-nowrap">{{ __('admin/reset.history.by') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        @php
                            $course = $courses->get($log->course_id);
                            $lesson = $log->lesson_id ? $lessons->get($log->lesson_id) : null;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $loop->iteration }}</td>
                            <td class="text-nowrap">
                                @if ($log->isExam())
                                    <span class="badge text-bg-warning">{{ __('admin/reset.history.type_exam') }}</span>
                                @else
                                    <span class="badge text-bg-primary">{{ __('admin/reset.history.type_learn') }}</span>
                                @endif
                            </td>
                            <td class="small">
                                {{ $course?->course_title ?? ($log->course_id ? '#'.$log->course_id.' '.__('admin/reset.history.deleted') : '-') }}
                            </td>
                            <td class="small">
                                @if (! $log->lesson_id)
                                    -
                                @else
                                    {{ $lesson?->title ?? '#'.$log->lesson_id.' '.__('admin/reset.history.deleted') }}
                                @endif
                            </td>
                            <td class="small" style="white-space: pre-line">{{ $log->reset_description }}</td>
                            <td class="text-nowrap small">
                                {{ $log->reset_date ? \App\Support\DisplayDate::dateTime($log->reset_date) : '-' }}
                            </td>
                            <td class="small">{{ $resetters[$log->reset_by] ?? ($log->reset_by ? '#'.$log->reset_by : '-') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($more)
            <div class="form-text">{{ __('admin/reset.history.more', ['limit' => $limit]) }}</div>
        @endif
    @endif
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-reset-close>{{ __('admin/reset.buttons.close') }}</button>
</div>
