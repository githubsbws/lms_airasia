<?php

namespace App\Http\Controllers\admin\Course;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Course\LessonUploadRequest;
use App\Models\FilePdf;
use App\Services\LessonFileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * ไฟล์ของบทเรียน — แทน actionUploadifive*, actionDeleteVdo, actionDeleteFileDoc, actionDeleteFilePdf,
 * actionDownload, actionDownloadPdf, actionEditName ของ Yii
 *
 * {kind} = video | pdf | doc | scorm
 */
class LessonFileController extends Controller
{
    public function __construct(private readonly LessonFileService $files)
    {
    }

    /** อัปโหลดทีละไฟล์ (เก็บไว้ชั่วคราวจนกว่าจะกดบันทึกบทเรียน) */
    public function upload(LessonUploadRequest $request, string $kind): JsonResponse
    {
        $staged = $this->files->stage($request->file('file'), $kind, (int) $request->user()->getAuthIdentifier());

        return response()->json([
            'token' => $staged['token'],
            'name' => $staged['name'],
            'size' => $staged['size'],
        ], 201);
    }

    public function download(string $kind, int $id): BinaryFileResponse
    {
        abort_if($kind === 'scorm', 404);

        $file = $this->files->find($kind, $id);
        $path = $this->files->path($kind, $file);
        abort_unless(is_file($path), 404);

        // ชื่อที่ตั้งใหม่อาจไม่มีนามสกุล → เติมนามสกุลของไฟล์จริงให้
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        $name = $file->displayName();
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== strtolower($ext)) {
            $name .= '.'.$ext;
        }

        return response()->download($path, $name);
    }

    public function rename(Request $request, string $kind, int $id): JsonResponse
    {
        abort_if($kind === 'scorm', 404);

        $data = $request->validate(['name' => ['required', 'string', 'max:255']], [], [
            'name' => __('admin/lesson.attributes.file_name'),
        ]);

        $file = $this->files->find($kind, $id);
        $file->update(['file_name' => trim($data['name'])]);

        return response()->json(['name' => $file->file_name, 'message' => __('admin/lesson.messages.file_renamed')]);
    }

    public function destroy(Request $request, string $kind, int $id): JsonResponse
    {
        $file = $this->files->find($kind, $id);
        $this->files->delete($kind, $file);

        Log::info('admin lesson file delete', ['kind' => $kind, 'file_id' => $id, 'lesson_id' => $file->lesson_id, 'user_id' => auth()->id()]);

        return response()->json(['message' => __('admin/lesson.messages.file_deleted')]);
    }

    /** แปลง PDF เป็นภาพสไลด์ใหม่ (เช่น ครั้งแรกแปลงไม่สำเร็จ) */
    public function slides(int $id): JsonResponse
    {
        /** @var FilePdf $file */
        $file = $this->files->find('pdf', $id);
        $result = $this->files->makeSlides([$file->id]);

        if ($result['failed'] !== []) {
            return response()->json(['message' => __('admin/lesson.messages.pdf_failed', ['name' => $file->displayName()])], 422);
        }

        return response()->json([
            'count' => $file->slideCount(),
            'queued' => $result['queued'],
            'message' => $result['queued'] ? __('admin/lesson.messages.pdf_queued') : __('admin/lesson.messages.pdf_done'),
        ]);
    }
}
