<?php
declare(strict_types=1);

/**
 * View helpers shared by index.php, portal.php and admin.php.
 *
 * Everything that prints user-supplied data goes through e() — this single
 * function is the application's XSS defence.
 */

/* ------------------------------------------------------------------
 | Output escaping & navigation
 * ------------------------------------------------------------------ */

/** HTML-escapes a value for safe output (the XSS guard used everywhere). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Sends a redirect and stops the script (Post/Redirect/Get pattern). */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Stores a one-shot message for the next request. */
function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

/** Returns and clears the queued flash messages. */
function flashes(): array
{
    return Session::pullFlashes();
}

/** Hidden CSRF input for every POST form. */
function csrf_field(): string
{
    return Auth::csrfField();
}

/* ------------------------------------------------------------------
 | Request access
 * ------------------------------------------------------------------ */

function post(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    return is_scalar($value) ? trim((string) $value) : $default;
}

function post_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? null;

    return is_scalar($value) && is_numeric((string) $value) ? (int) $value : $default;
}

function post_array(string $key): array
{
    $value = $_POST[$key] ?? [];

    return is_array($value) ? $value : [];
}

function get(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;

    return is_scalar($value) ? trim((string) $value) : $default;
}

function get_int(string $key, int $default = 0): int
{
    $value = $_GET[$key] ?? null;

    return is_scalar($value) && is_numeric((string) $value) ? (int) $value : $default;
}

/** True when the current request is a form submission. */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** True when the current request is a plain page load (GET or HEAD). */
function is_get(): bool
{
    return in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true);
}

/** A validated YYYY-MM-DD date, or the fallback when the input is not a real date. */
function valid_date(?string $value, ?string $fallback = null): ?string
{
    if ($value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
        [$y, $m, $d] = array_map('intval', explode('-', $value));
        if (checkdate($m, $d, $y)) {
            return $value;
        }
    }

    return $fallback;
}

function today(): string
{
    return date('Y-m-d');
}

/* ------------------------------------------------------------------
 | Formatting
 * ------------------------------------------------------------------ */

/** Money in Indian format: ₹12,34,567 — or compact ₹12.35 L / ₹3.42 Cr. */
function inr(float|int $amount, bool $compact = false): string
{
    $amount = (float) $amount;
    $sign = $amount < 0 ? '-' : '';
    $amount = abs($amount);

    if ($compact) {
        if ($amount >= 10000000) {
            return $sign . '₹' . number_format($amount / 10000000, 2) . ' Cr';
        }
        if ($amount >= 100000) {
            return $sign . '₹' . number_format($amount / 100000, 2) . ' L';
        }
        if ($amount >= 1000) {
            return $sign . '₹' . number_format($amount / 1000, 1) . 'k';
        }
    }

    $decimals = ($amount == floor($amount)) ? 0 : 2;
    $formatted = number_format($amount, $decimals, '.', '');
    [$whole, $fraction] = array_pad(explode('.', $formatted), 2, null);

    if (strlen($whole) > 3) {
        $head = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($whole, 0, -3)) ?? '';
        $whole = $head . ',' . substr($whole, -3);
    }

    return $sign . '₹' . $whole . ($fraction !== null ? '.' . $fraction : '');
}

/** "12 Mar 2026" from a YYYY-MM-DD (or datetime) string. */
function fmt_date(?string $date, string $format = 'd M Y'): string
{
    if ($date === null || $date === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($date))->format($format);
    } catch (Exception $e) {
        return '—';
    }
}

/** "12 Mar 2026 · 09:15" */
function fmt_datetime(?string $value): string
{
    return fmt_date($value, 'd M Y · H:i');
}

/** Percentage with a fixed number of decimals. */
function percentage(int|float $part, int|float $total, int $decimals = 1): string
{
    if ((float) $total === 0.0) {
        return number_format(0, $decimals);
    }

    return number_format($part / $total * 100, $decimals);
}

/** Shortens a string without cutting a multi-byte character in half. */
function str_limit(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }

    return substr($value, 0, $max);
}

/** "Aarav Deshpande" -> "AD"; honorifics such as "Dr." are skipped. */
function initials(string $name): string
{
    $honorifics = ['dr', 'prof', 'mr', 'ms', 'mrs', 'miss', 'ca', 'er'];
    $letters = [];

    foreach (preg_split('/\s+/', trim($name)) ?: [] as $word) {
        $clean = preg_replace('/[^A-Za-z]/', '', $word) ?? '';
        if ($clean === '' || in_array(strtolower(rtrim($word, '.')), $honorifics, true)) {
            continue;
        }
        $letters[] = strtoupper($clean[0]);
        if (count($letters) === 2) {
            break;
        }
    }

    return $letters ? implode('', $letters) : '?';
}

