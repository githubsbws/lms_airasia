@extends('admin.course-online._layout')

@section('title', $course->course_title)

@php
    $label = fn (string $field) => __("admin/course_online.attributes.{$field}");
@endphp

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [$course->course_title => null]])
@endsection

@section('content')
    @include('admin.course-online._flash')

    <div class="d-flex justify-content-end gap-2 mb-3">
        <a href="{{ route('admin.course-online.edit', $course) }}" class="btn btn-warning">{{ __('admin/course_online.buttons.edit') }}</a>
        <a href="{{ route('admin.course-online.index') }}" class="btn btn-secondary">{{ __('admin/course_online.buttons.back') }}</a>
    </div>

    <table class="table table-bordered">
        <tbody>
            <tr>
                <th style="width: 220px">{{ $label('course_picture') }}</th>
                <td>
                    @if ($pictureUrl = $course->pictureUrl('thumb'))
                        <img src="{{ $pictureUrl }}" alt="{{ $course->course_picture }}" class="img-thumbnail">
                    @else
                        -
                    @endif
                </td>
            </tr>
            <tr><th>{{ $label('course_number') }}</th><td>{{ $course->course_number ?: '-' }}</td></tr>
            <tr><th>{{ $label('course_title') }}</th><td>{{ $course->course_title }}</td></tr>
            <tr><th>{{ $label('course_short_title') }}</th><td>{!! nl2br(e($course->course_short_title)) !!}</td></tr>
            {{-- HTML จาก TinyMCE ที่แอดมินกรอก (เดิม type raw) --}}
            <tr><th>{{ $label('course_detail') }}</th><td>{!! $course->course_detail !!}</td></tr>
            <tr><th>{{ $label('course_note') }}</th><td>{{ $course->course_note ?: '-' }}</td></tr>
            <tr><th>{{ $label('create_date') }}</th><td>{{ \App\Support\DisplayDate::dateTime($course->create_date) }}</td></tr>
            <tr><th>{{ $label('create_by') }}</th><td>{{ $course->creator?->username ?? '-' }}</td></tr>
            <tr><th>{{ $label('update_date') }}</th><td>{{ \App\Support\DisplayDate::dateTime($course->update_date) }}</td></tr>
            <tr><th>{{ $label('update_by') }}</th><td>{{ $course->updater?->username ?? '-' }}</td></tr>
        </tbody>
    </table>
@endsection
