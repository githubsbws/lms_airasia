{{--
    MB-01 อนุมัติสมาชิก / MB-05 รายชื่อสมาชิก(สมาชิกทั่วไป) / MB-06 รายชื่อสมาชิก(ผู้ดูแลระบบ)
    หน้าเดียวใช้ทั้ง 3 รายการ — $list = pending | general | admins
--}}
@extends('admin.member._layout')

@php
    $routes = ['pending' => 'admin.members.pending', 'general' => 'admin.members.index', 'admins' => 'admin.members.admins'];
    $isPending = $list === 'pending';
    $showOnline = ! $isPending && $tracksOnline;
@endphp

@section('title', __('admin/member.pages.'.$list))

@section('breadcrumb')
    @include('admin.member._breadcrumb', ['items' => [['label' => __('admin/member.pages.'.$list), 'url' => null]]])
@endsection

@section('content')
<div class="member-page">
    @include('admin.member._flash')

    <div class="card">
        <div class="card-header">
            <h3 class="card-title mb-0">{{ __('admin/member.pages.'.$list) }}</h3>
        </div>
        <div class="card-body">
            <p class="text-body-secondary">{{ __('admin/member.intro.'.$list) }}</p>

            {{-- MB-07 ตัวกรอง --}}
            <form method="GET" action="{{ route($routes[$list]) }}" class="member-filters row g-2 align-items-end mb-3">
                <div class="col-md-5">
                    <label for="member-q" class="form-label">{{ __('admin/member.filters.q') }}</label>
                    <input type="search" id="member-q" name="q" value="{{ $filters->q }}" maxlength="100" class="form-control"
                           placeholder="{{ __('admin/member.filters.q_placeholder') }}">
                </div>
                @unless ($isPending)
                    <div class="col-6 col-md-2">
                        <label for="member-status" class="form-label">{{ __('admin/member.filters.status') }}</label>
                        <select id="member-status" name="status" class="form-select" data-autosubmit>
                            <option value="">{{ __('admin/member.filters.all') }}</option>
                            @foreach (\App\Services\Member\MemberOptions::statuses() as $value => $label)
                                <option value="{{ $value }}" @selected($filters->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                @if ($showOnline)
                    <div class="col-6 col-md-2">
                        <label for="member-online" class="form-label">{{ __('admin/member.filters.online') }}</label>
                        <select id="member-online" name="online" class="form-select" data-autosubmit>
                            <option value="">{{ __('admin/member.filters.all') }}</option>
                            <option value="1" @selected($filters->online === 1)>{{ __('admin/member.online.1') }}</option>
                            <option value="0" @selected($filters->online === 0)>{{ __('admin/member.online.0') }}</option>
                        </select>
                    </div>
                @endif
                <div class="col-6 col-md-1">
                    <label for="member-per-page" class="form-label">{{ __('admin/member.filters.per_page') }}</label>
                    <select id="member-per-page" name="per_page" class="form-select" data-autosubmit>
                        @foreach (config('member.per_page_options', [10, 20, 50, 100]) as $size)
                            <option value="{{ $size }}" @selected($filters->perPage === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> {{ __('admin/member.buttons.search') }}</button>
                    @if ($filters->active())
                        <a href="{{ route($routes[$list]) }}" class="btn btn-outline-secondary">{{ __('admin/member.buttons.clear') }}</a>
                    @endif
                </div>
            </form>

            <div class="member-toolbar">
                <div class="text-body-secondary small">
                    @if ($rows->total() > 0)
                        {{ __('admin/member.table.showing', ['from' => number_format($rows->firstItem()), 'to' => number_format($rows->lastItem()), 'total' => number_format($rows->total())]) }}
                    @endif
                </div>
                <div class="d-flex gap-2">
                    @unless ($isPending)
                        @if ($rows->total() > 0)
                            <a href="{{ route('admin.members.export', ['list' => $list] + $filters->toQuery()) }}" class="btn btn-outline-success">
                                <i class="bi bi-file-earmark-excel"></i> {{ __('admin/member.buttons.export') }}
                            </a>
                        @endif
                    @endunless
                    <a href="{{ route('admin.members.create') }}" class="btn btn-success"><i class="bi bi-person-plus"></i> {{ __('admin/member.buttons.create') }}</a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover member-table">
                    <thead>
                        <tr>
                            <th class="col-no text-center">{{ __('admin/member.columns.no') }}</th>
                            <th>{{ __('admin/member.columns.name') }}</th>
                            <th>{{ __('admin/member.columns.email') }}</th>
                            <th>{{ $isPending ? __('admin/member.columns.registered_at') : __('admin/member.columns.created_at') }}</th>
                            @if ($isPending)
                                <th class="text-center">{{ __('admin/member.columns.approve') }}</th>
                            @else
                                <th>{{ __('admin/member.columns.last_visit') }}</th>
                                <th>{{ __('admin/member.columns.role') }}</th>
                                <th>{{ __('admin/member.columns.status') }}</th>
                                @if ($showOnline)
                                    <th>{{ __('admin/member.columns.online') }}</th>
                                @endif
                            @endif
                            <th class="col-actions text-center">{{ __('admin/member.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php $name = \App\Services\Member\MemberFormat::fullName($row); @endphp
                            <tr>
                                <td class="text-center">{{ number_format($rows->firstItem() + $loop->index) }}</td>
                                <td>{{ \App\Services\Member\MemberHighlight::make($name, $filters->q) }}</td>
                                <td>
                                    @if ($row->email)
                                        <a href="mailto:{{ $row->email }}">{{ \App\Services\Member\MemberHighlight::make($row->email, $filters->q) }}</a>
                                    @else
                                        <span class="text-body-secondary">-</span>
                                    @endif
                                </td>
                                <td>{{ \App\Services\Member\MemberFormat::dateTime($row->created_at) }}</td>
                                @if ($isPending)
                                    <td class="text-center">
                                        {{-- MB-02 --}}
                                        <form method="POST" action="{{ route('admin.members.approve', $row->id) }}"
                                              data-confirm="{{ __('admin/member.confirm.approve', ['name' => $name]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">{{ __('admin/member.buttons.approve') }}</button>
                                        </form>
                                    </td>
                                @else
                                    <td>{{ \App\Services\Member\MemberFormat::lastVisit($row->lastvisit_at) }}</td>
                                    <td>{{ __('admin/member.role.'.((int) $row->superuser === 1 ? 1 : 0)) }}</td>
                                    <td>
                                        @if ((int) $row->status === 1)
                                            <span class="badge text-bg-success">{{ __('admin/member.status.1') }}</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ __('admin/member.status.0') }}</span>
                                        @endif
                                    </td>
                                    @if ($showOnline)
                                        <td>
                                            @if ($members->isOnline($row))
                                                <span class="member-online"><i class="bi bi-circle-fill small"></i> {{ __('admin/member.online.1') }}</span>
                                            @else
                                                <span class="member-offline">{{ __('admin/member.online.0') }}</span>
                                            @endif
                                        </td>
                                    @endif
                                @endif
                                <td class="col-actions text-center">
                                    @include('admin.member._row-actions', ['row' => $row, 'name' => $name])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isPending ? 6 : ($showOnline ? 9 : 8) }}" class="text-center text-body-secondary py-4">
                                    {{ $filters->active() ? __('admin/member.table.no_match') : __('admin/member.table.empty_'.$list) }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $rows->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('admin.member._scripts')
@endpush
