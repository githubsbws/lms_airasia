<?php

namespace App\Http\Controllers\admin\Exam;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Exam\CourseExamRequest;
use App\Models\Coursegrouptesting;
use App\Models\Coursemanage;
use App\Models\CourseOnline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * ชุดข้อสอบหลักสูตร — แทน CoursegrouptestingController (Yii)
 * รหัสฟังก์ชัน EX-08…EX-14 ดู claude/exam-functions.md
 */
class CourseExamController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    private const KIND = 'course';

    /** EX-08 รายการ + EX-09 ค้นหา */
    public function index(Request $request): View
    {
        $perPage = $this->perPage($request);
        $filters = [
            'course_id' => $request->integer('course_id') ?: null,
            'title' => trim((string) $request->query('title', '')),
        ];

        $groups = Coursegrouptesting::query()
            ->active()
            ->with(['course'])
            ->withCount(['activeQuestions as questions_count'])
            ->when($filters['course_id'], fn ($q, $courseId) => $q->where('course_id', $courseId))
            ->when($filters['title'] !== '', fn ($q) => $q->where('group_title', 'ilike', $this->like($filters['title'])))
            ->orderByDesc('group_id')
            ->paginate($perPage)
            ->withQueryString();

        // dropdown หลักสูตร: เฉพาะหลักสูตรที่มีชุดข้อสอบหลักสูตร
        $courses = CourseOnline::query()
            ->whereIn('course_id', Coursegrouptesting::query()->active()->select('course_id'))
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

    /** EX-11 เพิ่ม (รับ ?course_id= เพื่อเลือกหลักสูตรไว้ก่อนได้) */
    public function create(Request $request): View
    {
        $group = new Coursegrouptesting(['course_id' => $request->integer('course_id') ?: null]);

        return view('admin.exam.create', $this->formData($group));
    }

    public function store(CourseExamRequest $request): RedirectResponse
    {
        $group = Coursegrouptesting::create($request->validated());
        $this->logAction('create', $group);

        return redirect()
            ->route('admin.course-exams.show', $group)
            ->with('success', __('admin/exam.messages.saved'));
    }

    /** EX-13 หน้าดู */
    public function show(Coursegrouptesting $courseExam): View
    {
        $courseExam->load(['course', 'creator', 'updater'])
            ->loadCount(['activeQuestions as questions_count']);

        return view('admin.exam.show', [
            'kind' => self::KIND,
            'group' => $courseExam,
            'usages' => $this->usages($courseExam),
        ]);
    }

    /** EX-12 แก้ไข */
    public function edit(Coursegrouptesting $courseExam): View
    {
        $courseExam->load('course');

        return view('admin.exam.edit', $this->formData($courseExam));
    }

    public function update(CourseExamRequest $request, Coursegrouptesting $courseExam): RedirectResponse
    {
        $courseExam->update($request->validated());
        $this->logAction('update', $courseExam);

        return redirect()
            ->route('admin.course-exams.show', $courseExam)
            ->with('success', __('admin/exam.messages.updated'));
    }

    /** EX-14 ลบทีละรายการ */
    public function destroy(Request $request, Coursegrouptesting $courseExam): RedirectResponse
    {
        DB::transaction(fn () => $this->softDelete($courseExam));

        return $this->backToIndex($request)->with('success', __('admin/exam.messages.deleted'));
    }

    /** EX-14 ลบหลายรายการ */
    public function multiDestroy(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        if ($ids->isEmpty()) {
            return $this->backToIndex($request)->with('error', __('admin/exam.messages.select_first'));
        }

        $groups = Coursegrouptesting::query()->active()->whereIn('group_id', $ids)->get();
        DB::transaction(fn () => $groups->each(fn (Coursegrouptesting $g) => $this->softDelete($g)));

        return $this->backToIndex($request)
            ->with('success', __('admin/exam.messages.deleted_count', ['count' => $groups->count()]));
    }

    /* ------------------------------------------------------------------ */

    /** ตัวเลือกหลักสูตรในฟอร์ม (EX-11, EX-12) */
    private function formData(Coursegrouptesting $group): array
    {
        $courses = CourseExamRequest::coursesQuery()
            ->orderBy('course_title')
            ->get(['course_id', 'course_title']);

        $options = collect([[
            'label' => null, // ไม่จัดกลุ่ม
            'items' => $courses->map(fn (CourseOnline $c) => ['id' => $c->course_id, 'label' => $c->course_title])->values(),
        ]]);

        $selected = $group->course_id ? (int) $group->course_id : null;
        $missing = $selected && ! $courses->contains('course_id', $selected);

        return [
            'kind' => self::KIND,
            'group' => $group,
            'options' => $options,
            'selected' => $missing ? null : $selected,
            'missingParent' => $missing && $group->exists ? ($group->course?->course_title ?? '#'.$selected) : null,
        ];
    }

    /** หลักสูตรที่เลือกชุดนี้เป็นข้อสอบหลักสูตร (tbl_coursemanage) */
    private function usages(Coursegrouptesting $group): Collection
    {
        $manages = Coursemanage::query()
            ->where('group_id', $group->group_id)
            ->where('active', 'y')
            ->orderBy('id')
            ->get(['manage_id', 'id', 'type', 'manage_row']);

        $courses = CourseOnline::query()
            ->whereIn('course_id', $manages->pluck('id')->unique())
            ->get(['course_id', 'course_title', 'active'])
            ->keyBy('course_id');

        return $manages->map(function (Coursemanage $m) use ($courses) {
            $course = $courses->get($m->id);

            return [
                'parent_id' => (int) $m->id,
                'title' => $course?->course_title ?? '#'.$m->id,
                'subtitle' => null,
                'type' => 'course',
                'rows' => $m->manage_row,
                'active' => $course?->active === 'y',
            ];
        });
    }

    /**
     * Soft delete: active = 'n' + ปิดการเลือกใช้ในหลักสูตร (tbl_coursemanage)
     * (Yii เดิมไปปิด tbl_manage ซึ่งเป็นของข้อสอบบทเรียน — แก้ให้ถูกตารางแล้ว)
     */
    private function softDelete(Coursegrouptesting $group): void
    {
        $group->active = 'n';
        $group->save();

        Coursemanage::query()
            ->where('group_id', $group->group_id)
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
        $index = route('admin.course-exams.index');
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
    private function logAction(string $action, Coursegrouptesting $group): void
    {
        Log::info("admin.course-exam.$action", [
            'group_id' => $group->group_id,
            'course_id' => $group->course_id,
            'user_id' => auth()->id(),
        ]);
    }
}
