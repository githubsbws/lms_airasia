{{-- MB-03 เพิ่มสมาชิก --}}
@extends('admin.member._layout')

@section('title', __('admin/member.pages.create'))

@section('breadcrumb')
    @include('admin.member._breadcrumb', ['items' => [['label' => __('admin/member.pages.create'), 'url' => null]]])
@endsection

@section('content')
<div class="member-page">
    @include('admin.member._flash')

    <form method="POST" action="{{ route('admin.members.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">{{ __('admin/member.pages.create') }}</h3></div>
            <div class="card-body">
                <p class="text-body-secondary">{{ __('admin/member.intro.create') }}</p>
                @include('admin.member._form', ['member' => null])
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">{{ __('admin/member.buttons.cancel') }}</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ __('admin/member.buttons.save') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @include('admin.member._scripts')
@endpush
