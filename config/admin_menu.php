<?php

/**
 * โครงสร้างเมนูซ้ายของ Admin Panel (AdminLTE sidebar)
 *
 * แต่ละรายการ:
 *   - id       : ตรงกับ admin_menu.id ใน DB (ใช้เช็คสิทธิ์ผ่าน PermissionHelper::canMenu()
 *                / @canmenu directive) ถ้าไม่ตั้งไว้ = ไม่เช็ค permission เห็นได้ทุกคน
 *   - key      : ใช้ดึงคำแปลจาก lang/{locale}/admin/menuleft.php ผ่าน __("admin/menuleft.$key")
 *   - icon     : Bootstrap Icons class (bi-*)
 *   - route    : ชื่อ route (Route::name) — ถ้ายังไม่มีหน้าจริง ใส่ null แล้วจะ render เป็น href="#"
 *   - children : เมนูย่อย (ถ้ามี จะ render เป็น treeview ของ AdminLTE)
 *
 * หมายเหตุ: id อ้างอิงจากตาราง admin_menu จริงใน DB (ดู design.md หัวข้อ 2)
 * ใช้คู่กับ Gate::define('menu', ...) + @canmenu() directive เพื่อกรองเมนูตาม
 * group ของผู้ใช้ และ superuser จะเห็นทุกเมนูเสมอ (ดู App\Helpers\PermissionHelper)
 */

