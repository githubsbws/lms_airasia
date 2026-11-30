<?php

namespace App\Http\Controllers\admin\Course;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Course\CoursemanageRequest;
use App\Http\Requests\admin\Course\CourseOnlineRequest;
use App\Models\Category;
use App\Models\CategoryCourse;
use App\Models\Coursemanage;
use App\Models\CourseOnline;
use App\Models\Grouptesting;
use App\Models\Lesson;
use App\Models\OrgCourse;
use App\Models\Passcours;
use App\Services\CertificatePdf;
use App\Services\CourseImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * แปลงจาก Yii1 CourseOnlineController
 * - ทุก action อยู่หลัง middleware ensureIsAdmin (เดิม accessRules เปิด view / MultiDelete /
 *   save_categories ให้ users '*' ซึ่งรวมคนที่ไม่ได้ล็อกอิน)
 * - ไม่มีระบบหลักสูตรหลายภาษาแบบตาราง language แล้ว ข้อความในหน้าจอใช้ lang/{th,en}/admin/course_online.php
 * - ตัดส่วนแบบประเมิน (add_teacher / edit_teacher) ออกแล้ว
 */
class CourseOnlineController extends Controller
{
    private const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    public function __construct(private CourseImageService $images)
    {
    }

    /* ---------------------------------------------------------------------
     | หลักสูตร (CRUD)
     * ------------------------------------------------------------------- */

    /** เดิม actionIndex */
    public function index(Request $request): View
    {
        $perPage = $this->perPage($request);

        $courses = CourseOnline::query()
            ->active()
            ->roots()
            ->with('category')
            ->withCount([
                'lessons' => fn ($q) => $q->active(),
                'examSets' => fn ($q) => $q->active()->where('type', Coursemanage::TYPE_COURSE),
            ])
            ->when($request->integer('cate_id'), fn ($q, $cateId) => $q->where('cate_id', $cateId))
            ->when($request->query('title'), fn ($q, $title) => $q->where('course_title', 'ilike', "%{$title}%"))
            ->orderBy(CourseOnline::SORT_COLUMN)
            ->paginate($perPage)
            ->withQueryString();

        // ตัวเลือกค้นหา: เฉพาะหมวดหมู่ที่มีหลักสูตรอยู่จริง
        $categories = Category::active()
            ->whereIn('cate_id', CourseOnline::active()->roots()->select('cate_id'))
            ->orderBy('cate_title')
            ->pluck('cate_title', 'cate_id');

        return view('admin.course-online.index', [
            'courses' => $courses,
            'categories' => $categories,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    /** เดิม actionCreate (GET) */
    public function create(): View
    {
        return view('admin.course-online.create', $this->formData(new CourseOnline()));
    }

    /** เดิม actionCreate (POST) */
    public function store(CourseOnlineRequest $request): RedirectResponse
    {
        $course = DB::transaction(function () use ($request) {
            $course = new CourseOnline($request->safe()->except('course_picture'));
            $course->parent_id = 0;
            $course->active = 'y';
            $course->save();

            $course->forceFill([CourseOnline::SORT_COLUMN => $course->course_id])->save();

            return $course;
        });

        if ($request->hasFile('course_picture')) {
            $course->forceFill([
                'course_picture' => $this->images->store($course, $request->file('course_picture')),
            ])->save();
        }

        $this->logAction('create', $course->course_id);

        return redirect()
            ->route('admin.course-online.show', $course)
            ->with('success', __('admin/course_online.messages.saved'));
    }

    /** เดิม actionView */
    public function show(CourseOnline $course): View
    {
        return view('admin.course-online.show', ['course' => $course->load(['creator', 'updater'])]);
    }

    /** เดิม actionUpdate (GET) */
    public function edit(CourseOnline $course): View
    {
        return view('admin.course-online.edit', $this->formData($course));
    }

    /** เดิม actionUpdate (POST) */
    public function update(CourseOnlineRequest $request, CourseOnline $course): RedirectResponse
    {
        $course->fill($request->safe()->except('course_picture'));

        // เหมือนเดิม: ตอนแก้ไขคำนวณจำนวนวันเรียนจากวันเริ่ม–สิ้นสุดเสมอ
        $course->course_day_learn = $this->daysBetween(
            $request->validated('course_date_start'),
            $request->validated('course_date_end'),
        );

        $oldPicture = $course->course_picture;
        if ($request->hasFile('course_picture')) {
            $course->course_picture = $this->images->store($course, $request->file('course_picture'));
        }

        $course->save();

        if ($oldPicture && $oldPicture !== $course->course_picture) {
            $this->images->delete($course->course_id, $oldPicture);
        }

        $this->logAction('update', $course->course_id);

        return redirect()
            ->route('admin.course-online.show', $course)
            ->with('success', __('admin/course_online.messages.saved'));
    }

    /** เดิม actionDelete */
    public function destroy(CourseOnline $course): RedirectResponse
    {
        $this->softDelete($course);

        return redirect()
            ->route('admin.course-online.index')
            ->with('success', __('admin/course_online.messages.deleted'));
    }

    /** เดิม actionMultiDelete */
    public function multiDestroy(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ])['ids'];

        $courses = CourseOnline::active()->whereKey($ids)->get();
        $courses->each(fn (CourseOnline $course) => $this->softDelete($course));

        return back()->with('success', __('admin/course_online.messages.deleted_count', ['count' => $courses->count()]));
    }

    /** เดิม actionActive — เปิด/ปิดการแสดงผล */
    public function toggleStatus(CourseOnline $course): RedirectResponse
    {
        $course->forceFill(['status' => $course->status === 1 ? 0 : 1])->save();

        return back();
    }

    /** เดิม actionSequence — ลากเรียงแถวในหน้า index */
    public function sequence(Request $request): JsonResponse
    {
        $ids = array_map('intval', $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['integer', 'distinct'],
        ])['items']);

