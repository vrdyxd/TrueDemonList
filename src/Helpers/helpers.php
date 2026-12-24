<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\I18n;
use App\Core\Icons;
use App\Core\Security;
use App\Core\Session;
use App\Core\ThemeManager;

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function hosting_limit(string $key, mixed $default = null): mixed
{
    return Config::hostingLimit($key, $default);
}

function e(string|int|float|null $value): string
{
    return Security::escape($value);
}

/**
 * Translate a UI key using lang/{locale}.php (+ optional DB overrides).
 *
 * @param array<string, string|int|float> $params
 */
function __(string $key, array $params = []): string
{
    return I18n::translate($key, $params);
}

function url(string $path = ''): string
{
    return Config::url($path);
}

function asset(string $path): string
{
    return Config::asset($path);
}

function csrf_token(): string
{
    return Security::csrfToken();
}

function csrf_field(): string
{
    return Security::csrfField();
}

function current_locale(): string
{
    return I18n::locale();
}

function active_theme(): string
{
    return ThemeManager::activeTheme();
}

function active_background(): string
{
    return ThemeManager::activeBackground();
}

function icon(string $name, int $size = 16, string $class = ''): string
{
    return Icons::svg($name, $size, $class);
}

/**
 * Render a crisp local SVG country flag from assets/flags/{iso}.svg.
 */
function flag_img(?string $countryCode, ?string $title = null, int $width = 22): string
{
    $cc = strtolower(trim((string) ($countryCode ?? '')));
    if (preg_match('/^[a-z]{2}$/', $cc) !== 1) {
        return '';
    }
    $height = max(10, (int) round($width * 0.75));
    $label = $title !== null && $title !== '' ? $title : strtoupper($cc);
    $src = Config::asset('assets/flags/' . $cc . '.svg');
    return sprintf(
        '<img class="dll-flag-img" src="%s" width="%d" height="%d" alt="%s" title="%s" loading="lazy">',
        Security::escape($src),
        $width,
        $height,
        Security::escape(strtoupper($cc)),
        Security::escape($label)
    );
}

/**
 * Detect whether the app is being served from a local loopback host (localhost / 127.0.0.1 / ::1).
 * Used strictly for local developer ergonomics (local dev profile & readable error diagnostics).
 */
function is_local_host(): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }

    $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
    // Strip port (handling IPv6 brackets like [::1]:8000)
    if (str_starts_with($host, '[')) {
        $end = strpos($host, ']');
        $host = $end !== false ? substr($host, 1, $end - 1) : $host;
    } elseif (str_contains($host, ':')) {
        $host = explode(':', $host, 2)[0];
    }

    $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    $localHosts = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];
    $localRemotes = ['127.0.0.1', '::1', ''];

    return in_array($host, $localHosts, true) && in_array($remote, $localRemotes, true);
}

/**
 * Zero-dependency UTF-8 polyfills for mbstring functions so stock Windows PHP
 * (where extension=mbstring is commented out by default) never throws HTTP 500.
 */
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        $chars = @preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($chars) ? count($chars) : strlen($string);
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $chars = @preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars)) {
            return $length === null ? substr($string, $start) : substr($string, $start, $length);
        }
        return implode('', array_slice($chars, $start, $length));
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        static $ruMap = [
            'А'=>'а','Б'=>'б','В'=>'в','Г'=>'г','Д'=>'д','Е'=>'е','Ё'=>'ё','Ж'=>'ж','З'=>'з','И'=>'и','Й'=>'й',
            'К'=>'к','Л'=>'л','М'=>'м','Н'=>'н','О'=>'о','П'=>'п','Р'=>'р','С'=>'с','Т'=>'т','У'=>'у','Ф'=>'ф',
            'Х'=>'х','Ц'=>'ц','Ч'=>'ч','Ш'=>'ш','Щ'=>'щ','Ъ'=>'ъ','Ы'=>'ы','Ь'=>'ь','Э'=>'э','Ю'=>'ю','Я'=>'я',
        ];
        return strtolower(strtr($string, $ruMap));
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $string, ?string $encoding = null): string
    {
        static $ruMap = [
            'а'=>'А','б'=>'Б','в'=>'В','г'=>'Г','д'=>'Д','е'=>'Е','ё'=>'Ё','ж'=>'Ж','з'=>'З','и'=>'И','й'=>'Й',
            'к'=>'К','л'=>'Л','м'=>'М','н'=>'Н','о'=>'О','п'=>'П','р'=>'Р','с'=>'С','т'=>'Т','у'=>'У','ф'=>'Ф',
            'х'=>'Х','ц'=>'Ц','ч'=>'Ч','ш'=>'Ш','щ'=>'Щ','ъ'=>'Ъ','ы'=>'Ы','ь'=>'Ь','э'=>'Э','ю'=>'Ю','я'=>'Я',
        ];
        return strtoupper(strtr($string, $ruMap));
    }
}

