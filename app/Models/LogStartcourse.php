<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ประวัติการเริ่มเรียนหลักสูตร (tbl_log_startcourse) — user_id, course_id, active (y/n), start_date, end_date
 * รายงานผลสอบก่อน/หลังเรียนใช้หาผู้เรียนของหลักสูตร LMS (แถว active = y)
 */
class LogStartcourse extends Model
{
    protected $table = 'log_startcourse';

    public $timestamps = false;

    protected $guarded = [];
}
