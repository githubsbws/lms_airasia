{{-- RP-15 ทุกหน้ารายงาน extends ไฟล์นี้ → admin.layouts.mainlayout ของโปรเจกต์ --}}
@extends('admin.layouts.mainlayout')

@section('title', $pageTitle)

@section('breadcrumb')
    @include('admin.report._breadcrumb')
@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.4.3/dist/css/tom-select.bootstrap5.min.css">
    <style>
        .report-page .report-intro { color: var(--bs-secondary-color); }
        .report-filters .form-label { font-weight: 600; font-size: .875rem; margin-bottom: .25rem; }
        .report-filters .form-text { font-size: .8rem; }
        .report-filters .ts-wrapper.multi .ts-control > div { margin: 2px 4px 2px 0; }
        .report-filters .ts-dropdown .optgroup-header { font-weight: 700; color: var(--bs-emphasis-color); }
        /* Tom Select ตั้งสีตัวอักษรเป็นเทาเข้ม (#343a40) ตายตัว → ธีมมืดอ่านไม่ออก: ใช้สีของธีม Bootstrap แทน (สว่าง / มืด ใช้ได้ทั้งคู่) */
        .report-filters .ts-control,
        .report-filters .ts-control input,
        .report-filters .ts-control .item,
        .report-filters .ts-dropdown,
        .report-filters .ts-dropdown .option { color: var(--bs-emphasis-color); }
        .report-filters .ts-control input::placeholder { color: var(--bs-emphasis-color); opacity: .85; }
        .report-filters .ts-dropdown { background-color: var(--bs-body-bg); border-color: var(--bs-border-color); }
        .report-filters .ts-dropdown .option.active { background-color: var(--bs-primary); color: #fff; }
        .report-filters .ts-dropdown .no-results { color: var(--bs-secondary-color); }
        .report-filters .ts-wrapper.multi .ts-control > div { background: var(--bs-secondary-bg); color: var(--bs-emphasis-color); }
        .report-table { font-size: .875rem; }
        .report-table > thead th { vertical-align: middle; background: var(--bs-tertiary-bg); }
        .report-table > thead th.report-col { min-width: 7rem; max-width: 14rem; white-space: normal; text-align: center; }
        .report-table > thead th.report-group { text-align: center; }
        .report-table td.report-name { min-width: 12rem; }
        .report-status { white-space: nowrap; font-weight: 600; }
        .report-status .bi { font-size: .8em; }
        .report-status--pass { color: var(--bs-primary); }
        .report-status--learning { color: var(--bs-success); }
        .report-status--not_started { color: var(--bs-danger); }
        .report-score { line-height: 1.25; white-space: nowrap; }
        .report-legend { font-size: .85rem; }
        .report-legend > span + span { margin-left: 1rem; }
        .report-parts summary { cursor: pointer; list-style: none; }
        .report-parts summary::-webkit-details-marker { display: none; }
        .report-parts[open] .report-parts-menu { display: block; }
        .report-parts-menu { display: none; position: absolute; right: 0; z-index: 1050; min-width: 12rem; max-height: 18rem; overflow: auto; }
        .report-share { height: .4rem; }
    </style>
@endpush
