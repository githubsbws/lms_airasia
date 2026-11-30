{{--
    breadcrumb สำหรับช่อง @yield('breadcrumb') ใน mainlayout
    $items = [ 'ข้อความ' => url หรือ null (null = หน้าปัจจุบัน) ]
--}}
@if (empty($items))
    <li class="breadcrumb-item active" aria-current="page">{{ __('admin/course_online.title') }}</li>
@else
    <li class="breadcrumb-item"><a href="{{ route('admin.course-online.index') }}">{{ __('admin/course_online.title') }}</a></li>
    @foreach ($items as $label => $url)
        @if ($url)
            <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
        @endif
    @endforeach
@endif
