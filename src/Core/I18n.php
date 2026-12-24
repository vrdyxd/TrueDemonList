<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class I18n
{
    public const COOKIE_NAME = 'dll_locale';

    private static string $locale = 'en';
    /** @var array<string, string> */
    private static array $messages = [];
    /** @var array<string, string> */
    private static array $fallbackMessages = [];
    private static bool $initialized = false;

    public static function boot(?Request $request = null): void
    {
        $supported = self::supportedLocales();
        $default = (string) Config::get('list.defaults.locale', 'en');
        if (!in_array($default, $supported, true)) {
            $default = $supported[0] ?? 'en';
        }

        $resolved = null;

        // 1. Query parameter ?lang=ru|en switches and persists cookie
        $queryLang = $request ? $request->query('lang') : ($_GET['lang'] ?? null);
        if (is_string($queryLang)) {
            $candidate = strtolower(trim($queryLang));
            if (in_array($candidate, $supported, true)) {
                $resolved = $candidate;
                Session::setCookie(self::COOKIE_NAME, $candidate, 365, false);
            }
        }

        // 2. Cookie
        if ($resolved === null) {
            $cookieLang = $request ? $request->cookie(self::COOKIE_NAME) : ($_COOKIE[self::COOKIE_NAME] ?? null);
            if (is_string($cookieLang)) {
                $candidate = strtolower(trim($cookieLang));
                if (in_array($candidate, $supported, true)) {
                    $resolved = $candidate;
                }
            }
        }

        // 3. Accept-Language header on first visit
        if ($resolved === null && isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $accept = strtolower((string) $_SERVER['HTTP_ACCEPT_LANGUAGE']);
            foreach ($supported as $code) {
                if (preg_match('/\b' . preg_quote($code, '/') . '\b/', $accept) === 1) {
                    $resolved = $code;
                    break;
                }
            }
        }

        self::setLocale($resolved ?? $default);
        self::$initialized = true;
    }

    /**
     * @return list<string>
     */
    public static function supportedLocales(): array
    {
        $configured = (array) Config::get('list.defaults.supported_locales', ['en', 'ru']);
        $clean = [];
        foreach ($configured as $code) {
            if (is_string($code) && preg_match('/^[a-z]{2,5}$/', strtolower($code)) === 1) {
                $clean[] = strtolower($code);
            }
        }
        return $clean !== [] ? array_values(array_unique($clean)) : ['en', 'ru'];
    }

    public static function setLocale(string $locale): void
    {
        $locale = strtolower(trim($locale));
        if (!in_array($locale, self::supportedLocales(), true)) {
            $locale = 'en';
        }

        self::$locale = $locale;
        self::$fallbackMessages = self::loadFile('en');
        self::$messages = $locale === 'en'
            ? self::$fallbackMessages
            : array_merge(self::$fallbackMessages, self::loadFile($locale));

        // Optional SITE_CONFIG.php Home Hero text overrides (string or ['ru' => ..., 'en' => ...])
        foreach (['hero_title' => 'home.hero_title', 'hero_subtitle' => 'home.hero_subtitle'] as $cfgKey => $i18nKey) {
            $val = Config::get('list.' . $cfgKey, '');
            if (is_array($val)) {
                $picked = trim((string) ($val[$locale] ?? $val['en'] ?? ''));
            } elseif (is_string($val)) {
                $picked = trim($val);
            } else {
                $picked = '';
            }
            if ($picked !== '') {
                self::$messages[$i18nKey] = $picked;
            }
        }

        // Optional cached DB overrides from `translations` table (highest priority — Admin Panel edits)
        $overrides = self::loadDatabaseOverrides($locale);
        if ($overrides !== []) {
            self::$messages = array_merge(self::$messages, $overrides);
        }
    }

    public static function locale(): string
    {
        if (!self::$initialized) {
            self::boot();
        }
        return self::$locale;
    }

    /**
     * @param array<string, string|int|float> $params
     */
    public static function translate(string $key, array $params = []): string
    {
        if (!self::$initialized) {
            self::boot();
        }

        $text = self::$messages[$key] ?? self::$fallbackMessages[$key] ?? $key;
        if ($params === []) {
            return $text;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }
        return strtr($text, $replacements);
    }

    /**
     * Export client-side UI translations for Vanilla JS components.
     *
     * @return array<string, string>
     */
    public static function clientDictionary(): array
    {
        if (!self::$initialized) {
            self::boot();
        }

        $exported = [];
        foreach (self::$messages as $key => $value) {
            if (
                str_starts_with($key, 'theme.')
                || str_starts_with($key, 'bg.')
                || str_starts_with($key, 'common.')
                || str_starts_with($key, 'filters.')
                || str_starts_with($key, 'level.')
                || str_starts_with($key, 'list.')
                || str_starts_with($key, 'roulette.')
                || str_starts_with($key, 'profile.')
                || str_starts_with($key, 'stats.')
                || str_starts_with($key, 'notifications.')
            ) {
                $exported[$key] = $value;
            }
        }
        return $exported;
    }

    /**
     * @return array<string, string>
     */
    private static function loadFile(string $locale): array
    {
        $path = Config::rootPath('lang/' . $locale . '.php');
        if (!is_file($path)) {
            return [];
        }

        $raw = require $path;
        if (!is_array($raw)) {
            return [];
        }

        return self::flatten($raw);
    }

    /**
     * @param array<string, mixed> $array
     * @return array<string, string>
     */
    private static function flatten(array $array, string $prefix = ''): array
    {
        $flat = [];
        foreach ($array as $k => $v) {
            $fullKey = $prefix === '' ? (string) $k : $prefix . '.' . $k;
            if (is_array($v)) {
                $flat = array_merge($flat, self::flatten($v, $fullKey));
            } else {
                $flat[$fullKey] = (string) $v;
            }
        }
        return $flat;
    }

    /**
     * @return array<string, string>
     */
    private static function loadDatabaseOverrides(string $locale): array
    {
        if (!(bool) Config::hostingLimit('enable_db_translation_overrides', true)) {
            return [];
        }

        $cache = new FileCache();
        $cacheKey = 'i18n_overrides_' . $locale;
        $cached = $cache->get($cacheKey, null);
        if (is_array($cached)) {
            return $cached;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }

        try {
            $stmt = $pdo->prepare('SELECT translation_key, value FROM translations WHERE locale = :locale');
            $stmt->execute([':locale' => $locale]);
            $rows = $stmt->fetchAll();

            $overrides = [];
            foreach ($rows as $row) {
                $overrides[(string) $row['translation_key']] = (string) $row['value'];
            }
            $cache->set($cacheKey, $overrides);
            return $overrides;
        } catch (Throwable) {
            return [];
        }
    }
}