/** "Computer Science" -> "computer-science" */
function slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';

    return trim($text, '-') ?: 'other';
}

/** Short tag used by the admin filter chips for a department. */
function dept_tag(string $department): string
{
    $map = [
        'Computer Science'        => 'cse',
        'Electronics & Comm.'     => 'ece',
        'Electronics and Communication' => 'ece',
        'Management Studies'      => 'mba',
        'Mathematics'             => 'math',
        'Data Science'            => 'ds',
        'Computer Applications'   => 'ca',
        'Architecture'            => 'arch',
        'Applied Sciences'        => 'sci',
    ];

    return $map[$department] ?? slug($department);
}

/** JSON for a data-* attribute (quotes and tags are escaped). */
function json_attr(mixed $data): string
{
    $json = json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );

    return e($json === false ? '{}' : $json);
}

/* ------------------------------------------------------------------
 | Form helpers
 * ------------------------------------------------------------------ */

function selected(mixed $current, mixed $value): string
{
    return (string) $current === (string) $value ? ' selected' : '';
}

function checked(bool $condition): string
{
    return $condition ? ' checked' : '';
}

/* ------------------------------------------------------------------
 | Timetable
 * ------------------------------------------------------------------ */

/** The six teaching periods of a working day. */
function period_slots(): array
{
    return [
        1 => ['09:00', '09:50'],
        2 => ['09:50', '10:40'],
        3 => ['10:55', '11:45'],
        4 => ['11:45', '12:35'],
        5 => ['14:00', '14:50'],
        6 => ['14:50', '15:40'],
    ];
}

/** "09:00–09:50" */
function period_range(int $period): string
{
    $slot = period_slots()[$period] ?? ['—', '—'];

    return $slot[0] . '–' . $slot[1];
}

/** "1 · 09:00–09:50" */
function period_label(int $period): string
{
    return $period . ' · ' . period_range($period);
}

/** "Mon" … "Sun" for a date. */
function weekday_name(string $date): string
{
    try {
        return (new DateTimeImmutable($date))->format('D');
    } catch (Exception $e) {
        return '';
    }
}

/* ------------------------------------------------------------------
 | Academic calendar
 * ------------------------------------------------------------------ */

/** Academic year that contains a date (June–May cycle): "2026–27". */
function academic_year_for(DateTimeInterface $on): string
{
    $year = (int) $on->format('Y');
    $start = (int) $on->format('n') >= 6 ? $year : $year - 1;

    return $start . '–' . substr((string) ($start + 1), -2);
}

/** Term that contains a date. */
function term_for(DateTimeInterface $on): string
{
    $month = (int) $on->format('n');

    if ($month === 6 || $month === 7) {
        return 'Term 1';
    }
    if ($month >= 8 && $month <= 10) {
        return 'Term 2';
    }
    if ($month === 11 || $month === 12 || $month === 1) {
        return 'Term 3';
    }

    return 'Term 4';
}

/* ------------------------------------------------------------------
 | Small UI fragments (markup only — values are escaped inside)
 * ------------------------------------------------------------------ */

/** Initials avatar, or the uploaded photo when the student has one. */
function avatar_html(string $name, ?string $photoUrl = null): string
{
    if ($photoUrl !== null) {
        return '<img class="avatar" src="' . e($photoUrl) . '" alt="' . e($name) . '" style="object-fit:cover">';
    }

    return '<span class="avatar">' . e(initials($name)) . '</span>';
}

/** Web path of a student's photo, or null when there is none on disk. */
function student_photo(?array $student): ?string
{
    $file = $student['photo'] ?? null;
    if ($file === null || $file === '') {
        return null;
    }

    $name = basename((string) $file);

    return is_file(UPLOAD_DIR . '/' . $name) ? UPLOAD_WEB_PATH . '/' . rawurlencode($name) : null;
}

function notice_tag_class(string $category): string
{
    return match ($category) {
        'Event'  => 'tag-event',
        'Admin'  => 'tag-admin',
        'Urgent' => 'tag-urgent',
        default  => 'tag-acad',
    };
}

