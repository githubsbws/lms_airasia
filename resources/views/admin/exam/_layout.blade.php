{{-- EX-16: ทุกหน้าของโมดูลข้อสอบ extends ไฟล์นี้ → admin.layouts.mainlayout (AdminLTE v4) --}}
@extends('admin.layouts.mainlayout')

@push('styles')
<style>
    .exam-module .table > :not(caption) > * > * { vertical-align: middle; }
    .exam-module .col-check { width: 2.5rem; }
    .exam-module .col-no { width: 3.5rem; }
    .exam-module .col-count { width: 6rem; }
    .exam-module .col-actions { width: 1%; white-space: nowrap; }
    .exam-module .col-tools { width: 1%; white-space: nowrap; }
    .exam-module .parent-sub { font-size: .8125rem; }
    .exam-module .detail-table th { width: 12rem; font-weight: 600; color: var(--bs-secondary-color); }
    .exam-module .ts-wrapper.is-invalid .ts-control { border-color: var(--bs-form-invalid-border-color); }
    .exam-module .ts-dropdown .optgroup-header { font-weight: 600; color: var(--bs-primary); }
</style>
@endpush
