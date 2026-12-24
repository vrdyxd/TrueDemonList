<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ThemeManager
{
    public const COOKIE_THEME = 'dll_theme';
    public const COOKIE_BG = 'dll_bg';
    public const COOKIE_FONT = 'dll_font';
    public const COOKIE_SHARED_SLUG = 'dll_shared_theme';

    /** @var list<string> */
    public const PRESETS = ['dark', 'light', 'synthwave', 'cat', 'winter', 'halloween', 'neon22', 'custom'];

    /** @var list<string> */
    public const BACKGROUNDS = ['none', 'particles', 'gradient-mesh', 'gd-grid', 'snow', 'video', 'parallax-stars'];

    /** @var array<string, array{label: string, stack: string, google?: string}> */
    public const FONTS = [
        'inter' => [
            'label' => 'Inter (Default)',
            'stack' => "'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
            'google' => 'Inter:wght@400;600;700;800',
        ],
        'space-grotesk' => [
            'label' => 'Space Grotesk',
            'stack' => "'Space Grotesk', system-ui, sans-serif",
            'google' => 'Space+Grotesk:wght@400;600;700',
        ],
        'outfit' => [
            'label' => 'Outfit',
            'stack' => "'Outfit', system-ui, sans-serif",
            'google' => 'Outfit:wght@400;600;700;800',
        ],
        'rubik' => [
            'label' => 'Rubik (Cyrillic+)',
            'stack' => "'Rubik', system-ui, sans-serif",
            'google' => 'Rubik:wght@400;600;700;800',
        ],
        'comfortaa' => [
            'label' => 'Comfortaa (Rounded)',
            'stack' => "'Comfortaa', system-ui, sans-serif",
            'google' => 'Comfortaa:wght@400;600;700',
        ],
        'jetbrains-mono' => [
            'label' => 'JetBrains Mono',
            'stack' => "'JetBrains Mono', ui-monospace, monospace",
            'google' => 'JetBrains+Mono:wght@400;600;700',
        ],
        'fira-code' => [
            'label' => 'Fira Code',
            'stack' => "'Fira Code', ui-monospace, monospace",
            'google' => 'Fira+Code:wght@400;600;700',
        ],
        'system' => [
            'label' => 'System Native',
            'stack' => "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
        ],
    ];

    private static string $activeTheme = 'dark';
    private static string $activeBackground = 'gd-grid';
    private static string $activeFont = 'inter';
    /** @var array<string, mixed>|null */
    private static ?array $loadedSharedTheme = null;

    public static function boot(?Request $request = null): void
    {
        $defaultTheme = (string) Config::get('list.defaults.theme', 'dark');
        $defaultBg = (string) Config::get('list.defaults.background', 'gd-grid');

        // Optional holiday auto-seasonal switch (Winter Dec-Feb, Halloween Oct 20 - Nov 3)
        if ((bool) Config::get('list.defaults.auto_seasonal', false)) {
            $m = (int) date('n');
            $d = (int) date('j');
            if (($m === 10 && $d >= 20) || ($m === 11 && $d <= 3)) {
                $defaultTheme = 'halloween';
            } elseif ($m === 12 || $m === 1 || $m === 2) {
                $defaultTheme = 'winter';
                $defaultBg = 'snow';
            }
        }
        if (!in_array($defaultTheme, self::PRESETS, true)) {
            $defaultTheme = 'dark';
        }

        $qTheme = $request ? $request->query('theme', null) : null;
        $cookieTheme = $qTheme ?? ($request ? $request->cookie(self::COOKIE_THEME) : ($_COOKIE[self::COOKIE_THEME] ?? null));
        $candidateTheme = is_string($cookieTheme) ? strtolower(trim($cookieTheme)) : $defaultTheme;
        self::$activeTheme = in_array($candidateTheme, self::PRESETS, true) ? $candidateTheme : $defaultTheme;

        if (!in_array($defaultBg, self::BACKGROUNDS, true)) {
            $defaultBg = 'gd-grid';
        }

        $qBg = $request ? $request->query('bg', null) : null;
        $cookieBg = $qBg ?? ($request ? $request->cookie(self::COOKIE_BG) : ($_COOKIE[self::COOKIE_BG] ?? null));
        $candidateBg = is_string($cookieBg) ? strtolower(trim($cookieBg)) : $defaultBg;
        if (!in_array($candidateBg, self::BACKGROUNDS, true)) {
            $candidateBg = $defaultBg;
        }
        self::$activeBackground = $candidateBg;

        $defaultFont = strtolower(trim((string) Config::get('list.defaults.font', 'inter')));
        if (!isset(self::FONTS[$defaultFont])) {
            $defaultFont = 'inter';
        }
        $qFont = $request ? $request->query('font', null) : null;
        $cookieFont = $qFont ?? ($request ? $request->cookie(self::COOKIE_FONT) : ($_COOKIE[self::COOKIE_FONT] ?? null));
        $candidateFont = is_string($cookieFont) ? strtolower(trim($cookieFont)) : $defaultFont;
        self::$activeFont = isset(self::FONTS[$candidateFont]) ? $candidateFont : $defaultFont;
    }

    public static function activeTheme(): string
    {
        return self::$activeTheme;
    }

    public static function activeBackground(): string
    {
        return self::$activeBackground;
    }

    public static function activeFont(): string
    {
        return self::$activeFont;
    }

    public static function fontStack(?string $fontKey = null): string
    {
        $key = $fontKey ?? self::$activeFont;
        return self::FONTS[$key]['stack'] ?? self::FONTS['inter']['stack'];
    }

    public static function googleFontHref(?string $fontKey = null): ?string
    {
        $key = $fontKey ?? self::$activeFont;
        $spec = self::FONTS[$key]['google'] ?? null;
        if (!is_string($spec) || $spec === '') {
            return null;
        }
        return 'https://fonts.googleapis.com/css2?family=' . $spec . '&display=swap';
    }

    /**
     * @param array<string, mixed>|null $themeRow
     */
    public static function setSharedTheme(?array $themeRow): void
    {
        self::$loadedSharedTheme = $themeRow;
        if ($themeRow !== null) {
            self::$activeTheme = 'custom';
            $bg = (string) ($themeRow['background_style'] ?? self::$activeBackground);
            if (in_array($bg, self::BACKGROUNDS, true)) {
                if ($bg === 'video' && !(bool) Config::hostingLimit('enable_video_backgrounds', false)) {
                    $bg = 'gradient-mesh';
                }
                self::$activeBackground = $bg;
            }
            $font = strtolower(trim((string) ($themeRow['font_family'] ?? '')));
            if ($font !== '' && isset(self::FONTS[$font])) {
                self::$activeFont = $font;
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function sharedTheme(): ?array
    {
        return self::$loadedSharedTheme;
    }

    public static function inlineCssVariables(): string
    {
        $vars = Config::brandColorVars();
        $vars['--font-sans'] = self::fontStack();

        if (self::$loadedSharedTheme !== null) {
            $map = [
                '--accent' => self::$loadedSharedTheme['accent_color'] ?? null,
                '--bg' => self::$loadedSharedTheme['bg_color'] ?? null,
                '--card-bg' => self::$loadedSharedTheme['card_bg_color'] ?? null,
                '--text' => self::$loadedSharedTheme['text_color'] ?? null,
                '--header-bg' => self::$loadedSharedTheme['header_bg_color'] ?? null,
            ];
            foreach ($map as $cssVar => $hex) {
                $clean = Security::sanitizeHexColor(is_string($hex) ? $hex : null);
                if ($clean !== null) {
                    $vars[$cssVar] = $clean;
                }
            }
        }

        $declarations = [];
        foreach ($vars as $name => $value) {
            $declarations[] = $name . ': ' . $value . ';';
        }

        return ':root { ' . implode(' ', $declarations) . ' }';
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        if (!preg_match('/^[a-z0-9\-]{4,40}$/', $slug)) {
            return null;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM user_themes WHERE slug = :slug AND is_public = 1 LIMIT 1');
            $stmt->execute([':slug' => $slug]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return null;
            }
            $pdo->prepare('UPDATE user_themes SET views_count = views_count + 1 WHERE id = :id')
                ->execute([':id' => (int) $row['id']]);
            return $row;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Community public themes gallery (item 5.5).
     *
     * @return array{db_connected: bool, items: list<array<string, mixed>>}
     */
    public static function listPublicThemes(string $sort = 'popular', string $query = '', ?int $viewerUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => []];
        }

        try {
            $where = 't.is_public = 1';
            $params = [];
            $q = trim($query);
            if ($q !== '') {
                $where .= ' AND (t.name LIKE :q1 OR u.username LIKE :q2)';
                $params[':q1'] = '%' . $q . '%';
                $params[':q2'] = '%' . $q . '%';
            }

            $order = match ($sort) {
                'newest' => 't.created_at DESC',
                'views' => 't.views_count DESC, t.created_at DESC',
                default => 'COALESCE(t.likes_count, 0) DESC, t.views_count DESC, t.created_at DESC',
            };

            $stmt = $pdo->prepare(
                "SELECT t.*, u.username AS author_username, u.display_name AS author_display_name
                 FROM user_themes t
                 LEFT JOIN users u ON u.id = t.author_user_id
                 WHERE {$where}
                 ORDER BY {$order}
                 LIMIT 60"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $liked = [];
            if ($viewerUserId !== null && $rows !== []) {
                try {
                    $ls = $pdo->prepare('SELECT theme_id FROM theme_likes WHERE user_id = :u');
                    $ls->execute([':u' => $viewerUserId]);
                    $liked = array_flip(array_map('intval', $ls->fetchAll(\PDO::FETCH_COLUMN)));
                } catch (Throwable) {
                }
            }

            foreach ($rows as &$r) {
                $r['is_liked'] = isset($liked[(int) $r['id']]);
                $r['share_url'] = Config::url('theme/' . (string) $r['slug']);
                $r['author_label'] = !empty($r['author_display_name'])
                    ? (string) $r['author_display_name']
                    : (!empty($r['author_username']) ? (string) $r['author_username'] : 'Community');
            }
            unset($r);

            return ['db_connected' => true, 'items' => $rows];
        } catch (Throwable) {
            return ['db_connected' => false, 'items' => []];
        }
    }

    /**
     * Toggle like on a community theme.
     *
     * @return array{ok: bool, liked?: bool, likes_count?: int, error?: string}
     */
    public static function toggleLike(string $slug, int $userId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => 'Database unavailable.'];
        }
        try {
            $s = $pdo->prepare('SELECT id FROM user_themes WHERE slug = :s AND is_public = 1 LIMIT 1');
            $s->execute([':s' => $slug]);
            $tid = (int) ($s->fetchColumn() ?: 0);
            if ($tid <= 0) {
                return ['ok' => false, 'error' => 'Theme not found.'];
            }

            $chk = $pdo->prepare('SELECT 1 FROM theme_likes WHERE theme_id = :t AND user_id = :u');
            $chk->execute([':t' => $tid, ':u' => $userId]);
            if ($chk->fetchColumn()) {
                $pdo->prepare('DELETE FROM theme_likes WHERE theme_id = :t AND user_id = :u')->execute([':t' => $tid, ':u' => $userId]);
                $liked = false;
            } else {
                $pdo->prepare('INSERT IGNORE INTO theme_likes (theme_id, user_id) VALUES (:t, :u)')->execute([':t' => $tid, ':u' => $userId]);
                $liked = true;
            }
            $cnt = (int) $pdo->query("SELECT COUNT(*) FROM theme_likes WHERE theme_id = {$tid}")->fetchColumn();
            $pdo->prepare('UPDATE user_themes SET likes_count = :c WHERE id = :t')->execute([':c' => $cnt, ':t' => $tid]);
            return ['ok' => true, 'liked' => $liked, 'likes_count' => $cnt];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, persisted: bool, slug?: string, url?: string, theme?: array<string, string>, error?: string}
     */
    public static function publish(array $input, ?int $authorUserId = null): array
    {
        if (!Config::featureEnabled('public_themes_enabled')) {
            return ['ok' => false, 'persisted' => false, 'error' => 'Public themes are disabled.'];
        }

        $name = trim((string) ($input['name'] ?? 'Custom Theme'));
        if ($name === '') {
            $name = 'Custom Theme';
        }
        $name = mb_substr($name, 0, 80, 'UTF-8');

        $vars = isset($input['variables']) && is_array($input['variables']) ? $input['variables'] : [];
        $accent = Security::sanitizeHexColor((string) ($input['accent'] ?? $vars['--accent'] ?? '#6366f1'));
        $bg = Security::sanitizeHexColor((string) ($input['bg'] ?? $vars['--bg'] ?? '#0b0f1a'));
        $cardBg = Security::sanitizeHexColor((string) ($input['card_bg'] ?? $vars['--card-bg'] ?? '#131b2e'));
        $text = Security::sanitizeHexColor((string) ($input['text'] ?? $vars['--text'] ?? '#f1f5f9'));
        $headerBg = Security::sanitizeHexColor((string) ($input['header_bg'] ?? $vars['--header-bg'] ?? '#0e1424'));

        if ($accent === null || $bg === null || $cardBg === null || $text === null || $headerBg === null) {
            return ['ok' => false, 'persisted' => false, 'error' => 'All 5 theme colors must be valid hex values (#RRGGBB).'];
        }

        $basePreset = strtolower(trim((string) ($input['base_preset'] ?? 'dark')));
        if (!in_array($basePreset, ['dark', 'light', 'synthwave', 'cat', 'winter', 'halloween', 'neon22'], true)) {
            $basePreset = 'dark';
        }

        $background = strtolower(trim((string) ($input['background'] ?? $input['background_type'] ?? self::$activeBackground)));
        if (!in_array($background, self::BACKGROUNDS, true)) {
            $background = 'gd-grid';
        }

        $font = strtolower(trim((string) ($input['font'] ?? $input['font_family'] ?? self::$activeFont)));
        if (!isset(self::FONTS[$font])) {
            $font = 'inter';
        }

        $videoBgUrl = Security::sanitizeExternalUrl(isset($input['video_bg_url']) ? (string) $input['video_bg_url'] : null, ['https', 'http'], 512);
        $customGoogleFont = trim((string) ($input['custom_google_font'] ?? ''));
        $customGoogleFont = ($customGoogleFont !== '' && preg_match('/^[a-zA-Z0-9 \-+]{2,64}$/', $customGoogleFont) === 1) ? $customGoogleFont : null;

        $slugPrefix = Security::slugify($name, 'theme');
        $slug = substr($slugPrefix, 0, 24) . '-' . substr(Security::generateSlug(4), 0, 8);

        $themePayload = [
            'name' => $name,
            'base_preset' => $basePreset,
            'accent' => $accent,
            'bg' => $bg,
            'card_bg' => $cardBg,
            'text' => $text,
            'header_bg' => $headerBg,
            'background' => $background,
            'font' => $font,
            'video_bg_url' => $videoBgUrl ?? '',
            'custom_google_font' => $customGoogleFont ?? '',
        ];

        $pdo = Database::tryConnection();
        if ($pdo !== null) {
            try {
                // Support pre-006, 006, and 010 (video_bg_url + custom_google_font) schemas seamlessly
                $hasFontCol = (int) $pdo->query(
                    "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'user_themes' AND column_name = 'font_family'"
                )->fetchColumn() > 0;

                if ($hasFontCol) {
                    $stmt = $pdo->prepare(
                        'INSERT INTO user_themes
                            (slug, name, author_user_id, base_preset, accent_color, bg_color, card_bg_color, text_color, header_bg_color, background_style, font_family, is_public)
                         VALUES
                            (:slug, :name, :author_user_id, :base_preset, :accent, :bg, :card_bg, :text, :header_bg, :background, :font, 1)'
                    );
                    $stmt->execute([
                        ':slug' => $slug, ':name' => $name, ':author_user_id' => $authorUserId,
                        ':base_preset' => $basePreset, ':accent' => $accent, ':bg' => $bg,
                        ':card_bg' => $cardBg, ':text' => $text, ':header_bg' => $headerBg,
                        ':background' => $background, ':font' => $font,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO user_themes
                            (slug, name, author_user_id, base_preset, accent_color, bg_color, card_bg_color, text_color, header_bg_color, background_style, is_public)
                         VALUES
                            (:slug, :name, :author_user_id, :base_preset, :accent, :bg, :card_bg, :text, :header_bg, :background, 1)'
                    );
                    $stmt->execute([
                        ':slug' => $slug, ':name' => $name, ':author_user_id' => $authorUserId,
                        ':base_preset' => $basePreset, ':accent' => $accent, ':bg' => $bg,
                        ':card_bg' => $cardBg, ':text' => $text, ':header_bg' => $headerBg,
                        ':background' => $background,
                    ]);
                }

                $newThemeId = (int) $pdo->lastInsertId();
                if ($newThemeId > 0 && ($videoBgUrl !== null || $customGoogleFont !== null)) {
                    try {
                        $pdo->prepare('UPDATE user_themes SET video_bg_url = :v, custom_google_font = :gf WHERE id = :id')
                            ->execute([':v' => $videoBgUrl, ':gf' => $customGoogleFont, ':id' => $newThemeId]);
                    } catch (Throwable) {
                    }
                }

                return [
                    'ok' => true,
                    'persisted' => true,
                    'slug' => $slug,
                    'url' => Config::publicUrl('theme/' . $slug),
                    'theme' => $themePayload,
                ];
            } catch (Throwable) {
            }
        }

        $encoded = rtrim(strtr(base64_encode((string) json_encode($themePayload)), '+/', '-_'), '=');
        return [
            'ok' => true,
            'persisted' => false,
            'slug' => $slug,
            'url' => Config::publicUrl('?theme_hash=' . rawurlencode($encoded)),
            'theme' => $themePayload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function clientConfig(): array
    {
        $fontsExport = [];
        foreach (self::FONTS as $k => $info) {
            $fontsExport[$k] = [
                'label' => $info['label'],
                'stack' => $info['stack'],
                'google' => isset($info['google']) ? 'https://fonts.googleapis.com/css2?family=' . $info['google'] . '&display=swap' : null,
            ];
        }

        return [
            'basePath' => Config::basePath(),
            'isDemo' => is_demo_mode(),
            'activeTheme' => self::$activeTheme,
            'activeBackground' => self::$activeBackground,
            'activeFont' => self::$activeFont,
            'presets' => ['dark', 'light', 'synthwave', 'cat', 'winter', 'halloween', 'neon22'],
            'backgrounds' => self::BACKGROUNDS,
            'fonts' => $fontsExport,
            'videoEnabled' => true,
            'levelBannersEnabled' => Config::featureEnabled('level_banners_enabled'),
            'animatedBannersEnabled' => (bool) Config::hostingLimit('enable_animated_banners', true),
            'ajaxPageSize' => (int) Config::hostingLimit('ajax_page_size', 25),
            'defaultVideoUrl' => (string) Config::get('list.defaults.video_bg_url', ''),
            'particlesMaxCount' => (int) Config::hostingLimit('particles_max_count', 36),
            'infinityFreeMode' => Config::isInfinityFreeMode(),
            'isLoggedIn' => Session::userId() !== null,
            'brandColors' => Config::brandColorVars(),
            'sharedTheme' => self::$loadedSharedTheme !== null ? [
                'slug' => (string) self::$loadedSharedTheme['slug'],
                'name' => (string) self::$loadedSharedTheme['name'],
                'accent' => (string) self::$loadedSharedTheme['accent_color'],
                'bg' => (string) self::$loadedSharedTheme['bg_color'],
                'card_bg' => (string) self::$loadedSharedTheme['card_bg_color'],
                'text' => (string) self::$loadedSharedTheme['text_color'],
                'header_bg' => (string) self::$loadedSharedTheme['header_bg_color'],
                'background' => (string) self::$loadedSharedTheme['background_style'],
                'font' => (string) (self::$loadedSharedTheme['font_family'] ?? 'inter'),
                'video_bg_url' => (string) (self::$loadedSharedTheme['video_bg_url'] ?? ''),
                'custom_google_font' => (string) (self::$loadedSharedTheme['custom_google_font'] ?? ''),
            ] : null,
            'csrfToken' => Security::csrfToken(),
            'endpoints' => [
                'publishTheme' => Config::url('api/themes/publish'),
                'setLocale' => Config::url('api/locale'),
                'levels' => Config::url('api/levels'),
                'toggleFavorite' => Config::url('api/favorites/toggle'),
                'levelBase' => Config::url('demons'),
                'search' => Config::url('api/search'),
            ],
        ];
    }
}
