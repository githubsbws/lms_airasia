<?php

namespace App\Services\Tracking;

/**
 * แปลงแถวจากฐานข้อมูลเป็นข้อมูลของหน้าต่างรายละเอียด — TR-06, TR-07, TR-08
 *
 * ไม่พึ่ง Laravel (รับ / คืน array) — วันที่ยังเป็นค่าดิบจากฐานข้อมูล ให้ view แปลงผ่าน TrackingFormat
 */
final class TrackingDetail
{
    public const LESSON_PASS = 'pass';
    public const LESSON_LEARNING = 'learning';
    public const LESSON_NONE = 'none';

    /** @var list<string> */
    private array $passValues;

    /**
     * @param  list<string>  $passValues  ค่าใน score_past ที่ถือว่าผ่าน
     * @param  string|null  $learnDateTimezone  เขตเวลาที่ tbl_learn.learn_date เก็บไว้ (db_airasia = UTC); null = ไม่แปลง
     * @param  string  $localTimezone  เขตเวลาของวันที่อื่น ๆ ในฐานข้อมูล (create_date ฯลฯ) — learn_date จะถูกแปลงมาเป็นเขตนี้
     */
    public function __construct(
        array $passValues = ['y'],
        private readonly ?string $learnDateTimezone = null,
        private readonly string $localTimezone = 'Asia/Bangkok',
    ) {
        $this->passValues = array_values(array_map(
            fn ($value) => strtolower(trim((string) $value)),
            $passValues,
        ));
    }

    /**
     * @param  array{
     *     course: array<string, mixed>,
     *     lessons: list<array<string, mixed>>,
     *     learn: list<array<string, mixed>>|null,
     *     scores: list<array<string, mixed>>|null,
     *     manage: list<array<string, mixed>>|null,
     *     course_scores: list<array<string, mixed>>|null,
     *     course_exam: bool|null,
     *     schedules: list<array<string, mixed>>|null,
     *     course_started?: mixed,
     * }  $in  course_started = วันที่กดเริ่มเรียนหลักสูตรครั้งแรก (tbl_log_startcourse.start_date)
     */
    public function build(array $in): array
    {
        $learnRows = $in['learn'] === null ? null : array_map(fn (array $row) => [
            ...$row,
            'learn_date' => $this->learnDate($row['learn_date'] ?? null),
        ], $in['learn']);

        $learnBy = $this->groupBy($learnRows ?? [], 'lesson_id');
        $scoreBy = $this->groupBy($in['scores'] ?? [], 'lesson_id');
        $configured = $this->configuredTests($in['manage'] ?? null);

        $lessons = [];
        $counts = [self::LESSON_PASS => 0, self::LESSON_LEARNING => 0, self::LESSON_NONE => 0];
        $startedAt = $this->valid($in['course_started'] ?? null) ? $in['course_started'] : null;
        $lastAt = $completedAt = null;

        foreach ($in['lessons'] as $lesson) {
            $id = (string) $lesson['id'];
            $learn = $this->learnState($learnBy[$id] ?? []);
            $counts[$learn['status']]++;

            $startedAt = $this->earlier($startedAt, $learn['started_at']);
            $lastAt = $this->later($lastAt, $learn['last_at']);
            $completedAt = $this->later($completedAt, $learn['passed_at']);

            $tests = $this->splitTests($scoreBy[$id] ?? []);

            $lessons[] = [
                'id' => (int) $lesson['id'],
                'no' => $lesson['lesson_no'] ?? null,
                'title' => (string) ($lesson['title'] ?? ''),
                ...$learn,
                'pre' => $this->lessonTest($tests['pre'], $configured, $id, 'pre'),
                'post' => $this->lessonTest($tests['post'], $configured, $id, 'post'),
            ];
        }

        // สอบก่อน / หลังเรียนนับเป็นวันที่เริ่ม (สอบก่อนเรียนก่อนเปิดบทเรียน) และกิจกรรมล่าสุดด้วย
        foreach ($in['scores'] ?? [] as $row) {
            $startedAt = $this->earlier($startedAt, $row['create_date'] ?? null);
            $lastAt = $this->later($lastAt, $row['create_date'] ?? null);
        }

        $exam = $this->courseExam($in);

        foreach ($exam['attempts'] as $attempt) {
            $lastAt = $this->later($lastAt, $attempt['date']);
        }

        $total = count($lessons);
        $passed = $counts[self::LESSON_PASS];

        return [
            'lessons' => $lessons,
            'summary' => [
                'total' => $total,
                'passed' => $passed,
                'learning' => $counts[self::LESSON_LEARNING],
                'not_started' => $counts[self::LESSON_NONE],
                'percent' => $total > 0 ? (int) floor($passed * 100 / $total) : 0,
                'status' => match (true) {
                    $total === 0 => 'no_lessons',
                    $passed === $total => 'complete',
                    $passed > 0 || $counts[self::LESSON_LEARNING] > 0 => 'learning',
                    default => 'not_started',
                },
                'started_at' => $startedAt,
                'last_at' => $lastAt,
                'completed_at' => $total > 0 && $passed === $total ? $completedAt : null,
            ],
            'exam' => $exam,
            'schedules' => array_map(fn (array $row) => [
                'code' => $row['code'] ?? null,
                'start' => $row['training_date_start'] ?? null,
                'end' => $row['training_date_end'] ?? null,
                'registered_at' => $row['register_date'] ?? null,
            ], $in['schedules'] ?? []),
            'tables' => [
                'learn' => $learnRows !== null,
                'score' => $in['scores'] !== null,
                'manage' => $in['manage'] !== null,
                'coursescore' => $in['course_scores'] !== null,
            ],
        ];
    }

