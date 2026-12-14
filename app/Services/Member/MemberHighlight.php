<?php

namespace App\Services\Member;

use Illuminate\Support\HtmlString;

/**
 * ไฮไลต์คำค้นในตาราง (แทน UHtml::markSearch ของ Yii) — escape ทุกส่วนก่อนห่อ <mark>
 */
final class MemberHighlight
{
    public static function make(?string $text, ?string $term): HtmlString
    {
        $text = (string) $text;
        $term = trim((string) $term);

        if ($term === '' || $text === '') {
            return new HtmlString(e($text));
        }

        $parts = preg_split('/('.preg_quote($term, '/').')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return new HtmlString(e($text));
        }

        $html = '';
        foreach ($parts as $i => $part) {
            $html .= $i % 2 === 1 ? '<mark>'.e($part).'</mark>' : e($part);
        }

        return new HtmlString($html);
    }
}
