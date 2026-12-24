<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Core\ThemeManager;
use App\Services\AuthService;
use App\Services\CommentService;
use App\Services\ExpansionService;
use App\Services\GdBrowserService;

final class ExpansionController extends BaseController
{
    public function changelog(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $data = (new ExpansionService())->changelog($isDemo);
        return $this->render('pages/changelog', $request, [
            'pageTitle' => __('nav.changelog'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'groups' => $data['groups'],
        ]);
    }

    public function changelogRss(Request $request, array $params = []): Response
    {
        return Response::xml((new ExpansionService())->changelogRss(is_demo_mode($request)));
    }

    public function compare(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $p1 = trim((string) $request->query('p1', $isDemo ? 'zoink' : ''));
        $p2 = trim((string) $request->query('p2', $isDemo ? 'trick' : ''));
        $cmp = (new ExpansionService())->comparePlayers($p1, $p2, $isDemo);
        $playerOptions = $isDemo
            ? \App\Services\DemoStatsProvider::players()
            : ((new \App\Services\StatsService())->loadAllRankedPlayers() ?? []);

        return $this->render('pages/compare', $request, [
            'pageTitle' => __('nav.compare'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'p1Query' => $p1,
            'p2Query' => $p2,
            'compare' => $cmp,
            'playerOptions' => array_slice($playerOptions, 0, 200),
        ]);
    }

    public function contacts(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $staff = (new ExpansionService())->staffContacts($isDemo);
        $user = AuthService::currentUser();
        return $this->render('pages/contacts', $request, [
            'pageTitle' => __('nav.contacts'),
            'activeNav' => 'info',
            'isDemo' => $isDemo,
            'staffList' => $staff,
            'isStaffUser' => AuthService::isStaff($user),
        ]);
    }

    public function upcoming(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $data = (new ExpansionService())->upcomingDemons($isDemo);
        return $this->render('pages/upcoming', $request, [
            'pageTitle' => __('nav.upcoming'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'items' => $data['items'],
        ]);
    }

    public function upcomingShow(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $isDemo = is_demo_mode($request);
        $item = (new ExpansionService())->findUpcomingById($id, $isDemo);
        if ($item === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('level.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('level.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/upcoming_detail', $request, [
            'pageTitle' => (string) $item['name'] . ' — ' . __('nav.upcoming'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'level' => $item,
        ]);
    }

    public function pending(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $data = (new ExpansionService())->pendingLevels($isDemo);
        return $this->render('pages/pending', $request, [
            'pageTitle' => __('pending.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'items' => $data['items'],
            'submissions' => $data['submissions'],
        ]);
    }

    public function pendingShow(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        $isDemo = is_demo_mode($request);
        $item = (new ExpansionService())->findPendingById($id, $isDemo);
        if ($item === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('level.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('level.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/pending_detail', $request, [
            'pageTitle' => (string) $item['name'] . ' — ' . __('pending.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'level' => $item,
        ]);
    }

    public function themesGallery(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $sort = strtolower(trim((string) $request->query('sort', 'popular')));
        $q = trim((string) $request->query('q', ''));
        $data = ThemeManager::listPublicThemes($sort, $q, Session::userId());

        $items = $data['items'];
        if ($items === [] && $isDemo) {
            $items = [
                ['slug' => 'neon-ocean-demo', 'name' => 'Neon Ocean', 'author_label' => 'Zoink', 'accent_color' => '#06b6d4', 'bg_color' => '#020617', 'card_bg_color' => '#0f172a', 'text_color' => '#f8fafc', 'header_bg_color' => '#020617', 'background_style' => 'particles', 'font_family' => 'space-grotesk', 'likes_count' => 42, 'views_count' => 310, 'is_liked' => false, 'share_url' => nav_url('')],
                ['slug' => 'crimson-wave-demo', 'name' => 'Crimson Wave', 'author_label' => 'wPopoff', 'accent_color' => '#ef4444', 'bg_color' => '#09090b', 'card_bg_color' => '#18181b', 'text_color' => '#fafafa', 'header_bg_color' => '#09090b', 'background_style' => 'gd-grid', 'font_family' => 'outfit', 'likes_count' => 27, 'views_count' => 195, 'is_liked' => false, 'share_url' => nav_url('')],
                ['slug' => 'sakura-cat-demo', 'name' => 'Sakura Mint', 'author_label' => 'Trick', 'accent_color' => '#ec4899', 'bg_color' => '#fdf2f8', 'card_bg_color' => '#ffffff', 'text_color' => '#3b0764', 'header_bg_color' => '#fce7f3', 'background_style' => 'gradient-mesh', 'font_family' => 'comfortaa', 'likes_count' => 35, 'views_count' => 240, 'is_liked' => false, 'share_url' => nav_url('')],
            ];
        }

        return $this->render('pages/themes_gallery', $request, [
            'pageTitle' => __('nav.themes_gallery'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'sort' => $sort,
            'searchQuery' => $q,
            'themes' => $items,
        ]);
    }

    public function likeTheme(Request $request, array $params): Response
    {
        if ($csrf = $this->requireCsrf($request)) return $csrf;
        $uid = Session::userId();
        if ($uid === null) return $this->json(['ok' => false, 'error' => __('auth.login_required')], 401);
        $res = ThemeManager::toggleLike((string) ($params['slug'] ?? ''), $uid);
        return $this->json($res, $res['ok'] ? 200 : 400);
    }

    public function globalSearch(Request $request, array $params = []): Response
    {
        $q = trim((string) $request->query('q', ''));
        $groups = (new ExpansionService())->globalSearch($q, is_demo_mode($request));
        return $this->json(['ok' => true, 'groups' => $groups]);
    }

    public function saveRouletteScore(Request $request, array $params = []): Response
    {
        if ($csrf = $this->requireCsrf($request)) return $csrf;
        if (!(new RateLimiter())->allow('roulette_score', RateLimiter::clientIp(), 15, 300)) {
            return $this->json(['ok' => false, 'error' => 'Rate limit exceeded.'], 429);
        }
        $body = $request->json() ?? $request->post;
        $user = AuthService::currentUser();
        $playerName = $user !== null ? AuthService::displayName($user) : trim((string) ($body['player_name'] ?? 'Guest'));
        $res = (new ExpansionService())->saveRouletteRun(
            $user !== null ? (int) $user['id'] : null,
            $playerName,
            (string) ($body['source_mode'] ?? 'main'),
            (int) ($body['score_reached'] ?? 0),
            (int) ($body['levels_cleared'] ?? 0),
            (int) ($body['skips_used'] ?? 0),
            isset($body['seed_code']) ? (string) $body['seed_code'] : null
        );
        return $this->json($res, $res['ok'] ? 200 : 400);
    }

    public function gdBrowserLookup(Request $request, array $params): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return $this->json(['ok' => false, 'error' => __('auth.login_required')], 401);
        }
        if (!(new RateLimiter())->allow('gdbrowser', (string) $user['id'], 20, 60)) {
            return $this->json(['ok' => false, 'error' => 'Rate limit exceeded.'], 429);
        }
        $res = GdBrowserService::fetchLevel((string) ($params['id'] ?? ''));
        return $this->json($res, $res['ok'] ? 200 : 404);
    }

    /**
     * Same-origin SSRF-safe image proxy for HTML5 Canvas PNG Share Cards
     * (allows YouTube thumbnails & external avatars to render without CORS tainting).
     */
    public function imageProxy(Request $request, array $params = []): Response
    {
        if (!(new RateLimiter())->allow('image_proxy', RateLimiter::clientIp(), 60, 60)) {
            return Response::text('Rate limit exceeded', 429);
        }

        $rawUrl = trim((string) $request->query('url', ''));
        $safeUrl = Security::sanitizeExternalUrl($rawUrl, ['https'], 512);
        if ($safeUrl === null) {
            return Response::text('Invalid image URL', 400);
        }

        $parts = parse_url($safeUrl);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
        ) {
            return Response::text('Disallowed URL', 400);
        }

        if (!self::isPublicHost($host)) {
            return Response::text('Disallowed host', 403);
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Accept: image/avif,image/webp,image/png,image/jpeg,image/gif,*/*;q=0.5\r\nUser-Agent: TrueDemonList/3.0\r\n",
                'timeout' => 5,
                'follow_location' => 0,
                'max_redirects' => 0,
                'ignore_errors' => true,
            ],
        ]);

        $bytes = @file_get_contents($safeUrl, false, $ctx, 0, 3 * 1024 * 1024);
        if (!is_string($bytes) || $bytes === '') {
            return Response::text('Upstream fetch failed', 502);
        }

        $mime = self::detectSafeRasterImageMime($bytes);
        if ($mime === null) {
            return Response::text('Unsupported image format', 415);
        }

        return new Response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private static function isPublicHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }
        $ips = [];
        $v4 = @gethostbynamel($host);
        if (is_array($v4)) {
            $ips = array_merge($ips, $v4);
        }
        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($host, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $rec) {
                    if (!empty($rec['ipv6']) && is_string($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }
        return true;
    }

    private static function detectSafeRasterImageMime(string $bytes): ?string
    {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (function_exists('getimagesizefromstring')) {
            $info = @getimagesizefromstring($bytes);
            if (is_array($info) && isset($info['mime']) && in_array($info['mime'], $allowed, true)) {
                return (string) $info['mime'];
            }
        }
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) return 'image/jpeg';
        if (str_starts_with($bytes, "\x89PNG\r\n\x1A\n")) return 'image/png';
        if (str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) return 'image/gif';
        if (strlen($bytes) >= 12 && str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') return 'image/webp';
        return null;
    }

    public function postComment(Request $request, array $params): Response
    {
        $rank = (int) ($params['rank'] ?? 0);
        $back = Config::url('demons/' . $rank);
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($back);
        }
        $uid = Session::userId();
        if ($uid === null) return Response::redirect(Config::url('login'));
        if (!(new RateLimiter())->allow('comment', (string) $uid, 10, 120)) {
            Session::flash('error', 'Too many comments. Please wait.');
            return Response::redirect($back);
        }

        $pdo = Database::tryConnection();
        $did = $pdo ? (int) ($pdo->query("SELECT id FROM demons WHERE position = {$rank} LIMIT 1")->fetchColumn() ?: 0) : 0;
        if ($did <= 0) return Response::redirect($back);

        $res = (new CommentService())->post($did, $uid, (string) $request->input('body', ''), is_numeric($request->input('parent_id', null)) ? (int) $request->input('parent_id') : null);
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('level.comment_posted') : (string) ($res['error'] ?? 'Error'));
        return Response::redirect($back);
    }

    public function reportComment(Request $request, array $params): Response
    {
        if ($csrf = $this->requireCsrf($request)) return $csrf;
        $ok = (new CommentService())->report((int) ($params['id'] ?? 0));
        return $this->json(['ok' => $ok]);
    }

    public function sitemap(Request $request, array $params = []): Response
    {
        return Response::xml((new ExpansionService())->sitemapXml());
    }

    public function robots(Request $request, array $params = []): Response
    {
        return Response::text((new ExpansionService())->robotsTxt());
    }

    /**
     * Level vs Level Comparison (/compare-levels).
     *
     * @param array<string, string> $params
     */
    public function compareLevels(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $r1 = (int) $request->query('l1', '0');
        $r2 = (int) $request->query('l2', '0');
        if ($isDemo && $r1 <= 0 && $r2 <= 0) {
            $r1 = 1;
            $r2 = 2;
        }
        $repo = new \App\Services\LevelRepository();
        $allLevels = $isDemo
            ? \App\Services\DemoLevelProvider::allLevels()
            : $repo->search(['tier' => 'all'], 1, 200)['items'];
        $cmp = (new ExpansionService())->compareLevels($r1, $r2, $isDemo);

        return $this->render('pages/compare_levels', $request, [
            'pageTitle' => __('compare_levels.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'allLevels' => $allLevels,
            'rank1' => $r1,
            'rank2' => $r2,
            'compare' => $cmp,
        ]);
    }

    /**
     * Play Later / To-Do Queue (/todo).
     *
     * @param array<string, string> $params
     */
    public function todoQueue(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $uid = \App\Core\Session::userId();
        $data = (new \App\Services\TodoService())->listForUser($uid, $isDemo);

        return $this->render('pages/todo', $request, [
            'pageTitle' => __('todo.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'todoData' => $data,
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function todoAction(Request $request, array $params = []): Response
    {
        $uid = \App\Core\Session::userId();
        if ($uid === null) {
            return Response::redirect(url('login'));
        }
        if (!\App\Core\Security::verifyCsrfToken($request->csrfFromRequest())) {
            return Response::redirect(url('todo'));
        }
        $svc = new \App\Services\TodoService();
        $act = trim((string) $request->input('act', ''));
        $demonId = (int) $request->input('demon_id', 0);
        match ($act) {
            'add' => $svc->add($uid, $demonId, (string) $request->input('note', '')),
            'remove' => $svc->remove($uid, $demonId),
            'up' => $svc->move($uid, $demonId, -1),
            'down' => $svc->move($uid, $demonId, 1),
            default => null,
        };
        return Response::redirect(url('todo'));
    }

    /**
     * @param array<string, string> $params
     */
    public function todoToggleApi(Request $request, array $params = []): Response
    {
        $uid = \App\Core\Session::userId();
        if ($uid === null) {
            return Response::json(['ok' => false, 'error' => 'Login required'], 401);
        }
        $body = $request->json() ?? $request->post;
        $demonId = (int) ($body['demon_id'] ?? $request->input('demon_id', 0));
        return Response::json((new \App\Services\TodoService())->toggle($uid, $demonId));
    }

    /**
     * OBS Streamer Overlay for a Player (/overlay/player/:id).
     *
     * @param array<string, string> $params
     */
    public function overlayPlayer(Request $request, array $params): Response
    {
        $isDemo = is_demo_mode($request);
        $raw = (string) ($params['id'] ?? '');
        $profile = $isDemo
            ? \App\Services\DemoStatsProvider::playerProfile($raw !== '' ? $raw : '1')
            : (new \App\Services\PlayerProfileService())->loadProfile($raw, null);
        $refresh = (int) $request->query('refresh', '30');
        $html = \App\Core\View::renderPartial('pages/overlay', [
            'mode' => 'player',
            'profile' => $profile,
            'refresh' => $refresh,
        ]);
        return Response::html($html);
    }

    /**
     * OBS Streamer Overlay for a Level (/overlay/level/:rank).
     *
     * @param array<string, string> $params
     */
    public function overlayLevel(Request $request, array $params): Response
    {
        $isDemo = is_demo_mode($request);
        $rank = (int) ($params['rank'] ?? 0);
        $level = $isDemo
            ? \App\Services\DemoLevelProvider::findByRank($rank)
            : (new \App\Services\LevelRepository())->findByRank($rank);
        $refresh = (int) $request->query('refresh', '30');
        $html = \App\Core\View::renderPartial('pages/overlay', [
            'mode' => 'level',
            'level' => $level,
            'refresh' => $refresh,
        ]);
        return Response::html($html);
    }
}
