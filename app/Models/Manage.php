<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ชุดข้อสอบที่เลือกให้บทเรียน (tbl_manage)
 * id = lesson.id, type = pre (ก่อนเรียน) / post (หลังเรียน), manage_row = จำนวนข้อที่แสดง
 */
class Manage extends Model
{
    public const TYPES = ['pre', 'post'];

    public $timestamps = false;

    protected $table = 'manage';

    protected $primaryKey = 'manage_id';

    protected $fillable = ['id', 'group_id', 'manage_row', 'type', 'active'];

    protected $attributes = ['active' => 'y'];

    protected function casts(): array
    {
        return ['id' => 'integer', 'group_id' => 'integer', 'manage_row' => 'integer'];
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()->active()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', 'y');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Grouptesting::class, 'group_id', 'group_id');
    }

    /** จำนวนข้อสอบที่มีในชุด (เหมือน Manage::getCount() เดิม) */
    public static function questionCount(int $groupId): int
    {
        return Question::query()->where('group_id', $groupId)->where('active', 'y')->count();
    }
}
