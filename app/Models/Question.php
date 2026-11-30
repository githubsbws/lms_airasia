<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** ข้อสอบในชุดข้อสอบ */
class Question extends Model
{
    protected $table = 'question';
    protected $primaryKey = 'ques_id';
    public $timestamps = false;

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }
}
