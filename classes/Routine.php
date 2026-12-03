<?php
declare(strict_types=1);

/**
 * Routine — the weekly timetable of a class.
 * One row is one teaching period: programme + semester + section + day + period.
 * A slot with no row is free.
 */
final class Routine extends Model
{
    protected string $table = 'routines';

    public const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * Periods of one class, ordered by day and period.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forClass(int $courseId, int $semester, string $section): array
    {
        return $this->fetchAll(
            'SELECT r.*,
                    sub.code  AS subject_code,
                    sub.title AS subject_title,
                    sub.type  AS subject_type,
                    t.name    AS teacher_name
             FROM routines r
             JOIN subjects sub ON sub.id = r.subject_id
             LEFT JOIN teachers t ON t.id = r.teacher_id
             WHERE r.course_id = ? AND r.semester = ? AND r.section = ?
             ORDER BY r.day, r.period',
            [$courseId, $semester, $section]
        );
    }

    /**
     * The timetable as a [day][period] grid for the view.
     *
     * @return array<string, array<int, array<string, mixed>|null>>
     */
    public function grid(int $courseId, int $semester, string $section): array
    {
        $grid = [];
        foreach (self::DAYS as $day) {
            for ($period = 1; $period <= 6; $period++) {
                $grid[$day][$period] = null;
            }
        }

        foreach ($this->forClass($courseId, $semester, $section) as $row) {
            $grid[(string) $row['day']][(int) $row['period']] = $row;
        }

        return $grid;
    }

    /**
     * Every class that has a timetable.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classes(): array
    {
        return $this->fetchAll(
            'SELECT DISTINCT r.course_id, r.semester, r.section, c.short_name AS course_short
             FROM routines r
             JOIN courses c ON c.id = r.course_id
             ORDER BY c.short_name, r.semester, r.section'
        );
    }

    /**
     * Every class that has a timetable, with the number of scheduled periods.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classList(): array
    {
        return $this->fetchAll(
            'SELECT r.course_id, r.semester, r.section,
                    c.short_name AS course_short,
                    c.name       AS course_name,
                    COUNT(*)     AS slots
             FROM routines r
             JOIN courses c ON c.id = r.course_id
             GROUP BY r.course_id, r.semester, r.section
             ORDER BY c.short_name, r.semester, r.section'
        );
    }

    /**
     * Classes a teacher takes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classesForTeacher(int $teacherId): array
    {
        return $this->fetchAll(
            'SELECT DISTINCT r.course_id, r.semester, r.section, c.short_name AS course_short
             FROM routines r
             JOIN courses c ON c.id = r.course_id
             WHERE r.teacher_id = ?
             ORDER BY c.short_name, r.semester, r.section',
            [$teacherId]
        );
    }

    /**
     * Classes in which a subject is actually taught, taken from the timetable.
     * A subject can be shared by several programmes (a common maths paper, for
     * example), so the timetable — not the subject row — decides the roster.
     *
     * @return array<int, array<string, mixed>>
     */
    public function classesForSubject(int $subjectId, ?int $teacherId = null): array
    {
        $sql = 'SELECT DISTINCT r.course_id, r.semester, r.section, c.short_name AS course_short
                FROM routines r
                JOIN courses c ON c.id = r.course_id
                WHERE r.subject_id = ?';
        $params = [$subjectId];

        if ($teacherId !== null) {
            $sql .= ' AND r.teacher_id = ?';
            $params[] = $teacherId;
        }

        return $this->fetchAll($sql . ' ORDER BY c.short_name, r.semester, r.section', $params);
    }

    /**
     * Periods at which a subject meets a class on one weekday.
     *
     * @return array<int, int>
     */
    public function periodsOn(int $courseId, int $semester, string $section, string $day, int $subjectId): array
    {
        $rows = $this->fetchAll(
            'SELECT period FROM routines
             WHERE course_id = ? AND semester = ? AND section = ? AND day = ? AND subject_id = ?
             ORDER BY period',
            [$courseId, $semester, $section, $day, $subjectId]
        );

        return array_map(static fn (array $row): int => (int) $row['period'], $rows);
    }

    /**
     * A teacher's periods on one weekday.
     *
     * @return array<int, array<string, mixed>>
     */
    public function teacherOn(string $day, int $teacherId): array
    {
        return $this->fetchAll(
            'SELECT r.*, sub.code AS subject_code, sub.title AS subject_title
             FROM routines r
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.day = ? AND r.teacher_id = ?
             ORDER BY r.period, r.section',
            [$day, $teacherId]
        );
    }

    public function countForTeacher(int $teacherId): int
    {
        return $this->count('teacher_id = ?', [$teacherId]);
    }

