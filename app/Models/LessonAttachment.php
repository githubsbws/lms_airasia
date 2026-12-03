<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ฐานของไฟล์ในบทเรียน (วิดีโอ / เสียง / PDF / เอกสาร / SCORM)
 * คอลัมน์ร่วม: lesson_id, filename (ชื่อไฟล์บนดิสก์), file_name (ชื่อที่แสดง)
 */
abstract class LessonAttachment extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

    /** ชื่อที่แสดง (ถ้ายังไม่ได้ตั้งชื่อ ใช้ชื่อไฟล์บนดิสก์) */
    public function displayName(): string
    {
        return filled($this->file_name) ? $this->file_name : (string) $this->filename;
    }
}
