<?php

namespace App\Services\Report;

use App\Models\Learn;
use App\Models\Schedule;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * รายงานภาพรวมของหลักสูตร — Schedule ที่ปิดแล้ว (RP-28 … RP-30)
 *
 * Yii เดิม: report/AttendPrintBack, getDataInLogApi(), CoursePassAll (typeReport=newReportPassCourse),
 * NotLearn / NotComplete (type=courseScheduleClose)
 *
 * ผลของ schedule ที่ปิดแล้วมาจาก TMS: แถว log_api (log_event = return) ล่าสุดของ schedule
 * ตาราง log_api ไม่มี prefix tbl_ (ต่างจากตารางอื่น) จึงอ่านด้วยชื่อจริงโดยไม่เติม prefix ของ connection
 * สมาชิกแต่ละคนมี status p = ผ่าน, n = ไม่ผ่าน, a = ไม่เข้าเรียน
 */
class ClosedSchedules
{
    public const PASS = 'p';
    public const FAIL = 'n';
    public const ABSENT = 'a';

    public const REGISTERED = 'registered';
    public const PASSED = 'passed';
    public const ABSENT_LIST = 'absent';
    public const NOT_PASSED = 'not_passed';

    public const LISTS = [self::REGISTERED, self::PASSED, self::ABSENT_LIST, self::NOT_PASSED];

    /** @var array<int, array|null> ผลของ schedule (cache ต่อ request) */
    private array $results = [];

    private ?bool $available = null;

    public function __construct(
        private ReportOptions $options,
        private LearnerQuery $learners,
        private ReportScope $scope,
    ) {}

    /** มีตาราง log_api และคอลัมน์ที่ใช้ครบไหม (ลองดึง 0 แถว — ไม่ผ่าน = ไม่มีตาราง / คอลัมน์) */
    public function available(): bool
    {
        if ($this->available !== null) {
            return $this->available;
        }
        try {
            $this->logQuery()->select(['log_id', 'schedule_id', 'log_event', 'log_data'])->limit(0)->get();

            return $this->available = true;
        } catch (QueryException) {
            return $this->available = false;
        }
    }

    /** connection ของตาราง log_api (config report.closed.log_connection — ว่าง = connection หลัก) */
    private function logConnection(): Connection
    {
        return DB::connection(config('report.closed.log_connection') ?: null);
    }

    /**
     * query ตาราง log_api ด้วยชื่อจริง ไม่เติม prefix tbl_ ของ connection
     * (config report.closed.log_table — ใส่ schema นำหน้าได้ เช่น public.log_api)
     */
    private function logQuery(): Builder
    {
        $connection = $this->logConnection();
        $grammar = $connection->getQueryGrammar();
        $table = implode('.', array_map(
            fn (string $part) => $grammar->wrap($part),   // ชื่อส่วนเดียว = ครอบเครื่องหมายอย่างเดียว ไม่เติม prefix
            explode('.', (string) config('report.closed.log_table', 'log_api')),
        ));

        return $connection->table(new Expression($table));
    }

    /** schedule ในรายงาน: ที่เลือก หรือทุก schedule ที่ปิดแล้วของหลักสูตร (ใหม่ → เก่า) */
    public function schedules(ReportFilters $f): Collection
    {
        if ($f->schedule) {
            return collect([$f->schedule]);
        }

        return $this->options->schedules($f->course, ReportOptions::SCHEDULES_CLOSED);
    }

