{{-- EX-01…EX-03, EX-07 (บทเรียน) / EX-08…EX-10, EX-14 (หลักสูตร) — $kind = 'lesson' | 'course' --}}
@extends('admin.exam._layout')

@php
    $t = "admin/exam.$kind";
    $r = "admin.$kind-exams.";
    $questionsReady = Route::has($r.'questions.index');
    $returnUrl = url()->full();
@endphp

@section('title', __("$t.title"))

@section('breadcrumb')
    @include('admin.exam._breadcrumb', ['items' => [[__("$t.title"), null]]])
@endsection

@section('content')
<div class="exam-module">
    @include('admin.exam._flash')

    {{-- EX-02 / EX-09 ค้นหา --}}
    <div class="card card-outline card-primary mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route($r.'index') }}" id="exam-search" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1" for="search-course">{{ __('admin/exam.search.course') }}</label>
                    <select name="course_id" id="search-course" class="form-select" data-autosubmit>
                        <option value="">{{ __('admin/exam.search.all_courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->course_id }}" @selected($filters['course_id'] === (int) $course->course_id)>{{ $course->course_title }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($kind === 'lesson')
                    <div class="col-md-3">
                        <label class="form-label small mb-1" for="search-lesson">{{ __('admin/exam.search.lesson') }}</label>
                        <input type="search" name="lesson" id="search-lesson" class="form-control" value="{{ $filters['lesson'] }}" maxlength="100">
                    </div>
                @endif
                <div class="col-md">
                    <label class="form-label small mb-1" for="search-title">{{ __('admin/exam.search.title') }}</label>
                    <input type="search" name="title" id="search-title" class="form-control" value="{{ $filters['title'] }}" maxlength="100">
                </div>
                <div class="col-md-auto d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> {{ __('admin/exam.search.submit') }}</button>
                    @if (array_filter($filters))
                        <a href="{{ route($r.'index', ['per_page' => $perPage]) }}" class="btn btn-outline-secondary">{{ __('admin/exam.search.reset') }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center gap-2">
            <h3 class="card-title mb-0 me-auto">
                {{ __("$t.title") }}
                <span class="text-body-secondary small ms-1">{{ __('admin/exam.total', ['count' => number_format($groups->total())]) }}</span>
            </h3>
            <div class="d-flex align-items-center gap-1 small">
                <label for="per-page" class="text-nowrap">{{ __('admin/exam.per_page') }}</label>
                <select name="per_page" id="per-page" form="exam-search" class="form-select form-select-sm w-auto" data-autosubmit>
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span class="text-nowrap">{{ __('admin/exam.rows') }}</span>
            </div>
            <a href="{{ route($r.'create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> {{ __("$t.create") }}
            </a>
        </div>

        <div class="card-body p-0">
            <p class="text-body-secondary small px-3 pt-3 mb-2">{{ __("$t.intro") }}</p>
            @unless ($questionsReady)
                <p class="small text-body-secondary px-3 mb-2"><i class="bi bi-info-circle"></i> {{ __('admin/exam.questions.pending') }}</p>
            @endunless

            <div class="table-responsive">
                <table class="table table-hover mb-0" id="exam-table">
                    <thead class="table-light">
                        <tr>
                            <th class="col-check text-center">
                                <input type="checkbox" class="form-check-input" id="check-all" aria-label="{{ __('admin/exam.buttons.select_all') }}">
                            </th>
                            <th class="col-no text-center">{{ __('admin/exam.columns.no') }}</th>
                            <th>{{ __("$t.parent") }}</th>
                            <th>{{ __('admin/exam.columns.group_title') }}</th>
                            <th class="col-count text-center">{{ __('admin/exam.columns.questions') }}</th>
                            <th class="col-tools">{{ __('admin/exam.columns.question_tools') }}</th>
                            <th class="col-actions text-center">{{ __('admin/exam.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($groups as $group)
                            @php
                                $parent = $kind === 'lesson' ? $group->lesson : $group->course;
                                $course = $kind === 'lesson' ? $group->lesson?->course : $group->course;
                                $title = $kind === 'lesson' ? $parent?->title : $parent?->course_title;
                            @endphp
                            <tr>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input row-check" name="ids[]" value="{{ $group->group_id }}"
                                           form="multi-delete-form" aria-label="{{ __('admin/exam.buttons.select_row') }} {{ $group->group_title }}">
                                </td>
                                <td class="text-center text-body-secondary">{{ $groups->firstItem() + $loop->index }}</td>
                                <td>
                                    @if ($parent)
                                        <div class="fw-semibold">
                                            {{ $title }}
                                            @if ($parent->active !== 'y')
                                                <span class="badge text-bg-danger">{{ __("$t.parent_deleted") }}</span>
                                            @endif
                                        </div>
                                        @if ($course)
                                            <div class="parent-sub text-body-secondary">
                                                @if ($kind === 'lesson') {{ $course->course_title }} @endif
                                                <span class="badge {{ $course->isTms() ? 'text-bg-info' : 'text-bg-secondary' }}">{{ $course->isTms() ? 'TMS' : 'LMS' }}</span>
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-body-secondary">{{ __('admin/exam.none') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route($r.'show', $group) }}" class="link-body-emphasis text-decoration-none">{{ $group->group_title }}</a>
                                </td>
                                <td class="text-center">
                                    <span class="badge rounded-pill {{ $group->questions_count ? 'text-bg-primary' : 'text-bg-light border' }}">{{ number_format($group->questions_count) }}</span>
                                </td>
                                <td class="col-tools">
                                    @include('admin.exam._question-buttons', ['kind' => $kind, 'group' => $group])
                                </td>
                                <td class="col-actions">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <a href="{{ route($r.'show', $group) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('admin/exam.buttons.view') }}">
                                            <i class="bi bi-eye"></i><span class="visually-hidden">{{ __('admin/exam.buttons.view') }}</span>
                                        </a>
                                        <a href="{{ route($r.'edit', $group) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin/exam.buttons.edit') }}">
                                            <i class="bi bi-pencil"></i><span class="visually-hidden">{{ __('admin/exam.buttons.edit') }}</span>
                                        </a>
                                        <form method="POST" action="{{ route($r.'destroy', $group) }}" class="d-inline"
                                              data-confirm="{{ __("$t.confirm_delete", ['name' => $group->group_title]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="return" value="{{ $returnUrl }}">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin/exam.buttons.delete') }}">
                                                <i class="bi bi-trash"></i><span class="visually-hidden">{{ __('admin/exam.buttons.delete') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-body-secondary py-5">{{ __('admin/exam.no_data') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer d-flex flex-wrap align-items-center gap-2">
            <button type="submit" form="multi-delete-form" class="btn btn-sm btn-outline-danger me-auto" id="bulk-delete" disabled>
                <i class="bi bi-trash"></i> {{ __('admin/exam.buttons.delete_selected') }} <span class="badge text-bg-danger d-none" id="bulk-count">0</span>
            </button>
            @if ($groups->hasPages())
                <div class="mb-n3">{{ $groups->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    </div>

    {{-- EX-07 / EX-14 ลบหลายรายการ: checkbox ในตารางผูกกับฟอร์มนี้ด้วย attribute form="multi-delete-form" --}}
    <form method="POST" action="{{ route($r.'multi-destroy') }}" id="multi-delete-form"
          data-confirm-many="{{ __('admin/exam.confirm.delete_selected') }}">
        @csrf
        @method('DELETE')
        <input type="hidden" name="return" value="{{ $returnUrl }}">
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    // ค้นหาทันทีเมื่อเปลี่ยนหลักสูตร / จำนวนแถว
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => document.getElementById('exam-search').requestSubmit());
    });

    // ยืนยันก่อนลบทีละรายการ
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // เลือกหลายรายการ + ลบที่เลือก
    const checkAll = document.getElementById('check-all');
    const rows = Array.from(document.querySelectorAll('.row-check'));
    const bulkBtn = document.getElementById('bulk-delete');
    const bulkCount = document.getElementById('bulk-count');
    const bulkForm = document.getElementById('multi-delete-form');

    const sync = () => {
        const n = rows.filter((c) => c.checked).length;
        bulkBtn.disabled = n === 0;
        bulkCount.textContent = n;
        bulkCount.classList.toggle('d-none', n === 0);
        checkAll.checked = n > 0 && n === rows.length;
        checkAll.indeterminate = n > 0 && n < rows.length;
    };
    checkAll.disabled = rows.length === 0;
    checkAll.addEventListener('change', () => { rows.forEach((c) => { c.checked = checkAll.checked; }); sync(); });
    rows.forEach((c) => c.addEventListener('change', sync));
    bulkForm.addEventListener('submit', (e) => {
        const n = rows.filter((c) => c.checked).length;
        if (n === 0 || !confirm(bulkForm.dataset.confirmMany.replace(':count', n))) e.preventDefault();
    });
    sync();
})();
</script>
@endpush