return [

    [
        'id' => 1,
        'key' => 'home',
        'icon' => 'bi-house-door',
        'route' => 'admin.home',
    ],

    // [
    //     'id' => 4,
    //     'key' => 'setting',
    //     'icon' => 'bi-gear-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 5,
    //     'key' => 'about_us',
    //     'icon' => 'bi-info-lg',
    //     'route' => null,
    // ],

    // [
    //     'id' => 6,
    //     'key' => 'condition',
    //     'icon' => 'bi-gear-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 7,
    //     'key' => 'contact_us',
    //     'icon' => 'bi-people',
    //     'route' => null,
    // ],

    // [
    //     'id' => 8,
    //     'key' => 'news_management',
    //     'icon' => 'bi-newspaper',
    //     'route' => null,
    // ],

    // [
    //     'id' => 9,
    //     'key' => 'catagory',
    //     'icon' => 'bi-bookmark-fill',
    //     'route' => null,
    //     'badge' => 1,
    // ],

    [
        'id'     => 9,
        'key'    => 'catagory',
        'icon'   => 'bi-bookmark-fill',
        'route'  => 'admin.category-course.index',
        'active' => 'admin.category-course.*', // ให้เมนู active ตอนอยู่หน้า create/edit/show ด้วย
        'badge'  => 1,
    ],

    [
        'id' => 10,
        'key' => 'course',
        'icon' => 'bi-book-fill',
        'route' => 'admin.course-online.index',
        'active' => 'admin.course-online.*', // active ทุกหน้าของหลักสูตร: รายการ / เพิ่ม / แก้ไข / ดู / จัดเรียงบทเรียน / ชุดข้อสอบ
        'badge' => 2,
    ],

    [
        'id' => 11,
        'key' => 'lesson',
        'icon' => 'bi-collection-play-fill',
        'route' => 'admin.lessons.index',
        'active' => 'admin.lessons.*', // ให้เมนู active ตอนอยู่หน้าเพิ่ม / แก้ไข / ดู / ชุดข้อสอบของบทเรียนด้วย
        'badge' => 3,
    ],

    // ข้อสอบ (EX-15): Yii Grouptesting = ชุดข้อสอบบทเรียน, Coursegrouptesting = ชุดข้อสอบหลักสูตร
    // ข้อความเมนูย่อยอยู่ที่ lang/{th,en}/admin/menuleft.php key lesson_exam_create, lesson_exam, course_exam_create, course_exam
    // 'active' รับได้ทั้ง string และ array ของชื่อ route (ใช้ * ได้)
    [
        'id' => 12,
        'key' => 'exam',
        'icon' => 'bi-pencil-square',
        'route' => null,
        'active' => ['admin.lesson-exams.*', 'admin.course-exams.*'],
        'badge' => 4,
        'children' => [
            [
                'key' => 'lesson_exam_create',
                'icon' => 'bi-plus-circle',
                'route' => 'admin.lesson-exams.create',
                'active' => 'admin.lesson-exams.create',
            ],
            [
                'key' => 'lesson_exam',
                'icon' => 'bi-journal-check',
                'route' => 'admin.lesson-exams.index',
                'active' => ['admin.lesson-exams.index', 'admin.lesson-exams.show', 'admin.lesson-exams.edit'],
            ],
            [
                'key' => 'course_exam_create',
                'icon' => 'bi-plus-circle',
                'route' => 'admin.course-exams.create',
                'active' => 'admin.course-exams.create',
            ],
            [
                'key' => 'course_exam',
                'icon' => 'bi-journal-bookmark',
                'route' => 'admin.course-exams.index',
                'active' => ['admin.course-exams.index', 'admin.course-exams.show', 'admin.course-exams.edit'],
            ],
        ],
    ],

    // [
    //     'id' => 13,
    //     'key' => 'training_evaluate',
    //     'icon' => 'bi-clipboard-check-fill',
    //     'route' => null,
    //     'badge' => 5,
    // ],

    // ระบบรีเซ็ตผลการเรียนการสอบ (RS-12): เมนูย่อย 3 แบบ — รายวิชา / schedule / รายบุคคล
    // ข้อความเมนูย่อยอยู่ที่ lang/{th,en}/admin/menuleft.php key reset_by_course, reset_by_schedule, reset_by_user
    [
        'id' => 14,
        'key' => 'course_reset',
        'icon' => 'bi-arrow-counterclockwise',
        'route' => null,
        'active' => 'admin.reset.*',
        'children' => [
            [
                'key' => 'reset_by_course',
                'icon' => 'bi-journal-text',
                'route' => 'admin.reset.courses',
                'active' => 'admin.reset.courses',
            ],
            [
                'key' => 'reset_by_schedule',
                'icon' => 'bi-calendar-event',
                'route' => 'admin.reset.schedules',
                'active' => 'admin.reset.schedules',
            ],
            [
                'key' => 'reset_by_user',
                'icon' => 'bi-person-lines-fill',
                'route' => 'admin.reset.users',
                'active' => 'admin.reset.users',
            ],
        ],
    ],

    // [
    //     'id' => 15,
    //     'key' => 'organization_management',
    //     'icon' => 'bi-diagram-3-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 16,
    //     'key' => 'how_to',
    //     'icon' => 'bi-question-circle-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 17,
    //     'key' => 'faq',
    //     'icon' => 'bi-patch-question-fill',
    //     'route' => null,
    // ],

    [
        'id' => 18,
        'key' => 'permission',
        'icon' => 'bi-shield-lock-fill',
        'route' => null,
    ],

    // [
    //     'id' => 19,
    //     'key' => 'document',
    //     'icon' => 'bi-file-earmark-text-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 20,
    //     'key' => 'vdo',
    //     'icon' => 'bi-camera-video-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 21,
    //     'key' => 'advertise_image',
    //     'icon' => 'bi-image-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 22,
    //     'key' => 'information',
    //     'icon' => 'bi-megaphone-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 23,
    //     'key' => 'private_message',
    //     'icon' => 'bi-chat-dots-fill',
    //     'route' => null,
    // ],

    // ระบบจัดการสมาชิก (MB-18): เมนูย่อยตามเมนู Yii เดิม — ข้อความอยู่ที่ lang/{th,en}/admin/menuleft.php key member_*
    // ชุดที่ 1 มี 4 รายการ; เพิ่มสมาชิกจาก Excel / Excel (TMS) / รายงานสถานะของสมาชิก จะเพิ่มในชุดที่ 2
    // หน้า ดู / แก้ไข ใช้ร่วมกันทุกรายการ จึงไฮไลต์แค่เมนูหลัก (admin.members.*)
    [
        'id' => 24,
        'key' => 'member_management',
        'icon' => 'bi-people-fill',
        'route' => null,
        'active' => 'admin.members.*',
        'children' => [
            [
                'key' => 'member_pending',
                'icon' => 'bi-person-check',
                'route' => 'admin.members.pending',
                'active' => 'admin.members.pending',
            ],
            [
                'key' => 'member_create',
                'icon' => 'bi-person-plus',
                'route' => 'admin.members.create',
                'active' => 'admin.members.create',
            ],
            [
                'key' => 'member_admins',
                'icon' => 'bi-person-gear',
                'route' => 'admin.members.admins',
                'active' => 'admin.members.admins',
            ],
            [
                'key' => 'member_general',
                'icon' => 'bi-people',
                'route' => 'admin.members.index',
                'active' => 'admin.members.index',
            ],
        ],
    ],

    // [
    //     'id' => 25,
    //     'key' => 'issue_report',
    //     'icon' => 'bi-exclamation-triangle-fill',
    //     'route' => null,
    // ],

    // [
    //     'key' => 'orgchart',
    //     'icon' => 'bi-question-circle-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 27,
    //     'key' => 'lesson_notification',
    //     'icon' => 'bi-bell-fill',
    //     'route' => null,
    // ],

    // ระบบติดตามผู้เรียน (TR-09): หน้ารายการ + หน้าต่าง / หน้าเต็มรายละเอียด — ข้อความใช้ key tracking เดิมใน menuleft.php
    // active ลงท้าย * = เมนูค้างตอนเปิดหน้าเต็มรายละเอียด (admin.tracking.show) ด้วย
    [
        'id' => 28,
        'key' => 'tracking',
        'icon' => 'bi-graph-up-arrow',
        'route' => 'admin.tracking.index',
        'active' => 'admin.tracking.*',
    ],

    // ระบบรายงาน (RP-14): เมนูย่อย 3 รายการตามเมนู Yii เดิม — ข้อความอยู่ที่ lang/{th,en}/admin/menuleft.php key report_*
    // active ลงท้าย * = เมนูค้างตอนอยู่หน้ารายชื่อ / export ของรายงานนั้นด้วย (เช่น admin.reports.overview.people)
    [
        'id' => 29,
        'key' => 'report',
        'icon' => 'bi-bar-chart-fill',
        'route' => null,
        'active' => 'admin.reports.*',
        'children' => [
            [
                'key' => 'report_overview',
                'icon' => 'bi-clipboard-data',
                'route' => 'admin.reports.overview',
                'active' => 'admin.reports.overview*',
            ],
            [
                'key' => 'report_closed',
                'icon' => 'bi-calendar-check',
                'route' => 'admin.reports.closed',
                'active' => 'admin.reports.closed*',
            ],
            [
                'key' => 'report_pre_post_test',
                'icon' => 'bi-clipboard2-check',
                'route' => 'admin.reports.pre-post-test',
                'active' => 'admin.reports.pre-post-test*',
            ],
        ],
    ],

    // [
    //     'key' => 'certificate',
    //     'icon' => 'bi-patch-check-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 31,
    //     'key' => 'captcha',
    //     'icon' => 'bi-shield-check',
    //     'route' => null,
    // ],

    // [
    //     'id' => 32,
    //     'key' => 'group',
    //     'icon' => 'bi-building',
    //     'route' => null,
    // ],

    // [
    //     'id' => 33,
    //     'key' => 'station',
    //     'icon' => 'bi-building',
    //     'route' => null,
    // ],

    // [
    //     'id' => 34,
    //     'key' => 'section',
    //     'icon' => 'bi-building',
    //     'route' => null,
    // ],

    // [
    //     'id' => 35,
    //     'key' => 'department',
    //     'icon' => 'bi-building',
    //     'route' => null,
    // ],

    // [
    //     'id' => 36,
    //     'key' => 'position',
    //     'icon' => 'bi-building',
    //     'route' => null,
    // ],

    // [
    //     'id' => 37,
    //     'key' => 'results_to_mail',
    //     'icon' => 'bi-envelope-fill',
    //     'route' => null,
    // ],

    // [
    //     'id' => 38,
    //     'key' => 'system_log',
    //     'icon' => 'bi-journal-text',
    //     'route' => null,
    // ],

];
