<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * แทน ClassFunction::datethai() / datethaiTime() เดิม
 * locale th: "20 พ.ย. 2569" (พ.ศ.)  |  locale อื่น: "20 Nov 2026"   — dateTime() ต่อท้ายเวลา "16:01"
 */
class DisplayDate
{
    private const THAI_MONTHS = [
        1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.',
    ];

    /** วัน เดือนแบบย่อ ปี */
    public static function date(?DateTimeInterface $date): string
    {
        if (! $date) {
            return '-';
        }

        $date = Carbon::instance($date);

        if (app()->getLocale() !== 'th') {
            return $date->format('j M Y');
        }

        return $date->day.' '.self::THAI_MONTHS[$date->month].' '.($date->year + 543);
    }

    /** วัน เดือนแบบย่อ ปี เวลา */
    public static function dateTime(?DateTimeInterface $date): string
    {
        return $date ? self::date($date).' '.$date->format('H:i') : '-';
    }
}
