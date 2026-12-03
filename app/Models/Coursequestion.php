<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ข้อสอบของชุดข้อสอบหลักสูตร — ตาราง tbl_coursequestion (Yii: Coursequestion)
 * ตอนนี้ใช้แค่นับจำนวนข้อในชุด (EX-08) — หน้าจัดการข้อสอบยังไม่ได้ย้ายมา
 */
class Coursequestion extends Model
{
    protected $table = 'coursequestion';

    protected $primaryKey = 'ques_id';

    public $timestamps = false;

    public function group(): BelongsTo
    {
        return $this->belongsTo(Coursegrouptesting::class, 'group_id', 'group_id');
    }
}
