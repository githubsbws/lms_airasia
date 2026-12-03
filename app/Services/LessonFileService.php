<?php

namespace App\Services;

use App\Jobs\ConvertPdfToSlides;
use App\Models\FileDoc;
use App\Models\FilePdf;
use App\Models\FileScorm;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\LessonFile;
use App\Support\LessonStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * ไฟล์ของบทเรียน — แทน uploadifive + session ของ Yii
 *
 * ขั้นตอน:
 * 1) หน้าฟอร์มอัปโหลดทีละไฟล์ไปที่ stage() ทันทีที่เลือก → ได้ token กลับไปใส่ใน hidden input uploads[kind][]
 * 2) กดบันทึกบทเรียน → attachStaged() ย้ายไฟล์ไปโฟลเดอร์ของชนิดนั้น (config lesson.paths) แล้วสร้างแถวในตาราง
 * ไฟล์ที่ค้างอยู่ใน staging (อัปโหลดแล้วไม่กดบันทึก) จะถูกลบหลัง lesson.staging_ttl_hours
 */
class LessonFileService
{
    /** ชนิดไฟล์: model, นามสกุลที่รับ, MIME ที่รับ (ขึ้นต้นด้วย) — โฟลเดอร์ดู config lesson.paths */
    public const KINDS = [
        'video' => [
            'model' => LessonFile::class,
            'extensions' => ['mp4', 'mp3', 'mkv'],
            'mimes' => ['video/', 'audio/'],
        ],
        'pdf' => [
            'model' => FilePdf::class,
            'extensions' => ['pdf'],
            'mimes' => ['application/pdf', 'application/x-pdf'],
        ],
        'doc' => [
            'model' => FileDoc::class,
            'extensions' => ['pdf', 'doc', 'docx', 'ppt', 'pptx'],
            'mimes' => [
                'application/pdf', 'application/msword', 'application/vnd.ms-', 'application/vnd.openxmlformats-officedocument.',
                'application/zip', 'application/x-ole-storage', 'application/CDFV2', 'application/cdfv2',
            ],
        ],
        'scorm' => [
            'model' => FileScorm::class,
            'extensions' => ['zip'],
            'mimes' => ['application/zip', 'application/x-zip-compressed', 'application/x-zip'],
        ],
    ];

    /** ประเภทบทเรียน → ชนิดไฟล์หลัก (เอกสารประกอบ doc แนบได้ทุกประเภท) */
    public const TYPE_KIND = ['vdo' => 'video', 'pdf' => 'pdf', 'scorm' => 'scorm'];

    private const STAGING_ROOT = 'lesson-uploads';

    public function __construct(
        private readonly ScormArchive $scorm,
        private readonly PdfSlideService $slides,
    ) {
    }

    public static function kindForType(?string $type): string
    {
        return self::TYPE_KIND[$type] ?? 'video';
    }

    public static function mimeAllowed(string $kind, ?string $mime): bool
    {
        foreach (self::KINDS[$kind]['mimes'] as $allowed) {
            if ($mime !== null && str_starts_with($mime, $allowed)) {
                return true;
            }
        }

        return false;
    }

    // ------------------------------------------------------------------ staging

    /** เก็บไฟล์ที่เพิ่งอัปโหลดไว้ชั่วคราว คืน token + ชื่อเดิม */
    public function stage(UploadedFile $file, string $kind, int $userId): array
    {
        $this->pruneStaging();

        $token = Str::random(40);
        $ext = strtolower($file->getClientOriginalExtension());
        $dir = $this->stagingDir($userId);
        $meta = [
            'kind' => $kind,
            'name' => $this->cleanName($file->getClientOriginalName()),
            'ext' => $ext,
            'size' => $file->getSize(),
        ];

        Storage::disk('local')->putFileAs($dir, $file, "{$token}.{$ext}");
        Storage::disk('local')->put("{$dir}/{$token}.json", json_encode($meta, JSON_UNESCAPED_UNICODE));

        return ['token' => $token] + $meta;
    }

    /**
     * ย้ายไฟล์ที่ stage ไว้เข้าบทเรียน — รับเฉพาะชนิดไฟล์หลักของประเภทบทเรียน + เอกสารประกอบ
     *
     * @param  array<string, array<int, string>>  $uploads  uploads[kind][] = token
     * @return array{pdf_ids: int[], missing: int, failed: string[], attached: int}
     */
    public function attachStaged(Lesson $lesson, array $uploads, int $userId): array
    {
        $result = ['pdf_ids' => [], 'missing' => 0, 'failed' => [], 'attached' => 0];

        foreach (array_unique([self::kindForType($lesson->type), 'doc']) as $kind) {
            foreach (array_unique(array_map('strval', (array) ($uploads[$kind] ?? []))) as $token) {
                $staged = $this->staged($userId, $kind, $token);
                if ($staged === null) {
                    $result['missing']++;

                    continue;
                }

                try {
                    $record = $this->attach($lesson, $kind, $staged);
                    $result['attached']++;
                    if ($kind === 'pdf') {
                        $result['pdf_ids'][] = $record->id;
                    }
                } catch (Throwable $e) {
                    report($e);
                    $result['failed'][] = $staged['name'];
                } finally {
                    $this->discard($userId, $token, $staged['ext']);
                }
            }
        }

        return $result;
    }

