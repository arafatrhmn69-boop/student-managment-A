<?php
declare(strict_types=1);

/**
 * Application bootstrap.
 *
 * Every entry point (index.php, portal.php, admin.php) starts with:
 *
 *     require_once __DIR__ . '/config/bootstrap.php';
 *
 * It loads the configuration, registers the class autoloader, turns on
 * error handling and opens the database (which creates and seeds it on
 * the very first run).
 */

require_once __DIR__ . '/config.php';

/* ------------------------------------------------------------------
 | Error handling
 * ------------------------------------------------------------------ */
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set(APP_TIMEZONE);

/* ------------------------------------------------------------------
 | Class autoloader — App\… is not used, classes live in /classes
 |   new Student()  ->  /classes/Student.php
 * ------------------------------------------------------------------ */
spl_autoload_register(static function (string $class): void {
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class) !== 1) {
        return;
    }

    $file = APP_ROOT . '/classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once APP_ROOT . '/config/Database.php';
require_once APP_ROOT . '/includes/helpers.php';

/* ------------------------------------------------------------------
 | Last-resort handler: log the failure, show a friendly page
 * ------------------------------------------------------------------ */
set_exception_handler(static function (Throwable $e): void {
    error_log(
        sprintf(
            "[%s] %s: %s in %s:%d\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        ),
        3,
        LOG_FILE
    );

    render_error_page($e);
});

/* ------------------------------------------------------------------
 | Open the database — creates database/database.sqlite on first run
 * ------------------------------------------------------------------ */
Database::getInstance();
