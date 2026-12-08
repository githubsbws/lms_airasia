{{-- RS-13: ทุกหน้าของระบบ Reset extends ไฟล์นี้ → layout หลักของแอดมิน (AdminLTE v4) --}}
@extends('admin.layouts.mainlayout')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css">
    <style>
        .reset-search .ts-wrapper.form-select { padding: 0; }
        .reset-search .ts-control { min-height: calc(1.5em + .75rem + 2px); }
        .reset-table td, .reset-table th { vertical-align: middle; }
        .reset-table .btn .badge { font-weight: 500; }
        .reset-name { font-weight: 500; }
        .reset-account { font-size: .875rem; color: var(--bs-secondary-color); word-break: break-all; }
        .reset-schedule-info dt { font-weight: 500; color: var(--bs-secondary-color); }

        /* หน้าต่าง Reset (native <dialog> — ไม่ต้องใช้ Bootstrap JS / jQuery) */
        dialog.reset-dialog {
            /* ตัวแปรเดียวกับ .modal ของ Bootstrap 5.3 — .modal-content/.modal-header/... อ่านค่าจากตัวแปรเหล่านี้ */
            --bs-modal-padding: 1rem;
            --bs-modal-color: var(--bs-body-color);
            --bs-modal-bg: var(--bs-body-bg);
            --bs-modal-border-color: var(--bs-border-color-translucent);
            --bs-modal-border-width: var(--bs-border-width);
            --bs-modal-border-radius: var(--bs-border-radius-lg);
            --bs-modal-inner-border-radius: calc(var(--bs-border-radius-lg) - (var(--bs-border-width)));
            --bs-modal-header-padding-x: 1rem;
            --bs-modal-header-padding-y: 1rem;
            --bs-modal-header-padding: 1rem 1rem;
            --bs-modal-header-border-color: var(--bs-border-color);
            --bs-modal-header-border-width: var(--bs-border-width);
            --bs-modal-title-line-height: 1.5;
            --bs-modal-footer-gap: .5rem;
            --bs-modal-footer-border-color: var(--bs-border-color);
            --bs-modal-footer-border-width: var(--bs-border-width);
            border: 0;
            padding: 0;
            width: min(960px, calc(100vw - 2rem));
            max-height: calc(100vh - 2rem);
            border-radius: var(--bs-border-radius-lg, .5rem);
            background: transparent;
            color: inherit;
        }
        dialog.reset-dialog::backdrop { background: rgba(0, 0, 0, .5); }
        dialog.reset-dialog .modal-content { max-height: calc(100vh - 2rem); display: flex; flex-direction: column; }
        dialog.reset-dialog .reset-dialog-body { display: flex; flex-direction: column; min-height: 0; flex: 1 1 auto; }
        dialog.reset-dialog form { display: flex; flex-direction: column; min-height: 0; flex: 1 1 auto; }
        dialog.reset-dialog .modal-body { overflow-y: auto; }
        dialog.reset-dialog .reset-options { max-height: 45vh; overflow-y: auto; }
        dialog.reset-dialog .reset-options thead th { position: sticky; top: 0; z-index: 1; }
        dialog.reset-dialog .reset-group-row td { background: var(--bs-tertiary-bg); }
        dialog.reset-dialog .reset-score { display: inline-block; margin: 0 .25rem .25rem 0; }
    </style>
@endpush