    /**
     * แปลง PDF ที่เพิ่งแนบเป็นภาพสไลด์ (ทันที หรือส่งเข้า queue ตาม config)
     *
     * @return array{queued: bool, failed: string[]}
     */
    public function makeSlides(array $pdfIds): array
    {
        $queued = (bool) config('lesson.pdf_slides.queue');
        $failed = [];

        foreach ($pdfIds as $id) {
            if ($queued) {
                ConvertPdfToSlides::dispatch($id);

                continue;
            }

            try {
                ConvertPdfToSlides::dispatchSync($id);
            } catch (Throwable $e) {
                report($e);
                $failed[] = FilePdf::query()->find($id)?->displayName() ?? "#{$id}";
            }
        }

        return ['queued' => $queued && $pdfIds !== [], 'failed' => $failed];
    }

    // ------------------------------------------------------------------ files

    /** หาไฟล์ตามชนิด + id (404 ถ้าไม่พบ) */
    public function find(string $kind, int $id): LessonAttachment
    {
        abort_unless(isset(self::KINDS[$kind]), 404);

        return self::KINDS[$kind]['model']::query()->findOrFail($id);
    }

    public function path(string $kind, LessonAttachment $file): string
    {
        return LessonStorage::disk()->path(LessonStorage::path($kind, basename((string) $file->filename)));
    }

    public function url(string $kind, LessonAttachment $file): string
    {
        if ($kind === 'scorm') {
            return LessonStorage::disk()->url(LessonStorage::path('scorm', $file->id, (string) $file->file_name));
        }

        return LessonStorage::disk()->url(LessonStorage::path($kind, basename((string) $file->filename)));
    }

    /** ลบไฟล์จริง + แถวในฐานข้อมูล (PDF ลบภาพสไลด์ด้วย, SCORM ลบทั้งโฟลเดอร์) */
    public function delete(string $kind, LessonAttachment $file): void
    {
        $disk = LessonStorage::disk();

        if ($kind === 'scorm') {
            $disk->deleteDirectory(LessonStorage::path('scorm', $file->id));
        } elseif (filled($file->filename)) {
            $disk->delete(LessonStorage::path($kind, basename($file->filename)));
        }

        if ($file instanceof FilePdf) {
            $this->slides->deleteSlides($file);
        }

        $file->delete();
    }

    // ------------------------------------------------------------------ internals

    private function attach(Lesson $lesson, string $kind, array $staged): LessonAttachment
    {
        $disk = LessonStorage::disk();
        $model = self::KINDS[$kind]['model'];

        if ($kind === 'scorm') {
            $record = $model::query()->create([
                'lesson_id' => $lesson->id,
                'filename' => Str::beforeLast($staged['name'], '.'),
                'file_name' => config('lesson.scorm_entry'),
            ]);

            $dir = LessonStorage::path('scorm', $record->id);
            try {
                $disk->deleteDirectory($dir);
                $this->scorm->extract($staged['path'], $disk->path($dir));
            } catch (Throwable $e) {
                $disk->deleteDirectory($dir);
                $record->delete();
                throw $e;
            }

            return $record;
        }

        $dir = LessonStorage::path($kind);
        $filename = now()->format('YmdHis').'-'.Str::lower(Str::random(10)).'.'.$staged['ext'];
        $disk->makeDirectory($dir);
        File::move($staged['path'], $disk->path("{$dir}/{$filename}"));

        try {
            return $model::query()->create([
                'lesson_id' => $lesson->id,
                'filename' => $filename,
                'file_name' => $staged['name'],
                'length' => '2.00',
            ]);
        } catch (Throwable $e) {
            $disk->delete("{$dir}/{$filename}");
            throw $e;
        }
    }

    /** อ่านไฟล์ที่ stage ไว้ของผู้ใช้คนนี้ (token ของคนอื่น / ผิดชนิด / หมดอายุ → null) */
    private function staged(int $userId, string $kind, string $token): ?array
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token)) {
            return null;
        }

        $local = Storage::disk('local');
        $dir = $this->stagingDir($userId);
        $meta = json_decode((string) $local->get("{$dir}/{$token}.json"), true);

        if (! is_array($meta) || ($meta['kind'] ?? null) !== $kind
            || ! in_array($meta['ext'] ?? null, self::KINDS[$kind]['extensions'], true)
            || ! $local->exists("{$dir}/{$token}.{$meta['ext']}")) {
            return null;
        }

        return $meta + ['path' => $local->path("{$dir}/{$token}.{$meta['ext']}")];
    }

    private function discard(int $userId, string $token, string $ext): void
    {
        $dir = $this->stagingDir($userId);
        Storage::disk('local')->delete(["{$dir}/{$token}.{$ext}", "{$dir}/{$token}.json"]);
    }

    private function pruneStaging(): void
    {
        $local = Storage::disk('local');
        $cutoff = now()->subHours((int) config('lesson.staging_ttl_hours', 24))->getTimestamp();

        foreach ($local->allFiles(self::STAGING_ROOT) as $path) {
            if ($local->lastModified($path) < $cutoff) {
                $local->delete($path);
            }
        }
    }

    private function stagingDir(int $userId): string
    {
        return self::STAGING_ROOT.'/'.$userId;
    }

    private function cleanName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $name))) ?? '';

        return Str::limit(trim($name), 200, '') ?: 'file';
    }
}
