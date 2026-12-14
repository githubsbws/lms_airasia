{{-- TR-04 หน้าต่างรายละเอียด — เนื้อหาโหลดด้วย fetch จาก route admin.tracking.show (ข้อความของ JS อยู่ใน data-msg-*) --}}
<dialog id="tracking-dialog" class="tracking-dialog" aria-labelledby="tracking-dialog-title"
        data-msg-loading="{{ __('admin/tracking.dialog.loading') }}"
        data-msg-error="{{ __('admin/tracking.dialog.error', ['status' => '{status}']) }}"
        data-msg-network="{{ __('admin/tracking.dialog.network') }}"
        data-msg-session="{{ __('admin/tracking.dialog.session_expired') }}"
        data-msg-not-found="{{ __('admin/tracking.dialog.not_found') }}"
        data-msg-open-tab="{{ __('admin/tracking.buttons.open_tab') }}">
    <div class="tracking-dialog__header">
        <div class="tracking-dialog__heading">
            <h2 class="tracking-dialog__title" id="tracking-dialog-title">{{ __('admin/tracking.dialog.title') }}</h2>
            <div class="tracking-dialog__subtitle" data-tracking-subtitle></div>
        </div>
        <a href="#" class="btn btn-sm btn-outline-secondary" data-tracking-newtab target="_blank" rel="noopener"
           title="{{ __('admin/tracking.buttons.open_tab') }}">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
            <span class="visually-hidden">{{ __('admin/tracking.buttons.open_tab') }}</span>
        </a>
        <button type="button" class="btn-close" data-tracking-close aria-label="{{ __('admin/tracking.buttons.close') }}"></button>
    </div>
    <div class="tracking-dialog__body" data-tracking-body aria-live="polite"></div>
    <div class="tracking-dialog__footer">
        <button type="button" class="btn btn-secondary" data-tracking-close>{{ __('admin/tracking.buttons.close') }}</button>
    </div>
</dialog>
