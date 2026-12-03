<?php

namespace App\Models;

/**
 * แพ็กเกจ SCORM ของบทเรียน (tbl_file_scorm) — แตกไฟล์ไว้ที่ lessons/scorm/{id}/
 * filename = ชื่อไฟล์ zip (ไม่มี .zip), file_name = ไฟล์เริ่มต้น (multiscreen.html)
 */
class FileScorm extends LessonAttachment
{
    protected $table = 'file_scorm';

    public function displayName(): string
    {
        return (string) $this->filename;
    }
}
