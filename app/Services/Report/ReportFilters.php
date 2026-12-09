<?php

namespace App\Services\Report;

use App\Models\CourseOnline;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * ค่าตัวกรองของรายงาน 1 หน้า (RP-01) — อ่านจาก query string แล้วตรวจกับฐานข้อมูล
 *
 * ค่าที่ไม่ถูกต้องจะถูกตัดทิ้ง (ไม่ error) ถ้าเป็นหลักสูตร / schedule / บทเรียนที่หาไม่พบ
 * จะขึ้นข้อความเตือนใน $warnings
 */
class ReportFilters
{
    public const COURSE = 'course';
    public const SCHEDULE = 'schedule';
    public const LESSONS = 'lessons';
    public const SEARCH = 'search';
    public const TYPE_USER = 'type_user';
    public const ORG = 'org';
    public const DATES = 'dates';
    public const LEARNERS = 'learners';
    public const COURSE_TYPE = 'course_type';

    public const LEARNERS_STARTED = 'started';
    public const LEARNERS_ALL = 'all';

    public const TYPE_TMS = 1;
    public const TYPE_LMS = 2;

    private const MAX_IDS = 500;

    public ?CourseOnline $course = null;

    public ?Schedule $schedule = null;

    /** schedule ที่เลือกได้: null = ทุก schedule, 'open' = กำลังเปิด, 'closed' = ปิดแล้ว (ReportOptions::SCHEDULES_*) */
    public ?string $scheduleState = null;

    /** ประเภทหลักสูตร (RP-20): 1 = TMS, 2 = LMS, null = ทั้งหมด */
    public ?int $courseType = null;

    /** บทเรียนที่เลือก (Lesson models) */
    public Collection $lessons;

    public string $search = '';

    public ?int $typeUser = null;

    /** @var array<string, list<int>> ชื่อตัวกรองหน่วยงาน => id ที่เลือก */
    public array $org = [];

    public ?CarbonImmutable $dateFrom = null;

    public ?CarbonImmutable $dateTo = null;

    public string $learners = self::LEARNERS_ALL;

    public int $perPage;

    /** @var list<string> key ข้อความเตือนใน admin/report.warnings */
    public array $warnings = [];

    /** @var list<string> ช่องที่หน้านี้ใช้ */
    public array $fields = [];

    public function __construct()
    {
        $this->lessons = collect();
        $this->perPage = (int) config('report.per_page', 25);
    }

    /**
     * @param  ReportOptions  $options  ใช้หาหลักสูตร / บทเรียนที่ดูได้ และตัวกรองหน่วยงานที่มีจริง
     * @param  list<string>  $fields  ช่องที่รายงานนี้ใช้ (ค่าคงที่ด้านบน)
     * @param  bool  $lessonsInCourse  บทเรียนต้องอยู่ในหลักสูตรที่เลือก (รายงานรายบุคคล)
     * @param  string|\Closure(self): string  $learnersDefault  ค่าเริ่มต้นของ "แสดงผู้เรียน"
     * @param  string|null  $scheduleState  รับเฉพาะ schedule ที่กำลังเปิด / ปิดแล้ว (RP-20)
     */
    public static function fromRequest(
        Request $request,
        ReportOptions $options,
        array $fields,
        bool $lessonsInCourse = false,
        string|\Closure $learnersDefault = self::LEARNERS_ALL,
        ?string $scheduleState = null,
    ): self {
        $f = new self;
        $f->fields = $fields;
        $f->scheduleState = $scheduleState;
        $scope = $options->scope();

        if (in_array(self::COURSE, $fields, true) && ($id = self::positiveInt($request->query('course_id')))) {
            $f->course = $scope->courses()->whereKey($id)->first();
            if (! $f->course) {
                $f->warnings[] = 'course_missing';
            }
        }

        if ($f->course && in_array(self::SCHEDULE, $fields, true) && ($id = self::positiveInt($request->query('schedule')))) {
            $f->schedule = $options->constrainScheduleState(
                Schedule::query()->whereKey($id)->where('course_id', $f->course->getKey()),
                $scheduleState,
            )->first();
            if (! $f->schedule) {
                $f->warnings[] = 'schedule_missing';
            }
        }

        if (in_array(self::LESSONS, $fields, true)) {
            $ids = self::intList($request->query('lessons'));
            if ($ids) {
                if ($lessonsInCourse) {
                    $f->lessons = $f->course
                        ? $scope->lessonsOf($f->course)->whereIn('id', $ids)->get()
                        : collect();
                } else {
                    $f->lessons = $scope->lessons()->whereIn('id', $ids)->get();
                }
                if ($f->lessons->count() < count($ids) && ($f->course || ! $lessonsInCourse)) {
                    $f->warnings[] = 'lessons_missing';
                }
            }
        }

        if (in_array(self::SEARCH, $fields, true)) {
            $f->search = mb_substr(trim((string) self::scalar($request->query('q'))), 0, 100);
        }

        if (in_array(self::TYPE_USER, $fields, true)) {
            $type = self::positiveInt($request->query('type_user'));
            $f->typeUser = in_array($type, [1, 2], true) ? $type : null;
        }

        if (in_array(self::ORG, $fields, true)) {
            foreach (array_keys($options->orgFilters()) as $name) {   // เฉพาะช่องที่ใช้ได้จริง
                $ids = self::intList($request->query($name));
                if ($ids) {
                    $f->org[$name] = $ids;
                }
            }
        }

        if (in_array(self::DATES, $fields, true)) {
            $f->dateFrom = self::date($request->query('date_from'));
            $f->dateTo = self::date($request->query('date_to'));
            if ($f->dateFrom && $f->dateTo && $f->dateFrom->greaterThan($f->dateTo)) {
                [$f->dateFrom, $f->dateTo] = [$f->dateTo, $f->dateFrom];
            }
        }

        if (in_array(self::COURSE_TYPE, $fields, true)) {
            $type = self::positiveInt($request->query('course_type'));
            $f->courseType = in_array($type, [self::TYPE_TMS, self::TYPE_LMS], true) ? $type : null;
        }

        if (in_array(self::LEARNERS, $fields, true)) {
            $value = self::scalar($request->query('learners'));
            $f->learners = in_array($value, [self::LEARNERS_STARTED, self::LEARNERS_ALL], true)
                ? $value
                : ($learnersDefault instanceof \Closure ? $learnersDefault($f) : $learnersDefault);
        }

        $perPage = self::positiveInt($request->query('per_page'));
        if (in_array($perPage, (array) config('report.per_page_options', []), true)) {
            $f->perPage = $perPage;
        }

        return $f;
    }

