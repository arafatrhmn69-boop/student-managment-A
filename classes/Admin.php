<?php
declare(strict_types=1);

/**
 * Admin — administrator accounts used by admin.php.
 */
final class Admin extends Model
{
    protected string $table = 'admins';

    public function findByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM admins WHERE email = ? LIMIT 1', [strtolower(trim($email))]);
    }

    /** @return array<int, array<string, mixed>> */
    public function allOrdered(): array
    {
        return $this->fetchAll('SELECT id, name, email, role, designation, created_at FROM admins ORDER BY id');
    }
}
