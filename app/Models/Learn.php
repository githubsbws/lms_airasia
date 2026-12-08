<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ความคืบหน้าการเรียนรายบทเรียนของผู้เรียน (Yii: Learn)
 *
 * ตาราง tbl_learn — 1 แถว = ผู้เรียน 1 คน × บทเรียน 1 บท
 * lesson_active = 'y' คือแถวที่ใช้งานอยู่, Reset แล้วเป็น 'n'
 * lesson_status = สถานะการเรียน (เช่น learning / pass) — null = ยังไม่เริ่ม
 */
class Learn extends Model
{
    protected $table = 'learn';

    protected $primaryKey = 'learn_id';

    public $timestamps = false;

    protected $guarded = [];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id', 'id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(LearnFile::class, 'learn_id', 'learn_id');
    }
}
