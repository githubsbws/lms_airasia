<?php

namespace App\Services\Tracking;

/**
 * คำสั่ง SQL (PostgreSQL) ของระบบติดตามผู้เรียน — TR-02, TR-03, TR-05…TR-08
 *
 * คลาสนี้ไม่พึ่ง Laravel (รับชื่อตาราง → คืน [sql, bindings]) จึงทดสอบกับฐานข้อมูลได้ตรง ๆ;
 * TrackingRepository เป็นคนส่งไปรันด้วย DB::select()
 * ค่าที่มาจากผู้ใช้ / ค่าคงที่ส่งเป็น binding ทั้งหมด (ไม่ต่อ string เข้า SQL)
 *
 * @phpstan-type Sql array{0: string, 1: list<mixed>}
 */
final class TrackingSql
{
    public const ACTIVE = 'y';

    /**
     * @param  array<string, string|null>  $tables  key => ชื่อตารางจริง (รวม prefix tbl_ แล้ว) หรือ null = ไม่มีตาราง
     * @param  array<string, mixed>  $flags  คอลัมน์ที่มีจริง + แหล่งข้อมูลที่ใช้ — ดู TrackingSchema::flags()
     */
    public function __construct(
        private readonly array $tables,
        private readonly array $flags = [],
    ) {}

    // ------------------------------------------------------------------
    // TR-02, TR-03 รายการ ผู้เรียน × หลักสูตร
    // ------------------------------------------------------------------

    /**
     * จำนวนทั้งหมด + แถวของหน้าที่ขอ ในคำสั่งเดียว (คำนวณคู่ผู้เรียน × หลักสูตรรอบเดียว — เร็วกว่านับแยกเกือบเท่าตัว)
     * ได้อย่างน้อย 1 แถวเสมอ: ทุกแถวมี total_rows; หน้าที่ไม่มีข้อมูล = แถวเดียวที่ user_id เป็น NULL
     * (CTE ที่ถูกอ้างสองครั้ง PostgreSQL คำนวณครั้งเดียวเองทุกเวอร์ชัน)
     *
     * @param  list<string>  $terms
     */
    public function listPage(array $terms, int $limit, int $offset): array
    {
        [$from, $bindings] = $this->listFrom($terms);

        $profile = $this->has('profiles');
        $first = $profile ? 'pr.firstname' : 'NULL';
        $last = $profile ? 'pr.lastname' : 'NULL';
        $cate = $this->flag('course_cate_id') ? 'c.cate_id' : 'NULL';

        $base = 'SELECT p.user_id, p.course_id, u.email, u.username, '
            .$first.' AS firstname, '.$last.' AS lastname, c.course_title, '.$cate.' AS cate_id,'
            .' LOWER(COALESCE(NULLIF(TRIM('.$first.'), \'\'), u.username, \'\')) AS sort_name,'
            .' LOWER(COALESCE('.$last.', \'\')) AS sort_last,'
            .' LOWER(COALESCE(c.course_title, \'\')) AS sort_course'
            .$from;

        $sql = 'WITH base AS ('.$base.')'
            .' SELECT t.total_rows, b.user_id, b.course_id, b.email, b.username, b.firstname, b.lastname, b.course_title, b.cate_id'
            .' FROM (SELECT COUNT(*) AS total_rows FROM base) t'
            .' LEFT JOIN LATERAL (SELECT * FROM base'
            .' ORDER BY sort_name, sort_last, sort_course, user_id, course_id LIMIT ? OFFSET ?) b ON TRUE';

        return [$sql, [...$bindings, max(1, $limit), max(0, $offset)]];
    }

    /** ส่วน FROM … WHERE ที่ใช้ร่วมกันทั้งนับและดึงหน้า */
    private function listFrom(array $terms): array
    {
        [$pairs, $bindings] = $this->pairs();

        $sql = ' FROM ('.$pairs.') p'
            .' JOIN '.$this->t('users').' u ON u.id = p.user_id';

        if ($this->has('profiles')) {
            $sql .= ' LEFT JOIN '.$this->t('profiles').' pr ON pr.user_id = u.id';
        }

        $sql .= ' JOIN '.$this->t('course').' c ON c.course_id = p.course_id';

        [$where, $whereBindings] = $this->courseWhere('c');
        [$userWhere, $userBindings] = $this->userWhere('u', $this->flag('active_users_only', true));
        $conditions = [$where, ...$userWhere];
        $bindings = [...$bindings, ...$whereBindings, ...$userBindings];

        foreach ($terms as $term) {
            $like = self::like($term);
            $fields = ['u.email', 'u.username', 'c.course_title'];

            if ($this->has('profiles')) {
                array_unshift($fields, 'pr.firstname', 'pr.lastname');

                if ($this->flag('profiles_en')) {
                    array_push($fields, 'pr.firstname_en', 'pr.lastname_en');
                }
            }

            $conditions[] = '('.implode(' OR ', array_map(
                fn (string $field) => $field." ILIKE ? ESCAPE '!'",
                $fields,
            )).')';
            array_push($bindings, ...array_fill(0, count($fields), $like));
        }

        return [$sql.' WHERE '.implode(' AND ', $conditions), $bindings];
    }

