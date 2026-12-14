<?php

namespace App\Services\Member;

use App\Models\Profile;
use App\Models\Users;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * ชื่อตาราง + คอลัมน์ที่มีจริงในฐานข้อมูล (MB-22)
 *
 * - users / profiles อ่านชื่อจากโมเดลของโปรเจกต์ (แก้ชื่อที่โมเดลที่เดียว)
 * - ตารางอ้างอิงอ่านจาก config/member.php → lookups
 * - ตอนเขียนข้อมูลส่งเฉพาะคอลัมน์ที่ตารางมีจริง (คอลัมน์ไหนไม่มีก็ข้าม ไม่ error)
 */
class MemberSchema
{
    /** @var array<string, array<int, string>> */
    private array $columns = [];

    /** @var array<string, bool> */
    private array $tables = [];

    public function users(): string
    {
        return (new Users)->getTable();
    }

    public function profiles(): string
    {
        return (new Profile)->getTable();
    }

    /** คอลัมน์วันที่สมัครของ users: db_airasia = created_at (Yii เรียก create_at) */
    public function createdColumn(): string
    {
        return $this->hasColumn($this->users(), 'created_at') ? 'created_at' : 'create_at';
    }

    /** @return array<int, string> */
    public function columns(string $table): array
    {
        return $this->columns[$table] ??= $this->hasTable($table) ? Schema::getColumnListing($table) : [];
    }

    public function hasTable(string $table): bool
    {
        return $this->tables[$table] ??= Schema::hasTable($table);
    }

    public function hasColumn(string $table, string $column): bool
    {
        return in_array($column, $this->columns($table), true);
    }

    /**
     * ตัดคอลัมน์ที่ตารางไม่มีออก
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function only(string $table, array $data): array
    {
        return array_intersect_key($data, array_flip($this->columns($table)));
    }

    /**
     * ค่าตั้งของตารางอ้างอิง (title / division / department / station) — ไม่มีตาราง = null
     *
     * @return array{table: string, key: string, label: string}|null
     */
    public function lookup(string $kind): ?array
    {
        $config = config("member.lookups.{$kind}");

        if (! is_array($config) || empty($config['table']) || ! $this->hasTable($config['table'])) {
            return null;
        }

        if (! $this->hasColumn($config['table'], $config['key']) || ! $this->hasColumn($config['table'], $config['label'])) {
            return null;
        }

        return $config;
    }

    /** ผู้ใช้ที่ยังไม่ถูกลบ: del_status ≠ 1 (ไม่มีคอลัมน์ = ทุกคน) — $alias null = คิวรีบนตาราง users ตรง ๆ ไม่มี alias */
    public function whereNotDeleted(Builder $query, ?string $alias = 'u'): Builder
    {
        if ($this->hasColumn($this->users(), 'del_status')) {
            $column = $alias === null ? 'del_status' : "{$alias}.del_status";
            $query->where(fn (Builder $q) => $q->whereNull($column)->orWhere($column, '<>', 1));
        }

        return $query;
    }

    /** แถวในตารางอ้างอิงที่ยังใช้งาน: active ≠ n / 0 และ lang_id = 1 (ถ้ามีคอลัมน์) */
    public function whereLookupActive(Builder $query, string $table): Builder
    {
        if ($this->hasColumn($table, 'active')) {
            // cast เป็น text: คอลัมน์ active บางตารางเป็น y/n บางตารางเป็น 0/1
            $query->where(fn (Builder $q) => $q->whereNull('active')->orWhereRaw("cast(active as text) not in ('n', '0')"));
        }

        if ($this->hasColumn($table, 'lang_id')) {
            $query->where('lang_id', 1);
        }

        return $query;
    }
}
