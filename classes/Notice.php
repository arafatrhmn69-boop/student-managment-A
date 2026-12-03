<?php
declare(strict_types=1);

/**
 * Notice — circulars issued by the registrar and shown on the public
 * notice board and inside both portals.
 */
final class Notice extends Model
{
    protected string $table = 'notices';

    public const CATEGORIES = ['Academic', 'Event', 'Admin', 'Urgent'];
    public const STATUSES = ['Live', 'Scheduled', 'Archived'];
    public const AUDIENCES = ['All students', 'All members', 'Faculty only', 'Sem 1 & 3', 'Sem 3 & 5', 'Final year'];

    /* ------------------------------------------------------------------
     | Reads
     * ------------------------------------------------------------------ */

    /**
     * Newest notices with a given status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 6, string $status = 'Live'): array
    {
        return $this->fetchAll(
            'SELECT * FROM notices WHERE status = ? ORDER BY issued_on DESC, id DESC LIMIT ?',
            [$status, $limit]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allOrdered(): array
    {
        return $this->fetchAll('SELECT * FROM notices ORDER BY issued_on DESC, id DESC');
    }

    /**
     * Live circulars addressed to students.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forStudents(int $limit = 12): array
    {
        return $this->fetchAll(
            "SELECT * FROM notices
             WHERE status = 'Live' AND audience <> 'Faculty only'
             ORDER BY issued_on DESC, id DESC
             LIMIT ?",
            [$limit]
        );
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
        $category = $input['category'] ?? 'Academic';
        $status = $input['status'] ?? 'Live';

        $data = [
            'title'     => $this->cleanString($input['title'] ?? '', 200),
            'category'  => is_string($category) && in_array($category, self::CATEGORIES, true) ? $category : 'Academic',
            'office'    => $this->cleanString($input['office'] ?? '', 80),
            'audience'  => $this->cleanString($input['audience'] ?? '', 60),
            'body'      => $this->cleanText($input['body'] ?? '', 5000),
            'status'    => is_string($status) && in_array($status, self::STATUSES, true) ? $status : 'Live',
            'issued_on' => $this->toDate($input['issued_on'] ?? null, today()),
        ];

        $validator = new Validator($data);
        $validator
            ->required('title', 'Notice title')->maxLength('title', 'Notice title', 200)
            ->in('category', 'Category', self::CATEGORIES)
            ->required('office', 'Issuing office')
            ->required('audience', 'Audience')
            ->required('body', 'Circular text')
            ->in('status', 'Status', self::STATUSES)
            ->date('issued_on', 'Issue date');

        if ($validator->fails()) {
            throw new InvalidArgumentException((string) $validator->first());
        }

        if ($id === null) {
            $data['ref_no'] = $this->nextRef();
            $data['reads'] = 0;
            $data['created_at'] = date('Y-m-d H:i:s');

            return $this->insert($data);
        }

        if ($this->findById($id) === null) {
            throw new InvalidArgumentException('That notice no longer exists.');
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->update($id, $data);

        return $id;
    }

    public function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true) || $this->findById($id) === null) {
            return false;
        }

        return $this->update($id, ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function deleteNotice(int $id): bool
    {
        return $this->delete($id);
    }

    /** Counts one more reader of a circular. */
    public function markRead(int $id): void
    {
        $this->execute('UPDATE notices SET reads = reads + 1 WHERE id = ?', [$id]);
    }

    /** Next reference such as NOT/2026/129. */
    public function nextRef(): string
    {
        $year = date('Y');
        $sequence = (int) $this->fetchValue('SELECT COALESCE(MAX(id), 0) FROM notices') + 1;

        do {
            $candidate = sprintf('NOT/%s/%03d', $year, $sequence);
            $taken = $this->fetchValue('SELECT 1 FROM notices WHERE ref_no = ? LIMIT 1', [$candidate]) !== false;
            $sequence++;
        } while ($taken);

        return $candidate;
    }
}
