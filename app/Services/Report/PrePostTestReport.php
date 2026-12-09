<?php

namespace App\Services\Report;

use App\Models\Coursegrouptesting;
use App\Models\Coursequestion;
use App\Models\Coursescore;
use App\Models\Manage;
use App\Models\Score;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานผลการสอบก่อนเรียนและหลังเรียน (Yii: report/BeforAndAfter) — RP-08, RP-09, RP-10
 */
class PrePostTestReport
{
    public function __construct(
        private ReportScope $scope,
        private LearnerQuery $learners,
    ) {}

    /**
     * @return array{
     *   rows: \Illuminate\Pagination\LengthAwarePaginator|Collection,
     *   lessons: Collection, attempts: int, firstNumber: int, source: string,
     *   pre: array, post: array, exams: array, hasPre: array, hasPost: array, hasCourseExam: bool
     * }
     */
    public function build(ReportFilters $f, string $mode, ?int $part = null): array
    {
        $course = $f->course;
        $lessons = $this->scope->lessonsOf($course)->get(['id', 'course_id', 'title', 'lesson_no']);
        $lessonIds = $lessons->map(fn ($l) => (int) $l->id)->all();
        $users = $this->learners->users();

        // RP-08 ใครอยู่ในรายงาน
        $query = $this->learners->base($f);   // เลือก schedule แล้ว base() จำกัดเฉพาะผู้ลงทะเบียน schedule ให้แล้ว
        if ($f->schedule) {
            $source = 'schedule';
        } elseif ($course->isTms()) {
            $source = 'tms';
            $query->whereIn("$users.id", $this->learners->courseMembers($course));
        } else {
            $source = 'lms';
            $query->whereIn("$users.id", $this->learners->courseStarters($course));
        }

        $rows = $this->learners->fetch($query, $mode, $f->perPage, $part);

        $pre = $post = $exams = [];
        foreach ($this->learners->idChunks($rows) as $ids) {
            if ($lessonIds) {
                $pre += $this->lessonScores($ids, $lessonIds, 'pre', true, $f);
                $post += $this->lessonScores($ids, $lessonIds, 'post', false, $f);
            }
            $exams += $this->courseScores($ids, (int) $course->getKey(), $f);
        }

        [$hasPre, $hasPost] = $this->configuredTests($lessonIds);

        return [
            'rows' => $rows,
            'lessons' => $lessons,
            'attempts' => max(0, min(20, (int) $course->cate_amount)),
            'firstNumber' => $this->learners->firstNumber($rows, $mode, $part),
            'source' => $source,
            'pre' => $pre,
            'post' => $post,
            'exams' => $exams,
            'hasPre' => $hasPre,
            'hasPost' => $hasPost,
            'hasCourseExam' => $this->hasCourseExam((int) $course->getKey()),
        ];
    }

    /**
     * RP-09 คะแนนสอบบทเรียน 1 ครั้งต่อผู้เรียน + บทเรียน (เฉพาะ active = y)
     * ก่อนเรียน = ครั้งแรก, หลังเรียน = ครั้งล่าสุด
     *
     * @return array<int, array<int, array>>  [user_id][lesson_id]
     */
    private function lessonScores(array $userIds, array $lessonIds, string $type, bool $first, ReportFilters $f): array
    {
        $table = (new Score)->getTable();
        $query = DB::table($table)
            ->select(['user_id', 'lesson_id', 'score_number', 'score_total', 'score_past', 'create_date'])
            ->distinct(['user_id', 'lesson_id'])   // PostgreSQL: DISTINCT ON
            ->where('type', $type)
            ->where('active', 'y')
            ->whereIn('user_id', $userIds)
            ->whereIn('lesson_id', $lessonIds)
            ->orderBy('user_id')
            ->orderBy('lesson_id')
            ->orderBy('score_id', $first ? 'asc' : 'desc');

        $this->learners->applyWindow($query, "$table.create_date", $f);

        $scores = [];
        foreach ($query->get() as $row) {
            $scores[(int) $row->user_id][(int) $row->lesson_id] = self::score($row);
        }

        return $scores;
    }

    /**
     * RP-10 คะแนนสอบวัดผลของหลักสูตร (active = y) เรียงครั้งแรก → ล่าสุด
     *
     * @return array<int, list<array>>  [user_id] => ครั้งที่ 1..n
     */
    private function courseScores(array $userIds, int $courseId, ReportFilters $f): array
    {
        $table = (new Coursescore)->getTable();
        $query = DB::table($table)
            ->select(['user_id', 'score_number', 'score_total', 'score_past', 'create_date'])
            ->where('course_id', $courseId)
            ->where('active', 'y')
            ->whereIn('user_id', $userIds)
            ->orderBy('user_id')
            ->orderBy('score_id');

        $this->learners->applyWindow($query, "$table.create_date", $f);

        $scores = [];
        foreach ($query->get() as $row) {
            $scores[(int) $row->user_id][] = self::score($row);
        }

        return $scores;
    }

    /** บทเรียนไหนตั้งข้อสอบก่อน / หลังเรียนไว้ (tbl_manage active = y) — ใช้แยก "ยังไม่ได้สอบ" กับ "-" */
    private function configuredTests(array $lessonIds): array
    {
        $pre = $post = [];
        if ($lessonIds) {
            $rows = Manage::query()->toBase()
                ->select(['id', 'type'])
                ->whereIn('id', $lessonIds)
                ->whereIn('type', ['pre', 'post'])
                ->where('active', 'y')
                ->get();
            foreach ($rows as $row) {
                $row->type === 'pre' ? $pre[(int) $row->id] = true : $post[(int) $row->id] = true;
            }
        }

        return [$pre, $post];
    }

    /** หลักสูตรมีข้อสอบวัดผล = มีข้อสอบ active ในชุดข้อสอบหลักสูตร (tbl_coursegrouptesting) ที่ active */
    private function hasCourseExam(int $courseId): bool
    {
        $group = new Coursegrouptesting;

        return Coursequestion::query()
            ->where('active', 'y')
            ->whereIn('group_id', Coursegrouptesting::query()
                ->where('course_id', $courseId)
                ->where('active', 'y')
                ->select($group->qualifyColumn($group->getKeyName())))
            ->exists();
    }

    private static function score(object $row): array
    {
        $number = (float) $row->score_number;
        $total = (float) $row->score_total;

        return [
            'number' => self::num($row->score_number),
            'total' => self::num($row->score_total),
            'percent' => $total > 0 ? round($number / $total * 100, 2) : null,
            'passed' => $row->score_past === 'y',
            'date' => $row->create_date,
        ];
    }

    private static function num(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0';
        }
        $float = (float) $value;

        return $float == floor($float) ? (string) (int) $float : rtrim(rtrim(number_format($float, 2, '.', ''), '0'), '.');
    }
}