    /**
     * RP-28 ผลล่าสุดจาก TMS ของ schedule (เหมือน Yii getDataInLogApi)
     * schedule_id ตรงกับรหัส schedule หรือ log_data มี {"schedule_id":"รหัส", …
     *
     * @return array{log_id: int, valid: bool, members: list<array{username: string, status: string, date: ?string}>}|null
     */
    public function result(Schedule $schedule): ?array
    {
        $key = (int) $schedule->getKey();
        if (array_key_exists($key, $this->results)) {
            return $this->results[$key];
        }

        $code = trim((string) $schedule->schedule_id);
        if ($code === '' || ! $this->available()) {
            return $this->results[$key] = null;
        }

        $connection = $this->logConnection();
        $g = $connection->getQueryGrammar();
        $text = $connection->getDriverName() === 'mysql' ? 'char' : 'text';   // schedule_id เป็น int — เทียบเป็นข้อความ
        $log = $this->logQuery()
            ->where('log_event', (string) config('report.closed.log_event', 'return'))
            ->where(function ($q) use ($code, $g, $text) {
                $q->whereRaw('cast('.$g->wrap('schedule_id')." as $text) = ?", [$code])
                    ->orWhereRaw('cast('.$g->wrap('log_data')." as $text) like ?", ['%{"schedule_id":"'.addcslashes($code, '\\%_').'",%']);
            })
            ->orderByDesc('log_id')
            ->first(['log_id', 'log_data']);

        if (! $log) {
            return $this->results[$key] = null;
        }

        $data = json_decode((string) $log->log_data, true);
        $members = [];
        foreach ((array) (is_array($data) ? ($data['member'] ?? []) : []) as $member) {
            if (! is_array($member)) {
                continue;
            }
            $username = trim((string) ($member['username'] ?? ''));
            if ($username === '') {
                continue;
            }
            $date = trim((string) ($member['date'] ?? ''));
            // ชื่อซ้ำในรายชื่อ = ใช้แถวหลังสุด
            $members[mb_strtolower($username)] = [
                'username' => $username,
                'status' => strtolower(trim((string) ($member['status'] ?? ''))),
                'date' => $date !== '' ? $date : null,
            ];
        }

        return $this->results[$key] = [
            'log_id' => (int) $log->log_id,
            'valid' => is_array($data) && isset($data['member']) && is_array($data['member']),
            'members' => array_values($members),
        ];
    }

    /**
     * RP-28 ตัวเลขของ 1 schedule
     *
     * @return array{registered: int, passed: int, failed: int, absent: int, not_passed: int, percent: ?float}
     */
    public function stats(array $members): array
    {
        $count = fn (string $status) => count(array_filter($members, fn ($m) => $m['status'] === $status));
        $registered = count($members);
        $passed = $count(self::PASS);
        $failed = $count(self::FAIL);
        $absent = $count(self::ABSENT);

        return [
            'registered' => $registered,
            'passed' => $passed,
            'failed' => $failed,
            'absent' => $absent,
            'not_passed' => $failed + $absent,
            'percent' => $registered > 0 ? round($passed * 100 / $registered, 2) : null,
        ];
    }

    /** @return list<array{schedule: Schedule, result: ?array, stats: ?array}> */
    public function build(ReportFilters $f): array
    {
        return $this->schedules($f)->map(function (Schedule $schedule) {
            $result = $this->result($schedule);

            return [
                'schedule' => $schedule,
                'result' => $result,
                'stats' => $result ? $this->stats($result['members']) : null,
            ];
        })->all();
    }

    /**
     * RP-30 รายชื่อของ schedule ตามช่องที่กด (เรียงตามรายชื่อจาก TMS)
     *
     * @return Collection<int, object{username: string, status: string, date: ?string, user: ?object, completed_at: ?string}>
     */
    public function people(Schedule $schedule, string $list): Collection
    {
        $members = $this->result($schedule)['members'] ?? [];
        $members = array_values(array_filter($members, fn ($m) => match ($list) {
            self::PASSED => $m['status'] === self::PASS,
            self::ABSENT_LIST => $m['status'] === self::ABSENT,
            self::NOT_PASSED => in_array($m['status'], [self::FAIL, self::ABSENT], true),
            default => true,
        }));

        $users = $this->matchUsers(array_map(fn ($m) => $m['username'], $members));
        $passDates = $list === self::PASSED ? $this->passDates($schedule, array_filter(array_map(fn ($u) => $u?->id, $users))) : [];

        return collect($members)->map(function ($m) use ($users, $passDates) {
            $user = $users[mb_strtolower($m['username'])] ?? null;

            return (object) [
                'username' => $m['username'],
                'status' => $m['status'],
                'date' => $m['date'],
                'user' => $user,
                // วันที่ผ่าน: วันที่จาก TMS → ถ้าไม่มี ใช้วันที่ผ่านบทเรียนล่าสุดในช่วงอบรม (แบบ Yii)
                'completed_at' => $m['date'] ?? ($user ? ($passDates[(int) $user->id] ?? null) : null),
            ];
        });
    }

    /** แบ่งหน้า / แบ่งไฟล์ PDF ของรายชื่อ (รายชื่ออยู่ในหน่วยความจำ) */
    public function page(Collection $rows, string $mode, int $perPage, ?int $part = null): LengthAwarePaginator|Collection
    {
        if ($mode === LearnerQuery::MODE_EXCEL) {
            return $rows->values();
        }

        $size = $mode === LearnerQuery::MODE_PDF ? $this->learners->pdfRowsPerFile() : $perPage;
        $page = $mode === LearnerQuery::MODE_PDF ? max(1, (int) $part) : LengthAwarePaginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator($rows->forPage($page, $size)->values(), $rows->count(), $size, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);

        return $mode === LearnerQuery::MODE_SCREEN ? $paginator->withQueryString() : $paginator;
    }

