<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ความคืบหน้าการดูไฟล์ในบทเรียน (Yii: LearnFile)
 *
 * ตาราง tbl_learn_file — ผูกกับ tbl_learn ด้วย learn_id, ผู้เรียนอยู่ที่คอลัมน์ user_id_file
 * Reset การเรียนลบแถวจริง (เหมือน Yii)
 */
class LearnFile extends Model
{
    protected $table = 'learn_file';

    protected $primaryKey = 'learn_file_id';

    public $timestamps = false;

    protected $guarded = [];

    public function learn(): BelongsTo
    {
        return $this->belongsTo(Learn::class, 'learn_id', 'learn_id');
    }
}
