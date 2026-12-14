<?php

namespace App\Services\Member;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * คิวรีกลางของระบบจัดการสมาชิก
 *
 * MB-01 รออนุมัติ / MB-05 สมาชิกทั่วไป / MB-06 ผู้ดูแลระบบ / MB-07 ตัวกรอง + ออนไลน์ / MB-09 รายละเอียด
 * ใช้ query builder บนชื่อตารางจาก MemberSchema (ไม่ผูกกับ fillable / relation ของโมเดล)
 * alias u = users, p = profiles — ส่วนที่เป็น raw SQL ต้องผ่าน col() เพราะ Laravel เติม prefix tbl_ ให้ alias ด้วย
 */
class MemberQuery
{
    public const PENDING = 'pending';
    public const GENERAL = 'general';
    public const ADMINS = 'admins';

    public const LISTS = [self::PENDING, self::GENERAL, self::ADMINS];

    public function __construct(private readonly MemberSchema $schema) {}

    /** ผู้ใช้ที่ยังไม่ถูกลบ + ชื่อจาก profiles */
    public function base(): Builder
    {
        $query = DB::table($this->schema->users().' as u')
            ->leftJoin($this->schema->profiles().' as p', 'p.user_id', '=', 'u.id')
            ->select([
                'u.id', 'u.username', 'u.email', 'u.status', 'u.superuser',
                'u.'.$this->schema->createdColumn().' as created_at', 'u.lastvisit_at', 'p.firstname', 'p.lastname',
            ]);

        foreach (['online_status', 'lastactivity', 'last_activity'] as $column) {
            if ($this->schema->hasColumn($this->schema->users(), $column)) {
                $query->addSelect("u.{$column}");
            }
        }

        return $this->schema->whereNotDeleted($query);
    }

    /** ตารางรายชื่อ 3 หน้า (MB-01, MB-05, MB-06) + ตัวกรอง (MB-07) */
    public function list(string $list, MemberFilters $filters): Builder
    {
        $query = $this->base();

        match ($list) {
            // Yii searchapprove(): status = 0 (รวมผู้ที่ถูกระงับด้วย — status 0 ใช้ทั้งสองความหมาย)
            self::PENDING => $query->where('u.status', 0),
            // Yii search(): ไม่ตั้ง supper_user_status = superuser 1
            self::ADMINS => $query->where('u.superuser', 1),
            // Yii search(): supper_user_status = true → superuser 0 (รวม null ด้วย จะได้ไม่หายจากทั้งสองหน้า)
            default => $query->where(fn (Builder $q) => $q->whereNull('u.superuser')->orWhere('u.superuser', '<>', 1)),
        };

        $this->applySearch($query, $filters->q);

        if ($list !== self::PENDING && $filters->status !== null) {
            $query->where('u.status', $filters->status);
        }

        if ($filters->online !== null && $this->tracksOnline()) {
            $this->applyOnline($query, $filters->online === 1);
        }

        return $list === self::PENDING
            ? $query->orderBy('u.'.$this->schema->createdColumn())->orderBy('u.id')   // รอนานสุดขึ้นก่อน (ลำดับเดียวกับ Yii)
            : $query->orderByDesc('u.id');                            // สมัครล่าสุดขึ้นก่อน
    }

    public function paginate(Builder $query, int $perPage): LengthAwarePaginator
    {
        return $query->paginate($perPage)->withQueryString();
    }

    /** ค้นชื่อ / นามสกุล / ชื่อเต็ม / อีเมล / username / เลขบัตร — ไม่สนตัวพิมพ์, % _ เป็นตัวอักษรธรรมดา */
    public function applySearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';
        $columns = ['u.email', 'u.username', 'p.firstname', 'p.lastname'];

        // เลขบัตรมีทั้งใน tbl_profiles และ tbl_users
        if ($this->schema->hasColumn($this->schema->profiles(), 'identification')) {
            $columns[] = 'p.identification';
        }
        if ($this->schema->hasColumn($this->schema->users(), 'identification')) {
            $columns[] = 'u.identification';
        }

