<?php
declare(strict_types=1);

/**
 * Attendance — period-wise attendance sheets.
 *
 * One row is one student in one period of one subject on one date.
 * "Present" and "Late" both count as attended; the percentage is
 * attended / held × 100.
 */
final class Attendance extends Model
{
    protected string $table = 'attendance';

    public const STATUSES = ['P', 'A', 'L'];
    public const MINIMUM_PCT = 75.0;

    /* ------------------------------------------------------------------
     | Sheets
     * ------------------------------------------------------------------ */

    /**
     * Saved marks of a sheet, keyed by student id.
     *
     * @return array<int, array{status: string, remark: string}>
     */
    public function sheet(int $subjectId, string $date, int $period, string $section): array
    {
        $rows = $this->fetchAll(
            'SELECT student_id, status, remark
             FROM attendance
             WHERE subject_id = ? AND date = ? AND period = ? AND section = ?',
            [$subjectId, $date, $period, $section]
        );

        $sheet = [];
        foreach ($rows as $row) {
            $sheet[(int) $row['student_id']] = [
                'status' => (string) $row['status'],
                'remark' => (string) $row['remark'],
            ];
        }

        return $sheet;
    }

    /**
     * Saves a whole sheet. Existing marks for the same period are overwritten,
     * so a sheet can be corrected and submitted again.
     *
     * @param array<int|string, mixed> $statuses student id => P|A|L
     * @param array<int|string, mixed> $remarks  student id => remark
     * @return int number of rows written
     */
    public function saveSheet(
        int $subjectId,
        string $date,
        int $period,
        string $section,
        ?int $teacherId,
        array $statuses,
        array $remarks = []
    ): int {
        $now = date('Y-m-d H:i:s');

        $statement = $this->db->prepare(
            'INSERT INTO attendance
                (student_id, subject_id, teacher_id, date, period, section, status, remark, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (student_id, subject_id, date, period) DO UPDATE SET
                status     = excluded.status,
                remark     = excluded.remark,
                section    = excluded.section,
                teacher_id = COALESCE(excluded.teacher_id, attendance.teacher_id),
                updated_at = excluded.updated_at'
        );

        $this->db->beginTransaction();
        try {
            $written = 0;
            foreach ($statuses as $studentId => $status) {
                $studentId = (int) $studentId;
                $status = is_scalar($status) ? strtoupper(trim((string) $status)) : '';
                if ($studentId <= 0 || !in_array($status, self::STATUSES, true)) {
                    continue;
                }

                $remark = $this->cleanString($remarks[$studentId] ?? '', 160);
                $statement->execute([
                    $studentId, $subjectId, $teacherId, $date, $period, $section, $status, $remark, $now, $now,
                ]);
                $written++;
            }
            $this->db->commit();

            return $written;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Individual marks of one session — used by the admin sheet editor.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sessionRecords(int $subjectId, string $date, int $period, string $section): array
    {
        return $this->fetchAll(
            'SELECT a.id, a.student_id, a.status, a.remark, s.roll_no, s.name
             FROM attendance a
             JOIN students s ON s.id = a.student_id
             WHERE a.subject_id = ? AND a.date = ? AND a.period = ? AND a.section = ?
             ORDER BY s.roll_no',
            [$subjectId, $date, $period, $section]
        );
    }

    public function deleteSession(int $subjectId, string $date, int $period, string $section): int
    {
        return $this->execute(
            'DELETE FROM attendance WHERE subject_id = ? AND date = ? AND period = ? AND section = ?',
            [$subjectId, $date, $period, $section]
        );
    }

    /** Records or corrects a single student's mark. */
    public function logException(array $input): int
    {
        $studentId = $this->toInt($input['student_id'] ?? 0);
        $subjectId = $this->toInt($input['subject_id'] ?? 0);
        $period = $this->toInt($input['period'] ?? 1, 1);
        $status = strtoupper($this->cleanString($input['status'] ?? '', 1));
        $date = $this->toDate($input['date'] ?? null, today());

        $validator = new Validator([
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'period'     => $period,
            'status'     => $status,
            'date'       => $date,
        ]);
        $validator
            ->integer('student_id', 'Student', 1)
            ->integer('subject_id', 'Subject', 1)
            ->integer('period', 'Period', 1, 6)
            ->in('status', 'Status', self::STATUSES)
            ->date('date', 'Date');

        $student = $studentId > 0 ? $this->fetchOne('SELECT * FROM students WHERE id = ?', [$studentId]) : null;
        if ($studentId > 0 && $student === null) {
            $validator->add('Choose a student from the list.');
        }
        if ($subjectId > 0 && !$this->rowExists('subjects', 'id', $subjectId)) {
            $validator->add('Choose a subject from the list.');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        $this->saveSheet(
            $subjectId,
            (string) $date,
            $period,
            (string) ($student['section'] ?? ''),
            null,
            [$studentId => $status],
            [$studentId => $this->cleanString($input['remark'] ?? '', 160)]
        );

        return $studentId;
    }

    /* ------------------------------------------------------------------
     | Register (admin)
     * ------------------------------------------------------------------ */

    /**
     * Submitted sessions of one day with present / absent / late counts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sessions(string $date): array
    {
        $rows = $this->fetchAll(
            "SELECT a.date, a.period, a.section, a.subject_id, a.teacher_id,
                    sub.code  AS subject_code,
                    sub.title AS subject_title,
                    t.name    AS teacher_name,
                    COUNT(*) AS total,
                    SUM(CASE WHEN a.status = 'P' THEN 1 ELSE 0 END) AS present,
                    SUM(CASE WHEN a.status = 'A' THEN 1 ELSE 0 END) AS absent,
                    SUM(CASE WHEN a.status = 'L' THEN 1 ELSE 0 END) AS late
             FROM attendance a
             JOIN subjects sub ON sub.id = a.subject_id
             LEFT JOIN teachers t ON t.id = a.teacher_id
             WHERE a.date = ?
             GROUP BY a.date, a.period, a.section, a.subject_id, a.teacher_id
             ORDER BY a.period, sub.code, a.section",
            [$date]
        );

        foreach ($rows as $index => $row) {
            $total = (int) $row['total'];
            $attended = (int) $row['present'] + (int) $row['late'];
            $rows[$index]['attended'] = $attended;
            $rows[$index]['pct'] = $total > 0 ? round($attended / $total * 100, 1) : 0.0;
        }

        return $rows;
    }

    /**
     * Periods that the timetable schedules for a day but nobody has marked yet.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pendingSessions(string $date): array
    {
        return $this->fetchAll(
            'SELECT r.period, r.section, r.subject_id, r.teacher_id,
                    r.course_id, r.semester,
                    sub.code  AS subject_code,
                    sub.title AS subject_title,
                    t.name    AS teacher_name
             FROM routines r
             JOIN subjects sub ON sub.id = r.subject_id
             LEFT JOIN teachers t ON t.id = r.teacher_id
             WHERE r.day = ?
               AND NOT EXISTS (
                    SELECT 1 FROM attendance a
                    WHERE a.date = ? AND a.period = r.period
                      AND a.subject_id = r.subject_id AND a.section = r.section)
             ORDER BY r.period, sub.code, r.section',
            [weekday_name($date), $date]
        );
    }

    /** Most recent date that has any attendance. */
    public function latestDate(): ?string
    {
        $value = $this->fetchValue('SELECT MAX(date) FROM attendance');

        return $value === false || $value === null ? null : (string) $value;
    }

    /**
     * Present / absent / late totals for one day.
     *
     * @return array{total: int, present: int, absent: int, late: int, attended: int, pct: float}
     */
    public function dateSummary(string $date): array
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'P' THEN 1 ELSE 0 END) AS present,
                    SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) AS absent,
                    SUM(CASE WHEN status = 'L' THEN 1 ELSE 0 END) AS late
             FROM attendance
             WHERE date = ?",
            [$date]
        ) ?? [];

        $total = (int) ($row['total'] ?? 0);
        $present = (int) ($row['present'] ?? 0);
        $late = (int) ($row['late'] ?? 0);

        return [
            'total'    => $total,
            'present'  => $present,
            'absent'   => (int) ($row['absent'] ?? 0),
            'late'     => $late,
            'attended' => $present + $late,
            'pct'      => $total > 0 ? round(($present + $late) / $total * 100, 1) : 0.0,
        ];
    }

