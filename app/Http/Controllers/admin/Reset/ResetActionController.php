<?php

namespace App\Http\Controllers\admin\Reset;

use App\Http\Controllers\Controller;
use App\Http\Requests\admin\Reset\ResetExamRequest;
use App\Http\Requests\admin\Reset\ResetLearnRequest;
use App\Models\CourseOnline;
use App\Models\Lesson;
use App\Models\LogReset;
use App\Services\Reset\ResetData;
use App\Services\Reset\ResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * หน้าต่าง Reset รายคน (ใช้ร่วมกันทั้ง 3 แบบ)
 *
 *   RS-06  learnOptions()  เนื้อหาหน้าต่าง Reset การเรียน      (Yii get_dialog_learn + _modal_learn)
 *   RS-07  resetLearn()    บันทึก Reset การเรียน               (Yii saveresetlearn)
 *   RS-08  examOptions()   เนื้อหาหน้าต่าง Reset การสอบวัดผล   (Yii get_dialog_exam + _modal_exam)
 *   RS-09  resetExam()     บันทึก Reset การสอบวัดผล            (Yii saveresetexam)
 *   RS-11  history()       ประวัติการ Reset                    (Yii resetdetail + _reset_detail)
 *
 * ?course_id= (หรือ course_id ในฟอร์ม) = จำกัดเฉพาะรายวิชานั้น — หน้าแบบที่ 1 / 2 ส่งมาเสมอ
 *
 * {user} = users.id — รับเป็นตัวเลขแล้วหาในตาราง users เอง (ไม่ใช้ route model binding
 * จึงไม่ผูกกับชื่อคลาสโมเดลผู้ใช้ของโปรเจกต์ — ไม่พบ = 404)
 */
class ResetActionController extends Controller
{
    public function __construct(
        private readonly ResetData $data,
        private readonly ResetService $service,
    ) {
    }

    public function learnOptions(Request $request, int $user): View
    {
        $person = $this->person($user);
        $courseId = $this->scopeCourse($request);

        return view('admin.reset._learn-options', [
            'person' => $person,
            'courseId' => $courseId,
            'scopeCourse' => $courseId ? CourseOnline::query()->find($courseId) : null,
            'groups' => $this->data->learnOptions($user, $courseId),
        ]);
    }

    public function resetLearn(ResetLearnRequest $request, int $user): JsonResponse|RedirectResponse
    {
        $person = $this->person($user);

        $count = $this->service->resetLearn(
            $user,
            $request->lessonPairs(),
            $request->validated('description'),
            (int) $request->user()->getKey(),
        );

        return $this->done($request, __('admin/reset.messages.learn_done', [
            'count' => $count,
            'name' => ResetData::displayName($person),
        ]));
    }

    public function examOptions(Request $request, int $user): View
    {
        $person = $this->person($user);
        $courseId = $this->scopeCourse($request);

        return view('admin.reset._exam-options', [
            'person' => $person,
            'courseId' => $courseId,
            'scopeCourse' => $courseId ? CourseOnline::query()->find($courseId) : null,
            'rows' => $this->data->examOptions($user, $courseId),
        ]);
    }

    public function resetExam(ResetExamRequest $request, int $user): JsonResponse|RedirectResponse
    {
        $person = $this->person($user);

        $count = $this->service->resetExam(
            $user,
            $request->courseIds(),
            $request->validated('description'),
            (int) $request->user()->getKey(),
        );

        return $this->done($request, __('admin/reset.messages.exam_done', [
            'count' => $count,
            'name' => ResetData::displayName($person),
        ]));
    }

    public function history(int $user): View
    {
        $person = $this->person($user);
        $limit = (int) config('reset.history_limit', 200);

        $logs = LogReset::query()
            ->where('user_id', $user)
            ->orderByDesc('reset_date')
            ->limit($limit + 1)
            ->get();

        $more = $logs->count() > $limit;
        $logs = $logs->take($limit);

        $courses = CourseOnline::query()
            ->whereIn('course_id', $logs->pluck('course_id')->filter()->unique()->all())
            ->get()
            ->keyBy('course_id');
        $lessons = Lesson::query()
            ->whereIn('id', $logs->pluck('lesson_id')->filter()->unique()->all())
            ->get()
            ->keyBy('id');

        return view('admin.reset._history', [
            'person' => $person,
            'logs' => $logs,
            'more' => $more,
            'limit' => $limit,
            'courses' => $courses,
            'lessons' => $lessons,
            'resetters' => $this->data->names($logs->pluck('reset_by')->all()),
        ]);
    }

    // ---------------------------------------------------------------- helpers

    /** ผู้เรียนจาก users.id (+ ชื่อจาก profiles) — ไม่พบ = 404 */
    protected function person(int $userId): object
    {
        $person = $this->data->person($userId);
        abort_if($person === null, 404);

        return $person;
    }

    protected function scopeCourse(Request $request): ?int
    {
        $value = $request->query('course_id');

        return is_scalar($value) && ctype_digit((string) $value) && (int) $value > 0 && strlen((string) $value) <= 9
            ? (int) $value
            : null;
    }

    /** ตอบ JSON ให้หน้าต่าง (แล้ว JS รีโหลดหน้า) หรือ redirect กลับถ้าไม่ได้ส่งผ่าน JS */
    protected function done(Request $request, string $message): JsonResponse|RedirectResponse
    {
        session()->flash('success', $message);

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back();
    }
}
