<?php

/*
|--------------------------------------------------------------------------
| ระบบติดตามผู้เรียน (TR-xx — ดู TRACKING-FUNCTIONS.md)
|--------------------------------------------------------------------------
| หลังแก้ไฟล์นี้ ถ้าเปิด config:cache ไว้ ให้รัน php artisan config:clear
*/

return [

    // TR-01 จำนวนแถวต่อหน้า
    'per_page_options' => [10, 20, 50, 100],
    'per_page' => 20,

    // TR-01 คำค้นยาวสุด (ตัวอักษร) และจำนวนคำที่ใช้ค้น (แยกด้วยช่องว่าง ทุกคำต้องเจอ)
    'search_max_length' => 100,
    'search_max_terms' => 5,

    /*
    | TR-02 ใครอยู่ในรายการ: 1 แถว = ผู้เรียน 1 คน × หลักสูตร 1 หลักสูตร
    | แถวเกิดจากแหล่งไหนก็ได้ด้านล่างที่เปิดไว้ (ตั้ง false = ไม่ใช้แหล่งนั้น)
    | ตารางไม่มี / คอลัมน์ไม่ครบ = ข้ามแหล่งนั้นให้เอง + แจ้งเตือนบนหน้า
    */
    'sources' => [
        'auth_course' => true,      // ลงทะเบียนหลักสูตร / schedule (TMS) — tbl_auth_course
        'log_startcourse' => true,  // กดเริ่มเรียนหลักสูตร (LMS) — tbl_log_startcourse active = y
        'learn' => true,            // มีประวัติเรียนบทเรียน — tbl_learn lesson_active = y
        'score' => true,            // มีผลสอบก่อน / หลังเรียน — tbl_score active = y
        'coursescore' => true,      // มีผลสอบวัดผลหลักสูตร — tbl_coursescore active = y
    ],

    // TR-02 นับเฉพาะผู้ใช้ที่เปิดใช้งาน (status = 1) — ผู้ใช้ที่ถูกลบ (del_status = 1) ไม่แสดงเสมอ
    'active_users_only' => true,

    // TR-07, TR-08 ค่าในคอลัมน์ score_past ที่ถือว่า "ผ่าน" (ไม่สนตัวพิมพ์) — db_airasia ใช้ y / n
    'pass_values' => ['y', '1', 'pass', 'passed', 'true', 't'],

    /*
    | TR-06 เขตเวลาของ tbl_learn.learn_date (วันที่ผ่าน / เรียนล่าสุด)
    | ข้อมูลจริงใน db_airasia: learn_date ช้ากว่า create_date 7 ชั่วโมงพอดีเมื่อผ่านทันที (เช่น 08:20:06 / 15:20:06)
    | = learn_date เป็น UTC ส่วน create_date เป็นเวลาไทย → แปลง learn_date เป็น local_timezone ก่อนแสดง
    | ตั้ง null ถ้าภายหลังพบว่า learn_date เป็นเวลาไทยแล้ว (ดู SQL ใน TRACKING-MIGRATION.md)
    */
    'learn_date_timezone' => 'UTC',

    // เขตเวลาของวันที่อื่น ๆ ในฐานข้อมูล (create_date, start_date, register_date ฯลฯ)
    'local_timezone' => 'Asia/Bangkok',

    // TR-13 ตาราง: ใช้ชื่อจากโมเดลของโปรเจกต์ถ้ามีคลาสนั้น ไม่มีก็ใช้ 'table' (ไม่ใส่ tbl_ — connection เติมให้)
    'tables' => [
        'users' => ['model' => 'App\Models\Users', 'table' => 'users'],
        'profiles' => ['model' => 'App\Models\Profile', 'table' => 'profiles'],
        'course' => ['model' => 'App\Models\CourseOnline', 'table' => 'course_online'],
        'lesson' => ['model' => 'App\Models\Lesson', 'table' => 'lesson'],
        'learn' => ['model' => 'App\Models\Learn', 'table' => 'learn'],
        'score' => ['model' => 'App\Models\Score', 'table' => 'score'],
        'coursescore' => ['model' => 'App\Models\Coursescore', 'table' => 'coursescore'],
        'auth_course' => ['model' => 'App\Models\AuthCourse', 'table' => 'auth_course'],
        'schedule' => ['model' => 'App\Models\Schedule', 'table' => 'schedule'],
        'log_startcourse' => ['model' => 'App\Models\LogStartcourse', 'table' => 'log_startcourse'],
        'manage' => ['model' => 'App\Models\Manage', 'table' => 'manage'],
        'course_group' => ['model' => 'App\Models\Coursegrouptesting', 'table' => 'coursegrouptesting'],
        'course_question' => ['model' => 'App\Models\Coursequestion', 'table' => 'coursequestion'],
    ],

    // หมวดหลักสูตร TMS (ใช้เมื่อโมเดล CourseOnline ไม่มีค่าคงที่ CATE_TMS)
    'tms_category' => 1,

    // connection ของฐานข้อมูล (null = ตัวหลักของแอป — db_airasia)
    'connection' => null,
];