    // ------------------------------------------------------------------
    // TR-06 การเรียนรายบทเรียน (กติกาเดียวกับรายงาน RP-07)
    // ------------------------------------------------------------------

    /** มีแถว pass = ผ่าน, มี learning = กำลังเรียน, อย่างอื่น (ไม่มีแถว / สถานะว่าง) = ยังไม่เรียน */
    private function learnState(array $rows): array
    {
        $status = self::LESSON_NONE;
        $startedAt = $lastAt = $passedAt = null;

        foreach ($rows as $row) {
            $state = strtolower(trim((string) ($row['lesson_status'] ?? '')));
            $created = $row['create_date'] ?? null;
            $learned = $row['learn_date'] ?? null;

            if ($state === self::LESSON_PASS) {
                $status = self::LESSON_PASS;
                $passedAt = $this->later($passedAt, $this->valid($learned) ? $learned : $created);
            } elseif ($state === self::LESSON_LEARNING && $status !== self::LESSON_PASS) {
                $status = self::LESSON_LEARNING;
            }

            if ($state !== '') {
                $startedAt = $this->earlier($startedAt, $created);
                $lastAt = $this->later($this->later($lastAt, $created), $learned);
            }
        }

        return [
            'status' => $status,
            'started_at' => $startedAt,
            'last_at' => $lastAt,
            'passed_at' => $status === self::LESSON_PASS ? $passedAt : null,
        ];
    }

    // ------------------------------------------------------------------
    // TR-07 สอบก่อน / หลังเรียน
    // ------------------------------------------------------------------

    /**
     * สอบก่อน / หลังเรียน (กติกาเดียวกัน — db_airasia เก็บ score_past ทั้งสองแบบ และสอบซ้ำได้จนผ่าน):
     * ผ่านครั้งใดก็ได้ = ผ่าน; คะแนนที่แสดง = ครั้งที่ผ่านล่าสุด หรือครั้งล่าสุดถ้ายังไม่ผ่าน
     * ยังไม่มีผล: บทเรียนตั้งข้อสอบประเภทนั้นไว้ = pending, ไม่ได้ตั้ง / ไม่รู้ = none
     */
    private function lessonTest(array $attempts, ?array $configured, string $lessonId, string $type): array
    {
        if ($attempts !== []) {
            $passed = array_values(array_filter($attempts, fn (array $a) => $a['passed']));

            return [
                'state' => $passed !== [] ? 'passed' : 'failed',
                'attempts' => count($attempts),
                'score' => $passed !== [] ? end($passed) : end($attempts),
                'first' => $attempts[0],
                'passed_on' => $passed !== [] ? $passed[0]['no'] : null,
            ];
        }

        return [
            'state' => isset($configured[$lessonId][$type]) ? 'pending' : 'none',
            'attempts' => 0,
            'score' => null,
            'first' => null,
            'passed_on' => null,
        ];
    }

    /** @return array<string, array<string, true>>|null  lesson_id => [pre => true, post => true]; null = ไม่รู้ (ไม่มีตาราง manage) */
    private function configuredTests(?array $rows): ?array
    {
        if ($rows === null) {
            return null;
        }

        $map = [];

        foreach ($rows as $row) {
            $type = strtolower(trim((string) ($row['type'] ?? '')));

            if (in_array($type, ['pre', 'post'], true)) {
                $map[(string) $row['lesson_id']][$type] = true;
            }
        }

        return $map;
    }

