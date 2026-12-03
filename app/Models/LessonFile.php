<?php

namespace App\Models;

/** ไฟล์วิดีโอของบทเรียน (tbl_file) — ไฟล์อยู่ที่ lessons/videos/{filename} */
class LessonFile extends LessonAttachment
{
    protected $table = 'file';
}
