<?php

namespace App\Services\Member;

use App\Support\DisplayDate;
use Carbon\Carbon;
use Throwable;

/**
 * รูปแบบที่แสดงในหน้าจอ / ไฟล์ export (MB-19)
 * DisplayDate รับเฉพาะ DateTimeInterface → แปลงสตริงจากฐานข้อมูลเป็น Carbon ก่อน
 */
final class MemberFormat
{
    public static function fullName(object $row): string
    {
        $name = trim(trim((string) ($row->firstname ?? '')).' '.trim((string) ($row->lastname ?? '')));

        return $name !== '' ? $name : (string) ($row->username ?? $row->email ?? '');
    }

    /** วันที่-เวลา หรือ null ถ้าว่าง / 0000-00-00 / ก่อนปี 1971 / แปลงไม่ได้ */
    public static function toDate(mixed $value): ?Carbon
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        if (is_string($value) && str_starts_with($value, '0000-00-00')) {
            return null;
        }

        try {
            $date = $value instanceof \DateTimeInterface ? Carbon::instance($value) : Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }

        // ค่าแทน "ไม่เคย" ในคอลัมน์ NOT NULL (1970-01-01, 0001-01-01 ฯลฯ — config member.never_visited_at)
        return (int) $date->format('Y') < 1971 ? null : $date;
    }

    public static function dateTime(mixed $value, ?string $empty = null): string
    {
        $date = self::toDate($value);

        return $date === null ? ($empty ?? '-') : DisplayDate::dateTime($date);
    }

    /** เข้าใช้งานล่าสุด — ว่าง = "ยังไม่เข้าสู่ระบบ" แบบ Yii changeFormatDate() */
    public static function lastVisit(mixed $value): string
    {
        return self::dateTime($value, __('admin/member.never_logged_in'));
    }
}
