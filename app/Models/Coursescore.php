<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ผลสอบวัดผลของรายวิชา (ข้อสอบหลักสูตร) (Yii: Coursescore)
 *
 * ตาราง tbl_coursescore — active = y/n
 * score_past มีค่า = แถวที่ต้องเก็บไว้ (Reset การสอบวัดผลจะปิดไว้ ไม่ลบ), null = ลบได้
 */
class Coursescore extends Model
{
    protected $table = 'coursescore';

    protected $primaryKey = 'score_id';

    public $timestamps = false;

    protected $guarded = [];

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }
}