    public function uses(string $field): bool
    {
        return in_array($field, $this->fields, true);
    }

    /**
     * ช่วงวันที่ที่ใช้กรองการเรียน / คะแนน = ช่วงวันที่ที่เลือก ∩ ช่วงอบรมของ schedule
     *
     * @return array{0: ?CarbonImmutable, 1: ?CarbonImmutable}  (ต้นวัน, ท้ายวัน)
     */
    public function window(): array
    {
        $from = $this->dateFrom?->startOfDay();
        $to = $this->dateTo?->endOfDay();

        if ($this->schedule && config('report.schedule_date_window', true)) {
            $start = self::parseDate($this->schedule->training_date_start)?->startOfDay();
            $end = self::parseDate($this->schedule->training_date_end)?->endOfDay();
            if ($start && (! $from || $start->greaterThan($from))) {
                $from = $start;
            }
            if ($end && (! $to || $end->lessThan($to))) {
                $to = $end;
            }
        }

        return [$from, $to];
    }

    /** ค่าตัวกรองปัจจุบันในรูป query string (ใช้กับลิงก์ export / แบ่งหน้า) */
    public function toQuery(): array
    {
        $query = array_filter([
            'course_id' => $this->course?->getKey(),
            'schedule' => $this->schedule?->getKey(),
            'lessons' => $this->lessons->map(fn ($l) => $l->getKey())->values()->all() ?: null,
            'q' => $this->search !== '' ? $this->search : null,
            'type_user' => $this->typeUser,
            'course_type' => $this->courseType,
            'date_from' => $this->dateFrom?->format('Y-m-d'),
            'date_to' => $this->dateTo?->format('Y-m-d'),
            'learners' => $this->uses(self::LEARNERS) ? $this->learners : null,
        ], fn ($v) => $v !== null);

        foreach ($this->org as $name => $ids) {
            $query[$name] = $ids;
        }

        if ($this->perPage !== (int) config('report.per_page', 25)) {
            $query['per_page'] = $this->perPage;
        }

        return $query;
    }

    /** มีตัวกรองที่ทำให้ผลลดลง (ใช้แสดงในหัวไฟล์ export) */
    public function hasLearnerFilters(): bool
    {
        return $this->search !== '' || $this->typeUser !== null || $this->org !== [];
    }

    public static function positiveInt(mixed $value): ?int
    {
        $value = self::scalar($value);
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/', trim($value))) {
            $int = (int) trim($value);

            return $int <= 2147483647 ? $int : null;
        }

        return null;
    }

    /** @return list<int> */
    private static function intList(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $values = is_array($value) ? $value : explode(',', (string) $value);
        $ids = [];
        foreach ($values as $v) {
            if (is_array($v)) {
                continue;
            }
            if ($id = self::positiveInt($v)) {
                $ids[$id] = $id;
            }
            if (count($ids) >= self::MAX_IDS) {
                break;
            }
        }

        return array_values($ids);
    }

    private static function scalar(mixed $value): mixed
    {
        return is_array($value) ? null : $value;
    }

    private static function date(mixed $value): ?CarbonImmutable
    {
        $value = self::scalar($value);
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        if (! $date || $date->format('Y-m-d') !== $value || $date->year < 1900) {
            return null;
        }
        // พิมพ์ปี พ.ศ. มา (เช่น 2568-01-31) → แปลงเป็น ค.ศ.
        if ($date->year >= 2400) {
            $date = $date->subYears(543);
        }

        return $date->year <= 2200 ? $date : null;
    }

    public static function parseDate(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }
        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
