<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * ตำแหน่งเก็บไฟล์ของระบบบทเรียน (LS-27)
 *
 * ค่าเริ่มต้น: disk "public" ของ Laravel (storage/app/public) แยกโฟลเดอร์ตามชนิดใน config/lesson.php → paths
 *   storage/app/public/lessons/videos/{filename}
 *   storage/app/public/lessons/pdf/{filename}
 *   storage/app/public/lessons/pdf-slides/{file_pdf.id}/slide-N.jpg
 *   storage/app/public/lessons/documents/{filename}
 *   storage/app/public/lessons/scorm/{file_scorm.id}/...
 *   storage/app/public/lessons/images/{lesson.id}/{original|thumb|small}/{image}
 */
class LessonStorage
{
    public static function disk(): Filesystem
    {
        return Storage::disk(config('lesson.disk', 'public'));
    }

    /** path ภายใน disk เช่น path('video', 'a.mp4') → lessons/videos/a.mp4 */
    public static function path(string $type, string|int ...$parts): string
    {
        $segments = [trim((string) config("lesson.paths.{$type}"), '/')];
        foreach ($parts as $part) {
            $segments[] = trim((string) $part, '/');
        }

        return implode('/', array_filter($segments, fn ($s) => $s !== ''));
    }
}
