<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ชุดข้อสอบที่ผูกกับหลักสูตร/บทเรียน
 * คอลัมน์ `id` = course_id เมื่อ type = 'course' (เป็น lesson_id เมื่อ type = pre/post)
 */
class Coursemanage extends Model
{
    public const TYPE_COURSE = 'course';

    protected $table = 'coursemanage';
    protected $primaryKey = 'manage_id';
    public $timestamps = false;

    protected $fillable = ['manage_row'];

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)->where('active', 'y')->first();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Grouptesting::class, 'group_id', 'group_id');
    }
}
