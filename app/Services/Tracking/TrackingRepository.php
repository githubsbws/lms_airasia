<?php

namespace App\Services\Tracking;

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * ดึงข้อมูลของระบบติดตามผู้เรียน (อ่านอย่างเดียว) — ส่ง SQL จาก TrackingSql ไปรัน
 */
final class TrackingRepository
{
    public function __construct(private readonly TrackingSchema $schema) {}

    /** ตาราง / คอลัมน์ที่ตรวจแล้วของคำขอนี้ (ใช้ตัวเดียวกันทั้งหน้า — ไม่ตรวจซ้ำ) */
    public function schema(): TrackingSchema
    {
        return $this->schema;
    }

    /** TR-02, TR-03 รายการ ผู้เรียน × หลักสูตร แบ่งหน้า (ขอหน้าเกินหน้าสุดท้าย = หน้าสุดท้าย) */
    public function paginate(TrackingFilters $filters, string $path): LengthAwarePaginator
    {
        [$total, $items] = $this->page($filters, $filters->page);
        $lastPage = max(1, (int) ceil($total / $filters->perPage));
        $page = $filters->page;

        if ($page > $lastPage) {
            $page = $lastPage;
            [$total, $items] = $this->page($filters, $page);
        }

        return new LengthAwarePaginator($items, $total, $filters->perPage, $page, [
            'path' => $path,
            'query' => $filters->toQuery(),
            'pageName' => 'page',
        ]);
    }

    /** TR-05…TR-08 รายละเอียด 1 คน × 1 หลักสูตร; ไม่พบผู้ใช้ (หรือถูกลบ) / หลักสูตร (หรือปิด) = null */
    public function detail(int $userId, int $courseId): ?array
    {
        $sql = $this->schema->sql();

        $user = $this->one($sql->user($userId));
        $course = $user ? $this->one($sql->course($courseId)) : null;

        if (! $user || ! $course) {
            return null;
        }

        $examQuery = $sql->courseExam($courseId);
        $startQuery = $sql->courseStarted($userId, $courseId);
        $builder = new TrackingDetail(
            (array) config('tracking.pass_values', ['y']),
            config('tracking.learn_date_timezone'),
            (string) config('tracking.local_timezone', 'Asia/Bangkok'),
        );

        $data = $builder->build([
            'course' => $course,
            'lessons' => $this->all($sql->lessons($courseId)) ?? [],
            'learn' => $this->all($sql->learnRows($userId, $courseId)),
            'scores' => $this->all($sql->scoreRows($userId, $courseId)),
            'manage' => $this->all($sql->manageRows($courseId)),
            'course_scores' => $this->all($sql->courseScores($userId, $courseId)),
            'course_exam' => $examQuery === null ? null : $this->one($examQuery) !== null,
            'schedules' => $this->all($sql->schedules($userId, $courseId)),
            'course_started' => $startQuery === null ? null : ($this->one($startQuery)['start_date'] ?? null),
        ]);

        return [
            'user' => $user,
            'course' => $course,
            'is_tms' => $course['cate_id'] !== null && (string) $course['cate_id'] === $this->schema->tmsCategory(),
            ...$data,
        ];
    }

    /** @return array{0: int, 1: list<object>} [จำนวนทั้งหมด, แถวของหน้า] */
    private function page(TrackingFilters $filters, int $page): array
    {
        [$sql, $bindings] = $this->schema->sql()->listPage($filters->terms, $filters->perPage, ($page - 1) * $filters->perPage);
        $rows = $this->schema->connection()->select($sql, $bindings);
        $total = (int) ($rows[0]->total_rows ?? 0);

        return [$total, array_values(array_filter($rows, fn ($row) => $row->user_id !== null))];
    }

    /** @return list<array<string, mixed>>|null */
    private function all(?array $query): ?array
    {
        if ($query === null) {
            return null;
        }

        return array_map(
            fn ($row) => (array) $row,
            $this->schema->connection()->select($query[0], $query[1]),
        );
    }

    private function one(?array $query): ?array
    {
        if ($query === null) {
            return null;
        }

        $row = $this->schema->connection()->selectOne($query[0], $query[1]);

        return $row === null ? null : (array) $row;
    }
}
