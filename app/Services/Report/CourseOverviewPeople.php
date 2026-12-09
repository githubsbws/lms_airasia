<?php

namespace App\Services\Report;

use App\Models\CourseOnline;
use App\Models\Coursescore;
use App\Models\Learn;
use App\Models\Lesson;
use App\Models\Score;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * RP-25 รายชื่อเมื่อกดตัวเลขในรายงานภาพรวม (Schedule ที่กำลังเปิด)
 *
 * Yii เดิม: RegisterCourse, RegisterCourseTms, CourseLearning, CoursePass, CoursePassAll, UserCourse,
 * NotLearn, NotComplete, TestScore, TestCourseScore (+ genPdf… ของแต่ละหน้า)
 *
 * ใช้ผู้ลงทะเบียน / สถานะ / ผลสอบชุดเดียวกับ CourseOverview → จำนวนรายชื่อเท่ากับตัวเลขที่กด
 */
class CourseOverviewPeople
{
    public const REGISTERED = 'registered';
    public const LEARNING = 'learning';
    public const PASSED = 'passed';
    public const NOT_STARTED = 'not_started';
    public const NOT_COMPLETE = 'not_complete';
    public const TEST_PASSED = 'test_passed';
    public const TEST_FAILED = 'test_failed';

    public const LISTS = [
        self::REGISTERED, self::LEARNING, self::PASSED, self::NOT_STARTED,
        self::NOT_COMPLETE, self::TEST_PASSED, self::TEST_FAILED,
    ];

    public function __construct(
        private CourseOverview $overview,
        private LearnerQuery $learners,
        private ReportScope $scope,
    ) {}

