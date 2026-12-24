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
use App\Services\ExpansionService;
use App\Services\LevelRepository;
use App\Services\PlayerProfileService;
use App\Services\ScoringService;
use App\Services\StatsService;
use Throwable;

/**
 * Public REST API v1 (/api/v1/*) for levels, leaderboards, time machine, and profiles.
 * Follows the exact endpoint paths, query parameters, and {"message": "success", "data": ...} envelope.
 */
final class GlobalApiController extends BaseController
{
    /**
     * GET /api/v1/changelog/list?limit=&offset=&search=&level_id=
     */
    public function changelogList(Request $request, array $params = []): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 25)));
        $offset = max(0, (int) $request->query('offset', 0));
        $search = trim((string) $request->query('search', ''));
        $levelId = (int) $request->query('level_id', 0);
        $isDemo = $this->shouldUseDemo($request);

        $data = (new ExpansionService())->changelog($isDemo, 200);
        $items = (array) ($data['items'] ?? []);

        if ($search !== '') {
            $needle = mb_strtolower($search, 'UTF-8');
            $items = array_values(array_filter($items, static function (array $row) use ($needle): bool {
                $hay = mb_strtolower((string) ($row['demon_name'] ?? '') . ' ' . (string) ($row['note'] ?? ''), 'UTF-8');
                return str_contains($hay, $needle);
            }));
        }
        if ($levelId > 0) {
            $items = array_values(array_filter($items, static fn (array $row): bool => (int) ($row['demon_id'] ?? 0) === $levelId));
        }

        $total = count($items);
        $slice = array_slice($items, $offset, $limit);

        return $this->ok([
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map(static fn (array $r): array => [
                'id' => (int) ($r['id'] ?? 0),
                'level_id' => (int) ($r['demon_id'] ?? 0),
                'level_name' => (string) ($r['demon_name'] ?? ''),
                'action' => (string) ($r['action'] ?? 'moved'),
                'old_placement' => $r['old_position'] !== null ? (int) $r['old_position'] : null,
                'new_placement' => $r['new_position'] !== null ? (int) $r['new_position'] : null,
                'reason' => (string) ($r['note'] ?? ''),
                'created_at' => (string) ($r['created_at'] ?? ''),
            ], $slice),
        ]);
    }

    /**
     * GET /api/v1/contact/list
     */
    public function contactList(Request $request, array $params = []): Response
    {
        $isDemo = $this->shouldUseDemo($request);
        $staff = (new ExpansionService())->staffContacts($isDemo);

        return $this->ok([
            'project' => (string) Config::get('list.name', 'True DemonList'),
            'total' => count($staff),
            'list' => array_map(static fn (array $m, int $i): array => [
                'order' => $i + 1,
                'user_id' => $m['id'],
                'username' => (string) ($m['username'] ?? ''),
                'display_name' => (string) ($m['display_name'] ?? ''),
                'role' => (string) ($m['role_label'] ?? ''),
                'telegram_url' => (string) ($m['telegram_url'] ?? ''),
                'vk_url' => (string) ($m['vk_url'] ?? ''),
                'discord' => (string) ($m['discord_handle'] ?? ''),
            ], $staff, array_keys($staff)),
        ]);
    }

    /**
     * GET /api/v1/country/list?search=
     */
    public function countryList(Request $request, array $params = []): Response
    {
        $search = mb_strtolower(trim((string) $request->query('search', '')), 'UTF-8');
        $countries = AuthService::countries();
        $subdivisions = AuthService::subdivisions();

        $out = [];
        foreach ($countries as $iso => $info) {
            $name = (string) ($info['name'] ?? $iso);
            if ($search !== '' && !str_contains(mb_strtolower($iso . ' ' . $name, 'UTF-8'), $search)) {
                continue;
            }
            $out[] = [
                'id' => $iso,
                'code' => $iso,
                'name' => $name,
                'flag' => (string) ($info['flag'] ?? ''),
                'subdivisions_count' => isset($subdivisions[$iso]) ? count($subdivisions[$iso]) : 0,
            ];
        }

        return $this->ok([
            'total' => count($out),
            'list' => $out,
        ]);
    }

    /**
     * GET /api/v1/leaderboard/user/list?limit=&offset=&search=&country_id=
     */
    public function leaderboardUserList(Request $request, array $params = []): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 25)));
        $offset = max(0, (int) $request->query('offset', 0));
        $search = trim((string) $request->query('search', ''));
        $countryId = strtoupper(trim((string) $request->query('country_id', '')));
        $isDemo = $this->shouldUseDemo($request);

        if ($isDemo) {
            $all = DemoStatsProvider::players();
            $filtered = array_values(array_filter($all, static function (array $p) use ($search, $countryId): bool {
                if ($countryId !== '' && strtoupper((string) ($p['country_code'] ?? '')) !== $countryId) {
                    return false;
                }
                if ($search !== '') {
                    $hay = mb_strtolower((string) ($p['username'] ?? '') . ' ' . (string) ($p['display_name'] ?? ''), 'UTF-8');
                    if (!str_contains($hay, mb_strtolower($search, 'UTF-8'))) return false;
                }
                return true;
            }));
            $total = count($filtered);
            $slice = array_slice($filtered, $offset, $limit);
        } else {
            $page = (int) floor($offset / $limit) + 1;
            $res = (new StatsService())->playersLeaderboard(['q' => $search, 'country' => $countryId], $page, $limit);
            $total = (int) ($res['total'] ?? 0);
            $slice = (array) ($res['items'] ?? []);
        }

        return $this->ok([
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map([$this, 'formatUserSummary'], $slice),
        ]);
    }

    /**
     * GET /api/v1/leaderboard/country/list?limit=&offset=&search=&type=main|advanced
     */
    public function leaderboardCountryList(Request $request, array $params = []): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 25)));
        $offset = max(0, (int) $request->query('offset', 0));
        $search = mb_strtolower(trim((string) $request->query('search', '')), 'UTF-8');
        $type = strtolower(trim((string) $request->query('type', 'main')));
        if (!in_array($type, ['main', 'advanced'], true)) {
            $type = 'main';
        }
        $isDemo = $this->shouldUseDemo($request);

        $data = $isDemo ? DemoStatsProvider::countries() : (new StatsService())->countriesLeaderboard();
        $items = (array) ($data['items'] ?? []);

        if ($search !== '') {
            $items = array_values(array_filter($items, static function (array $c) use ($search): bool {
                $hay = mb_strtolower((string) ($c['country_code'] ?? '') . ' ' . (string) ($c['country_name'] ?? ''), 'UTF-8');
                return str_contains($hay, $search);
            }));
        }

        $total = count($items);
        $slice = array_slice($items, $offset, $limit);

        return $this->ok([
            'type' => $type,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map(static fn (array $c, int $i) use ($offset, $type): array => [
                'placement' => $offset + $i + 1,
                'country_id' => (string) ($c['country_code'] ?? ''),
                'name' => (string) ($c['country_name'] ?? ''),
                'flag' => (string) ($c['flag'] ?? ''),
                'score' => round((float) ($c['total_points'] ?? 0), 2),
                'players_count' => (int) ($c['players_count'] ?? 0),
                'top_player' => (string) ($c['top_player'] ?? ''),
                'mode' => $type,
            ], $slice, array_keys($slice)),
        ]);
    }

    /**
     * GET /api/v1/leaderboard/country/main/get?country_id=RU
     */
    public function leaderboardCountryMainGet(Request $request, array $params = []): Response
    {
        return $this->countryLeaderboardSingle($request, 'main');
    }

    /**
     * GET /api/v1/leaderboard/country/advanced/get?country_id=RU
     */
    public function leaderboardCountryAdvancedGet(Request $request, array $params = []): Response
    {
        return $this->countryLeaderboardSingle($request, 'advanced');
    }

    /**
     * GET /api/v1/level/classic/get?id=|ingame_id=|placement=
     */
    public function levelClassicGet(Request $request, array $params = []): Response
    {
        $id = (int) $request->query('id', 0);
        $ingameId = trim((string) $request->query('ingame_id', ''));
        $placement = (int) $request->query('placement', 0);
        if ($id <= 0 && $ingameId === '' && $placement <= 0) {
            return $this->fail('Provide at least one parameter: id, ingame_id, or placement.', 400);
        }

        $isDemo = $this->shouldUseDemo($request);
        $level = null;

        if ($isDemo) {
            foreach (DemoLevelProvider::allLevels() as $cand) {
                if (($placement > 0 && (int) $cand['position'] === $placement)
                    || ($id > 0 && (int) $cand['id'] === $id)
                    || ($ingameId !== '' && (string) ($cand['level_id'] ?? '') === $ingameId)
                ) {
                    $level = DemoLevelProvider::findByRank((int) $cand['position']);
                    break;
                }
            }
        } else {
            $repo = new LevelRepository();
            if ($placement > 0) {
                $level = $repo->findByRank($placement, null);
            } else {
                $pdo = Database::tryConnection();
                if ($pdo !== null) {
                    $stmt = $id > 0
                        ? $pdo->prepare('SELECT position FROM demons WHERE id = :v LIMIT 1')
                        : $pdo->prepare('SELECT position FROM demons WHERE level_id = :v LIMIT 1');
                    $stmt->execute([':v' => $id > 0 ? $id : $ingameId]);
                    $pos = $stmt->fetchColumn();
                    if ($pos !== false) {
                        $level = $repo->findByRank((int) $pos, null);
                    }
                }
            }
        }

        if ($level === null) {
            return $this->fail('Classic level not found.', 404);
        }

        return $this->ok($this->formatClassicLevel($level, true));
    }

    /**
     * GET /api/v1/level/classic/list?limit=&offset=&search=&list_type=main|extended|advanced|unbounded&min_length=&max_length=&date_from=
     */
    public function levelClassicList(Request $request, array $params = []): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 25)));
        $offset = max(0, (int) $request->query('offset', 0));
        $search = trim((string) $request->query('search', ''));
        $listType = strtolower(trim((string) $request->query('list_type', 'unbounded')));
        $minLen = (int) $request->query('min_length', 0);
        $maxLen = (int) $request->query('max_length', 0);
        $dateFrom = trim((string) $request->query('date_from', ''));
        $isDemo = $this->shouldUseDemo($request);

        $tierMap = [
            'main' => 'main',
            'extended' => 'extended',
            'advanced' => 'all',
            'unbounded' => 'all',
            'legacy' => 'legacy',
        ];
        $tier = $tierMap[$listType] ?? 'all';
        $filters = ['q' => $search, 'tier' => $tier];
        if ($listType === 'advanced') {
            $filters['rank_min'] = 1;
            $filters['rank_max'] = ScoringService::extendedLimit();
        }

        if ($isDemo) {
            $res = DemoLevelProvider::search($filters, 1, 200);
            $items = (array) ($res['items'] ?? []);
        } else {
            $page = (int) floor($offset / $limit) + 1;
            $res = (new LevelRepository())->search($filters, $page, $limit, null);
            $items = (array) ($res['items'] ?? []);
        }

        // Optional length & date filters
        if ($minLen > 0 || $maxLen > 0 || $dateFrom !== '') {
            $items = array_values(array_filter($items, static function (array $lv) use ($minLen, $maxLen, $dateFrom): bool {
                if ($minLen > 0 || $maxLen > 0) {
                    $secs = self::parseLengthSeconds((string) ($lv['level_length'] ?? ''));
                    if ($minLen > 0 && $secs > 0 && $secs < $minLen) return false;
                    if ($maxLen > 0 && $secs > 0 && $secs > $maxLen) return false;
                }
                if ($dateFrom !== '' && !empty($lv['created_at']) && substr((string) $lv['created_at'], 0, 10) < $dateFrom) {
                    return false;
                }
                return true;
            }));
        }

        $total = $isDemo ? count($items) : (int) ($res['total'] ?? count($items));
        $slice = $isDemo ? array_slice($items, $offset, $limit) : $items;

        return $this->ok([
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list_type' => $listType,
            'list' => array_map(fn (array $lv): array => $this->formatClassicLevel($lv, false), $slice),
        ]);
    }

    /**
     * GET /api/v1/level/classic/history/list?level_id=
     */
    public function levelClassicHistoryList(Request $request, array $params = []): Response
    {
        $levelId = (int) $request->query('level_id', 0);
        if ($levelId <= 0) {
            return $this->fail('Parameter "level_id" is required.', 400);
        }

        $isDemo = $this->shouldUseDemo($request);
        if ($isDemo) {
            $found = null;
            foreach (DemoLevelProvider::allLevels() as $cand) {
                if ((int) $cand['id'] === $levelId || (int) $cand['position'] === $levelId) {
                    $found = DemoLevelProvider::findByRank((int) $cand['position']);
                    break;
                }
            }
            if ($found === null) return $this->fail('Classic level not found.', 404);
            $hist = (array) ($found['history'] ?? []);
            return $this->ok([
                'level_id' => (int) $found['id'],
                'total' => count($hist),
                'list' => array_map(static fn (array $h): array => [
                    'old_placement' => $h['old_position'] !== null ? (int) $h['old_position'] : null,
                    'new_placement' => $h['new_position'] !== null ? (int) $h['new_position'] : null,
                    'action' => (string) ($h['action'] ?? 'moved'),
                    'reason' => (string) ($h['note'] ?? ''),
                    'created_at' => (string) ($h['created_at'] ?? ''),
                ], $hist),
            ]);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return $this->fail('Database unavailable.', 503);
        try {
            $stmt = $pdo->prepare(
                'SELECT id, demon_id, old_position, new_position, action, note, created_at
                 FROM position_history
                 WHERE demon_id = :id
                 ORDER BY created_at DESC'
            );
            $stmt->execute([':id' => $levelId]);
            $rows = $stmt->fetchAll();
            return $this->ok([
                'level_id' => $levelId,
                'total' => count($rows),
                'list' => array_map(static fn (array $h): array => [
                    'id' => (int) $h['id'],
                    'old_placement' => $h['old_position'] !== null ? (int) $h['old_position'] : null,
                    'new_placement' => $h['new_position'] !== null ? (int) $h['new_position'] : null,
                    'action' => (string) ($h['action'] ?? 'moved'),
                    'reason' => (string) ($h['note'] ?? ''),
                    'created_at' => (string) ($h['created_at'] ?? ''),
                ], $rows),
            ]);
        } catch (Throwable) {
            return $this->ok(['level_id' => $levelId, 'total' => 0, 'list' => []]);
        }
    }

    /**
     * GET /api/v1/level/classic/record/list?level_id=&limit=&offset=
     */
    public function levelClassicRecordList(Request $request, array $params = []): Response
    {
        $levelId = (int) $request->query('level_id', 0);
        if ($levelId <= 0) {
            return $this->fail('Parameter "level_id" is required.', 400);
        }
        $limit = max(1, min(100, (int) $request->query('limit', 50)));
        $offset = max(0, (int) $request->query('offset', 0));
        $isDemo = $this->shouldUseDemo($request);

        if ($isDemo) {
            $found = null;
            foreach (DemoLevelProvider::allLevels() as $cand) {
                if ((int) $cand['id'] === $levelId || (int) $cand['position'] === $levelId) {
                    $found = DemoLevelProvider::findByRank((int) $cand['position']);
                    break;
                }
            }
            if ($found === null) return $this->fail('Classic level not found.', 404);
            $recs = (array) ($found['records'] ?? []);
            $total = count($recs);
            $slice = array_slice($recs, $offset, $limit);
            return $this->ok([
                'level_id' => (int) $found['id'],
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
                'list' => array_map(static fn (array $r): array => [
                    'user_id' => $r['user_id'] ?? null,
                    'player_name' => (string) ($r['player_name'] ?? ''),
                    'progress' => (int) ($r['progress'] ?? 100),
                    'video_url' => (string) ($r['video_url'] ?? ''),
                    'platform' => (string) ($r['platform'] ?? 'PC'),
                    'refresh_rate' => $r['refresh_rate'] !== null ? (int) $r['refresh_rate'] : null,
                    'created_at' => (string) ($r['created_at'] ?? ''),
                ], $slice),
            ]);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return $this->fail('Database unavailable.', 503);
        try {
            $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM completions WHERE demon_id = :id');
            $cntStmt->execute([':id' => $levelId]);
            $total = (int) $cntStmt->fetchColumn();

            $stmt = $pdo->prepare(
                'SELECT c.id, c.user_id, c.player_name, c.progress, c.video_url, c.platform, c.refresh_rate, c.created_at,
                        u.username, u.country_code
                 FROM completions c
                 LEFT JOIN users u ON u.id = c.user_id
                 WHERE c.demon_id = :id
                 ORDER BY c.progress DESC, c.created_at ASC
                 LIMIT :lim OFFSET :off'
            );
            $stmt->bindValue(':id', $levelId, \PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();

            return $this->ok([
                'level_id' => $levelId,
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
                'list' => array_map(static fn (array $r): array => [
                    'id' => (int) $r['id'],
                    'user_id' => $r['user_id'] !== null ? (int) $r['user_id'] : null,
                    'username' => $r['username'] ?? null,
                    'player_name' => (string) ($r['player_name'] ?? ''),
                    'country_code' => $r['country_code'] ?? null,
                    'progress' => (int) $r['progress'],
                    'video_url' => (string) ($r['video_url'] ?? ''),
                    'platform' => (string) ($r['platform'] ?? 'PC'),
                    'refresh_rate' => $r['refresh_rate'] !== null ? (int) $r['refresh_rate'] : null,
                    'created_at' => (string) ($r['created_at'] ?? ''),
                ], $rows),
            ]);
        } catch (Throwable) {
            return $this->ok(['level_id' => $levelId, 'total' => 0, 'list' => []]);
        }
    }

    /**
     * GET /api/v1/level/classic/time_machine/get?date=YYYY-MM-DD&limit=&offset=
     */
    public function levelClassicTimeMachineGet(Request $request, array $params = []): Response
    {
        $date = trim((string) $request->query('date', date('Y-m-d')));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $this->fail('Parameter "date" must use YYYY-MM-DD format.', 400);
        }
        $limit = max(1, min(150, (int) $request->query('limit', 50)));
        $offset = max(0, (int) $request->query('offset', 0));
        $isDemo = $this->shouldUseDemo($request);

        $items = $isDemo
            ? DemoLevelProvider::allLevels()
            : (new LevelRepository())->timeMachineSnapshot($date);
        $total = count($items);
        $slice = array_slice($items, $offset, $limit);

        return $this->ok([
            'date' => $date,
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map(fn (array $lv): array => $this->formatClassicLevel($lv, false), $slice),
        ]);
    }

    /**
     * GET /api/v1/level/classic/time_machine/date/list
     */
    public function levelClassicTimeMachineDateList(Request $request, array $params = []): Response
    {
        $isDemo = $this->shouldUseDemo($request);
        if ($isDemo) {
            $dates = [
                date('Y-m-d'),
                date('Y-m-d', strtotime('-7 days')),
                date('Y-m-d', strtotime('-30 days')),
                date('Y-m-d', strtotime('-90 days')),
            ];
            return $this->ok(['total' => count($dates), 'list' => $dates]);
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return $this->fail('Database unavailable.', 503);
        try {
            $rows = $pdo->query(
                'SELECT DISTINCT DATE(created_at) AS d FROM position_history ORDER BY d DESC LIMIT 365'
            )->fetchAll(\PDO::FETCH_COLUMN);
            $dates = array_values(array_filter(array_map('strval', $rows)));
            if ($dates === []) {
                $dates = [date('Y-m-d')];
            }
            return $this->ok(['total' => count($dates), 'list' => $dates]);
        } catch (Throwable) {
            return $this->ok(['total' => 1, 'list' => [date('Y-m-d')]]);
        }
    }

    /**
     * GET /api/v1/level/future/get?id=
     */
    public function levelFutureGet(Request $request, array $params = []): Response
    {
        $id = (int) $request->query('id', 0);
        if ($id <= 0) {
            return $this->fail('Parameter "id" is required.', 400);
        }
        $isDemo = $this->shouldUseDemo($request);
        $item = (new ExpansionService())->findUpcomingById($id, $isDemo);
        if ($item === null) {
            return $this->fail('Future level not found.', 404);
        }

        return $this->ok($this->formatFutureLevel($item));
    }

    /**
     * GET /api/v1/level/future/list?limit=&offset=&search=
     */
    public function levelFutureList(Request $request, array $params = []): Response
    {
        $limit = max(1, min(100, (int) $request->query('limit', 25)));
        $offset = max(0, (int) $request->query('offset', 0));
        $search = mb_strtolower(trim((string) $request->query('search', '')), 'UTF-8');
        $isDemo = $this->shouldUseDemo($request);

        $items = (new ExpansionService())->upcomingDemons($isDemo)['items'];
        if ($search !== '') {
            $items = array_values(array_filter($items, static function (array $u) use ($search): bool {
                $hay = mb_strtolower((string) ($u['name'] ?? '') . ' ' . (string) ($u['creators'] ?? '') . ' ' . (string) ($u['verifier'] ?? ''), 'UTF-8');
                return str_contains($hay, $search);
            }));
        }

        $total = count($items);
        $slice = array_slice($items, $offset, $limit);

        return $this->ok([
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map([$this, 'formatFutureLevel'], $slice),
        ]);
    }

    /**
     * GET /api/v1/user/get?id=|username=
     */
    public function userGet(Request $request, array $params = []): Response
    {
        $id = trim((string) $request->query('id', ''));
        $username = trim((string) $request->query('username', ''));
        $lookup = $id !== '' ? $id : $username;
        if ($lookup === '') {
            return $this->fail('Provide parameter "id" or "username".', 400);
        }

        $isDemo = $this->shouldUseDemo($request);
        $profile = $isDemo
            ? DemoStatsProvider::playerProfile($lookup)
            : (new PlayerProfileService())->loadProfile($lookup, null);

        if ($profile === null) {
            return $this->fail('User not found.', 404);
        }

        return $this->ok([
            'id' => (int) $profile['id'],
            'username' => (string) $profile['username'],
            'display_name' => (string) $profile['display_name'],
            'country_id' => $profile['country_code'] ?? null,
            'country_name' => $profile['country_name'] ?? null,
            'subdivision' => $profile['subdivision'] ?? null,
            'score' => round((float) ($profile['points'] ?? 0), 2),
            'placement' => $profile['world_rank'] ?? null,
            'country_placement' => $profile['country_rank'] ?? null,
            'hardest' => $profile['hardest'] ?? null,
            'completed_count' => (int) ($profile['tabs']['completed_total'] ?? 0),
            'verified_count' => (int) ($profile['tabs']['verified_total'] ?? 0),
            'clan' => $profile['primary_clan'] ?? null,
            'socials' => $profile['socials'] ?? [],
        ]);
    }

    /**
     * GET /api/v1/user/record/list?user_id=&limit=&offset=
     */
    public function userRecordList(Request $request, array $params = []): Response
    {
        $userId = trim((string) $request->query('user_id', ''));
        if ($userId === '') {
            return $this->fail('Parameter "user_id" is required.', 400);
        }
        $limit = max(1, min(100, (int) $request->query('limit', 50)));
        $offset = max(0, (int) $request->query('offset', 0));
        $isDemo = $this->shouldUseDemo($request);

        $profile = $isDemo
            ? DemoStatsProvider::playerProfile($userId)
            : (new PlayerProfileService())->loadProfile($userId, null);

        if ($profile === null) {
            return $this->fail('User not found.', 404);
        }

        $completed = (array) ($profile['tabs']['completed'] ?? []);
        $progress = (array) ($profile['tabs']['progress'] ?? []);
        $all = array_merge($completed, $progress);
        $total = count($all);
        $slice = array_slice($all, $offset, $limit);

        return $this->ok([
            'user_id' => (int) $profile['id'],
            'total' => $total,
            'limit' => $limit,
            'offset' => $offset,
            'list' => array_map(static fn (array $r): array => [
                'level_id' => (int) ($r['demon_id'] ?? $r['id'] ?? 0),
                'level_name' => (string) ($r['name'] ?? ''),
                'placement' => (int) ($r['position'] ?? 0),
                'progress' => (int) ($r['progress'] ?? 100),
                'score' => round((float) ($r['points_awarded'] ?? 0), 2),
                'video_url' => (string) ($r['video_url'] ?? ''),
                'platform' => (string) ($r['platform'] ?? 'PC'),
                'refresh_rate' => isset($r['refresh_rate']) && $r['refresh_rate'] !== null ? (int) $r['refresh_rate'] : null,
                'created_at' => (string) ($r['created_at'] ?? ''),
            ], $slice),
        ]);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function countryLeaderboardSingle(Request $request, string $mode): Response
    {
        $cc = strtoupper(trim((string) $request->query('country_id', '')));
        if ($cc === '') {
            return $this->fail('Parameter "country_id" is required.', 400);
        }
        $isDemo = $this->shouldUseDemo($request);
        $data = $isDemo ? DemoStatsProvider::countries() : (new StatsService())->countriesLeaderboard();
        $items = (array) ($data['items'] ?? []);

        foreach ($items as $idx => $c) {
            if (strtoupper((string) ($c['country_code'] ?? '')) === $cc) {
                $players = $isDemo
                    ? array_values(array_filter(DemoStatsProvider::players(), static fn (array $p): bool => strtoupper((string) ($p['country_code'] ?? '')) === $cc))
                    : (array) ((new StatsService())->playersLeaderboard(['country' => $cc], 1, 25)['items'] ?? []);

                return $this->ok([
                    'mode' => $mode,
                    'placement' => $idx + 1,
                    'country_id' => $cc,
                    'name' => (string) ($c['country_name'] ?? $cc),
                    'flag' => (string) ($c['flag'] ?? ''),
                    'score' => round((float) ($c['total_points'] ?? 0), 2),
                    'players_count' => (int) ($c['players_count'] ?? 0),
                    'top_player' => (string) ($c['top_player'] ?? ''),
                    'players' => array_map([$this, 'formatUserSummary'], $players),
                ]);
            }
        }

        return $this->fail('Country not found on leaderboard.', 404);
    }

    /**
     * @param array<string, mixed> $lv
     * @return array<string, mixed>
     */
    private function formatClassicLevel(array $lv, bool $detailed): array
    {
        $pos = (int) ($lv['position'] ?? 0);
        $req = (int) ($lv['requirement'] ?? 100);
        $base = [
            'id' => (int) ($lv['id'] ?? $pos),
            'ingame_id' => (string) ($lv['level_id'] ?? ''),
            'name' => (string) ($lv['name'] ?? ''),
            'placement' => $pos,
            'division' => ScoringService::globalDivisionForRank($pos),
            'tier' => (string) ($lv['tier'] ?? ScoringService::tierForRank($pos)),
            'publisher' => (string) ($lv['publisher'] ?? ''),
            'verifier' => (string) ($lv['verifier'] ?? ''),
            'creators' => (string) ($lv['creator'] ?? ''),
            'min_progress' => $req,
            'score_100' => round((float) ($lv['points_100'] ?? ScoringService::pointsForRank($pos)), 2),
            'score_list_pct' => round((float) ($lv['points_list'] ?? ScoringService::listPercentPoints($pos, $req)), 2),
            'length' => (string) ($lv['level_length'] ?? ''),
            'video_url' => (string) ($lv['video_url'] ?? ''),
            'thumbnail_url' => $lv['thumbnail_url'] ?? null,
            'victors_count' => (int) ($lv['victors_count'] ?? 0),
        ];

        if ($detailed) {
            $base['password'] = (string) ($lv['level_password'] ?? 'Free Copy');
            $base['objects'] = isset($lv['object_count']) ? (int) $lv['object_count'] : null;
            $base['gd_version'] = (string) ($lv['gd_version'] ?? '2.2');
            $base['song'] = (string) ($lv['song'] ?? '');
            $base['description'] = (string) ($lv['description'] ?? '');
            $base['tags'] = array_map(static fn (array $t): string => (string) ($t['name'] ?? ''), (array) ($lv['tags'] ?? []));
        }

        return $base;
    }

    /**
     * @param array<string, mixed> $u
     * @return array<string, mixed>
     */
    private function formatFutureLevel(array $u): array
    {
        return [
            'id' => (int) ($u['id'] ?? 0),
            'ingame_id' => (string) ($u['level_id'] ?? ''),
            'name' => (string) ($u['name'] ?? ''),
            'creators' => (string) ($u['creators'] ?? ''),
            'publisher' => (string) ($u['publisher'] ?? ''),
            'verifier' => (string) ($u['verifier'] ?? ''),
            'wr_percent' => (int) ($u['wr_percent'] ?? 0),
            'wr_holder' => (string) ($u['wr_holder'] ?? ''),
            'expected_placement' => (string) ($u['expected_rank'] ?? ''),
            'status' => (string) ($u['status'] ?? 'verifying'),
            'length' => (string) ($u['level_length'] ?? ''),
            'video_url' => $u['video_url'] ?? null,
            'thumbnail_url' => $u['thumbnail_url'] ?? null,
            'notes' => (string) ($u['notes'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $p
     * @return array<string, mixed>
     */
    private function formatUserSummary(array $p): array
    {
        return [
            'id' => (int) ($p['id'] ?? 0),
            'username' => (string) ($p['username'] ?? ''),
            'display_name' => (string) ($p['display_name'] ?? $p['username'] ?? ''),
            'placement' => (int) ($p['rank'] ?? 0),
            'score' => round((float) ($p['points'] ?? 0), 2),
            'country_id' => $p['country_code'] ?? null,
            'flag' => (string) ($p['flag'] ?? ''),
            'clan_tag' => $p['clan_tag'] ?? null,
            'hardest' => $p['hardest'] ?? null,
            'completed_count' => (int) ($p['completed_count'] ?? 0),
            'verified_count' => (int) ($p['verified_count'] ?? 0),
        ];
    }

    private static function parseLengthSeconds(string $raw): int
    {
        if (preg_match('/(\d+)m\s*(\d+)s/i', $raw, $m) === 1) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/(\d+)\s*s/i', $raw, $m) === 1) {
            return (int) $m[1];
        }
        return 0;
    }

    private function shouldUseDemo(Request $request): bool
    {
        if ((string) $request->query('demo', '') === '1') {
            return true;
        }
        if ((string) $request->query('demo', '') === '0') {
            return false;
        }
        return Database::tryConnection() === null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function ok(array $data): Response
    {
        return $this->corsJson(['message' => 'success', 'data' => $data], 200);
    }

    private function fail(string $error, int $status = 400): Response
    {
        return $this->corsJson(['message' => 'error', 'error' => $error], $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function corsJson(array $payload, int $status = 200): Response
    {
        $origin = (string) Config::get('hosting.bot_relay.cors_origin', '*');
        return Response::json($payload, $status, [
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Bot-Token',
            'Access-Control-Allow-Methods' => 'GET, POST, OPTIONS',
        ]);
    }
}
