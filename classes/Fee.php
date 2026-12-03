<?php
declare(strict_types=1);

/**
 * Fee — invoices, payments and the student's fee ledger.
 */
final class Fee extends Model
{
    protected string $table = 'fees';

    public const CATEGORIES = [
        'Tuition',
        'Hostel',
        'Transport',
        'Examination',
        'Library & laboratory',
        'Other',
    ];

    public const MODES = ['UPI', 'Net banking', 'Card', 'Cheque', 'Cash', 'Demand draft', 'Online'];

    /** Paid, Part paid or Due for an amount and the sum received so far. */
    public static function statusFor(float $amount, float $paid): string
    {
        if ($paid >= $amount - 0.005) {
            return 'Paid';
        }

        return $paid > 0 ? 'Part paid' : 'Due';
    }

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * Every invoice with its student, newest due date first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function allWithStudent(): array
    {
        return $this->fetchAll(
            'SELECT f.*, s.roll_no, s.name AS student_name, s.section, c.short_name AS course_short,
                    CASE WHEN f.status <> \'Paid\' AND f.due_date < ? THEN 1 ELSE 0 END AS is_overdue
             FROM fees f
             JOIN students s ON s.id = f.student_id
             JOIN courses c ON c.id = s.course_id
             ORDER BY f.due_date DESC, f.id DESC',
            [today()]
        );
    }

