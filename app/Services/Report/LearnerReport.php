<?php

namespace App\Services\Report;

use App\Models\CourseOnline;
use App\Models\Lesson;
use Illuminate\Support\Collection;

/**
 * รายงานผู้เรียน 3 แบบ (RP-03, RP-05, RP-06)
 */
class LearnerReport
{
    public function __construct(
        private ReportScope $scope,
        private LearnerQuery $learners,
        private LearnStatus $status,
    ) {}

    /**
     * รายงานผู้เรียนตามรายหลักสูตร (Yii: report/ByCourse) — ผู้เรียน × หลักสูตร
     * เลือกหลักสูตร = เฉพาะหลักสูตรนั้น + คอลัมน์วันที่ผ่านหลักสูตร, ไม่เลือก = ทุกหลักสูตร
     */
    public function byCourse(ReportFilters $f, string $mode, ?int $part = null): LearnerMatrix
    {
        $courseModel = new CourseOnline;
        $courses = $f->course
            ? collect([$f->course])
            : $this->scope->courses()->orderBy('sortOrder')->orderBy($courseModel->getKeyName())->get();

        $courseIds = $courses->map(fn (CourseOnline $c) => (int) $c->getKey())->all();
        $lessonQuery = fn () => $this->scope->lessons()->whereIn('course_id', $courseIds)->select('id');

        $lessonsByCourse = array_fill_keys($courseIds, []);
        foreach ($this->scope->lessons()->whereIn('course_id', $courseIds)->get(['id', 'course_id']) as $lesson) {
            $lessonsByCourse[(int) $lesson->course_id][] = (int) $lesson->id;
        }

        $query = $this->learners->base($f);
        if ($f->learners === ReportFilters::LEARNERS_STARTED) {
            $query->whereIn($this->learners->users().'.id', $this->learners->startedIn($lessonQuery(), $f));
        }
        $rows = $this->learners->fetch($query, $mode, $f->perPage, $part);

        $cells = [];
        foreach ($this->learners->idChunks($rows) as $ids) {
            $lessonCells = $this->status->lessonCells($ids, $lessonQuery(), $f);
            $cells += $this->status->courseCells($lessonCells, $lessonsByCourse);
        }

        $groups = [[
            'title' => __('admin/report.table.courses'),
            'badge' => null,
            'columns' => $courses->map(fn (CourseOnline $c) => [
                'key' => (int) $c->getKey(),
                'title' => (string) $c->course_title,
                'badge' => $c->isTms() ? 'TMS' : 'LMS',
            ])->all(),
        ]];

        return new LearnerMatrix($rows, $groups, $cells, $f->course !== null, $this->learners->firstNumber($rows, $mode, $part));
    }

    /**
     * รายงานผู้เรียนตามหัวข้อวิชา (Yii: report/ByLesson) — ผู้เรียน × บทเรียนที่เลือก (ข้ามหลักสูตรได้)
     */
    public function byLesson(ReportFilters $f, string $mode, ?int $part = null): LearnerMatrix
    {
        $courses = CourseOnline::query()
            ->whereIn((new CourseOnline)->getKeyName(), $f->lessons->pluck('course_id')->unique()->all())
            ->orderBy('course_title')
            ->get();

        $groups = [];
        foreach ($courses as $course) {
            $lessons = $this->sortLessons($f->lessons->where('course_id', $course->getKey()));
            $groups[] = [
                'title' => (string) $course->course_title,
                'badge' => $course->isTms() ? 'TMS' : 'LMS',
                'columns' => $this->lessonColumns($lessons),
            ];
        }

        return $this->lessonMatrix($f, $groups, $mode, $part);
    }

    /**
     * รายงานผู้เรียนรายบุคคล (Yii: report/ByUser) — หลักสูตรเดียว: ผู้เรียน × บทเรียนในหลักสูตร
     * ไม่เลือกบทเรียน = ทุกบทเรียนในหลักสูตร
     */
    public function byUser(ReportFilters $f, string $mode, ?int $part = null): LearnerMatrix
    {
        $lessons = $f->lessons->isNotEmpty() ? $f->lessons : $this->scope->lessonsOf($f->course)->get();

        $groups = [[
            'title' => (string) $f->course->course_title,
            'badge' => $f->course->isTms() ? 'TMS' : 'LMS',
            'columns' => $this->lessonColumns($this->sortLessons($lessons)),
        ]];

        return $this->lessonMatrix($f, $groups, $mode, $part);
    }

    private function lessonMatrix(ReportFilters $f, array $groups, string $mode, ?int $part): LearnerMatrix
    {
        $lessonIds = [];
        foreach ($groups as $group) {
            foreach ($group['columns'] as $column) {
                $lessonIds[] = $column['key'];
            }
        }

        $query = $this->learners->base($f);
        if ($f->learners === ReportFilters::LEARNERS_STARTED) {
            $query->whereIn($this->learners->users().'.id', $this->learners->startedIn($lessonIds ?: [0], $f));
        }
        $rows = $this->learners->fetch($query, $mode, $f->perPage, $part);

        $cells = [];
        if ($lessonIds) {
            foreach ($this->learners->idChunks($rows) as $ids) {
                $cells += $this->status->lessonCells($ids, $lessonIds, $f);
            }
        }

        return new LearnerMatrix($rows, $groups, $cells, false, $this->learners->firstNumber($rows, $mode, $part));
    }

    private function sortLessons(Collection $lessons): Collection
    {
        return $lessons->sortBy([
            fn (Lesson $a, Lesson $b) => ($a->lesson_no === null) <=> ($b->lesson_no === null),
            fn (Lesson $a, Lesson $b) => (int) $a->lesson_no <=> (int) $b->lesson_no,
            fn (Lesson $a, Lesson $b) => (int) $a->id <=> (int) $b->id,
        ])->values();
    }

    private function lessonColumns(Collection $lessons): array
    {
        return $lessons->map(fn (Lesson $l) => [
            'key' => (int) $l->id,
            'title' => (string) $l->title,
            'badge' => null,
        ])->all();
    }
}