    /**
     * TR-02 คู่ (user_id, course_id) จากทุกแหล่งที่เปิดไว้ — UNION ตัดคู่ซ้ำให้
     * แปลงเป็น BIGINT ทุกแหล่งเพื่อให้ UNION ได้แม้ชนิดคอลัมน์ของแต่ละตารางไม่ตรงกัน
     */
    public function pairs(): array
    {
        $parts = [];
        $bindings = [];

        foreach ($this->flag('sources', []) as $source) {
            switch ($source) {
                case 'auth_course':
                    if ($this->has('auth_course')) {
                        $parts[] = 'SELECT CAST(a.user_id AS BIGINT) AS user_id, CAST(a.course_id AS BIGINT) AS course_id'
                            .' FROM '.$this->t('auth_course').' a WHERE a.user_id IS NOT NULL AND a.course_id IS NOT NULL';
                    }
                    break;

                case 'log_startcourse':
                    if ($this->has('log_startcourse')) {
                        $parts[] = 'SELECT CAST(ls.user_id AS BIGINT), CAST(ls.course_id AS BIGINT)'
                            .' FROM '.$this->t('log_startcourse').' ls WHERE ls.active = ? AND ls.user_id IS NOT NULL AND ls.course_id IS NOT NULL';
                        $bindings[] = self::ACTIVE;
                    }
                    break;

                case 'learn':
                    if ($this->has('learn')) {
                        $parts[] = 'SELECT CAST(l.user_id AS BIGINT), CAST(le.course_id AS BIGINT)'
                            .' FROM '.$this->t('learn').' l JOIN '.$this->t('lesson').' le ON le.id = l.lesson_id'
                            .' WHERE l.lesson_active = ?';
                        $bindings[] = self::ACTIVE;
                    }
                    break;

                case 'score':
                    if ($this->has('score')) {
                        $parts[] = 'SELECT CAST(s.user_id AS BIGINT), CAST(le.course_id AS BIGINT)'
                            .' FROM '.$this->t('score').' s JOIN '.$this->t('lesson').' le ON le.id = s.lesson_id'
                            .' WHERE s.active = ?';
                        $bindings[] = self::ACTIVE;
                    }
                    break;

                case 'coursescore':
                    if ($this->has('coursescore')) {
                        $parts[] = 'SELECT CAST(cs.user_id AS BIGINT), CAST(cs.course_id AS BIGINT)'
                            .' FROM '.$this->t('coursescore').' cs WHERE cs.active = ?';
                        $bindings[] = self::ACTIVE;
                    }
                    break;
            }
        }

        if ($parts === []) {
            return ['SELECT CAST(NULL AS BIGINT) AS user_id, CAST(NULL AS BIGINT) AS course_id WHERE 1 = 0', []];
        }

        // แหล่งเดียวไม่มี UNION ให้ตัดคู่ซ้ำ (เช่นลงทะเบียน schedule เดิมสองครั้ง) → ใช้ DISTINCT แทน
        if (count($parts) === 1) {
            return [preg_replace('/^SELECT /', 'SELECT DISTINCT ', $parts[0]), $bindings];
        }

        return [implode(' UNION ', $parts), $bindings];
    }

    // ------------------------------------------------------------------
    // TR-05…TR-08 รายละเอียดของผู้เรียน 1 คน × หลักสูตร 1 หลักสูตร
    // ------------------------------------------------------------------

    public function course(int $courseId): array
    {
        $cols = 'c.course_id, c.course_title'
            .($this->flag('course_cate_id') ? ', c.cate_id' : ', NULL AS cate_id')
            .($this->flag('course_cate_amount') ? ', c.cate_amount' : ', NULL AS cate_amount');
        [$where, $bindings] = $this->courseWhere('c');

        return [
            'SELECT '.$cols.' FROM '.$this->t('course').' c WHERE c.course_id = ? AND '.$where.' LIMIT 1',
            [$courseId, ...$bindings],
        ];
    }

