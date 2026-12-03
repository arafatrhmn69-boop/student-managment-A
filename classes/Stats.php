<?php
declare(strict_types=1);

/**
 * Stats — figures for the public home page and the admin dashboard.
 * Every number is read from SQLite at request time; nothing is hard-coded.
 */
final class Stats
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Institution figures shown on index.php.
     *
     * @return array<string, mixed>
     */
    public function institution(): array
    {
        return [
            'students'   => (int) $this->db->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'faculty'    => (int) $this->db->query('SELECT COUNT(*) FROM teachers')->fetchColumn(),
            'attendance' => (new Attendance())->overallRate(),
            'courses'    => (int) $this->db->query('SELECT COUNT(*) FROM courses')->fetchColumn(),
            'notices'    => (int) $this->db->query("SELECT COUNT(*) FROM notices WHERE status = 'Live'")->fetchColumn(),
            'settings'   => (new Setting())->all(),
        ];
    }

    /**
     * Key performance indicators for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $attendance = new Attendance();
        $fees = (new Fee())->totals();

        $date = $attendance->latestDate() ?? today();
        $summary = $attendance->dateSummary($date);

        $statement = $this->db->prepare('SELECT MAX(date) FROM attendance WHERE date < ?');
        $statement->execute([$date]);
        $previousDate = $statement->fetchColumn();
        $previous = is_string($previousDate) && $previousDate !== '' ? $attendance->dateSummary($previousDate) : null;

        $statement = $this->db->prepare('SELECT COUNT(*) FROM students WHERE batch_year >= ?');
        $statement->execute([$this->academicStartYear()]);

        return [
            'students'           => (int) $this->db->query('SELECT COUNT(*) FROM students')->fetchColumn(),
            'new_this_year'      => (int) $statement->fetchColumn(),
            'faculty'            => (int) $this->db->query('SELECT COUNT(*) FROM teachers')->fetchColumn(),
            'departments'        => (int) $this->db->query('SELECT COUNT(DISTINCT department) FROM teachers')->fetchColumn(),
            'subjects'           => (int) $this->db->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
            'attendance_date'    => $date,
            'attendance_pct'     => $summary['pct'],
            'attendance_delta'   => $previous !== null ? round($summary['pct'] - $previous['pct'], 1) : null,
            'attendance_present' => $summary['attended'],
            'attendance_total'   => $summary['total'],
            'attendance_absent'  => $summary['absent'],
            'short_attendance'   => count($attendance->studentsBelow()),
            'fees'               => $fees,
            'live_notices'       => (int) $this->db->query("SELECT COUNT(*) FROM notices WHERE status = 'Live'")->fetchColumn(),
        ];
    }

    /**
     * Series for the four dashboard charts.
     *
     * @return array<string, mixed>
     */
    public function charts(): array
    {
        $attendance = new Attendance();
        $date = $attendance->latestDate() ?? today();
        $split = $attendance->breakdown($date);

        $fees = (new Fee())->monthlyCollection(6);

        $departments = $this->db->query(
            'SELECT c.short_name, COUNT(s.id) AS students
             FROM courses c
             LEFT JOIN students s ON s.course_id = c.id
             GROUP BY c.id
             ORDER BY students DESC, c.short_name'
        )->fetchAll();

        return [
            'enrolment' => $this->enrolmentTrend(),
            'attendance' => [
                'date'   => $date,
                'labels' => ['Present', 'Absent', 'Late'],
                'data'   => [$split['present'], $split['absent'], $split['late']],
            ],
            'fees' => [
                'labels' => array_column($fees, 'label'),
                'data'   => array_map(static fn (array $row): float => round($row['total'] / 100000, 2), $fees),
            ],
            'departments' => [
                'labels' => array_column($departments, 'short_name'),
                'data'   => array_map('intval', array_column($departments, 'students')),
            ],
        ];
    }

    /**
     * Cumulative students on roll by admission year.
     *
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    public function enrolmentTrend(): array
    {
        $rows = $this->db->query('SELECT batch_year, COUNT(*) AS students FROM students GROUP BY batch_year ORDER BY batch_year')
            ->fetchAll();

        $byYear = [];
        foreach ($rows as $row) {
            $byYear[(int) $row['batch_year']] = (int) $row['students'];
        }

        $current = (int) date('Y');
        $from = $byYear !== [] ? min(array_keys($byYear)) : $current;
        $to = max($current, $byYear !== [] ? max(array_keys($byYear)) : $current);

        $labels = [];
        $data = [];
        $running = 0;
        for ($year = $from; $year <= $to; $year++) {
            $running += $byYear[$year] ?? 0;
            $labels[] = (string) $year;
            $data[] = $running;
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * Recent office activity, newest first.
     *
     * @return array<int, array{time: string, label: string, text: string, color: string}>
     */
    public function activity(int $limit = 6): array
    {
        $items = [];

        foreach ($this->db->query("SELECT * FROM notices WHERE status = 'Live' ORDER BY created_at DESC LIMIT 3")->fetchAll() as $notice) {
            $items[] = [
                'time'  => (string) $notice['created_at'],
                'label' => (string) $notice['office'],
                'text'  => 'Circular published — ' . $notice['title'] . '.',
                'color' => 'var(--accent)',
            ];
        }

        foreach ((new Fee())->recentTransactions(3) as $fee) {
            $items[] = [
                'time'  => (string) $fee['updated_at'],
                'label' => 'Accounts',
                'text'  => inr((float) $fee['paid_amount']) . ' received — receipt ' . $fee['receipt_no']
                    . ' issued to ' . $fee['student_name'] . '.',
                'color' => 'var(--green)',
            ];
        }

        $sessions = $this->db->query(
            "SELECT a.date, a.period, a.section, sub.code AS subject_code, MAX(a.updated_at) AS updated_at,
                    COUNT(*) AS total,
                    SUM(CASE WHEN a.status IN ('P', 'L') THEN 1 ELSE 0 END) AS attended
             FROM attendance a
             JOIN subjects sub ON sub.id = a.subject_id
             GROUP BY a.date, a.period, a.section, a.subject_id
             ORDER BY updated_at DESC
             LIMIT 3"
        )->fetchAll();

        foreach ($sessions as $session) {
            $items[] = [
                'time'  => (string) $session['updated_at'],
                'label' => $session['section'] . ' · ' . $session['subject_code'],
                'text'  => 'Attendance sheet submitted for ' . $session['subject_code'] . ', section ' . $session['section']
                    . ' (' . $session['attended'] . ' of ' . $session['total'] . ' present).',
                'color' => 'var(--ink-2)',
            ];
        }

        foreach ($this->db->query('SELECT * FROM students ORDER BY created_at DESC LIMIT 2')->fetchAll() as $student) {
            $items[] = [
                'time'  => (string) $student['created_at'],
                'label' => 'Registrar',
                'text'  => 'Enrolment recorded — ' . $student['name'] . ' (' . $student['roll_no'] . ').',
                'color' => 'var(--accent)',
            ];
        }

        $short = (new Attendance())->studentsBelow();
        if ($short !== []) {
            $items[] = [
                'time'  => date('Y-m-d H:i:s'),
                'label' => 'Class advisor',
                'text'  => count($short) . ' caution notice' . (count($short) === 1 ? '' : 's')
                    . ' issued below ' . (int) Attendance::MINIMUM_PCT . '% attendance.',
                'color' => 'var(--red)',
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['time'], $a['time']));

        return array_slice($items, 0, $limit);
    }

    /** One-line summary for the admin alert bell. */
    public function alertText(): string
    {
        $dashboard = $this->dashboard();
        $fees = $dashboard['fees'];

        $parts = [];
        if ($dashboard['short_attendance'] > 0) {
            $parts[] = $dashboard['short_attendance'] . ' student' . ($dashboard['short_attendance'] === 1 ? '' : 's') . ' below 75% attendance';
        }
        if ($fees['overdue_count'] > 0) {
            $parts[] = $fees['overdue_count'] . ' invoice' . ($fees['overdue_count'] === 1 ? '' : 's') . ' overdue';
        }
        if ($fees['receipts_today'] > 0) {
            $parts[] = $fees['receipts_today'] . ' receipt' . ($fees['receipts_today'] === 1 ? '' : 's') . ' today';
        }

        return $parts === [] ? 'No new alerts · all modules healthy.' : implode(' · ', $parts) . '.';
    }

    /** Calendar year in which the current academic year began. */
    private function academicStartYear(): int
    {
        $year = (int) date('Y');

        return (int) date('n') >= 6 ? $year : $year - 1;
    }
}
