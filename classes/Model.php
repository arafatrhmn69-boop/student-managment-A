<?php
declare(strict_types=1);

/**
 * Model — shared base class for every table class.
 *
 * All queries are executed through PDO prepared statements with bound
 * parameters, so user input never reaches the SQL string (SQL injection
 * protection). Input is additionally cleaned before it is stored, and the
 * views escape everything on output (XSS protection).
 */
abstract class Model
{
    protected PDO $db;

    /** Table this class works with. */
    protected string $table = '';

    /** Primary key column. */
    protected string $primaryKey = 'id';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance();
    }

    /* ------------------------------------------------------------------
     | Generic reads
     * ------------------------------------------------------------------ */

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAll(string $orderBy = 'id DESC', ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT * FROM ' . $this->table . ' ORDER BY ' . $this->orderBy($orderBy);
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
        }

        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        return $this->findOne($this->primaryKey, $id);
    }

    public function findOne(string $column, mixed $value): ?array
    {
        $sql = 'SELECT * FROM ' . $this->table . ' WHERE ' . $this->column($column) . ' = ? LIMIT 1';

        return $this->fetchOne($sql, [$value]);
    }

    /**
     * @param string $where SQL fragment written by the application (never user input), e.g. "status = ?"
     * @return array<int, array<string, mixed>>
     */
    public function findWhere(string $where, array $params = [], string $orderBy = ''): array
    {
        $sql = 'SELECT * FROM ' . $this->table . ' WHERE ' . $where;
        if ($orderBy !== '') {
            $sql .= ' ORDER BY ' . $this->orderBy($orderBy);
        }

        return $this->fetchAll($sql, $params);
    }

    public function count(string $where = '', array $params = []): int
    {
        $sql = 'SELECT COUNT(*) FROM ' . $this->table;
        if ($where !== '') {
            $sql .= ' WHERE ' . $where;
        }

        return (int) $this->fetchValue($sql, $params);
    }

    /** True when a row with this column value exists (optionally ignoring one id). */
    public function exists(string $column, mixed $value, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM ' . $this->table . ' WHERE ' . $this->column($column) . ' = ?';
        $params = [$value];

        if ($exceptId !== null) {
            $sql .= ' AND ' . $this->primaryKey . ' <> ?';
            $params[] = $exceptId;
        }

        return $this->fetchValue($sql . ' LIMIT 1', $params) !== false;
    }

    /** True when a row exists in any table (used to validate foreign keys before writing). */
    public function rowExists(string $table, string $column, mixed $value): bool
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table) !== 1) {
            throw new InvalidArgumentException('Invalid table name: ' . $table);
        }

        $sql = 'SELECT 1 FROM ' . $table . ' WHERE ' . $this->column($column) . ' = ? LIMIT 1';

        return $this->fetchValue($sql, [$value]) !== false;
    }

    /* ------------------------------------------------------------------
     | Generic writes
     * ------------------------------------------------------------------ */

    /** Inserts a row and returns its new id. */
    public function insert(array $data): int
    {
        [$columns, $placeholders] = $this->columnList(array_keys($data));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $this->table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $this->db->prepare($sql)->execute(array_values($data));

        return (int) $this->db->lastInsertId();
    }

    /** Updates one row by primary key. */
    public function update(int $id, array $data): bool
    {
        if ($data === []) {
            return false;
        }

        [$columns, $placeholders] = $this->columnList(array_keys($data));
        $assignments = [];
        foreach ($columns as $index => $column) {
            $assignments[] = $column . ' = ' . $placeholders[$index];
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s = ?',
            $this->table,
            implode(', ', $assignments),
            $this->primaryKey
        );

        $params = array_values($data);
        $params[] = $id;

        return $this->db->prepare($sql)->execute($params);
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM ' . $this->table . ' WHERE ' . $this->primaryKey . ' = ?';

        return $this->execute($sql, [$id]) > 0;
    }

    /* ------------------------------------------------------------------
     | Query helpers for the child classes
     * ------------------------------------------------------------------ */

    protected function fetchAll(string $sql, array $params = []): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    protected function fetchValue(string $sql, array $params = []): mixed
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }

    /** Runs a prepared statement and returns the number of affected rows. */
    protected function execute(string $sql, array $params = []): int
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }

    /* ------------------------------------------------------------------
     | Input cleaning (defence in depth — output is still escaped by e())
     * ------------------------------------------------------------------ */

    /** Single-line text: control characters and HTML tags removed, whitespace collapsed. */
    protected function cleanString(mixed $value, int $max = 255): string
    {
        $text = trim((string) ($value ?? ''));
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? $text;
        $text = strip_tags($text);
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return str_limit(trim($text), $max);
    }

    /** Multi-line text (notice bodies, remarks): line breaks are kept. */
    protected function cleanText(mixed $value, int $max = 5000): string
    {
        $text = trim((string) ($value ?? ''));
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? $text;
        $text = strip_tags($text);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return str_limit(trim($text), $max);
    }

    protected function cleanEmail(mixed $value): string
    {
        return strtolower(str_limit($this->cleanString($value, 190), 190));
    }

    protected function toInt(mixed $value, int $default = 0): int
    {
        return is_scalar($value) && is_numeric((string) $value) ? (int) $value : $default;
    }

    protected function toFloat(mixed $value, float $default = 0.0): float
    {
        return is_scalar($value) && is_numeric((string) $value) ? (float) $value : $default;
    }

    /** Returns a real YYYY-MM-DD date, or the fallback. */
    protected function toDate(mixed $value, ?string $fallback = null): ?string
    {
        return valid_date(is_scalar($value) ? (string) $value : null, $fallback);
    }

    /* ------------------------------------------------------------------
     | Identifier guards — table/column names are always written by the
     | application, never taken from a request, and are still validated.
     * ------------------------------------------------------------------ */

    protected function column(string $name): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1) {
            throw new InvalidArgumentException('Invalid column name: ' . $name);
        }

        return $name;
    }

    protected function orderBy(string $clause): string
    {
        $pattern = '/^[A-Za-z_][A-Za-z0-9_]*(\s+(ASC|DESC))?'
            . '(,\s*[A-Za-z_][A-Za-z0-9_]*(\s+(ASC|DESC))?)*$/i';

        if (preg_match($pattern, trim($clause)) !== 1) {
            throw new InvalidArgumentException('Invalid ORDER BY clause: ' . $clause);
        }

        return trim($clause);
    }

    /**
     * @param array<int, string> $names
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function columnList(array $names): array
    {
        $columns = [];
        $placeholders = [];
        foreach ($names as $name) {
            $columns[] = $this->column($name);
            $placeholders[] = '?';
        }

        return [$columns, $placeholders];
    }
}