    /** ผู้ใช้ที่ถูกลบ = ไม่พบ; ผู้ใช้ที่ถูกระงับยังเปิดดูรายละเอียดได้ */
    public function user(int $userId): array
    {
        $profile = $this->has('profiles');
        [$where, $bindings] = $this->userWhere('u', false);

        $sql = 'SELECT u.id, u.email, u.username, '
            .($profile ? 'pr.firstname, pr.lastname' : 'NULL AS firstname, NULL AS lastname')
            .' FROM '.$this->t('users').' u'
            .($profile ? ' LEFT JOIN '.$this->t('profiles').' pr ON pr.user_id = u.id' : '')
            .' WHERE u.id = ?'
            .($where === [] ? '' : ' AND '.implode(' AND ', $where))
            .' LIMIT 1';

        return [$sql, [$userId, ...$bindings]];
    }

    /** บทเรียนที่เปิดใช้ของหลักสูตร เรียงตามลำดับบทเรียน */
    public function lessons(int $courseId): array
    {
        [$where, $bindings] = $this->lessonWhere('le', $courseId);

        return [
            'SELECT le.id, le.title, le.lesson_no FROM '.$this->t('lesson').' le WHERE '.$where
            .' ORDER BY le.lesson_no ASC NULLS LAST, le.id ASC',
            $bindings,
        ];
    }

    /** TR-06 แถวการเรียน (ไม่นับแถวที่ถูก Reset) */
    public function learnRows(int $userId, int $courseId): ?array
    {
        if (! $this->has('learn')) {
            return null;
        }

        [$lessons, $bindings] = $this->lessonIds($courseId);

        return [
            'SELECT l.lesson_id, l.lesson_status, l.create_date, l.learn_date FROM '.$this->t('learn').' l'
            .' WHERE l.user_id = ? AND l.lesson_active = ? AND l.lesson_id IN ('.$lessons.')',
            [$userId, self::ACTIVE, ...$bindings],
        ];
    }

    /** TR-07 ผลสอบก่อน / หลังเรียน เรียงครั้งแรก → ล่าสุด */
    public function scoreRows(int $userId, int $courseId): ?array
    {
        if (! $this->has('score')) {
            return null;
        }

        [$lessons, $bindings] = $this->lessonIds($courseId);

        return [
            'SELECT s.score_id, s.lesson_id, s.type, s.score_number, s.score_total, s.score_past, s.create_date'
            .' FROM '.$this->t('score').' s'
            .' WHERE s.user_id = ? AND s.active = ? AND s.lesson_id IN ('.$lessons.')'
            .' ORDER BY s.create_date ASC NULLS FIRST, s.score_id ASC',
            [$userId, self::ACTIVE, ...$bindings],
        ];
    }

    /** TR-07 บทเรียนไหนตั้งข้อสอบก่อน / หลังเรียนไว้ (tbl_manage: id = บทเรียน) */
    public function manageRows(int $courseId): ?array
    {
        if (! $this->has('manage')) {
            return null;
        }

        [$lessons, $bindings] = $this->lessonIds($courseId);

        return [
            'SELECT DISTINCT m.id AS lesson_id, m.type FROM '.$this->t('manage').' m'
            .' WHERE m.active = ? AND m.id IN ('.$lessons.')',
            [self::ACTIVE, ...$bindings],
        ];
    }

    /** TR-08 ผลสอบวัดผลหลักสูตร เรียงครั้งแรก → ล่าสุด */
    public function courseScores(int $userId, int $courseId): ?array
    {
        if (! $this->has('coursescore')) {
            return null;
        }

        return [
            'SELECT cs.score_id, cs.score_number, cs.score_total, cs.score_past, cs.create_date'
            .' FROM '.$this->t('coursescore').' cs'
            .' WHERE cs.user_id = ? AND cs.course_id = ? AND cs.active = ?'
            .' ORDER BY cs.create_date ASC NULLS FIRST, cs.score_id ASC',
            [$userId, $courseId, self::ACTIVE],
        ];
    }

    /** TR-08 หลักสูตรมีข้อสอบวัดผลไหม (ชุดข้อสอบหลักสูตร active ที่มีข้อสอบ active) */
    public function courseExam(int $courseId): ?array
    {
        if (! $this->has('course_group')) {
            return null;
        }

        $sql = 'SELECT 1 AS found FROM '.$this->t('course_group').' g WHERE g.course_id = ? AND g.active = ?';
        $bindings = [$courseId, self::ACTIVE];

        if ($this->has('course_question')) {
            $sql .= ' AND EXISTS (SELECT 1 FROM '.$this->t('course_question').' q'
                .' WHERE q.group_id = g.group_id AND q.active = ?)';
            $bindings[] = self::ACTIVE;
        }

        return [$sql.' LIMIT 1', $bindings];
    }

