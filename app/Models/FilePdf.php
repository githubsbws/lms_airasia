<?php

namespace App\Models;

use App\Support\LessonStorage;

/**
 * ไฟล์ PDF ของบทเรียน (tbl_file_pdf) — ไฟล์อยู่ที่ lessons/pdf/{filename}
 * ภาพสไลด์อยู่ที่ lessons/pdf-slides/{id}/slide-0.jpg, slide-1.jpg, ... (ดู config lesson.paths)
 * (db_airasia ไม่มีตาราง pdf_slide — นับ / อ่านสไลด์จากไฟล์บนดิสก์)
 */
class FilePdf extends LessonAttachment
{
    protected $table = 'file_pdf';

    /** path ของภาพสไลด์ (เรียงตามเลขหน้า) */
    public function slidePaths(): array
    {
        $paths = array_filter(LessonStorage::disk()->files(LessonStorage::path('slides', $this->id)), fn ($p) => preg_match('#/slide-\d+\.jpg$#', $p));
        usort($paths, fn ($a, $b) => (int) preg_replace('/\D/', '', basename($a)) <=> (int) preg_replace('/\D/', '', basename($b)));

        return array_values($paths);
    }

    public function slideCount(): int
    {
        return count($this->slidePaths());
    }

    /** URL ของภาพสไลด์ทุกหน้า (เผื่อใช้ฝั่งผู้เรียน) */
    public function slideUrls(): array
    {
        return array_map(fn ($p) => LessonStorage::disk()->url($p), $this->slidePaths());
    }
}
