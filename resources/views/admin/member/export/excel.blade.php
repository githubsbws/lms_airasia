{{-- MB-08 Export Excel รายชื่อ (ตาราง HTML นามสกุล .xls แบบชุด Report — Excel ถามยืนยันชนิดไฟล์ตอนเปิด กด Yes) --}}
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <style>
        td, th { border: 1px solid #999; padding: 4px; vertical-align: top; }
        th { background: #e9ecef; }
        .text { mso-number-format: "\@"; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="{{ $tracksOnline ? 9 : 8 }}"><strong>{{ __('admin/member.pages.'.$list) }}</strong></td></tr>
        <tr><td colspan="{{ $tracksOnline ? 9 : 8 }}">{{ __('admin/member.export.generated_at', ['date' => \App\Services\Member\MemberFormat::dateTime(now())]) }}</td></tr>
        @if ($filters->active())
            <tr>
                <td colspan="{{ $tracksOnline ? 9 : 8 }}">
                    {{ __('admin/member.export.filters') }}:
                    @if ($filters->q !== null) {{ __('admin/member.filters.q') }} "{{ $filters->q }}" @endif
                    @if ($filters->status !== null) · {{ __('admin/member.filters.status') }} {{ __('admin/member.status.'.$filters->status) }} @endif
                    @if ($filters->online !== null) · {{ __('admin/member.filters.online') }} {{ __('admin/member.online.'.$filters->online) }} @endif
                </td>
            </tr>
        @endif
        <tr><td colspan="{{ $tracksOnline ? 9 : 8 }}"></td></tr>
        <tr>
            <th>{{ __('admin/member.columns.no') }}</th>
            <th>{{ __('admin/member.columns.name') }}</th>
            <th>{{ __('admin/member.attributes.username') }}</th>
            <th>{{ __('admin/member.columns.email') }}</th>
            <th>{{ __('admin/member.columns.role') }}</th>
            <th>{{ __('admin/member.columns.status') }}</th>
            <th>{{ __('admin/member.columns.created_at') }}</th>
            <th>{{ __('admin/member.columns.last_visit') }}</th>
            @if ($tracksOnline)
                <th>{{ __('admin/member.columns.online') }}</th>
            @endif
        </tr>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ \App\Services\Member\MemberFormat::fullName($row) }}</td>
                <td class="text">{{ $row->username }}</td>
                <td class="text">{{ $row->email }}</td>
                <td>{{ __('admin/member.role.'.((int) $row->superuser === 1 ? 1 : 0)) }}</td>
                <td>{{ __('admin/member.status.'.((int) $row->status === 1 ? 1 : 0)) }}</td>
                <td>{{ \App\Services\Member\MemberFormat::dateTime($row->created_at) }}</td>
                <td>{{ \App\Services\Member\MemberFormat::lastVisit($row->lastvisit_at) }}</td>
                @if ($tracksOnline)
                    <td>{{ __('admin/member.online.'.($members->isOnline($row) ? 1 : 0)) }}</td>
                @endif
            </tr>
        @endforeach
    </table>
</body>
</html>
