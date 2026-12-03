<?php

namespace App\Models;

/** เอกสารประกอบบทเรียน (tbl_file_doc) — ไฟล์อยู่ที่ lessons/documents/{filename} */
class FileDoc extends LessonAttachment
{
    protected $table = 'file_doc';
}
