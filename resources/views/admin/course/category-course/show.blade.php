{{-- แทน view.php (CDetailView) --}}
@extends('admin.layouts.mainlayout')

@section('title', $categoryCourse->cate_title)
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.category-course.index') }}">{{ __('admin/menuleft.catagory') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $categoryCourse->cate_title }}</li>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex justify-content-end gap-2 mb-3">
        <a href="{{ route('admin.category-course.edit', $categoryCourse) }}" class="btn btn-primary">{{ __('admin/category_course.btn_edit') }}</a>
        <form method="POST" action="{{ route('admin.category-course.destroy', $categoryCourse) }}"
              onsubmit="return confirm(@js(__('admin/category_course.confirm_delete', ['title' => $categoryCourse->cate_title])))">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">{{ __('admin/category_course.btn_delete') }}</button>
        </form>
    </div>

    {{-- ข้อมูลใช้ร่วมกัน --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                @if ($categoryCourse->cate_image)
                    <div class="col-md-3 mb-3">
                        <img src="{{ $categoryCourse->picUrl('thumb') }}" alt="{{ $categoryCourse->cate_title }}" class="img-fluid rounded">
                    </div>
                @endif
                <div class="{{ $categoryCourse->cate_image ? 'col-md-9' : 'col-12' }}">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><th style="width:180px">{{ __('admin/category_course.id') }}</th><td>{{ $categoryCourse->cate_id }}</td></tr>
                            <tr><th>{{ __('admin/category_course.cate_show') }}</th><td>{{ $categoryCourse->cate_show ? __('admin/category_course.shown') : __('admin/category_course.hidden') }}</td></tr>
                            <tr><th>{{ __('admin/category_course.special_category') }}</th><td>{{ $categoryCourse->special_category ?: '-' }}</td></tr>
                            <tr>
                                <th>{{ __('admin/category_course.created') }}</th>
                                <td>{{ optional($categoryCourse->create_date)->format('d/m/Y H:i') ?? '-' }} {{ __('admin/category_course.by_user', ['id' => $categoryCourse->create_by ?? '-']) }}</td>
                            </tr>
                            <tr>
                                <th>{{ __('admin/category_course.updated') }}</th>
                                <td>{{ optional($categoryCourse->update_date)->format('d/m/Y H:i') ?? '-' }} {{ __('admin/category_course.by_user', ['id' => $categoryCourse->update_by ?? '-']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ข้อมูลแยกภาษา --}}
    <div class="row g-3">
        @foreach (['lang_th' => $categoryCourse, 'lang_en' => $en] as $langKey => $row)
            @php $langName = __('admin/category_course.' . $langKey); @endphp
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title mb-0">{{ $langName }}</h3></div>
                    <div class="card-body">
                        @if ($row)
                            <table class="table table-sm mb-0">
                                <tbody>
                                    <tr><th style="width:160px">{{ __('admin/category_course.cate_title') }}</th><td>{{ $row->cate_title }}</td></tr>
                                    <tr><th>{{ __('admin/category_course.cate_short_detail') }}</th><td>{{ $row->cate_short_detail ?: '-' }}</td></tr>
                                    <tr><th>{{ __('admin/category_course.cate_detail') }}</th><td>{!! nl2br(e($row->cate_detail ?: '-')) !!}</td></tr>
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted mb-2">{{ __('admin/category_course.no_lang_data', ['lang' => $langName]) }}</p>
                            <a href="{{ route('admin.category-course.edit', $categoryCourse) }}" class="btn btn-sm btn-outline-primary">
                                {{ __('admin/category_course.add_lang', ['lang' => $langName]) }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
