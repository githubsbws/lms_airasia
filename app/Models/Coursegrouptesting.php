<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ชุดข้อสอบหลักสูตร — ตาราง tbl_coursegrouptesting (Yii: Coursegrouptesting)
 * ข้อสอบในชุดอยู่ที่ tbl_coursequestion, หลักสูตรที่เลือกใช้อยู่ที่ tbl_coursemanage
 *
 * ใช้โดย: Exam EX-08…EX-14 (CourseExamController)
 */
class Coursegrouptesting extends Model
{
    protected $table = 'coursegrouptesting';

    protected $primaryKey = 'group_id';

    public $timestamps = false;

    protected $fillable = [
        'course_id',
        'group_title',
    ];

    protected $attributes = [
        'active' => 'y',
    ];

    protected $casts = [
        'create_date' => 'datetime',
        'update_date' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $group) {
            $now = now();
            $group->create_date ??= $now;
            $group->update_date ??= $now;
            $group->create_by ??= auth()->id();
            $group->update_by ??= auth()->id();
        });

        static::updating(function (self $group) {
            $group->update_date = now();
            if (auth()->check()) {
                $group->update_by = auth()->id();
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('active'), 'y');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Coursequestion::class, 'group_id', 'group_id');
    }

    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('active', 'y');
    }

    /** หลักสูตรที่เลือกชุดนี้เป็นข้อสอบหลักสูตร (tbl_coursemanage) */
    public function manages(): HasMany
    {
        return $this->hasMany(Coursemanage::class, 'group_id', 'group_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'create_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'update_by');
    }
}
