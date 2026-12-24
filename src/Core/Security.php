<?php
declare(strict_types=1);

namespace App\Core;

final class Security
{
    public static function escape(string|int|float|null $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        $key = (string) Config::get('security.csrf_token_key', '_csrf_token');
        $token = Session::get($key);
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            Session::set($key, $token);
        }
        return $token;
    }

    public static function verifyCsrfToken(?string $candidate): bool
    {
        if ($candidate === null || $candidate === '') {
            return false;
        }
        return hash_equals(self::csrfToken(), $candidate);
    }

    public static function csrfField(): string
    {
        $key = (string) Config::get('security.csrf_token_key', '_csrf_token');
        return '<input type="hidden" name="' . self::escape($key) . '" value="' . self::escape(self::csrfToken()) . '">';
    }

    /**
     * Validate a #RRGGBB hex color string strictly to prevent CSS injection.
     */
    public static function sanitizeHexColor(?string $color): ?string
    {
        if ($color === null) {
            return null;
        }
        $trimmed = strtolower(trim($color));
        if (preg_match('/^#[0-9a-f]{6}$/', $trimmed) === 1) {
            return $trimmed;
        }
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $trimmed, $m) === 1) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        return null;
    }

    /**
     * Validate external URLs (avatars, videos, social links).
     * Rejects javascript:, data:, vbscript: and disallowed schemes.
     *
     * @param list<string> $allowedSchemes
     */
    public static function sanitizeExternalUrl(?string $url, array $allowedSchemes = ['https'], int $maxLength = 512): ?string
    {
        if ($url === null) {
            return null;
        }
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > $maxLength) {
            return null;
        }
        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if ($host === '' || !in_array($scheme, $allowedSchemes, true)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Validate a media/banner URL: accepts external https:// URLs or safe local
     * workspace-relative asset paths (assets/... or config/assets/...).
     */
    public static function sanitizeMediaUrl(?string $url, int $maxLength = 512): ?string
    {
        if ($url === null) {
            return null;
        }
        $trimmed = trim($url);
        if ($trimmed === '' || strlen($trimmed) > $maxLength) {
            return null;
        }

        if (preg_match('#^https://#i', $trimmed) === 1) {
            return self::sanitizeExternalUrl($trimmed, ['https'], $maxLength);
        }

        // Safe relative asset paths (e.g. assets/banners/acheron.webp)
        $cleanRel = ltrim(str_replace('\\', '/', $trimmed), '/');
        if (
            !str_contains($cleanRel, '..')
            && preg_match('#^(assets|config/assets)/[a-zA-Z0-9_\-./]+$#', $cleanRel) === 1
        ) {
            return Config::url($cleanRel);
        }

        return null;
    }

    /**
     * Validate CSS object-position value for banner framing (e.g. "center", "top", "50% 30%").
     */
    public static function sanitizeObjectPosition(?string $value): string
    {
        if ($value === null) {
            return 'center';
        }
        $trimmed = strtolower(trim($value));
        if (preg_match('/^(center|top|bottom|left|right|[0-9]{1,3}%)( (center|top|bottom|left|right|[0-9]{1,3}%))?$/', $trimmed) === 1) {
            return $trimmed;
        }
        return 'center';
    }

    /**
     * Extract a YouTube video ID from standard watch/youtu.be/shorts/embed URLs.
     */
    public static function extractYouTubeId(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }
        if (preg_match(
            '#(?:youtube\.com/(?:watch\?.*?v=|embed/|shorts/|live/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i',
            $url,
            $matches
        ) === 1) {
            return $matches[1];
        }
        return null;
    }

    /**
     * Convert a YouTube URL into a privacy-enhanced embed iframe URL.
     */
    public static function youtubeEmbedUrl(?string $url): ?string
    {
        $id = self::extractYouTubeId($url);
        return $id !== null ? 'https://www.youtube-nocookie.com/embed/' . $id : null;
    }

    /**
     * Lightweight server-free avatar resolver:
     * 1. Validated external HTTPS avatar_url
     * 2. Discord CDN avatar if discord_user_id + discord_avatar_hash exist
     * 3. Deterministic inline SVG monogram (zero disk/GD usage on InfinityFree)
     *
     * @param array<string, mixed> $user
     */
    public static function resolveAvatarUrl(array $user): string
    {
        $schemes = (array) Config::get('hosting.avatars.allowed_schemes', ['https']);
        $maxLen = (int) Config::get('hosting.avatars.max_url_length', 512);
        $mode = (string) Config::get('hosting.avatars.mode', 'external_url');

        if ($mode !== 'discord_only') {
            $custom = self::sanitizeExternalUrl(
                isset($user['avatar_url']) ? (string) $user['avatar_url'] : null,
                $schemes,
                $maxLen
            );
            if ($custom !== null) {
                return $custom;
            }
        }

        $discordId = preg_replace('/[^0-9]/', '', (string) ($user['discord_user_id'] ?? ''));
        $discordHash = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($user['discord_avatar_hash'] ?? ''));
        if ($discordId !== '' && $discordHash !== '') {
            $ext = str_starts_with($discordHash, 'a_') ? 'gif' : 'webp';
            return sprintf('https://cdn.discordapp.com/avatars/%s/%s.%s?size=128', $discordId, $discordHash, $ext);
        }

        $label = trim((string) ($user['display_name'] ?? $user['username'] ?? '?'));
        return self::monogramAvatarDataUri($label !== '' ? $label : '?');
    }

    public static function monogramAvatarDataUri(string $name): string
    {
        $initial = mb_strtoupper(mb_substr(trim($name), 0, 2, 'UTF-8'), 'UTF-8');
        $hue = hexdec(substr(hash('sha256', strtolower($name)), 0, 4)) % 360;
        $safeInitial = htmlspecialchars($initial, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%%" stop-color="hsl(%d,72%%,54%%)"/>'
            . '<stop offset="100%%" stop-color="hsl(%d,72%%,38%%)"/>'
            . '</linearGradient></defs>'
            . '<rect width="64" height="64" rx="16" fill="url(#g)"/>'
            . '<text x="32" y="34" text-anchor="middle" dominant-baseline="central" '
            . 'fill="#ffffff" font-family="system-ui,sans-serif" font-weight="700" font-size="24">%s</text>'
            . '</svg>',
            $hue,
            ($hue + 38) % 360,
            $safeInitial
        );

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }

    public static function generateSlug(int $bytes = 6): string
    {
        return bin2hex(random_bytes(max(4, $bytes)));
    }

    public static function slugify(string $value, string $fallback = 'item'): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        return $slug !== '' ? substr($slug, 0, 80) : $fallback;
    }

    /**
     * Send baseline security headers while honoring embed.allow_iframe config.
     */
    public static function sendSecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');

        $allowIframe = (bool) Config::get('list.embed.allow_iframe', false);
        if (!$allowIframe) {
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'");
            return;
        }

        $ancestors = array_values(array_filter(
            (array) Config::get('list.embed.frame_ancestors', []),
            static fn (mixed $v): bool => is_string($v) && trim($v) !== ''
        ));

        if ($ancestors === []) {
            header('Content-Security-Policy: frame-ancestors *');
        } else {
            $safeAncestors = array_map(
                static fn (string $origin): string => preg_replace('/[^a-zA-Z0-9:\-\.\/*]/', '', $origin) ?? '',
                $ancestors
            );
            header("Content-Security-Policy: frame-ancestors 'self' " . implode(' ', $safeAncestors));
        }
    }
}
