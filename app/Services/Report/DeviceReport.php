<?php

namespace App\Services\Report;

use App\Models\Platform;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * รายงานการเข้าใช้งานผ่านอุปกรณ์ต่าง ๆ (Yii: report/ByPlatform) — RP-11
 * นับจาก tbl_platform: จำนวนผู้ใช้ (ไม่ซ้ำ) และจำนวนครั้ง แยกตามอุปกรณ์ / เบราว์เซอร์
 */
class DeviceReport
{
    /** @return array{available: bool, devices: Collection, browsers: Collection} */
    public function build(): array
    {
        $table = (new Platform)->getTable();
        $columns = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        if (array_diff(['user_id', 'user_device', 'user_browser'], $columns) !== []) {
            return ['available' => false, 'devices' => collect(), 'browsers' => collect()];
        }

        return [
            'available' => true,
            'devices' => $this->countBy('user_device'),
            'browsers' => $this->countBy('user_browser'),
        ];
    }

    private function countBy(string $column): Collection
    {
        return Platform::query()->toBase()
            ->selectRaw("coalesce(nullif(trim($column), ''), '') as label")
            ->selectRaw('count(distinct user_id) as users')
            ->selectRaw('count(*) as hits')
            ->groupByRaw("coalesce(nullif(trim($column), ''), '')")
            ->orderByDesc('hits')
            ->orderBy('label')
            ->get()
            ->map(fn ($row) => (object) [
                'label' => (string) $row->label,
                'users' => (int) $row->users,
                'hits' => (int) $row->hits,
            ]);
    }
}
