@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $class)
    @if (filled(session($key)))
        <div class="alert alert-{{ $class }} alert-dismissible fade show" role="alert">
            @if (is_array(session($key)))
                <ul class="mb-0 ps-3">
                    @foreach (session($key) as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            @else
                {{ session($key) }}
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
@endforeach
