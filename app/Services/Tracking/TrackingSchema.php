<?php

namespace App\Services\Tracking;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * ชื่อตารางจริง + คอลัมน์ที่มีจริงในฐานข้อมูล — TR-13
 * ตาราง / คอลัมน์ที่ไม่มี = ข้ามส่วนนั้นให้เอง (ไม่ error) แล้วแจ้งเตือนบนหน้า
 */
final class TrackingSchema
{
    /** คอลัมน์ที่ต้องมี — ไม่ครบ = ถือว่าไม่มีตารางนั้น (ยกเว้นตารางหลักใน CORE) */
    private const REQUIRED = [
        'users' => ['id', 'email', 'username'],
        'profiles' => ['user_id', 'firstname', 'lastname'],
        'course' => ['course_id', 'course_title', 'active'],
        'lesson' => ['id', 'course_id', 'title', 'active', 'lesson_no'],
        'learn' => ['user_id', 'lesson_id', 'lesson_active', 'lesson_status', 'create_date', 'learn_date'],
        'score' => ['score_id', 'user_id', 'lesson_id', 'type', 'score_number', 'score_total', 'score_past', 'active', 'create_date'],
        'coursescore' => ['score_id', 'user_id', 'course_id', 'score_number', 'score_total', 'score_past', 'active', 'create_date'],
        'auth_course' => ['user_id', 'course_id', 'schedule_id', 'register_date'],
        'schedule' => ['id', 'schedule_id', 'training_date_start', 'training_date_end'],
        'log_startcourse' => ['user_id', 'course_id', 'active'],
        'manage' => ['id', 'type', 'active'],
        'course_group' => ['group_id', 'course_id', 'active'],
        'course_question' => ['group_id', 'active'],
    ];

    /** ตารางหลัก — ขาดไม่ได้ (คอลัมน์ไม่ครบก็ยังใช้ แล้วให้ SQL แจ้ง error ตรง ๆ) */
    private const CORE = ['users', 'course', 'lesson'];

    /** ตารางที่ไม่ใช่แหล่งรายชื่อ แต่ใช้ในหน้าต่างรายละเอียด — ไม่มีแล้วควรเตือน */
    private const DETAIL_TABLES = ['profiles', 'learn', 'score', 'coursescore', 'manage', 'course_group'];

    private ?array $tables = null;

    private array $columns = [];

    private array $warnings = [];

    public function connection(): ConnectionInterface
    {
        return DB::connection(config('tracking.connection'));
    }

    /** @return array<string, string|null> key => ชื่อตารางจริง (รวม prefix) */
    public function tables(): array
    {
        if ($this->tables !== null) {
            return $this->tables;
        }

        $prefix = $this->connection()->getTablePrefix();
        $this->tables = [];
        $this->warnings = [];
        $this->loadColumns(array_map(fn ($key) => $this->tableName($key), array_keys(self::REQUIRED)));

        foreach (self::REQUIRED as $key => $required) {
            $name = $this->tableName($key);
            $exists = $this->exists($name);
            $missing = $exists ? array_values(array_diff($required, $this->columns($name))) : $required;

            $full = $this->withPrefix($name, $prefix);

            if (in_array($key, self::CORE, true)) {
                $this->tables[$key] = $full;

                if ($missing !== []) {
                    $this->warn($key, $full, $exists ? $missing : null);
                }

                continue;
            }

            $this->tables[$key] = $exists && $missing === [] ? $full : null;

            if ($this->tables[$key] === null && $this->shouldWarn($key)) {
                $this->warn($key, $full, $exists ? $missing : null);
            }
        }

        return $this->tables;
    }

    /** @return array<string, mixed> */
    public function flags(): array
    {
        $tables = $this->tables();
        $col = fn (string $key, string $column) => $tables[$key] !== null
            && in_array($column, $this->columns($this->tableName($key)), true);

        return [
            'sources' => $this->sources(),
            'active_users_only' => (bool) config('tracking.active_users_only', true),
            'users_status' => $col('users', 'status'),
            'users_del_status' => $col('users', 'del_status'),
            'profiles_en' => $col('profiles', 'firstname_en') && $col('profiles', 'lastname_en'),
            'course_parent_id' => $col('course', 'parent_id'),
            'course_cate_id' => $col('course', 'cate_id'),
            'course_cate_amount' => $col('course', 'cate_amount'),
            'lesson_parent_id' => $col('lesson', 'parent_id'),
            'log_startcourse_start_date' => $col('log_startcourse', 'start_date'),
        ];
    }

