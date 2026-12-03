@extends('admin.lesson._layout')

@php
    $typeLabel = __('admin/lesson.exam_types.'.$type);
    $label = fn (string $key) => \Illuminate\Support\Str::ucfirst(__('admin/lesson.attributes.'.$key));
@endphp

@section('title', __('admin/lesson.exams.title', ['type' => $typeLabel]))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [
        ['label' => __('admin/lesson.title'), 'url' => route('admin.lessons.index')],
        ['label' => $lesson->title, 'url' => route('admin.lessons.show', $lesson)],
        ['label' => __('admin/lesson.exams.breadcrumb').' ('.$typeLabel.')'],
    ]])
@endsection

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')

    {{-- สลับก่อนเรียน / หลังเรียน --}}
    <ul class="nav nav-tabs mb-3">
        @foreach (\App\Models\Manage::TYPES as $tab)
            <li class="nav-item">
                <a class="nav-link @if ($tab === $type) active @endif" href="{{ route('admin.lessons.exams', [$lesson, $tab]) }}">
                    {{ __('admin/lesson.exam_types.'.$tab) }}
                </a>
            </li>
        @endforeach
    </ul>

    {{-- LS-20 เพิ่มชุดข้อสอบ --}}
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-ui-checks"></i> {{ __('admin/lesson.exams.title', ['type' => $typeLabel]) }} — {{ $lesson->title }}</h3></div>
        <div class="card-body">
            @if ($groups->isEmpty())
                <div class="alert alert-info mb-0">{{ __('admin/lesson.exams.no_groups') }}</div>
            @else
                <form method="POST" action="{{ route('admin.lessons.exams.store', [$lesson, $type]) }}" id="manage-form" class="row g-3 align-items-end">
                    @csrf
                    <div class="col-md-6">
                        <label for="group_id" class="form-label">{{ $label('group_id') }} <span class="required-mark">*</span></label>
                        <select name="group_id" id="group_id" class="form-select @error('group_id') is-invalid @enderror">
                            <option value="">{{ __('admin/lesson.exams.choose_group') }}</option>
                            @foreach ($groups as $group)
                                <option value="{{ $group->group_id }}" @selected((int) old('group_id') === (int) $group->group_id)>
                                    {{ $group->group_title }} ({{ __('admin/lesson.exams.questions', ['count' => $questionCounts[$group->group_id] ?? 0]) }})
                                </option>
                            @endforeach
                        </select>
                        @error('group_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label for="manage_row" class="form-label">{{ $label('manage_row') }} <span class="required-mark">*</span></label>
                        <input type="number" name="manage_row" id="manage_row" min="1" step="1" value="{{ old('manage_row') }}"
                               class="form-control @error('manage_row') is-invalid @enderror">
                        @error('manage_row')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary" id="formSave" data-saving="{{ __('admin/lesson.buttons.saving') }}">
                            <i class="bi bi-check-lg"></i> {{ __('admin/lesson.buttons.save') }}
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    {{-- LS-20 รายการที่เลือก / LS-22 ลบ --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h3 class="card-title mb-0 me-auto">{{ __('admin/lesson.exams.selected') }}</h3>
            <form method="GET" action="{{ route('admin.lessons.exams', [$lesson, $type]) }}" class="d-flex flex-wrap gap-2 align-items-center">
                <input type="text" name="group" value="{{ request('group') }}" class="form-control form-control-sm w-auto" placeholder="{{ __('admin/lesson.exams.search_group') }}" aria-label="{{ __('admin/lesson.exams.search_group') }}">
                <input type="number" name="manage_row" value="{{ request('manage_row') }}" min="1" class="form-control form-control-sm" style="width: 9rem;" placeholder="{{ __('admin/lesson.exams.search_row') }}" aria-label="{{ __('admin/lesson.exams.search_row') }}">
                <select name="per_page" class="form-select form-select-sm w-auto" aria-label="{{ __('admin/lesson.per_page') }}" onchange="this.form.submit()">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i> {{ __('admin/lesson.search.submit') }}</button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0" id="manage-table">
                    <thead>
                        <tr>
                            <th style="width: 40px;"><input type="checkbox" class="form-check-input" id="check-all" aria-label="select all"></th>
                            <th>{{ $label('group_id') }}</th>
                            <th class="text-center">{{ $label('manage_row') }}</th>
                            <th class="text-center">{{ __('admin/lesson.exams.question_count') }}</th>
                            <th class="text-center" style="width: 110px;">{{ __('admin/lesson.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($exams as $exam)
                            <tr>
                                <td><input type="checkbox" class="form-check-input row-check" name="ids[]" value="{{ $exam->manage_id }}" form="multi-delete-form" aria-label="select {{ $exam->manage_id }}"></td>
                                <td>{{ $exam->group?->group_title ?? '-' }}</td>
                                <td class="text-center">{{ $exam->manage_row }}</td>
                                <td class="text-center">{{ $questionCounts[$exam->group_id] ?? 0 }}</td>
                                <td class="text-center text-nowrap">
                                    <a href="{{ route('admin.lessons.exams.edit', $exam) }}" class="btn btn-sm btn-outline-primary" title="{{ __('admin/lesson.buttons.edit') }}"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.lessons.exams.destroy', $exam) }}" class="d-inline"
                                          data-confirm="{{ __('admin/lesson.confirm.delete_exam', ['title' => $exam->group?->group_title]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('admin/lesson.buttons.delete') }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-body-secondary py-4">{{ __('admin/lesson.no_data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
            <form method="POST" action="{{ route('admin.lessons.exams.multi-destroy', [$lesson, $type]) }}" id="multi-delete-form" class="me-auto">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-dash-circle"></i> {{ __('admin/lesson.exams.delete_selected') }}</button>
            </form>
            {{ $exams->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const rows = () => document.querySelectorAll('#manage-table .row-check');
        const checkAll = document.getElementById('check-all');
        checkAll?.addEventListener('change', () => rows().forEach(cb => { cb.checked = checkAll.checked; }));

        document.getElementById('multi-delete-form')?.addEventListener('submit', (event) => {
            const count = [...rows()].filter(cb => cb.checked).length;
            if (count === 0) { event.preventDefault(); alert(@json(__('admin/lesson.select_first'))); return; }
            const message = @json(__('admin/lesson.confirm.delete_exams', ['count' => '__COUNT__']));
            if (!confirm(message.replace('__COUNT__', count))) event.preventDefault();
        });

        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', (event) => { if (!confirm(form.dataset.confirm)) event.preventDefault(); });
        });

        // กันกดบันทึกซ้ำ (เหมือนเดิม)
        document.getElementById('manage-form')?.addEventListener('submit', () => {
            const btn = document.getElementById('formSave');
            setTimeout(() => { btn.disabled = true; btn.textContent = btn.dataset.saving; }, 0);
        });
    })();
</script>
@endpush
