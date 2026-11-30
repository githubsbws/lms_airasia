{{--
| ฟอร์มสองภาษา ใช้ร่วมกันทั้ง create และ edit
| ตัวแปร: $categoryCourse (แถวไทย), $en (แถวอังกฤษ), $formTitle, $submitLabel, $cancelUrl
--}}
@php
    $thHasError = $errors->has('th.*');
    $enHasError = $errors->has('en.*');
    $activeLang = ($enHasError && ! $thHasError) ? 'en' : 'th';

    $langs = [
        'th' => ['label' => 'TH', 'name' => __('admin/category_course.lang_th'), 'model' => $categoryCourse, 'required' => true,  'hasError' => $thHasError],
        'en' => ['label' => 'EN', 'name' => __('admin/category_course.lang_en'), 'model' => $en,             'required' => false, 'hasError' => $enHasError],
    ];
@endphp

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
        <h3 class="card-title mb-0">{{ $formTitle }}</h3>

        {{-- ปุ่มสลับภาษาของข้อมูล --}}
        <ul class="nav nav-pills ms-auto" role="tablist">
            @foreach ($langs as $code => $lang)
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link position-relative {{ $activeLang === $code ? 'active' : '' }}"
                            data-bs-toggle="tab" data-bs-target="#lang-{{ $code }}"
                            role="tab" aria-controls="lang-{{ $code }}"
                            aria-selected="{{ $activeLang === $code ? 'true' : 'false' }}"
                            title="{{ $lang['name'] }}">
                        {{ $lang['label'] }}
                        @if ($lang['hasError'])
                            <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                                <span class="visually-hidden">{{ __('admin/category_course.lang_has_error', ['lang' => $lang['name']]) }}</span>
                            </span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">
                <p class="mb-1">{{ __('admin/category_course.error_summary') }}</p>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ฟิลด์แยกตามภาษา --}}
        <div class="tab-content">
            @foreach ($langs as $code => $lang)
                <div class="tab-pane fade {{ $activeLang === $code ? 'show active' : '' }}"
                     id="lang-{{ $code }}" role="tabpanel" tabindex="0">

                    <p class="text-muted small mb-3">
                        {{ __('admin/category_course.filling', ['lang' => $lang['name']]) }}
                        @unless ($lang['required'])
                            {{ __('admin/category_course.en_optional') }}
                        @endunless
                    </p>

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="{{ $code }}_cate_title">
                                {{ __('admin/category_course.cate_title') }}
                                @if ($lang['required'])<span class="text-danger">*</span>@endif
                            </label>
                            <input type="text" id="{{ $code }}_cate_title" name="{{ $code }}[cate_title]" maxlength="255"
                                   class="form-control @error($code.'.cate_title') is-invalid @enderror"
                                   value="{{ old($code.'.cate_title', $lang['model']->cate_title) }}"
                                   @if ($lang['required']) required @endif>
                            @error($code.'.cate_title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="{{ $code }}_cate_short_detail">{{ __('admin/category_course.cate_short_detail') }}</label>
                            <input type="text" id="{{ $code }}_cate_short_detail" name="{{ $code }}[cate_short_detail]" maxlength="255"
                                   class="form-control @error($code.'.cate_short_detail') is-invalid @enderror"
                                   value="{{ old($code.'.cate_short_detail', $lang['model']->cate_short_detail) }}">
                            @error($code.'.cate_short_detail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="{{ $code }}_cate_detail">{{ __('admin/category_course.cate_detail') }}</label>
                            <textarea id="{{ $code }}_cate_detail" name="{{ $code }}[cate_detail]" rows="6"
                                      class="form-control @error($code.'.cate_detail') is-invalid @enderror">{{ old($code.'.cate_detail', $lang['model']->cate_detail) }}</textarea>
                            @error($code.'.cate_detail') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <hr class="my-4">

        {{-- ฟิลด์ใช้ร่วมกันทั้งสองภาษา --}}
        <p class="fw-semibold mb-3">{{ __('admin/category_course.shared_fields') }}</p>

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="special_category">{{ __('admin/category_course.special_category') }}</label>
                <input type="text" id="special_category" name="special_category" maxlength="255"
                       class="form-control @error('special_category') is-invalid @enderror"
                       value="{{ old('special_category', $categoryCourse->special_category) }}">
                @error('special_category') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label" for="file">{{ __('admin/category_course.image') }}</label>
                @if ($categoryCourse->cate_image)
                    <div class="mb-2">
                        <img src="{{ $categoryCourse->picUrl('thumb') }}" alt="{{ __('admin/category_course.current_image') }}" class="img-thumbnail" style="max-width:240px">
                        <div class="small text-muted">{{ __('admin/category_course.change_image_hint') }}</div>
                    </div>
                @endif
                <input type="file" id="file" name="file" accept="image/*"
                       class="form-control @error('file') is-invalid @enderror">
                <div class="form-text">{{ __('admin/category_course.image_hint') }}</div>
                @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6 d-flex align-items-center">
                <div class="form-check form-switch">
                    <input type="checkbox" id="cate_show" name="cate_show" value="1" class="form-check-input"
                           @checked(old('cate_show', $categoryCourse->cate_show))>
                    <label class="form-check-label" for="cate_show">{{ __('admin/category_course.cate_show') }}</label>
                </div>
            </div>
        </div>
    </div>

    <div class="card-footer d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
        <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">{{ __('admin/category_course.btn_cancel') }}</a>
    </div>
</div>
