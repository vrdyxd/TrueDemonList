<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuthService;
use App\Services\DemoLevelProvider;
use App\Services\DemoStatsProvider;
use App\Services\LevelRepository;
use App\Services\NotificationService;
use App\Services\PlayerProfileService;
use App\Services\StatsService;
use Throwable;

/**
 * Public & Bot JSON API (/api/v1/*) for Discord / Telegram bots and external integrations.
 * Supports Bearer header, X-Bot-Token header, and toggleable query-token fallback for InfinityFree.
 */
final class BotApiController extends BaseController
{
    /**
     * GET /api/docs — Human-readable API & Bot integration guide.
     *
     * @param array<string, string> $params
     */
    public function docs(Request $request, array $params = []): Response
    {
        return $this->render('pages/api_docs', $request, [
            'pageTitle' => __('nav.api_docs'),
            'activeNav' => 'info',
            'apiBaseUrl' => Config::publicUrl('api/v1'),
            'queryTokenAllowed' => (bool) Config::hostingLimit('bot_api_allow_query_token', true),
            'infinityFreeMode' => Config::isInfinityFreeMode(),
        ]);
    }

    /**
     * GET /api/v1/levels
     *
     * @param array<string, string> $params
     */
    public function levels(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $page = max(1, (int) $request->query('page', 1));
        $limit = max(1, min(50, (int) $request->query('limit', 20)));
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tier' => trim((string) $request->query('tier', 'all')),
            'tags' => trim((string) $request->query('tags', '')),
        ];

        $res = $isDemo
            ? DemoLevelProvider::search($filters, $page, $limit)
            : (new LevelRepository())->search($filters, $page, $limit, null);

