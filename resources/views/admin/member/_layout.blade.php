{{-- MB-19 Layout ของระบบจัดการสมาชิก → admin.layouts.mainlayout (หน้าในโมดูล extends ไฟล์นี้) --}}
@extends('admin.layouts.mainlayout')

@push('styles')
<style>
    .member-page .member-toolbar { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
    .member-page .member-filters .form-label { font-size: .85rem; margin-bottom: .25rem; }
    .member-page .member-table td, .member-page .member-table th { vertical-align: middle; }
    .member-page .member-table .col-no { width: 4rem; }
    .member-page .member-table .col-actions { white-space: nowrap; width: 1%; }
    .member-page .member-table mark { padding: 0 .1em; }
    .member-page .member-actions { display: inline-flex; gap: .25rem; }
    .member-page .member-actions form { margin: 0; }
    .member-page .member-online { color: var(--bs-success); }
    .member-page .member-offline { color: var(--bs-secondary-color); }
    .member-page dl.member-detail { display: grid; grid-template-columns: minmax(10rem, 14rem) 1fr; gap: .5rem 1rem; margin: 0; }
    .member-page dl.member-detail dt { font-weight: 600; color: var(--bs-secondary-color); }
    .member-page dl.member-detail dd { margin: 0; word-break: break-word; }
    .member-page .member-form fieldset + fieldset { margin-top: 1.5rem; }
    .member-page .member-form legend { font-size: 1rem; font-weight: 600; border-bottom: 1px solid var(--bs-border-color); padding-bottom: .35rem; margin-bottom: 1rem; }
    @media (max-width: 575.98px) {
        .member-page dl.member-detail { grid-template-columns: 1fr; }
        .member-page dl.member-detail dd { margin-bottom: .5rem; }
    }
</style>
@endpush
