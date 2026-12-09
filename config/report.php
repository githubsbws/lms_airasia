<?php

/*
|--------------------------------------------------------------------------
| ค่าตั้งของระบบรายงาน (RP-18)
|--------------------------------------------------------------------------
| ใช้กับ App\Services\Report\* — แก้แล้วรัน php artisan config:clear
*/

return [

    // จำนวนแถวต่อหน้าในหน้าจอ
    'per_page_options' => [10, 25, 50, 100],
    'per_page' => 25,

    // เลือก schedule แล้ว นอกจากจำกัดเฉพาะผู้ลงทะเบียนใน schedule (tbl_auth_course)
    // ให้นับเฉพาะการเรียน / คะแนนที่เกิดในช่วงวันอบรมของ schedule ด้วย (แบบ Yii เดิม)
    // false = จำกัดแค่ผู้ลงทะเบียน ไม่สนวันที่
    'schedule_date_window' => true,

    // ค่า tbl_users.type_register ของ "บุคลากรภายใน" (Yii: 3) ค่าอื่น / ว่าง = บุคลากรทั่วไป
    'staff_type_register' => '3',

    /*
    | ตัวกรองหน่วยงาน (RP-02)
    | user_column = ช่องใน tbl_users, table = ตารางตัวเลือก (ไม่ใส่ tbl_)
    | key / label ใส่ได้หลายชื่อ ระบบใช้ชื่อแรกที่มีอยู่จริงในตาราง
    | ไม่มีตาราง / ไม่มีช่องใน tbl_users = ไม่แสดงช่องนั้น (ไม่ error)
    | where = เงื่อนไขเลือกแถว เช่น ['active' => 'y'] — ไม่ใส่ = ตัดแถว active 'n' / '0'
    |         และเอาเฉพาะ lang_id 1 ถ้าตารางมีช่องนั้น
    | ไม่ต้องการช่องไหน ตั้งเป็น null
    */
    'org_filters' => [
        'division' => [
            'user_column' => 'division_id',
            'table' => 'division',
            'key' => ['id', 'division_id'],
            'label' => ['div_title', 'division_title', 'division_name', 'title', 'name'],
        ],
        'department' => [
            'user_column' => 'department_id',
            'table' => 'department',
            'key' => ['id', 'department_id'],
            'label' => ['dep_title', 'department_title', 'department_name', 'title', 'name'],
        ],
        'station' => [
            'user_column' => 'station_id',
            'table' => 'station',
            'key' => ['station_id', 'id'],
            'label' => ['station_title', 'station_name', 'title', 'name'],
        ],
    ],

    'export' => [
        // PDF แบ่งไฟล์ละกี่คน (Yii เดิม 300) — mPDF ช้า / กินหน่วยความจำมากถ้าตารางยาว
        'pdf_rows_per_file' => 300,
        // ฟอนต์ไทยที่มากับ mPDF: garuda, norasi, loma, kinnari, tlwgtypist ...
        'pdf_font' => 'garuda',
        'pdf_temp_dir' => storage_path('app/mpdf'),
        // ดึงข้อมูลผลการเรียนทีละกี่คนตอน export
        'chunk' => 500,
        // เวลาสูงสุดที่ให้ export ทำงาน (วินาที)
        'time_limit' => 300,
    ],


    /*
    | รายงานภาพรวมหลักสูตร — Schedule ที่กำลังเปิด (RP-22)
    | lms_current_only: หลักสูตร LMS นับเฉพาะผู้ที่ยังไม่หมดอายุ (tbl_log_startcourse.end_date ≥ วันนี้)
    |   Yii เดิมตั้งใจกรองแบบนี้แต่เงื่อนไขเขียนผิดจนไม่เคยทำงาน (นับทุกแถว active = y) → ค่าเริ่มต้น false = เหมือนตัวเลขเดิม
    */
    'overview' => [
        'lms_current_only' => false,
    ],

    /*
    | รายงานภาพรวมหลักสูตร — Schedule ที่ปิดแล้ว (RP-28)
    | ผลจาก TMS อ่านจากตาราง log_table แถว log_event ค่านี้ ล่าสุดของ schedule
    | log_table = ชื่อจริงในฐานข้อมูล ระบบไม่เติม prefix tbl_ ให้ (db_airasia ใช้ชื่อ log_api ไม่มี tbl_)
    | log_connection = ชื่อ connection ใน config/database.php ถ้าตารางอยู่คนละฐานข้อมูล (ว่าง = connection หลัก)
    */
    'closed' => [
        'log_event' => 'return',
        'log_table' => 'log_api',
        'log_connection' => env('REPORT_LOG_API_CONNECTION'),
    ],

];
