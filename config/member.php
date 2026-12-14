<?php

/**
 * ระบบจัดการสมาชิก (MB) — ค่าตั้งของโมดูล
 * ใช้คู่กับ MEMBER-FUNCTIONS.md (รหัส MB-xx ในวงเล็บคือฟังก์ชันที่ใช้ค่านั้น)
 *
 * prefix tbl_ อยู่ที่ connection → ชื่อตารางในไฟล์นี้ไม่ใส่ tbl_
 * ตาราง users / profiles อ่านจากโมเดล App\Models\Users / App\Models\Profile
 */

return [

    // จำนวนแถวต่อหน้าของตารางรายชื่อ (MB-01, MB-05, MB-06)
    'per_page_options' => [10, 20, 50, 100],
    'per_page' => 20,

    // ถือว่า "ออนไลน์" ถ้า online_status = 1 และ lastactivity (unix time) ไม่เกินกี่นาที (MB-07) — Yii ใช้ 30 นาที
    'online_minutes' => 30,

    // lastvisit_at ของ tbl_users เป็น NOT NULL → สมาชิกใหม่ที่ยังไม่เคยเข้าสู่ระบบเขียนค่านี้ (MB-04)
    // วันที่ก่อนปี 1971 แสดงเป็น "ยังไม่เข้าสู่ระบบ" — ถ้าข้อมูลเดิมใช้ค่าอื่นแทน "ไม่เคยเข้า" ให้ตั้งให้ตรงกัน
    'never_visited_at' => env('MEMBER_NEVER_VISITED_AT', '1970-01-01 00:00:00'),

    // ค่าที่เขียนตอนเพิ่มสมาชิก (MB-04) — ตามโค้ด Yii เดิม
    'defaults' => [
        // คอมเมนต์ใน db: 1 = ลงทะเบียนหน้าบ้าน, 2 = ลงทะเบียนจากหลังบ้าน, 3 = จาก api
        // Yii แก้ให้ทุกคนเป็น 3 ตั้งแต่ 14/10/2022 (รายงานใช้ 3 = บุคลากรภายใน) — ใช้ 3 ตาม Yii
        'type_register' => 3,
        'status' => 1,          // เพิ่มจากหลังบ้าน = เปิดใช้งานทันที ไม่ต้องอนุมัติ
        'repass_status' => 0,
    ],

    // รหัสผ่าน (MB-25): md5 = แบบเดียวกับ Yii (UserModule::encrypting) และรหัสของผู้ใช้เดิมทุกคนในฐานข้อมูล
    // ถ้าหน้า login ของ Laravel ตรวจด้วย Hash::check (bcrypt) ให้เปลี่ยนเป็น 'bcrypt'
    'password_hash' => env('MEMBER_PASSWORD_HASH', 'md5'),

    // ตารางอ้างอิง (MB-03, MB-09, MB-10) — key = คอลัมน์ที่เก็บใน tbl_users, label = ชื่อที่แสดง
    // ไม่มีตาราง = ซ่อนช่องนั้นในฟอร์ม; ตัดแถว active n / 0 และเอาเฉพาะ lang_id 1 ถ้าตารางมีคอลัมน์นั้น
    'lookups' => [
        'title' => ['table' => 'profiles_title', 'key' => 'prof_id', 'label' => 'prof_title'],
        'division' => ['table' => 'division', 'key' => 'id', 'label' => 'div_title'],
        'department' => ['table' => 'department', 'key' => 'id', 'label' => 'dep_title'],
        // relation ของ Yii: users.station_id = tbl_station.station_id (ไม่ใช่ tbl_station.id)
        'station' => ['table' => 'station', 'key' => 'station_id', 'label' => 'station_title'],
    ],

    // ค้นผู้ใช้ใน Active Directory ด้วยอีเมล (MB-23) — แทน Helpers::ldapTms() / _insertLdap()
    // ปิด (ค่าเริ่มต้น) = ทุกคนเป็นผู้ใช้ LMS ใช้กอง / แผนก / สถานีจากฟอร์ม
    // เปิด = ต้องมี PHP extension ldap; พบอีเมลใน AD → ใช้อีเมล / กอง / แผนก / สถานีจาก AD (สร้างรายการที่ยังไม่มีให้)
    'ldap' => [
        'enabled' => (bool) env('MEMBER_LDAP_ENABLED', false),
        'host' => env('MEMBER_LDAP_HOST'),
        'port' => (int) env('MEMBER_LDAP_PORT', 389),
        'username' => env('MEMBER_LDAP_USERNAME'),   // บัญชีที่ใช้ bind
        'password' => env('MEMBER_LDAP_PASSWORD'),
        'base_dn' => env('MEMBER_LDAP_BASE_DN'),
        'timeout' => (int) env('MEMBER_LDAP_TIMEOUT', 5), // วินาที — AD ติดต่อไม่ได้ = ถือว่าไม่พบ (Yii หยุดทั้งหน้าด้วย die)
        // ชื่อ attribute ใน AD → ข้อมูลที่ใช้
        'attributes' => [
            'email' => 'mail',
            'station' => 'st',
            'department' => 'department',
            'division' => 'division',
        ],
    ],

    // อีเมลแจ้งอนุมัติ (MB-02, MB-24) — ส่งผ่าน mailer ของ Laravel (.env MAIL_*)
    'mail' => [
        'enabled' => (bool) env('MEMBER_MAIL_ENABLED', true),
        'locale' => 'th',
        // ลิงก์เข้าสู่ระบบในอีเมล — Yii เขียนตายตัว http://lms.thaiairasia.co.th/lms_airasia/
        'login_url' => env('MEMBER_LOGIN_URL', env('APP_URL')),
        // แสดงบรรทัด "Password : <username>" เหมือน Yii (รหัสเริ่มต้นของระบบ = อีเมล)
        'show_initial_password' => true,
    ],

];
