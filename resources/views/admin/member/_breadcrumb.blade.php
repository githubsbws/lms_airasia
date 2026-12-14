{{--
    MB-19 breadcrumb: หน้าหลัก › ระบบจัดการสมาชิก › ... — ส่งเฉพาะ <li> แบบ admin/exam/_breadcrumb / admin/report/_breadcrumb
    ถ้า layout ไม่ได้ห่อ <ol class="breadcrumb"> ให้ห่อเองในไฟล์นี้
    $items = [['label' => '...', 'url' => '...' หรือ null], ...] — แถวสุดท้ายคือหน้าปัจจุบัน
--}}
<li class="breadcrumb-item"><a href="{{ Route::has('admin.home') ? route('admin.home') : url('/admin') }}">{{ __('admin/member.breadcrumb.home') }}</a></li>
<li class="breadcrumb-item">{{ __('admin/member.breadcrumb.module') }}</li>
@foreach ($items as $item)
    @if ($loop->last || empty($item['url']))
        <li class="breadcrumb-item{{ $loop->last ? ' active' : '' }}" @if ($loop->last) aria-current="page" @endif>{{ $item['label'] }}</li>
    @else
        <li class="breadcrumb-item"><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
    @endif
@endforeach