        return $this->apiJson(['ok' => true, 'data' => $res]);
    }

    /**
     * GET /api/v1/pending — Levels queued for imminent list placement.
     *
     * @param array<string, string> $params
     */
    public function pending(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $data = (new \App\Services\ExpansionService())->pendingLevels($isDemo);
        return $this->apiJson(['ok' => true, 'items' => $data['items'], 'submissions' => $data['submissions']]);
    }

    /**
     * GET /api/v1/upcoming — Upcoming unverified demons.
     *
     * @param array<string, string> $params
     */
    public function upcoming(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $data = (new \App\Services\ExpansionService())->upcomingDemons($isDemo);
        return $this->apiJson(['ok' => true, 'items' => $data['items'] ?? []]);
    }

    /**
     * GET /api/v1/changelog — Recent list placement & movement changelog entries.
     *
     * @param array<string, string> $params
     */
    public function changelog(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $limit = max(1, min(30, (int) $request->query('limit', 12)));
        $data = (new \App\Services\ExpansionService())->changelog($isDemo);
        $flat = [];
        foreach ((array) ($data['groups'] ?? []) as $day => $entries) {
            foreach ((array) $entries as $e) {
                $e['date'] = $day;
                $flat[] = $e;
                if (count($flat) >= $limit) break 2;
            }
        }
        return $this->apiJson(['ok' => true, 'items' => $flat]);
    }

    /**
     * GET /api/v1/random?tier=all|main|extended|advanced|unbounded — Random level from the list.
     *
     * @param array<string, string> $params
     */
    public function randomLevel(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $tier = strtolower(trim((string) $request->query('tier', 'all')));
        if (!in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded'], true)) {
            $tier = 'all';
        }
        if ($isDemo) {
            $res = DemoLevelProvider::search(['tier' => $tier], 1, 200);
            $items = (array) ($res['items'] ?? []);
            if ($items === []) {
                return $this->apiJson(['ok' => false, 'error' => 'No levels found for tier.'], 404);
            }
            $pick = $items[array_rand($items)];
            $full = DemoLevelProvider::findByRank((int) $pick['position']) ?? $pick;
            return $this->apiJson(['ok' => true, 'level' => $full]);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);
        }
        $where = match ($tier) {
            'main' => 'position BETWEEN 1 AND 75',
            'extended' => 'position BETWEEN 76 AND 150',
            'advanced' => 'position BETWEEN 151 AND 300',
            'unbounded' => 'position >= 301',
            default => 'position >= 1',
        };
        $pos = $pdo->query("SELECT position FROM demons WHERE {$where} ORDER BY RAND() LIMIT 1")->fetchColumn();
        if ($pos === false) {
            return $this->apiJson(['ok' => false, 'error' => 'No levels found for tier.'], 404);
        }
        $level = (new LevelRepository())->findByRank((int) $pos, null);
        return $this->apiJson(['ok' => $level !== null, 'level' => $level], $level !== null ? 200 : 404);
    }

    /**
     * GET /api/v1/levels/:query — Lookup by #rank, level_id, or partial/exact level name.
     *
     * @param array<string, string> $params
     */
    public function levelLookup(Request $request, array $params): Response
    {
        $query = trim(rawurldecode((string) ($params['query'] ?? '')));
        if ($query === '') {
            return $this->apiJson(['ok' => false, 'error' => 'Missing level query.'], 400);
        }

        $isDemo = (string) $request->query('demo', '') === '1';
        if ($isDemo) {
            if (ctype_digit($query)) {
                $lv = DemoLevelProvider::findByRank((int) $query);
                if ($lv !== null) {
                    return $this->apiJson(['ok' => true, 'level' => $lv]);
                }
            }
            foreach (DemoLevelProvider::allLevels() as $cand) {
                if (str_contains(mb_strtolower($cand['name'], 'UTF-8'), mb_strtolower($query, 'UTF-8')) || $cand['level_id'] === $query) {
                    return $this->apiJson(['ok' => true, 'level' => DemoLevelProvider::findByRank((int) $cand['position'])]);
                }
            }
            return $this->apiJson(['ok' => false, 'error' => 'Level not found.'], 404);
        }

        $repo = new LevelRepository();
        if (ctype_digit($query) && (int) $query <= 100000) {
            $byRank = $repo->findByRank((int) $query, null);
            if ($byRank !== null) {
                return $this->apiJson(['ok' => true, 'level' => $byRank]);
            }
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);
        }

        $stmt = $pdo->prepare(
            'SELECT position FROM demons WHERE level_id = :ex1 OR name = :ex2 OR name LIKE :like ORDER BY (name = :ex3) DESC, position ASC LIMIT 1'
        );
        $stmt->execute([':ex1' => $query, ':ex2' => $query, ':ex3' => $query, ':like' => '%' . $query . '%']);
        $pos = $stmt->fetchColumn();
        if ($pos === false) {
            return $this->apiJson(['ok' => false, 'error' => 'Level not found.'], 404);
        }

        return $this->apiJson(['ok' => true, 'level' => $repo->findByRank((int) $pos, null)]);
    }

    /**
     * GET /api/v1/players/:query — Lookup player by user_id, username, display_name, or discord_user_id.
     *
     * @param array<string, string> $params
     */
    public function playerLookup(Request $request, array $params): Response
    {
        $query = trim(rawurldecode((string) ($params['query'] ?? '')));
        if ($query === '') {
            return $this->apiJson(['ok' => false, 'error' => 'Missing player query.'], 400);
        }

        $isDemo = (string) $request->query('demo', '') === '1';
        if ($isDemo) {
            $prof = DemoStatsProvider::playerProfile($query);
            return $this->apiJson(['ok' => true, 'player' => $this->compactPlayerPayload($prof)]);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);
        }

        $stmt = $pdo->prepare(
            'SELECT id FROM users
             WHERE is_banned = 0 AND (id = :id_num OR discord_user_id = :ex1 OR telegram_chat_id = :ex_tg OR username = :ex2 OR display_name = :ex3 OR username LIKE :like)
             ORDER BY (username = :ex4) DESC, points DESC
             LIMIT 1'
        );
        $stmt->execute([
            ':id_num' => ctype_digit($query) && strlen($query) < 11 ? (int) $query : 0,
            ':ex1' => $query,
            ':ex_tg' => $query,
            ':ex2' => $query,
            ':ex3' => $query,
            ':ex4' => $query,
            ':like' => '%' . $query . '%',
        ]);
        $uid = $stmt->fetchColumn();
        if ($uid === false) {
            return $this->apiJson(['ok' => false, 'error' => 'Player not found.'], 404);
        }

        $profile = (new PlayerProfileService())->loadProfile((string) $uid, null);
        if ($profile === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Player not found.'], 404);
        }

        return $this->apiJson(['ok' => true, 'player' => $this->compactPlayerPayload($profile)]);
    }

    /**
     * GET /api/v1/leaderboard?type=players|countries|clans|creators&limit=10
     *
     * @param array<string, string> $params
     */
    public function leaderboard(Request $request, array $params = []): Response
    {
        $isDemo = (string) $request->query('demo', '') === '1';
        $type = strtolower(trim((string) $request->query('type', 'players')));
        $limit = max(1, min(50, (int) $request->query('limit', 10)));

        if ($type === 'countries') {
            $data = $isDemo ? DemoStatsProvider::countries() : (new StatsService())->countriesLeaderboard();
            return $this->apiJson([
                'ok' => true,
                'type' => 'countries',
                'items' => array_slice((array) ($data['items'] ?? []), 0, $limit),
            ]);
        }

        if ($type === 'clans') {
            $items = $isDemo
                ? \App\Services\DemoSocialProvider::clans()
                : (array) ((new \App\Services\ClanService())->directory('')['items'] ?? []);
            return $this->apiJson([
                'ok' => true,
                'type' => 'clans',
                'items' => array_slice($items, 0, $limit),
            ]);
        }

        if ($type === 'creators') {
            $items = $isDemo
                ? DemoStatsProvider::creators()
                : (array) ((new StatsService())->creatorsLeaderboard([], 1, $limit)['items'] ?? []);
            return $this->apiJson([
                'ok' => true,
                'type' => 'creators',
                'items' => array_slice($items, 0, $limit),
            ]);
        }

        $data = $isDemo
            ? ['items' => array_slice(DemoStatsProvider::players(), 0, $limit)]
            : (new StatsService())->playersLeaderboard([], 1, $limit);

        return $this->apiJson([
            'ok' => true,
            'type' => 'players',
            'items' => $data['items'] ?? [],
        ]);
    }

    /**
     * POST /api/v1/bot/notify — Authenticated bot endpoint to deliver In-App + Discord DM alerts.
     *
     * @param array<string, string> $params
     */
    public function notify(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'notify')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }

        $body = $request->json() ?? $request->post;
        $title = trim((string) ($body['title'] ?? ''));
        $message = trim((string) ($body['body'] ?? ''));
        $linkUrl = isset($body['link_url']) ? trim((string) $body['link_url']) : null;
        $sendDm = !isset($body['send_discord_dm']) || !empty($body['send_discord_dm']);

        if ($title === '') {
            return $this->apiJson(['ok' => false, 'error' => 'Field "title" is required.'], 422);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);
        }

        $targetUserId = 0;
        if (!empty($body['user_id']) && is_numeric($body['user_id'])) {
            $targetUserId = (int) $body['user_id'];
        } elseif (!empty($body['discord_user_id'])) {
            $s = $pdo->prepare('SELECT id FROM users WHERE discord_user_id = :d LIMIT 1');
            $s->execute([':d' => trim((string) $body['discord_user_id'])]);
            $targetUserId = (int) ($s->fetchColumn() ?: 0);
        } elseif (!empty($body['username'])) {
            $s = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
            $s->execute([':u' => trim((string) $body['username'])]);
            $targetUserId = (int) ($s->fetchColumn() ?: 0);
        }

        if ($targetUserId <= 0) {
            return $this->apiJson(['ok' => false, 'error' => 'Target user not found.'], 404);
        }

        $notifId = NotificationService::notify($targetUserId, 'bot', $title, $message, $linkUrl, [], $sendDm);
        return $this->apiJson(['ok' => $notifId !== null, 'notification_id' => $notifId]);
    }

    /**
     * POST /api/v1/bot/sync-points — Remote cron / bot trigger for batched points sync.
     *
     * @param array<string, string> $params
     */
    public function syncPoints(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'sync')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }

        $res = (new StatsService())->syncUserPoints();
        return $this->apiJson($res, $res['ok'] ? 200 : 503);
    }

    /**
     * POST /api/v1/bot/submit — Discord/Telegram bot record submission (item 3.4).
     */
    public function botSubmit(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'notify')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);

        $b = $request->json() ?? $request->post;
        $dName = trim((string) ($b['demon_name'] ?? ''));
        $pName = trim((string) ($b['player_name'] ?? ''));
        $vid = \App\Core\Security::sanitizeExternalUrl((string) ($b['video_url'] ?? ''), ['https', 'http'], 255);
        $prog = max(1, min(100, (int) ($b['progress'] ?? 100)));
        if ($dName === '' || $pName === '' || $vid === null) {
            return $this->apiJson(['ok' => false, 'error' => 'demon_name, player_name, and valid video_url required.'], 422);
        }

        $did = null;
        if (ctype_digit($dName)) {
            $ds = $pdo->prepare('SELECT id, name FROM demons WHERE position = :p OR level_id = :lid LIMIT 1');
            $ds->execute([':p' => (int) $dName, ':lid' => $dName]);
        } else {
            $ds = $pdo->prepare('SELECT id, name FROM demons WHERE LOWER(name) = LOWER(:n) OR name LIKE :lk ORDER BY (LOWER(name) = LOWER(:n2)) DESC, position ASC LIMIT 1');
            $ds->execute([':n' => $dName, ':lk' => '%' . $dName . '%', ':n2' => $dName]);
        }
        $foundDemon = $ds->fetch();
        if (is_array($foundDemon)) {
            $did = (int) $foundDemon['id'];
            $dName = (string) $foundDemon['name'];
        }

        $uid = null;
        if (!empty($b['discord_user_id'])) {
            $us = $pdo->prepare('SELECT id, display_name, username FROM users WHERE discord_user_id = :d LIMIT 1');
            $us->execute([':d' => trim((string) $b['discord_user_id'])]);
            $fu = $us->fetch();
            if (is_array($fu)) {
                $uid = (int) $fu['id'];
                $pName = (string) ($fu['display_name'] ?: $fu['username'] ?: $pName);
            }
        } elseif (!empty($b['telegram_chat_id'])) {
            $us = $pdo->prepare('SELECT id, display_name, username FROM users WHERE telegram_chat_id = :t LIMIT 1');
            $us->execute([':t' => trim((string) $b['telegram_chat_id'])]);
            $fu = $us->fetch();
            if (is_array($fu)) {
                $uid = (int) $fu['id'];
                $pName = (string) ($fu['display_name'] ?: $fu['username'] ?: $pName);
            }
        }

        $pdo->prepare(
            "INSERT INTO submissions (type, demon_id, demon_name, player_name, submitted_by_user_id, video_url, progress, notes, status)
             VALUES ('completion', :did, :dn, :pn, :uid, :vid, :prog, :notes, 'pending')"
        )->execute([
            ':did' => $did, ':dn' => mb_substr($dName, 0, 120, 'UTF-8'), ':pn' => mb_substr($pName, 0, 100, 'UTF-8'),
            ':uid' => $uid, ':vid' => $vid, ':prog' => $prog, ':notes' => trim((string) ($b['notes'] ?? '')) ?: 'Submitted via Bot',
        ]);
        return $this->apiJson(['ok' => true, 'submission_id' => (int) $pdo->lastInsertId()]);
    }

    /**
     * POST /api/v1/bot/review — Approve/reject submission from Discord bot buttons (item 3.4).
     */
    public function botReview(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'admin')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token (requires admin scope).'], 401);
        }
        $b = $request->json() ?? $request->post;
        $subId = (int) ($b['submission_id'] ?? 0);
        $approve = !empty($b['approve']);
        $note = (string) ($b['review_note'] ?? 'Reviewed via Discord Bot');
        $res = (new \App\Services\AdminService())->reviewSubmission($subId, 0, $approve, $note);
        return $this->apiJson($res, $res['ok'] ? 200 : 400);
    }

    /**
     * POST /api/v1/bot/telegram-link — Confirm /start <token> from Telegram bot (item 3.3).
     */
    public function botTelegramLink(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'notify')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }
        $b = $request->json() ?? $request->post;
        $ok = NotificationService::confirmTelegramStart(
            (string) ($b['token'] ?? ''),
            (string) ($b['chat_id'] ?? ''),
            isset($b['username']) ? (string) $b['username'] : null
        );
        return $this->apiJson(['ok' => $ok], $ok ? 200 : 404);
    }

    /**
     * POST /api/v1/bot/discord-link — Confirm /link <dc_token> from Discord bot.
     */
    public function botDiscordLink(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'notify')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }
        $b = $request->json() ?? $request->post;
        $res = NotificationService::confirmDiscordBotLink(
            (string) ($b['token'] ?? ''),
            (string) ($b['discord_user_id'] ?? ''),
            isset($b['username']) ? (string) $b['username'] : null,
            isset($b['avatar_hash']) ? (string) $b['avatar_hash'] : null
        );
        return $this->apiJson($res, $res['ok'] ? 200 : 400);
    }

    /**
     * POST /api/v1/bot/auth-login — Issue 1-time magic login URL + 6-digit code (and optional account creation)
     * for Telegram or Discord bot authorization.
     */
    public function botAuthLogin(Request $request, array $params = []): Response
    {
        if (!$this->verifyBotAuth($request, 'notify')) {
            return $this->apiJson(['ok' => false, 'error' => 'Unauthorized bot token.'], 401);
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Database unavailable.'], 503);
        }

        $b = $request->json() ?? $request->post;
        $provider = strtolower(trim((string) ($b['provider'] ?? '')));
        $externalId = trim((string) ($b['external_id'] ?? ''));
        if (!in_array($provider, ['telegram', 'discord'], true) || $externalId === '') {
            return $this->apiJson(['ok' => false, 'error' => 'Fields "provider" (telegram|discord) and "external_id" are required.'], 422);
        }

        $col = $provider === 'telegram' ? 'telegram_chat_id' : 'discord_user_id';
        $stmt = $pdo->prepare("SELECT id, username, display_name, is_banned FROM users WHERE {$col} = :eid LIMIT 1");
        $stmt->execute([':eid' => $externalId]);
        $userRow = $stmt->fetch();
        $created = false;

        if (!is_array($userRow)) {
            if (empty($b['auto_register'])) {
                return $this->apiJson([
                    'ok' => false,
                    'linked' => false,
                    'error' => 'Account not linked yet. Use /register to create a new account or /link <token> from Account Settings.',
                ], 404);
            }

            $rawName = trim((string) ($b['desired_username'] ?? $b['username'] ?? ''));
            $base = preg_replace('/[^a-zA-Z0-9_.\-]/', '', $rawName) ?? '';
            if (strlen($base) < 3) {
                $base = ($provider === 'telegram' ? 'tg_' : 'dc_') . substr(preg_replace('/[^0-9]/', '', $externalId) ?: bin2hex(random_bytes(3)), -6);
            }
            $base = substr($base, 0, 26);
            $username = $base;
            $chk = $pdo->prepare('SELECT 1 FROM users WHERE username = :u LIMIT 1');
            for ($attempt = 0; $attempt < 10; $attempt++) {
                $chk->execute([':u' => $username]);
                if (!$chk->fetchColumn()) break;
                $username = substr($base, 0, 22) . '_' . random_int(100, 999);
            }

            $displayName = trim((string) ($b['display_name'] ?? $b['username'] ?? $username));
            $displayName = $displayName !== '' ? mb_substr($displayName, 0, 64, 'UTF-8') : $username;
            $pwHash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

            try {
                if ($provider === 'telegram') {
                    $pdo->prepare(
                        'INSERT INTO users (username, display_name, password_hash, telegram_chat_id, telegram_username)
                         VALUES (:u, :dn, :pw, :tid, :tun)'
                    )->execute([
                        ':u' => $username,
                        ':dn' => $displayName,
                        ':pw' => $pwHash,
                        ':tid' => mb_substr($externalId, 0, 32, 'UTF-8'),
                        ':tun' => !empty($b['username']) ? mb_substr(trim((string) $b['username']), 0, 64, 'UTF-8') : null,
                    ]);
                } else {
                    $pdo->prepare(
                        'INSERT INTO users (username, display_name, password_hash, discord_user_id, discord_username, discord_avatar_hash)
                         VALUES (:u, :dn, :pw, :did, :dun, :dah)'
                    )->execute([
                        ':u' => $username,
                        ':dn' => $displayName,
                        ':pw' => $pwHash,
                        ':did' => mb_substr($externalId, 0, 32, 'UTF-8'),
                        ':dun' => !empty($b['username']) ? mb_substr(trim((string) $b['username']), 0, 64, 'UTF-8') : null,
                        ':dah' => !empty($b['avatar_hash']) ? mb_substr(trim((string) $b['avatar_hash']), 0, 128, 'UTF-8') : null,
                    ]);
                }
                $newId = (int) $pdo->lastInsertId();
                $userRow = ['id' => $newId, 'username' => $username, 'display_name' => $displayName, 'is_banned' => 0];
                $created = true;
            } catch (Throwable) {
                return $this->apiJson(['ok' => false, 'error' => 'Could not create user account.'], 500);
            }
        }

        if (!empty($userRow['is_banned'])) {
            return $this->apiJson(['ok' => false, 'error' => 'This account is banned.'], 403);
        }

        $session = NotificationService::createBotLoginSession((int) $userRow['id'], $provider);
        if ($session === null) {
            return $this->apiJson(['ok' => false, 'error' => 'Failed to create login token.'], 500);
        }

        return $this->apiJson([
            'ok' => true,
            'linked' => true,
            'created' => $created,
            'user' => [
                'id' => (int) $userRow['id'],
                'username' => (string) $userRow['username'],
                'display_name' => (string) $userRow['display_name'],
            ],
            'login_url' => $session['login_url'],
            'code' => $session['code'],
            'expires_in' => $session['expires_in'],
        ]);
    }

    private function verifyBotAuth(Request $request, string $scope): bool
    {
        $token = '';
        $authHeader = (string) ($request->header('Authorization') ?? '');
        if (preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $m) === 1) {
            $token = trim($m[1]);
        }
        if ($token === '') {
            $token = trim((string) ($request->header('X-Bot-Token') ?? ''));
        }
        if ($token === '' && (bool) Config::hostingLimit('bot_api_allow_query_token', true)) {
            $token = trim((string) $request->query('token', ''));
        }
        if ($token === '') {
            return false;
        }

        $staticSecret = trim((string) Config::get('api.bot_secret', ''));
        if ($staticSecret !== '' && hash_equals($staticSecret, $token)) {
            return true;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT id, scopes, expires_at FROM api_tokens WHERE token_hash = :h AND is_active = 1 LIMIT 1'
            );
            $stmt->execute([':h' => hash('sha256', $token)]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return false;
            }
            if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
                return false;
            }
            $scopes = array_map('trim', explode(',', (string) ($row['scopes'] ?? '')));
            if (!in_array('*', $scopes, true) && !in_array($scope, $scopes, true) && !in_array('admin', $scopes, true)) {
                return false;
            }
            $pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id')->execute([':id' => (int) $row['id']]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $profile
     * @return array<string, mixed>
     */
    private function compactPlayerPayload(array $profile): array
    {
        return [
            'id' => $profile['id'],
            'username' => $profile['username'],
            'display_name' => $profile['display_name'],
            'avatar_url' => $profile['avatar_url'] ?? null,
            'country_code' => $profile['country_code'],
            'country_name' => $profile['country_name'],
            'subdivision_name' => $profile['subdivision_name'] ?? '',
            'flag' => $profile['flag'],
            'clan_tag' => $profile['primary_clan']['tag'] ?? null,
            'active_achievement' => $profile['active_achievement']['name'] ?? null,
            'points' => $profile['points'],
            'world_rank' => $profile['world_rank'],
            'country_rank' => $profile['country_rank'],
            'hardest' => $profile['hardest'],
            'completed_count' => $profile['tabs']['completed_total'] ?? 0,
            'verified_count' => $profile['tabs']['verified_total'] ?? 0,
            'profile_url' => Config::publicUrl('players/' . $profile['id']),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function apiJson(array $payload, int $status = 200): Response
    {
        $origin = (string) Config::get('hosting.bot_relay.cors_origin', '*');
        return Response::json($payload, $status, [
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Bot-Token',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
        ]);
    }
}
