@extends('admin.lesson._layout')

@section('title', __('admin/lesson.edit'))

@section('breadcrumb')
    @include('admin.lesson._breadcrumb', ['items' => [
        ['label' => __('admin/lesson.title'), 'url' => route('admin.lessons.index')],
        ['label' => $lesson->title, 'url' => route('admin.lessons.show', $lesson)],
        ['label' => __('admin/lesson.edit')],
    ]])
@endsection

@section('content')
<div class="lesson-module">
    @include('admin.lesson._flash')
    @include('admin.lesson._form')
</div>
@endsection
