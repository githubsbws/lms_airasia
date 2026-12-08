<?php

namespace App\Http\Controllers\admin\Reset;

use App\Http\Controllers\Controller;
use App\Models\AuthCourse;
use App\Models\CourseOnline;
use App\Models\Schedule;
use App\Services\Reset\ResetData;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * หน้ารายชื่อผู้เรียนของระบบรีเซ็ตผลการเรียนการสอบ (เมนู id 14) — 3 แบบ
 *
 *   RS-01/02  courses()    แบบที่ 1 ค้นตามรายวิชา (ใหม่ — Yii ไม่มี)
 *   RS-03/04  schedules()  แบบที่ 2 เลือกรายวิชา → schedule (ใหม่ — Yii ไม่มี)
 *   RS-05     users()      แบบที่ 3 รายบุคคล (Yii Reset/index)
 *
 * ปุ่ม Reset ในแต่ละแถวเปิดหน้าต่างของ ResetActionController (RS-06…RS-11)
 */
class ResetListController extends Controller
{
    public function __construct(private readonly ResetData $data)
    {
    }

    /** แบบที่ 1: เลือกรายวิชา → ทุกคนที่มีประวัติเรียน / สอบในรายวิชา */
    public function courses(Request $request): View
    {
        $filters = [
            'course_id' => $this->positiveInt($request->query('course_id')),
            'name' => $this->term($request->query('name')),
        ];
        $perPage = $this->perPage($request);

        $courses = $this->courseOptions();
        $course = $filters['course_id'] ? $courses->firstWhere('course_id', $filters['course_id']) : null;

        $people = null;
        $stats = ['lessons' => [], 'exams' => []];
        if ($course) {
            $people = $this->paginate($this->data->courseMemberIds($course->course_id), $filters['name'], $perPage);
            $stats = $this->stats($people, $course->course_id);
        }

        return view('admin.reset.courses', [
            'filters' => $filters,
            'perPage' => $perPage,
            'courses' => $courses,
            'course' => $course,
            'courseMissing' => $filters['course_id'] && ! $course,
            'people' => $people,
            'stats' => $stats,
        ]);
    }

    /** แบบที่ 2: เลือกรายวิชา → เลือก schedule → ผู้เรียนที่ลงทะเบียนใน schedule (tbl_auth_course) */
    public function schedules(Request $request): View
    {
        $filters = [
            'course_id' => $this->positiveInt($request->query('course_id')),
            'schedule' => $this->positiveInt($request->query('schedule')),
            'name' => $this->term($request->query('name')),
        ];
        $perPage = $this->perPage($request);

        $schedulesTable = (new Schedule)->getTable();
        $courses = $this->courseOptions(fn ($q) => $q->whereIn('course_id', Schedule::query()->select('course_id')));
        $course = $filters['course_id'] ? $courses->firstWhere('course_id', $filters['course_id']) : null;

        $schedules = collect();
        if ($course) {
            $enroll = (new AuthCourse)->getTable();

            $schedules = Schedule::query()
                ->where('course_id', $course->course_id)
                ->select("$schedulesTable.*")
                ->selectSub(
                    fn ($q) => $q->from($enroll)
                        ->selectRaw('count(distinct user_id)')
                        ->whereColumn("$enroll.schedule_id", "$schedulesTable.id"),
                    'learners_count'
                )
                ->orderByDesc('training_date_start')
                ->orderByDesc('id')
                ->get();
        }

        $schedule = $filters['schedule'] ? $schedules->firstWhere('id', $filters['schedule']) : null;

        $people = null;
        $stats = ['lessons' => [], 'exams' => []];
        $registerDates = [];
        if ($schedule) {
            $people = $this->paginate($this->data->scheduleMemberIds($schedule->id), $filters['name'], $perPage);
            $stats = $this->stats($people, $course->course_id);
            $registerDates = $this->data->registerDates($schedule->id, $this->ids($people));
        }

        return view('admin.reset.schedules', [
            'filters' => $filters,
            'perPage' => $perPage,
            'courses' => $courses,
            'course' => $course,
            'courseMissing' => $filters['course_id'] && ! $course,
            'schedules' => $schedules,
            'schedule' => $schedule,
            'scheduleMissing' => $course && $filters['schedule'] && ! $schedule,
            'people' => $people,
            'stats' => $stats,
            'registerDates' => $registerDates,
        ]);
    }

    /** แบบที่ 3: ค้นหาผู้เรียนรายบุคคล (Yii Reset/index — แสดงตารางเมื่อมีคำค้นเท่านั้น) */
    public function users(Request $request): View
    {
        $filters = ['q' => $this->term($request->query('q'))];
        $perPage = $this->perPage($request);

        $people = null;
        $stats = ['lessons' => [], 'exams' => []];
        if ($filters['q'] !== '') {
            $people = $this->data->peopleQuery(null, $filters['q'])->paginate($perPage)->withQueryString();
            $stats = $this->stats($people, null);
        }

        return view('admin.reset.users', [
            'filters' => $filters,
            'perPage' => $perPage,
            'people' => $people,
            'stats' => $stats,
        ]);
    }

    // ---------------------------------------------------------------- helpers

    /** รายวิชาที่เลือกได้: active, ไม่ใช่แถวภาษาอื่นของ Yii — เรียงตามชื่อ */
    protected function courseOptions(?\Closure $constraint = null): Collection
    {
        return CourseOnline::query()
            ->active()
            ->roots()
            ->when($constraint, $constraint)
            ->orderBy('course_title')
            ->get();
    }

    protected function paginate($ids, string $term, int $perPage): LengthAwarePaginator
    {
        return $this->data->peopleQuery($ids, $term)->paginate($perPage)->withQueryString();
    }

    /** ตัวเลขบนปุ่มของผู้เรียนในหน้านี้ */
    protected function stats(LengthAwarePaginator $people, ?int $courseId): array
    {
        $ids = $this->ids($people);

        return [
            'lessons' => $this->data->lessonCounts($ids, $courseId),
            'exams' => $this->data->examCounts($ids, $courseId),
        ];
    }

    protected function ids(LengthAwarePaginator $people): array
    {
        return collect($people->items())->map(fn ($row) => (int) $row->id)->all();
    }

    protected function perPage(Request $request): int
    {
        $options = config('reset.per_page_options', [10, 20, 50, 100]);
        $value = (int) $request->query('per_page', config('reset.per_page', 20));

        return in_array($value, $options, true) ? $value : (int) config('reset.per_page', 20);
    }

    protected function positiveInt(mixed $value): ?int
    {
        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0 && strlen((string) $value) <= 9
            ? (int) $value
            : null;
    }

    protected function term(mixed $value): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }
}
