@extends('admin.course-online._layout')

@section('title', __('admin/course_online.title'))

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => []])
@endsection

@section('content')
    @include('admin.course-online._flash')

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('admin.course-online.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('admin/course_online.create') }}</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="cate_id" class="form-select" onchange="this.form.submit()">
                <option value="">{{ __('admin/course_online.search.all_categories') }}</option>
                @foreach ($categories as $cateId => $cateTitle)
                    <option value="{{ $cateId }}" @selected((string) request('cate_id') === (string) $cateId)>{{ $cateTitle }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <input type="text" name="title" value="{{ request('title') }}" class="form-control"
                   placeholder="{{ __('admin/course_online.search.title') }}">
        </div>
        <div class="col-md-2">
            <select name="per_page" class="form-select" onchange="this.form.submit()">
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ __('admin/course_online.per_page', ['count' => $option]) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-secondary w-100">{{ __('admin/course_online.search.submit') }}</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th style="width: 40px"><input type="checkbox" id="check-all"></th>
                    <th style="width: 80px">{{ __('admin/course_online.columns.picture') }}</th>
                    <th>{{ __('admin/course_online.columns.title') }}</th>
                    <th style="width: 130px">{{ __('admin/course_online.columns.category') }}</th>
                    <th style="width: 10%">{{ __('admin/course_online.columns.created') }}</th>
                    <th class="text-center">{{ __('admin/course_online.columns.lessons') }}</th>
                    <th class="text-center">{{ __('admin/course_online.columns.exams') }}</th>
                    <th class="text-center" style="width: 50px">{{ __('admin/course_online.columns.move') }}</th>
                    <th class="text-center">{{ __('admin/course_online.columns.status') }}</th>
                    <th class="text-center">{{ __('admin/course_online.columns.actions') }}</th>
                </tr>
            </thead>
            <tbody id="course-rows">
                @forelse ($courses as $course)
                    <tr data-id="{{ $course->course_id }}">
                        <td>
                            <input type="checkbox" name="ids[]" value="{{ $course->course_id }}" form="multi-delete-form" class="row-check">
                        </td>
                        <td>
                            @if ($pictureUrl = $course->pictureUrl('small'))
                                <img src="{{ $pictureUrl }}" alt="" class="img-thumbnail" width="70">
                            @endif
                        </td>
                        <td>{{ $course->course_title }} ({{ $course->isTms() ? 'TMS' : 'LMS' }})</td>
                        <td>{{ $course->category?->cate_title }}</td>
                        <td class="text-nowrap">{{ \App\Support\DisplayDate::date($course->create_date) }}</td>
                        <td class="text-center">
                            <a href="{{ route('admin.course-online.lessons.sort', $course) }}" class="btn btn-sm btn-primary">
                                {{ __('admin/course_online.buttons.sort_lessons', ['count' => $course->lessons_count]) }}
                            </a>
                        </td>
                        <td class="text-center">
                            <a href="{{ route('admin.course-online.exams', $course) }}" class="btn btn-sm btn-primary">
                                {{ __('admin/course_online.buttons.choose_exams', ['count' => $course->exam_sets_count]) }}
                            </a>
                        </td>
                        <td class="text-center">
                            <span class="btn btn-sm btn-dark drag-handle" title="{{ __('admin/course_online.buttons.drag') }}" style="cursor: move"><i class="bi bi-arrows-move"></i></span>
                        </td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('admin.course-online.toggle-status', $course) }}">
                                @csrf
                                @method('PATCH')
                                @if ($course->status === 1)
                                    <button class="btn btn-sm btn-success">{{ __('admin/course_online.buttons.on') }}</button>
                                @else
                                    <button class="btn btn-sm btn-danger">{{ __('admin/course_online.buttons.off') }}</button>
                                @endif
                            </form>
                        </td>
                        <td class="text-center text-nowrap">
                            <a href="{{ route('admin.course-online.show', $course) }}" class="btn btn-sm btn-info">{{ __('admin/course_online.buttons.view') }}</a>
                            <a href="{{ route('admin.course-online.edit', $course) }}" class="btn btn-sm btn-warning">{{ __('admin/course_online.buttons.edit') }}</a>
                            <form method="POST" action="{{ route('admin.course-online.destroy', $course) }}" class="d-inline"
                                  onsubmit="return confirm(@js(__('admin/course_online.confirm.delete')))">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger">{{ __('admin/course_online.buttons.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted">{{ __('admin/course_online.no_data') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-between align-items-center">
        <form id="multi-delete-form" method="POST" action="{{ route('admin.course-online.multi-destroy') }}"
              onsubmit="return confirmBulkDelete()">
            @csrf
            @method('DELETE')
            <button class="btn btn-primary">{{ __('admin/course_online.buttons.delete_selected') }}</button>
        </form>
        {{ $courses->links() }}
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
    const courseText = @json(['selectFirst' => __('admin/course_online.select_first'), 'confirmDelete' => __('admin/course_online.confirm.delete_selected'), 'orderFailed' => __('admin/course_online.messages.order_failed')]);

    document.getElementById('check-all').addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
    });

    function confirmBulkDelete() {
        if (!document.querySelector('.row-check:checked')) {
            alert(courseText.selectFirst);
            return false;
        }
        return confirm(courseText.confirmDelete);
    }

    // ลากเรียงแถว (แทน InitialSortTable() + /CourseOnline/sequence เดิม)
    Sortable.create(document.getElementById('course-rows'), {
        handle: '.drag-handle',
        animation: 150,
        onEnd() {
            const items = [...document.querySelectorAll('#course-rows tr[data-id]')].map(tr => tr.dataset.id);
            fetch(@json(route('admin.course-online.sequence')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ items }),
            }).then(response => {
                if (!response.ok) {
                    alert(courseText.orderFailed);
                    location.reload();
                }
            });
        },
    });
</script>
@endpush
