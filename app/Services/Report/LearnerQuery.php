<?php

namespace App\Services\Report;

use App\Models\AuthCourse;
use App\Models\CourseOnline;
use App\Models\Learn;
use App\Models\LogStartcourse;
use App\Models\Profile;
use App\Models\Schedule;
use App\Models\Users;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายชื่อผู้เรียนในรายงาน (RP-01, RP-02) — ผู้ใช้ที่ใช้งานอยู่ + ตัวกรองค้นหา / ประเภท / หน่วยงาน
 */
class LearnerQuery
{
    public const MODE_SCREEN = 'screen';
    public const MODE_EXCEL = 'excel';
    public const MODE_PDF = 'pdf';

    public function __construct(private ReportOptions $options) {}

    public function users(): string
    {
        return (new Users)->getTable();
    }

    public function profiles(): string
    {
        return (new Profile)->getTable();
    }

    /**
     * ผู้ใช้ที่ใช้งานอยู่ (status = 1 และยังไม่ถูกลบ) + ค้นหา + ประเภทผู้ใช้ + หน่วยงาน
     * คอลัมน์: id, email, username, employee_id, firstname, lastname
     */
    public function base(ReportFilters $f): Builder
    {
        $u = $this->users();
        $p = $this->profiles();

        $hasEmployeeId = $this->options->hasUserColumn('employee_id');

        $query = DB::table($u)
            ->leftJoin($p, "$p.user_id", '=', "$u.id")
            ->select(["$u.id", "$u.email", "$u.username", "$p.firstname", "$p.lastname"])
            ->selectRaw($hasEmployeeId ? DB::getQueryGrammar()->wrap("$u.employee_id").' as employee_id' : 'null as employee_id')
            ->where("$u.status", '1');

        if ($this->options->hasUserColumn('del_status')) {
            $query->where(fn (Builder $q) => $q->whereNull("$u.del_status")->orWhere("$u.del_status", '<>', '1'));
        }

        if ($f->search !== '') {
            $like = '%'.addcslashes($f->search, '\\%_').'%';
            $g = DB::getQueryGrammar();
            $query->where(function (Builder $q) use ($like, $u, $p, $g, $hasEmployeeId) {
                $q->where("$p.firstname", 'ilike', $like)
                    ->orWhere("$p.lastname", 'ilike', $like)
                    ->orWhereRaw("concat_ws(' ', {$g->wrap("$p.firstname")}, {$g->wrap("$p.lastname")}) ilike ?", [$like])
                    ->orWhere("$u.email", 'ilike', $like)
                    ->orWhere("$u.username", 'ilike', $like)
                    ->when($hasEmployeeId, fn (Builder $q) => $q->orWhereRaw("cast({$g->wrap("$u.employee_id")} as text) ilike ?", [$like]));
            });
        }

        if ($f->typeUser !== null && $this->options->hasUserColumn('type_register')) {
            $staff = (string) config('report.staff_type_register', '3');
            $column = "$u.type_register";
            $f->typeUser === 2
                ? $query->where($column, $staff)
                : $query->where(fn (Builder $q) => $q->whereNull($column)->orWhere($column, '<>', $staff));
        }

        $orgFilters = $this->options->orgFilters();
        foreach ($f->org as $name => $ids) {
            if (isset($orgFilters[$name])) {
                $query->whereIn("$u.".$orgFilters[$name]['user_column'], $ids);
            }
        }

        if ($f->schedule) {
            $query->whereIn("$u.id", $this->scheduleMembers($f->schedule));
        }

        return $query;
    }

    /** เรียงชื่อ-นามสกุล (ผู้ที่ไม่มีข้อมูลใน profiles อยู่ท้าย) */
    public function ordered(Builder $query): Builder
    {
        $u = $this->users();
        $p = $this->profiles();

        return $query->orderBy("$p.firstname")->orderBy("$p.lastname")->orderBy("$u.id");
    }

