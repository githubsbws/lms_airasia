<?php

namespace App\Services;

use App\Models\Lesson;
use App\Support\LessonStorage;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * รูปบทเรียน (แทน Yush + phpThumb ของ Yii)
 *
 * เก็บ 3 ขนาดที่ lessons/images/{lesson_id}/{original|thumb|small}/{ddmmYYYYHHiiss_Picture.ext}
 * thumb กว้าง 175, small กว้าง 110 (ไม่ขยายรูปเล็ก) — โฟลเดอร์ดู config lesson.paths.image
 */
class LessonImageService
{
    public const SIZES = ['thumb' => 175, 'small' => 110];

    public function store(Lesson $lesson, UploadedFile $file): string
    {
        $name = now()->format('dmYHis').'_Picture.'.$file->extension(); // นามสกุลจากชนิดไฟล์จริง
        $disk = LessonStorage::disk();
        $base = LessonStorage::path('image', $lesson->id);

        $disk->putFileAs("{$base}/original", $file, $name);

        $manager = new ImageManager(new Driver());
        foreach (self::SIZES as $size => $width) {
            $image = $manager->read($disk->path("{$base}/original/{$name}"));
            $image->scaleDown(width: $width);
            $disk->makeDirectory("{$base}/{$size}");
            $image->save($disk->path("{$base}/{$size}/{$name}"));
        }

        return $name;
    }

    public function delete(Lesson $lesson, ?string $name): void
    {
        if (blank($name)) {
            return;
        }

        $disk = LessonStorage::disk();
        foreach (['original', ...array_keys(self::SIZES)] as $size) {
            $disk->delete(LessonStorage::path('image', $lesson->id, $size, basename($name)));
        }
    }
}
