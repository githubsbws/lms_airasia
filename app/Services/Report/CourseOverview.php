<?php

namespace App\Services\Report;

use App\Models\Category;
use App\Models\CourseOnline;
use App\Models\Coursescore;
use App\Models\Learn;
use App\Models\Lesson;
use App\Models\LogStartcourse;
use App\Models\Schedule;
use App\Models\Score;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานภาพรวมของหลักสูตร — Schedule ที่กำลังเปิด (RP-21 … RP-24)
 *
 * Yii เดิม: report/AttendPrint (+ genPdfAttendPrint)
 *
 * ทุกตัวเลขนับจาก "ผู้ลงทะเบียน" ชุดเดียวกัน (RP-22) จึงรวมกันได้พอดี:
 *   สมัครเข้าเรียน = เรียนจบ + กำลังเรียน + ยังไม่เข้าเรียน, Not complete = สมัคร − เรียนจบ
 * หน้ารายชื่อ (CourseOverviewPeople) ใช้เงื่อนไขชุดเดียวกัน → จำนวนในรายชื่อเท่ากับตัวเลขที่กด
 */
class CourseOverview
{
    /** ผู้ลงทะเบียน = ผู้ลงทะเบียนใน schedule ที่เลือก */
    public const SOURCE_SCHEDULE = 'schedule';

    /** ผู้ลงทะเบียน = ผู้ลงทะเบียนในทุก schedule ที่กำลังเปิดของหลักสูตร (TMS ไม่ได้เลือก schedule) */
    public const SOURCE_OPEN_SCHEDULES = 'open_schedules';

    /** ผู้ลงทะเบียน = ผู้ที่เริ่มเรียนหลักสูตร (tbl_log_startcourse active = y) — หลักสูตร LMS */
    public const SOURCE_LMS = 'lms';

    public function __construct(
        private ReportScope $scope,
        private ReportOptions $options,
        private LearnerQuery $learners,
    ) {}

    /** RP-21 หลักสูตรในรายงาน: ที่เลือก หรือทุกหลักสูตร (กรองประเภท TMS / LMS) เรียงตามลำดับหลักสูตร */
    public function courses(ReportFilters $f): Collection
    {
        if ($f->course) {
            return collect([$f->course]);
        }

        $model = new CourseOnline;
        $query = $this->scope->courses();
        if ($f->courseType === ReportFilters::TYPE_TMS) {
            $query->where('cate_id', CourseOnline::CATE_TMS);
        } elseif ($f->courseType === ReportFilters::TYPE_LMS) {
            $query->where(fn ($q) => $q->whereNull('cate_id')->orWhere('cate_id', '<>', CourseOnline::CATE_TMS));
        }

        return $query->orderBy('sortOrder')->orderBy($model->getKeyName())->get();
    }

    /** บทเรียนที่เปิดใช้ของหลักสูตรที่ให้มา เรียงตามลำดับบทเรียน */
    public function lessons(Collection $courses): Collection
    {
        if ($courses->isEmpty()) {
            return collect();
        }

        return $this->scope->lessons()
            ->whereIn('course_id', $courses->map(fn (CourseOnline $c) => $c->getKey())->all())
            ->orderByRaw('lesson_no is null')
            ->orderBy('lesson_no')
            ->orderBy('id')
            ->get(['id', 'course_id', 'title', 'lesson_no']);
    }

    /** RP-22 ใครนับเป็นผู้ลงทะเบียนของหลักสูตรนี้ */
    public function source(CourseOnline $course, ReportFilters $f): string
    {
        if ($f->schedule) {
            return self::SOURCE_SCHEDULE;
        }

        return $course->isTms() ? self::SOURCE_OPEN_SCHEDULES : self::SOURCE_LMS;
    }

