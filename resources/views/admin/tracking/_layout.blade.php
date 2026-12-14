{{-- ระบบติดตามผู้เรียน — layout ของโมดูล (TR-10): ใช้ mainlayout ของโปรเจกต์ + CSS ของโมดูล --}}
@extends('admin.layouts.mainlayout')

@push('styles')
<style>
    .tracking-filters .form-text { margin-top: .25rem; }
    .tracking-table td { vertical-align: middle; }
    .tracking-table mark,
    .tracking-detail mark { padding: 0 .1em; border-radius: .2em; background: var(--bs-warning-bg-subtle, #fff3cd); color: inherit; }
    .tracking-course-badge { font-size: .7rem; font-weight: 600; vertical-align: .1em; }
    .tracking-pager .pagination { margin-bottom: 0; flex-wrap: wrap; }

    /* หน้าต่างรายละเอียด (<dialog> ของเบราว์เซอร์ — ไม่ใช้ Bootstrap JS) */
    body:has(.tracking-dialog[open]) { overflow: hidden; }
    .tracking-dialog {
        width: min(1100px, calc(100vw - 2rem));
        max-height: calc(100vh - 2rem);
        padding: 0;
        border: 1px solid var(--bs-border-color-translucent, rgba(0, 0, 0, .175));
        border-radius: var(--bs-border-radius-lg, .5rem);
        background: var(--bs-body-bg, #fff);
        color: var(--bs-body-color, #212529);
        box-shadow: var(--bs-box-shadow-lg, 0 1rem 3rem rgba(0, 0, 0, .175));
    }
    .tracking-dialog[open] { display: flex; flex-direction: column; }
    .tracking-dialog::backdrop { background: rgba(0, 0, 0, .5); }
    .tracking-dialog__header {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: 1rem 1.25rem; border-bottom: 1px solid var(--bs-border-color, #dee2e6);
    }
    .tracking-dialog__heading { flex: 1 1 auto; min-width: 0; }
    .tracking-dialog__title { margin: 0; font-size: 1.15rem; font-weight: 600; }
    .tracking-dialog__subtitle { color: var(--bs-secondary-color, #6c757d); font-size: .875rem; overflow-wrap: anywhere; }
    .tracking-dialog__body { flex: 1 1 auto; padding: 1.25rem; overflow-y: auto; }
    .tracking-dialog__footer {
        display: flex; justify-content: flex-end; gap: .5rem;
        padding: .75rem 1.25rem; border-top: 1px solid var(--bs-border-color, #dee2e6);
    }

    /* เนื้อหารายละเอียด (ใช้ทั้งในหน้าต่างและหน้าเต็ม) */
    .tracking-head { display: flex; flex-wrap: wrap; gap: .75rem 2rem; margin-bottom: 1rem; }
    .tracking-head > div { min-width: 0; }
    .tracking-head__name { font-size: 1.1rem; font-weight: 600; overflow-wrap: anywhere; }
    .tracking-head__course { overflow-wrap: anywhere; }
    .tracking-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .5rem 1.5rem; margin-bottom: 1rem; }
    .tracking-meta dt { font-size: .8rem; font-weight: 500; color: var(--bs-secondary-color, #6c757d); }
    .tracking-meta dd { margin: 0; }
    .tracking-meta .tracking-meta__wide { grid-column: 1 / -1; }
    .tracking-stat {
        height: 100%; padding: 1rem; border: 1px solid var(--bs-border-color, #dee2e6);
        border-radius: var(--bs-border-radius, .375rem); background: var(--bs-tertiary-bg, #f8f9fa);
    }
    .tracking-stat__label { margin: 0 0 .35rem; font-size: .85rem; font-weight: 500; color: var(--bs-secondary-color, #6c757d); }
    .tracking-stat__value { font-size: 1.15rem; font-weight: 600; }
    .tracking-stat .progress { height: 1.1rem; margin: .5rem 0 .35rem; }
    .tracking-stat ul { margin: .35rem 0 0; padding-left: 1.1rem; }
    .tracking-section { margin: 1.25rem 0 .5rem; font-size: 1rem; font-weight: 600; }
    .tracking-lessons th, .tracking-attempts th { white-space: nowrap; font-size: .85rem; }
    .tracking-lessons td { min-width: 7.5rem; }
    .tracking-lessons td.tracking-lessons__title { min-width: 14rem; }
    .tracking-cell-sub { display: block; font-size: .8rem; color: var(--bs-secondary-color, #6c757d); }

    @media print {
        .tracking-no-print { display: none !important; }
        .tracking-stat { background: none; }
    }
</style>
@endpush
