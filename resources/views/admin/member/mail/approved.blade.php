{{-- MB-24 อีเมลแจ้งอนุมัติการสมัครสมาชิก — เนื้อหาเดียวกับ Yii views/admin/_mail_message.php --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('admin/member.mail.subject') }}</title>
</head>
<body style="font-family: Tahoma, sans-serif; font-size: 15px; line-height: 1.6; color: #222;">
    <p><strong>{{ __('admin/member.mail.greeting', ['name' => $fullName]) }}</strong></p>
    <p>{{ __('admin/member.mail.body') }}</p>
    <p>
        - {{ __('admin/member.mail.username') }} : {{ $username }}<br>
        @if ($showInitialPassword)
            - {{ __('admin/member.mail.password') }} : {{ $username }}<br>
        @endif
    </p>
    @if ($showInitialPassword)
        <p>{{ __('admin/member.mail.change_password') }}</p>
    @endif
    @if ($loginUrl)
        <p>{{ __('admin/member.mail.login_at') }} <a href="{{ $loginUrl }}">{{ $loginUrl }}</a></p>
    @endif
</body>
</html>
