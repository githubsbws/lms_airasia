{{-- MB-09 รายละเอียดสมาชิก (Yii views/admin/view.php) --}}
@extends('admin.member._layout')

@php
    $listRoutes = ['pending' => 'admin.members.pending', 'general' => 'admin.members.index', 'admins' => 'admin.members.admins'];
    $name = \App\Services\Member\MemberFormat::fullName($member);
    $dash = '-';
@endphp

@section('title', __('admin/member.pages.show'))

@section('breadcrumb')
    @include('admin.member._breadcrumb', ['items' => [
        ['label' => __('admin/member.pages.'.$list), 'url' => route($listRoutes[$list])],
        ['label' => $name, 'url' => null],
    ]])
@endsection

@section('content')
<div class="member-page">
    @include('admin.member._flash')

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <h3 class="card-title mb-0">{{ $name }}</h3>
            <div class="member-actions">
                @if ((int) $member->status === 0)
                    <form method="POST" action="{{ route('admin.members.approve', $member->id) }}"
                          data-confirm="{{ __('admin/member.confirm.approve', ['name' => $name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle"></i> {{ __('admin/member.buttons.approve') }}</button>
                    </form>
                @endif
                <a href="{{ route('admin.members.edit', $member->id) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> {{ __('admin/member.buttons.edit') }}</a>
                @unless ($isSelf)
                    <form method="POST" action="{{ route('admin.members.destroy', $member->id) }}"
                          data-confirm="{{ __('admin/member.confirm.delete', ['name' => $name]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg"></i> {{ __('admin/member.buttons.delete') }}</button>
                    </form>
                @endunless
            </div>
        </div>
        <div class="card-body">
            <dl class="member-detail">
                <dt>{{ __('admin/member.attributes.username') }}</dt>
                <dd>{{ filled($member->username) ? $member->username : $dash }}</dd>

                <dt>{{ __('admin/member.attributes.email') }}</dt>
                <dd>
                    @if (filled($member->email))
                        <a href="mailto:{{ $member->email }}">{{ $member->email }}</a>
                    @else
                        {{ $dash }}
                    @endif
                </dd>

                <dt>{{ __('admin/member.attributes.title_id') }}</dt>
                <dd>{{ $labels['title'] ?? $dash }}</dd>

                <dt>{{ __('admin/member.attributes.firstname') }}</dt>
                <dd>{{ filled($member->firstname) ? $member->firstname : $dash }}</dd>

                <dt>{{ __('admin/member.attributes.lastname') }}</dt>
                <dd>{{ filled($member->lastname) ? $member->lastname : $dash }}</dd>

                <dt>{{ __('admin/member.attributes.tel') }}</dt>
                <dd>{{ filled($member->tel ?? null) ? $member->tel : $dash }}</dd>

                <dt>{{ __('admin/member.attributes.department_id') }}</dt>
                <dd>{{ $labels['department'] ?? $dash }}</dd>

                <dt>{{ __('admin/member.attributes.division_id') }}</dt>
                <dd>{{ $labels['division'] ?? $dash }}</dd>

                <dt>{{ __('admin/member.attributes.station_id') }}</dt>
                <dd>{{ $labels['station'] ?? $dash }}</dd>

                <dt>{{ __('admin/member.columns.created_at') }}</dt>
                <dd>{{ \App\Services\Member\MemberFormat::dateTime($member->created_at) }}</dd>

                <dt>{{ __('admin/member.columns.last_visit') }}</dt>
                <dd>{{ \App\Services\Member\MemberFormat::lastVisit($member->lastvisit_at) }}</dd>

                <dt>{{ __('admin/member.attributes.superuser') }}</dt>
                <dd>{{ __('admin/member.role.'.((int) $member->superuser === 1 ? 1 : 0)) }}</dd>

                <dt>{{ __('admin/member.attributes.status') }}</dt>
                <dd>
                    @if ((int) $member->status === 1)
                        <span class="badge text-bg-success">{{ __('admin/member.status.1') }}</span>
                    @else
                        <span class="badge text-bg-secondary">{{ __('admin/member.status.pending_or_suspended') }}</span>
                    @endif
                </dd>

                @if ($online !== null)
                    <dt>{{ __('admin/member.columns.online') }}</dt>
                    <dd>
                        @if ($online)
                            <span class="member-online"><i class="bi bi-circle-fill small"></i> {{ __('admin/member.online.1') }}</span>
                        @else
                            <span class="member-offline">{{ __('admin/member.online.0') }}</span>
                        @endif
                    </dd>
                @endif
            </dl>
        </div>
        <div class="card-footer">
            <a href="{{ route($listRoutes[$list]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> {{ __('admin/member.buttons.back_to', ['page' => __('admin/member.pages.'.$list)]) }}</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('admin.member._scripts')
@endpush