function notice_status_chip(string $status): string
{
    return match ($status) {
        'Live'      => '<span class="chip chip-p">Live</span>',
        'Scheduled' => '<span class="chip chip-l">Scheduled</span>',
        default     => '<span class="chip chip-n">Archived</span>',
    };
}

function fee_status_chip(string $status, bool $overdue = false): string
{
    if ($status === 'Paid') {
        return '<span class="chip chip-paid">Paid</span>';
    }
    if ($status === 'Part paid') {
        return '<span class="chip chip-part">Part paid</span>';
    }

    return $overdue
        ? '<span class="chip chip-due">Overdue</span>'
        : '<span class="chip chip-due">Due</span>';
}

function attendance_chip(string $status): string
{
    return match ($status) {
        'P'     => '<span class="chip chip-p">Present</span>',
        'L'     => '<span class="chip chip-l">Late</span>',
        'A'     => '<span class="chip chip-a">Absent</span>',
        default => '<span class="chip chip-n">Unmarked</span>',
    };
}

function grade_badge(string $grade): string
{
    $class = match ($grade) {
        'O', 'A+', 'A' => 'grade-a',
        'B+'           => 'grade-b',
        'B', 'C'       => 'grade-c',
        default        => 'grade-f',
    };

    return '<span class="grade-badge ' . $class . '">' . e($grade) . '</span>';
}

function result_chip(string $result): string
{
    return $result === 'Pass'
        ? '<span class="chip chip-p">Pass</span>'
        : '<span class="chip chip-a">Fail</span>';
}

/** Words and colour used next to a student's attendance ring. */
function attendance_standing(float $pct): array
{
    if ($pct >= 90) {
        return ['label' => 'Excellent standing', 'color' => 'var(--green)'];
    }
    if ($pct >= 75) {
        return ['label' => 'Good standing', 'color' => 'var(--accent)'];
    }

    return ['label' => 'Short attendance', 'color' => 'var(--red)'];
}

/** Turns a database constraint violation into a sentence a user can act on. */
function db_error_message(PDOException $e, string $fallback = 'The record could not be saved.'): string
{
    $message = $e->getMessage();

    if (preg_match('/UNIQUE constraint failed: (\w+)\.(\w+)/', $message, $m) === 1) {
        $labels = [
            'students.roll_no'   => 'roll number',
            'students.email'     => 'email address',
            'teachers.staff_id'  => 'staff ID',
            'teachers.email'     => 'email address',
            'admins.email'       => 'administrator email',
            'courses.code'       => 'programme code',
            'subjects.code'      => 'subject code',
            'fees.invoice_no'    => 'invoice number',
            'notices.ref_no'     => 'notice reference',
        ];
        $label = $labels[$m[1] . '.' . $m[2]] ?? 'value';

        return 'That ' . $label . ' is already in use.';
    }

    if (stripos($message, 'FOREIGN KEY constraint failed') !== false) {
        return 'This record is still linked to other records and cannot be removed.';
    }

    return $fallback;
}

/* ------------------------------------------------------------------
 | Failure page
 * ------------------------------------------------------------------ */

/** Rendered by the global exception handler. */
function render_error_page(Throwable $e): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    $detail = '';
    if (APP_DEBUG) {
        $detail = '<pre style="white-space:pre-wrap;font-size:.78rem;background:#EFE8DA;padding:1rem;margin-top:1.2rem">'
            . e(get_class($e) . ': ' . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n\n" . $e->getTraceAsString())
            . '</pre>';
    }

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Application error — ' . e(APP_SHORT_NAME) . '</title>'
        . '<style>body{margin:0;background:#F6F1E7;color:#10192B;font-family:Helvetica,Arial,sans-serif;'
        . 'display:grid;place-items:center;min-height:100vh}'
        . 'main{max-width:640px;padding:2rem;border-top:2px solid #10192B;background:#FFFDF8;border:1px solid #DFD6C6}'
        . 'h1{font-family:Georgia,serif;font-size:1.7rem;margin:0 0 .6rem}'
        . 'p{color:#3C4759;line-height:1.6}a{color:#C8641A}</style></head><body><main>'
        . '<h1>Something went wrong</h1>'
        . '<p>The request could not be completed. The problem has been written to the application log.</p>'
        . '<p><a href="index.php">Return to the home page</a></p>'
        . $detail
        . '</main></body></html>';
    exit;
}
