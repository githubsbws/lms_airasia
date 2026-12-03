<?php

/*
|--------------------------------------------------------------------------
| ระบบบทเรียน (Lesson) — ค่าที่ปรับได้
|--------------------------------------------------------------------------
*/

return [

    // disk ที่เก็บไฟล์บทเรียน — "public" ของ Laravel = storage/app/public
    // (ต้องรัน php artisan storage:link ครั้งเดียว เพื่อให้เปิดไฟล์ผ่าน URL /storage/... ได้)
    'disk' => env('LESSON_DISK', 'public'),

    // โฟลเดอร์ของไฟล์แต่ละชนิด (ภายใน disk ด้านบน)
    'paths' => [
        'video' => 'lessons/videos',        // วิดีโอ (mp4 / mp3 / mkv)
        'pdf' => 'lessons/pdf',             // ไฟล์ PDF
        'slides' => 'lessons/pdf-slides',   // ภาพสไลด์ที่แปลงจาก PDF: {file_pdf.id}/slide-N.jpg
        'doc' => 'lessons/documents',       // เอกสารประกอบ (pdf / doc / docx / ppt / pptx)
        'scorm' => 'lessons/scorm',         // แพ็กเกจ SCORM ที่แตกแล้ว: {file_scorm.id}/...
        'image' => 'lessons/images',        // รูปบทเรียน: {lesson.id}/{original|thumb|small}/
    ],

    // ขนาดไฟล์สูงสุดต่อไฟล์ (KB) — ต้องไม่เกิน upload_max_filesize / post_max_size ใน php.ini
    'max_upload_kb' => [
        'video' => (int) env('LESSON_MAX_VIDEO_KB', 1024 * 1024),  // 1 GB
        'pdf' => (int) env('LESSON_MAX_PDF_KB', 100 * 1024),       // 100 MB
        'doc' => (int) env('LESSON_MAX_DOC_KB', 100 * 1024),       // 100 MB
        'scorm' => (int) env('LESSON_MAX_SCORM_KB', 500 * 1024),   // 500 MB
    ],

    // ไฟล์ที่อัปโหลดแล้วแต่ยังไม่กดบันทึก จะถูกลบหลังจากกี่ชั่วโมง
    'staging_ttl_hours' => 24,

    // แปลง PDF เป็นภาพสไลด์ (ImageMagick + Ghostscript)
    'pdf_slides' => [
        // IM6 = "convert", IM7 = "magick", Windows = "C:/ImageMagick-6/convert.exe"
        'binary' => env('LESSON_IMAGEMAGICK', 'convert'),
        'density' => 200,
        'quality' => 70,
        'timeout' => 900, // วินาที
        // true = ส่งเข้า queue (ต้องรัน php artisan queue:work), false = แปลงทันทีตอนกดบันทึก
        'queue' => (bool) env('LESSON_PDF_QUEUE', false),
    ],

    // SCORM: ไฟล์เริ่มต้นที่บันทึกลง file_scorm.file_name (ค่าเดิมของระบบ Yii)
    'scorm_entry' => 'multiscreen.html',
    // ขนาดรวมหลังแตกไฟล์ zip สูงสุด (MB) กัน zip bomb
    'scorm_max_extracted_mb' => 2048,
];
