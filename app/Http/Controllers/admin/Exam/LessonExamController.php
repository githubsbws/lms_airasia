<?php

namespace App\Http\Controllers\admin\Exam;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Exam\LessonExamRequest;
use App\Models\CourseOnline;
use App\Models\Grouptesting;
use App\Models\Lesson;
use App\Models\Manage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * ชุดข้อสอบบทเรียน — แทน GrouptestingController (Yii)
 * รหัสฟังก์ชัน EX-01…EX-07 ดู claude/exam-functions.md
 */
class LessonExamController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    private const KIND = 'lesson';

    /** EX-01 รายการ + EX-02 ค้นหา */
    public function index(Request $request): View
    {
        $perPage = $this->perPage($request);
        $filters = [
            'course_id' => $request->integer('course_id') ?: null,
            'lesson' => trim((string) $request->query('lesson', '')),
            'title' => trim((string) $request->query('title', '')),
        ];

        $groups = Grouptesting::query()
            ->active()
            ->roots()
            ->with(['lesson.course'])
            ->withCount(['activeQuestions as questions_count'])
            ->when($filters['course_id'], fn ($q, $courseId) => $q->whereHas(
                'lesson', fn ($l) => $l->where('course_id', $courseId)
            ))
            ->when($filters['lesson'] !== '', fn ($q) => $q->whereHas(
                'lesson', fn ($l) => $l->where('title', 'ilike', $this->like($filters['lesson']))
            ))
            ->when($filters['title'] !== '', fn ($q) => $q->where('group_title', 'ilike', $this->like($filters['title'])))
            ->orderByDesc('group_id')
            ->paginate($perPage)
            ->withQueryString();

        // dropdown หลักสูตร: เฉพาะหลักสูตรที่มีชุดข้อสอบบทเรียน
        $courses = CourseOnline::query()
            ->whereIn('course_id', Lesson::query()
                ->select('course_id')
                ->whereIn('id', Grouptesting::query()->active()->roots()->select('lesson_id')))
            ->orderBy('course_title')
            ->get(['course_id', 'course_title']);

        return view('admin.exam.index', [
            'kind' => self::KIND,
            'groups' => $groups,
            'courses' => $courses,
            'filters' => $filters,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /** EX-04 เพิ่ม (รับ ?lesson_id= เพื่อเลือกบทเรียนไว้ก่อนได้) */
    public function create(Request $request): View
    {
        $group = new Grouptesting(['lesson_id' => $request->integer('lesson_id') ?: null]);

        return view('admin.exam.create', $this->formData($group));
    }

    public function store(LessonExamRequest $request): RedirectResponse
    {
        $group = Grouptesting::create($request->validated());
        $this->logAction('create', $group);

        return redirect()
            ->route('admin.lesson-exams.show', $group)
            ->with('success', __('admin/exam.messages.saved'));
    }

    /** EX-06 หน้าดู */
    public function show(Grouptesting $lessonExam): View
    {
        $lessonExam->load(['lesson.course', 'creator', 'updater'])
            ->loadCount(['activeQuestions as questions_count']);

        return view('admin.exam.show', [
            'kind' => self::KIND,
            'group' => $lessonExam,
            'usages' => $this->usages($lessonExam),
        ]);
    }

    /** EX-05 แก้ไข */
    public function edit(Grouptesting $lessonExam): View
    {
        $lessonExam->load('lesson');

        return view('admin.exam.edit', $this->formData($lessonExam));
    }

    public function update(LessonExamRequest $request, Grouptesting $lessonExam): RedirectResponse
    {
        $lessonExam->update($request->validated());
        $this->logAction('update', $lessonExam);

        return redirect()
            ->route('admin.lesson-exams.show', $lessonExam)
            ->with('success', __('admin/exam.messages.updated'));
    }

    /** EX-07 ลบทีละรายการ */
    public function destroy(Request $request, Grouptesting $lessonExam): RedirectResponse
    {
        DB::transaction(fn () => $this->softDelete($lessonExam));

        return $this->backToIndex($request)->with('success', __('admin/exam.messages.deleted'));
    }

    /** EX-07 ลบหลายรายการ */
    public function multiDestroy(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        if ($ids->isEmpty()) {
            return $this->backToIndex($request)->with('error', __('admin/exam.messages.select_first'));
        }

        $groups = Grouptesting::query()->active()->roots()->whereIn('group_id', $ids)->get();
        DB::transaction(fn () => $groups->each(fn (Grouptesting $g) => $this->softDelete($g)));

        return $this->backToIndex($request)
            ->with('success', __('admin/exam.messages.deleted_count', ['count' => $groups->count()]));
    }

    /* ------------------------------------------------------------------ */

    /** ตัวเลือกบทเรียนในฟอร์ม จัดกลุ่มตามหลักสูตร (EX-04, EX-05) */
    private function formData(Grouptesting $group): array
    {
        $lessons = LessonExamRequest::lessonsQuery()
            ->with('course:course_id,course_title')
            ->orderBy('lesson_no')
            ->orderBy('id')
            ->get(['id', 'course_id', 'title', 'lesson_no']);

        $options = $lessons
            ->groupBy('course_id')
            ->map(fn (Collection $items) => [
                'label' => $items->first()->course?->course_title ?? '-',
                'items' => $items->map(fn (Lesson $l) => ['id' => $l->id, 'label' => $l->title])->values(),
            ])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $selected = $group->lesson_id ? (int) $group->lesson_id : null;
        $missing = $selected && ! $lessons->contains('id', $selected);

        return [
            'kind' => self::KIND,
            'group' => $group,
            'options' => $options,
            'selected' => $missing ? null : $selected,
            // แก้ไขชุดที่บทเรียนเดิมถูกลบ / หลักสูตรถูกปิด → แจ้งให้เลือกใหม่
            'missingParent' => $missing && $group->exists ? ($group->lesson?->title ?? '#'.$selected) : null,
        ];
    }

    /** บทเรียนที่เลือกชุดนี้เป็นข้อสอบก่อน / หลังเรียน (tbl_manage) */
    private function usages(Grouptesting $group): Collection
    {
        $manages = Manage::query()
            ->where('group_id', $group->group_id)
            ->where('active', 'y')
            ->orderBy('id')
            ->get(['manage_id', 'id', 'type', 'manage_row']);

        $lessons = Lesson::query()
            ->with('course:course_id,course_title')
            ->whereIn('id', $manages->pluck('id')->unique())
            ->get(['id', 'course_id', 'title', 'active'])
            ->keyBy('id');

        return $manages->map(function (Manage $m) use ($lessons) {
            $lesson = $lessons->get($m->id);

            return [
                'parent_id' => (int) $m->id,
                'title' => $lesson?->title ?? '#'.$m->id,
                'subtitle' => $lesson?->course?->course_title,
                'type' => $m->type,
                'rows' => $m->manage_row,
                'active' => $lesson?->active === 'y',
            ];
        });
    }

    /**
     * Soft delete เหมือน Yii: active = 'n' + ปิดการเลือกใช้ในบทเรียน (tbl_manage)
     * และปิดแถวภาษาอื่นที่ค้างจาก Yii (parent_id = ชุดนี้)
     */
    private function softDelete(Grouptesting $group): void
    {
        $group->active = 'n';
        $group->save();

        Manage::query()
            ->where('group_id', $group->group_id)
            ->where('active', 'y')
            ->update(['active' => 'n']);

        Grouptesting::query()
            ->where('parent_id', $group->group_id)
            ->where('active', 'y')
            ->update(['active' => 'n']);

        $this->logAction('delete', $group);
    }

    private function selectedIds(Request $request): Collection
    {
        return collect((array) $request->input('ids', []))
            ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
    }

    /** กลับไปหน้ารายการพร้อมตัวกรองเดิม (รับเฉพาะ URL ของหน้ารายการนี้) */
    private function backToIndex(Request $request): RedirectResponse
    {
        $index = route('admin.lesson-exams.index');
        $return = (string) $request->input('return', '');

        return redirect()->to($return === $index || str_starts_with($return, $index.'?') ? $return : $index);
    }

    private function perPage(Request $request): int
    {
        $value = $request->integer('per_page');

        return in_array($value, self::PER_PAGE_OPTIONS, true) ? $value : 20;
    }

    private function like(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }

    /** EX-20 แทน Helpers::lib()->getControllerActionId() */
    private function logAction(string $action, Grouptesting $group): void
    {
        Log::info("admin.lesson-exam.$action", [
            'group_id' => $group->group_id,
            'lesson_id' => $group->lesson_id,
            'user_id' => auth()->id(),
        ]);
    }
}
