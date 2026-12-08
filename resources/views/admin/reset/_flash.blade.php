{{-- RS-13: กล่องข้อความแจ้งผล (session flash) --}}
@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $style)
    @if (session($key))
        <div class="alert alert-{{ $style }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('admin/reset.buttons.close') }}"
                    onclick="this.closest('.alert').remove()"></button>
        </div>
    @endif
@endforeach