    /** แหล่งรายชื่อที่เปิดใน config และมีตารางจริง (TR-02) */
    public function sources(): array
    {
        $tables = $this->tables();

        return array_values(array_filter(
            array_keys(array_filter((array) config('tracking.sources', []))),
            fn (string $source) => ! empty($tables[$source]),
        ));
    }

    public function sql(): TrackingSql
    {
        return new TrackingSql($this->tables(), $this->flags());
    }

    /** @return list<array{key: string, table: string, missing: list<string>|null}> */
    public function warnings(): array
    {
        $this->tables();

        return $this->warnings;
    }

    /** หมวดหลักสูตร TMS: ใช้ค่าคงที่ CATE_TMS ของโมเดล CourseOnline ถ้ามี */
    public function tmsCategory(): string
    {
        $class = config('tracking.tables.course.model');

        if (is_string($class) && defined($class.'::CATE_TMS')) {
            return (string) constant($class.'::CATE_TMS');
        }

        return (string) config('tracking.tms_category', 1);
    }

    /** learn → tbl_learn, public.learn → public.tbl_learn */
    private function withPrefix(string $name, string $prefix): string
    {
        $parts = explode('.', $name, 2);

        return count($parts) === 2 ? $parts[0].'.'.$prefix.$parts[1] : $prefix.$name;
    }

    private function shouldWarn(string $key): bool
    {
        if (in_array($key, self::DETAIL_TABLES, true)) {
            return true;
        }

        // แหล่งรายชื่อเตือนเฉพาะที่เปิดไว้ใน config; schedule / course_question ไม่เตือน (มีทางสำรอง)
        return (bool) (config('tracking.sources', [])[$key] ?? false);
    }

    private function warn(string $key, string $table, ?array $missing): void
    {
        $this->warnings[] = ['key' => $key, 'table' => $table, 'missing' => $missing];
    }

    /** ชื่อตารางไม่รวม prefix: จากโมเดลของโปรเจกต์ถ้ามีคลาส ไม่มีก็ใช้ค่าใน config */
    private function tableName(string $key): string
    {
        $entry = config('tracking.tables.'.$key, []);
        $class = $entry['model'] ?? null;

        if (is_string($class) && class_exists($class)) {
            try {
                return (new $class)->getTable();
            } catch (Throwable) {
                // ใช้ชื่อใน config แทน
            }
        }

        return (string) ($entry['table'] ?? $key);
    }

    /**
     * อ่านคอลัมน์ของทุกตารางในคำสั่งเดียว (information_schema ตาม search_path) แทนการถามทีละตาราง 26 ครั้ง
     * อ่านไม่ได้ (ไม่ใช่ PostgreSQL / ไม่มีสิทธิ์) = ถอยไปใช้ Schema ของ Laravel ทีละตาราง
     *
     * @param  list<string>  $names  ชื่อตารางไม่รวม prefix (ใส่ schema ได้ เช่น public.learn)
     */
    private function loadColumns(array $names): void
    {
        $prefix = $this->connection()->getTablePrefix();
        $wanted = [];

        foreach (array_unique($names) as $name) {
            $parts = explode('.', $name, 2);
            [$schema, $table] = count($parts) === 2 ? $parts : [null, $parts[0]];
            $wanted[$prefix.$table][] = [$name, $schema];
            $this->columns[$name] = null;
        }

        try {
            $rows = $this->connection()->select(
                'SELECT table_schema, table_name, column_name FROM information_schema.columns'
                .' WHERE table_name IN ('.implode(', ', array_fill(0, count($wanted), '?')).')'
                .' AND table_schema = ANY (current_schemas(false))'
                .' ORDER BY ordinal_position',
                array_keys($wanted),
            );
        } catch (Throwable) {
            return; // columns() จะถามทีละตารางแทน
        }

        foreach ($wanted as $entries) {
            foreach ($entries as [$name]) {
                $this->columns[$name] = [];
            }
        }

        foreach ($rows as $row) {
            foreach ($wanted[$row->table_name] ?? [] as [$name, $schema]) {
                if ($schema === null || $schema === $row->table_schema) {
                    $this->columns[$name][] = strtolower($row->column_name);
                }
            }
        }
    }

    private function exists(string $name): bool
    {
        return $this->columns($name) !== [];
    }

    /** @return list<string> ชื่อคอลัมน์ตัวพิมพ์เล็ก (ไม่มีตาราง = []) */
    private function columns(string $name): array
    {
        if (($this->columns[$name] ?? null) === null) {
            try {
                $schema = Schema::connection(config('tracking.connection'));
                $this->columns[$name] = $schema->hasTable($name)
                    ? array_map('strtolower', $schema->getColumnListing($name))
                    : [];
            } catch (Throwable) {
                $this->columns[$name] = [];
            }
        }

        return $this->columns[$name];
    }
}