    /**
     * ผู้ลงทะเบียนใน schedule — ใช้ Schedule::enrollments() (tbl_auth_course) ตัวเดียวกับระบบ Reset
     * ถ้าแก้ความสัมพันธ์ auth_course ↔ schedule ที่ Schedule::enrollments() รายงานจะตามไปเอง
     */
    public function scheduleMembers(Schedule $schedule): Builder
    {
        return $schedule->enrollments()->getQuery()->toBase()
            ->select((new AuthCourse)->qualifyColumn('user_id'));
    }

    /** ผู้ลงทะเบียนหลักสูตร (tbl_auth_course) */
    public function courseMembers(CourseOnline $course): Builder
    {
        return AuthCourse::query()->toBase()
            ->select('user_id')
            ->where('course_id', $course->getKey());
    }

    /** ผู้ที่เริ่มเรียนหลักสูตร LMS (tbl_log_startcourse active = y) — แบบ Yii เดิม */
    public function courseStarters(CourseOnline $course): Builder
    {
        return LogStartcourse::query()->toBase()
            ->select('user_id')
            ->where('course_id', $course->getKey())
            ->where('active', 'y');
    }

    /**
     * ผู้ที่เริ่มเรียนแล้ว = มีแถวการเรียน (lesson_active = y) สถานะ pass / learning
     * ในบทเรียนที่กำหนด ภายในช่วงวันที่ของตัวกรอง
     *
     * @param  Builder|\Illuminate\Database\Eloquent\Builder|array  $lessonIds
     */
    public function startedIn(mixed $lessonIds, ReportFilters $f): Builder
    {
        $learn = (new Learn)->getTable();
        $query = DB::table($learn)
            ->select("$learn.user_id")
            ->where("$learn.lesson_active", 'y')
            ->whereIn("$learn.lesson_status", ['pass', 'learning'])
            ->whereIn("$learn.lesson_id", $lessonIds);

        return $this->applyWindow($query, "$learn.create_date", $f);
    }

    public function applyWindow(Builder $query, string $column, ReportFilters $f): Builder
    {
        [$from, $to] = $f->window();
        if ($from) {
            $query->where($column, '>=', $from->format('Y-m-d H:i:s'));
        }
        if ($to) {
            $query->where($column, '<=', $to->format('Y-m-d H:i:s'));
        }

        return $query;
    }

    /**
     * ดึงแถวตามโหมด: หน้าจอ = แบ่งหน้า, Excel = ทั้งหมด, PDF = ช่วงที่ $part (ไฟล์ละ N คน)
     */
    public function fetch(Builder $query, string $mode, int $perPage, ?int $part = null): LengthAwarePaginator|Collection
    {
        $query = $this->ordered($query);

        if ($mode === self::MODE_SCREEN) {
            return $query->paginate($perPage)->withQueryString();
        }

        if ($mode === self::MODE_PDF) {
            $size = $this->pdfRowsPerFile();
            $part = max(1, (int) $part);
            $total = $query->getCountForPagination();

            return new LengthAwarePaginator($query->forPage($part, $size)->get(), $total, $size, $part);
        }

        return $query->get();
    }

    public function pdfRowsPerFile(): int
    {
        return max(1, (int) config('report.export.pdf_rows_per_file', 300));
    }

    /** ลำดับที่ของแถวแรก */
    public function firstNumber(LengthAwarePaginator|Collection $rows, string $mode, ?int $part): int
    {
        if ($rows instanceof LengthAwarePaginator) {
            return ($rows->currentPage() - 1) * $rows->perPage() + 1;
        }

        return 1;
    }

    /** id ผู้ใช้ของแถวที่ดึงมา แบ่งเป็นก้อน (กันพารามิเตอร์ SQL ยาวเกิน) */
    public function idChunks(LengthAwarePaginator|Collection $rows): array
    {
        $ids = collect($rows instanceof LengthAwarePaginator ? $rows->items() : $rows)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        return array_chunk($ids, max(1, (int) config('report.export.chunk', 500)));
    }

    /** ชื่อที่แสดงของแถวผู้ใช้ */
    public static function displayName(object $row): string
    {
        $name = trim(($row->firstname ?? '').' '.($row->lastname ?? ''));

        return $name !== '' ? $name : (string) ($row->username ?? $row->email ?? '#'.$row->id);
    }
}
