<?php

namespace App\Services\Tracking;

/**
 * ไฮไลต์คำค้นในตาราง — TR-03
 * escape ข้อความก่อนเสมอ แล้วค่อยครอบส่วนที่ตรงกับคำค้นด้วย <mark> (ปลอดภัยกับชื่อที่มี < > &)
 */
final class TrackingHighlight
{
    /** @param  list<string>  $terms */
    public static function make(?string $text, array $terms): string
    {
        $text = (string) $text;
        $terms = array_values(array_filter($terms, fn ($term) => $term !== ''));

        if ($text === '' || $terms === []) {
            return self::e($text);
        }

        // คำยาวก่อน เพื่อไม่ให้คำสั้นตัดคำยาวกลางทาง
        usort($terms, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $pattern = '/('.implode('|', array_map(fn ($term) => preg_quote($term, '/'), $terms)).')/iu';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return self::e($text);
        }

        $html = '';

        foreach ($parts as $i => $part) {
            $html .= $i % 2 === 1 ? '<mark>'.self::e($part).'</mark>' : self::e($part);
        }

        return $html;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
