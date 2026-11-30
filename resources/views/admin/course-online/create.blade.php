@extends('admin.course-online._layout')

@section('title', __('admin/course_online.create'))

@section('breadcrumb')
    @include('admin.course-online._breadcrumb', ['items' => [__('admin/course_online.create') => null]])
@endsection

@section('content')
    @include('admin.course-online._form', [
        'method' => 'POST',
        'action' => route('admin.course-online.store'),
    ])
@endsection
