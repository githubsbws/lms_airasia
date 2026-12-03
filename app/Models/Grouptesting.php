<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ชุดข้อสอบบทเรียน — ตาราง tbl_grouptesting (prefix tbl_ อยู่ที่ connection จึงไม่ใส่ในชื่อ)
 *
 * ใช้ร่วมกันหลายโมดูล:
 *  - Exam      EX-01…EX-07  เพิ่ม / แก้ไข / ลบชุดข้อสอบบทเรียน (LessonExamController)
 *  - Lesson    LS-20…LS-22  เลือกชุดข้อสอบก่อน/หลังเรียน (กรองด้วย lesson_id)
 *  - CourseOnline CO-15     (ดู "ปัญหาที่รู้แล้ว" ใน exam-functions.md)
 *
 * ไฟล์นี้ต่อยอดจาก Grouptesting.php ตัวเดิม: คง $table / $primaryKey / $timestamps และ scopeActive() ไว้
 * ถ้าตัวเดิมมี method อื่นที่ไม่มีในไฟล์นี้ ให้คัดลอกมาใส่ต่อท้าย
 */
class Grouptesting extends Model
{
    protected $table = 'grouptesting';

    protected $primaryKey = 'group_id';

    public $timestamps = false;

    protected $fillable = [
        'lesson_id',
        'group_title',
    ];

    /**
     * ค่าเริ่มต้นของแถวใหม่ (Yii เดิมตั้ง lang_id = 1, parent_id = 0 ใน actionCreate)
     * ถ้า db_airasia ไม่มีคอลัมน์ lang_id / parent_id ให้ลบออกจากตรงนี้ และลบ scopeRoots()
     */
    protected $attributes = [
        'active' => 'y',
        'lang_id' => 1,
        'parent_id' => 0,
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

    /* ---------------- scopes ---------------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where($this->qualifyColumn('active'), 'y');
    }

    /** ซ่อนแถวภาษาอื่นที่ค้างจาก Yii (parent_id = id ของแถวหลัก) */
    public function scopeRoots(Builder $query): Builder
    {
        $column = $this->qualifyColumn('parent_id');

        return $query->where(fn (Builder $q) => $q->where($column, 0)->orWhereNull($column));
    }

    /* ---------------- relations ---------------- */

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id', 'id');
    }

    /** ข้อสอบทุกข้อในชุด (รวมที่ถูกลบแล้ว) */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'group_id', 'group_id');
    }

    /** ข้อสอบที่ยังใช้งาน — ใช้นับ "จำนวนข้อ" */
    public function activeQuestions(): HasMany
    {
        return $this->questions()->where('active', 'y');
    }

    /** บทเรียนที่เลือกชุดนี้เป็นข้อสอบก่อน/หลังเรียน (tbl_manage) */
    public function manages(): HasMany
    {
        return $this->hasMany(Manage::class, 'group_id', 'group_id');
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
