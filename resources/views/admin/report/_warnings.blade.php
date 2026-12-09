@foreach ($filters->warnings as $warning)
    <div class="alert alert-warning py-2 d-flex align-items-center gap-2" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <span>{{ __('admin/report.warnings.'.$warning) }}</span>
    </div>
@endforeach
