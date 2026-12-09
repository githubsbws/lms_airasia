<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log การเรียก API ของ TMS (tbl_log_api) — log_id, schedule_id, log_event, log_data (JSON)
 *
 * รายงาน Schedule ที่ปิดแล้ว (RP-28) อ่านแถว log_event = 'return' ล่าสุดของ schedule:
 * log_data = {"schedule_id":"…", …, "member":[{"username":"…","status":"p|n|a","date":"…"}, …]}
 */
class LogApi extends Model
{
    protected $table = 'log_api';

    protected $primaryKey = 'log_id';

    public $timestamps = false;

    protected $guarded = [];
}
