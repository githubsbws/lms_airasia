{{-- EX-05 (บทเรียน) / EX-12 (หลักสูตร) --}}
@extends('admin.exam._layout')

@section('title', __("admin/exam.$kind.edit"))

@section('breadcrumb')
    @include('admin.exam._breadcrumb', ['items' => [
        [__("admin/exam.$kind.title"), route("admin.$kind-exams.index")],
        [\Illuminate\Support\Str::limit($group->group_title, 40), route("admin.$kind-exams.show", $group)],
        [__('admin/exam.buttons.edit'), null],
    ]])
@endsection

@section('content')
    @include('admin.exam._form', [
        'action' => route("admin.$kind-exams.update", $group),
        'method' => 'PUT',
    ])
@endsection
