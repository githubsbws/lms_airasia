<?php

namespace App\Services;

use App\Models\CourseOnline;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * จัดการรูปหลักสูตร (แทน Yush + phpThumb ของระบบเดิม)
 * โครงสร้าง: public/uploads/courseonline/{course_id}/{original|small|thumb}/{file}
 * แต่ละแถว (ทุกภาษา) มีรูปของตัวเอง — course_picture ไม่อยู่ใน SHARED_FIELDS
 */
class CourseImageService
{
    public const SIZES = [
        'small' => 110,
        'thumb' => 240,
    ];

    public const BASE = 'uploads/courseonline';

    /** บันทึกรูป original + ย่อทุกขนาด แล้วคืนชื่อไฟล์ (ไว้เก็บใน course_picture) */
    public function store(CourseOnline $course, UploadedFile $file): string
    {
        $dir = $this->dir($this->ownerId($course));
        $fileName = now()->format('dmYHis').'_Picture.'.($file->guessExtension() ?: 'jpg');

        File::ensureDirectoryExists("{$dir}/original");
        $file->move("{$dir}/original", $fileName);
        $original = "{$dir}/original/{$fileName}";

        $manager = new ImageManager(new Driver());
        foreach (self::SIZES as $size => $px) {
            File::ensureDirectoryExists("{$dir}/{$size}");
            $manager->read($original)->scaleDown($px, $px)->save("{$dir}/{$size}/{$fileName}");
        }

        return $fileName;
    }

    /** ลบไฟล์รูปทุกขนาด */
    public function delete(int $courseId, ?string $fileName): void
    {
        if (! $fileName) {
            return;
        }

        $dir = $this->dir($courseId);
        foreach (['original', ...array_keys(self::SIZES)] as $size) {
            File::delete("{$dir}/{$size}/{$fileName}");
        }
    }

    /** URL ของรูป (คืน null ถ้าไม่มีรูปหรือไฟล์หาย) */
    public function url(CourseOnline $course, string $size = 'thumb'): ?string
    {
        if (! $course->course_picture) {
            return null;
        }

        $path = self::BASE.'/'.$this->ownerId($course)."/{$size}/{$course->course_picture}";

        return is_file(public_path($path)) ? asset($path) : null;
    }

    private function ownerId(CourseOnline $course): int
    {
        return (int) $course->course_id;
    }

    private function dir(int $courseId): string
    {
        return public_path(self::BASE."/{$courseId}");
    }
}
