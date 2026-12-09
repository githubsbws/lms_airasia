<?php

namespace App\Services\Report;

use App\Models\CourseOnline;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Builder;

/**
 * หลักสูตร / บทเรียนที่แอดมินดูรายงานได้ (RP-19)
 *
 * ทุกรายงานดึงรายการหลักสูตร / บทเรียนผ่านคลาสนี้ — ถ้าจะจำกัดสิทธิ์
 * (Yii เดิม: แอดมินที่ไม่มีสิทธิ์ดูรายงานทั้งหมดเห็นเฉพาะหลักสูตรที่ตัวเองสร้าง)
 * ให้แก้ที่ courses() ที่เดียว
 */
class ReportScope
{
    /** หลักสูตรที่เปิดใช้ (active = y, ไม่ใช่แถวภาษาอื่นที่ค้างจาก Yii) */
    public function courses(): Builder
    {
        return CourseOnline::query()->active()->roots();
    }

    /** บทเรียนที่เปิดใช้ ในหลักสูตรที่ดูได้ */
    public function lessons(): Builder
    {
        $course = new CourseOnline;

        return Lesson::query()
            ->active()
            ->roots()
            ->whereIn('course_id', $this->courses()->select($course->qualifyColumn($course->getKeyName())));
    }

    /** บทเรียนของหลักสูตรเดียว เรียงตามลำดับบทเรียน */
    public function lessonsOf(CourseOnline $course): Builder
    {
        return Lesson::query()
            ->active()
            ->roots()
            ->where('course_id', $course->getKey())
            ->orderByRaw('lesson_no is null')
            ->orderBy('lesson_no')
            ->orderBy('id');
    }
}
