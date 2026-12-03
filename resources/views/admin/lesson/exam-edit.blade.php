@extends('admin.lesson._layout')

@php
    $typeLabel = __('admin/lesson.exam_types.'.$manage->type);
    $label = fn (string $key) => \Illuminate\Support\Str::ucfirst(__('admin/lesson.attributes.'.$key));
@endphp

@section('title', __('admin/lesson.exams.edit_title'))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [
        ['label' => __('admin/lesson.title'), 'url' => route('admin.lessons.index')],
        ['label' => __('admin/lesson.exams.breadcrumb').' ('.$typeLabel.')', 'url' => route('admin.lessons.exams', [$lesson, $manage->type])],
        ['label' => __('admin/lesson.exams.edit_title')],
    ]])
@endsection

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')

    <div class="card">
        <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-pencil-square"></i> {{ __('admin/lesson.exams.edit_title') }}</h3></div>
        <div class="card-body">
            <dl class="row mb-3">
                <dt class="col-sm-3">{{ __('admin/lesson.columns.title') }}</dt>
                <dd class="col-sm-9">{{ $lesson->title }} ({{ $typeLabel }})</dd>
                <dt class="col-sm-3">{{ $label('group_id') }}</dt>
                <dd class="col-sm-9">{{ $manage->group?->group_title ?? '-' }}</dd>
                <dt class="col-sm-3">{{ __('admin/lesson.exams.question_count') }}</dt>
                <dd class="col-sm-9">{{ __('admin/lesson.exams.questions', ['count' => $questionCount]) }}</dd>
            </dl>

            <form method="POST" action="{{ route('admin.lessons.exams.update', $manage) }}" class="row g-3 align-items-end">
                @csrf
                @method('PUT')
                <div class="col-md-4">
                    <label for="manage_row" class="form-label">{{ $label('manage_row') }} <span class="required-mark">*</span></label>
                    <input type="number" name="manage_row" id="manage_row" min="1" max="{{ $questionCount }}" step="1"
                           value="{{ old('manage_row', $manage->manage_row) }}"
                           class="form-control @error('manage_row') is-invalid @enderror">
                    @error('manage_row')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('admin/lesson.buttons.save') }}</button>
                    <a href="{{ route('admin.lessons.exams', [$lesson, $manage->type]) }}" class="btn btn-outline-secondary">{{ __('admin/lesson.buttons.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
