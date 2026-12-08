<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ประวัติการ Reset (Yii: LogReset)
 *
 * ตาราง tbl_log_reset
 * reset_type: 0 = Reset การเรียน (มี lesson_id), 1 = Reset การสอบวัดผล (lesson_id ว่าง)
 * reset_by = users.id ของแอดมินที่กด Reset
 *
 * ตอนบันทึกใช้ query builder insert (ไม่ผ่าน save()) — ไม่ต้องรู้ชื่อคอลัมน์ PK ของตาราง
 */
class LogReset extends Model
{
    public const TYPE_LEARN = 0;
    public const TYPE_EXAM = 1;

    protected $table = 'log_reset';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'reset_date' => 'datetime',
        'reset_type' => 'integer',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id', 'id');
    }

    public function resetter(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'reset_by', 'id');
    }

    public function isExam(): bool
    {
        return (int) $this->reset_type === self::TYPE_EXAM;
    }
}
