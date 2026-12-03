<?php
declare(strict_types=1);

/**
 * Global configuration — Meridian Institute Student Management System.
 *
 * This is the only file that needs to change between environments.
 * Paths are resolved from the project root so the application also runs
 * from a sub-directory (for example http://localhost/student-management/).
 */

/* ------------------------------------------------------------------
 | Application identity
 * ------------------------------------------------------------------ */
define('APP_NAME', 'Meridian Institute of Technology & Management');
define('APP_SHORT_NAME', 'Meridian Institute');
define('APP_VERSION', '2.0.0');
define('APP_TIMEZONE', 'Asia/Kolkata');

/* ------------------------------------------------------------------
 | Filesystem paths
 * ------------------------------------------------------------------ */
define('APP_ROOT', dirname(__DIR__));
define('DB_DIR', APP_ROOT . '/database');
define('DB_FILE', DB_DIR . '/database.sqlite');
define('LOG_FILE', DB_DIR . '/app.log');
define('UPLOAD_DIR', APP_ROOT . '/uploads/students');
define('UPLOAD_WEB_PATH', 'uploads/students');

/* ------------------------------------------------------------------
 | Sessions & authentication
 * ------------------------------------------------------------------ */
define('SESSION_NAME', 'MITM_SESSID');
define('SESSION_IDLE_TIMEOUT', 1800);          // 30 minutes without activity
define('SESSION_REMEMBER_TIMEOUT', 2592000);   // 30 days when "keep me signed in" is ticked
define('SESSION_GC_LIFETIME', 2592000);
define('LOGIN_MAX_ATTEMPTS', 8);               // failed sign-ins per IP inside the window
define('LOGIN_WINDOW_SECONDS', 600);           // 10 minutes

/* ------------------------------------------------------------------
 | Student photo uploads
 * ------------------------------------------------------------------ */
define('UPLOAD_MAX_BYTES', 2097152);           // 2 MB
define('UPLOAD_ALLOWED_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

/* ------------------------------------------------------------------
 | Demo credentials — used only while creating the database for the
 | first time. Change them here before the first run if you prefer, or
 | change them later from the application itself.
 * ------------------------------------------------------------------ */
define('DEMO_STUDENT_PIN', 'demo123');
define('DEMO_TEACHER_PIN', 'demo123');
define('DEMO_ADMIN_PASSWORD', 'admin123');

/* ------------------------------------------------------------------
 | Debugging
 | MITM_DEBUG=1 in the environment forces verbose errors. Without it,
 | verbose errors are shown only by PHP's built-in development server
 | (php -S …) and are hidden on Apache / Nginx / PHP-FPM.
 * ------------------------------------------------------------------ */
$mitmDebugEnv = getenv('MITM_DEBUG');
define('APP_DEBUG', $mitmDebugEnv !== false
    ? filter_var($mitmDebugEnv, FILTER_VALIDATE_BOOLEAN)
    : PHP_SAPI === 'cli-server');
unset($mitmDebugEnv);
