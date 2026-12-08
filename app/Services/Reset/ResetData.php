<?php

namespace App\Services\Reset;

use App\Models\AuthCourse;
use App\Models\CourseOnline;
use App\Models\Coursescore;
use App\Models\Learn;
use App\Models\Lesson;
use App\Models\Profile;
use App\Models\Score;
use App\Models\Users;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * คิวรีกลางของระบบ Reset — "ข้อมูลอะไรของใครที่ Reset ได้"
 *
 * ใช้เงื่อนไขเดียวกันทั้งตอนนับบนปุ่ม, ตอนแสดงตัวเลือกในหน้าต่าง และตอนตรวจค่าที่ส่งมา
 * (ปุ่มเป็นสีแดงก็ต่อเมื่อหน้าต่างมีอย่างน้อย 1 รายการให้เลือก)
 *
 * ข้อมูลการเรียนที่ Reset ได้ (Yii actionGet_dialog_learn):
 *   - tbl_learn: lesson_active = 'y', lesson_status ไม่ว่าง, บทเรียน active, รายวิชา active
 *   - tbl_score: active = 'y', บทเรียน active, รายวิชา active
 * ข้อมูลการสอบวัดผลที่ Reset ได้ (Yii actionGet_dialog_exam):
 *   - tbl_coursescore: active = 'y', รายวิชา active
 *
 * ชื่อตารางอ่านจากโมเดล ($table ไม่มี tbl_ — connection เติม prefix ให้ทั้งชื่อตารางและชื่อคอลัมน์แบบ table.column)
 */
class ResetData
{
    // ---------------------------------------------------------------- ชื่อตาราง

    public function t(string $model): string
    {
        return (new $model)->getTable();
    }

    // ---------------------------------------------------------------- คิวรีฐาน

    /** แถว tbl_learn ที่ Reset ได้ (กรองรายวิชาได้) */
    public function learnQuery(?int $courseId = null): Builder
    {
        $learn = $this->t(Learn::class);
        $lesson = $this->t(Lesson::class);
        $course = $this->t(CourseOnline::class);

        return DB::table($learn)
            ->join($lesson, "$lesson.id", '=', "$learn.lesson_id")
            ->join($course, "$course.course_id", '=', "$learn.course_id")
            ->where("$learn.lesson_active", 'y')
            ->whereNotNull("$learn.lesson_status")
            ->where("$lesson.active", 'y')
            ->where("$course.active", 'y')
            ->when($courseId, fn (Builder $q) => $q->where("$learn.course_id", $courseId));
    }

    /** แถว tbl_score (สอบก่อน/หลังเรียน) ที่ Reset ได้ — รายวิชาดูจากบทเรียน */
    public function scoreQuery(?int $courseId = null): Builder
    {
        $score = $this->t(Score::class);
        $lesson = $this->t(Lesson::class);
        $course = $this->t(CourseOnline::class);

        return DB::table($score)
            ->join($lesson, "$lesson.id", '=', "$score.lesson_id")
            ->join($course, "$course.course_id", '=', "$lesson.course_id")
            ->where("$score.active", 'y')
            ->where("$lesson.active", 'y')
            ->where("$course.active", 'y')
            ->when($courseId, fn (Builder $q) => $q->where("$lesson.course_id", $courseId));
    }

    /** แถว tbl_coursescore (สอบวัดผลรายวิชา) ที่ Reset ได้ */
    public function courseScoreQuery(?int $courseId = null): Builder
    {
        $cs = $this->t(Coursescore::class);
        $course = $this->t(CourseOnline::class);

        return DB::table($cs)
            ->join($course, "$course.course_id", '=', "$cs.course_id")
            ->where("$cs.active", 'y')
            ->where("$course.active", 'y')
            ->when($courseId, fn (Builder $q) => $q->where("$cs.course_id", $courseId));
    }

    // ---------------------------------------------------------------- รายชื่อผู้เรียน