    /**
     * RP-22 ผู้ลงทะเบียน (course_id, user_id) ของหลักสูตรที่ให้มา ผ่านตัวกรองผู้ใช้ (ใช้งานอยู่ + หน่วยงาน) แล้ว
     */
    public function members(ReportFilters $f, Collection $courses): Builder
    {
        $parts = [];
        $tms = [];
        $lms = [];
        foreach ($courses as $course) {
            match ($this->source($course, $f)) {
                self::SOURCE_OPEN_SCHEDULES => $tms[] = (int) $course->getKey(),
                self::SOURCE_LMS => $lms[] = (int) $course->getKey(),
                default => null,
            };
        }

        if ($f->schedule) {
            $relation = $f->schedule->enrollments();
            $parts[] = $relation->getQuery()->toBase()
                ->selectRaw('cast(? as integer) as course_id', [(int) $f->schedule->course_id])
                ->addSelect($relation->getRelated()->qualifyColumn('user_id'));
        }

        if ($tms) {
            $schedule = new Schedule;
            $relation = $schedule->enrollments();
            $auth = $relation->getRelated()->getTable();
            $table = $schedule->getTable();
            $query = DB::table($auth)
                ->join($table, $relation->getQualifiedParentKeyName(), '=', $relation->getQualifiedForeignKeyName())
                ->select(["$table.course_id", "$auth.user_id"])
                ->whereIn("$table.course_id", $tms);
            $parts[] = $this->options->constrainScheduleState($query, ReportOptions::SCHEDULES_OPEN, $table);
        }

        if ($lms) {
            $log = (new LogStartcourse)->getTable();
            $query = DB::table($log)
                ->select(["$log.course_id", "$log.user_id"])
                ->where("$log.active", 'y')
                ->whereIn("$log.course_id", $lms);
            // Yii ตั้งใจนับเฉพาะผู้ที่ยังไม่หมดอายุ แต่เงื่อนไขเดิมไม่เคยทำงาน — เปิดได้ที่ config (RP-22)
            if (config('report.overview.lms_current_only', false) && in_array('end_date', $this->options->columns($log), true)) {
                $today = $this->options->today();
                $query->where(fn ($q) => $q->whereNull("$log.end_date")->orWhereDate("$log.end_date", '>=', $today));
            }
            $parts[] = $query;
        }

        if (! $parts) {
            return DB::query()->selectRaw('null::integer as course_id, null::integer as user_id')->whereRaw('1 = 0');
        }

        $union = array_shift($parts);
        foreach ($parts as $part) {
            $union->union($part);   // UNION = ตัดคนซ้ำ (ลงทะเบียนหลาย schedule)
        }

        $users = $this->learners->users();

        return DB::query()
            ->fromSub($union, 'm')
            ->select(['m.course_id', 'm.user_id'])
            ->whereNotNull('m.user_id')
            ->whereIn('m.user_id', $this->learners->base($f)->select("$users.id"));
    }

    /** user_id ของผู้ลงทะเบียน (ใช้กับ whereIn) */
    public function memberIds(Builder $members): Builder
    {
        return DB::query()->fromSub($members, 'mm')->select('mm.user_id');
    }

    /**
     * RP-23 สถานะรายบทเรียนของผู้ลงทะเบียน: 1 แถวต่อ (หลักสูตร, ผู้เรียน, บทเรียน) ที่มีแถวการเรียน
     * r = 2 ผ่าน, 1 กำลังเรียน, 0 มีแถวแต่ยังไม่เริ่ม (lesson_status ว่าง) — แบบเดียวกับ LearnStatus (RP-07)
     *
     * @param  list<int>  $lessonIds
     */
    public function cells(Builder $members, ReportFilters $f, array $lessonIds): Builder
    {
        $learn = (new Learn)->getTable();
        $lesson = (new Lesson)->getTable();
        $status = DB::getQueryGrammar()->wrap("$learn.lesson_status");

        $query = DB::table($learn)
            ->join($lesson, "$lesson.id", '=', "$learn.lesson_id")
            ->joinSub($members, 'm', function ($join) use ($learn, $lesson) {
                $join->on('m.user_id', '=', "$learn.user_id")->on('m.course_id', '=', "$lesson.course_id");
            })
            ->select(['m.course_id', "$learn.user_id", "$learn.lesson_id"])
            ->selectRaw("max(case when $status = 'pass' then 2 when $status = 'learning' then 1 else 0 end) as r")
            ->where("$learn.lesson_active", 'y')
            ->whereIn("$learn.lesson_id", $lessonIds)
            ->groupBy('m.course_id', "$learn.user_id", "$learn.lesson_id");

        return $this->learners->applyWindow($query, "$learn.create_date", $f);
    }

