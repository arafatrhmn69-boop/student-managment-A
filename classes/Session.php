<?php
declare(strict_types=1);

/**
 * Session — thin wrapper around PHP sessions with hardened cookie settings
 * and one-shot "flash" messages used by the Post/Redirect/Get pattern.
 */
final class Session
{
    private const FLASH_KEY = '_flash';

    /** Starts the session with secure cookie defaults (safe to call twice). */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }

        ini_set('session.use_strict_mode', '1');   // reject session ids the server never issued
        ini_set('session.use_only_cookies', '1');  // never read a session id from the URL
        ini_set('session.gc_maxlifetime', (string) SESSION_GC_LIFETIME);

        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,                       // session cookie …
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isHttps(),         // … but marked Secure on HTTPS
            'httponly' => true,                    // not readable from JavaScript
            'samesite' => 'Lax',                   // blocks cross-site form posts
        ]);

        session_start();
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Queues a message for the next page load. */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::FLASH_KEY][] = ['type' => $type, 'message' => $message];
    }

    /**
     * Returns and clears the queued messages.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function pullFlashes(): array
    {
        $messages = $_SESSION[self::FLASH_KEY] ?? [];
        unset($_SESSION[self::FLASH_KEY]);

        return is_array($messages) ? $messages : [];
    }

    /** New session id after a privilege change (prevents session fixation). */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /** Re-issues the session cookie with an expiry — used by "keep me signed in". */
    public static function extendCookie(int $lifetime): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }

        $params = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            'expires'  => $lifetime > 0 ? time() + $lifetime : 0,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] !== '' ? $params['samesite'] : 'Lax',
        ]);
    }

    /** Clears the session data, the cookie and the server-side file. */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'domain'   => $params['domain'],
                    'secure'   => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] !== '' ? $params['samesite'] : 'Lax',
                ]
            );
        }

        session_destroy();
    }

    /**
     * HTTPS detection that also works behind a reverse proxy on the same host.
     */
    private static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $isLocalProxy = $remote === '127.0.0.1'
            || $remote === '::1'
            || filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

        return $isLocalProxy
            && strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
