<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $basePath = Config::basePath();
        $namespace = trim((string) Config::get('app.session_namespace', ''));
        $seed = $namespace !== ''
            ? 'ns:' . $namespace
            : 'dll:' . strtolower($basePath . '|' . Config::rootPath());

        session_name('DLLSESS_' . substr(hash('sha256', $seed), 0, 12));

        $lifetime = max(3600, (int) Config::get('security.session_lifetime', 60 * 60 * 24 * 90));
        @ini_set('session.gc_maxlifetime', (string) $lifetime);

        $cookiePath = $basePath === '' ? '/' : $basePath;
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => $cookiePath,
            'secure' => Config::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }

        if (!isset($_SESSION['_flash'][$key])) {
            return null;
        }

        $value = (string) $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $value;
    }

    public static function userId(): ?int
    {
        $id = $_SESSION['auth_user_id'] ?? null;
        return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
    }

    public static function setCookie(string $name, string $value, int $days = 365, bool $httpOnly = false): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            $_COOKIE[$name] = $value;
            return;
        }

        $basePath = Config::basePath();
        setcookie($name, $value, [
            'expires' => time() + (max(1, $days) * 86400),
            'path' => $basePath === '' ? '/' : $basePath,
            'secure' => Config::isHttps(),
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[$name] = $value;
    }
}