        $column = CourseOnline::SORT_COLUMN;

        DB::transaction(function () use ($ids, $column) {
            $current = CourseOnline::whereKey($ids)->pluck($column, 'course_id')->map(fn ($v) => (int) $v);
            abort_if($current->count() !== count($ids), 422, __('admin/course_online.messages.order_invalid'));

            // ใช้ค่า sortOrder ชุดเดิม เรียงใหม่ตามลำดับที่ลาก
            $slots = $current->sort()->values();
            foreach ($ids as $i => $id) {
                if ($current[$id] !== $slots[$i]) {
                    CourseOnline::whereKey($id)->update([$column => $slots[$i]]);
                }
            }
        });

        return response()->json(['message' => __('admin/course_online.messages.order_saved')]);
    }

    /** เดิม actionCourseAjax — คืนกลุ่มหลักสูตรของหมวดหมู่ (ฟอร์มปัจจุบันไม่ได้ใช้แล้ว) */
    public function categoryCourses(Request $request): JsonResponse
    {
        $cateId = $request->validate(['cate_id' => ['required', 'integer']])['cate_id'];

        return response()->json(
            CategoryCourse::active()->where('cate_id', $cateId)->orderBy('id')->get(['id', 'name'])
        );
    }

    /* ---------------------------------------------------------------------
     | จัดเรียงบทเรียน (เดิม actionSortLesson / actionSave_categories)
     * ------------------------------------------------------------------- */

    public function sortLessons(CourseOnline $course): View
    {
        $lessons = Lesson::active()->where('course_id', $course->course_id)->orderBy('lesson_no')->get();
        $ids = $lessons->pluck('id')->map(fn ($id) => (int) $id)->flip();

        // บทที่ชี้แม่ตัวเอง หรือบทแม่ถูกลบไปแล้ว ให้ขึ้นไปอยู่ระดับบนสุด
        $tree = $lessons->groupBy(function (Lesson $lesson) use ($ids) {
            $parentId = (int) $lesson->sequence_id;

            return $parentId !== (int) $lesson->id && $ids->has($parentId) ? $parentId : 0;
        });

        return view('admin.course-online.sort', ['course' => $course, 'tree' => $tree]);
    }

    public function saveLessonOrder(Request $request, CourseOnline $course): JsonResponse
    {
        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'integer'],
        ]);

        // ใช้ input() ไม่ใช่ค่าที่ validate คืนมา เพราะ validated() จะตัด children ที่ซ้อนอยู่ทิ้ง
        $rows = $this->flattenLessonTree($request->input('items'));
        $ids = array_column($rows, 'id');

        // เดิมไม่ตรวจว่าบทเรียนเป็นของหลักสูตรนี้ (ใครก็แก้ลำดับบทเรียนไหนก็ได้)
        $owned = Lesson::where('course_id', $course->course_id)->whereKey($ids)->count();
        abort_if(
            count($ids) !== count(array_unique($ids)) || $owned !== count($ids),
            422,
            __('admin/course_online.lessons.invalid')
        );

        DB::transaction(function () use ($rows) {
            foreach ($rows as $i => $row) {
                Lesson::whereKey($row['id'])->update([
                    'lesson_no' => $i + 1,
                    'sequence_id' => $row['parent_id'],
                ]);
            }
        });

        return response()->json(['message' => __('admin/course_online.lessons.saved')]);
    }

    /* ---------------------------------------------------------------------
     | ชุดข้อสอบของหลักสูตร (เดิม actionFormcourse / actionUpdatecourse)
     * ------------------------------------------------------------------- */

    public function exams(Request $request, CourseOnline $course): View
    {
        $perPage = $this->perPage($request);

        $manages = Coursemanage::active()
            ->where('id', $course->course_id)
            ->where('type', Coursemanage::TYPE_COURSE)
            ->with(['group' => fn ($q) => $q->withCount(['questions' => fn ($q) => $q->active()])])
            ->when($request->query('group'), fn ($q, $title) => $q->whereHas(
                'group', fn ($g) => $g->where('group_title', 'ilike', "%{$title}%")
            ))
            ->orderBy('manage_id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.course-online.exams', [
            'course' => $course,
            'manages' => $manages,
            'groups' => Grouptesting::active()
                ->where('course_id', $course->course_id)
                ->withCount(['questions' => fn ($q) => $q->active()])
                ->orderBy('group_title')
                ->get(),
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
        ]);
    }

    public function storeExam(CoursemanageRequest $request, CourseOnline $course): RedirectResponse
    {
        (new Coursemanage())->forceFill([
            ...$request->validated(),
            'id' => $course->course_id,
            'type' => Coursemanage::TYPE_COURSE,
            'active' => 'y',
        ])->save();

        return redirect()
            ->route('admin.course-online.exams', $course)
            ->with('success', __('admin/course_online.messages.saved'));
    }

    public function editExam(Coursemanage $manage): View
    {
        return view('admin.course-online.exam-edit', [
            'manage' => $manage->load('group'),
            'course' => CourseOnline::findOrFail($manage->id),
        ]);
    }

    public function updateExam(CoursemanageRequest $request, Coursemanage $manage): RedirectResponse
    {
        $manage->update(['manage_row' => $request->validated('manage_row')]);

        return redirect()
            ->route('admin.course-online.exams', $manage->id)
            ->with('success', __('admin/course_online.messages.saved'));
    }

    /** เดิมอยู่ที่ CoursemanageController::actionDelete */
    public function destroyExam(Coursemanage $manage): RedirectResponse
    {
        $manage->forceFill(['active' => 'n'])->save();

        return back()->with('success', __('admin/course_online.messages.deleted'));
    }

    /** เดิมอยู่ที่ CoursemanageController::actionMultiDelete */
    public function multiDestroyExam(Request $request, CourseOnline $course): RedirectResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ])['ids'];

        $count = Coursemanage::whereKey($ids)
            ->where('id', $course->course_id)
            ->where('type', Coursemanage::TYPE_COURSE)
            ->update(['active' => 'n']);

        return back()->with('success', __('admin/course_online.messages.deleted_count', ['count' => $count]));
    }

    /* ---------------------------------------------------------------------
     | ใบประกาศ (เดิม actionPrintPDF)
     * ------------------------------------------------------------------- */

    public function certificate(Request $request, int $courseId, int $userId, CertificatePdf $pdf): Response
    {
        $pass = Passcours::with(['profile', 'course'])
            ->where('passcours_cours', $courseId)
            ->where('passcours_user', $userId)
            ->firstOrFail();

        return $pdf->render('admin.course-online.certificate', [
            'pass' => $pass,
            'twoSigners' => $request->integer('style') === 1, // เดิม $_GET['style'] == 1
        ]);
    }

    /* ---------------------------------------------------------------------
     | helpers
     * ------------------------------------------------------------------- */

    private function formData(CourseOnline $course): array
    {
        $allowed = CourseOnline::allowedCategoryId($course->cate_id !== null ? (int) $course->cate_id : null);

        return [
            'course' => $course,
            'categories' => Category::active()->where('cate_id', $allowed)->pluck('cate_title', 'cate_id'),
        ];
    }

    /** ลบแบบ soft (active = 'n') พร้อมลบรูป และปิดหลักสูตรในหน่วยงาน */
    private function softDelete(CourseOnline $course): void
    {
        $picture = $course->course_picture;

        DB::transaction(function () use ($course) {
            $course->forceFill(['active' => 'n', 'course_picture' => null])->save();
            OrgCourse::where('course_id', $course->course_id)->update(['active' => 'n']);
        });

        $this->images->delete($course->course_id, $picture);
        $this->logAction('delete', $course->course_id);
    }

    /** แปลง JSON จาก nestable เป็นแถวเรียงลำดับ (แทน parseJsonArray เดิม) */
    private function flattenLessonTree(array $items, int $parentId = 0): array
    {
        $rows = [];

        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            $rows[] = ['id' => $id, 'parent_id' => $parentId];

            if (! empty($item['children']) && is_array($item['children'])) {
                array_push($rows, ...$this->flattenLessonTree($item['children'], $id));
            }
        }

        return $rows;
    }

    private function daysBetween(string $start, string $end): float
    {
        return (Carbon::parse($end)->getTimestamp() - Carbon::parse($start)->getTimestamp()) / 86400;
    }

    private function perPage(Request $request): int
    {
        $perPage = $request->integer('per_page', self::PER_PAGE_OPTIONS[0]);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : self::PER_PAGE_OPTIONS[0];
    }

    /** แทน Helpers::lib()->getControllerActionId() — ถ้ามีตาราง log ของแอดมินอยู่แล้วให้เปลี่ยนมาเขียนลงตารางนั้น */
    private function logAction(string $action, ?int $id = null): void
    {
        Log::info("admin.course-online.{$action}", ['user_id' => auth()->id(), 'course_id' => $id]);
    }
}
