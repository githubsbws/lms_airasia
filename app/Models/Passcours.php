<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ผู้เรียนที่ผ่านหลักสูตร (ใช้ออกใบประกาศ) */
class Passcours extends Model
{
    protected $table = 'passcours';
    protected $primaryKey = 'passcours_id';
    public $timestamps = false;

    protected $casts = [
        'passcours_date' => 'datetime',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'passcours_user', 'user_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'passcours_cours', 'course_id');
    }
}
