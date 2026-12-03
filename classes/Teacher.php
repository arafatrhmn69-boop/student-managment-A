<?php
declare(strict_types=1);

/**
 * Teacher — faculty records, subject allocation and teaching load.
 */
final class Teacher extends Model
{
    protected string $table = 'teachers';

    public const DEPARTMENTS = [
        'Computer Science',
        'Electronics & Comm.',
        'Management Studies',
        'Mathematics',
        'Data Science',
        'Computer Applications',
        'Applied Sciences',
        'Architecture',
    ];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    public function findByStaffId(string $staffId): ?array
    {
        return $this->fetchOne('SELECT * FROM teachers WHERE staff_id = ? LIMIT 1', [trim($staffId)]);
    }

    /**
     * Every teacher with the subject codes they hold and their weekly period count.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allWithStats(): array
    {
        return $this->fetchAll(
            "SELECT t.*,
                    (SELECT GROUP_CONCAT(code, ', ')
                       FROM (SELECT code FROM subjects WHERE teacher_id = t.id ORDER BY code)) AS subject_codes,
                    (SELECT COUNT(*) FROM routines r WHERE r.teacher_id = t.id) AS classes_per_week
             FROM teachers t
             ORDER BY t.name"
        );
    }

    public function findWithDetails(int $id): ?array
    {
        return $this->fetchOne(
            "SELECT t.*,
                    (SELECT GROUP_CONCAT(code, ', ')
                       FROM (SELECT code FROM subjects WHERE teacher_id = t.id ORDER BY code)) AS subject_codes
             FROM teachers t
             WHERE t.id = ?",
            [$id]
        );
    }

    /**
     * Ids of the subjects currently assigned to a teacher.
     *
     * @return array<int, int>
     */
    public function subjectIds(int $teacherId): array
    {
        $rows = $this->fetchAll('SELECT id FROM subjects WHERE teacher_id = ? ORDER BY code', [$teacherId]);

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    /** @return array<int, string> */
    public function departments(): array
    {
        $rows = $this->fetchAll('SELECT DISTINCT department FROM teachers ORDER BY department');

        return array_map(static fn (array $row): string => (string) $row['department'], $rows);
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * Creates or updates a teacher and re-assigns their subjects.
     *
     * @param array<string, mixed> $input Raw form values (subjects[] holds subject ids).
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input, ?int $id = null): int
    {
        $pin = (string) ($input['pin'] ?? '');
        $department = $this->cleanString($input['department'] ?? '', 80);

        $data = [
            'staff_id'    => strtoupper($this->cleanString($input['staff_id'] ?? '', 30)),
            'name'        => $this->cleanString($input['name'] ?? '', 120),
            'email'       => $this->cleanEmail($input['email'] ?? ''),
            'department'  => $department,
            'designation' => $this->cleanString($input['designation'] ?? '', 80),
            'phone'       => $this->cleanString($input['phone'] ?? '', 30),
        ];

        $subjectIds = [];
        foreach ((array) ($input['subjects'] ?? []) as $value) {
            if (is_scalar($value) && (int) $value > 0) {
                $subjectIds[] = (int) $value;
            }
        }
        $subjectIds = array_values(array_unique($subjectIds));

        // The PIN is validated but never stored in plain text, so it is passed to the
        // validator separately from the row data.
        $validator = new Validator($data + ['pin' => $pin]);
        $validator
            ->required('name', 'Full name')->maxLength('name', 'Full name', 120)
            ->required('staff_id', 'Staff ID')->maxLength('staff_id', 'Staff ID', 30)
            ->required('email', 'Institute email')->email('email', 'Institute email')
            ->required('department', 'Department')
            ->unique('staff_id', 'Staff ID', 'teachers', 'staff_id', $id)
            ->unique('email', 'Institute email', 'teachers', 'email', $id);

        if ($id === null || $pin !== '') {
            $validator->minLength('pin', 'Portal PIN', 6)->maxLength('pin', 'Portal PIN', 72);
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        if ($id !== null && $this->findById($id) === null) {
            throw new InvalidArgumentException('That teacher record no longer exists.');
        }

        $this->db->beginTransaction();
        try {
            if ($id === null) {
                $data['password_hash'] = password_hash($pin, PASSWORD_DEFAULT);
                $data['created_at'] = date('Y-m-d H:i:s');
                $savedId = $this->insert($data);
            } else {
                if ($pin !== '') {
                    $data['password_hash'] = password_hash($pin, PASSWORD_DEFAULT);
                }
                $this->update($id, $data);
                $savedId = $id;
            }

            // Subject allocation: release the old ones, then claim the selected ones.
            $this->execute('UPDATE subjects SET teacher_id = NULL WHERE teacher_id = ?', [$savedId]);
            if ($subjectIds !== []) {
                $this->execute(
                    'UPDATE subjects SET teacher_id = ? WHERE id IN (' . implode(', ', array_fill(0, count($subjectIds), '?')) . ')',
                    array_merge([$savedId], $subjectIds)
                );
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $savedId;
    }

    public function deleteTeacher(int $id): bool
    {
        return $this->delete($id);
    }
}
