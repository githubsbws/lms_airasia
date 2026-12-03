{{--
    EX-04 / EX-05 (บทเรียน), EX-11 / EX-12 (หลักสูตร)
    ตัวแปร: $kind, $group, $options (กลุ่ม → รายการ), $selected, $missingParent, $action, $method
--}}
@php
    $t = "admin/exam.$kind";
    $r = "admin.$kind-exams.";
    $field = $kind === 'lesson' ? 'lesson_id' : 'course_id';
    $current = old($field, $selected);
    $hasOptions = $options->sum(fn ($g) => count($g['items'])) > 0;
@endphp

<div class="exam-module">
    @include('admin.exam._flash')

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">{{ __('admin/exam.form.errors_title') }}</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($missingParent && ! $errors->has($field))
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-exclamation-triangle"></i> {{ __("$t.parent_missing", ['name' => $missingParent]) }}
        </div>
    @endif

    <div class="card card-outline card-primary">
        <form method="POST" action="{{ $action }}" id="exam-form" novalidate>
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <div class="card-body">
                <p class="text-body-secondary small mb-3">{{ __('admin/exam.form.required_note') }}</p>

                <div class="mb-3">
                    <label for="parent-select" class="form-label">{{ __("$t.parent") }} <span class="text-danger">*</span></label>
                    <select name="{{ $field }}" id="parent-select"
                            class="form-select @error($field) is-invalid @enderror"
                            data-placeholder="{{ __("$t.placeholder") }}"
                            data-no-results="{{ __('admin/exam.no_data') }}">
                        <option value="">{{ __("$t.placeholder") }}</option>
                        @foreach ($options as $optionGroup)
                            @if ($optionGroup['label'] !== null)
                                <optgroup label="{{ $optionGroup['label'] }}">
                            @endif
                            @foreach ($optionGroup['items'] as $item)
                                <option value="{{ $item['id'] }}"
                                        @if ($optionGroup['label'] !== null) data-course="{{ $optionGroup['label'] }}" @endif
                                        @selected((string) $current === (string) $item['id'])>{{ $item['label'] }}</option>
                            @endforeach
                            @if ($optionGroup['label'] !== null)
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    @error($field)
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @else
                        <div class="form-text">{{ $hasOptions ? __("$t.parent_hint") : __("$t.no_options") }}</div>
                    @enderror
                </div>

                <div class="mb-1">
                    <label for="group_title" class="form-label">{{ __('admin/exam.attributes.group_title') }} <span class="text-danger">*</span></label>
                    <input type="text" name="group_title" id="group_title" maxlength="250"
                           class="form-control @error('group_title') is-invalid @enderror"
                           value="{{ old('group_title', $group->group_title) }}">
                    @error('group_title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">{{ __('admin/exam.form.title_hint') }}</div>
                    @enderror
                </div>
            </div>

            <div class="card-footer d-flex gap-2">
                <button type="submit" class="btn btn-primary" id="exam-save" data-saving="{{ __('admin/exam.buttons.saving') }}">
                    <i class="bi bi-check-lg"></i> <span>{{ __('admin/exam.buttons.save') }}</span>
                </button>
                <a href="{{ $group->exists ? route($r.'show', $group) : route($r.'index') }}" class="btn btn-outline-secondary">
                    {{ __('admin/exam.buttons.cancel') }}
                </a>
            </div>
        </form>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/js/tom-select.complete.min.js"></script>
<script>
(() => {
    // ช่องเลือกบทเรียน / หลักสูตรพิมพ์ค้นหาได้ (Tom Select จาก CDN — โหลดไม่ได้จะเป็น select ปกติ)
    const select = document.getElementById('parent-select');
    if (window.TomSelect && select) {
        const ts = new TomSelect(select, {
            create: false,
            maxOptions: null,
            allowEmptyOption: false,
            searchField: ['text', 'course'], // พิมพ์ชื่อหลักสูตรก็เจอบทเรียนในหลักสูตรนั้น (data-course)
            placeholder: select.dataset.placeholder,
            render: {
                no_results: () => '<div class="no-results">' + select.dataset.noResults + '</div>',
            },
        });
        if (select.classList.contains('is-invalid')) ts.wrapper.classList.add('is-invalid');
    }

    // กันกดบันทึกซ้ำ (Yii เดิม: เปลี่ยนปุ่มเป็น "กำลังประมวล…")
    const form = document.getElementById('exam-form');
    const button = document.getElementById('exam-save');
    const label = button.querySelector('span');
    const original = label.textContent;
    form.addEventListener('submit', () => {
        button.disabled = true;
        label.textContent = button.dataset.saving;
    });
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) { button.disabled = false; label.textContent = original; }
    });
})();
</script>
@endpush
