<?php

namespace App\Services\Member;

use App\Mail\MemberApprovedMail;
use App\Support\LegacyPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * เขียนข้อมูลสมาชิก: เพิ่ม (MB-04) / แก้ไข (MB-10) / ลบ (MB-11) / อนุมัติ + อีเมล (MB-02)
 * ทุกการเขียนอยู่ใน transaction และส่งเฉพาะคอลัมน์ที่ตารางมีจริง
 */
class MemberService
{
    private const ORG_COLUMNS = ['division' => 'division_id', 'department' => 'department_id', 'station' => 'station_id'];

    public function __construct(
        private readonly MemberSchema $schema,
        private readonly LdapDirectory $directory,
    ) {}

    /**
     * MB-04 — Yii actionCreate (สาขา LMS) + สาขา AD ที่ Yii เขียนไว้แต่ไม่เคยทำงาน
     * (Yii ค้น AD ด้วย $model->email ก่อนกำหนดค่า จึงค้นด้วยค่าว่างทุกครั้ง)
     *
     * @param  array<string, mixed>  $data  ค่าที่ผ่าน MemberStoreRequest แล้ว
     * @return array{id: int, directory: bool}
     */
    public function create(array $data): array
    {
        $username = trim((string) $data['email']);
        $email = $username;
        $entry = $this->directory->findByEmail($email);   // ค้นนอก transaction (ใช้เครือข่าย)

        if ($entry !== null && filled($entry['email'])) {
            $email = $entry['email'];
        }

        $id = DB::transaction(function () use ($data, $username, $email, $entry) {
            $org = $entry !== null ? $this->orgFromDirectory($entry, $data) : $this->orgFromForm($data);
            $defaults = config('member.defaults', []);

            $now = now()->format('Y-m-d H:i:s');

            // tbl_users ของ db_airasia: created_at / lastvisit_at / lastactivity เป็น NOT NULL ไม่มีค่าเริ่มต้น
            $user = $this->schema->only($this->schema->users(), [
                'username' => $username,
                'email' => $email,
                'password' => LegacyPassword::hash($email),   // รหัสเริ่มต้น = อีเมล (Yii encrypting($model->email))
                'activkey' => LegacyPassword::activationKey(),
                'superuser' => 0,
                'status' => (int) ($defaults['status'] ?? 1),
                'type_register' => (int) ($defaults['type_register'] ?? 3),
                'repass_status' => (int) ($defaults['repass_status'] ?? 0),
                'del_status' => 0,
                'online_status' => 0,
                'lastactivity' => 0,
                'lastvisit_at' => (string) config('member.never_visited_at', '1970-01-01 00:00:00'),   // = ยังไม่เข้าสู่ระบบ
                'identification' => (string) $data['identification'],   // tbl_users ก็มีคอลัมน์เลขบัตร
                $this->schema->createdColumn() => $now,
                'updated_at' => $now,
            ] + $org);

            $id = (int) DB::table($this->schema->users())->insertGetId($user);

            DB::table($this->schema->profiles())->insert(
                $this->schema->only($this->schema->profiles(), ['user_id' => $id] + $this->profileValues($data))
            );

            return $id;
        });

        return ['id' => $id, 'directory' => $entry !== null];
    }

    /**
     * MB-10 — Yii actionUpdate
     * ต่างจาก Yii: ผู้ใช้ใน AD ไม่ถูกรีเซ็ตรหัสผ่านเป็นอีเมลทุกครั้งที่บันทึก; เปลี่ยนรหัสเฉพาะเมื่อกรอกรหัสใหม่
     *
     * @param  array<string, mixed>  $data  ค่าที่ผ่าน MemberUpdateRequest แล้ว
     * @return array{directory: bool}
     */
    public function update(object $member, array $data): array
    {
        $email = trim((string) $data['email']);
        $entry = $this->directory->findByEmail($email);

        // username เปลี่ยนตามอีเมลเฉพาะเมื่อเดิมเป็นค่าเดียวกับอีเมล (หรือว่าง) — ผู้ใช้เก่าที่ login ด้วย username อื่น
        // (เช่น เลขบัตร / ชื่อบัญชี AD) ยัง login ด้วยชื่อเดิมได้ (Yii เขียน username = ค่าในช่องเสมอ)
        $oldUsername = trim((string) ($member->username ?? ''));
        $followsEmail = $oldUsername === '' || mb_strtolower($oldUsername) === mb_strtolower(trim((string) ($member->email ?? '')));
        $username = $followsEmail ? $email : $oldUsername;

        if ($entry !== null && filled($entry['email'])) {
            $email = $entry['email'];
        }

        DB::transaction(function () use ($member, $data, $username, $email, $entry) {
            $values = [
                'username' => $username,
                'email' => $email,
                'status' => (int) $data['status'],
                'superuser' => (int) $data['superuser'],
                'identification' => (string) $data['identification'],
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ] + ($entry !== null ? $this->orgFromDirectory($entry, $data) : $this->orgFromForm($data));

            if (filled($data['new_password'] ?? null)) {
                $values['password'] = LegacyPassword::hash((string) $data['new_password']);
            }

            DB::table($this->schema->users())
                ->where('id', $member->id)
                ->update($this->schema->only($this->schema->users(), $values));

            DB::table($this->schema->profiles())->updateOrInsert(
                ['user_id' => $member->id],
                $this->schema->only($this->schema->profiles(), $this->profileValues($data))
            );
        });

        return ['directory' => $entry !== null];
    }

