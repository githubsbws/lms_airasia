{{-- EX-04 (บทเรียน) / EX-11 (หลักสูตร) --}}
@extends('admin.exam._layout')

@section('title', __("admin/exam.$kind.create"))

@section('breadcrumb')
    @include('admin.exam._breadcrumb', ['items' => [
        [__("admin/exam.$kind.title"), route("admin.$kind-exams.index")],
        [__("admin/exam.$kind.create"), null],
    ]])
@endsection

@section('content')
    @include('admin.exam._form', [
        'action' => route("admin.$kind-exams.store"),
        'method' => 'POST',
    ])
@endsection