    /* ------------------------------------------------------------------
     | Institution-wide figures
     * ------------------------------------------------------------------ */

    /** Attendance percentage across every record in the database. */
    public function overallRate(): float
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status IN ('P', 'L') THEN 1 ELSE 0 END) AS attended
             FROM attendance"
        ) ?? [];

        $total = (int) ($row['total'] ?? 0);

        return $total > 0 ? round((int) ($row['attended'] ?? 0) / $total * 100, 1) : 0.0;
    }

    /**
     * Present / absent / late split in percent (for the dashboard doughnut).
     *
     * @return array{present: float, absent: float, late: float}
     */
    public function breakdown(?string $date = null): array
    {
        $row = $date === null
            ? $this->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = 'P' THEN 1 ELSE 0 END) AS present,
                        SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) AS absent,
                        SUM(CASE WHEN status = 'L' THEN 1 ELSE 0 END) AS late
                 FROM attendance"
            )
            : $this->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = 'P' THEN 1 ELSE 0 END) AS present,
                        SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) AS absent,
                        SUM(CASE WHEN status = 'L' THEN 1 ELSE 0 END) AS late
                 FROM attendance WHERE date = ?",
                [$date]
            );

        $total = (int) ($row['total'] ?? 0);
        if ($total === 0) {
            return ['present' => 0.0, 'absent' => 0.0, 'late' => 0.0];
        }

        return [
            'present' => round((int) $row['present'] / $total * 100, 1),
            'absent'  => round((int) $row['absent'] / $total * 100, 1),
            'late'    => round((int) $row['late'] / $total * 100, 1),
        ];
    }

    /**
     * Students whose overall attendance is under the threshold.
     *
     * @return array<int, array<string, mixed>>
     */
    public function studentsBelow(int $threshold = 75): array
    {
        $rows = $this->fetchAll(
            "SELECT s.id, s.roll_no, s.name, s.section, s.semester, s.email,
                    c.short_name AS course_short,
                    COUNT(a.id) AS held,
                    SUM(CASE WHEN a.status IN ('P', 'L') THEN 1 ELSE 0 END) AS attended
             FROM students s
             JOIN courses c ON c.id = s.course_id
             JOIN attendance a ON a.student_id = s.id
             GROUP BY s.id
             HAVING held > 0 AND (attended * 100.0 / held) < ?
             ORDER BY (attended * 100.0 / held) ASC",
            [$threshold]
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['pct'] = round((int) $row['attended'] / (int) $row['held'] * 100, 1);
        }

        return $rows;
    }

    /* ------------------------------------------------------------------
     | One student
     * ------------------------------------------------------------------ */

    /**
     * Totals for a student, optionally limited to a date range.
     *
     * @return array{held: int, present: int, late: int, absent: int, attended: int, pct: float}
     */
    public function studentSummary(int $studentId, ?string $from = null, ?string $to = null): array
    {
        $sql = "SELECT COUNT(*) AS held,
                       SUM(CASE WHEN status = 'P' THEN 1 ELSE 0 END) AS present,
                       SUM(CASE WHEN status = 'L' THEN 1 ELSE 0 END) AS late,
                       SUM(CASE WHEN status = 'A' THEN 1 ELSE 0 END) AS absent
                FROM attendance
                WHERE student_id = ?";
        $params = [$studentId];

        if ($from !== null) {
            $sql .= ' AND date >= ?';
            $params[] = $from;
        }
        if ($to !== null) {
            $sql .= ' AND date <= ?';
            $params[] = $to;
        }

        $row = $this->fetchOne($sql, $params) ?? [];
        $held = (int) ($row['held'] ?? 0);
        $present = (int) ($row['present'] ?? 0);
        $late = (int) ($row['late'] ?? 0);

        return [
            'held'     => $held,
            'present'  => $present,
            'late'     => $late,
            'absent'   => (int) ($row['absent'] ?? 0),
            'attended' => $present + $late,
            'pct'      => $held > 0 ? round(($present + $late) / $held * 100, 1) : 0.0,
        ];
    }

    /**
     * Subject-wise standing of a student.
     *
     * @return array<int, array<string, mixed>>
     */
    public function subjectWise(int $studentId): array
    {
        $rows = $this->fetchAll(
            "SELECT sub.id AS subject_id, sub.code, sub.title, sub.type,
                    COUNT(a.id) AS held,
                    SUM(CASE WHEN a.status = 'P' THEN 1 ELSE 0 END) AS present,
                    SUM(CASE WHEN a.status = 'L' THEN 1 ELSE 0 END) AS late,
                    SUM(CASE WHEN a.status = 'A' THEN 1 ELSE 0 END) AS absent
             FROM attendance a
             JOIN subjects sub ON sub.id = a.subject_id
             WHERE a.student_id = ?
             GROUP BY sub.id
             ORDER BY sub.code",
            [$studentId]
        );

        foreach ($rows as $index => $row) {
            $held = (int) $row['held'];
            $attended = (int) $row['present'] + (int) $row['late'];
            $rows[$index]['attended'] = $attended;
            $rows[$index]['pct'] = $held > 0 ? round($attended / $held * 100, 1) : 0.0;
        }

        return $rows;
    }

    /**
     * Month-by-month attendance, oldest first.
     *
     * @return array<int, array{label: string, held: int, attended: int, pct: float}>
     */
    public function monthly(int $studentId, int $months = 6): array
    {
        $rows = $this->fetchAll(
            "SELECT substr(date, 1, 7) AS ym,
                    COUNT(*) AS held,
                    SUM(CASE WHEN status IN ('P', 'L') THEN 1 ELSE 0 END) AS attended
             FROM attendance
             WHERE student_id = ?
             GROUP BY ym
             ORDER BY ym DESC
             LIMIT ?",
            [$studentId, $months]
        );

        $monthsOut = [];
        foreach (array_reverse($rows) as $row) {
            $held = (int) $row['held'];
            $attended = (int) $row['attended'];
            $monthsOut[] = [
                'label'    => fmt_date($row['ym'] . '-01', 'F Y'),
                'held'     => $held,
                'attended' => $attended,
                'pct'      => $held > 0 ? round($attended / $held * 100, 1) : 0.0,
            ];
        }

        return $monthsOut;
    }

    /**
     * The latest periods a student attended (or missed).
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentForStudent(int $studentId, int $limit = 10): array
    {
        return $this->fetchAll(
            'SELECT a.date, a.period, a.status, a.remark,
                    sub.code  AS subject_code,
                    sub.title AS subject_title,
                    t.name    AS teacher_name
             FROM attendance a
             JOIN subjects sub ON sub.id = a.subject_id
             LEFT JOIN teachers t ON t.id = a.teacher_id
             WHERE a.student_id = ?
             ORDER BY a.date DESC, a.period DESC
             LIMIT ?',
            [$studentId, $limit]
        );
    }
}
