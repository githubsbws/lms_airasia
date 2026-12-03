<?php

namespace App\Models;

use App\Services\CourseImageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourseOnline extends Model
{
    protected $table = 'course_online';
    protected $primaryKey = 'course_id';

    const CREATED_AT = 'create_date';
    const UPDATED_AT = 'update_date';

    /** เดิมใน _form.php: หลักสูตร TMS อยู่หมวด 1 เท่านั้น นอกนั้น (LMS) อยู่หมวด 58 */
    public const CATE_TMS = 1;
    public const CATE_LMS = 58;

    /** คอลัมน์ลำดับใน db_airasia เป็น "sortOrder" (ตัวพิมพ์ใหญ่ ต้องตรงตัว) */
    public const SORT_COLUMN = 'sortOrder';

    protected $fillable = [
        'cate_id', 'course_title', 'course_short_title', 'course_detail', 'course_refer',
        'course_date_start', 'course_date_end', 'course_day_learn',
        'percen_test', 'cate_amount', 'time_test', 'recommend',
    ];

    protected $casts = [
        'course_date_start' => 'datetime',
        'course_date_end' => 'datetime',
        'create_date' => 'datetime',
        'update_date' => 'datetime',
        'status' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $course) {
            $course->create_by ??= auth()->id();
            $course->update_by ??= auth()->id();
        });

        static::updating(function (self $course) {
            $course->update_by = auth()->id();
        });
    }

    /** route model binding: หลักสูตรที่ลบแล้ว (active = 'n') ให้ 404 เหมือน loadModel() เดิม */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where($field ?? $this->getRouteKeyName(), $value)->where('active', 'y')->first();
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', 'y');
    }

    /** ซ่อนแถวหลักสูตรภาษาอื่นที่อาจค้างมาจากระบบ Yii เดิม (parent_id ≠ 0) */
    public function scopeRoots(Builder $query): void
    {
        $query->where('parent_id', 0);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'cate_id', 'cate_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class, 'course_id', 'course_id');
    }

    /** Coursemanage ใช้คอลัมน์ `id` เก็บ course_id */
    public function examSets(): HasMany
    {
        return $this->hasMany(Coursemanage::class, 'id', 'course_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'create_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'update_by');
    }

    /** เดิมใน index.php: มีตารางเรียน หรืออยู่หมวด 1 = TMS — db_airasia ไม่มีตารางเรียน จึงดูจากหมวดอย่างเดียว */
    public function isTms(): bool
    {
        return (int) $this->cate_id === self::CATE_TMS;
    }

    public function pictureUrl(string $size = 'thumb'): ?string
    {
        return app(CourseImageService::class)->url($this, $size);
    }

    /** หมวดหมู่ที่เลือกได้ ตามเงื่อนไขเดิมใน _form.php */
    public static function allowedCategoryId(?int $currentCateId): int
    {
        return $currentCateId === self::CATE_TMS ? self::CATE_TMS : self::CATE_LMS;
    }
}
