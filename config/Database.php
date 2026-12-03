<?php
declare(strict_types=1);

/**
 * Database — the single PDO connection to the SQLite file.
 *
 * The first time the application is opened the class
 *   1. creates the "database/" directory,
 *   2. creates "database.sqlite",
 *   3. runs config/schema.php to create every table, and
 *   4. loads config/seed.php (demo records with password_hash()ed credentials).
 *
 * Every later request simply re-uses the existing file.
 *
 * Usage:  $db = Database::getInstance();
 */
final class Database
{
    private static ?PDO $pdo = null;

    /** Tables the application expects to find. */
    private const TABLES = [
        'admins', 'teachers', 'courses', 'subjects', 'students', 'attendance',
        'results', 'fees', 'notices', 'routines', 'settings', 'login_attempts',
    ];

    /** Seed tables are inserted in this order because of the foreign keys. */
    private const SEED_ORDER = [
        'admins', 'teachers', 'courses', 'subjects', 'students',
        'routines', 'attendance', 'results', 'fees', 'notices', 'settings',
    ];

    private function __construct()
    {
    }

    /**
     * Returns the shared PDO connection, creating the database on first use.
     */
    public static function getInstance(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect();
        }

        return self::$pdo;
    }

    /** Readable alias of getInstance() for call sites that run their own SQL. */
    public static function connection(): PDO
    {
        return self::getInstance();
    }

    /** Drops the in-memory handle (the file itself is untouched). */
    public static function disconnect(): void
    {
        self::$pdo = null;
    }

    /** Absolute path of the SQLite file. */
    public static function path(): string
    {
        return DB_FILE;
    }

    /** Human readable size of the database file, e.g. "612 KB". */
    public static function fileSize(): string
    {
        if (!is_file(DB_FILE)) {
            return '0 KB';
        }
        $bytes = (int) filesize(DB_FILE);
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return number_format($bytes / 1024) . ' KB';
    }

    /* ------------------------------------------------------------------ */

    private static function connect(): PDO
    {
        self::ensureDirectory();

        try {
            $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Could not open the SQLite database at ' . DB_FILE . ': ' . $e->getMessage(),
                0,
                $e
            );
        }

        // Referential integrity is per-connection in SQLite, so it is switched on for every request.
        $pdo->exec('PRAGMA foreign_keys = ON');
        // Wait instead of failing immediately when another request holds a write lock.
        $pdo->exec('PRAGMA busy_timeout = 5000');

        self::initialise($pdo);

        return $pdo;
    }

    private static function ensureDirectory(): void
    {
        if (!is_dir(DB_DIR) && !mkdir(DB_DIR, 0750, true) && !is_dir(DB_DIR)) {
            throw new RuntimeException('Could not create the database directory: ' . DB_DIR);
        }

        if (!is_writable(DB_DIR)) {
            throw new RuntimeException('The database directory is not writable by PHP: ' . DB_DIR);
        }
    }

    /**
     * Creates any missing table and loads the demo data when the database is empty.
     * Everything happens inside one transaction, so a failure leaves no half-built database.
     */
    private static function initialise(PDO $pdo): void
    {
        $existing = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")
            ->fetchAll(PDO::FETCH_COLUMN);

        if (array_diff(self::TABLES, $existing) === []) {
            return; // schema is complete — nothing to do
        }

        $pdo->beginTransaction();
        try {
            /** @var string[] $statements */
            $statements = require __DIR__ . '/schema.php';
            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }

            if ((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
                self::seed($pdo);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function seed(PDO $pdo): void
    {
        /** @var array<string, array<int, array<string, mixed>>> $data */
        $data = require __DIR__ . '/seed.php';

        foreach (self::SEED_ORDER as $table) {
            if (!empty($data[$table])) {
                self::insertRows($pdo, $table, $data[$table]);
            }
        }
    }

    /**
     * Bulk-inserts rows with one prepared statement.
     * Table and column names come from seed.php only — never from user input.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private static function insertRows(PDO $pdo, string $table, array $rows): void
    {
        $columns = array_keys($rows[0]);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );

        $statement = $pdo->prepare($sql);
        foreach ($rows as $row) {
            $statement->execute(array_values($row));
        }
    }
}
