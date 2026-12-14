{{-- MB-10 แก้ไขสมาชิก --}}
@extends('admin.member._layout')

@php
    $listRoutes = ['pending' => 'admin.members.pending', 'general' => 'admin.members.index', 'admins' => 'admin.members.admins'];
    $name = \App\Services\Member\MemberFormat::fullName($member);
@endphp

@section('title', __('admin/member.pages.edit'))

@section('breadcrumb')
    @include('admin.member._breadcrumb', ['items' => [
        ['label' => __('admin/member.pages.'.$list), 'url' => route($listRoutes[$list])],
        ['label' => $name, 'url' => route('admin.members.show', $member->id)],
        ['label' => __('admin/member.pages.edit'), 'url' => null],
    ]])
@endsection

@section('content')
<div class="member-page">
    @include('admin.member._flash')

    <form method="POST" action="{{ route('admin.members.update', $member->id) }}" novalidate>
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">{{ __('admin/member.pages.edit') }}: {{ $name }}</h3></div>
            <div class="card-body">
                @include('admin.member._form')
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a href="{{ route('admin.members.show', $member->id) }}" class="btn btn-outline-secondary">{{ __('admin/member.buttons.cancel') }}</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> {{ __('admin/member.buttons.save') }}</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @include('admin.member._scripts')
@endpush
