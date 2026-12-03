<?php

namespace App\Models;

/** ไฟล์เสียงของบทเรียน (tbl_file_audio) — ไฟล์อยู่ที่ uploads/lesson/{filename} */
class FileAudio extends LessonAttachment
{
    protected $table = 'file_audio';
}
