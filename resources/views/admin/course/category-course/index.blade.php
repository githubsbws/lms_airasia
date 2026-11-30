{{-- แทน index.php + admin.php + _search.php --}}
@extends('admin.layouts.mainlayout')

@section('title', __('admin/menuleft.catagory'))
@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/menuleft.catagory') }}</li>
@endsection

@section('content')
    <div class="d-flex justify-content-end mb-3">
        <a href="{{ route('admin.category-course.create') }}" class="btn btn-primary">{{ __('admin/category_course.create') }}</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    {{-- ค้นหา --}}
    <form method="GET" action="{{ route('admin.category-course.index') }}" class="card card-body mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-7">
                <label class="form-label" for="search_title">{{ __('admin/category_course.cate_title_search') }}</label>
                <input type="text" id="search_title" name="search[cate_title]" class="form-control"
                       value="{{ $filters['cate_title'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="search_show">{{ __('admin/category_course.cate_show') }}</label>
                <select id="search_show" name="search[cate_show]" class="form-select">
                    <option value="">{{ __('admin/category_course.all') }}</option>
                    <option value="1" @selected(($filters['cate_show'] ?? '') === '1')>{{ __('admin/category_course.shown') }}</option>
                    <option value="0" @selected(($filters['cate_show'] ?? '') === '0')>{{ __('admin/category_course.hidden') }}</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-secondary flex-fill">{{ __('admin/category_course.btn_search') }}</button>
                <a href="{{ route('admin.category-course.index') }}" class="btn btn-outline-secondary">{{ __('admin/category_course.btn_clear') }}</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:70px">{{ __('admin/category_course.id') }}</th>
                        <th style="width:90px">{{ __('admin/category_course.image') }}</th>
                        <th>{{ __('admin/category_course.cate_title') }}</th>
                        <th class="text-center">{{ __('admin/category_course.cate_show') }}</th>
                        <th>{{ __('admin/category_course.updated') }}</th>
                        <th class="text-end" style="width:200px">{{ __('admin/category_course.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categoryCourses as $item)
                        @php $enRow = $item->translation(\App\Models\CategoryCourse::LANG_EN); @endphp
                        <tr>
                            <td>{{ $item->cate_id }}</td>
                            <td>
                                @if ($item->cate_image)
                                    <img src="{{ $item->picUrl('small') }}" alt="" class="img-thumbnail" style="max-width:70px">
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.category-course.show', $item) }}">{{ $item->cate_title }}</a>
                                <div class="small {{ $enRow ? 'text-muted' : 'text-warning' }}">
                                    {{ $enRow?->cate_title ?? __('admin/category_course.no_english') }}
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($item->cate_show)
                                    <span class="badge bg-success">{{ __('admin/category_course.shown') }}</span>
                                @else
                                    <span class="badge bg-secondary">{{ __('admin/category_course.hidden') }}</span>
                                @endif
                            </td>
                            <td>{{ optional($item->update_date ?? $item->create_date)->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.category-course.show', $item) }}" class="btn btn-sm btn-outline-secondary">{{ __('admin/category_course.btn_view') }}</a>
                                <a href="{{ route('admin.category-course.edit', $item) }}" class="btn btn-sm btn-outline-primary">{{ __('admin/category_course.btn_edit') }}</a>
                                <form method="POST" action="{{ route('admin.category-course.destroy', $item) }}" class="d-inline"
                                      onsubmit="return confirm(@js(__('admin/category_course.confirm_delete', ['title' => $item->cate_title])))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('admin/category_course.btn_delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                {{ __('admin/category_course.empty') }}
                                <a href="{{ route('admin.category-course.create') }}">{{ __('admin/category_course.add_new') }}</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $categoryCourses->links() }}
    </div>
@endsection
