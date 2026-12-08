<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * รอบเรียน (schedule) ของรายวิชา — มาจากระบบ TMS
 *
 * ตาราง tbl_schedule (ยืนยันจากหน้าจอ db_airasia แล้ว):
 *   id                   int4       PK ภายใน — tbl_auth_course.schedule_id อ้างถึงคอลัมน์นี้
 *   schedule_id          int4       รหัส schedule ฝั่ง TMS (เลขที่แอดมินเห็น เช่น 143390)
 *   course_id            int4       tbl_course_online.course_id
 *   training_date_start  timestamp
 *   training_date_end    timestamp
 */
class Schedule extends Model
{
    protected $table = 'schedule';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'training_date_start' => 'datetime',
        'training_date_end' => 'datetime',
    ];

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }

    /** ผู้เรียนที่ลงทะเบียนใน schedule นี้ */
    public function enrollments(): HasMany
    {
        return $this->hasMany(AuthCourse::class, 'schedule_id', 'id');
    }
}
