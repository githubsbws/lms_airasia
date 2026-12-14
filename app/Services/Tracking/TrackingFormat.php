<?php

namespace App\Services\Tracking;

use App\Support\DisplayDate;
use Carbon\Carbon;
use DateTimeInterface;
use Throwable;

/**
 * แปลงค่าสำหรับแสดงผล — TR-10
 * DisplayDate ของโปรเจกต์รับเฉพาะ ?DateTimeInterface จึงแปลงค่าจากฐานข้อมูลเป็น Carbon ก่อนทุกครั้ง
 */
final class TrackingFormat
{
    public static function date(mixed $value): string
    {
        $date = self::carbon($value);

        return $date ? DisplayDate::date($date) : '-';
    }

    public static function dateTime(mixed $value): string
    {
        $date = self::carbon($value);

        return $date ? DisplayDate::dateTime($date) : '-';
    }

    public static function carbon(mixed $value): ?DateTimeInterface
    {
        if ($value instanceof DateTimeInterface) {
            return $value;
        }

        if ($value === null || $value === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }

        try {
            return Carbon::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    /** ชื่อที่ย้ายมาจาก Yii บางแถวเก็บเป็น &amp; — ถอดก่อน แล้ว Blade escape ให้ตอนแสดง */
    public static function text(mixed $value): string
    {
        return html_entity_decode(trim((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** ชื่อ - นามสกุล; ไม่มีชื่อใน profiles = username / อีเมล */
    public static function name(object|array $row): string
    {
        $row = (object) $row;
        $name = trim(self::text($row->firstname ?? '').' '.self::text($row->lastname ?? ''));

        return $name !== '' ? $name : (string) ($row->username ?? $row->email ?? '-');
    }

    /** 8.00 → 8, 7.50 → 7.5 */
    public static function number(int|float|null $value): string
    {
        if ($value === null) {
            return '-';
        }

        return rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.');
    }

    /** "8/10 (80%)" */
    public static function score(?array $score): string
    {
        if ($score === null) {
            return '-';
        }

        $text = self::number($score['number']).'/'.self::number($score['total']);

        return $score['percent'] === null ? $text : $text.' ('.self::number($score['percent']).'%)';
    }
}
