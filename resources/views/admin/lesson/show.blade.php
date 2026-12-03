@extends('admin.lesson._layout')

@section('title', __('admin/lesson.show'))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [
        ['label' => __('admin/lesson.title'), 'url' => route('admin.lessons.index')],
        ['label' => $lesson->title],
    ]])
@endsection

@php
    $label = fn (string $key) => \Illuminate\Support\Str::ucfirst(__('admin/lesson.attributes.'.$key));
    $type = in_array($lesson->type, \App\Models\Lesson::TYPES, true) ? $lesson->type : 'vdo';
@endphp

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <h3 class="card-title mb-0 me-auto">{{ $lesson->title }}</h3>
            <a href="{{ route('admin.lessons.edit', $lesson) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil"></i> {{ __('admin/lesson.buttons.edit') }}</a>
            <form method="POST" action="{{ route('admin.lessons.destroy', $lesson) }}" class="d-inline"
                  onsubmit="return confirm(@js(__('admin/lesson.confirm.delete', ['title' => $lesson->title])))">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> {{ __('admin/lesson.buttons.delete') }}</button>
            </form>
            <a href="{{ route('admin.lessons.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('admin/lesson.buttons.back') }}</a>
        </div>
        <div class="card-body p-0">
            <table class="table table-bordered mb-0" id="lesson-detail">
                <tbody>
                    <tr>
                        <th style="width: 25%;">{{ $label('image') }}</th>
                        <td>
                            @if ($lesson->imageUrl())
                                <img src="{{ $lesson->imageUrl('thumb') }}" alt="{{ $lesson->image }}" class="img-thumbnail lesson-thumb">
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>{{ $label('course_id') }}</th>
                        <td>
                            {{ $lesson->course?->course_title ?? '-' }}
                            @if ($lesson->course)
                                <span class="text-body-secondary">({{ $lesson->course->isTms() ? 'TMS' : 'LMS' }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr><th>{{ $label('title') }}</th><td>{{ $lesson->title }}</td></tr>
                    <tr><th>{{ $label('description') }}</th><td style="white-space: pre-line;">{{ $lesson->description }}</td></tr>
                    <tr><th>{{ $label('type') }}</th><td>{{ __('admin/lesson.types.'.$type) }}</td></tr>
                    <tr>
                        <th>{{ $label('cate_percent') }}</th>
                        <td>{{ $lesson->cate_percent !== null ? (float) $lesson->cate_percent : '-' }} {{ __('admin/lesson.form.percent') }}</td>
                    </tr>
                    <tr><th>{{ $label('cate_amount') }}</th><td>{{ $lesson->cate_amount ?? '-' }} {{ __('admin/lesson.form.times') }}</td></tr>
                    <tr><th>{{ $label('time_test') }}</th><td>{{ $lesson->time_test ?? '-' }} {{ __('admin/lesson.form.minutes') }}</td></tr>
                    <tr>
                        <th>{{ $label('status') }}</th>
                        <td>
                            @if ($lesson->status === 'y')
                                <span class="badge text-bg-success">{{ __('admin/lesson.form.status_on') }}</span>
                            @else
                                <span class="badge text-bg-secondary">{{ __('admin/lesson.form.status_off') }}</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>{{ $label('files') }}</th>
                        <td>
                            <a href="{{ route('admin.lessons.edit', $lesson) }}#lesson-files">
                                {{ __('admin/lesson.manage_files.'.$type) }} ({{ $lesson->{$lesson->mainFilesRelation().'_count'} }})
                            </a>
                            · {{ __('admin/lesson.upload.doc') }}: {{ $lesson->docs_count }}
                        </td>
                    </tr>
                    <tr>
                        <th>{{ __('admin/lesson.exams.breadcrumb') }}</th>
                        <td>
                            <a href="{{ route('admin.lessons.exams', [$lesson, 'pre']) }}">{{ __('admin/lesson.exam_types.pre') }} ({{ $lesson->pre_exams_count }})</a>
                            · <a href="{{ route('admin.lessons.exams', [$lesson, 'post']) }}">{{ __('admin/lesson.exam_types.post') }} ({{ $lesson->post_exams_count }})</a>
                        </td>
                    </tr>
                    <tr><th>{{ $label('content') }}</th><td>{!! $lesson->content !!}</td></tr>
                    <tr><th>{{ $label('create_date') }}</th><td>{{ \App\Support\DisplayDate::dateTime($lesson->create_date) }}</td></tr>
                    <tr><th>{{ $label('create_by') }}</th><td>{{ $lesson->creator?->username ?? '-' }}</td></tr>
                    <tr><th>{{ $label('update_date') }}</th><td>{{ \App\Support\DisplayDate::dateTime($lesson->update_date) }}</td></tr>
                    <tr><th>{{ $label('update_by') }}</th><td>{{ $lesson->updater?->username ?? '-' }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