    /**
     * user_id ทุกคนที่มีประวัติเรียน / สอบในรายวิชา (แบบที่ 1)
     * ใช้เป็น subquery: ->whereIn('users.id', $data->courseMemberIds($id))
     */
    public function courseMemberIds(int $courseId): Builder
    {
        $learn = $this->t(Learn::class);
        $score = $this->t(Score::class);
        $cs = $this->t(Coursescore::class);

        return $this->learnQuery($courseId)->select("$learn.user_id")
            ->union($this->scoreQuery($courseId)->select("$score.user_id"))
            ->union($this->courseScoreQuery($courseId)->select("$cs.user_id"));
    }

    /** user_id ที่ลงทะเบียนใน schedule (แบบที่ 2) — tbl_auth_course.schedule_id = tbl_schedule.id */
    public function scheduleMemberIds(int $scheduleId): Builder
    {
        $enroll = $this->t(AuthCourse::class);

        return DB::table($enroll)->select("$enroll.user_id")->where("$enroll.schedule_id", $scheduleId);
    }

    /** วันที่ลงทะเบียน (แรกสุด) ใน schedule ของผู้เรียนในหน้านี้ [user_id => Carbon|null] */
    public function registerDates(int $scheduleId, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return AuthCourse::query()
            ->where('schedule_id', $scheduleId)
            ->whereIn('user_id', $userIds)
            ->whereNotNull('register_date')
            ->orderBy('register_date')
            ->get(['user_id', 'register_date'])
            ->unique('user_id')
            ->mapWithKeys(fn (AuthCourse $row) => [$row->user_id => $row->register_date])
            ->all();
    }

    /**
     * คิวรีรายชื่อผู้ใช้ + ชื่อ-นามสกุล (ใช้ทั้ง 3 แบบ)
     *
     * @param  Builder|null  $ids   subquery ของ user_id (null = ทุกคน)
     * @param  string        $term  ค้นชื่อ / นามสกุล / ชื่อเต็ม / username / อีเมล (ไม่สนตัวพิมพ์)
     */
    public function peopleQuery(?Builder $ids, string $term = ''): Builder
    {
        $users = $this->t(Users::class);
        $profiles = $this->t(Profile::class);

        return DB::table($users)
            ->leftJoin($profiles, "$profiles.user_id", '=', "$users.id")
            ->when($ids, fn (Builder $q) => $q->whereIn("$users.id", $ids))
            ->when($term !== '', fn (Builder $q) => $this->matchPerson($q, $term))
            ->select([
                "$users.id",
                "$users.username",
                "$users.email",
                "$profiles.firstname",
                "$profiles.lastname",
            ])
            ->orderBy("$profiles.firstname")
            ->orderBy("$profiles.lastname")
            ->orderBy("$users.id");
    }

    protected function matchPerson(Builder $query, string $term): Builder
    {
        $users = $this->t(Users::class);
        $profiles = $this->t(Profile::class);
        $grammar = $query->getGrammar();
        $like = self::like($term);

        // ชื่อเต็ม "ชื่อ นามสกุล" — ต้อง wrap เองเพราะเป็น raw (prefix tbl_ ไม่ถูกเติมใน raw)
        $fullName = sprintf(
            "concat_ws(' ', %s, %s)",
            $grammar->wrap("$profiles.firstname"),
            $grammar->wrap("$profiles.lastname")
        );

        return $query->where(function (Builder $w) use ($users, $profiles, $like, $fullName, $term) {
            $w->where("$profiles.firstname", 'ilike', $like)
                ->orWhere("$profiles.lastname", 'ilike', $like)
                ->orWhereRaw("$fullName ilike ?", [$like])
                ->orWhere("$users.username", 'ilike', $like)
                ->orWhere("$users.email", 'ilike', $like);

            if (ctype_digit($term) && strlen($term) <= 9) {
                $w->orWhere("$users.id", (int) $term);
            }
        });
    }

    /** %คำค้น% โดยให้ % _ \ เป็นตัวอักษรธรรมดา */
    public static function like(string $term): string
    {
        return '%'.addcslashes($term, '\\%_').'%';
    }

