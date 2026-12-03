<?php
declare(strict_types=1);

/**
 * Student — enrolment records, class rosters and the student's own data.
 */
final class Student extends Model
{
    protected string $table = 'students';

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    public const STATUSES = ['Active', 'Inactive'];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    public function findByRoll(string $roll): ?array
    {
        return $this->fetchOne('SELECT * FROM students WHERE roll_no = ? LIMIT 1', [trim($roll)]);
    }

    /** One student together with the programme they are enrolled in. */
    public function findWithDetails(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT s.*,
                    c.name       AS course_name,
                    c.short_name AS course_short,
                    c.code       AS course_code,
                    c.credits    AS course_credits,
                    c.semesters  AS course_semesters,
                    c.department AS course_department,
                    c.level      AS course_level
             FROM students s
             JOIN courses c ON c.id = s.course_id
             WHERE s.id = ?',
            [$id]
        );
    }

    /**
     * Every student with attendance percentage and outstanding fees —
     * the data behind the admin "Students" table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allWithStats(): array
    {
        $rows = $this->fetchAll(
            "SELECT s.*,
                    c.name       AS course_name,
                    c.short_name AS course_short,
                    c.department AS course_department,
                    (SELECT COUNT(*) FROM attendance a WHERE a.student_id = s.id) AS periods_held,
                    (SELECT COUNT(*) FROM attendance a
                      WHERE a.student_id = s.id AND a.status IN ('P', 'L')) AS periods_attended,
                    (SELECT COALESCE(SUM(f.amount - f.paid_amount), 0) FROM fees f
                      WHERE f.student_id = s.id) AS fee_due
             FROM students s
             JOIN courses c ON c.id = s.course_id
             ORDER BY s.roll_no"
        );

        foreach ($rows as $index => $row) {
            $held = (int) $row['periods_held'];
            $rows[$index]['attendance_pct'] = $held > 0
                ? round((int) $row['periods_attended'] / $held * 100, 1)
                : 0.0;
        }

        return $rows;
    }

    /**
     * Students of one class, used for the attendance sheet and marks entry.
     *
     * @return array<int, array<string, mixed>>
     */
    public function roster(int $courseId, int $semester, string $section): array
    {
        return $this->fetchAll(
            "SELECT id, roll_no, name, batch_year, photo
             FROM students
             WHERE course_id = ? AND semester = ? AND section = ? AND status = 'Active'
             ORDER BY roll_no",
            [$courseId, $semester, $section]
        );
    }

    /**
     * Distinct classes (programme + semester + section), optionally limited to some programmes.
     *
     * @param array<int, int> $courseIds
     * @return array<int, array<string, mixed>>
     */
    public function classes(array $courseIds = []): array
    {
        $sql = 'SELECT DISTINCT s.course_id, s.semester, s.section, c.short_name AS course_short
                FROM students s
                JOIN courses c ON c.id = s.course_id';
        $params = [];

        if ($courseIds !== []) {
            $sql .= ' WHERE s.course_id IN (' . implode(', ', array_fill(0, count($courseIds), '?')) . ')';
            $params = array_map('intval', $courseIds);
        }

        return $this->fetchAll($sql . ' ORDER BY c.short_name, s.semester, s.section', $params);
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * Creates or updates a student. Passwords are hashed, the optional
     * photo is validated and stored by Upload.
     *
     * @param array<string, mixed> $input      Raw form values.
     * @param int|null             $id         Existing id, or null to create.
     * @param array<string, mixed>|null $photoFile One entry of $_FILES, or null.
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input, ?int $id = null, ?array $photoFile = null): int
    {
        $pin = (string) ($input['pin'] ?? '');
        $status = $input['status'] ?? 'Active';

        $data = [
            'roll_no'        => strtoupper($this->cleanString($input['roll_no'] ?? '', 40)),
            'name'           => $this->cleanString($input['name'] ?? '', 120),
            'email'          => $this->cleanEmail($input['email'] ?? ''),
            'course_id'      => $this->toInt($input['course_id'] ?? 0),
            'semester'       => $this->toInt($input['semester'] ?? 1, 1),
            'section'        => strtoupper($this->cleanString($input['section'] ?? '', 20)),
            'batch_year'     => $this->toInt($input['batch_year'] ?? date('Y'), (int) date('Y')),
            'guardian_name'  => $this->cleanString($input['guardian_name'] ?? '', 120),
            'guardian_phone' => $this->cleanString($input['guardian_phone'] ?? '', 30),
            'phone'          => $this->cleanString($input['phone'] ?? '', 30),
            'blood_group'    => $this->cleanString($input['blood_group'] ?? '', 5),
            'hostel'         => $this->cleanString($input['hostel'] ?? '', 60),
            'library_no'     => $this->cleanString($input['library_no'] ?? '', 30),
            'status'         => is_string($status) && in_array($status, self::STATUSES, true) ? $status : 'Active',
        ];

        // The PIN is validated but never stored in plain text, so it is passed to the
        // validator separately from the row data.
        $validator = new Validator($data + ['pin' => $pin]);
        $validator
            ->required('name', 'Full name')->maxLength('name', 'Full name', 120)
            ->required('roll_no', 'Roll number')->maxLength('roll_no', 'Roll number', 40)
            ->required('email', 'Institute email')->email('email', 'Institute email')
            ->integer('course_id', 'Programme', 1)
            ->integer('semester', 'Semester', 1, 12)
            ->required('section', 'Section')->maxLength('section', 'Section', 20)
            ->integer('batch_year', 'Batch year', 1990, (int) date('Y') + 1)
            ->in('blood_group', 'Blood group', self::BLOOD_GROUPS)
            ->unique('roll_no', 'Roll number', 'students', 'roll_no', $id)
            ->unique('email', 'Institute email', 'students', 'email', $id);

        if ($id === null || $pin !== '') {
            $validator->minLength('pin', 'Portal PIN', 6)->maxLength('pin', 'Portal PIN', 72);
        }

        if (!$this->rowExists('courses', 'id', $data['course_id'])) {
            $validator->add('Choose a programme from the list.');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        $existing = $id !== null ? $this->findById($id) : null;
        if ($id !== null && $existing === null) {
            throw new InvalidArgumentException('That student record no longer exists.');
        }

        $photoName = null;
        if ($photoFile !== null && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $photoName = Upload::photo($photoFile, 'stu');
            } catch (RuntimeException $e) {
                throw new InvalidArgumentException($e->getMessage(), 0, $e);
            }
        }

        try {
            if ($id === null) {
                $data['password_hash'] = password_hash($pin, PASSWORD_DEFAULT);
                $data['photo'] = $photoName;
                $data['created_at'] = date('Y-m-d H:i:s');
                $savedId = $this->insert($data);
            } else {
                if ($pin !== '') {
                    $data['password_hash'] = password_hash($pin, PASSWORD_DEFAULT);
                }
                if ($photoName !== null) {
                    $data['photo'] = $photoName;
                }
                $this->update($id, $data);
                $savedId = $id;
            }
        } catch (Throwable $e) {
            if ($photoName !== null) {
                Upload::delete($photoName); // never leave an orphaned file behind
            }
            throw $e;
        }

        if ($photoName !== null && $existing !== null && !empty($existing['photo'])) {
            Upload::delete((string) $existing['photo']);
        }

        return $savedId;
    }

    /** Removes the student, their photo and (by cascade) their attendance, results and fees. */
    public function deleteStudent(int $id): bool
    {
        $student = $this->findById($id);
        if ($student === null) {
            return false;
        }

        $deleted = $this->delete($id);

        if ($deleted && !empty($student['photo'])) {
            Upload::delete((string) $student['photo']);
        }

        return $deleted;
    }

    /* ------------------------------------------------------------------
     | Display helpers
     * ------------------------------------------------------------------ */

    /** "CSE5-0013" — examination seat number derived from the enrolment. */
    public static function seatNumber(array $student): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', (string) ($student['course_short'] ?? 'ST')) ?: 'ST';
        $prefix = strtoupper(substr($letters, 0, 4));

        return $prefix . (int) ($student['semester'] ?? 1) . '-' . str_pad((string) (int) $student['id'], 4, '0', STR_PAD_LEFT);
    }

    /** "30 Jun 2027" — the ID card is valid until the end of the current academic year. */
    public static function validTill(?DateTimeInterface $on = null): string
    {
        $on = $on ?? new DateTimeImmutable('today');
        $year = (int) $on->format('n') >= 6 ? (int) $on->format('Y') + 1 : (int) $on->format('Y');

        return '30 Jun ' . $year;
    }
}
