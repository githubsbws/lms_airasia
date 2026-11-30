@extends('admin.course-online._layout')

@section('title', __('admin/course_online.exams.edit').': '.$course->course_title)

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [
        __('admin/course_online.exams.title') => route('admin.course-online.exams', $course),
        __('admin/course_online.exams.edit') => null,
    ]])
@endsection

@section('content')
    @include('admin.course-online._flash')

    <div class="card">
        <div class="card-body">
            <p>{{ __('admin/course_online.exams.group') }}: <strong>{{ $manage->group?->group_title ?? '-' }}</strong></p>

            <form method="POST" action="{{ route('admin.course-online.exams.update', $manage) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="manage_row" class="form-label">{{ __('admin/course_online.attributes.manage_row') }} <span class="text-danger">*</span></label>
                    <input type="number" min="1" name="manage_row" id="manage_row" required
                           value="{{ old('manage_row', $manage->manage_row) }}"
                           class="form-control @error('manage_row') is-invalid @enderror" style="max-width: 320px">
                    @error('manage_row') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button type="submit" class="btn btn-primary">{{ __('admin/course_online.buttons.save') }}</button>
                <a href="{{ route('admin.course-online.exams', $course) }}" class="btn btn-secondary">{{ __('admin/course_online.buttons.cancel') }}</a>
            </form>
        </div>
    </div>
@endsection
