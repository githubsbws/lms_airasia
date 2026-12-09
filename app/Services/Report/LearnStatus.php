<?php

namespace App\Services\Report;

use App\Models\Learn;
use Illuminate\Support\Facades\DB;

/**
 * สถานะการเรียนรายบทเรียน (RP-07) และรายหลักสูตร (RP-04)
 *
 * รายบทเรียน: ดูแถว tbl_learn ที่ lesson_active = y ของผู้เรียน + บทเรียน (ในช่วงวันที่ของตัวกรอง)
 *   มีแถว pass → ผ่าน, มีแถว learning → กำลังเรียน, อย่างอื่น (ไม่มีแถว / lesson_status ว่าง) → ยังไม่เรียน
 * รายหลักสูตร: ผ่านครบทุกบทเรียนที่เปิดใช้ → ผ่าน, เริ่มเรียนอย่างน้อย 1 บท → กำลังเรียน, ไม่งั้น → ยังไม่เรียน
 */
class LearnStatus
{
    public const PASS = 'pass';
    public const LEARNING = 'learning';
    public const NOT_STARTED = 'not_started';

    public function __construct(private LearnerQuery $learners) {}

    /**
     * @param  list<int>  $userIds
     * @param  mixed  $lessonIds  array หรือ subquery ที่ select id บทเรียน
     * @return array<int, array<int, array{status: string, date: ?string}>>  [user_id][lesson_id]
     */
    public function lessonCells(array $userIds, mixed $lessonIds, ReportFilters $f): array
    {
        if (! $userIds) {
            return [];
        }

        $learn = (new Learn)->getTable();
        $query = DB::table($learn)
            ->select(["$learn.user_id", "$learn.lesson_id"])
            ->selectRaw("max(case when lesson_status = 'pass' then 2 when lesson_status = 'learning' then 1 else 0 end) as rank")
            ->selectRaw("max(case when lesson_status = 'pass' then learn_date end) as pass_date")
            ->where("$learn.lesson_active", 'y')
            ->whereIn("$learn.user_id", $userIds)
            ->whereIn("$learn.lesson_id", $lessonIds)
            ->groupBy("$learn.user_id", "$learn.lesson_id");

        $this->learners->applyWindow($query, "$learn.create_date", $f);

        $cells = [];
        foreach ($query->get() as $row) {
            $status = match ((int) $row->rank) {
                2 => self::PASS,
                1 => self::LEARNING,
                default => self::NOT_STARTED,
            };
            $cells[(int) $row->user_id][(int) $row->lesson_id] = [
                'status' => $status,
                'date' => $status === self::PASS ? $row->pass_date : null,
            ];
        }

        return $cells;
    }

    /**
     * รวมสถานะรายบทเรียนเป็นรายหลักสูตร
     *
     * @param  array<int, array<int, array>>  $lessonCells  ผลจาก lessonCells()
     * @param  array<int, list<int>>  $lessonsByCourse  [course_id] => id บทเรียนที่เปิดใช้
     * @return array<int, array<int, array{status: string, date: ?string, passed: int, total: int}>>  [user_id][course_id]
     */
    public function courseCells(array $lessonCells, array $lessonsByCourse): array
    {
        $cells = [];
        foreach ($lessonCells as $userId => $byLesson) {
            foreach ($lessonsByCourse as $courseId => $lessonIds) {
                $passed = 0;
                $started = false;
                $date = null;
                foreach ($lessonIds as $lessonId) {
                    $cell = $byLesson[$lessonId] ?? null;
                    if (! $cell || $cell['status'] === self::NOT_STARTED) {
                        continue;
                    }
                    $started = true;
                    if ($cell['status'] === self::PASS) {
                        $passed++;
                        if ($cell['date'] !== null && ($date === null || $cell['date'] > $date)) {
                            $date = $cell['date'];
                        }
                    }
                }
                if (! $started) {
                    continue;
                }
                $total = count($lessonIds);
                $isPass = $total > 0 && $passed >= $total;
                $cells[$userId][$courseId] = [
                    'status' => $isPass ? self::PASS : self::LEARNING,
                    'date' => $isPass ? $date : null,
                    'passed' => $passed,
                    'total' => $total,
                ];
            }
        }

        return $cells;
    }
}
