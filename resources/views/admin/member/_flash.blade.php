{{-- MB-19 กล่องข้อความหลังบันทึก / อนุมัติ / ลบ --}}
@foreach (['success' => 'success', 'info' => 'info', 'warning' => 'warning', 'error' => 'danger'] as $key => $class)
    @if (session($key))
        <div class="alert alert-{{ $class }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin/member.buttons.close') }}"></button>
        </div>
    @endif
@endforeach
