<?php
declare(strict_types=1);

/**
 * Setting — small key/value store for institution facts that appear on
 * the public home page (placement rate, recruiters, academic year …).
 */
final class Setting extends Model
{
    protected string $table = 'settings';

    /**
     * Every setting as key => value.
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $settings = [];
        foreach ($this->fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
            $settings[(string) $row['setting_key']] = (string) $row['setting_value'];
        }

        return $settings;
    }

    public function get(string $key, string $default = ''): string
    {
        $value = $this->fetchValue('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);

        return $value === false || $value === null ? $default : (string) $value;
    }

    public function set(string $key, string $value): void
    {
        $this->execute(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = excluded.setting_value',
            [$key, $value]
        );
    }

    /**
     * @param array<string, string> $values
     */
    public function setMany(array $values): void
    {
        $this->db->beginTransaction();
        try {
            foreach ($values as $key => $value) {
                $this->set($key, $value);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
