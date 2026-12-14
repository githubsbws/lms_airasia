<?php

namespace App\Services\Member;

use Illuminate\Http\Request;

/**
 * ตัวกรองของตารางรายชื่อ (MB-07) — ค่าที่ผิดใน URL ตัดทิ้งเงียบ ๆ
 */
final class MemberFilters
{
    public function __construct(
        public readonly ?string $q = null,
        public readonly ?int $status = null,   // 1 เปิดใช้งาน / 0 ระงับ (ไม่ใช้กับหน้ารออนุมัติ)
        public readonly ?int $online = null,   // 1 ออนไลน์ / 0 ออฟไลน์
        public readonly int $perPage = 20,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';   // q[]=... ใน URL = ไม่ค้น (ไม่ error)
        $q = $q === '' ? null : mb_substr($q, 0, 100);

        $perPage = (int) $request->query('per_page', config('member.per_page', 20));
        if (! in_array($perPage, config('member.per_page_options', [10, 20, 50, 100]), true)) {
            $perPage = (int) config('member.per_page', 20);
        }

        return new self(
            q: $q,
            status: self::flag($request->query('status')),
            online: self::flag($request->query('online')),
            perPage: $perPage,
        );
    }

    private static function flag(mixed $value): ?int
    {
        return in_array($value, ['0', '1'], true) ? (int) $value : null;
    }

    public function active(): bool
    {
        return $this->q !== null || $this->status !== null || $this->online !== null;
    }

    /** @return array<string, string|int> สำหรับลิงก์ export / ปุ่มล้าง */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q,
            'status' => $this->status,
            'online' => $this->online,
            'per_page' => $this->perPage === (int) config('member.per_page', 20) ? null : $this->perPage,
        ], fn ($v) => $v !== null);
    }
}