        $query->where(function (Builder $q) use ($columns, $like) {
            foreach ($columns as $column) {
                $q->orWhereRaw('lower('.$this->col($column).') like ?', [$like]);
            }
            $q->orWhereRaw("lower(concat_ws(' ', ".$this->col('p.firstname').', '.$this->col('p.lastname').')) like ?', [$like]);
        });
    }

    /**
     * คอลัมน์เวลาใช้งานล่าสุดที่ตาราง users มี: lastactivity (unix time ของ Yii) และ / หรือ last_activity (timestamp)
     *
     * @return array<int, string>
     */
    private function activityColumns(): array
    {
        return array_values(array_filter(['lastactivity', 'last_activity'], fn ($c) => $this->schema->hasColumn($this->schema->users(), $c)));
    }

    /** มี online_status + คอลัมน์เวลาใช้งานล่าสุดไหม (ไม่มี = ซ่อนคอลัมน์ / ตัวกรองออนไลน์) */
    public function tracksOnline(): bool
    {
        return $this->schema->hasColumn($this->schema->users(), 'online_status') && $this->activityColumns() !== [];
    }

    /**
     * ออนไลน์ = online_status 1 และใช้งานล่าสุดไม่เกิน online_minutes นาที — ดูทั้ง lastactivity และ last_activity (ค่าไหนใหม่กว่าก็ได้)
     * (Yii User::chk_online แต่ไม่เขียนฐานข้อมูลตอนแสดงผล)
     */
    public function applyOnline(Builder $query, bool $online): void
    {
        $cutoff = fn (string $column) => $column === 'lastactivity' ? $this->onlineCutoff() : $this->onlineCutoffAt();

        if ($online) {
            $query->where('u.online_status', 1)->where(function (Builder $q) use ($cutoff) {
                foreach ($this->activityColumns() as $column) {
                    $q->orWhere("u.{$column}", '>=', $cutoff($column));
                }
            });

            return;
        }

        // ออฟไลน์ = ไม่ใช่ online_status 1 หรือทุกคอลัมน์เวลาเก่ากว่ากำหนด / ว่าง (เขียนตรง ๆ แทน NOT เพราะค่า NULL)
        $query->where(fn (Builder $q) => $q
            ->whereNull('u.online_status')
            ->orWhere('u.online_status', '<>', 1)
            ->orWhere(function (Builder $stale) use ($cutoff) {
                foreach ($this->activityColumns() as $column) {
                    $stale->where(fn (Builder $c) => $c->whereNull("u.{$column}")->orWhere("u.{$column}", '<', $cutoff($column)));
                }
            }));
    }

    public function isOnline(object $row): bool
    {
        if ((int) ($row->online_status ?? 0) !== 1) {
            return false;
        }

        if (is_numeric($row->lastactivity ?? null) && (int) $row->lastactivity >= $this->onlineCutoff()) {
            return true;
        }

        $at = MemberFormat::toDate($row->last_activity ?? null);

        return $at !== null && $at->getTimestamp() >= $this->onlineCutoff();
    }

    private function onlineCutoff(): int
    {
        return time() - max(1, (int) config('member.online_minutes', 30)) * 60;
    }

    private function onlineCutoffAt(): string
    {
        return date('Y-m-d H:i:s', $this->onlineCutoff());
    }

    /** ข้อมูลเต็มของสมาชิก 1 คน (ไม่รวมรหัสผ่าน) — ไม่พบ / ถูกลบ = null */
    public function find(int $id): ?object
    {
        $users = $this->schema->users();
        $profiles = $this->schema->profiles();

        $query = $this->base()->where('u.id', $id)->addSelect(['p.user_id as profile_user_id']);

        foreach (['type_register', 'division_id', 'department_id', 'station_id', 'repass_status'] as $column) {
            if ($this->schema->hasColumn($users, $column)) {
                $query->addSelect("u.{$column}");
            }
        }

        foreach (['title_id', 'type_iden', 'tel'] as $column) {
            if ($this->schema->hasColumn($profiles, $column)) {
                $query->addSelect("p.{$column}");
            }
        }

        // เลขบัตร: tbl_profiles ก่อน ว่างแล้วใช้ tbl_users.identification
        $sources = $this->identificationColumns();
        if ($sources !== []) {
            $parts = array_map(fn ($c) => 'nullif(trim('.$this->col($c).'::text), \'\')', $sources);
            $query->selectRaw('coalesce('.implode(', ', $parts).') as identification');
        }

        return $query->first();
    }

    /**
     * อีเมลนี้มีผู้ใช้ (ที่ยังไม่ถูกลบ) ใช้อยู่แล้วไหม — เทียบทั้ง email และ username ไม่สนตัวพิมพ์ ทุกสถานะ
     * (Yii checkEmail เช็กเฉพาะ status 1 → คนที่รออนุมัติถูกเพิ่มซ้ำได้)
     */
    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $value = mb_strtolower(trim($email));

        $query = DB::table($this->schema->users().' as u')
            ->where(fn (Builder $q) => $q
                ->whereRaw('lower('.$this->col('u.email').') = ?', [$value])
                ->orWhereRaw('lower('.$this->col('u.username').') = ?', [$value]));

        if ($exceptId !== null) {
            $query->where('u.id', '<>', $exceptId);
        }

        return $this->schema->whereNotDeleted($query)->exists();
    }

    /** คอลัมน์เลขบัตรที่มีจริง (db_airasia มีทั้ง tbl_profiles.identification และ tbl_users.identification) @return array<int, string> */
    private function identificationColumns(): array
    {
        $columns = [];
        if ($this->schema->hasColumn($this->schema->profiles(), 'identification')) {
            $columns[] = 'p.identification';
        }
        if ($this->schema->hasColumn($this->schema->users(), 'identification')) {
            $columns[] = 'u.identification';
        }

        return $columns;
    }

    /** เลขบัตร / พาสปอร์ตนี้มีผู้ใช้ (ที่ยังไม่ถูกลบ) ใช้อยู่แล้วไหม — ดูทั้งสองตาราง, ไม่นับขีด (Yii checkunique_iden เช็กเฉพาะ status 1) */
    public function identificationTaken(string $identification, ?int $exceptId = null): bool
    {
        $columns = $this->identificationColumns();
        if ($columns === []) {
            return false;
        }

        $value = mb_strtoupper(str_replace('-', '', $identification));

        $query = DB::table($this->schema->users().' as u')
            ->leftJoin($this->schema->profiles().' as p', 'p.user_id', '=', 'u.id')
            ->where(function (Builder $q) use ($columns, $value) {
                foreach ($columns as $column) {
                    $q->orWhereRaw('upper(replace('.$this->col($column)."::text, '-', '')) = ?", [$value]);
                }
            });

        if ($exceptId !== null) {
            $query->where('u.id', '<>', $exceptId);
        }

        return $this->schema->whereNotDeleted($query)->exists();
    }

    /** ชื่อคอลัมน์สำหรับ raw SQL (เติม prefix + quote แบบเดียวกับ query builder) */
    public function col(string $column): string
    {
        return DB::connection()->getQueryGrammar()->wrap($column);
    }
}