    /** @return array{pre: list<array>, post: list<array>} */
    private function splitTests(array $rows): array
    {
        $out = ['pre' => [], 'post' => []];

        foreach ($rows as $row) {
            $type = strtolower(trim((string) ($row['type'] ?? '')));

            if (isset($out[$type])) {
                $out[$type][] = $this->score($row, count($out[$type]) + 1);
            }
        }

        return $out;
    }

    // ------------------------------------------------------------------
    // TR-08 สอบวัดผลหลักสูตร
    // ------------------------------------------------------------------

    private function courseExam(array $in): array
    {
        $rows = $in['course_scores'];
        $attempts = [];

        foreach ($rows ?? [] as $i => $row) {
            $attempts[] = $this->score($row, $i + 1);
        }

        $passedAttempts = array_values(array_filter($attempts, fn (array $a) => $a['passed']));
        $hasExam = $in['course_exam'];
        $amount = (int) ($in['course']['cate_amount'] ?? 0);
        $max = $amount > 0 ? $amount : null;

        $state = match (true) {
            $passedAttempts !== [] => 'passed',
            $attempts !== [] => 'failed',
            $hasExam === true => 'pending',
            default => 'none',
        };

        return [
            'available' => $rows !== null,
            'has_exam' => $hasExam ?? ($attempts !== [] ? true : null),
            'state' => $state,
            'attempts' => $attempts,
            'count' => count($attempts),
            'max' => $max,
            'remaining' => $max !== null && in_array($state, ['failed', 'pending'], true)
                ? max(0, $max - count($attempts))
                : null,
            'score' => $passedAttempts !== [] ? end($passedAttempts) : ($attempts !== [] ? end($attempts) : null),
            'passed_on' => $passedAttempts !== [] ? $passedAttempts[0]['no'] : null,
        ];
    }

    // ------------------------------------------------------------------
    // ส่วนช่วย
    // ------------------------------------------------------------------

    private function score(array $row, int $no): array
    {
        $number = $this->number($row['score_number'] ?? null);
        $total = $this->number($row['score_total'] ?? null);

        return [
            'no' => $no,
            'id' => $row['score_id'] ?? null,
            'number' => $number,
            'total' => $total,
            'percent' => $number !== null && $total !== null && $total > 0
                ? round($number * 100 / $total, 1)
                : null,
            'passed' => $this->isPass($row['score_past'] ?? null),
            'date' => $row['create_date'] ?? null,
        ];
    }

    private function isPass(mixed $value): bool
    {
        if ($value === null || is_bool($value)) {
            return $value === true;
        }

        return in_array(strtolower(trim((string) $value)), $this->passValues, true);
    }

    private function number(mixed $value): int|float|null
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        return $value + 0;
    }

    /** @return array<string, list<array>> */
    private function groupBy(array $rows, string $key): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[(string) ($row[$key] ?? '')][] = $row;
        }

        return $out;
    }

    /**
     * learn_date ของ db_airasia เก็บเป็น UTC (ข้อมูลจริง: learn_date + 7 ชม. ≥ create_date ทุกแถว ตรงกันพอดีเมื่อผ่านทันที)
     * → แปลงเป็นเวลาท้องถิ่น (สตริงไม่มีเขตเวลา แบบเดียวกับ create_date) ก่อนเปรียบเทียบ / แสดง
     */
    private function learnDate(mixed $value): mixed
    {
        if ($this->learnDateTimezone === null || $this->learnDateTimezone === $this->localTimezone || ! $this->valid($value)) {
            return $value;
        }

        try {
            $date = $value instanceof \DateTimeInterface
                ? \DateTimeImmutable::createFromInterface($value)
                : new \DateTimeImmutable((string) $value, new \DateTimeZone($this->learnDateTimezone));

            return $date->setTimezone(new \DateTimeZone($this->localTimezone))->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return $value;
        }
    }

    /** วันที่ใช้ได้ (ไม่ว่าง ไม่ใช่ 0000-00-00 และอ่านออก) */
    public function valid(mixed $value): bool
    {
        return $this->timestamp($value) !== null;
    }

    private function timestamp(mixed $value): ?int
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        if ($value === null || $value === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }

        $time = strtotime((string) $value);

        return $time === false ? null : $time;
    }

    private function later(mixed $a, mixed $b): mixed
    {
        $ta = $this->timestamp($a);
        $tb = $this->timestamp($b);

        if ($tb === null) {
            return $ta === null ? null : $a;
        }

        return $ta === null || $tb > $ta ? $b : $a;
    }

    private function earlier(mixed $a, mixed $b): mixed
    {
        $ta = $this->timestamp($a);
        $tb = $this->timestamp($b);

        if ($tb === null) {
            return $ta === null ? null : $a;
        }

        return $ta === null || $tb < $ta ? $b : $a;
    }
}
