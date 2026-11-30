<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** หลักสูตรที่ผูกกับหน่วยงาน — ลบหลักสูตรแล้วต้องปิด active ที่นี่ด้วย */
class OrgCourse extends Model
{
    protected $table = 'org_course';
    public $timestamps = false;
}
