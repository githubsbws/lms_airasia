@foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $class)
    @if (session($key))
        <div class="alert alert-{{ $class }}">{{ session($key) }}</div>
    @endif
@endforeach

@if ($errors->has('ids'))
    <div class="alert alert-danger">{{ __('admin/course_online.select_first') }}</div>
@endif
