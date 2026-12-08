{{-- RS-10: สาเหตุการ Reset + ยืนยันด้วยอีเมลของแอดมิน (แทน swal 2 ขั้นของ Yii) --}}
@php($descriptionMax = \App\Http\Requests\admin\Reset\ResetRequest::DESCRIPTION_MAX)
<div class="row g-3 mt-1">
    <div class="col-md-7">
        <label for="reset-description" class="form-label">
            {{ __('admin/reset.confirm.description') }} <span class="text-danger">*</span>
        </label>
        <textarea id="reset-description" name="description" class="form-control" rows="2"
                  maxlength="{{ $descriptionMax }}" required></textarea>
        <div class="invalid-feedback" data-error-for="description"></div>
        <div class="form-text">{{ __('admin/reset.confirm.description_help', ['max' => $descriptionMax]) }}</div>
    </div>
    <div class="col-md-5">
        <label for="reset-confirm-email" class="form-label">
            {{ __('admin/reset.confirm.email') }} <span class="text-danger">*</span>
        </label>
        <input id="reset-confirm-email" type="email" name="confirm_email" class="form-control"
               autocomplete="off" spellcheck="false" required>
        <div class="invalid-feedback" data-error-for="confirm_email"></div>
        <div class="form-text">{{ __('admin/reset.confirm.email_help') }}</div>
    </div>
</div>
