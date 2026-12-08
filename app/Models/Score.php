<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ผลสอบก่อนเรียน / หลังเรียนของบทเรียน (Yii: Score)
 *
 * ตาราง tbl_score — type = pre | post, active = y/n (Reset การเรียนเปลี่ยนเป็น 'n')
 */
class Score extends Model
{
    public const TYPE_PRE = 'pre';
    public const TYPE_POST = 'post';

    protected $table = 'score';

    protected $primaryKey = 'score_id';

    public $timestamps = false;

    protected $guarded = [];

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id', 'id');
    }
}
