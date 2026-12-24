<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @var array<string, mixed> */
    private static array $data = [];
    private static string $rootPath = '';

    /**
     * @param array<string, mixed> $config
     */
    public static function init(array $config, string $rootPath): void
    {
        self::$data = $config;
        self::$rootPath = rtrim(str_replace('\\', '/', $rootPath), '/');
    }

    public static function rootPath(string $relative = ''): string
    {
        if ($relative === '') {
            return self::$rootPath;
        }
        return self::$rootPath . '/' . ltrim(str_replace('\\', '/', $relative), '/');
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if ($key === '') {
            return self::$data;
        }

        $cursor = self::$data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    /**
     * Resolve a toggleable hosting parameter from config/hosting.php.
     * Explicit non-null values in hosting.overrides win; otherwise the
     * active mode preset ('infinityfree' or 'unrestricted') is used.
     */
    public static function hostingLimit(string $key, mixed $default = null): mixed
    {
        $override = self::get('hosting.overrides.' . $key, null);
        if ($override !== null) {
            return $override;
        }

        $mode = self::isInfinityFreeMode() ? 'infinityfree' : 'unrestricted';
        return self::get('hosting.presets.' . $mode . '.' . $key, $default);
    }

    public static function isInfinityFreeMode(): bool
    {
        return (bool) self::get('hosting.infinityfree_mode', true);
    }

    public static function featureEnabled(string $feature): bool
    {
        return (bool) self::get('list.features.' . $feature, false);
    }

    public static function basePath(): string
    {
        $raw = trim((string) self::get('app.base_url', ''));
        if ($raw === '' || $raw === '/') {
            return '';
        }
        return '/' . trim($raw, '/');
    }

    public static function url(string $path = ''): string
    {
        $base = self::basePath();
        $clean = ltrim($path, '/');
        if ($clean === '') {
            return $base === '' ? '/' : $base . '/';
        }
        return ($base === '' ? '' : $base) . '/' . $clean;
    }

    public static function asset(string $path): string
    {
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        $fullFsPath = self::rootPath($clean);
        $version = is_file($fullFsPath) ? (string) filemtime($fullFsPath) : '1';
        return self::url($clean) . '?v=' . rawurlencode($version);
    }

    public static function publicUrl(string $path = ''): string
    {
        $configured = rtrim(trim((string) self::get('app.public_url', '')), '/');
        $relative = self::url($path);

        if ($configured !== '') {
            $base = self::basePath();
            if ($base !== '' && str_ends_with($configured, $base)) {
                $clean = ltrim($path, '/');
                return $clean === '' ? $configured . '/' : $configured . '/' . $clean;
            }
            return $configured . $relative;
        }

        $scheme = self::isHttps() ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host . $relative;
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        return (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }

    /**
     * Resolve the white-label brand logo path for the current theme.
     */
    public static function brandLogoUrl(string $theme): ?string
    {
        $mode = (string) self::get('list.branding.mode', 'logo');
        if ($mode === 'text') {
            return null;
        }

        $primaryKey = $theme === 'light' ? 'list.branding.logo_light' : 'list.branding.logo_dark';
        $fallbackKey = $theme === 'light' ? 'list.branding.logo_dark' : 'list.branding.logo_light';

        foreach ([$primaryKey, $fallbackKey] as $key) {
            $rel = trim((string) self::get($key, ''));
            if ($rel !== '' && is_file(self::rootPath($rel))) {
                return self::asset($rel);
            }
        }

        return null;
    }

    /**
     * Returns validated white-label brand CSS variable overrides.
     *
     * @return array<string, string>
     */
    public static function brandColorVars(): array
    {
        if (!(bool) self::get('list.colors.apply_brand_accent', true)) {
            return [];
        }

        $map = [
            '--brand-accent' => (string) self::get('list.colors.accent', ''),
            '--brand-accent-hover' => (string) self::get('list.colors.accent_hover', ''),
            '--brand-accent-secondary' => (string) self::get('list.colors.accent_secondary', ''),
            '--brand-badge-bg' => (string) self::get('list.colors.badge_bg', ''),
        ];

        $validated = [];
        foreach ($map as $cssVar => $hex) {
            $clean = Security::sanitizeHexColor($hex);
            if ($clean !== null) {
                $validated[$cssVar] = $clean;
            }
        }
        return $validated;
    }
}
