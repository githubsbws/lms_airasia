<?php

namespace App\Services\Member;

use Illuminate\Support\Facades\DB;

/**
 * ตัวเลือกในฟอร์ม / ชื่อที่แสดง (MB-03, MB-09, MB-10)
 * คำนำหน้า / กอง / แผนก / สถานี อ่านจากตารางตาม config/member.php → lookups
 */
class MemberOptions
{
    public const LOOKUPS = ['title', 'division', 'department', 'station'];

    /** @var array<string, array<string, string>> */
    private array $cache = [];

    public function __construct(private readonly MemberSchema $schema) {}

    /** ตารางนี้ใช้ได้ไหม (ไม่มีตาราง = ซ่อนช่องในฟอร์ม) */
    public function available(string $kind): bool
    {
        return $this->schema->lookup($kind) !== null;
    }

    /** @return array<string, string> key => ชื่อ เรียงตามชื่อ (ไม่ซ้ำ) */
    public function options(string $kind): array
    {
        if (isset($this->cache[$kind])) {
            return $this->cache[$kind];
        }

        $lookup = $this->schema->lookup($kind);
        if ($lookup === null) {
            return $this->cache[$kind] = [];
        }

        $query = DB::table($lookup['table'])
            ->select([$lookup['key'].' as option_key', $lookup['label'].' as option_label'])
            ->whereNotNull($lookup['key']);

        $rows = $this->schema->whereLookupActive($query, $lookup['table'])
            ->orderBy($kind === 'title' ? $lookup['key'] : $lookup['label'])
            ->get();

        $options = [];
        foreach ($rows as $row) {
            $key = (string) $row->option_key;
            $options[$key] ??= html_entity_decode(trim((string) $row->option_label), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return $this->cache[$kind] = $options;
    }

    /** ค่าที่ส่งมามีอยู่ในตัวเลือกไหม (รวมแถวที่ปิดไปแล้ว เพื่อให้แก้ไขสมาชิกเดิมได้โดยไม่ต้องเปลี่ยนค่า) */
    public function exists(string $kind, mixed $value): bool
    {
        $lookup = $this->schema->lookup($kind);
        if ($lookup === null || $value === null || $value === '') {
            return false;
        }

        return DB::table($lookup['table'])->where($lookup['key'], (string) $value)->exists();
    }

    /** ชื่อที่แสดงของค่าที่เก็บไว้ — ไม่พบ = null */
    public function label(string $kind, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $options = $this->options($kind);
        if (isset($options[(string) $value])) {
            return $options[(string) $value];
        }

        $lookup = $this->schema->lookup($kind);
        if ($lookup === null) {
            return null;
        }

        $label = DB::table($lookup['table'])->where($lookup['key'], (string) $value)->value($lookup['label']);

        return $label === null ? null : html_entity_decode(trim((string) $label), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * ตัวเลือกของค่าเดิมที่ถูกปิดไปแล้ว ให้ยังเลือกค้างไว้ในฟอร์มแก้ไขได้
     *
     * @return array<string, string>
     */
    public function optionsWith(string $kind, mixed $current): array
    {
        $options = $this->options($kind);

        if ($current !== null && $current !== '' && ! isset($options[(string) $current])) {
            $label = $this->label($kind, $current);
            if ($label !== null) {
                $options = [(string) $current => $label.' '.__('admin/member.form.inactive_option')] + $options;
            }
        }

        return $options;
    }

    /** @return array<int, string> */
    public static function statuses(): array
    {
        return [1 => __('admin/member.status.1'), 0 => __('admin/member.status.0')];
    }

    /** @return array<int, string> */
    public static function roles(): array
    {
        return [0 => __('admin/member.role.0'), 1 => __('admin/member.role.1')];
    }

    /** @return array<int, string> ประเภทบัตร (profiles.type_iden) */
    public static function idTypes(): array
    {
        return [1 => __('admin/member.id_type.1'), 2 => __('admin/member.id_type.2')];
    }
}
