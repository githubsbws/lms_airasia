<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\LessonStorage;

/**
 * บทเรียน — sequence_id = id ของบทแม่ (0 = บทระดับบนสุด)
 *
 * ต่อยอดจากโมเดลเดิมของชุด CourseOnline (ตาราง lesson, $timestamps = false, scopeActive)
 * แล้วเพิ่มส่วนที่ระบบบทเรียน (LS-xx) ใช้
 */
class Lesson extends Model
{
    // db_airasia ไม่มีตารางไฟล์เสียง จึงไม่มีประเภท audio (บทเรียนเก่าที่เป็น audio จะแสดงเป็น VDO)
    public const TYPES = ['vdo', 'pdf', 'scorm'];

    protected $table = 'lesson';

    // คงไว้เหมือนเดิม: การจัดเรียงบทเรียน (CO-14) ไม่แตะ update_date
    // วันที่สร้าง / แก้ไข ตั้งเองใน booted() เฉพาะตอน save ผ่านโมเดล
    public $timestamps = false;

    protected $fillable = [
        'course_id', 'title', 'description', 'content', 'type', 'status',
        'cate_percent', 'cate_amount', 'time_test',
        'lesson_no', 'sequence_id',
    ];

    // ค่าเริ่มต้นของบทเรียนใหม่ (lang_id / parent_id = ค่าภาษาหลักในระบบ Yii เดิม)
    protected $attributes = [
        'active' => 'y',
        'status' => 'y',
        'view_all' => 'y',
        'type' => 'vdo',
        'lang_id' => 1,
        'parent_id' => 0,
        'sequence_id' => 0,
    ];

    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'cate_amount' => 'integer',
            'time_test' => 'integer',
            'lesson_no' => 'integer',
            'create_date' => 'datetime',
            'update_date' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Lesson $lesson) {
            $lesson->create_date ??= now();
            $lesson->update_date ??= now();
            $lesson->create_by ??= auth()->id();
            $lesson->update_by ??= auth()->id();
        });

        static::updating(function (Lesson $lesson) {
            $lesson->update_date = now();
            if (auth()->check()) {
                $lesson->update_by = auth()->id();
            }
        });
    }

    /** บทเรียนที่ถูกลบแล้ว (active = 'n') เปิดด้วย URL จะได้ 404 */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->newQuery()->active()->where($field ?? $this->getRouteKeyName(), $value)->first();
    }

    // ------------------------------------------------------------------ scopes

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }

    /** ซ่อนแถวบทเรียนภาษาอื่นที่อาจค้างมาจาก Yii (parent_id <> 0) */
    public function scopeRoots(Builder $query): void
    {
        $query->where('parent_id', 0);
    }

    // ------------------------------------------------------------------ relations

    public function course(): BelongsTo
    {
        return $this->belongsTo(CourseOnline::class, 'course_id', 'course_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'create_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'update_by');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(LessonFile::class, 'lesson_id')->orderBy('id');
    }

    public function pdfs(): HasMany
    {
        return $this->hasMany(FilePdf::class, 'lesson_id')->orderBy('id');
    }

    public function docs(): HasMany
    {
        return $this->hasMany(FileDoc::class, 'lesson_id')->orderBy('id');
    }

    public function scorms(): HasMany
    {
        return $this->hasMany(FileScorm::class, 'lesson_id')->orderBy('id');
    }

    /** ชุดข้อสอบที่เลือกไว้ (tbl_manage.id = lesson.id) */
    public function exams(): HasMany
    {
        return $this->hasMany(Manage::class, 'id')->where('active', 'y');
    }

    public function preExams(): HasMany
    {
        return $this->exams()->where('type', 'pre');
    }

    public function postExams(): HasMany
    {
        return $this->exams()->where('type', 'post');
    }

    // ------------------------------------------------------------------ helpers

    /** ชื่อ relation ของไฟล์หลักตามประเภทบทเรียน */
    public function mainFilesRelation(): string
    {
        return match ($this->type) {
            'pdf' => 'pdfs',
            'scorm' => 'scorms',
            default => 'videos',
        };
    }

    /** URL รูปบทเรียน ขนาด original / thumb / small */
    public function imageUrl(string $size = 'thumb'): ?string
    {
        if (blank($this->image)) {
            return null;
        }

        return LessonStorage::disk()->url(LessonStorage::path('image', $this->id, $size, $this->image));
    }
}
