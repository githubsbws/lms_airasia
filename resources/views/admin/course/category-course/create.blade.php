@extends('admin.layouts.mainlayout')

@section('title', __('admin/category_course.create'))
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.category-course.index') }}">{{ __('admin/menuleft.catagory') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/category_course.create') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.category-course.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.course.category-course._form', [
            'formTitle'   => __('admin/category_course.create'),
            'submitLabel' => __('admin/category_course.btn_save_both'),
            'cancelUrl'   => route('admin.category-course.index'),
        ])
    </form>
@endsection