    /**
     * RP-29 จับคู่ชื่อผู้ใช้จาก TMS กับ tbl_users: username ตรง → email ตรง → ส่วนหน้า @ ของ email ตรง
     * (ไม่สนตัวพิมพ์เล็กใหญ่; ซ้ำหลายคนเลือกคนที่ status = 1 และ id น้อยสุด)
     *
     * @param  list<string>  $usernames
     * @return array<string, object>  [ชื่อตัวพิมพ์เล็ก => ผู้ใช้]
     */
    public function matchUsers(array $usernames): array
    {
        $names = array_values(array_unique(array_map('mb_strtolower', $usernames)));
        if (! $names) {
            return [];
        }

        $u = $this->learners->users();
        $p = $this->learners->profiles();
        $g = DB::getQueryGrammar();
        $username = 'lower('.$g->wrap("$u.username").')';
        $email = 'lower('.$g->wrap("$u.email").')';
        $local = "lower(split_part({$g->wrap("$u.email")}, '@', 1))";
        $hasEmployeeId = $this->options->hasUserColumn('employee_id');

        $candidates = [];
        foreach (array_chunk($names, max(1, (int) config('report.export.chunk', 500))) as $chunk) {
            $rows = DB::table($u)
                ->leftJoin($p, "$p.user_id", '=', "$u.id")
                ->select(["$u.id", "$u.email", "$u.username", "$u.status", "$p.firstname", "$p.lastname"])
                ->selectRaw($hasEmployeeId ? $g->wrap("$u.employee_id").' as employee_id' : 'null as employee_id')
                ->selectRaw("$username as m_username, $email as m_email, $local as m_local")
                ->where(function ($q) use ($chunk, $username, $email, $local) {
                    $q->whereIn(DB::raw($username), $chunk)
                        ->orWhereIn(DB::raw($email), $chunk)
                        ->orWhereIn(DB::raw($local), $chunk);
                })
                ->get();

            foreach ($rows as $row) {
                foreach ([1 => $row->m_username, 2 => $row->m_email, 3 => $row->m_local] as $tier => $name) {
                    if ($name === null || ! in_array($name, $chunk, true)) {
                        continue;
                    }
                    $rank = [$tier, (string) $row->status === '1' ? 0 : 1, (int) $row->id];
                    if (! isset($candidates[$name]) || $rank < $candidates[$name][0]) {
                        $candidates[$name] = [$rank, $row];
                    }
                }
            }
        }

        return array_map(fn ($c) => $c[1], $candidates);
    }

    /**
     * วันที่ผ่านบทเรียนล่าสุดของหลักสูตร ภายในช่วงอบรม (ใช้เมื่อ TMS ไม่ส่งวันที่มา)
     *
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    private function passDates(Schedule $schedule, array $userIds): array
    {
        $start = ReportFilters::parseDate($schedule->training_date_start);
        $end = ReportFilters::parseDate($schedule->training_date_end);
        $course = $this->scope->courses()->whereKey($schedule->course_id)->first();
        if (! $userIds || ! $start || ! $end || ! $course) {
            return [];
        }

        $learn = (new Learn)->getTable();
        $result = [];
        foreach (array_chunk(array_values(array_unique($userIds)), max(1, (int) config('report.export.chunk', 500))) as $chunk) {
            $rows = DB::table($learn)
                ->select("$learn.user_id")
                ->selectRaw('max('.DB::getQueryGrammar()->wrap("$learn.learn_date").') as passed_at')
                ->where("$learn.lesson_status", 'pass')
                ->whereIn("$learn.lesson_id", $this->scope->lessonsOf($course)->reorder()->select('id'))
                ->whereIn("$learn.user_id", $chunk)
                ->where("$learn.learn_date", '>=', $start->startOfDay()->format('Y-m-d H:i:s'))
                ->where("$learn.learn_date", '<=', $end->endOfDay()->format('Y-m-d H:i:s'))
                ->groupBy("$learn.user_id")
                ->get();
            foreach ($rows as $row) {
                $result[(int) $row->user_id] = (string) $row->passed_at;
            }
        }

        return $result;
    }
}
