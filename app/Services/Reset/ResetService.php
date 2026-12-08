<?php

namespace App\Services\Reset;

use App\Models\Coursescore;
use App\Models\Learn;
use App\Models\LearnFile;
use App\Models\LogReset;
use App\Models\Passcours;
use App\Models\Score;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * งาน Reset จริง (แทน Yii ResetController::actionSaveResetLearn / actionSaveResetExam)
 *
 * ทุกครั้งทำใน transaction เดียว — ถ้าพังกลางทาง ข้อมูลไม่ถูกล้างครึ่ง ๆ กลาง ๆ
 * ไม่ส่งอีเมลแจ้งผู้เรียน (ตามที่ตกลงไว้) — บันทึกประวัติลง tbl_log_reset + laravel.log
 */
class ResetService
{
    /** ตารางพ่วงที่ตรวจแล้วว่ามี / ไม่มี (ต่อ request) */
    private array $tableExists = [];

    /**
     * Reset การเรียนรายบทเรียน (reset_type = 0)
     *
     * ต่อบทเรียนที่เลือก:
     *   1. บันทึก tbl_log_reset
     *   2. ลบ tbl_learn_file ของแถวเรียนนั้น + ปิด tbl_learn (lesson_active = 'n')
     *   3. ปิดผลสอบก่อน/หลังเรียน tbl_score ของบทเรียน (active = 'n')
     *   4. ปิดผลสอบวัดผลของรายวิชา tbl_coursescore (active = 'n') — ต้องสอบวัดผลใหม่
     *   5. ลบ tbl_passcours (สถานะผ่านรายวิชา), log_startcourse (active = 'y'), temp_course_quiz,
     *      คำตอบแบบสอบถามบทเรียน (q_quest_ans) และรายวิชา (q_quest_ans_course)
     *
     * @param  array<int, array{0:int,1:int}>  $lessons  [[course_id, lesson_id], ...]
     * @return int จำนวนบทเรียนที่ Reset
     */
    public function resetLearn(int $userId, array $lessons, string $description, int $adminId): int
    {
        $now = Carbon::now();

        DB::transaction(function () use ($userId, $lessons, $description, $adminId, $now) {
            $courses = [];

            foreach ($lessons as [$courseId, $lessonId]) {
                $this->writeLog($userId, $courseId, $lessonId, LogReset::TYPE_LEARN, $description, $adminId, $now);

                $learnIds = Learn::query()
                    ->where('user_id', $userId)
                    ->where('lesson_id', $lessonId)
                    ->where('course_id', $courseId)
                    ->pluck('learn_id')
                    ->all();

                if ($learnIds !== []) {
                    LearnFile::query()
                        ->whereIn('learn_id', $learnIds)
                        ->where('user_id_file', $userId)
                        ->delete();

                    Learn::query()->whereIn('learn_id', $learnIds)->update(['lesson_active' => 'n']);
                }

                // Yii ปิดผลสอบเฉพาะตอนมีแถวใน tbl_learn — บทเรียนที่มีแต่ผลสอบจึง Reset ไม่หมด; ตอนนี้ปิดเสมอ
                Score::query()
                    ->where('user_id', $userId)
                    ->where('lesson_id', $lessonId)
                    ->where('active', 'y')
                    ->update(['active' => 'n']);

                $this->deleteFromSide('quest_ans', ['user_id' => $userId, 'lesson_id' => $lessonId]);

                $courses[$courseId] = true;
            }

            // ส่วนของรายวิชา ทำครั้งเดียวต่อรายวิชา (Yii ทำซ้ำทุกบทเรียน ผลเหมือนกัน)
            foreach (array_keys($courses) as $courseId) {
                Coursescore::query()
                    ->where('course_id', $courseId)
                    ->where('user_id', $userId)
                    ->where('active', 'y')
                    ->update(['active' => 'n']);

                $this->deleteFromSide('quest_ans_course', ['user_id' => $userId, 'course_id' => $courseId]);
                $this->deletePasscours($userId, $courseId);
                $this->deleteFromSide('log_startcourse', ['course_id' => $courseId, 'user_id' => $userId, 'active' => 'y']);
                $this->deleteFromSide('temp_course_quiz', ['course_id' => $courseId, 'user_id' => $userId]);
            }
        });

        Log::info('admin.reset.learn', [
            'admin_id' => $adminId,
            'user_id' => $userId,
            'lessons' => array_map(fn ($pair) => implode(':', $pair), $lessons),
            'description' => $description,
        ]);

        return count($lessons);
    }

