<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * tbl_category — 1 หมวด = แถวภาษาไทย (แถวหลัก) + แถวภาษาอังกฤษ
 * แถวอังกฤษใช้ parent_id ชี้ไปที่ cate_id ของแถวไทย (แบบเดียวกับ Yii เดิม)
 */
class CategoryCourse extends Model
{
    public const IMAGE_SIZES = ['original', 'small', 'thumb'];

    // lang_id
    public const LANG_TH = 1;
    public const LANG_EN = 2;

    // ค่า parent_id ของแถวหลัก — TODO: เช็กข้อมูลเดิมว่าใช้ 0 หรือ NULL
    public const NO_PARENT = 0;

    /** ฟิลด์ที่ใช้ร่วมกันทุกภาษา (คัดลอกไปแถวอังกฤษด้วย) */
    public const SHARED_FIELDS = ['cate_show', 'special_category'];

    /** ฟิลด์ที่แยกตามภาษา */
    public const LANG_FIELDS = ['cate_title', 'cate_short_detail', 'cate_detail'];

    protected $table = 'category'; // connection ตั้ง prefix 'tbl_' ไว้แล้ว → tbl_category
    protected $primaryKey = 'cate_id';

    const CREATED_AT = 'create_date';
    const UPDATED_AT = 'update_date';

    protected $fillable = [
        'cate_title',
        'cate_short_detail',
        'cate_detail',
        'cate_show',
        'active',
        'special_category',
        'lang_id',
        'parent_id',
    ];

    protected $attributes = [
        'cate_show' => 0,
        'active'    => 'y',
    ];

    protected $casts = [
        'cate_show'   => 'integer',
        'lang_id'     => 'integer',
        'parent_id'   => 'integer',
        'create_by'   => 'integer',
        'update_by'   => 'integer',
        'create_date' => 'datetime',
        'update_date' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            $model->create_by = auth()->id();
            $model->update_by = auth()->id();
        });

        static::updating(function (self $model) {
            $model->update_by = auth()->id();
        });
    }

    /** Route Model Binding หาเฉพาะ active = y (ที่ถูกลบแล้วได้ 404) */
    public function resolveRouteBinding($value, $field = null)
    {
        return $this->active()->where($field ?? $this->getRouteKeyName(), $value)->firstOrFail();
    }

    /* ---------- Relations ---------- */

    /** แถวภาษาไทย (สำหรับแถวอังกฤษ) */
    public function main(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id', 'cate_id');
    }

    /** แถวภาษาอื่น ๆ ของหมวดนี้ */
    public function translations(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id', 'cate_id')->active();
    }

    /** ดึงแถวของภาษาที่ต้องการ (ต้อง load translations ไว้ก่อน) */
    public function translation(int $langId): ?self
    {
        return $this->translations->firstWhere('lang_id', $langId);
    }

    /* ---------- Scopes ---------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', 'y');
    }

    public function scopeShown(Builder $query): Builder
    {
        return $query->where('cate_show', 1);
    }

    /** เฉพาะแถวหลัก (ภาษาไทย) */
    public function scopeMain(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('parent_id')->orWhere('parent_id', 0));
    }

    /* ---------- Helpers ---------- */

    public function isMain(): bool
    {
        return empty($this->parent_id);
    }

    /** รูปเก็บที่โฟลเดอร์ของแถวหลัก ทุกภาษาใช้ไฟล์เดียวกัน */
    public function imageDir(): string
    {
        $id = $this->isMain() ? $this->cate_id : $this->parent_id;

        return public_path("uploads/categorycourse/{$id}");
    }

    public function picUrl(string $size = 'original'): ?string
    {
        if (! $this->cate_image) {
            return null;
        }

        $id = $this->isMain() ? $this->cate_id : $this->parent_id;

        return asset("uploads/categorycourse/{$id}/{$size}/{$this->cate_image}");
    }
}
