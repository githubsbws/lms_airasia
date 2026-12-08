<?php

// ระบบรีเซ็ตผลการเรียนการสอบ (RS-14) — key ต้องตรงกับ lang/en/admin/reset.php

return [

    'menu' => 'ระบบรีเซ็ตผลการเรียนการสอบ',
    'home' => 'หน้าหลัก',

    'pages' => [
        'courses' => 'Reset ตามรายวิชา',
        'schedules' => 'Reset ตาม Schedule',
        'users' => 'Reset รายบุคคล',
    ],

    'intro' => [
        'courses' => 'เลือกรายวิชาเพื่อแสดงผู้เรียนทุกคนที่มีประวัติการเรียนหรือการสอบในรายวิชานั้น แล้วกด Reset รายคน',
        'schedules' => 'เลือกรายวิชา แล้วเลือก Schedule เพื่อแสดงผู้เรียนทุกคนที่ลงทะเบียนใน Schedule นั้น แล้วกด Reset รายคน',
        'users' => 'ค้นหาผู้เรียนด้วยชื่อ นามสกุล username หรืออีเมล แล้วกด Reset รายคน',
    ],

    'search' => [
        'course' => 'รายวิชา',
        'course_placeholder' => '— เลือกรายวิชา —',
        'schedule' => 'Schedule',
        'schedule_placeholder' => '— เลือก Schedule —',
        'schedule_need_course' => 'เลือกรายวิชาก่อน',
        'no_schedules' => 'รายวิชานี้ยังไม่มี Schedule',
        'name' => 'ค้นชื่อผู้เรียน',
        'name_placeholder' => 'ชื่อ / นามสกุล / username / อีเมล',
        'keyword' => 'ค้นหาผู้เรียน',
        'keyword_placeholder' => 'พิมพ์ชื่อ นามสกุล username หรืออีเมล',
        'submit' => 'ค้นหา',
        'clear' => 'ล้าง',
        'pick_course' => 'เลือกรายวิชาเพื่อแสดงรายชื่อผู้เรียน',
        'pick_schedule' => 'เลือก Schedule เพื่อแสดงรายชื่อผู้เรียน',
        'type_keyword' => 'พิมพ์คำค้นแล้วกดค้นหา เพื่อแสดงรายชื่อผู้เรียน',
        'course_missing' => 'ไม่พบรายวิชาที่เลือก (อาจถูกลบหรือปิดใช้งาน)',
        'schedule_missing' => 'ไม่พบ Schedule ที่เลือกในรายวิชานี้',
    ],

    // ข้อความในตัวเลือก schedule: :code = tbl_schedule.schedule_id (รหัส TMS)
    'schedule_option' => '#:code · :start – :end (:count คน)',

    'schedule_info' => [
        'code' => 'รหัส Schedule',
        'period' => 'ช่วงอบรม',
        'learners' => 'ผู้ลงทะเบียน',
        'learners_count' => ':count คน',
    ],

    'tms' => 'TMS',
    'lms' => 'LMS',

    'table' => [
        'heading_course' => 'ผู้เรียนที่มีประวัติเรียน / สอบในรายวิชา',
        'heading_schedule' => 'ผู้เรียนที่ลงทะเบียนใน Schedule',
        'heading_users' => 'ผลการค้นหา',
        'total' => 'ทั้งหมด :count คน',
        'per_page' => 'แสดง',
        'rows' => 'แถว',
        'empty' => 'ไม่พบผู้เรียน',
        'empty_filtered' => 'ไม่พบผู้เรียนที่ตรงกับคำค้น',
    ],

    'columns' => [
        'no' => 'ลำดับ',
        'name' => 'ชื่อ-นามสกุล',
        'account' => 'Username / อีเมล',
        'register_date' => 'วันที่ลงทะเบียน',
        'learn' => 'Reset การเรียน',
        'exam' => 'Reset การสอบวัดผล',
        'history' => 'หมายเหตุ',
    ],

    'buttons' => [
        'reset' => 'Reset',
        'history' => 'รายละเอียด',
        'close' => 'ปิด',
        'confirm_reset' => 'ยืนยัน Reset',
        'sending' => 'กำลัง Reset…',
    ],

    'count' => [
        'lessons' => ':count บทเรียน',
        'courses' => ':count รายวิชา',
        'none' => 'ไม่มีข้อมูล',
    ],

    'dialog' => [
        'learn_title' => 'Reset การเรียน — :name',
        'exam_title' => 'Reset การสอบวัดผล — :name',
        'history_title' => 'รายละเอียดการ Reset — :name',
        'loading' => 'กำลังโหลด…',
        'load_error' => 'โหลดข้อมูลไม่สำเร็จ ลองใหม่อีกครั้ง',
        'network_error' => 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้',
        'open_tab' => 'เปิดหน้านี้ในแท็บใหม่เพื่อดูรายละเอียด error',
        'session_expired' => 'หมดเวลาการใช้งาน กรุณารีเฟรชหน้าแล้วลองใหม่',
        'error' => 'Reset ไม่สำเร็จ ลองใหม่อีกครั้ง',
        'scope' => 'เฉพาะรายวิชา: :course',
        'select_all' => 'เลือกทั้งหมด',
        'selected' => 'เลือกแล้ว :count รายการ',
        'select_first' => 'กรุณาเลือกข้อมูลที่ต้องการ Reset',
        'course_lesson' => 'รายวิชา / บทเรียน',
        'learn_status' => 'สถานะการเรียน',
        'lesson_scores' => 'ผลสอบก่อน / หลังเรียน',
        'course' => 'รายวิชา',
        'attempts' => 'ผลสอบวัดผล',
        'attempts_count' => ':count ครั้ง',
        'no_learn' => 'ผู้เรียนคนนี้ไม่มีข้อมูลการเรียนที่ Reset ได้',
        'no_exam' => 'ผู้เรียนคนนี้ไม่มีผลสอบวัดผลที่ Reset ได้',
        'learn_effect' => 'บทเรียนที่เลือกจะถูกล้างความคืบหน้าและผลสอบก่อน/หลังเรียน และรายวิชาของบทเรียนนั้นจะถูกปิดผลสอบวัดผล ล้างสถานะผ่านรายวิชา ให้ผู้เรียนเรียนและสอบใหม่',
        'exam_effect' => 'รายวิชาที่เลือกจะถูกลบผลสอบวัดผล ล้างสถานะผ่านรายวิชา และข้อสอบที่สุ่มค้างไว้ ให้ผู้เรียนสอบวัดผลใหม่ (ข้อมูลการเรียนรายบทเรียนไม่ถูกแตะ)',
    ],

    'confirm' => [
        'description' => 'สาเหตุการ Reset',
        'description_help' => 'บันทึกไว้ในประวัติการ Reset (ไม่เกิน :max ตัวอักษร)',
        'email' => 'ยืนยันด้วยอีเมลของคุณ',
        'email_help' => 'พิมพ์อีเมลของบัญชีแอดมินที่กำลังใช้งาน เพื่อยืนยันการ Reset',
    ],

    'lesson_status' => [
        'pass' => 'เรียนผ่าน',
        'learning' => 'กำลังเรียน',
    ],

    'score_types' => [
        'pre' => 'ก่อนเรียน',
        'post' => 'หลังเรียน',
    ],

    'history' => [
        'no' => 'ลำดับ',
        'type' => 'ประเภท',
        'course' => 'รายวิชา',
        'lesson' => 'บทเรียน',
        'description' => 'สาเหตุ',
        'date' => 'วันที่',
        'by' => 'โดย',
        'type_learn' => 'การเรียน',
        'type_exam' => 'การสอบวัดผล',
        'empty' => 'ยังไม่มีประวัติการ Reset',
        'more' => 'แสดงล่าสุด :limit รายการ',
        'deleted' => '(ถูกลบ)',
    ],

    'messages' => [
        'learn_done' => 'Reset การเรียน :count บทเรียน ของ :name เรียบร้อยแล้ว',
        'exam_done' => 'Reset การสอบวัดผล :count รายวิชา ของ :name เรียบร้อยแล้ว',
    ],

    'validation' => [
        'select_lessons' => 'กรุณาเลือกบทเรียนที่ต้องการ Reset',
        'select_courses' => 'กรุณาเลือกรายวิชาที่ต้องการ Reset',
        'invalid_lessons' => 'บทเรียนที่เลือกไม่ถูกต้อง',
        'invalid_courses' => 'รายวิชาที่เลือกไม่ถูกต้อง',
        'stale_lessons' => 'ข้อมูลการเรียนบางบทเรียนเปลี่ยนไปแล้ว (อาจถูก Reset ไปก่อน) กรุณาปิดหน้าต่างแล้วเปิดใหม่',
        'stale_courses' => 'ผลสอบวัดผลบางรายวิชาเปลี่ยนไปแล้ว (อาจถูก Reset ไปก่อน) กรุณาปิดหน้าต่างแล้วเปิดใหม่',
        'confirm_email' => 'อีเมลยืนยันไม่ตรงกับอีเมลของบัญชีคุณ',
        'no_own_email' => 'บัญชีแอดมินของคุณไม่มีอีเมล จึงยืนยันการ Reset ไม่ได้ — ให้เพิ่มอีเมลในบัญชีก่อน',
    ],

    'attributes' => [
        'description' => 'สาเหตุการ Reset',
        'confirm_email' => 'อีเมลยืนยัน',
        'lessons' => 'บทเรียน',
        'courses' => 'รายวิชา',
        'course_id' => 'รายวิชา',
    ],
];
