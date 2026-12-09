<?php

namespace App\Services\Report;

use App\Models\CourseOnline;
use App\Models\Schedule;
use App\Models\Users;
use App\Support\DisplayDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ตัวเลือกในฟอร์มค้นหา (RP-01, RP-02)
 */
class ReportOptions
{
    public const SCHEDULES_OPEN = 'open';
    public const SCHEDULES_CLOSED = 'closed';

    /** @var array<string, array|null> ค่าตั้งตัวกรองหน่วยงานที่ใช้ได้จริง (cache ต่อ request) */
    private ?array $orgFilters = null;

    private ?Collection $courses = null;

    /** @var array<string, list<string>> คอลัมน์ของตาราง (cache ต่อ request) */
    private array $columnCache = [];

    public function __construct(private ReportScope $scope) {}

    public function scope(): ReportScope
    {
        return $this->scope;
    }

    /** หลักสูตรที่เลือกได้ เรียงตามชื่อ */
    public function courses(): Collection
    {
        return $this->courses ??= $this->scope->courses()
            ->orderBy('course_title')
            ->orderBy((new CourseOnline)->getKeyName())
            ->get();
    }

    /** schedule ของหลักสูตร ใหม่ → เก่า ($state = เฉพาะที่กำลังเปิด / ปิดแล้ว) */
    public function schedules(?CourseOnline $course, ?string $state = null): Collection
    {
        if (! $course) {
            return collect();
        }

        return $this->constrainScheduleState(Schedule::query()->where('course_id', $course->getKey()), $state)
            ->orderByDesc('training_date_start')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * RP-20 schedule ที่กำลังเปิด = วันเริ่มอบรม ≤ วันนี้ ≤ วันสิ้นสุด, ปิดแล้ว = วันสิ้นสุด < วันนี้ (นับเป็นวัน แบบ Yii)
     *
     * @template T of \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     *
     * @param  T  $query
     * @param  string  $table  ชื่อตาราง schedule ที่ใช้นำหน้าคอลัมน์ (ตอน join) — ว่าง = ไม่นำหน้า
     * @return T
     */
    public function constrainScheduleState($query, ?string $state, string $table = '')
    {
        $column = fn (string $name) => $table !== '' ? $table.'.'.$name : $name;
        $today = $this->today();

        if ($state === self::SCHEDULES_OPEN) {
            $query->whereDate($column('training_date_start'), '<=', $today)
                ->whereDate($column('training_date_end'), '>=', $today);
        } elseif ($state === self::SCHEDULES_CLOSED) {
            $query->whereDate($column('training_date_end'), '<', $today);
        }

        return $query;
    }

    /** วันนี้ตาม timezone ของแอป (Y-m-d) */
    public function today(): string
    {
        return now()->toDateString();
    }

    /** ประเภทหลักสูตร (RP-20) */
    public function courseTypes(): array
    {
        return [
            ReportFilters::TYPE_TMS => __('admin/report.filters.course_types.'.ReportFilters::TYPE_TMS),
            ReportFilters::TYPE_LMS => __('admin/report.filters.course_types.'.ReportFilters::TYPE_LMS),
        ];
    }

    public function scheduleLabel(Schedule $schedule): string
    {
        return __('admin/report.filters.schedule_option', [
            'code' => $schedule->schedule_id,
            'start' => $this->date($schedule->training_date_start),
            'end' => $this->date($schedule->training_date_end),
        ]);
    }

    /**
     * บทเรียนที่เลือกได้ จัดกลุ่มตามหลักสูตร (เรียงชื่อหลักสูตร → ลำดับบทเรียน)
     *
     * @return Collection<int, array{course: CourseOnline, lessons: Collection}>
     */
    public function lessonGroups(?CourseOnline $only = null): Collection
    {
        $courses = $only ? collect([$only]) : $this->courses();

        $lessons = $this->scope->lessons()
            ->whereIn('course_id', $courses->map(fn (CourseOnline $c) => $c->getKey())->all())
            ->orderByRaw('lesson_no is null')
            ->orderBy('lesson_no')
            ->orderBy('id')
            ->get(['id', 'course_id', 'title', 'lesson_no'])
            ->groupBy('course_id');

        return $courses
            ->filter(fn (CourseOnline $course) => $lessons->has($course->getKey()))
            ->map(fn (CourseOnline $course) => [
                'course' => $course,
                'lessons' => $lessons->get($course->getKey()),
            ])
            ->values();
    }

    /** tbl_users มีคอลัมน์นี้ไหม (ช่องที่ไม่แน่ใจว่ามีใน db_airasia: del_status, employee_id, type_register) */
    public function hasUserColumn(string $column): bool
    {
        return in_array($column, $this->columns((new Users)->getTable()), true);
    }

    /** ประเภทผู้ใช้ (ไม่มี tbl_users.type_register = ไม่แสดงช่องนี้) */
    public function typeUsers(): array
    {
        if (! $this->hasUserColumn('type_register')) {
            return [];
        }

        return [
            1 => __('admin/report.filters.type_users.1'),
            2 => __('admin/report.filters.type_users.2'),
        ];
    }

    /**
     * ตัวกรองหน่วยงานที่ใช้ได้ (มีทั้งตารางตัวเลือกและช่องใน tbl_users)
     *
     * @return array<string, array{user_column: string, table: string, key: string, label: string, where: array|null}>
     */
    public function orgFilters(): array
    {
        if ($this->orgFilters !== null) {
            return $this->orgFilters;
        }

        $usersTable = (new Users)->getTable();
        $userColumns = $this->columns($usersTable);
        $result = [];

        foreach ((array) config('report.org_filters', []) as $name => $conf) {
            if (! is_array($conf) || empty($conf['table']) || empty($conf['user_column'])) {
                continue;
            }
            if (! in_array($conf['user_column'], $userColumns, true)) {
                continue;
            }
            $columns = $this->columns($conf['table']);
            $key = $this->firstColumn($columns, $conf['key'] ?? 'id');
            $label = $this->firstColumn($columns, $conf['label'] ?? 'name');
            if ($key === null || $label === null) {
                continue;
            }
            $result[$name] = [
                'user_column' => $conf['user_column'],
                'table' => $conf['table'],
                'key' => $key,
                'label' => $label,
                'where' => $conf['where'] ?? null,
                'columns' => $columns,
            ];
        }

        return $this->orgFilters = $result;
    }

    /** ตัวเลือกของตัวกรองหน่วยงานหนึ่งช่อง [id => ชื่อ] */
    public function orgOptions(string $name): array
    {
        $conf = $this->orgFilters()[$name] ?? null;
        if (! $conf) {
            return [];
        }

        $query = DB::table($conf['table'])
            ->select([$conf['key'].' as id', $conf['label'].' as label'])
            ->whereNotNull($conf['key']);

        if (is_array($conf['where'])) {
            foreach ($conf['where'] as $column => $value) {
                if (in_array($column, $conf['columns'], true)) {
                    $query->where($column, $value);
                }
            }
        } else {
            if (in_array('active', $conf['columns'], true)) {
                $query->where(fn ($q) => $q->whereNull('active')->orWhereNotIn('active', ['n', '0']));
            }
            if (in_array('lang_id', $conf['columns'], true)) {
                $query->where(fn ($q) => $q->whereNull('lang_id')->orWhere('lang_id', 1));
            }
        }

        return $query->orderBy($conf['label'])->get()
            ->mapWithKeys(fn ($row) => [(int) $row->id => (string) $row->label])
            ->all();
    }

    /**
     * เงื่อนไขที่เลือกในรูปข้อความ (ใช้หัวไฟล์ Excel / PDF)
     *
     * @return list<array{label: string, value: string}>
     */
    public function summary(ReportFilters $f): array
    {
        $t = 'admin/report.filters.';
        $items = [];
        if ($f->uses(ReportFilters::COURSE)) {
            $items[] = ['label' => __($t.'course'), 'value' => $f->course ? (string) $f->course->course_title : __($t.'all_courses')];
        }
        if ($f->schedule) {
            $items[] = ['label' => __($t.'schedule'), 'value' => $this->scheduleLabel($f->schedule)];
        }
        if ($f->courseType !== null && ! $f->course) {
            $items[] = ['label' => __($t.'course_type'), 'value' => $this->courseTypes()[$f->courseType]];
        }
        if ($f->uses(ReportFilters::LESSONS) && $f->lessons->isNotEmpty()) {
            $items[] = ['label' => __($t.'lessons'), 'value' => $f->lessons->pluck('title')->implode(', ')];
        }
        if ($f->uses(ReportFilters::LEARNERS)) {
            $items[] = ['label' => __($t.'learners'), 'value' => __($t.'learners_options.'.$f->learners)];
        }
        if ($f->search !== '') {
            $items[] = ['label' => __($t.'search'), 'value' => $f->search];
        }
        if ($f->typeUser !== null) {
            $items[] = ['label' => __($t.'type_user'), 'value' => $this->typeUsers()[$f->typeUser] ?? ''];
        }
        foreach ($f->org as $name => $ids) {
            $options = $this->orgOptions($name);
            $names = array_map(fn ($id) => $options[$id] ?? '#'.$id, $ids);
            $items[] = ['label' => __($t.'org.'.$name), 'value' => implode(', ', $names)];
        }
        if ($f->dateFrom || $f->dateTo) {
            $items[] = ['label' => __($t.'dates'), 'value' => __('admin/report.period', [
                'from' => $f->dateFrom ? $this->date($f->dateFrom) : '…',
                'to' => $f->dateTo ? $this->date($f->dateTo) : '…',
            ])];
        }

        return $items;
    }

    /** วันที่แบบ "22 ต.ค. 2562" ผ่าน App\Support\DisplayDate ของโปรเจกต์ (RP-15) */
    public function date(mixed $value): string
    {
        $date = $this->toCarbon($value);

        return $date === null ? '-' : DisplayDate::date($date);
    }

    public function dateTime(mixed $value): string
    {
        $date = $this->toCarbon($value);

        return $date === null ? '-' : DisplayDate::dateTime($date);
    }

    /**
     * DisplayDate รับเฉพาะ DateTimeInterface — ค่าจาก query builder เป็นข้อความ จึงแปลงเป็น Carbon
     * (Illuminate\Support\Carbon แบบเดียวกับที่ Eloquent cast ส่งให้ในโมดูลอื่น) ก่อนส่ง
     * ค่าว่าง / 0000-00-00 / อ่านไม่ได้ = null → แสดง "-"
     */
    private function toCarbon(mixed $value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value);
        }
        if ($value === null || trim((string) $value) === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }
        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<string> */
    public function columns(string $table): array
    {
        return $this->columnCache[$table] ??= Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
    }

    private function firstColumn(array $columns, string|array $candidates): ?string
    {
        foreach ((array) $candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