    /** TR-05 วันที่กดเริ่มเรียนหลักสูตรครั้งแรก (tbl_log_startcourse.start_date, ไม่นับที่ถูก Reset) */
    public function courseStarted(int $userId, int $courseId): ?array
    {
        if (! $this->has('log_startcourse') || ! $this->flag('log_startcourse_start_date')) {
            return null;
        }

        return [
            'SELECT MIN(ls.start_date) AS start_date FROM '.$this->t('log_startcourse').' ls'
            .' WHERE ls.user_id = ? AND ls.course_id = ? AND ls.active = ?',
            [$userId, $courseId, self::ACTIVE],
        ];
    }

    /** TR-05 การลงทะเบียน schedule (tbl_auth_course.schedule_id = tbl_schedule.id — สมมติฐานเดียวกับชุด Reset / Report) */
    public function schedules(int $userId, int $courseId): ?array
    {
        if (! $this->has('auth_course')) {
            return null;
        }

        if ($this->has('schedule')) {
            $sql = 'SELECT s.schedule_id AS code, s.training_date_start, s.training_date_end, MIN(a.register_date) AS register_date'
                .' FROM '.$this->t('auth_course').' a'
                .' LEFT JOIN '.$this->t('schedule').' s ON s.id = a.schedule_id'
                .' WHERE a.user_id = ? AND a.course_id = ?'
                .' GROUP BY s.id, s.schedule_id, s.training_date_start, s.training_date_end'
                .' ORDER BY s.training_date_start DESC NULLS LAST, MIN(a.register_date) DESC NULLS LAST';
        } else {
            $sql = 'SELECT NULL AS code, NULL AS training_date_start, NULL AS training_date_end, MIN(a.register_date) AS register_date'
                .' FROM '.$this->t('auth_course').' a WHERE a.user_id = ? AND a.course_id = ?'
                .' HAVING COUNT(*) > 0';
        }

        return [$sql, [$userId, $courseId]];
    }

    // ------------------------------------------------------------------
    // ส่วนช่วย
    // ------------------------------------------------------------------

    /** คำค้นแบบ "มีคำนี้อยู่ตรงไหนก็ได้" — % _ ! เป็นตัวอักษรธรรมดา (ESCAPE '!') */
    public static function like(string $term): string
    {
        return '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
    }

    /** หลักสูตรที่เปิดใช้ และไม่ใช่แถวภาษาอื่นที่ค้างจาก Yii */
    private function courseWhere(string $alias): array
    {
        $sql = $alias.'.active = ?';
        $bindings = [self::ACTIVE];

        if ($this->flag('course_parent_id')) {
            $sql .= ' AND '.$alias.'.parent_id = ?';
            $bindings[] = 0;
        }

        return ['('.$sql.')', $bindings];
    }

    /** @return array{0: list<string>, 1: list<mixed>} */
    private function userWhere(string $alias, bool $activeOnly): array
    {
        $conditions = [];
        $bindings = [];

        if ($this->flag('users_del_status')) {
            $conditions[] = '('.$alias.'.del_status IS NULL OR '.$alias.'.del_status <> ?)';
            $bindings[] = 1;
        }

        if ($activeOnly && $this->flag('users_status')) {
            $conditions[] = $alias.'.status = ?';
            $bindings[] = 1;
        }

        return [$conditions, $bindings];
    }

    private function lessonWhere(string $alias, int $courseId): array
    {
        $sql = $alias.'.course_id = ? AND '.$alias.'.active = ?';
        $bindings = [$courseId, self::ACTIVE];

        if ($this->flag('lesson_parent_id')) {
            $sql .= ' AND '.$alias.'.parent_id = ?';
            $bindings[] = 0;
        }

        return [$sql, $bindings];
    }

    private function lessonIds(int $courseId): array
    {
        [$where, $bindings] = $this->lessonWhere('le', $courseId);

        return ['SELECT le.id FROM '.$this->t('lesson').' le WHERE '.$where, $bindings];
    }

    private function has(string $key): bool
    {
        return ! empty($this->tables[$key]);
    }

    private function flag(string $key, mixed $default = false): mixed
    {
        return $this->flags[$key] ?? $default;
    }

    /** ชื่อตารางแบบมีเครื่องหมายคำพูด (รองรับ schema.table) */
    private function t(string $key): string
    {
        $name = $this->tables[$key] ?? null;

        if (! $name) {
            throw new \LogicException("Tracking: table [{$key}] is not available.");
        }

        return implode('.', array_map(
            fn (string $part) => '"'.str_replace('"', '""', $part).'"',
            explode('.', $name),
        ));
    }
}
