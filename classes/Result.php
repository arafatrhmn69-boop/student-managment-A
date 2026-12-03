<?php
declare(strict_types=1);

/**
 * Result — examination marks, grading and the student's marksheet.
 *
 * Grading follows the institute's 10-point scale:
 *   O ≥ 90 · A+ ≥ 80 · A ≥ 70 · B+ ≥ 60 · B ≥ 50 · C ≥ 40 · F below 40.
 */
final class Result extends Model
{
    protected string $table = 'results';

    public const PASS_MARK = 40;

    /** Letter grade, CSS class and grade point for a total out of 100. */
    public static function grade(int $total): array
    {
        if ($total >= 90) {
            return ['letter' => 'O', 'class' => 'grade-a', 'point' => 10];
        }
        if ($total >= 80) {
            return ['letter' => 'A+', 'class' => 'grade-a', 'point' => 9];
        }
        if ($total >= 70) {
            return ['letter' => 'A', 'class' => 'grade-a', 'point' => 8];
        }
        if ($total >= 60) {
            return ['letter' => 'B+', 'class' => 'grade-b', 'point' => 7];
        }
        if ($total >= 50) {
            return ['letter' => 'B', 'class' => 'grade-c', 'point' => 6];
        }
        if ($total >= self::PASS_MARK) {
            return ['letter' => 'C', 'class' => 'grade-c', 'point' => 5];
        }

        return ['letter' => 'F', 'class' => 'grade-f', 'point' => 0];
    }

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * Examinations on record, most recently touched first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function exams(): array
    {
        return $this->fetchAll(
            'SELECT exam,
                    COUNT(*) AS entries,
                    SUM(published) AS published,
                    MAX(updated_at) AS last_update
             FROM results
             GROUP BY exam
             ORDER BY last_update DESC, exam DESC'
        );
    }

    public function latestExam(): ?string
    {
        $value = $this->fetchValue('SELECT exam FROM results ORDER BY updated_at DESC, id DESC LIMIT 1');

        return $value === false || $value === null ? null : (string) $value;
    }

    /**
     * Saved marks of one class for one subject and examination, keyed by student id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function marksFor(int $subjectId, string $exam, int $courseId, int $semester, string $section): array
    {
        $rows = $this->fetchAll(
            'SELECT r.*
             FROM results r
             JOIN students s ON s.id = r.student_id
             WHERE r.subject_id = ? AND r.exam = ?
               AND s.course_id = ? AND s.semester = ? AND s.section = ?',
            [$subjectId, $exam, $courseId, $semester, $section]
        );

        $marks = [];
        foreach ($rows as $row) {
            $marks[(int) $row['student_id']] = $row;
        }

        return $marks;
    }

    /**
     * Everything a student's marksheet needs.
     *
     * Only published results are shown to students.
     *
     * @return array<string, mixed>
     */
    public function marksheet(int $studentId, ?string $exam = null): array
    {
        $exam = $exam !== null && $exam !== '' ? $exam : $this->latestExam();

        $sheet = [
            'exam'        => $exam ?? '',
            'rows'        => [],
            'total_max'   => 0,
            'total'       => 0,
            'credits'     => 0,
            'sgpa'        => 0.0,
            'passed'      => true,
            'result'      => '',
            'rank'        => null,
            'class_size'  => 0,
            'result_date' => null,
        ];

        if ($exam === null) {
            return $sheet;
        }

        $rows = $this->fetchAll(
            'SELECT r.*, sub.code, sub.title, sub.credits, sub.max_theory, sub.max_internal
             FROM results r
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.student_id = ? AND r.exam = ? AND r.published = 1
             ORDER BY sub.code',
            [$studentId, $exam]
        );

        if ($rows === []) {
            return $sheet;
        }

        $weighted = 0.0;
        foreach ($rows as $row) {
            $credits = (int) $row['credits'];
            $grade = self::grade((int) $row['total']);

            $sheet['total_max'] += (int) $row['max_theory'] + (int) $row['max_internal'];
            $sheet['total'] += (int) $row['total'];
            $sheet['credits'] += $credits;
            $weighted += $credits * $grade['point'];

            if ($row['result'] !== 'Pass') {
                $sheet['passed'] = false;
            }

            $lastUpdate = (string) $row['updated_at'];
            if ($sheet['result_date'] === null || $lastUpdate > $sheet['result_date']) {
                $sheet['result_date'] = $lastUpdate;
            }
        }

        $sheet['rows'] = $rows;
        $sheet['sgpa'] = $sheet['credits'] > 0 ? round($weighted / $sheet['credits'], 2) : 0.0;

        if (!$sheet['passed']) {
            $sheet['result'] = 'FAILED · Reappear required';
        } elseif ($sheet['sgpa'] >= 7.5) {
            $sheet['result'] = 'PASSED · First class with distinction';
        } elseif ($sheet['sgpa'] >= 6.0) {
            $sheet['result'] = 'PASSED · First class';
        } elseif ($sheet['sgpa'] >= 5.0) {
            $sheet['result'] = 'PASSED · Second class';
        } else {
            $sheet['result'] = 'PASSED';
        }

        [$sheet['rank'], $sheet['class_size']] = $this->rank($studentId, $exam);

        return $sheet;
    }

