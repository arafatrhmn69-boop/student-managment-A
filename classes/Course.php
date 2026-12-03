<?php
declare(strict_types=1);

/**
 * Course — programmes of study (B.Tech CSE, MBA, …).
 * Individual papers inside a programme are Subject records.
 */
final class Course extends Model
{
    protected string $table = 'courses';

    public const LEVELS = ['UG', 'PG', 'Diploma'];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * Programmes with the number of students and subjects in each.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id) AS student_count,
                    (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count
             FROM courses c
             ORDER BY c.id'
        );
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM students s WHERE s.course_id = c.id) AS student_count,
                    (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id = c.id) AS subject_count
             FROM courses c
             WHERE c.id = ?',
            [$id]
        );
    }

    /** @return array<int, string> */
    public function departments(): array
    {
        $rows = $this->fetchAll('SELECT DISTINCT department FROM courses ORDER BY department');

        return array_map(static fn (array $row): string => (string) $row['department'], $rows);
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
        $level = $input['level'] ?? 'UG';

        $data = [
            'code'           => strtoupper($this->cleanString($input['code'] ?? '', 20)),
            'name'           => $this->cleanString($input['name'] ?? '', 160),
            'short_name'     => $this->cleanString($input['short_name'] ?? '', 60),
            'department'     => $this->cleanString($input['department'] ?? '', 80),
            'level'          => is_string($level) && in_array($level, self::LEVELS, true) ? $level : 'UG',
            'duration_years' => $this->toFloat($input['duration_years'] ?? 3, 3.0),
            'semesters'      => $this->toInt($input['semesters'] ?? 6, 6),
            'credits'        => $this->toInt($input['credits'] ?? 120, 120),
            'intake'         => $this->toInt($input['intake'] ?? 60, 60),
            'description'    => $this->cleanText($input['description'] ?? '', 600),
        ];

        $validator = new Validator($data);
        $validator
            ->required('code', 'Programme code')->maxLength('code', 'Programme code', 20)
            ->required('name', 'Programme title')->maxLength('name', 'Programme title', 160)
            ->required('short_name', 'Short name')->maxLength('short_name', 'Short name', 60)
            ->required('department', 'Department')
            ->in('level', 'Level', self::LEVELS)
            ->decimal('duration_years', 'Duration (years)', 0.5, 10)
            ->integer('semesters', 'Semesters', 1, 12)
            ->integer('credits', 'Credits', 0, 400)
            ->integer('intake', 'Intake', 0, 5000)
            ->unique('code', 'Programme code', 'courses', 'code', $id);

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        if ($id !== null && $this->findById($id) === null) {
            throw new InvalidArgumentException('That programme no longer exists.');
        }

        if ($id === null) {
            $data['created_at'] = date('Y-m-d H:i:s');

            return $this->insert($data);
        }

        $this->update($id, $data);

        return $id;
    }

    /**
     * Deletes a programme together with its subjects and routines.
     * Students cannot be orphaned, so a programme with enrolments is refused.
     *
     * @throws InvalidArgumentException when students are still enrolled.
     */
    public function deleteCourse(int $id): bool
    {
        // Students live in their own table, so this count cannot go through Model::count().
        $enrolled = (int) $this->fetchValue('SELECT COUNT(*) FROM students WHERE course_id = ?', [$id]);
        if ($enrolled > 0) {
            throw new InvalidArgumentException(
                'This programme still has ' . $enrolled . ' enrolled student' . ($enrolled === 1 ? '' : 's')
                . '. Move or remove them before deleting it.'
            );
        }

        return $this->delete($id);
    }
}
