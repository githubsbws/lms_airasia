<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** ชุดข้อสอบ */
class Grouptesting extends Model
{
    protected $table = 'grouptesting';
    protected $primaryKey = 'group_id';
    public $timestamps = false;

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'group_id', 'group_id');
    }
}