    /** MB-02 — status 0 → 1 (เฉพาะที่ยังรออยู่: กดซ้ำ / สองแท็บ = ไม่ทำซ้ำ) */
    public function approve(int $id): bool
    {
        $query = DB::table($this->schema->users())->where('id', $id)->where('status', 0);

        return $this->schema->whereNotDeleted($query, null)->update(['status' => 1]) > 0;
    }

    /** MB-11 — ลบแบบ soft: del_status = 1 (Yii ไม่แตะ status) — ตารางไม่มี del_status = false */
    public function delete(int $id): bool
    {
        if (! $this->schema->hasColumn($this->schema->users(), 'del_status')) {
            return false;
        }

        return DB::table($this->schema->users())->where('id', $id)->update(['del_status' => 1]) > 0;
    }

    /** MB-24 — อีเมลแจ้งอนุมัติ; ส่งไม่สำเร็จ = false + warning ใน log (การอนุมัติยังมีผล) */
    public function sendApprovedMail(object $member): bool
    {
        $email = trim((string) ($member->email ?? ''));

        if (! config('member.mail.enabled', true) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $name = MemberFormat::fullName($member);

        try {
            Mail::to($email, $name)
                ->locale((string) config('member.mail.locale', 'th'))
                ->send(new MemberApprovedMail(
                    fullName: $name,
                    username: (string) ($member->username ?? $email),
                    loginUrl: config('member.mail.login_url') ?: url('/'),
                    showInitialPassword: (bool) config('member.mail.show_initial_password', true),
                ));

            return true;
        } catch (Throwable $e) {
            Log::warning('admin.member.mail-failed', ['user_id' => $member->id ?? null, 'message' => $e->getMessage()]);

            return false;
        }
    }

    /** @return array<string, mixed> */
    private function profileValues(array $data): array
    {
        return [
            'title_id' => $this->nullable($data['title_id'] ?? null),
            'firstname' => trim((string) $data['firstname']),
            'lastname' => trim((string) $data['lastname']),
            'type_iden' => (int) $data['type_iden'],
            'identification' => (string) $data['identification'],
            'tel' => $this->nullable($data['tel'] ?? null),
        ];
    }

    /** @return array<string, mixed> กอง / แผนก / สถานีจากฟอร์ม (ช่องที่ฟอร์มไม่มีเพราะไม่มีตาราง = ไม่แตะ) */
    private function orgFromForm(array $data): array
    {
        $values = [];

        foreach (self::ORG_COLUMNS as $kind => $column) {
            if ($this->schema->lookup($kind) !== null && array_key_exists($column, $data)) {
                $values[$column] = $this->nullable($data[$column]);
            }
        }

        return $values;
    }

    /**
     * กอง / แผนก / สถานีจาก AD (Yii _insertLdap + findByAttributes) — ค่าที่ AD ไม่มีใช้ค่าจากฟอร์ม
     *
     * @param  array<string, ?string>  $entry
     * @return array<string, mixed>
     */
    private function orgFromDirectory(array $entry, array $data): array
    {
        $values = $this->orgFromForm($data);

        foreach (self::ORG_COLUMNS as $kind => $column) {
            if (filled($entry[$kind] ?? null)) {
                $key = $this->ensureLookup($kind, (string) $entry[$kind]);
                if ($key !== null) {
                    $values[$column] = $key;
                }
            }
        }

        return $values;
    }

    /** หา key ของชื่อนี้ในตารางอ้างอิง ไม่มี = เพิ่มให้ (active y, lang_id 1, parent_id 0 แบบ Yii) */
    private function ensureLookup(string $kind, string $title): mixed
    {
        $lookup = $this->schema->lookup($kind);
        if ($lookup === null) {
            return null;
        }

        $find = fn () => DB::table($lookup['table'])->where($lookup['label'], $title)->orderBy($lookup['key'])->value($lookup['key']);

        $key = $find();
        if ($key !== null) {
            return $key;
        }

        try {
            DB::transaction(fn () => DB::table($lookup['table'])->insert($this->schema->only($lookup['table'], [
                $lookup['label'] => $title,
                'active' => 'y',
                'lang_id' => 1,
                'parent_id' => 0,
            ])));   // transaction ซ้อน = savepoint → เพิ่มไม่สำเร็จไม่ทำให้การบันทึกสมาชิกพังทั้งก้อน
        } catch (Throwable $e) {
            Log::warning('admin.member.lookup-insert-failed', ['table' => $lookup['table'], 'title' => $title, 'message' => $e->getMessage()]);

            return null;
        }

        return $find();
    }

    private function nullable(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $value = is_string($value) ? trim($value) : $value;

        return $value === '' ? null : $value;
    }
}