    /**
     * Competition rank of a student among classmates in the same examination.
     *
     * @return array{0: int|null, 1: int}
     */
    public function rank(int $studentId, string $exam): array
    {
        $student = $this->fetchOne('SELECT course_id, semester, section FROM students WHERE id = ?', [$studentId]);
        if ($student === null) {
            return [null, 0];
        }

        $rows = $this->fetchAll(
            'SELECT r.student_id, SUM(r.total) AS total
             FROM results r
             JOIN students s ON s.id = r.student_id
             WHERE r.exam = ? AND r.published = 1
               AND s.course_id = ? AND s.semester = ? AND s.section = ?
             GROUP BY r.student_id
             ORDER BY total DESC',
            [$exam, (int) $student['course_id'], (int) $student['semester'], (string) $student['section']]
        );

        $rank = null;
        $position = 0;
        $previous = null;

        foreach ($rows as $index => $row) {
            $total = (int) $row['total'];
            if ($previous === null || $total < $previous) {
                $position = $index + 1; // equal totals share a rank
                $previous = $total;
            }
            if ((int) $row['student_id'] === $studentId) {
                $rank = $position;
                break;
            }
        }

        return [$rank, count($rows)];
    }

    /**
     * Subject-wise outcome summary for the admin "Results" table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function outcomes(string $exam): array
    {
        $rows = $this->fetchAll(
            'SELECT sub.id AS subject_id, sub.code, sub.title, sub.department,
                    COUNT(r.id) AS appeared,
                    SUM(CASE WHEN r.result = \'Pass\' THEN 1 ELSE 0 END) AS passed,
                    AVG(r.total) AS average,
                    SUM(r.published) AS published_count,
                    (SELECT s2.name || \' · \' || r2.total
                       FROM results r2
                       JOIN students s2 ON s2.id = r2.student_id
                      WHERE r2.subject_id = sub.id AND r2.exam = ? AND r2.published = 1
                      ORDER BY r2.total DESC, s2.name ASC
                      LIMIT 1) AS topper
             FROM subjects sub
             JOIN results r ON r.subject_id = sub.id
             WHERE r.exam = ?
             GROUP BY sub.id
             ORDER BY sub.code',
            [$exam, $exam]
        );

        foreach ($rows as $index => $row) {
            $appeared = (int) $row['appeared'];
            $published = (int) $row['published_count'];
            $rows[$index]['pass_pct'] = $appeared > 0 ? round((int) $row['passed'] / $appeared * 100, 1) : 0.0;
            $rows[$index]['average'] = round((float) $row['average'], 1);
            $rows[$index]['state'] = $published === 0 ? 'Under review' : ($published < $appeared ? 'Partly published' : 'Declared');
        }

        return $rows;
    }

    /** Credits passed by a student across every published result. */
    public function creditsEarned(int $studentId): int
    {
        return (int) $this->fetchValue(
            "SELECT COALESCE(SUM(sub.credits), 0)
             FROM results r
             JOIN subjects sub ON sub.id = r.subject_id
             WHERE r.student_id = ? AND r.published = 1 AND r.result = 'Pass'",
            [$studentId]
        );
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * Saves a whole class's marks for one subject and examination.
     * Saving as a draft never un-publishes marks that are already out.
     *
     * @param array<int|string, mixed> $theory   student id => theory marks
     * @param array<int|string, mixed> $internal student id => internal marks
     * @return int number of students saved
     * @throws InvalidArgumentException when a mark is blank or out of range
     */
    public function saveMarks(int $subjectId, string $exam, array $theory, array $internal, bool $publish): int
    {
        $subject = $this->fetchOne('SELECT * FROM subjects WHERE id = ?', [$subjectId]);
        if ($subject === null) {
            throw new InvalidArgumentException('Choose a subject from the list.');
        }

        $exam = $this->cleanString($exam, 80);
        if ($exam === '') {
            throw new InvalidArgumentException('Enter the examination name.');
        }

        $maxTheory = (int) $subject['max_theory'];
        $maxInternal = (int) $subject['max_internal'];
        $now = date('Y-m-d H:i:s');

        $statement = $this->db->prepare(
            'INSERT INTO results
                (student_id, subject_id, exam, theory, internal, total, grade, result, published, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (student_id, subject_id, exam) DO UPDATE SET
                theory     = excluded.theory,
                internal   = excluded.internal,
                total      = excluded.total,
                grade      = excluded.grade,
                result     = excluded.result,
                published  = MAX(results.published, excluded.published),
                updated_at = excluded.updated_at'
        );

        $this->db->beginTransaction();
        try {
            $written = 0;
            $invalid = 0;

            foreach ($theory as $studentId => $theoryMark) {
                $studentId = (int) $studentId;
                if ($studentId <= 0) {
                    continue;
                }

                $theoryMark = is_scalar($theoryMark) && trim((string) $theoryMark) !== '' ? (int) $theoryMark : -1;
                $internalRaw = $internal[$studentId] ?? null;
                $internalMark = is_scalar($internalRaw) && trim((string) $internalRaw) !== '' ? (int) $internalRaw : -1;

                if ($theoryMark < 0 || $theoryMark > $maxTheory || $internalMark < 0 || $internalMark > $maxInternal) {
                    $invalid++;
                    continue;
                }

                $total = $theoryMark + $internalMark;
                $grade = self::grade($total);

                $statement->execute([
                    $studentId,
                    $subjectId,
                    $exam,
                    $theoryMark,
                    $internalMark,
                    $total,
                    $grade['letter'],
                    $total >= self::PASS_MARK ? 'Pass' : 'Fail',
                    $publish ? 1 : 0,
                    $now,
                    $now,
                ]);
                $written++;
            }

            if ($invalid > 0) {
                $this->db->rollBack();
                throw new InvalidArgumentException(
                    $invalid . ' entr' . ($invalid === 1 ? 'y is' : 'ies are')
                    . ' blank or outside the allowed range (theory 0–' . $maxTheory
                    . ', internal 0–' . $maxInternal . '). Nothing was saved.'
                );
            }

            $this->db->commit();

            return $written;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Records or corrects one student's result (admin "Publish result" form).
     *
     * @param array<string, mixed> $input
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input): int
    {
        $studentId = $this->toInt($input['student_id'] ?? 0);
        $subjectId = $this->toInt($input['subject_id'] ?? 0);
        $exam = $this->cleanString($input['exam'] ?? '', 80);
        $published = !empty($input['published']);

        $subject = $subjectId > 0 ? $this->fetchOne('SELECT * FROM subjects WHERE id = ?', [$subjectId]) : null;
        $maxTheory = (int) ($subject['max_theory'] ?? 70);
        $maxInternal = (int) ($subject['max_internal'] ?? 30);

        $data = [
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'exam'       => $exam,
            'theory'     => $this->toInt($input['theory'] ?? -1, -1),
            'internal'   => $this->toInt($input['internal'] ?? -1, -1),
        ];

        $validator = new Validator($data);
        $validator
            ->integer('student_id', 'Student', 1)
            ->integer('subject_id', 'Subject', 1)
            ->required('exam', 'Examination')->maxLength('exam', 'Examination', 80)
            ->integer('theory', 'Theory marks', 0, $maxTheory)
            ->integer('internal', 'Internal marks', 0, $maxInternal);

        if ($studentId > 0 && !$this->rowExists('students', 'id', $studentId)) {
            $validator->add('Choose a student from the list.');
        }
        if ($subjectId > 0 && $subject === null) {
            $validator->add('Choose a subject from the list.');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        $total = $data['theory'] + $data['internal'];
        $grade = self::grade($total);
        $now = date('Y-m-d H:i:s');

        $statement = $this->db->prepare(
            'INSERT INTO results
                (student_id, subject_id, exam, theory, internal, total, grade, result, published, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT (student_id, subject_id, exam) DO UPDATE SET
                theory     = excluded.theory,
                internal   = excluded.internal,
                total      = excluded.total,
                grade      = excluded.grade,
                result     = excluded.result,
                published  = MAX(results.published, excluded.published),
                updated_at = excluded.updated_at'
        );
        $statement->execute([
            $studentId,
            $subjectId,
            $exam,
            $data['theory'],
            $data['internal'],
            $total,
            $grade['letter'],
            $total >= self::PASS_MARK ? 'Pass' : 'Fail',
            $published ? 1 : 0,
            $now,
            $now,
        ]);

        return (int) $this->fetchValue(
            'SELECT id FROM results WHERE student_id = ? AND subject_id = ? AND exam = ?',
            [$studentId, $subjectId, $exam]
        );
    }

    /** Publishes or withdraws every result of one subject in one examination. */
    public function setPublished(int $subjectId, string $exam, bool $published): int
    {
        return $this->execute(
            'UPDATE results SET published = ?, updated_at = ? WHERE subject_id = ? AND exam = ?',
            [$published ? 1 : 0, date('Y-m-d H:i:s'), $subjectId, $exam]
        );
    }

    public function publishAll(string $exam): int
    {
        return $this->execute(
            'UPDATE results SET published = 1, updated_at = ? WHERE exam = ? AND published = 0',
            [date('Y-m-d H:i:s'), $exam]
        );
    }

    public function deleteForSubject(int $subjectId, string $exam): int
    {
        return $this->execute('DELETE FROM results WHERE subject_id = ? AND exam = ?', [$subjectId, $exam]);
    }
}
