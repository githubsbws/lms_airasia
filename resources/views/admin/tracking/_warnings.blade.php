{{-- TR-13 ตาราง / คอลัมน์ที่ไม่พบ (ไม่ error — ข้ามส่วนนั้นให้ แล้วบอกว่ากระทบอะไร) --}}
@if (! empty($warnings))
    <details class="alert alert-warning py-2 mb-3">
        <summary class="fw-semibold">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            {{ __('admin/tracking.warnings.title', ['count' => count($warnings)]) }}
        </summary>
        <ul class="mb-1 mt-2">
            @foreach ($warnings as $warning)
                <li>
                    @if ($warning['missing'] === null)
                        {{ __('admin/tracking.warnings.missing_table', ['table' => $warning['table']]) }}
                    @else
                        {{ __('admin/tracking.warnings.missing_columns', ['table' => $warning['table'], 'columns' => implode(', ', $warning['missing'])]) }}
                    @endif
                    — {{ __('admin/tracking.warnings.effects.'.$warning['key']) }}
                </li>
            @endforeach
        </ul>
        <div class="small">{{ __('admin/tracking.warnings.hint') }}</div>
    </details>
@endif
