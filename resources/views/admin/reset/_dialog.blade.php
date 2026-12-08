{{--
    RS-06…RS-11: หน้าต่าง Reset รายคน (native <dialog>) — ใช้ร่วมกันทั้ง 3 แบบ
    ปุ่ม [data-reset-open][data-url][data-title] ในตารางเปิดหน้าต่างนี้แล้วโหลดเนื้อหาจาก data-url
    ข้อความของ JS ส่งผ่าน data-msg-* (ไฟล์ _dialog-script.blade.php ไม่มีข้อความภาษาในตัว)
--}}
<dialog id="reset-dialog" class="reset-dialog" aria-labelledby="reset-dialog-title"
        data-msg-load-error="{{ __('admin/reset.dialog.load_error') }}"
        data-msg-network="{{ __('admin/reset.dialog.network_error') }}"
        data-msg-open-tab="{{ __('admin/reset.dialog.open_tab') }}"
        data-msg-session-expired="{{ __('admin/reset.dialog.session_expired') }}"
        data-msg-error="{{ __('admin/reset.dialog.error') }}"
        data-msg-select-first="{{ __('admin/reset.dialog.select_first') }}"
        data-msg-sending="{{ __('admin/reset.buttons.sending') }}"
        data-msg-close="{{ __('admin/reset.buttons.close') }}">
    <div class="modal-content shadow">
        <div class="modal-header">
            <h5 class="modal-title" id="reset-dialog-title" data-reset-title></h5>
            <button type="button" class="btn-close" data-reset-close aria-label="{{ __('admin/reset.buttons.close') }}"></button>
        </div>
        <div class="reset-dialog-body" data-reset-body></div>
    </div>
</dialog>

<template id="reset-loading">
    <div class="modal-body text-center py-5 text-body-secondary">
        <div class="spinner-border mb-2" role="status" aria-hidden="true"></div>
        <div>{{ __('admin/reset.dialog.loading') }}</div>
    </div>
</template>

@push('scripts')
    @include('admin.reset._dialog-script')
@endpush
