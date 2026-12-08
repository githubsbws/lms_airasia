<?php

/**
 * ค่าตั้งของระบบรีเซ็ตผลการเรียนการสอบ (เมนู id 14)
 */
return [

    // ตัวเลือกจำนวนแถวต่อหน้า (หน้ารายชื่อทั้ง 3 แบบ)
    'per_page_options' => [10, 20, 50, 100],
    'per_page' => 20,

    // หน้าต่างประวัติการ Reset แสดงล่าสุดกี่รายการ
    'history_limit' => 200,

    /*
     * ตารางที่ Yii ล้าง "พ่วง" ตอน Reset (ไม่ใส่ tbl_ — connection เติมให้เอง)
     *
     * ถ้า db_airasia ไม่มีตารางไหน ระบบจะข้ามตารางนั้นและเขียน warning ลง storage/logs/laravel.log
     * (ชื่อ log: admin.reset.table-missing) — Reset ส่วนอื่นยังทำงานตามปกติ
     * ถ้าตารางมีแต่ชื่อไม่ตรง ให้แก้ชื่อตรงนี้; ถ้าไม่ต้องการล้างตารางไหน ให้ตั้งเป็น null
     */
    'side_tables' => [
        'log_startcourse' => 'log_startcourse',       // ประวัติเริ่มเรียน (course_id, user_id, active)
        'temp_course_quiz' => 'temp_course_quiz',     // ข้อสอบวัดผลที่สุ่มค้างไว้ (course_id, user_id)
        'quest_ans' => 'q_quest_ans',                 // คำตอบแบบสอบถามบทเรียน (user_id, lesson_id)
        'quest_ans_course' => 'q_quest_ans_course',   // คำตอบแบบสอบถามรายวิชา (user_id, course_id)
    ],
];