    /**
     * RP-24 ผลสอบวัดผลหลักสูตร (tbl_coursescore active = y) ของผู้ลงทะเบียน: 1 แถวต่อ (หลักสูตร, ผู้เรียน)
     * ok = 1 ถ้ามีครั้งที่สอบผ่าน (แบบ Yii: สอบผ่านครั้งไหนก็ได้ = ผ่าน)
     */
    public function courseTests(Builder $members, ReportFilters $f): Builder
    {
        $cs = (new Coursescore)->getTable();
        $past = DB::getQueryGrammar()->wrap("$cs.score_past");

        $query = DB::table($cs)
            ->joinSub($members, 'm', function ($join) use ($cs) {
                $join->on('m.user_id', '=', "$cs.user_id")->on('m.course_id', '=', "$cs.course_id");
            })
            ->select(['m.course_id', "$cs.user_id"])
            ->selectRaw("max(case when $past = 'y' then 1 else 0 end) as ok")
            ->where("$cs.active", 'y')
            ->groupBy('m.course_id', "$cs.user_id");

        return $this->learners->applyWindow($query, "$cs.create_date", $f);
    }

    /**
     * RP-24 ผลสอบหลังเรียนรายบทเรียน (tbl_score type = post, active = y): 1 แถวต่อ (บทเรียน, ผู้เรียน)
     *
     * @param  list<int>  $lessonIds
     */
    public function lessonTests(Builder $members, ReportFilters $f, array $lessonIds): Builder
    {
        $score = (new Score)->getTable();
        $lesson = (new Lesson)->getTable();
        $past = DB::getQueryGrammar()->wrap("$score.score_past");

        $query = DB::table($score)
            ->join($lesson, "$lesson.id", '=', "$score.lesson_id")
            ->joinSub($members, 'm', function ($join) use ($score, $lesson) {
                $join->on('m.user_id', '=', "$score.user_id")->on('m.course_id', '=', "$lesson.course_id");
            })
            ->select(["$score.lesson_id", "$score.user_id"])
            ->selectRaw("max(case when $past = 'y' then 1 else 0 end) as ok")
            ->where("$score.type", 'post')
            ->where("$score.active", 'y')
            ->whereIn("$score.lesson_id", $lessonIds)
            ->groupBy("$score.lesson_id", "$score.user_id");

        return $this->learners->applyWindow($query, "$score.create_date", $f);
    }

