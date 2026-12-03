<?php

namespace App\Services;

use App\Models\FilePdf;
use App\Support\LessonStorage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * แปลง PDF เป็นภาพสไลด์ด้วย ImageMagick (+ Ghostscript) — แทน exec("convert ...") ใน actionCreate/actionUpdate เดิม
 *
 * ผลลัพธ์: {lesson.paths.slides}/{file_pdf.id}/slide-0.jpg, slide-1.jpg, ... (หนึ่งภาพต่อหน้า)
 * db_airasia ไม่มีตาราง pdf_slide จึงไม่บันทึกแถวลงฐานข้อมูล — จำนวนสไลด์ดูจาก FilePdf::slideCount()
 */
class PdfSlideService
{
    /** คืนจำนวนสไลด์ที่สร้างได้ */
    public function convert(FilePdf $file): int
    {
        $disk = LessonStorage::disk();
        $source = $disk->path(LessonStorage::path('pdf', basename($file->filename)));
        if (! is_file($source)) {
            throw new RuntimeException("PDF not found: {$source}");
        }

        $dir = LessonStorage::path('slides', $file->id);
        $disk->deleteDirectory($dir);
        $disk->makeDirectory($dir);

        $cfg = config('lesson.pdf_slides');
        $process = new Process([
            $cfg['binary'],
            '-density', (string) $cfg['density'],
            $source,
            '-background', 'white', '-alpha', 'remove', // หน้าโปร่งใสไม่กลายเป็นพื้นดำ
            '-quality', (string) $cfg['quality'],
            '-scene', '0',
            $disk->path("{$dir}/slide-%d.jpg"),        // หน้าเดียวก็ได้ slide-0.jpg
        ]);
        $process->setTimeout($cfg['timeout']);
        $process->run();

        $count = $file->slideCount();

        if (! $process->isSuccessful() || $count === 0) {
            $error = trim($process->getErrorOutput());
            throw new RuntimeException('ImageMagick failed'.($error !== '' ? ": {$error}" : ' (no slides produced)'));
        }

        return $count;
    }

    public function deleteSlides(FilePdf $file): void
    {
        LessonStorage::disk()->deleteDirectory(LessonStorage::path('slides', $file->id));
    }
}
