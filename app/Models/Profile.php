<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** โปรไฟล์ผู้ใช้ (firstname, lastname) */
class Profile extends Model
{
    protected $table = 'profiles';
    protected $primaryKey = 'user_id';
    public $timestamps = false;
}
