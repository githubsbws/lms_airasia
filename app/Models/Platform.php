<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ประวัติการเข้าใช้งานแยกอุปกรณ์ / เบราว์เซอร์ (tbl_platform) — ใช้ในรายงานการเข้าใช้งานผ่านอุปกรณ์
 * ระบบหน้าบ้านเป็นคนบันทึก แอดมินอ่านอย่างเดียว
 */
class Platform extends Model
{
    protected $table = 'platform';

    public $timestamps = false;

    protected $guarded = [];
}