    public function findWithStudent(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT f.*, s.roll_no, s.name AS student_name, s.section, c.short_name AS course_short,
                    CASE WHEN f.status <> \'Paid\' AND f.due_date < ? THEN 1 ELSE 0 END AS is_overdue
             FROM fees f
             JOIN students s ON s.id = f.student_id
             JOIN courses c ON c.id = s.course_id
             WHERE f.id = ?',
            [today(), $id]
        );
    }

    /**
     * The ledger of one student.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forStudent(int $studentId): array
    {
        return $this->fetchAll(
            'SELECT f.*,
                    CASE WHEN f.status <> \'Paid\' AND f.due_date < ? THEN 1 ELSE 0 END AS is_overdue
             FROM fees f
             WHERE f.student_id = ?
             ORDER BY f.due_date ASC, f.id ASC',
            [today(), $studentId]
        );
    }

    /**
     * Billed / paid / outstanding totals of one student plus the next unpaid invoice.
     *
     * @return array<string, mixed>
     */
    public function summary(int $studentId): array
    {
        $row = $this->fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS billed,
                    COALESCE(SUM(paid_amount), 0) AS paid,
                    COALESCE(SUM(amount - paid_amount), 0) AS due,
                    SUM(CASE WHEN status <> \'Paid\' AND due_date < ? THEN 1 ELSE 0 END) AS overdue
             FROM fees
             WHERE student_id = ?',
            [today(), $studentId]
        ) ?? [];

        $next = $this->fetchOne(
            "SELECT * FROM fees
             WHERE student_id = ? AND status <> 'Paid'
             ORDER BY due_date ASC, id ASC
             LIMIT 1",
            [$studentId]
        );

        return [
            'billed'  => (float) ($row['billed'] ?? 0),
            'paid'    => (float) ($row['paid'] ?? 0),
            'due'     => (float) ($row['due'] ?? 0),
            'overdue' => (int) ($row['overdue'] ?? 0),
            'next'    => $next,
        ];
    }

    /**
     * Institute-wide totals for the admin KPI cards.
     *
     * @return array<string, mixed>
     */
    public function totals(): array
    {
        $row = $this->fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS billed,
                    COALESCE(SUM(paid_amount), 0) AS collected,
                    COALESCE(SUM(amount - paid_amount), 0) AS outstanding,
                    SUM(CASE WHEN status <> \'Paid\' AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count,
                    SUM(CASE WHEN status <> \'Paid\' THEN 1 ELSE 0 END) AS unpaid_count,
                    SUM(CASE WHEN paid_date = ? THEN 1 ELSE 0 END) AS receipts_today,
                    COALESCE(SUM(CASE WHEN paid_date = ? THEN paid_amount ELSE 0 END), 0) AS receipts_today_amount
             FROM fees',
            [today(), today(), today()]
        ) ?? [];

        $billed = (float) ($row['billed'] ?? 0);
        $collected = (float) ($row['collected'] ?? 0);

        return [
            'billed'               => $billed,
            'collected'            => $collected,
            'outstanding'          => (float) ($row['outstanding'] ?? 0),
            'overdue_count'        => (int) ($row['overdue_count'] ?? 0),
            'unpaid_count'         => (int) ($row['unpaid_count'] ?? 0),
            'receipts_today'       => (int) ($row['receipts_today'] ?? 0),
            'receipts_today_amount'=> (float) ($row['receipts_today_amount'] ?? 0),
            'collected_pct'        => $billed > 0 ? round($collected / $billed * 100, 1) : 0.0,
        ];
    }

    /**
     * Money received in each of the last months (oldest first).
     *
     * @return array<int, array{label: string, total: float}>
     */
    public function monthlyCollection(int $months = 6): array
    {
        $start = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');

        $rows = $this->fetchAll(
            'SELECT substr(paid_date, 1, 7) AS ym, SUM(paid_amount) AS total
             FROM fees
             WHERE paid_date IS NOT NULL AND paid_date >= ?
             GROUP BY ym',
            [$start->format('Y-m-d')]
        );

        $byMonth = [];
        foreach ($rows as $row) {
            $byMonth[(string) $row['ym']] = (float) $row['total'];
        }

        $series = [];
        for ($index = 0; $index < $months; $index++) {
            $month = $start->modify('+' . $index . ' months');
            $series[] = [
                'label' => $month->format('M'),
                'total' => $byMonth[$month->format('Y-m')] ?? 0.0,
            ];
        }

        return $series;
    }

    /**
     * Latest payments for the dashboard.
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentTransactions(int $limit = 6): array
    {
        return $this->fetchAll(
            'SELECT f.*, s.roll_no, s.name AS student_name
             FROM fees f
             JOIN students s ON s.id = f.student_id
             WHERE f.paid_amount > 0
             ORDER BY f.paid_date DESC, f.id DESC
             LIMIT ?',
            [$limit]
        );
    }

    /**
     * Unpaid invoices whose due date has passed.
     *
     * @return array<int, array<string, mixed>>
     */
    public function overdue(int $limit = 20): array
    {
        return $this->fetchAll(
            "SELECT f.*, s.roll_no, s.name AS student_name
             FROM fees f
             JOIN students s ON s.id = f.student_id
             WHERE f.status <> 'Paid' AND f.due_date < ?
             ORDER BY f.due_date ASC
             LIMIT ?",
            [today(), $limit]
        );
    }

    /* ------------------------------------------------------------------
     | Writes
     * ------------------------------------------------------------------ */

    /**
     * Creates or edits an invoice.
     *
     * @param array<string, mixed> $input Raw form values.
     * @throws InvalidArgumentException on the first validation problem.
     */
    public function save(array $input, ?int $id = null): int
    {
        $category = $input['category'] ?? 'Tuition';
        $mode = $input['mode'] ?? '';

        $data = [
            'student_id'  => $this->toInt($input['student_id'] ?? 0),
            'description' => $this->cleanString($input['description'] ?? '', 160),
            'category'    => is_string($category) && in_array($category, self::CATEGORIES, true) ? $category : 'Other',
            'amount'      => $this->toFloat($input['amount'] ?? 0),
            'paid_amount' => $this->toFloat($input['paid_amount'] ?? 0),
            'due_date'    => $this->toDate($input['due_date'] ?? null, today()),
            'paid_date'   => $this->toDate($input['paid_date'] ?? null),
            'mode'        => is_string($mode) && in_array($mode, self::MODES, true) ? $mode : '',
        ];

        $validator = new Validator($data);
        $validator
            ->integer('student_id', 'Student', 1)
            ->required('description', 'Description')->maxLength('description', 'Description', 160)
            ->decimal('amount', 'Amount', 1, 10000000)
            ->decimal('paid_amount', 'Amount received', 0, 10000000, false)
            ->date('due_date', 'Due date')
            ->date('paid_date', 'Paid date', false);

        if (!$this->rowExists('students', 'id', $data['student_id'])) {
            $validator->add('Choose a student from the list.');
        }
        if ($data['paid_amount'] > $data['amount'] + 0.005) {
            $validator->add('Amount received cannot be more than the invoice amount.');
        }

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        if ($id !== null && $this->findById($id) === null) {
            throw new InvalidArgumentException('That invoice no longer exists.');
        }

        $existing = $id !== null ? $this->findById($id) : null;

        if ($data['paid_amount'] > 0 && $data['paid_date'] === null) {
            $data['paid_date'] = today();
        }
        if ($data['paid_amount'] <= 0) {
            $data['paid_date'] = null;
            $data['mode'] = '';
        }

        $data['status'] = self::statusFor($data['amount'], $data['paid_amount']);
        $data['updated_at'] = date('Y-m-d H:i:s');

        if ($id === null) {
            $data['invoice_no'] = $this->nextInvoiceNo();
            $data['receipt_no'] = $data['paid_amount'] > 0 ? $this->nextReceiptNo() : null;
            $data['created_at'] = date('Y-m-d H:i:s');

            return $this->insert($data);
        }

        if ($data['paid_amount'] > 0 && empty($existing['receipt_no'])) {
            $data['receipt_no'] = $this->nextReceiptNo();
        }
        if ($data['paid_amount'] <= 0) {
            $data['receipt_no'] = null;
        }

        $this->update($id, $data);

        return $id;
    }

    /**
     * Adds a payment to an invoice.
     *
     * @return bool false when the invoice is unknown or already settled
     */
    public function recordPayment(int $id, float $amount, string $mode, ?string $date = null): bool
    {
        $fee = $this->findById($id);
        if ($fee === null) {
            return false;
        }

        $balance = (float) $fee['amount'] - (float) $fee['paid_amount'];
        if ($balance <= 0.005 || $amount <= 0) {
            return false;
        }

        $received = min($amount, $balance);
        $paid = (float) $fee['paid_amount'] + $received;
        $mode = in_array($mode, self::MODES, true) ? $mode : 'Online';

        $this->update($id, [
            'paid_amount' => $paid,
            'paid_date'   => $this->toDate($date, today()),
            'mode'        => $mode,
            'receipt_no'  => !empty($fee['receipt_no']) ? $fee['receipt_no'] : $this->nextReceiptNo(),
            'status'      => self::statusFor((float) $fee['amount'], $paid),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    /**
     * A student settles one of their own invoices from the portal.
     *
     * @return string the receipt number
     * @throws InvalidArgumentException when the invoice is not theirs or is already paid
     */
    public function payFromPortal(int $feeId, int $studentId): string
    {
        $fee = $this->fetchOne('SELECT * FROM fees WHERE id = ? AND student_id = ?', [$feeId, $studentId]);
        if ($fee === null) {
            throw new InvalidArgumentException('That invoice does not belong to your account.');
        }
        if ($fee['status'] === 'Paid') {
            throw new InvalidArgumentException('That invoice is already settled.');
        }

        $this->recordPayment($feeId, (float) $fee['amount'] - (float) $fee['paid_amount'], 'Online');

        return (string) $this->fetchValue('SELECT receipt_no FROM fees WHERE id = ?', [$feeId]);
    }

    public function deleteFee(int $id): bool
    {
        return $this->delete($id);
    }

    /* ------------------------------------------------------------------
     | Numbering
     * ------------------------------------------------------------------ */

    public function nextInvoiceNo(): string
    {
        return $this->nextNumber('INV');
    }

    public function nextReceiptNo(): string
    {
        return $this->nextNumber('RC');
    }

    private function nextNumber(string $prefix): string
    {
        $column = $prefix === 'INV' ? 'invoice_no' : 'receipt_no';
        $year = date('Y');
        $highest = 0;

        foreach ($this->fetchAll('SELECT ' . $column . ' AS number FROM fees WHERE ' . $column . ' LIKE ?', [$prefix . '-' . $year . '-%']) as $row) {
            $sequence = (int) substr((string) $row['number'], strrpos((string) $row['number'], '-') + 1);
            $highest = max($highest, $sequence);
        }

        do {
            $highest++;
            $candidate = sprintf('%s-%s-%04d', $prefix, $year, $highest);
            $taken = $this->fetchValue('SELECT 1 FROM fees WHERE ' . $column . ' = ? LIMIT 1', [$candidate]) !== false;
        } while ($taken);

        return $candidate;
    }
}
