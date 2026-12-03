<?php
declare(strict_types=1);

/**
 * Subject — a paper taught inside a programme (CS-301, MB-212, …).
 */
final class Subject extends Model
{
    protected string $table = 'subjects';

    public const TYPES = [
        'Theory',
        'Theory + tutorial',
        'Theory + laboratory',
        'Theory + project',
        'Practical',
    ];

    public const STATUSES = ['Running', 'New', 'Archived'];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allWithDetails(): array
    {
        return $this->fetchAll(
            'SELECT sub.*,
                    c.short_name AS course_short,
                    c.name       AS course_name,
                    t.name       AS teacher_name
             FROM subjects sub
             JOIN courses c ON c.id = sub.course_id
             LEFT JOIN teachers t ON t.id = sub.teacher_id
             ORDER BY sub.code'
        );
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT sub.*,
                    c.short_name AS course_short,
                    c.name       AS course_name,
                    t.name       AS teacher_name
             FROM subjects sub
             JOIN courses c ON c.id = sub.course_id
             LEFT JOIN teachers t ON t.id = sub.teacher_id
             WHERE sub.id = ?',
            [$id]
        );
    }

    /**
     * Subjects a teacher can mark attendance or enter marks for.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forTeacher(int $teacherId): array
    {
        return $this->fetchAll(
            "SELECT sub.*, c.short_name AS course_short
             FROM subjects sub
             JOIN courses c ON c.id = sub.course_id
             WHERE sub.teacher_id = ? AND sub.status <> 'Archived'
             ORDER BY sub.code",
            [$teacherId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forCourse(int $courseId, ?int $semester = null): array
    {
        $sql = 'SELECT sub.*, t.name AS teacher_name
                FROM subjects sub
                LEFT JOIN teachers t ON t.id = sub.teacher_id
                WHERE sub.course_id = ?';
        $params = [$courseId];

        if ($semester !== null) {
            $sql .= ' AND sub.semester = ?';
            $params[] = $semester;
        }

        return $this->fetchAll($sql . ' ORDER BY sub.semester, sub.code', $params);
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * @param array<string, mixed> $input Raw form values.
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input, ?int $id = null): int
    {
        $type = $input['type'] ?? 'Theory';
        $status = $input['status'] ?? 'Running';
        $teacherId = $this->toInt($input['teacher_id'] ?? 0);

        $data = [
            'code'         => strtoupper($this->cleanString($input['code'] ?? '', 20)),
            'title'        => $this->cleanString($input['title'] ?? '', 160),
            'course_id'    => $this->toInt($input['course_id'] ?? 0),
            'semester'     => $this->toInt($input['semester'] ?? 1, 1),
            'department'   => $this->cleanString($input['department'] ?? '', 80),
            'type'         => is_string($type) && in_array($type, self::TYPES, true) ? $type : 'Theory',
            'credits'      => $this->toInt($input['credits'] ?? 3, 3),
            'teacher_id'   => $teacherId > 0 ? $teacherId : null,
            'max_theory'   => $this->toInt($input['max_theory'] ?? 70, 70),
            'max_internal' => $this->toInt($input['max_internal'] ?? 30, 30),
            'intake'       => $this->toInt($input['intake'] ?? 60, 60),
            'status'       => is_string($status) && in_array($status, self::STATUSES, true) ? $status : 'Running',
        ];

        $validator = new Validator($data);
        $validator
            ->required('code', 'Subject code')->maxLength('code', 'Subject code', 20)
            ->required('title', 'Subject title')->maxLength('title', 'Subject title', 160)
            ->integer('course_id', 'Programme', 1)
            ->integer('semester', 'Semester', 1, 12)
            ->required('department', 'Department')
            ->in('type', 'Type', self::TYPES)
            ->in('status', 'Status', self::STATUSES)
            ->integer('credits', 'Credits', 0, 30)
            ->integer('max_theory', 'Theory maximum', 1, 100)
            ->integer('max_internal', 'Internal maximum', 0, 100)
            ->integer('intake', 'Intake', 0, 5000)
            ->unique('code', 'Subject code', 'subjects', 'code', $id);

        if ($data['max_theory'] + $data['max_internal'] !== 100) {
            $validator->add('Theory maximum plus internal maximum must add up to 100.');
        }
        if (!$this->rowExists('courses', 'id', $data['course_id'])) {
            $validator->add('Choose a programme from the list.');
        }
        if ($teacherId > 0 && !$this->rowExists('teachers', 'id', $teacherId)) {
            $validator->add('Choose a faculty member from the list.');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        if ($id !== null && $this->findById($id) === null) {
            throw new InvalidArgumentException('That subject no longer exists.');
        }

        if ($id === null) {
            $data['created_at'] = date('Y-m-d H:i:s');

            return $this->insert($data);
        }

        $this->update($id, $data);

        return $id;
    }

    /** Deletes the subject; attendance, results and routine slots cascade. */
    public function deleteSubject(int $id): bool
    {
        return $this->delete($id);
    }
}
