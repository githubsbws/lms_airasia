<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * การลงทะเบียนผู้เรียนเข้ารายวิชา / schedule
 *
 * ตาราง tbl_auth_course (ยืนยันจากหน้าจอ db_airasia แล้ว):
 *   user_id        int4       users.id
 *   course_id      int4       tbl_course_online.course_id
 *   schedule_id    int4       tbl_schedule.id (ไม่ใช่ tbl_schedule.schedule_id — ค่าในตารางจริงอยู่ช่วงเดียวกับ id)
 *   register_date  timestamp
 *   created        timestamp
 *
 * ตารางไม่มีคอลัมน์ id — โมเดลนี้ใช้อ่านอย่างเดียว
 */
class AuthCourse extends Model
{
    protected $table = 'auth_course';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'register_date' => 'datetime',
        'created' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id', 'id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }
}
