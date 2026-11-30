<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** บทเรียน — sequence_id = id ของบทแม่ (0 = บทระดับบนสุด) */
class Lesson extends Model
{
    protected $table = 'lesson';
    public $timestamps = false;

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }
}