    public function periodsPerWeek(int $courseId, int $semester, string $section): int
    {
        return $this->count('course_id = ? AND semester = ? AND section = ?', [$courseId, $semester, $section]);
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT r.*, sub.code AS subject_code, sub.title AS subject_title, t.name AS teacher_name
             FROM routines r
             JOIN subjects sub ON sub.id = r.subject_id
             LEFT JOIN teachers t ON t.id = r.teacher_id
             WHERE r.id = ?',
            [$id]
        );
    }

    /** First period at which a subject meets a class on a given day. */
    public function periodFor(int $courseId, int $semester, string $section, string $day, int $subjectId): ?int
    {
        $value = $this->fetchValue(
            'SELECT MIN(period) FROM routines
             WHERE course_id = ? AND semester = ? AND section = ? AND day = ? AND subject_id = ?',
            [$courseId, $semester, $section, $day, $subjectId]
        );

        return $value === null || $value === false ? null : (int) $value;
    }

    /**
     * The next period of a class: later today if anything is left, otherwise the
     * first period of the next working day.
     *
     * @return array<string, mixed>|null
     */
    public function nextForClass(int $courseId, int $semester, string $section, ?DateTimeInterface $now = null): ?array
    {
        $now = $now ?? new DateTimeImmutable('now');
        $time = $now->format('H:i');
        $slots = period_slots();
        $rows = $this->forClass($courseId, $semester, $section);

        for ($offset = 0; $offset <= 7; $offset++) {
            $date = $now->modify('+' . $offset . ' days');
            $day = $date->format('D');
            if (!in_array($day, self::DAYS, true)) {
                continue;
            }

            foreach ($rows as $row) {
                if ($row['day'] !== $day) {
                    continue;
                }
                $period = (int) $row['period'];
                if ($offset === 0 && ($slots[$period][0] ?? '00:00') <= $time) {
                    continue; // already started today
                }
                $row['when'] = $offset === 0 ? 'Today' : ($offset === 1 ? 'Tomorrow' : $day);
                $row['start_time'] = $slots[$period][0] ?? '';

                return $row;
            }
        }

        return null;
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * Creates or updates one timetable slot.
     *
     * @param array<string, mixed> $input Raw form values.
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input, ?int $id = null): int
    {
        $day = $input['day'] ?? '';
        $teacherId = $this->toInt($input['teacher_id'] ?? 0);
        $subjectId = $this->toInt($input['subject_id'] ?? 0);

        $data = [
            'course_id'  => $this->toInt($input['course_id'] ?? 0),
            'semester'   => $this->toInt($input['semester'] ?? 1, 1),
            'section'    => strtoupper($this->cleanString($input['section'] ?? '', 20)),
            'day'        => is_string($day) ? $day : '',
            'period'     => $this->toInt($input['period'] ?? 1, 1),
            'subject_id' => $subjectId,
            'room'       => $this->cleanString($input['room'] ?? '', 40),
        ];

        $validator = new Validator($data);
        $validator
            ->integer('course_id', 'Programme', 1)
            ->integer('semester', 'Semester', 1, 12)
            ->required('section', 'Section')->maxLength('section', 'Section', 20)
            ->in('day', 'Day', self::DAYS)
            ->integer('period', 'Period', 1, 6)
            ->integer('subject_id', 'Subject', 1);

        if (!$this->rowExists('courses', 'id', $data['course_id'])) {
            $validator->add('Choose a programme from the list.');
        }

        $subject = $subjectId > 0 ? $this->fetchOne('SELECT * FROM subjects WHERE id = ?', [$subjectId]) : null;
        if ($subjectId > 0 && $subject === null) {
            $validator->add('Choose a subject from the list.');
        }

        if ($teacherId > 0 && !$this->rowExists('teachers', 'id', $teacherId)) {
            $validator->add('Choose a faculty member from the list.');
        }

        $clash = $this->fetchOne(
            'SELECT r.id, sub.code AS subject_code
             FROM routines r
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.course_id = ? AND r.semester = ? AND r.section = ? AND r.day = ? AND r.period = ?',
            [$data['course_id'], $data['semester'], $data['section'], $data['day'], $data['period']]
        );
        if ($clash !== null && (int) $clash['id'] !== $id) {
            $validator->add(
                'That slot already holds ' . $clash['subject_code'] . '. Edit or delete that period first.'
            );
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        // An empty faculty field falls back to the subject's own teacher.
        $data['teacher_id'] = $teacherId > 0 ? $teacherId : ($subject['teacher_id'] ?? null);

        if ($id === null) {
            $data['created_at'] = date('Y-m-d H:i:s');

            return $this->insert($data);
        }

        $this->update($id, $data);

        return $id;
    }

    public function deleteRoutine(int $id): bool
    {
        return $this->delete($id);
    }
}