    /** ชื่อที่แสดงของผู้ใช้ (ชื่อ นามสกุล → username → #id) */
    public static function displayName(object $row): string
    {
        $name = trim(($row->firstname ?? '').' '.($row->lastname ?? ''));

        return $name !== '' ? $name : (string) ($row->username ?: '#'.$row->id);
    }

    /** ชื่อที่แสดงของผู้ใช้หลายคน [id => ชื่อ] — ใช้ในประวัติ (ผู้ Reset) */
    public function names(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if ($userIds === []) {
            return [];
        }

        $users = $this->t(Users::class);

        return $this->peopleQuery(null)
            ->whereIn("$users.id", $userIds)
            ->get()
            ->mapWithKeys(fn ($row) => [$row->id => self::displayName($row)])
            ->all();
    }

    /** ข้อมูลผู้ใช้ 1 คนพร้อมชื่อ (หัวหน้าต่าง) */
    public function person(int $userId): ?object
    {
        $users = $this->t(Users::class);

        return $this->peopleQuery(null)->where("$users.id", $userId)->first();
    }

    // ---------------------------------------------------------------- ตัวเลขบนปุ่ม

    /**
     * จำนวนบทเรียนที่มีข้อมูลให้ Reset การเรียน ต่อคน [user_id => n]
     * (นับบทเรียนไม่ซ้ำ จาก tbl_learn + tbl_score)
     */
    public function lessonCounts(array $userIds, ?int $courseId = null): array
    {
        if ($userIds === []) {
            return [];
        }

        $learn = $this->t(Learn::class);
        $score = $this->t(Score::class);

        $pairs = $this->learnQuery($courseId)
            ->whereIn("$learn.user_id", $userIds)
            ->distinct()
            ->get(["$learn.user_id as user_id", "$learn.lesson_id as lesson_id"])
            ->concat(
                $this->scoreQuery($courseId)
                    ->whereIn("$score.user_id", $userIds)
                    ->distinct()
                    ->get(["$score.user_id as user_id", "$score.lesson_id as lesson_id"])
            );

        return $pairs
            ->unique(fn ($row) => $row->user_id.':'.$row->lesson_id)
            ->countBy(fn ($row) => (int) $row->user_id)
            ->all();
    }

    /** จำนวนรายวิชาที่มีผลสอบวัดผลให้ Reset ต่อคน [user_id => n] */
    public function examCounts(array $userIds, ?int $courseId = null): array
    {
        if ($userIds === []) {
            return [];
        }

        $cs = $this->t(Coursescore::class);

        return $this->courseScoreQuery($courseId)
            ->whereIn("$cs.user_id", $userIds)
            ->distinct()
            ->get(["$cs.user_id as user_id", "$cs.course_id as course_id"])
            ->countBy(fn ($row) => (int) $row->user_id)
            ->all();
    }

    // ---------------------------------------------------------------- ตัวเลือกในหน้าต่าง Reset การเรียน

