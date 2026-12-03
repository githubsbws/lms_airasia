@extends('admin.lesson._layout')

@section('title', __('admin/lesson.title'))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [['label' => __('admin/lesson.title')]]])
@endsection

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')

    {{-- LS-02 ค้นหา --}}
    <form method="GET" action="{{ route('admin.lessons.index') }}" class="card card-body mb-3" id="lesson-search">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="search-course" class="form-label">{{ __('admin/lesson.columns.course') }}</label>
                <select name="course_id" id="search-course" class="form-select" onchange="this.form.submit()">
                    <option value="">{{ __('admin/lesson.search.all_courses') }}</option>
                    @foreach ($courses as $id => $courseTitle)
                        <option value="{{ $id }}" @selected((int) request('course_id') === (int) $id)>{{ $courseTitle }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label for="search-title" class="form-label">{{ __('admin/lesson.search.title') }}</label>
                <input type="text" name="title" id="search-title" class="form-control" value="{{ request('title') }}">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> {{ __('admin/lesson.search.submit') }}</button>
                <a href="{{ route('admin.lessons.index') }}" class="btn btn-outline-secondary">{{ __('admin/lesson.search.reset') }}</a>
            </div>
        </div>
    </form>

    {{-- LS-01 ตารางรายการ / LS-03 ปุ่มในตาราง --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h3 class="card-title mb-0 me-auto"><i class="bi bi-journal-text"></i> {{ __('admin/lesson.title') }}</h3>
            <form method="GET" action="{{ route('admin.lessons.index') }}" class="d-flex align-items-center gap-2">
                @foreach (request()->only(['course_id', 'title']) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label for="per-page" class="text-nowrap small">{{ __('admin/lesson.per_page') }}:</label>
                <select name="per_page" id="per-page" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('admin.lessons.create') }}" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> {{ __('admin/lesson.buttons.create') }}</a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0" id="lesson-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" class="form-check-input" id="check-all" aria-label="select all"></th>
                            <th style="width: 22%;">{{ __('admin/lesson.columns.course') }}</th>
                            <th>{{ __('admin/lesson.columns.title') }}</th>
                            <th class="text-center">{{ __('admin/lesson.columns.files') }}</th>
                            <th class="text-center">{{ __('admin/lesson.columns.pre_test') }}</th>
                            <th class="text-center">{{ __('admin/lesson.columns.post_test') }}</th>
                            <th class="text-center" style="width: 130px;">{{ __('admin/lesson.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lessons as $lesson)
                            @php
                                $type = in_array($lesson->type, \App\Models\Lesson::TYPES, true) ? $lesson->type : 'vdo';
                                $fileCount = $lesson->{$lesson->mainFilesRelation().'_count'};
                            @endphp
                            <tr>
                                <td><input type="checkbox" class="form-check-input row-check" name="ids[]" value="{{ $lesson->id }}" form="multi-delete-form" aria-label="select {{ $lesson->id }}"></td>
                                <td>
                                    {{ $lesson->course?->course_title ?? '-' }}
                                    @if ($lesson->course)
                                        <span class="text-body-secondary">({{ $lesson->course->isTms() ? 'TMS' : 'LMS' }})</span>
                                    @endif
                                </td>
                                <td>{{ $lesson->title }}</td>
                                <td class="text-center">
                                    <a href="{{ route('admin.lessons.edit', $lesson) }}#lesson-files" class="btn btn-primary btn-sm text-nowrap">
                                        {{ __('admin/lesson.manage_files.'.$type) }} ({{ $fileCount }})
                                    </a>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.lessons.exams', [$lesson, 'pre']) }}" class="btn btn-outline-primary btn-sm text-nowrap">
                                        {{ __('admin/lesson.buttons.choose_exams') }} ({{ $lesson->pre_exams_count }})
                                    </a>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('admin.lessons.exams', [$lesson, 'post']) }}" class="btn btn-outline-primary btn-sm text-nowrap">
                                        {{ __('admin/lesson.buttons.choose_exams') }} ({{ $lesson->post_exams_count }})
                                    </a>
                                </td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.lessons.show', $lesson) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/lesson.buttons.view') }}"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('admin.lessons.edit', $lesson) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin/lesson.buttons.edit') }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.lessons.destroy', $lesson) }}" class="d-inline"
                                          data-confirm="{{ __('admin/lesson.confirm.delete', ['title' => $lesson->title]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin/lesson.buttons.delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('admin/lesson.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
            {{-- LS-04 ลบหลายรายการ --}}
            <form method="POST" action="{{ route('admin.lessons.multi-destroy') }}" id="multi-delete-form" class="me-auto">
                @csrf
                @method('DELETE')
                @foreach (request()->only(['course_id', 'title', 'per_page']) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-dash-circle"></i> {{ __('admin/lesson.buttons.delete_selected') }}</button>
            </form>
            <span class="small text-body-secondary">{{ __('admin/lesson.total', ['total' => $lessons->total()]) }}</span>
            {{ $lessons->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const checkAll = document.getElementById('check-all');
        const rows = () => document.querySelectorAll('#lesson-table .row-check');

        checkAll?.addEventListener('change', () => rows().forEach(cb => { cb.checked = checkAll.checked; }));

        document.getElementById('multi-delete-form')?.addEventListener('submit', (event) => {
            const count = [...rows()].filter(cb => cb.checked).length;
            if (count === 0) {
                event.preventDefault();
                alert(@json(__('admin/lesson.select_first')));
                return;
            }
            const message = @json(__('admin/lesson.confirm.delete_selected', ['count' => '__COUNT__']));
            if (!confirm(message.replace('__COUNT__', count))) {
                event.preventDefault();
            }
        });

        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', (event) => {
                if (!confirm(form.dataset.confirm)) event.preventDefault();
            });
        });
    })();
</script>
@endpush
