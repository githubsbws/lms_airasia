<?php

namespace App\Services\Report;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * ตาราง ผู้เรียน × (หลักสูตร หรือ บทเรียน) ของรายงานผู้เรียน 3 แบบ
 * ใช้ render ทั้งหน้าจอ / Excel / PDF ด้วย partial เดียวกัน (_matrix-table)
 */
class LearnerMatrix
{
    /**
     * @param  LengthAwarePaginator|Collection  $rows  แถวผู้เรียน (id, employee_id, firstname, lastname, email, username)
     * @param  list<array{title: string, badge: ?string, columns: list<array{key: int, title: string}>}>  $groups  หัวคอลัมน์แบบ 2 ชั้น
     * @param  array<int, array<int, array{status: string, date: ?string}>>  $cells  [user_id][column key]
     * @param  bool  $showPassDate  มีคอลัมน์ "วันที่ผ่านหลักสูตร" (เลือกหลักสูตรเดียวในรายงานตามรายหลักสูตร)
     */
    public function __construct(
        public readonly LengthAwarePaginator|Collection $rows,
        public readonly array $groups,
        public readonly array $cells,
        public readonly bool $showPassDate,
        public readonly int $firstNumber,
    ) {}

    public function columnCount(): int
    {
        return array_sum(array_map(fn ($g) => count($g['columns']), $this->groups));
    }

    public function total(): int
    {
        return $this->rows instanceof LengthAwarePaginator ? $this->rows->total() : $this->rows->count();
    }

    public function cell(int|string $userId, int $key): ?array
    {
        return $this->cells[(int) $userId][$key] ?? null;
    }

    /** ใช้ตอน render: วันที่ผ่านของคอลัมน์แรก */
    public function passDate(int|string $userId): ?string
    {
        $first = $this->groups[0]['columns'][0]['key'] ?? null;

        return $first === null ? null : ($this->cells[(int) $userId][$first]['date'] ?? null);
    }
}
