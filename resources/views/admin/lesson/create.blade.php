@extends('admin.lesson._layout')

@section('title', __('admin/lesson.create'))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [
        ['label' => __('admin/lesson.title'), 'url' => route('admin.lessons.index')],
        ['label' => __('admin/lesson.create')],
    ]])
@endsection

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')
    @include('admin.lesson._form')
</div>
@endsection