    /**
     * Reset การสอบวัดผลรายวิชา (reset_type = 1)
     *
     * ต่อรายวิชาที่เลือก:
     *   1. tbl_coursescore: ลบแถวที่ score_past ว่าง, แถวที่เหลือ (มี score_past) ปิดเป็น active = 'n'
     *   2. ลบ temp_course_quiz, tbl_passcours, log_startcourse (active = 'y')
     *   3. บันทึก tbl_log_reset
     *
     * @param  int[]  $courseIds
     * @return int จำนวนรายวิชาที่ Reset
     */
    public function resetExam(int $userId, array $courseIds, string $description, int $adminId): int
    {
        $now = Carbon::now();

        DB::transaction(function () use ($userId, $courseIds, $description, $adminId, $now) {
            foreach ($courseIds as $courseId) {
                Coursescore::query()
                    ->where('course_id', $courseId)
                    ->where('user_id', $userId)
                    ->update(['active' => 'n']);

                Coursescore::query()
                    ->where('course_id', $courseId)
                    ->where('user_id', $userId)
                    ->whereNull('score_past')
                    ->delete();

                $this->deleteFromSide('temp_course_quiz', ['course_id' => $courseId, 'user_id' => $userId]);
                $this->writeLog($userId, $courseId, null, LogReset::TYPE_EXAM, $description, $adminId, $now);
                $this->deletePasscours($userId, $courseId);
                $this->deleteFromSide('log_startcourse', ['course_id' => $courseId, 'user_id' => $userId, 'active' => 'y']);
            }
        });

        Log::info('admin.reset.exam', [
            'admin_id' => $adminId,
            'user_id' => $userId,
            'courses' => $courseIds,
            'description' => $description,
        ]);

        return count($courseIds);
    }

    // ---------------------------------------------------------------- helpers

    protected function writeLog(int $userId, int $courseId, ?int $lessonId, int $type, string $description, int $adminId, Carbon $now): void
    {
        // insert ตรง ๆ (ไม่ใช้ save()) — PostgreSQL ไม่ต้องคืนค่า PK จึงไม่ต้องรู้ชื่อคอลัมน์ id ของตาราง
        LogReset::query()->insert([
            'user_id' => $userId,
            'course_id' => $courseId,
            'lesson_id' => $lessonId,
            'reset_description' => $description,
            'reset_date' => $now,
            'reset_by' => $adminId,
            'reset_type' => $type,
        ]);
    }

    protected function deletePasscours(int $userId, int $courseId): void
    {
        Passcours::query()
            ->where('passcours_cours', $courseId)
            ->where('passcours_user', $userId)
            ->delete();
    }

    /** ลบจากตารางพ่วงใน config/reset.php → side_tables (ข้ามถ้าไม่ได้ตั้งหรือไม่มีตาราง) */
    protected function deleteFromSide(string $key, array $where): void
    {
        $table = config("reset.side_tables.$key");
        if (! $table || ! $this->hasTable($table)) {
            return;
        }

        DB::table($table)->where($where)->delete();
    }

    protected function hasTable(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExists)) {
            $this->tableExists[$table] = Schema::hasTable($table);

            if (! $this->tableExists[$table]) {
                Log::warning('admin.reset.table-missing', [
                    'table' => DB::getTablePrefix().$table,
                    'hint' => 'แก้ชื่อหรือปิดใน config/reset.php → side_tables',
                ]);
            }
        }

        return $this->tableExists[$table];
    }
}
