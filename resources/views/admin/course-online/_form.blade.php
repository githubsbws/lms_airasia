{{-- ใช้ร่วมกันระหว่าง create / edit --}}
@php
    $label = fn (string $field) => __("admin/course_online.attributes.{$field}");
    $dateValue = fn (string $field) => old($field, $course->{$field}?->format('Y-m-d\TH:i'));
@endphp

@include('admin.course-online._flash')

<div class="card">
    <div class="card-body">
        <p class="text-muted">{{ __('admin/course_online.required_note') }}</p>

        <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif

            <div class="mb-3">
                <label for="cate_id" class="form-label">{{ $label('cate_id') }} <span class="text-danger">*</span></label>
                <select name="cate_id" id="cate_id" class="form-select @error('cate_id') is-invalid @enderror">
                    @foreach ($categories as $cateId => $cateTitle)
                        <option value="{{ $cateId }}" @selected((string) old('cate_id', $course->cate_id) === (string) $cateId)>{{ $cateTitle }}</option>
                    @endforeach
                </select>
                @error('cate_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="course_title" class="form-label">{{ $label('course_title') }} <span class="text-danger">*</span></label>
                <input type="text" name="course_title" id="course_title" maxlength="255"
                       value="{{ old('course_title', $course->course_title) }}"
                       class="form-control @error('course_title') is-invalid @enderror">
                @error('course_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="course_short_title" class="form-label">{{ $label('course_short_title') }} <span class="text-danger">*</span></label>
                <textarea name="course_short_title" id="course_short_title" rows="6"
                          class="form-control @error('course_short_title') is-invalid @enderror">{{ old('course_short_title', $course->course_short_title) }}</textarea>
                @error('course_short_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="course_detail" class="form-label">{{ $label('course_detail') }}</label>
                <textarea name="course_detail" id="course_detail" rows="10" class="form-control tinymce">{{ old('course_detail', $course->course_detail) }}</textarea>
                @error('course_detail') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="row">
                @foreach (['course_date_start', 'course_date_end'] as $field)
                    <div class="col-md-6 mb-3">
                        <label for="{{ $field }}" class="form-label">{{ $label($field) }} <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="{{ $field }}" id="{{ $field }}" value="{{ $dateValue($field) }}"
                               class="form-control @error($field) is-invalid @enderror">
                        @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @endforeach
            </div>

            @foreach ([
                'course_day_learn' => 'day',
                'percen_test' => 'percent',
                'cate_amount' => 'times',
                'time_test' => 'minutes',
            ] as $field => $unit)
                @php
                    // ตอนแก้ไข จำนวนวันเรียนคำนวณจากวันเริ่ม–สิ้นสุดให้อัตโนมัติ
                    $autoDays = $field === 'course_day_learn' && $course->exists;
                @endphp
                <div class="mb-3">
                    <label for="{{ $field }}" class="form-label">{{ $label($field) }} <span class="text-danger">*</span></label>
                    <div class="input-group" style="max-width: 320px">
                        <input type="number" step="any" min="0" name="{{ $field }}" id="{{ $field }}"
                               value="{{ old($field, $course->{$field}) }}" @readonly($autoDays)
                               class="form-control @error($field) is-invalid @enderror">
                        <span class="input-group-text">{{ __("admin/course_online.form.units.{$unit}") }}</span>
                        @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    @if ($autoDays)
                        <div class="form-text">{{ __('admin/course_online.form.day_learn_auto') }}</div>
                    @endif
                </div>
            @endforeach

            @foreach (['course_refer', 'recommend'] as $field)
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="{{ $field }}" value="n">
                    <input type="checkbox" name="{{ $field }}" id="{{ $field }}" value="y" class="form-check-input"
                           @checked(old($field, $course->{$field}) === 'y')>
                    <label for="{{ $field }}" class="form-check-label">{{ $label($field) }}</label>
                </div>
            @endforeach

            @if ($course->exists && ($pictureUrl = $course->pictureUrl('thumb')))
                <div class="mb-2">
                    <img src="{{ $pictureUrl }}" alt="" class="img-thumbnail">
                </div>
            @endif

            <div class="mb-3">
                <label for="course_picture" class="form-label">{{ $label('course_picture') }}</label>
                <input type="file" name="course_picture" id="course_picture" accept="image/*"
                       class="form-control @error('course_picture') is-invalid @enderror" style="max-width: 420px">
                @error('course_picture') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text text-danger">{{ __('admin/course_online.form.picture_hint') }}</div>
            </div>

            <button type="submit" class="btn btn-primary">{{ __('admin/course_online.buttons.save') }}</button>
            <a href="{{ route('admin.course-online.index') }}" class="btn btn-secondary">{{ __('admin/course_online.buttons.cancel') }}</a>
        </form>
    </div>
</div>

@push('scripts')
<script>
    // ถ้า layout โหลด TinyMCE ไว้แล้ว
    if (window.tinymce) {
        tinymce.init({ selector: 'textarea.tinymce', height: 320 });
    }
</script>
@endpush