    /** id บทเรียนที่นับ: บทเรียนที่กด หรือทุกบทเรียนที่เปิดใช้ของหลักสูตร */
    public function lessonIds(CourseOnline $course, ?Lesson $lesson): array
    {
        if ($lesson) {
            return [(int) $lesson->id];
        }

        return $this->scope->lessonsOf($course)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** ผู้ใช้ในรายชื่อ (คอลัมน์ตาม LearnerQuery::base) */
    public function query(ReportFilters $f, CourseOnline $course, ?Lesson $lesson, string $list): Builder
    {
        $users = $this->learners->users();
        $id = "$users.id";
        $g = DB::getQueryGrammar();

        $members = $this->overview->members($f, collect([$course]));
        $query = $this->learners->base($f)->whereIn($id, $this->overview->memberIds($members));

        $lessonIds = $this->lessonIds($course, $lesson);
        $cells = fn () => DB::query()->fromSub($this->overview->cells($members, $f, $lessonIds), 'c');
        $started = fn () => $cells()->where('c.r', '>=', 1)->select('c.user_id');
        // ผ่าน = ผ่านบทเรียนที่กด / ผ่านครบทุกบทของหลักสูตร (หลักสูตรไม่มีบทเรียน = ไม่มีใครผ่าน)
        $passed = function () use ($cells, $lesson, $lessonIds, $g) {
            if ($lesson) {
                return $cells()->where('c.r', 2)->select('c.user_id');
            }

            return $cells()->select('c.user_id')->groupBy('c.user_id')
                ->havingRaw('sum(case when '.$g->wrap('c.r').' = 2 then 1 else 0 end) >= ?', [count($lessonIds)]);
        };
        $hasLessons = $lessonIds !== [];
        $tests = function (int $ok) use ($members, $f, $lesson, $lessonIds) {
            $source = $lesson
                ? $this->overview->lessonTests($members, $f, $lessonIds)
                : $this->overview->courseTests($members, $f);

            return DB::query()->fromSub($source, 't')->where('t.ok', $ok)->select('t.user_id');
        };

        match ($list) {
            self::REGISTERED => null,
            self::LEARNING => $hasLessons
                ? $query->whereIn($id, $started())->whereNotIn($id, $passed())
                : $query->whereIn($id, $started()),
            self::PASSED => $hasLessons ? $query->whereIn($id, $passed()) : $query->whereRaw('1 = 0'),
            self::NOT_STARTED => $query->whereNotIn($id, $started()),
            self::NOT_COMPLETE => $hasLessons ? $query->whereNotIn($id, $passed()) : null,
            self::TEST_PASSED => $query->whereIn($id, $tests(1)),
            self::TEST_FAILED => $query->whereIn($id, $tests(0)),
        };

        return $query;
    }

    /** ดึงแถวตามโหมด (หน้าจอแบ่งหน้า / Excel ทั้งหมด / PDF ไฟล์ละ N คน) */
    public function rows(ReportFilters $f, CourseOnline $course, ?Lesson $lesson, string $list, string $mode, ?int $part = null): LengthAwarePaginator|Collection
    {
        return $this->learners->fetch($this->query($f, $course, $lesson, $list), $mode, $f->perPage, $part);
    }

    /**
     * ข้อมูลเสริมของแถวที่ดึงมา
     *   รายชื่อการเรียน: วันที่เริ่มเรียน (แถวแรก), วันที่เรียนล่าสุด, วันที่ผ่าน (หลักสูตร = วันที่ผ่านบทสุดท้าย)
     *   รายชื่อผลสอบ: ครั้งที่สอบล่าสุด (สอบผ่าน = ครั้งที่ผ่านล่าสุด)
     *
     * @return array<int, object>  [user_id => แถว]
     */
    public function details(LengthAwarePaginator|Collection $rows, ReportFilters $f, CourseOnline $course, ?Lesson $lesson, string $list): array
    {
        if ($list === self::NOT_STARTED) {
            return [];
        }

        $result = [];
        $lessonIds = $this->lessonIds($course, $lesson);
        foreach ($this->learners->idChunks($rows) as $ids) {
            $chunk = in_array($list, [self::TEST_PASSED, self::TEST_FAILED], true)
                ? $this->latestScores($ids, $f, $course, $lesson, $list === self::TEST_PASSED)
                : $this->learnDates($ids, $f, $lessonIds);
            foreach ($chunk as $row) {
                $result[(int) $row->user_id] = $row;
            }
        }

        return $result;
    }

    /** @param list<int> $userIds */
    private function learnDates(array $userIds, ReportFilters $f, array $lessonIds): Collection
    {
        if (! $lessonIds) {
            return collect();
        }

        $learn = (new Learn)->getTable();
        $g = DB::getQueryGrammar();
        $status = $g->wrap("$learn.lesson_status");

        $query = DB::table($learn)
            ->select("$learn.user_id")
            ->selectRaw('min('.$g->wrap("$learn.create_date").') as started_at')
            ->selectRaw('max('.$g->wrap("$learn.learn_date").') as last_at')
            ->selectRaw("max(case when $status = 'pass' then ".$g->wrap("$learn.learn_date").' end) as passed_at')
            ->where("$learn.lesson_active", 'y')
            ->whereIn("$learn.lesson_status", ['pass', 'learning'])
            ->whereIn("$learn.user_id", $userIds)
            ->whereIn("$learn.lesson_id", $lessonIds)
            ->groupBy("$learn.user_id");

        return $this->learners->applyWindow($query, "$learn.create_date", $f)->get();
    }

    /** @param list<int> $userIds */
    private function latestScores(array $userIds, ReportFilters $f, CourseOnline $course, ?Lesson $lesson, bool $passedOnly): Collection
    {
        if ($lesson) {
            $table = (new Score)->getTable();
            $query = DB::table($table)
                ->where("$table.lesson_id", $lesson->id)
                ->where("$table.type", 'post');
        } else {
            $table = (new Coursescore)->getTable();
            $query = DB::table($table)->where("$table.course_id", $course->getKey());
        }

        $query->distinct(["$table.user_id"])
            ->select(["$table.user_id", "$table.score_number", "$table.score_total", "$table.score_past", "$table.create_date"])
            ->where("$table.active", 'y')
            ->whereIn("$table.user_id", $userIds)
            ->when($passedOnly, fn ($q) => $q->where("$table.score_past", 'y'))
            ->orderBy("$table.user_id")
            ->orderByDesc("$table.score_id");

        return $this->learners->applyWindow($query, "$table.create_date", $f)->get();
    }
}