if (!function_exists('mb_strpos')) {
    function mb_strpos(string $haystack, string $needle, int $offset = 0, ?string $encoding = null): int|false
    {
        $pos = strpos($haystack, $needle, $offset);
        if ($pos === false) {
            return false;
        }
        return mb_strlen(substr($haystack, 0, $pos));
    }
}

if (!function_exists('mb_chr')) {
    function mb_chr(int $codepoint, ?string $encoding = null): string|false
    {
        if ($codepoint < 0 || $codepoint > 0x10FFFF) {
            return false;
        }
        if ($codepoint <= 0x7F) {
            return chr($codepoint);
        }
        if ($codepoint <= 0x7FF) {
            return chr(0xC0 | ($codepoint >> 6)) . chr(0x80 | ($codepoint & 0x3F));
        }
        if ($codepoint <= 0xFFFF) {
            return chr(0xE0 | ($codepoint >> 12))
                . chr(0x80 | (($codepoint >> 6) & 0x3F))
                . chr(0x80 | ($codepoint & 0x3F));
        }
        return chr(0xF0 | ($codepoint >> 18))
            . chr(0x80 | (($codepoint >> 12) & 0x3F))
            . chr(0x80 | (($codepoint >> 6) & 0x3F))
            . chr(0x80 | ($codepoint & 0x3F));
    }
}

/**
 * Sticky demo mode detector: remembers ?demo=1 in session until ?demo=0 is visited.
 * Fixes navigation across Stats Viewer, Clans, Packs, and collapsed mobile drawer in demo mode.
 */
function is_demo_mode(?\App\Core\Request $request = null): bool
{
    $raw = $request !== null
        ? $request->query('demo', null)
        : ($_GET['demo'] ?? null);

    if ($raw === '1' || $raw === 1) {
        Session::set('dll_demo_mode', true);
        return true;
    }
    if ($raw === '0' || $raw === 0) {
        Session::forget('dll_demo_mode');
        return false;
    }

    return (bool) Session::get('dll_demo_mode', false);
}

/**
 * Build a URL that automatically preserves ?demo=1 while demo mode is active.
 */
function nav_url(string $path = ''): string
{
    $base = Config::url($path);
    if (!is_demo_mode()) {
        return $base;
    }
    if (str_contains($base, 'demo=')) {
        return $base;
    }
    return $base . (str_contains($base, '?') ? '&demo=1' : '?demo=1');
}

/**
 * Format level duration strictly as minutes and seconds (e.g. "1m 42s" or "0m 58s"),
 * stripping descriptive tier prefixes such as "Long (...)" or "XL (...)".
 */
function format_length_mmss(?string $raw): string
{
    $s = trim((string) ($raw ?? ''));
    if ($s === '') {
        return '';
    }
    // Extract parenthesized duration if present: e.g. "Long (1m 42s)" -> "1m 42s"
    if (preg_match('/\(([^)]+)\)/', $s, $m)) {
        $s = trim($m[1]);
    }
    if (preg_match('/(\d+)\s*m(?:in)?\s*(\d+)?\s*s?/i', $s, $m)) {
        $mins = (int) $m[1];
        $secs = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
        return sprintf('%dm %02ds', $mins, $secs);
    }
    if (preg_match('/(\d+):(\d{1,2})/', $s, $m)) {
        return sprintf('%dm %02ds', (int) $m[1], (int) $m[2]);
    }
    if (preg_match('/(\d+)\s*s(?:ec)?/i', $s, $m)) {
        $total = (int) $m[1];
        return sprintf('%dm %02ds', intdiv($total, 60), $total % 60);
    }
    // Plain GD length labels fallback -> approximate mm:ss or keep clean if numeric seconds
    if (ctype_digit($s)) {
        $total = (int) $s;
        return sprintf('%dm %02ds', intdiv($total, 60), $total % 60);
    }
    return $s;
}