    /**
     * บทเรียนที่ Reset ได้ของผู้เรียน จัดกลุ่มตามรายวิชา
     *
     * @return Collection<int, array{course: CourseOnline, lessons: Collection}>
     *   lessons: [key "course_id:lesson_id", lesson: Lesson, status: ?string, scores: array]
     */
    public function learnOptions(int $userId, ?int $courseId = null): Collection
    {
        $learn = $this->t(Learn::class);
        $score = $this->t(Score::class);
        $lesson = $this->t(Lesson::class);

        $learnRows = $this->learnQuery($courseId)
            ->where("$learn.user_id", $userId)
            ->orderBy("$learn.learn_id")
            ->get([
                "$learn.course_id as course_id",
                "$learn.lesson_id as lesson_id",
                "$learn.lesson_status as lesson_status",
            ]);

        $scoreRows = $this->scoreQuery($courseId)
            ->where("$score.user_id", $userId)
            ->orderBy("$score.score_id")
            ->get([
                "$lesson.course_id as course_id",
                "$score.lesson_id as lesson_id",
                "$score.type as type",
                "$score.score_number as score_number",
                "$score.score_total as score_total",
            ]);

        $items = [];
        foreach ($learnRows as $row) {
            $key = $row->course_id.':'.$row->lesson_id;
            $items[$key] ??= ['course_id' => (int) $row->course_id, 'lesson_id' => (int) $row->lesson_id, 'status' => null, 'scores' => []];
            $items[$key]['status'] = $row->lesson_status;
        }
        foreach ($scoreRows as $row) {
            $key = $row->course_id.':'.$row->lesson_id;
            $items[$key] ??= ['course_id' => (int) $row->course_id, 'lesson_id' => (int) $row->lesson_id, 'status' => null, 'scores' => []];
            $items[$key]['scores'][] = [
                'type' => $row->type,
                'number' => $row->score_number,
                'total' => $row->score_total,
            ];
        }

        if ($items === []) {
            return collect();
        }

        $lessons = Lesson::query()
            ->whereIn('id', array_unique(array_column($items, 'lesson_id')))
            ->get()
            ->keyBy('id');
        $courses = CourseOnline::query()
            ->whereIn('course_id', array_unique(array_column($items, 'course_id')))
            ->get()
            ->keyBy('course_id');

        return collect($items)
            ->filter(fn ($item) => $lessons->has($item['lesson_id']) && $courses->has($item['course_id']))
            ->map(fn ($item, $key) => $item + ['key' => $key, 'lesson' => $lessons[$item['lesson_id']]])
            ->groupBy('course_id')
            ->map(fn (Collection $group, $cid) => [
                'course' => $courses[$cid],
                'lessons' => $group
                    ->sortBy(fn ($item) => sprintf('%010d-%010d', (int) ($item['lesson']->lesson_no ?? 0), $item['lesson_id']))
                    ->values(),
            ])
            ->sortBy(fn ($group) => mb_strtolower((string) $group['course']->course_title))
            ->values();
    }

    /** คีย์ "course_id:lesson_id" ที่ Reset การเรียนได้ — ใช้ตรวจค่าที่ส่งมา */
    public function learnOptionKeys(int $userId, ?int $courseId = null): array
    {
        $learn = $this->t(Learn::class);
        $score = $this->t(Score::class);
        $lesson = $this->t(Lesson::class);

        return $this->learnQuery($courseId)
            ->where("$learn.user_id", $userId)
            ->distinct()
            ->get(["$learn.course_id as course_id", "$learn.lesson_id as lesson_id"])
            ->concat(
                $this->scoreQuery($courseId)
                    ->where("$score.user_id", $userId)
                    ->distinct()
                    ->get(["$lesson.course_id as course_id", "$score.lesson_id as lesson_id"])
            )
            ->map(fn ($row) => $row->course_id.':'.$row->lesson_id)
            ->unique()
            ->values()
            ->all();
    }

    // ---------------------------------------------------------------- ตัวเลือกในหน้าต่าง Reset การสอบวัดผล

    /**
     * รายวิชาที่มีผลสอบวัดผลให้ Reset
     *
     * @return Collection<int, array{course: CourseOnline, attempts: int}>
     */
    public function examOptions(int $userId, ?int $courseId = null): Collection
    {
        $cs = $this->t(Coursescore::class);

        $attempts = $this->courseScoreQuery($courseId)
            ->where("$cs.user_id", $userId)
            ->get(["$cs.course_id as course_id"])
            ->countBy(fn ($row) => (int) $row->course_id);

        if ($attempts->isEmpty()) {
            return collect();
        }

        return CourseOnline::query()
            ->whereIn('course_id', $attempts->keys()->all())
            ->get()
            ->map(fn (CourseOnline $course) => [
                'course' => $course,
                'attempts' => $attempts[$course->course_id] ?? 0,
            ])
            ->sortBy(fn ($row) => mb_strtolower((string) $row['course']->course_title))
            ->values();
    }

    /** course_id ที่ Reset การสอบวัดผลได้ — ใช้ตรวจค่าที่ส่งมา */
    public function examOptionIds(int $userId, ?int $courseId = null): array
    {
        $cs = $this->t(Coursescore::class);

        return $this->courseScoreQuery($courseId)
            ->where("$cs.user_id", $userId)
            ->distinct()
            ->pluck("$cs.course_id")
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
