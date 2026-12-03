<?php
declare(strict_types=1);

/**
 * Validator — collects field-level problems so the table classes can reject
 * bad input with one clear sentence instead of storing it.
 *
 *   $v = new Validator($data);
 *   $v->required('name', 'Full name')->email('email', 'Email');
 *   if ($v->fails()) { throw new InvalidArgumentException($v->first()); }
 */
final class Validator
{
    /** @var array<int, string> */
    private array $errors = [];

    /** @param array<string, mixed> $data */
    public function __construct(private array $data)
    {
    }

    public function required(string $field, string $label): self
    {
        if (trim((string) ($this->data[$field] ?? '')) === '') {
            $this->add($label . ' is required.');
        }

        return $this;
    }

    public function minLength(string $field, string $label, int $min): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && strlen($value) < $min) {
            $this->add($label . ' must be at least ' . $min . ' characters.');
        }

        return $this;
    }

    public function maxLength(string $field, string $label, int $max): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if (strlen($value) > $max) {
            $this->add($label . ' must be ' . $max . ' characters or fewer.');
        }

        return $this;
    }

    public function email(string $field, string $label): self
    {
        $value = trim((string) ($this->data[$field] ?? ''));
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->add($label . ' is not a valid email address.');
        }

        return $this;
    }

    public function integer(string $field, string $label, ?int $min = null, ?int $max = null, bool $required = true): self
    {
        $raw = trim((string) ($this->data[$field] ?? ''));
        if ($raw === '') {
            return $required ? $this->add($label . ' is required.') : $this;
        }

        $value = filter_var($raw, FILTER_VALIDATE_INT);
        if ($value === false) {
            return $this->add($label . ' must be a whole number.');
        }
        if ($min !== null && $value < $min) {
            return $this->add($label . ' must be ' . $min . ' or more.');
        }
        if ($max !== null && $value > $max) {
            return $this->add($label . ' must be ' . $max . ' or less.');
        }

        return $this;
    }

    public function decimal(string $field, string $label, float $min = 0.0, ?float $max = null, bool $required = true): self
    {
        $raw = trim((string) ($this->data[$field] ?? ''));
        if ($raw === '') {
            return $required ? $this->add($label . ' is required.') : $this;
        }

        if (!is_numeric($raw)) {
            return $this->add($label . ' must be a number.');
        }

        $value = (float) $raw;
        if ($value < $min) {
            return $this->add($label . ' must be ' . $min . ' or more.');
        }
        if ($max !== null && $value > $max) {
            return $this->add($label . ' must be ' . $max . ' or less.');
        }

        return $this;
    }

    public function date(string $field, string $label, bool $required = true): self
    {
        $raw = trim((string) ($this->data[$field] ?? ''));
        if ($raw === '') {
            return $required ? $this->add($label . ' is required.') : $this;
        }

        if (valid_date($raw) === null) {
            return $this->add($label . ' must be a valid date.');
        }

        return $this;
    }

    /** @param array<int, string> $allowed */
    public function in(string $field, string $label, array $allowed): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->add($label . ' is not one of the allowed values.');
        }

        return $this;
    }

    public function sameAs(string $field, string $other, string $label): self
    {
        if ((string) ($this->data[$field] ?? '') !== (string) ($this->data[$other] ?? '')) {
            $this->add($label . ' do not match.');
        }

        return $this;
    }

    /** Rejects a value that already exists in another row of the table. */
    public function unique(string $field, string $label, string $table, string $column, ?int $ignoreId = null): self
    {
        $value = (string) ($this->data[$field] ?? '');
        if ($value === '') {
            return $this;
        }

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $table) !== 1
            || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $column) !== 1) {
            throw new InvalidArgumentException('Invalid table or column name for unique check.');
        }

        $sql = "SELECT 1 FROM {$table} WHERE {$column} = ?";
        $params = [$value];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }

        $statement = Database::getInstance()->prepare($sql . ' LIMIT 1');
        $statement->execute($params);

        if ($statement->fetchColumn() !== false) {
            $this->add($label . ' is already in use.');
        }

        return $this;
    }

    public function add(string $message): self
    {
        $this->errors[] = $message;

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<int, string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function first(): ?string
    {
        return $this->errors[0] ?? null;
    }
}
