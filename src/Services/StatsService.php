<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Security;
use PDO;
use Throwable;

/**
 * Points Synchronization & Stats Viewer Service (Players, Creators, Countries, Packs).
 * Respects toggleable InfinityFree execution guards and file cache.
 */
final class StatsService
{
    /**
     * Recalculate and persist `users.points` from approved completions, verifications,
     * completed approved packs, and manual bonus_points.
     *
     * @return array{ok: bool, processed: int, updated: int, stopped_early: bool}
     */
    public function syncUserPoints(?PDO $pdo = null): array
    {
        $pdo = $pdo ?? Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'processed' => 0, 'updated' => 0, 'stopped_early' => false];
        }

        $started = microtime(true);
        $maxSeconds = max(5, (int) Config::hostingLimit('max_execution_guard_seconds', 18));
        $maxUsers = max(20, (int) Config::hostingLimit('inline_points_recalc_limit', 80));

        $users = $pdo->query('SELECT id, username, points, bonus_points FROM users')->fetchAll();
        if ($users === []) {
            return ['ok' => true, 'processed' => 0, 'updated' => 0, 'stopped_early' => false];
        }

        $demonsRows = $pdo->query('SELECT id, position, requirement, verifier_user_id FROM demons')->fetchAll();
        $demonsById = [];
        $verifiedByUser = [];
        foreach ($demonsRows as $d) {
            $dId = (int) $d['id'];
            $demonsById[$dId] = [
                'position' => (int) $d['position'],
                'requirement' => (int) $d['requirement'],
            ];
            if (!empty($d['verifier_user_id'])) {
                $verifiedByUser[(int) $d['verifier_user_id']][$dId] = true;
            }
        }

        // Map usernames -> user_id for legacy completion rows with NULL user_id
        $userIdByLowerName = [];
        foreach ($users as $u) {
            $userIdByLowerName[mb_strtolower((string) $u['username'], 'UTF-8')] = (int) $u['id'];
        }

        // Gather best score per (user_id, demon_id) + track 100% completions for packs
        $scoresByUser = [];
        $beaten100ByUser = [];

        $compRows = $pdo->query('SELECT demon_id, user_id, player_name, progress FROM completions')->fetchAll();
        foreach ($compRows as $c) {
            $dId = (int) $c['demon_id'];
            if (!isset($demonsById[$dId])) {
                continue;
            }
            $uId = !empty($c['user_id'])
                ? (int) $c['user_id']
                : ($userIdByLowerName[mb_strtolower(trim((string) $c['player_name']), 'UTF-8')] ?? null);
            if ($uId === null) {
                continue;
            }
            $progress = (int) $c['progress'];
            $pts = ScoringService::scoreForProgress($demonsById[$dId]['position'], $demonsById[$dId]['requirement'], $progress);
            $prev = $scoresByUser[$uId][$dId] ?? 0.0;
            if ($pts > $prev) {
                $scoresByUser[$uId][$dId] = $pts;
            }
            if ($progress >= 100) {
                $beaten100ByUser[$uId][$dId] = true;
            }
        }

        foreach ($verifiedByUser as $uId => $dMap) {
            foreach ($dMap as $dId => $_) {
                if (!isset($demonsById[$dId])) {
                    continue;
                }
                $pts = ScoringService::fullScore($demonsById[$dId]['position']);
                $prev = $scoresByUser[$uId][$dId] ?? 0.0;
                if ($pts > $prev) {
                    $scoresByUser[$uId][$dId] = $pts;
                }
                $beaten100ByUser[$uId][$dId] = true;
            }
        }

        // Load approved packs with bonus points (disabled when scoring.enable_bonus_points is false)
        $packs = [];
        $packRows = (bool) Config::get('list.scoring.enable_bonus_points', false)
            ? $pdo->query('SELECT id, bonus_points FROM packs WHERE is_approved = 1 AND bonus_points > 0')->fetchAll()
            : [];
        if ($packRows !== []) {
            $plRows = $pdo->query('SELECT pack_id, demon_id FROM pack_levels')->fetchAll();
            $levelsPerPack = [];
            foreach ($plRows as $pl) {
                $levelsPerPack[(int) $pl['pack_id']][] = (int) $pl['demon_id'];
            }
            foreach ($packRows as $p) {
                $pid = (int) $p['id'];
                if (!empty($levelsPerPack[$pid])) {
                    $packs[] = [
                        'bonus' => (float) $p['bonus_points'],
                        'demons' => $levelsPerPack[$pid],
                    ];
                }
            }
        }

        $updStmt = $pdo->prepare('UPDATE users SET points = :pts WHERE id = :id');
        $processed = 0;
        $updated = 0;
        $stoppedEarly = false;

        foreach ($users as $u) {
            if ($processed >= $maxUsers || (microtime(true) - $started) >= $maxSeconds) {
                $stoppedEarly = true;
                break;
            }
            $uId = (int) $u['id'];
            $total = (float) ($u['bonus_points'] ?? 0.0);
            if (isset($scoresByUser[$uId])) {
                $total += array_sum($scoresByUser[$uId]);
            }
            foreach ($packs as $pack) {
                $allDone = true;
                foreach ($pack['demons'] as $reqDemonId) {
                    if (empty($beaten100ByUser[$uId][$reqDemonId])) {
                        $allDone = false;
                        break;
                    }
                }
                if ($allDone) {
                    $total += $pack['bonus'];
                }
            }

            $newPts = round($total, 2);
            $oldPts = round((float) ($u['points'] ?? 0.0), 2);
            if (abs($newPts - $oldPts) > 0.005) {
                $updStmt->execute([':pts' => $newPts, ':id' => $uId]);
                $updated++;
            }
            $processed++;
        }

        (new FileCache())->forget('stats_players_all');
        (new FileCache())->forget('stats_countries_all');

        return [
            'ok' => true,
            'processed' => $processed,
            'updated' => $updated,
            'stopped_early' => $stoppedEarly,
        ];
    }

    /**
     * 6.1 Chunked cursor-based points sync for large databases on InfinityFree.
     *
     * @return array{ok: bool, offset: int, next_offset: int, total: int, processed: int, updated: int, done: bool}
     */
    public function syncUserPointsChunk(int $offset = 0, int $chunkSize = 60): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'offset' => $offset, 'next_offset' => $offset, 'total' => 0, 'processed' => 0, 'updated' => 0, 'done' => true];
        }

        $offset = max(0, $offset);
        $chunkSize = max(10, min(500, $chunkSize));
        $total = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_banned = 0')->fetchColumn();

        $demonsById = [];
        foreach ($pdo->query('SELECT id, position, requirement, verifier_user_id FROM demons')->fetchAll() as $d) {
            $demonsById[(int) $d['id']] = [
                'position' => (int) $d['position'],
                'requirement' => (int) $d['requirement'],
                'verifier_user_id' => $d['verifier_user_id'] !== null ? (int) $d['verifier_user_id'] : null,
            ];
        }

        $uStmt = $pdo->prepare('SELECT id, points, bonus_points FROM users WHERE is_banned = 0 ORDER BY id ASC LIMIT :lim OFFSET :off');
        $uStmt->bindValue(':lim', $chunkSize, PDO::PARAM_INT);
        $uStmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $uStmt->execute();
        $users = $uStmt->fetchAll();

        if ($users === []) {
            (new FileCache())->forgetPrefix('stats_');
            return ['ok' => true, 'offset' => $offset, 'next_offset' => $total, 'total' => $total, 'processed' => 0, 'updated' => 0, 'done' => true];
        }

        $userIds = array_map(static fn (array $u): int => (int) $u['id'], $users);
        $inList = implode(',', $userIds);

        $scoresByUser = [];
        $beaten100 = [];
        foreach ($pdo->query("SELECT user_id, demon_id, progress FROM completions WHERE user_id IN ({$inList})")->fetchAll() as $c) {
            $uid = (int) $c['user_id'];
            $did = (int) $c['demon_id'];
            if (!isset($demonsById[$did])) continue;
            $pts = ScoringService::scoreForProgress($demonsById[$did]['position'], $demonsById[$did]['requirement'], (int) $c['progress']);
            $scoresByUser[$uid][$did] = max($scoresByUser[$uid][$did] ?? 0.0, $pts);
            if ((int) $c['progress'] >= 100) $beaten100[$uid][$did] = true;
        }
        foreach ($demonsById as $did => $info) {
            $vid = $info['verifier_user_id'];
            if ($vid !== null && in_array($vid, $userIds, true)) {
                $scoresByUser[$vid][$did] = max($scoresByUser[$vid][$did] ?? 0.0, ScoringService::fullScore($info['position']));
                $beaten100[$vid][$did] = true;
            }
        }

        $packs = [];
        if ((bool) Config::get('list.scoring.enable_bonus_points', false)) {
            foreach ($pdo->query('SELECT p.id, p.bonus_points, pl.demon_id FROM packs p INNER JOIN pack_levels pl ON pl.pack_id = p.id WHERE p.is_approved = 1')->fetchAll() as $pr) {
                $pid = (int) $pr['id'];
                $packs[$pid]['bonus'] = (float) $pr['bonus_points'];
                $packs[$pid]['demons'][] = (int) $pr['demon_id'];
            }
        }

        $upd = $pdo->prepare('UPDATE users SET points = :pts WHERE id = :id');
        $updated = 0;
        foreach ($users as $u) {
            $uid = (int) $u['id'];
            $sum = (float) ($u['bonus_points'] ?? 0.0) + array_sum($scoresByUser[$uid] ?? []);
            foreach ($packs as $pk) {
                $allDone = true;
                foreach ($pk['demons'] as $rd) {
                    if (empty($beaten100[$uid][$rd])) { $allDone = false; break; }
                }
                if ($allDone) $sum += $pk['bonus'];
            }
            $newPts = round($sum, 2);
            if (abs($newPts - round((float) $u['points'], 2)) > 0.005) {
                $upd->execute([':pts' => $newPts, ':id' => $uid]);
                $updated++;
            }
        }

        $nextOffset = $offset + count($users);
        $done = $nextOffset >= $total;
        if ($done) {
            (new FileCache())->forgetPrefix('stats_');
        }

        return [
            'ok' => true,
            'offset' => $offset,
            'next_offset' => $nextOffset,
            'total' => $total,
            'processed' => count($users),
            'updated' => $updated,
            'done' => $done,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{db_connected: bool, items: list<array<string, mixed>>, total: int, page: int, per_page: int, has_more: bool}
     */
    public function playersLeaderboard(array $filters = [], int $page = 1, ?int $perPage = null): array
    {
        $limit = max(1, min((int) Config::hostingLimit('max_page_size', 50), $perPage ?? (int) Config::hostingLimit('ajax_page_size', 25)));
        $page = max(1, $page);

        $all = $this->loadAllRankedPlayers();
        if ($all === null) {
            return ['db_connected' => false, 'items' => [], 'total' => 0, 'page' => $page, 'per_page' => $limit, 'has_more' => false];
        }

        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
        $country = strtoupper(trim((string) ($filters['country'] ?? '')));

        $filtered = array_values(array_filter($all, static function (array $p) use ($q, $country): bool {
            if ($country !== '' && strtoupper((string) ($p['country_code'] ?? '')) !== $country) {
                return false;
            }
            if ($q !== '') {
                $hay = mb_strtolower(($p['display_name'] ?? '') . ' ' . ($p['username'] ?? '') . ' ' . ($p['clan_tag'] ?? ''), 'UTF-8');
                if (!str_contains($hay, $q)) {
                    return false;
                }
            }
            return true;
        }));

        $offset = ($page - 1) * $limit;
        $slice = array_slice($filtered, $offset, $limit);

        return [
            'db_connected' => true,
            'items' => $slice,
            'total' => count($filtered),
            'page' => $page,
            'per_page' => $limit,
            'has_more' => ($offset + count($slice)) < count($filtered),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{db_connected: bool, items: list<array<string, mixed>>, total: int, page: int, per_page: int, has_more: bool}
     */
    public function creatorsLeaderboard(array $filters = [], int $page = 1, ?int $perPage = null): array
    {
        $limit = max(1, min((int) Config::hostingLimit('max_page_size', 50), $perPage ?? (int) Config::hostingLimit('ajax_page_size', 25)));
        $page = max(1, $page);

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => [], 'total' => 0, 'page' => $page, 'per_page' => $limit, 'has_more' => false];
        }

        $cache = new FileCache();
        $allCreators = $cache->get('stats_creators_all', null);
        if (!is_array($allCreators)) {
            try {
                $rows = $pdo->query(
                    'SELECT id, position, name, creator, creator_more, publisher, publisher_user_id FROM demons ORDER BY position ASC'
                )->fetchAll();

                $byKey = [];
                foreach ($rows as $row) {
                    $pos = (int) $row['position'];
                    $tier = ScoringService::tierForRank($pos);
                    $weight = match ($tier) {
                        'main' => 3.0,
                        'extended' => 2.0,
                        default => 1.0,
                    };

                    $names = LevelRepository::parseCreators($row);
                    $pub = trim((string) ($row['publisher'] ?? ''));
                    if ($pub !== '' && !in_array($pub, $names, true)) {
                        $names[] = $pub;
                    }

                    foreach ($names as $name) {
                        $key = mb_strtolower($name, 'UTF-8');
                        if (!isset($byKey[$key])) {
                            $byKey[$key] = [
                                'name' => $name,
                                'user_id' => null,
                                'main_count' => 0,
                                'extended_count' => 0,
                                'legacy_count' => 0,
                                'total_levels' => 0,
                                'creator_score' => 0.0,
                                'top_level_rank' => $pos,
                                'top_level_name' => (string) $row['name'],
                            ];
                        }
                        if ($pub !== '' && mb_strtolower($pub, 'UTF-8') === $key && !empty($row['publisher_user_id'])) {
                            $byKey[$key]['user_id'] = (int) $row['publisher_user_id'];
                        }
                        $byKey[$key][$tier . '_count']++;
                        $byKey[$key]['total_levels']++;
                        $byKey[$key]['creator_score'] += $weight;
                        if ($pos < $byKey[$key]['top_level_rank']) {
                            $byKey[$key]['top_level_rank'] = $pos;
                            $byKey[$key]['top_level_name'] = (string) $row['name'];
                        }
                    }
                }

                $allCreators = array_values($byKey);
                usort($allCreators, static fn (array $a, array $b): int =>
                    $b['creator_score'] <=> $a['creator_score']
                    ?: $b['total_levels'] <=> $a['total_levels']
                    ?: $a['top_level_rank'] <=> $b['top_level_rank']
                );
                foreach ($allCreators as $idx => &$entry) {
                    $entry['rank'] = $idx + 1;
                }
                unset($entry);
                $cache->set('stats_creators_all', $allCreators, 120);
            } catch (Throwable) {
                return ['db_connected' => false, 'items' => [], 'total' => 0, 'page' => $page, 'per_page' => $limit, 'has_more' => false];
            }
        }

        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
        $filtered = $q === ''
            ? $allCreators
            : array_values(array_filter($allCreators, static fn (array $c): bool => str_contains(mb_strtolower((string) $c['name'], 'UTF-8'), $q)));

        $offset = ($page - 1) * $limit;
        $slice = array_slice($filtered, $offset, $limit);

        return [
            'db_connected' => true,
            'items' => $slice,
            'total' => count($filtered),
            'page' => $page,
            'per_page' => $limit,
            'has_more' => ($offset + count($slice)) < count($filtered),
        ];
    }

    /**
     * Countries leaderboard + heatmap payload for interactive World Map SVG.
     *
     * @return array{db_connected: bool, items: list<array<string, mixed>>, max_points: float}
     */
    public function countriesLeaderboard(): array
    {
        $allPlayers = $this->loadAllRankedPlayers();
        if ($allPlayers === null) {
            return ['db_connected' => false, 'items' => [], 'max_points' => 0.0];
        }

        $byCountry = [];
        foreach ($allPlayers as $p) {
            $cc = strtoupper(trim((string) ($p['country_code'] ?? '')));
            if ($cc === '') {
                continue;
            }
            if (!isset($byCountry[$cc])) {
                $byCountry[$cc] = [
                    'country_code' => $cc,
                    'country_name' => AuthService::countryName($cc),
                    'flag' => AuthService::flagEmoji($cc),
                    'total_points' => 0.0,
                    'player_count' => 0,
                    'best_player_id' => $p['id'],
                    'best_player_name' => $p['display_name'],
                    'best_player_points' => (float) $p['points'],
                    'top_players' => [],
                ];
            }
            $pts = (float) $p['points'];
            $byCountry[$cc]['total_points'] = round($byCountry[$cc]['total_points'] + $pts, 2);
            $byCountry[$cc]['player_count']++;
            if (count($byCountry[$cc]['top_players']) < 5) {
                $byCountry[$cc]['top_players'][] = [
                    'id' => $p['id'],
                    'display_name' => $p['display_name'],
                    'clan_tag' => $p['clan_tag'],
                    'points' => $pts,
                    'world_rank' => $p['world_rank'],
                    'hardest_name' => $p['hardest_name'],
                    'hardest_rank' => $p['hardest_rank'],
                ];
            }
        }

        $items = array_values($byCountry);
        usort($items, static fn (array $a, array $b): int =>
            $b['total_points'] <=> $a['total_points']
            ?: $b['player_count'] <=> $a['player_count']
            ?: strcmp($a['country_code'], $b['country_code'])
        );

        $maxPts = 0.0;
        foreach ($items as $idx => &$row) {
            $row['rank'] = $idx + 1;
            if ($row['total_points'] > $maxPts) {
                $maxPts = (float) $row['total_points'];
            }
        }
        unset($row);

        return [
            'db_connected' => true,
            'items' => $items,
            'max_points' => $maxPts,
        ];
    }

    /**
     * Load all approved packs with their levels and optional viewer completion counts.
     *
     * @return list<array<string, mixed>>
     */
    public function approvedPacks(?int $userId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }

        try {
            $packs = $pdo->query(
                'SELECT id, slug, name, description, color, bonus_points
                 FROM packs
                 WHERE is_approved = 1
                 ORDER BY bonus_points DESC, name ASC'
            )->fetchAll();
            if ($packs === []) {
                return [];
            }

            $plRows = $pdo->query(
                'SELECT pl.pack_id, d.id AS demon_id, d.position, d.name
                 FROM pack_levels pl
                 INNER JOIN demons d ON d.id = pl.demon_id
                 ORDER BY pl.sort_order ASC, d.position ASC'
            )->fetchAll();

            $levelsByPack = [];
            foreach ($plRows as $r) {
                $levelsByPack[(int) $r['pack_id']][] = [
                    'demon_id' => (int) $r['demon_id'],
                    'position' => (int) $r['position'],
                    'name' => (string) $r['name'],
                    'url' => Config::url('demons/' . (int) $r['position']),
                ];
            }

            $beatenIds = [];
            if ($userId !== null) {
                $bStmt = $pdo->prepare('SELECT demon_id FROM completions WHERE user_id = :u AND progress >= 100');
                $bStmt->execute([':u' => $userId]);
                foreach ($bStmt->fetchAll() as $b) {
                    $beatenIds[(int) $b['demon_id']] = true;
                }
                $vStmt = $pdo->prepare('SELECT id FROM demons WHERE verifier_user_id = :u');
                $vStmt->execute([':u' => $userId]);
                foreach ($vStmt->fetchAll() as $v) {
                    $beatenIds[(int) $v['id']] = true;
                }
            }

            $result = [];
            foreach ($packs as $p) {
                $pid = (int) $p['id'];
                $lvList = $levelsByPack[$pid] ?? [];
                $done = 0;
                foreach ($lvList as &$lv) {
                    $lv['completed'] = !empty($beatenIds[$lv['demon_id']]);
                    if ($lv['completed']) {
                        $done++;
                    }
                }
                unset($lv);

                $totalLv = count($lvList);
                $result[] = [
                    'id' => $pid,
                    'slug' => (string) $p['slug'],
                    'name' => (string) $p['name'],
                    'description' => (string) ($p['description'] ?? ''),
                    'color' => (string) $p['color'],
                    'bonus_points' => (float) $p['bonus_points'],
                    'levels' => $lvList,
                    'completed_count' => $done,
                    'total_count' => $totalLv,
                    'is_completed' => $totalLv > 0 && $done === $totalLv,
                ];
            }

            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Load all non-banned ranked players with world/country rank, hardest demon, clan tag & active achievement.
     *
     * @return list<array<string, mixed>>|null
     */
    public function loadAllRankedPlayers(): ?array
    {
        $cache = new FileCache();
        $cached = $cache->get('stats_players_all', null);
        if (is_array($cached)) {
            return $cached;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        try {
            $rows = $pdo->query(
                "SELECT u.id, u.username, u.display_name, u.country_code, u.avatar_url,
                        u.discord_user_id, u.discord_avatar_hash, u.points, u.bonus_points,
                        a.name AS active_ach_name, a.image_url AS active_ach_image, a.color AS active_ach_color,
                        (SELECT cl.tag FROM clan_members cm
                         INNER JOIN clans cl ON cl.id = cm.clan_id
                         WHERE cm.user_id = u.id AND cm.status = 'active'
                         ORDER BY cm.is_primary DESC, cm.joined_at ASC
                         LIMIT 1) AS clan_tag,
                        (SELECT COUNT(*) FROM completions c WHERE c.user_id = u.id AND c.progress >= 100) AS completed_count,
                        (SELECT COUNT(*) FROM demons d WHERE d.verifier_user_id = u.id) AS verified_count,
                        (SELECT MIN(d2.position) FROM demons d2
                         WHERE d2.verifier_user_id = u.id
                            OR EXISTS(SELECT 1 FROM completions c2 WHERE c2.demon_id = d2.id AND c2.user_id = u.id AND c2.progress >= 100)
                        ) AS hardest_rank
                 FROM users u
                 LEFT JOIN achievements a ON a.id = u.active_achievement_id AND a.is_active = 1
                 WHERE u.is_banned = 0
                 ORDER BY u.points DESC, completed_count DESC, u.id ASC"
            )->fetchAll();

            $hardestNames = [];
            $demonRows = $pdo->query('SELECT position, name FROM demons')->fetchAll();
            foreach ($demonRows as $d) {
                $hardestNames[(int) $d['position']] = (string) $d['name'];
            }

            $countryRanks = [];
            $players = [];
            foreach ($rows as $idx => $r) {
                $cc = strtoupper(trim((string) ($r['country_code'] ?? '')));
                $cRank = null;
                if ($cc !== '') {
                    $countryRanks[$cc] = ($countryRanks[$cc] ?? 0) + 1;
                    $cRank = $countryRanks[$cc];
                }
                $hRank = $r['hardest_rank'] !== null ? (int) $r['hardest_rank'] : null;

                $players[] = [
                    'id' => (int) $r['id'],
                    'username' => (string) $r['username'],
                    'display_name' => AuthService::displayName($r),
                    'avatar_url' => Security::resolveAvatarUrl($r),
                    'country_code' => $cc !== '' ? $cc : null,
                    'country_name' => $cc !== '' ? AuthService::countryName($cc) : '',
                    'flag' => AuthService::flagEmoji($cc),
                    'clan_tag' => $r['clan_tag'] ? (string) $r['clan_tag'] : null,
                    'active_achievement' => $r['active_ach_name'] ? [
                        'name' => (string) $r['active_ach_name'],
                        'image_url' => $r['active_ach_image'] ? (string) $r['active_ach_image'] : null,
                        'color' => (string) ($r['active_ach_color'] ?? '#6366f1'),
                    ] : null,
                    'points' => round((float) ($r['points'] ?? 0.0), 2),
                    'world_rank' => $idx + 1,
                    'country_rank' => $cRank,
                    'completed_count' => (int) ($r['completed_count'] ?? 0),
                    'verified_count' => (int) ($r['verified_count'] ?? 0),
                    'hardest_rank' => $hRank,
                    'hardest_name' => ($hRank !== null && isset($hardestNames[$hRank])) ? $hardestNames[$hRank] : null,
                    'url' => Config::url('players/' . (int) $r['id']),
                ];
            }

            $cache->set('stats_players_all', $players, 90);
            return $players;
        } catch (Throwable) {
            return null;
        }
    }
}
