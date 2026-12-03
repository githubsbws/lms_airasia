{{-- ระบบบทเรียน: ทุกหน้าใช้ layout หลักของแอดมิน (AdminLTE v4 + Bootstrap 5) --}}
@extends('admin.layouts.mainlayout')

@push('styles')
    <style>
        .lesson-module .table td, .lesson-module .table th { vertical-align: middle; }
        .lesson-module .required-mark { color: var(--bs-danger); }
        .lesson-module .uploader-queue:empty { display: none; }
        .lesson-module .uploader-queue .progress { height: .4rem; }
        .lesson-module .file-row + .file-row { border-top: 1px solid var(--bs-border-color); }
        .lesson-module .file-row video { max-width: 480px; width: 100%; max-height: 270px; background: #000; }
        .lesson-module .file-row audio { max-width: 480px; width: 100%; }
        .lesson-module .lesson-thumb { max-width: 175px; height: auto; }
    </style>
@endpush
