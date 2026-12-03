<?php

namespace App\Http\Controllers\admin\Course;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Course\LessonRequest;
use App\Http\Requests\admin\Course\ManageRequest;
use App\Models\CourseOnline;
use App\Models\Grouptesting;
use App\Models\Lesson;
use App\Models\Manage;
use App\Models\Question;
use App\Services\LessonFileService;
use App\Services\LessonImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * ระบบบทเรียน (แปลงจาก Yii LessonController)
 *
 * บทเรียนเป็นภาษาเดียว — ข้อความหน้าจอใช้ lang/{th,en}/admin/lesson.php
 */
class LessonController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    public function __construct(
        private readonly LessonImageService $images,
        private readonly LessonFileService $files,
    ) {
    }

    // ===================================================================== รายการ

    public function index(Request $request): View
    {
        $courseId = $request->integer('course_id');
        $title = trim((string) $request->query('title', ''));
        $perPage = $this->perPage($request);

        $lessons = Lesson::query()->active()->roots()
            ->with('course:course_id,course_title,cate_id')
            ->withCount(['videos', 'pdfs', 'scorms', 'preExams', 'postExams'])
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($title !== '', fn ($q) => $q->where('title', 'ilike', '%'.addcslashes($title, '\\%_').'%'))
            ->when($courseId, fn ($q) => $q->orderBy('lesson_no'), fn ($q) => $q->orderByDesc('id'))
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        // dropdown ค้นหา: เฉพาะหลักสูตรที่มีบทเรียน
        $courses = CourseOnline::query()->active()
            ->whereIn('course_id', Lesson::query()->active()->roots()->select('course_id'))
            ->orderBy('course_title')
            ->pluck('course_title', 'course_id');

        return view('admin.lesson.index', [
            'lessons' => $lessons,
            'courses' => $courses,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    // ===================================================================== เพิ่ม / แก้ไข / ดู

    public function create(): View
    {
        return view('admin.lesson.create', $this->formData(new Lesson()));
    }

    public function store(LessonRequest $request): RedirectResponse
    {
        $lesson = DB::transaction(function () use ($request) {
            $lesson = new Lesson($request->safe()->except(['image', 'uploads']));
            $lesson->lesson_no = $this->nextLessonNo($lesson->course_id);
            $lesson->save();

            if ($request->hasFile('image')) {
                $lesson->image = $this->images->store($lesson, $request->file('image'));
                $lesson->saveQuietly();
            }

            return $lesson;
        });

        $warnings = $this->attachUploads($request, $lesson);
        $this->logAction('create', $lesson);

        return redirect()->route('admin.lessons.show', $lesson)
            ->with('success', __('admin/lesson.messages.saved'))
            ->with('warning', $warnings ?: null);
    }

    public function show(Lesson $lesson): View
    {
        $lesson->load(['course', 'creator', 'updater'])
            ->loadCount(['videos', 'pdfs', 'scorms', 'docs', 'preExams', 'postExams']);

        return view('admin.lesson.show', ['lesson' => $lesson]);
    }

    public function edit(Lesson $lesson): View
    {
        return view('admin.lesson.edit', $this->formData($lesson));
    }

    public function update(LessonRequest $request, Lesson $lesson): RedirectResponse
    {
        DB::transaction(function () use ($request, $lesson) {
            $data = $request->safe()->except(['image', 'uploads']);

            // ย้ายหลักสูตร → ไปต่อท้ายบทเรียนของหลักสูตรใหม่ (เหมือนเดิม)
            if ((int) $data['course_id'] !== (int) $lesson->course_id) {
                $lesson->lesson_no = $this->nextLessonNo((int) $data['course_id']);
            }

            $lesson->fill($data);

            if ($request->hasFile('image')) {
                $old = $lesson->image;
                $lesson->image = $this->images->store($lesson, $request->file('image'));
                if ($old !== $lesson->image) {
                    $this->images->delete($lesson, $old);
                }
            }

            $lesson->save();
        });

        $warnings = $this->attachUploads($request, $lesson);
        $this->logAction('update', $lesson);

        return redirect()->route('admin.lessons.show', $lesson)
            ->with('success', __('admin/lesson.messages.updated'))
            ->with('warning', $warnings ?: null);
    }

    // ===================================================================== ลบ

    public function destroy(Lesson $lesson): RedirectResponse
    {
        $this->softDelete($lesson);

        return redirect()->route('admin.lessons.index')->with('success', __('admin/lesson.messages.deleted'));
    }

    public function multiDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        $lessons = Lesson::query()->active()->whereIn('id', $ids)->get();
        $lessons->each(fn (Lesson $lesson) => $this->softDelete($lesson));

        return redirect()->route('admin.lessons.index', $request->only(['course_id', 'title', 'per_page']))
            ->with('success', __('admin/lesson.messages.deleted_count', ['count' => $lessons->count()]));
    }

    // ===================================================================== ชุดข้อสอบ ก่อน/หลังเรียน

    public function exams(Request $request, Lesson $lesson, string $type): View
    {
        $groupSearch = trim((string) $request->query('group', ''));
        $perPage = $this->perPage($request);

        $exams = Manage::query()->active()
            ->where('id', $lesson->id)
            ->where('type', $type)
            ->with('group:group_id,group_title')
            ->when($groupSearch !== '', fn ($q) => $q->whereHas('group',
                fn ($g) => $g->where('group_title', 'ilike', '%'.addcslashes($groupSearch, '\\%_').'%')))
            ->when($request->filled('manage_row'), fn ($q) => $q->where('manage_row', $request->integer('manage_row')))
            ->orderBy('manage_id')
            ->paginate($perPage)
            ->withQueryString();

        $groups = Grouptesting::query()
            ->where('lesson_id', $lesson->id)
            ->where('active', 'y')
            ->orderBy('group_title')
            ->get(['group_id', 'group_title']);

        $groupIds = $groups->pluck('group_id')->merge($exams->pluck('group_id'))->unique()->values();
        $questionCounts = Question::query()
            ->whereIn('group_id', $groupIds)
            ->where('active', 'y')
            ->groupBy('group_id')
            ->selectRaw('group_id, count(*) as total')
            ->pluck('total', 'group_id');

        return view('admin.lesson.exams', [
            'lesson' => $lesson,
            'type' => $type,
            'exams' => $exams,
            'groups' => $groups,
            'questionCounts' => $questionCounts,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function storeExam(ManageRequest $request, Lesson $lesson, string $type): RedirectResponse
    {
        Manage::query()->create([
            'id' => $lesson->id,
            'type' => $type,
            'group_id' => $request->integer('group_id'),
            'manage_row' => $request->integer('manage_row'),
            'active' => 'y',
        ]);

        return redirect()->route('admin.lessons.exams', [$lesson, $type])
            ->with('success', __('admin/lesson.exams.saved'));
    }

    public function editExam(Manage $manage): View
    {
        $lesson = Lesson::query()->active()->findOrFail($manage->id);
        $manage->load('group:group_id,group_title');

        return view('admin.lesson.exam-edit', [
            'manage' => $manage,
            'lesson' => $lesson,
            'questionCount' => Manage::questionCount((int) $manage->group_id),
        ]);
    }

    public function updateExam(ManageRequest $request, Manage $manage): RedirectResponse
    {
        $manage->update(['manage_row' => $request->integer('manage_row')]);

        return redirect()->route('admin.lessons.exams', [$manage->id, $manage->type])
            ->with('success', __('admin/lesson.exams.updated'));
    }

    public function destroyExam(Manage $manage): RedirectResponse
    {
        $manage->update(['active' => 'n']);

        return redirect()->route('admin.lessons.exams', [$manage->id, $manage->type])
            ->with('success', __('admin/lesson.exams.deleted'));
    }

    public function multiDestroyExam(Request $request, Lesson $lesson, string $type): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];

        $count = Manage::query()->active()
            ->where('id', $lesson->id)
            ->where('type', $type)
            ->whereIn('manage_id', $ids)
            ->update(['active' => 'n']);

        return redirect()->route('admin.lessons.exams', [$lesson, $type])
            ->with('success', __('admin/lesson.exams.deleted_count', ['count' => $count]));
    }

    // ===================================================================== helpers

    private function formData(Lesson $lesson): array
    {
        $courses = CourseOnline::query()->active()
            ->where('parent_id', 0)
            ->orderBy('course_title')
            ->get(['course_id', 'course_title', 'cate_id']);

        $existing = [];
        if ($lesson->exists) {
            $lesson->load(['videos', 'pdfs', 'docs', 'scorms']);
            $existing = [
                'video' => $lesson->videos,
                'pdf' => $lesson->pdfs,
                'scorm' => $lesson->scorms,
                'doc' => $lesson->docs,
            ];
        }

        return [
            'lesson' => $lesson,
            'courses' => $courses,
            'existing' => $existing,
            'kinds' => LessonFileService::KINDS,
        ];
    }

    private function nextLessonNo(int $courseId): int
    {
        return Lesson::query()->active()->where('course_id', $courseId)->count() + 1;
    }

    /** แนบไฟล์ที่อัปโหลดไว้ + แปลง PDF → คืนข้อความเตือน (ถ้ามี) */
    private function attachUploads(LessonRequest $request, Lesson $lesson): array
    {
        $result = $this->files->attachStaged($lesson, $request->validated('uploads') ?? [], (int) $request->user()->getAuthIdentifier());
        $slides = $this->files->makeSlides($result['pdf_ids']);

        $warnings = [];
        if ($result['missing'] > 0) {
            $warnings[] = __('admin/lesson.messages.upload_missing', ['count' => $result['missing']]);
        }
        foreach ($result['failed'] as $name) {
            $warnings[] = __('admin/lesson.messages.attach_failed', ['name' => $name]);
        }
        foreach ($slides['failed'] as $name) {
            $warnings[] = __('admin/lesson.messages.pdf_failed', ['name' => $name]);
        }
        if ($slides['queued']) {
            $warnings[] = __('admin/lesson.messages.pdf_queued');
        }

        return $warnings;
    }

    /**
     * ลบแบบ soft (active = 'n') เหมือนเดิม: ลบไฟล์วิดีโอ + รูปบทเรียนออกจากดิสก์
     * และปิดแถวภาษาอื่นที่อาจค้างมาจาก Yii (parent_id = id บทเรียนนี้)
     */
    private function softDelete(Lesson $lesson): void
    {
        DB::transaction(function () use ($lesson) {
            foreach ($lesson->videos as $video) {
                $this->files->delete('video', $video);
            }

            $this->images->delete($lesson, $lesson->image);
            $lesson->image = null;
            $lesson->active = 'n';
            $lesson->save();

            Lesson::query()->where('parent_id', $lesson->id)->update(['active' => 'n']);
        });

        $this->logAction('delete', $lesson);
    }

    private function perPage(Request $request): int
    {
        $perPage = $request->integer('per_page', self::PER_PAGE_OPTIONS[0]);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::PER_PAGE_OPTIONS[0];
    }

    /** แทน Helpers::lib()->getControllerActionId() ของ Yii — ถ้ามีตาราง log แอดมินให้เขียนลงตารางนั้นแทน */
    private function logAction(string $action, Lesson $lesson): void
    {
        Log::info("admin lesson {$action}", [
            'lesson_id' => $lesson->id,
            'title' => $lesson->title,
            'user_id' => auth()->id(),
        ]);
    }
}