    /**
     * RP-21 ตารางภาพรวม จัดกลุ่มตามหมวดหลักสูตร
     *
     * @return array{groups: list<array{title: string, courses: list<array>}>, courses: int, sources: list<string>}
     */
    public function build(ReportFilters $f): array
    {
        $courses = $this->courses($f);
        $lessons = $this->lessons($courses);
        $lessonIds = $lessons->map(fn ($l) => (int) $l->id)->all();
        $lessonsByCourse = $lessons->groupBy('course_id');
        $g = DB::getQueryGrammar();

        $members = $this->members($f, $courses);

        $registered = DB::query()->fromSub($members, 'mm')
            ->select('mm.course_id')
            ->selectRaw('count(distinct '.$g->wrap('mm.user_id').') as n')
            ->groupBy('mm.course_id')
            ->pluck('n', 'course_id');

        $cells = $this->cells($members, $f, $lessonIds);
        $r = $g->wrap('c.r');

        $lessonStats = DB::query()->fromSub($cells, 'c')
            ->select('c.lesson_id')
            ->selectRaw("sum(case when $r = 2 then 1 else 0 end) as passed")
            ->selectRaw("sum(case when $r = 1 then 1 else 0 end) as learning")
            ->groupBy('c.lesson_id')
            ->get()->keyBy('lesson_id');

        // ต่อผู้เรียน: ผ่านกี่บท (p) / เริ่มแล้วหรือยัง (top) → นับเป็นกลุ่มตามจำนวนบทที่ผ่าน
        $perUser = DB::query()->fromSub($cells, 'c')
            ->select(['c.course_id', 'c.user_id'])
            ->selectRaw("sum(case when $r = 2 then 1 else 0 end) as p")
            ->selectRaw("max($r) as top")
            ->groupBy('c.course_id', 'c.user_id');
        $started = 'case when '.$g->wrap('pu.top').' >= 1 then 1 else 0 end';
        $histogram = DB::query()->fromSub($perUser, 'pu')
            ->select(['pu.course_id', 'pu.p'])
            ->selectRaw("$started as started")
            ->selectRaw('count(*) as n')
            ->groupBy('pu.course_id', 'pu.p')
            ->groupByRaw($started)
            ->get()->groupBy('course_id');

        $ok = $g->wrap('t.ok');
        $courseTests = DB::query()->fromSub($this->courseTests($members, $f), 't')
            ->select('t.course_id')
            ->selectRaw("sum($ok) as passed, sum(1 - $ok) as failed")
            ->groupBy('t.course_id')
            ->get()->keyBy('course_id');
        $lessonTests = DB::query()->fromSub($this->lessonTests($members, $f, $lessonIds), 't')
            ->select('t.lesson_id')
            ->selectRaw("sum($ok) as passed, sum(1 - $ok) as failed")
            ->groupBy('t.lesson_id')
            ->get()->keyBy('lesson_id');

        $rows = [];
        $sources = [];
        foreach ($courses as $course) {
            $id = (int) $course->getKey();
            $courseLessons = $lessonsByCourse->get($id, collect());
            $lessonCount = $courseLessons->count();
            $total = (int) ($registered[$id] ?? 0);

            $passed = 0;
            $learning = 0;
            foreach ($histogram->get($id, collect()) as $bucket) {
                $isPass = $lessonCount > 0 && (int) $bucket->p >= $lessonCount;
                if ($isPass) {
                    $passed += (int) $bucket->n;
                } elseif ((int) $bucket->started === 1) {
                    $learning += (int) $bucket->n;
                }
            }

            $source = $this->source($course, $f);
            $sources[$source] = $source;
            $rows[] = [
                'course' => $course,
                'source' => $source,
                'lessonCount' => $lessonCount,
                'stats' => $this->stats($total, $learning, $passed, $courseTests->get($id)),
                'lessons' => $courseLessons->map(function ($lesson) use ($total, $lessonStats, $lessonTests) {
                    $stat = $lessonStats->get($lesson->id);

                    return [
                        'lesson' => $lesson,
                        'stats' => $this->stats($total, (int) ($stat->learning ?? 0), (int) ($stat->passed ?? 0), $lessonTests->get($lesson->id)),
                    ];
                })->values()->all(),
            ];
        }

        return [
            'groups' => $this->groupByCategory($rows),
            'courses' => count($rows),
            'sources' => array_values($sources),
        ];
    }

    /**
     * RP-23 ตัวเลขของ 1 แถว
     *
     * @return array{registered: int, learning: int, passed: int, percent: ?float, not_started: int, not_complete: int, test_passed: int, test_failed: int}
     */
    private function stats(int $registered, int $learning, int $passed, ?object $tests): array
    {
        return [
            'registered' => $registered,
            'learning' => $learning,
            'passed' => $passed,
            'percent' => $registered > 0 ? round($passed * 100 / $registered, 2) : null,
            'not_started' => max(0, $registered - $passed - $learning),
            'not_complete' => max(0, $registered - $passed),
            'test_passed' => (int) ($tests->passed ?? 0),
            'test_failed' => (int) ($tests->failed ?? 0),
        ];
    }

    /** จัดกลุ่มตามหมวด (tbl_category) — ลำดับหมวดตามรหัสหมวด, หลักสูตรในหมวดตามลำดับเดิม */
    private function groupByCategory(array $rows): array
    {
        $category = new Category;
        $ids = collect($rows)->map(fn ($row) => $row['course']->cate_id)->filter()->unique()->values()->all();
        $titles = $ids
            ? Category::query()->whereIn($category->getKeyName(), $ids)->pluck('cate_title', $category->getKeyName())
            : collect();

        $groups = [];
        foreach ($rows as $row) {
            $key = $row['course']->cate_id !== null ? (int) $row['course']->cate_id : PHP_INT_MAX;
            $groups[$key] ??= [
                'title' => $titles[$key] ?? __('admin/report.overview.no_category'),
                'courses' => [],
            ];
            $groups[$key]['courses'][] = $row;
        }
        ksort($groups);

        return array_values($groups);
    }
}
