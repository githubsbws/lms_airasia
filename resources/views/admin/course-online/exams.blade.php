@extends('admin.course-online._layout')

@section('title', __('admin/course_online.exams.title').': '.$course->course_title)

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [__('admin/course_online.exams.title') => null]])
@endsection

@section('content')
    @include('admin.course-online._flash')

    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('admin.course-online.index') }}" class="btn btn-secondary">{{ __('admin/course_online.buttons.back') }}</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <p class="text-muted">{{ __('admin/course_online.required_note') }}</p>
            <form method="POST" action="{{ route('admin.course-online.exams.store', $course) }}" id="manage-form">
                @csrf
                <div class="mb-3">
                    <label for="group_id" class="form-label">{{ __('admin/course_online.attributes.group_id') }} <span class="text-danger">*</span></label>
                    <select name="group_id" id="group_id" class="form-select @error('group_id') is-invalid @enderror" required>
                        <option value="">{{ __('admin/course_online.exams.choose_group') }}</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->group_id }}" @selected((string) old('group_id') === (string) $group->group_id)>
                                {{ $group->group_title }} ({{ __('admin/course_online.exams.question_count', ['count' => $group->questions_count]) }})
                            </option>
                        @endforeach
                    </select>
                    @error('group_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="manage_row" class="form-label">{{ __('admin/course_online.attributes.manage_row') }} <span class="text-danger">*</span></label>
                    <input type="number" min="1" name="manage_row" id="manage_row" value="{{ old('manage_row') }}" required
                           class="form-control @error('manage_row') is-invalid @enderror" style="max-width: 320px">
                    @error('manage_row') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary" id="form-save">{{ __('admin/course_online.buttons.save') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('admin/course_online.exams.selected') }}</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-6">
                    <input type="text" name="group" value="{{ request('group') }}" class="form-control"
                           placeholder="{{ __('admin/course_online.exams.search') }}">
                </div>
                <div class="col-md-3">
                    <select name="per_page" class="form-select" onchange="this.form.submit()">
                        @foreach ($perPageOptions as $option)
                            <option value="{{ $option }}" @selected($perPage === $option)>{{ __('admin/course_online.per_page', ['count' => $option]) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-secondary w-100">{{ __('admin/course_online.search.submit') }}</button>
                </div>
            </form>

            <table class="table table-bordered align-middle">
                <thead>
                    <tr>
                        <th style="width: 40px"><input type="checkbox" id="check-all"></th>
                        <th>{{ __('admin/course_online.exams.group') }}</th>
                        <th>{{ __('admin/course_online.attributes.manage_row') }}</th>
                        <th>{{ __('admin/course_online.exams.available') }}</th>
                        <th class="text-center" style="width: 150px">{{ __('admin/course_online.columns.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($manages as $manage)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $manage->manage_id }}" form="multi-delete-form" class="row-check"></td>
                            <td>{{ $manage->group?->group_title ?? '-' }}</td>
                            <td>{{ $manage->manage_row }}</td>
                            <td>{{ $manage->group?->questions_count ?? 0 }}</td>
                            <td class="text-center text-nowrap">
                                <a href="{{ route('admin.course-online.exams.edit', $manage) }}" class="btn btn-sm btn-warning">{{ __('admin/course_online.buttons.edit') }}</a>
                                <form method="POST" action="{{ route('admin.course-online.exams.destroy', $manage) }}" class="d-inline"
                                      onsubmit="return confirm(@js(__('admin/course_online.exams.confirm_delete')))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">{{ __('admin/course_online.buttons.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">{{ __('admin/course_online.exams.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            <div class="d-flex justify-content-between align-items-center">
                <form id="multi-delete-form" method="POST" action="{{ route('admin.course-online.exams.multi-destroy', $course) }}"
                      onsubmit="return confirmBulkDelete()">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-primary">{{ __('admin/course_online.exams.delete_selected') }}</button>
                </form>
                {{ $manages->links() }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const examText = @json(['selectFirst' => __('admin/course_online.select_first'), 'confirmDelete' => __('admin/course_online.confirm.delete_selected'), 'processing' => __('admin/course_online.buttons.processing')]);

    document.getElementById('check-all').addEventListener('change', function () {
        document.querySelectorAll('.row-check').forEach(cb => cb.checked = this.checked);
    });

    function confirmBulkDelete() {
        if (!document.querySelector('.row-check:checked')) {
            alert(examText.selectFirst);
            return false;
        }
        return confirm(examText.confirmDelete);
    }

    // กันกดซ้ำ (เดิมเปลี่ยนปุ่มเป็น "กำลังประมวล…")
    document.getElementById('manage-form').addEventListener('submit', function () {
        const button = document.getElementById('form-save');
        button.disabled = true;
        button.textContent = examText.processing;
    });
</script>
@endpush
