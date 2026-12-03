{{-- EX-16: กล่องข้อความแจ้งเตือน (success / warning / error) --}}
@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $style)
    @if (session($key))
        <div class="alert alert-{{ $style }} alert-dismissible fade show" role="alert">
            @foreach ((array) session($key) as $message)
                <div>{{ $message }}</div>
            @endforeach
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
