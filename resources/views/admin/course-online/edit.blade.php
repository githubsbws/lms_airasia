@extends('admin.course-online._layout')

@section('title', __('admin/course_online.edit'))

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [
        $course->course_title => route('admin.course-online.show', $course),
        __('admin/course_online.edit') => null,
    ]])
@endsection

@section('content')
    @include('admin.course-online._form', [
        'method' => 'PUT',
        'action' => route('admin.course-online.update', $course),
    ])
@endsection
