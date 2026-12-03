<?php
declare(strict_types=1);

/**
 * Auth — sign-in, sign-out, CSRF protection and role checks.
 *
 * Passwords are stored as password_hash() digests and checked with
 * password_verify(). A successful sign-in rotates the session id, and
 * repeated failures from one IP address are throttled.
 */
final class Auth
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_TEACHER = 'teacher';
    public const ROLE_STUDENT = 'student';

    /** Console scopes offered on the admin sign-in screen. */
    public const ADMIN_SCOPES = ['Registrar', 'Accounts', 'Examination cell'];

    /** Which console modules each admin scope may open. */
    private const ADMIN_PERMISSIONS = [
        'Registrar' => [
            'dashboard', 'students', 'teachers', 'courses', 'attendance',
            'results', 'fees', 'notices', 'routines', 'settings',
        ],
        'Accounts' => ['dashboard', 'fees'],
        'Examination cell' => ['dashboard', 'results'],
    ];

    private const USER_KEY = 'auth_user';
    private const CSRF_KEY = 'csrf_token';

    /** A real bcrypt digest of a value nobody knows — used to equalise timing. */
    private const DUMMY_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    /* ------------------------------------------------------------------
     | Current user
     * ------------------------------------------------------------------ */

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        $user = $_SESSION[self::USER_KEY] ?? null;

        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function role(): ?string
    {
        $user = self::user();

        return $user === null ? null : (string) $user['role'];
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user === null ? null : (int) $user['id'];
    }

    public static function name(): string
    {
        $user = self::user();

        return $user === null ? '' : (string) $user['name'];
    }

    /* ------------------------------------------------------------------
     | CSRF protection
     * ------------------------------------------------------------------ */

    public static function csrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::CSRF_KEY];
    }

    /** Hidden input that every POST form must carry. */
    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(?string $token): bool
    {
        $expected = (string) ($_SESSION[self::CSRF_KEY] ?? '');

        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }

    /** Stops the request unless the posted form carries a valid token. */
    public static function requireCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (self::verifyCsrf(is_string($token) ? $token : null)) {
            return;
        }

        http_response_code(419);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Form expired — ' . e(APP_SHORT_NAME) . '</title>'
            . '<style>body{margin:0;background:#F6F1E7;color:#10192B;font-family:Helvetica,Arial,sans-serif;'
            . 'display:grid;place-items:center;min-height:100vh}'
            . 'main{max-width:520px;padding:2rem;background:#FFFDF8;border:1px solid #DFD6C6;border-top:2px solid #10192B}'
            . 'h1{font-family:Georgia,serif;font-size:1.5rem;margin:0 0 .6rem}p{color:#3C4759;line-height:1.6}'
            . 'a{color:#C8641A}</style></head><body><main>'
            . '<h1>This form has expired</h1>'
            . '<p>For security, forms are valid only for the page they were opened on. '
            . 'Please go back, reload the page and submit again.</p>'
            . '<p><a href="javascript:history.back()">Go back</a></p>'
            . '</main></body></html>';
        exit;
    }

    /* ------------------------------------------------------------------
     | Sign in
     * ------------------------------------------------------------------ */

    /**
     * @return array{ok: bool, error?: string, name?: string, identifier?: string}
     */
    public static function attemptStudent(string $roll, string $pin, bool $remember = false): array
    {
        return self::attempt(
            self::ROLE_STUDENT,
            $roll,
            $pin,
            $remember,
            static fn (string $id): ?array => (new Student())->findByRoll($id)
        );
    }

    /**
     * @return array{ok: bool, error?: string, name?: string, identifier?: string}
     */
    public static function attemptTeacher(string $staffId, string $pin, bool $remember = false): array
    {
        return self::attempt(
            self::ROLE_TEACHER,
            $staffId,
            $pin,
            $remember,
            static fn (string $id): ?array => (new Teacher())->findByStaffId($id)
        );
    }

    /**
     * @return array{ok: bool, error?: string, name?: string, identifier?: string}
     */
    public static function attemptAdmin(string $email, string $password, string $scope, bool $remember = false): array
    {
        return self::attempt(
            self::ROLE_ADMIN,
            $email,
            $password,
            $remember,
            static fn (string $id): ?array => (new Admin())->findByEmail($id),
            $scope
        );
    }

    /**
     * Shared sign-in routine for all three roles.
     *
     * @param callable(string): ?array $finder Looks the account up by its identifier.
     * @return array{ok: bool, error?: string, name?: string, identifier?: string}
     */
    private static function attempt(
        string $role,
        string $identifier,
        string $secret,
        bool $remember,
        callable $finder,
        ?string $scope = null
    ): array {
        $identifier = trim($identifier);

        if ($identifier === '' || $secret === '') {
            return ['ok' => false, 'error' => 'Enter both your ID and your password.'];
        }

        if (($blocked = self::throttle()) !== null) {
            return ['ok' => false, 'error' => $blocked];
        }

        $record = $finder($identifier);

        if ($record === null) {
            password_verify($secret, self::DUMMY_HASH); // same work as a real account
            self::recordAttempt($identifier, false);

            return ['ok' => false, 'error' => self::failureMessage($role)];
        }

        if (!password_verify($secret, (string) $record['password_hash'])) {
            self::recordAttempt($identifier, false);

            return ['ok' => false, 'error' => self::failureMessage($role)];
        }

        if ($scope !== null && (string) $record['role'] !== $scope) {
            self::recordAttempt($identifier, false);

            return ['ok' => false, 'error' => 'This account cannot open the "' . $scope . '" console scope.'];
        }

        // Transparently upgrade older digests to the current default algorithm.
        if (password_needs_rehash((string) $record['password_hash'], PASSWORD_DEFAULT)) {
            $table = match ($role) {
                self::ROLE_ADMIN   => 'admins',
                self::ROLE_TEACHER => 'teachers',
                default            => 'students',
            };
            Database::getInstance()
                ->prepare("UPDATE {$table} SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($secret, PASSWORD_DEFAULT), (int) $record['id']]);
        }

        self::recordAttempt($identifier, true);
        self::login($role, $record, $remember);

        return [
            'ok'         => true,
            'name'       => (string) $record['name'],
            'identifier' => (string) ($record['roll_no'] ?? $record['staff_id'] ?? $record['email'] ?? ''),
        ];
    }

    private static function failureMessage(string $role): string
    {
        return match ($role) {
            self::ROLE_STUDENT => 'Incorrect roll number or PIN.',
            self::ROLE_TEACHER => 'Incorrect staff ID or PIN.',
            default            => 'Incorrect email or password.',
        };
    }

    /** @param array<string, mixed> $record */
    private static function login(string $role, array $record, bool $remember): void
    {
        Session::regenerate();

        $_SESSION[self::USER_KEY] = [
            'role'        => $role,
            'id'          => (int) $record['id'],
            'name'        => (string) $record['name'],
            'identifier'  => (string) ($record['roll_no'] ?? $record['staff_id'] ?? $record['email'] ?? ''),
            'scope'       => (string) ($record['role'] ?? ''),
            'remember'    => $remember,
            'login_at'    => time(),
            'last_active' => time(),
        ];

        // A fresh CSRF token for the new session.
        $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));

        if ($remember) {
            Session::extendCookie(SESSION_REMEMBER_TIMEOUT);
        }
    }

    /* ------------------------------------------------------------------
     | Session lifetime
     * ------------------------------------------------------------------ */

    public static function logout(): void
    {
        Session::destroy();
    }

    /** Logs the user out after a period of inactivity. Call once per request. */
    public static function touch(): void
    {
        $user = self::user();
        if ($user === null) {
            return;
        }

        $timeout = !empty($user['remember']) ? SESSION_REMEMBER_TIMEOUT : SESSION_IDLE_TIMEOUT;
        $idle = time() - (int) ($user['last_active'] ?? time());

        if ($idle > $timeout) {
            self::logout();
            Session::start();
            Session::flash('info', 'Your session expired after a period of inactivity. Please sign in again.');

            return;
        }

        $_SESSION[self::USER_KEY]['last_active'] = time();
    }

    /* ------------------------------------------------------------------
     | Role checks
     * ------------------------------------------------------------------ */

    /** Sends the visitor to the sign-in page unless they hold one of the roles. */
    public static function requireRole(array $roles, string $redirectTo = 'portal.php'): void
    {
        $role = self::role();
        if ($role !== null && in_array($role, $roles, true)) {
            return;
        }

        if ($role !== null) {
            Session::flash('error', 'You are signed in with a different account type.');
        }

        redirect($redirectTo);
    }

    /** Modules the signed-in administrator may open. */
    public static function adminModules(): array
    {
        $user = self::user();
        if ($user === null || $user['role'] !== self::ROLE_ADMIN) {
            return [];
        }

        return self::ADMIN_PERMISSIONS[(string) $user['scope']] ?? [];
    }

    public static function adminCan(string $module): bool
    {
        return in_array($module, self::adminModules(), true);
    }

    /** Stops the request when the administrator may not use this module. */
    public static function requireAdminModule(string $module): void
    {
        if (self::adminCan($module)) {
            return;
        }

        Session::flash('error', 'Your console scope does not allow changes to the ' . $module . ' module.');
        redirect('admin.php');
    }

    /* ------------------------------------------------------------------
     | Sign-in throttling
     * ------------------------------------------------------------------ */

    private static function throttle(): ?string
    {
        $statement = Database::getInstance()->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND attempted_at >= ?'
        );
        $statement->execute([self::ip(), time() - LOGIN_WINDOW_SECONDS]);

        if ((int) $statement->fetchColumn() >= LOGIN_MAX_ATTEMPTS) {
            return 'Too many failed sign-in attempts. Please wait a few minutes and try again.';
        }

        return null;
    }

    private static function recordAttempt(string $identifier, bool $success): void
    {
        $db = Database::getInstance();
        $db->prepare('INSERT INTO login_attempts (ip, identifier, success, attempted_at) VALUES (?, ?, ?, ?)')
            ->execute([self::ip(), str_limit($identifier, 120), $success ? 1 : 0, time()]);

        // Now and then, forget attempts older than a week.
        if (random_int(1, 25) === 1) {
            $db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([time() - 604800]);
        }
    }

    private static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
    }
}
