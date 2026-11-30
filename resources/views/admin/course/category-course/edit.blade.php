@extends('admin.layouts.mainlayout')

@section('title', __('admin/category_course.edit'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.category-course.index') }}">{{ __('admin/menuleft.catagory') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.category-course.show', $categoryCourse) }}">{{ $categoryCourse->cate_title }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/category_course.btn_edit') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.category-course.update', $categoryCourse) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.course.category-course._form', [
            'formTitle'   => __('admin/category_course.edit_title', ['id' => $categoryCourse->cate_id]),
            'submitLabel' => __('admin/category_course.btn_save_changes'),
            'cancelUrl'   => route('admin.category-course.show', $categoryCourse),
        ])
    </form>
@endsection
