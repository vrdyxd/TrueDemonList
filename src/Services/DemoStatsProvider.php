<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Security;

/**
 * Opt-in (?demo=1) showcase data for Stats Viewer (Players, Creators, Countries)
 * and Player/Creator Profiles with DISTINCT per-player records (fixes shared-records comparison bug).
 */
final class DemoStatsProvider
{
    /**
     * Distinct per-player completions (level positions) & verifications so every player has unique records.
     *
     * @return array<int, array{completed: list<int>, verified: list<int>, progress?: list<array{pos: int, pct: int}>, created?: list<int>, tgk?: string}>
     */
    private static function playerRecordMatrix(): array
    {
        return [
            1  => ['verified' => [1, 2, 3], 'completed' => [4, 6, 10, 24, 50, 76, 152, 255], 'created' => [], 'tgk' => 'https://t.me/zoinkgd'],
            2  => ['verified' => [24], 'completed' => [1, 2, 4, 6, 10, 50, 76, 152], 'progress' => [['pos' => 3, 'pct' => 78]], 'created' => [24]],
            3  => ['verified' => [], 'completed' => [1, 3, 6, 10, 24, 50, 255], 'progress' => [['pos' => 2, 'pct' => 84]], 'tgk' => 'https://t.me/wpopoff_gd'],
            4  => ['verified' => [6], 'completed' => [2, 4, 10, 24, 50, 76, 152, 255], 'progress' => [['pos' => 1, 'pct' => 75]]],
            5  => ['verified' => [], 'completed' => [2, 6, 24, 50, 76, 152, 255], 'progress' => [['pos' => 3, 'pct' => 71]], 'tgk' => 'https://t.me/your_channel'],
            6  => ['verified' => [], 'completed' => [2, 4, 6, 10, 50, 152, 255]],
            7  => ['verified' => [], 'completed' => [3, 6, 10, 24, 76, 152]],
            8  => ['verified' => [], 'completed' => [3, 4, 24, 50, 76, 255]],
            9  => ['verified' => [], 'completed' => [2, 10, 24, 50, 152, 255]],
            10 => ['verified' => [], 'completed' => [3, 6, 24, 76, 152]],
            11 => ['verified' => [], 'completed' => [2, 6, 50, 76, 255]],
            12 => ['verified' => [], 'completed' => [10, 24, 50, 76, 152]],
            13 => ['verified' => [], 'completed' => [10, 50, 76, 152, 255]],
            14 => ['verified' => [], 'completed' => [24, 50, 76, 152]],
            15 => ['verified' => [], 'completed' => [24, 76, 152, 255]],
            16 => ['verified' => [], 'completed' => [50, 76, 152, 255]],
            17 => ['verified' => [], 'completed' => [50, 152, 255]],
            18 => ['verified' => [], 'completed' => [76, 152, 255]],
            19 => ['verified' => [], 'completed' => [152, 255]],
            20 => ['verified' => [], 'completed' => [255]],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function players(): array
    {
        $levelsByPos = [];
        foreach (DemoLevelProvider::allLevels() as $lv) {
            $levelsByPos[(int) $lv['position']] = $lv;
        }
        $matrix = self::playerRecordMatrix();

        $raw = [
            ['id' => 1, 'username' => 'zoink', 'display_name' => 'Zoink', 'cc' => 'US', 'sub' => 'CA', 'clan' => 'TOP', 'ach' => 'List Legend'],
            ['id' => 2, 'username' => 'trick', 'display_name' => 'Trick', 'cc' => 'US', 'sub' => 'TX', 'clan' => 'DLL', 'ach' => 'Top 3 Titan'],
            ['id' => 3, 'username' => 'wpopoff', 'display_name' => 'wPopoff', 'cc' => 'RU', 'sub' => 'MOW', 'clan' => 'NOVA', 'ach' => 'Wave Demon'],
            ['id' => 4, 'username' => 'doggie', 'display_name' => 'Doggie', 'cc' => 'US', 'sub' => 'NY', 'clan' => 'TOP', 'ach' => 'First Verification'],
            ['id' => 5, 'username' => 'tdl_owner', 'display_name' => 'TDL Owner', 'cc' => 'BY', 'sub' => 'HM', 'clan' => 'DLL', 'ach' => 'Clan Pioneer'],
            ['id' => 6, 'username' => 'cursed', 'display_name' => 'Cursed', 'cc' => 'GB', 'sub' => 'ENG', 'clan' => null, 'ach' => 'Top 3 Titan'],
            ['id' => 7, 'username' => 'space_jp', 'display_name' => 'Kiba', 'cc' => 'JP', 'sub' => '13', 'clan' => 'ZEN', 'ach' => null],
            ['id' => 8, 'username' => 'polter', 'display_name' => 'Polterghast', 'cc' => 'PL', 'sub' => '14', 'clan' => 'EU', 'ach' => null],
            ['id' => 9, 'username' => 'nSwish', 'display_name' => 'nSwish', 'cc' => 'CA', 'sub' => 'ON', 'clan' => null, 'ach' => null],
            ['id' => 10, 'username' => 'diamond', 'display_name' => 'Diamond', 'cc' => 'DE', 'sub' => 'BE', 'clan' => 'EU', 'ach' => null],
            ['id' => 11, 'username' => 'thnnder', 'display_name' => 'Thnnder', 'cc' => 'BR', 'sub' => 'SP', 'clan' => 'SA', 'ach' => null],
            ['id' => 12, 'username' => 'rtx_fr', 'display_name' => 'Laniakea', 'cc' => 'FR', 'sub' => 'IDF', 'clan' => 'EU', 'ach' => null],
            ['id' => 13, 'username' => 'taiago', 'display_name' => 'Taiago', 'cc' => 'ES', 'sub' => 'MD', 'clan' => null, 'ach' => null],
            ['id' => 14, 'username' => 'seok', 'display_name' => 'Seok', 'cc' => 'KR', 'sub' => '11', 'clan' => 'ZEN', 'ach' => null],
            ['id' => 15, 'username' => 'viper_au', 'display_name' => 'ViperAU', 'cc' => 'AU', 'sub' => 'NSW', 'clan' => null, 'ach' => null],
            ['id' => 16, 'username' => 'kyoto_ua', 'display_name' => 'KyotoUA', 'cc' => 'UA', 'sub' => '30', 'clan' => 'NOVA', 'ach' => null],
            ['id' => 17, 'username' => 'aztec_mx', 'display_name' => 'AztecMX', 'cc' => 'MX', 'sub' => 'CMX', 'clan' => 'SA', 'ach' => null],
            ['id' => 18, 'username' => 'sven_se', 'display_name' => 'SvenSE', 'cc' => 'SE', 'sub' => 'AB', 'clan' => 'EU', 'ach' => null],
            ['id' => 19, 'username' => 'mateo_ar', 'display_name' => 'MateoAR', 'cc' => 'AR', 'sub' => 'C', 'clan' => 'SA', 'ach' => null],
            ['id' => 20, 'username' => 'kebab_tr', 'display_name' => 'KaanTR', 'cc' => 'TR', 'sub' => '34', 'clan' => null, 'ach' => null],
        ];

        $out = [];
        foreach ($raw as $r) {
            $rec = $matrix[$r['id']] ?? ['verified' => [], 'completed' => []];
            $beatenPositions = array_values(array_unique(array_merge($rec['verified'], $rec['completed'])));
            sort($beatenPositions);

            $pts = 0.0;
            foreach ($beatenPositions as $pos) {
                $pts += ScoringService::fullScore($pos);
            }
            foreach ($rec['progress'] ?? [] as $pr) {
                $lv = $levelsByPos[$pr['pos']] ?? null;
                if ($lv !== null) {
                    $pts += ScoringService::scoreForProgress((int) $lv['position'], (int) $lv['requirement'], (int) $pr['pct']);
                }
            }

            $hr = $beatenPositions !== [] ? (int) $beatenPositions[0] : null;
            $hn = ($hr !== null && isset($levelsByPos[$hr])) ? (string) $levelsByPos[$hr]['name'] : null;

            $out[] = [
                'id' => $r['id'],
                'username' => $r['username'],
                'display_name' => $r['display_name'],
                'avatar_url' => Security::monogramAvatarDataUri($r['display_name']),
                'country_code' => $r['cc'],
                'country_name' => AuthService::countryName($r['cc']),
                'subdivision_code' => $r['sub'] ?? null,
                'subdivision_name' => AuthService::subdivisionName($r['cc'], $r['sub'] ?? null),
                'flag' => AuthService::flagEmoji($r['cc']),
                'clan_tag' => $r['clan'],
                'active_achievement' => $r['ach'] ? ['name' => $r['ach'], 'image_url' => null, 'color' => '#6366f1'] : null,
                'points' => round($pts, 2),
                'world_rank' => 0,
                'country_rank' => 0,
                'completed_count' => count($beatenPositions),
                'verified_count' => count($rec['verified']),
                'hardest_rank' => $hr,
                'hardest_name' => $hn,
                'url' => Config::url('players/' . $r['id']) . '?demo=1',
            ];
        }

        usort($out, static fn (array $a, array $b): int =>
            $b['points'] <=> $a['points']
            ?: $b['completed_count'] <=> $a['completed_count']
            ?: $a['id'] <=> $b['id']
        );

        $cRanks = [];
        foreach ($out as $idx => &$row) {
            $row['world_rank'] = $idx + 1;
            $cc = (string) $row['country_code'];
            $cRanks[$cc] = ($cRanks[$cc] ?? 0) + 1;
            $row['country_rank'] = $cRanks[$cc];
        }
        unset($row);

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function creators(): array
    {
        $levels = DemoLevelProvider::allLevels();
        $playersByLower = [];
        foreach (self::players() as $p) {
            $playersByLower[mb_strtolower((string) $p['display_name'], 'UTF-8')] = (int) $p['id'];
            $playersByLower[mb_strtolower((string) $p['username'], 'UTF-8')] = (int) $p['id'];
        }

        $byKey = [];
        foreach ($levels as $lv) {
            $pos = (int) $lv['position'];
            $tier = ScoringService::tierForRank($pos);
            $weight = match ($tier) { 'main' => 3.0, 'extended' => 2.0, default => 1.0 };
            $names = array_values(array_unique(array_filter(array_merge((array) $lv['creators'], [(string) $lv['publisher']]), static fn (string $n): bool => $n !== '' && strcasecmp($n, 'More') !== 0)));

            foreach ($names as $name) {
                $key = mb_strtolower($name, 'UTF-8');
                if (!isset($byKey[$key])) {
                    $byKey[$key] = [
                        'name' => $name,
                        'user_id' => $playersByLower[$key] ?? null,
                        'main_count' => 0,
                        'extended_count' => 0,
                        'legacy_count' => 0,
                        'total_levels' => 0,
                        'creator_score' => 0.0,
                        'top_level_rank' => $pos,
                        'top_level_name' => (string) $lv['name'],
                    ];
                }
                $byKey[$key][$tier . '_count']++;
                $byKey[$key]['total_levels']++;
                $byKey[$key]['creator_score'] += $weight;
                if ($pos < $byKey[$key]['top_level_rank']) {
                    $byKey[$key]['top_level_rank'] = $pos;
                    $byKey[$key]['top_level_name'] = (string) $lv['name'];
                }
            }
        }

        $all = array_values($byKey);
        usort($all, static fn (array $a, array $b): int =>
            $b['creator_score'] <=> $a['creator_score']
            ?: $a['top_level_rank'] <=> $b['top_level_rank']
        );
        foreach ($all as $i => &$c) {
            $c['rank'] = $i + 1;
        }
        unset($c);
        return $all;
    }

    /**
     * @return array{db_connected: bool, demo: bool, items: list<array<string, mixed>>, max_points: float}
     */
    public static function countries(): array
    {
        $byCc = [];
        foreach (self::players() as $p) {
            $cc = (string) $p['country_code'];
            if (!isset($byCc[$cc])) {
                $byCc[$cc] = [
                    'country_code' => $cc,
                    'country_name' => $p['country_name'],
                    'flag' => $p['flag'],
                    'total_points' => 0.0,
                    'player_count' => 0,
                    'best_player_id' => $p['id'],
                    'best_player_name' => $p['display_name'],
                    'best_player_points' => $p['points'],
                    'top_players' => [],
                ];
            }
            $byCc[$cc]['total_points'] = round($byCc[$cc]['total_points'] + (float) $p['points'], 2);
            $byCc[$cc]['player_count']++;
            $byCc[$cc]['top_players'][] = [
                'id' => $p['id'],
                'display_name' => $p['display_name'],
                'clan_tag' => $p['clan_tag'],
                'points' => $p['points'],
                'world_rank' => $p['world_rank'],
                'hardest_name' => $p['hardest_name'],
                'hardest_rank' => $p['hardest_rank'],
            ];
        }

        $items = array_values($byCc);
        usort($items, static fn (array $a, array $b): int => $b['total_points'] <=> $a['total_points']);
        $max = 0.0;
        foreach ($items as $i => &$row) {
            $row['rank'] = $i + 1;
            if ($row['total_points'] > $max) {
                $max = (float) $row['total_points'];
            }
        }
        unset($row);

        return ['db_connected' => false, 'demo' => true, 'items' => $items, 'max_points' => $max];
    }

    /**
     * Build a DISTINCT demo profile for the requested player (no shared Zoink records!).
     *
     * @return array<string, mixed>|null
     */
    public static function playerProfile(string $identifier): ?array
    {
        $players = self::players();
        $found = null;
        $identLower = mb_strtolower(trim($identifier), 'UTF-8');
        foreach ($players as $p) {
            if ((string) $p['id'] === $identifier
                || mb_strtolower((string) $p['username'], 'UTF-8') === $identLower
                || mb_strtolower((string) $p['display_name'], 'UTF-8') === $identLower
            ) {
                $found = $p;
                break;
            }
        }
        if ($found === null) {
            return null;
        }

        $allLevels = DemoLevelProvider::allLevels();
        $levelsByPos = [];
        foreach ($allLevels as $lv) {
            $levelsByPos[(int) $lv['position']] = $lv;
        }

        $matrix = self::playerRecordMatrix();
        $rec = $matrix[(int) $found['id']] ?? ['verified' => [], 'completed' => []];

        $completedGroups = ['main' => [], 'extended' => [], 'legacy' => [], 'progress' => []];
        $verifiedGroups = ['main' => [], 'extended' => [], 'legacy' => []];
        $beatenPositions = [];
        $tagCounts = [];

        foreach ($rec['completed'] as $pos) {
            $lv = $levelsByPos[$pos] ?? null;
            if ($lv === null) continue;
            $tier = ScoringService::tierForRank($pos);
            $completedGroups[$tier][] = [
                'demon_id' => (int) $lv['id'],
                'position' => $pos,
                'name' => (string) $lv['name'],
                'progress' => 100,
                'score' => ScoringService::fullScore($pos),
                'video_url' => (string) $lv['video_url'],
                'url' => (string) $lv['url'],
            ];
            $beatenPositions[$pos] = $lv;
        }

        foreach ($rec['verified'] as $pos) {
            $lv = $levelsByPos[$pos] ?? null;
            if ($lv === null) continue;
            $tier = ScoringService::tierForRank($pos);
            $verifiedGroups[$tier][] = [
                'demon_id' => (int) $lv['id'],
                'position' => $pos,
                'name' => (string) $lv['name'],
                'progress' => 100,
                'score' => ScoringService::fullScore($pos),
                'video_url' => (string) $lv['video_url'],
                'url' => (string) $lv['url'],
            ];
            $beatenPositions[$pos] = $lv;
        }

        foreach ($rec['progress'] ?? [] as $pr) {
            $lv = $levelsByPos[$pr['pos']] ?? null;
            if ($lv === null) continue;
            $sc = ScoringService::scoreForProgress((int) $lv['position'], (int) $lv['requirement'], (int) $pr['pct']);
            if ($sc > 0.0) {
                $completedGroups['progress'][] = [
                    'demon_id' => (int) $lv['id'],
                    'position' => (int) $lv['position'],
                    'name' => (string) $lv['name'],
                    'progress' => (int) $pr['pct'],
                    'score' => $sc,
                    'video_url' => (string) $lv['video_url'],
                    'url' => (string) $lv['url'],
                ];
            }
        }

        $totalBeaten = count($beatenPositions);
        foreach ($beatenPositions as $lv) {
            foreach ((array) ($lv['tags'] ?? []) as $tg) {
                $slug = (string) $tg['slug'];
                if (!isset($tagCounts[$slug])) {
                    $tagCounts[$slug] = [
                        'slug' => $slug,
                        'name' => (string) $tg['name'],
                        'category' => (string) $tg['category'],
                        'color' => (string) $tg['color'],
                        'count' => 0,
                    ];
                }
                $tagCounts[$slug]['count']++;
            }
        }
        $tagStats = array_values($tagCounts);
        usort($tagStats, static fn (array $a, array $b): int => $b['count'] <=> $a['count'] ?: strcmp($a['name'], $b['name']));
        foreach ($tagStats as &$ts) {
            $ts['percent'] = $totalBeaten > 0 ? round(($ts['count'] / $totalBeaten) * 100, 1) : 0.0;
        }
        unset($ts);

        $uncompleted = [];
        $uncompWithPub = [];
        $demonTagsMap = [];
        foreach ($allLevels as $lv) {
            if (!isset($beatenPositions[(int) $lv['position']])) {
                $row = [
                    'id' => (int) $lv['id'],
                    'position' => (int) $lv['position'],
                    'name' => (string) $lv['name'],
                    'requirement' => (int) $lv['requirement'],
                    'score_full' => ScoringService::fullScore((int) $lv['position']),
                    'score_list_percent' => ScoringService::listPercentScore((int) $lv['position']),
                ];
                $uncompleted[] = $row;
                $uncompWithPub[] = $row + ['publisher' => (string) ($lv['publisher'] ?? '')];
                $demonTagsMap[(int) $lv['id']] = array_map(static fn (array $t): array => [
                    'slug' => (string) $t['slug'],
                    'name' => (string) $t['name'],
                    'color' => (string) $t['color'],
                ], (array) ($lv['tags'] ?? []));
            }
        }

        $created = [];
        foreach ($rec['created'] ?? [] as $pos) {
            $lv = $levelsByPos[$pos] ?? null;
            if ($lv !== null) {
                $created[] = [
                    'position' => $pos,
                    'name' => (string) $lv['name'],
                    'tier' => ScoringService::tierForRank($pos),
                    'role' => 'Publisher',
                    'url' => (string) $lv['url'],
                ];
            }
        }

        $socials = [
            ['type' => 'YouTube', 'url' => 'https://youtube.com'],
        ];
        if (!empty($rec['tgk'])) {
            $socials[] = ['type' => 'Telegram', 'url' => (string) $rec['tgk']];
        }

        $leaderboard = array_map(static fn (array $p): array => [
            'rank' => (int) $p['world_rank'],
            'points' => (float) $p['points'],
            'name' => (string) $p['display_name'],
        ], $players);

        $hardest = null;
        if (!empty($found['hardest_rank']) && !empty($found['hardest_name'])) {
            $hardest = [
                'position' => (int) $found['hardest_rank'],
                'name' => (string) $found['hardest_name'],
                'url' => Config::url('demons/' . (int) $found['hardest_rank'] . '?demo=1'),
            ];
        }

        return [
            'demo' => true,
            'id' => $found['id'],
            'username' => $found['username'],
            'display_name' => $found['display_name'],
            'avatar_url' => $found['avatar_url'],
            'country_code' => $found['country_code'],
            'country_name' => $found['country_name'],
            'subdivision_code' => $found['subdivision_code'] ?? null,
            'subdivision_name' => $found['subdivision_name'] ?? '',
            'flag' => $found['flag'],
            'bio' => 'Competitive Geometry Dash slayer & grinder.',
            'gd_username' => $found['display_name'],
            'discord_username' => $found['username'],
            'socials' => $socials,
            'role' => 'player',
            'points' => $found['points'],
            'bonus_points' => 0.0,
            'world_rank' => $found['world_rank'],
            'country_rank' => $found['country_rank'],
            'hardest' => $hardest,
            'primary_clan' => $found['clan_tag'] ? ['name' => $found['clan_tag'] . ' Clan', 'tag' => $found['clan_tag'], 'slug' => strtolower($found['clan_tag']), 'accent_color' => '#6366f1'] : null,
            'clans' => $found['clan_tag'] ? [['name' => $found['clan_tag'] . ' Clan', 'tag' => $found['clan_tag'], 'slug' => strtolower($found['clan_tag']), 'accent_color' => '#6366f1']] : [],
            'staff_badges' => $found['verified_count'] > 0
                ? [['name' => 'Verified', 'description' => 'Official list verifier', 'image_url' => 'assets/badges/badge-20260614115745-f51b1e80.png', 'color' => '#465A7A', 'text_color' => '#FFFFFF']]
                : [],
            'active_achievement' => $found['active_achievement'],
            'is_own_profile' => false,
            'tabs' => [
                'completed' => $completedGroups,
                'verified' => $verifiedGroups,
                'completed_total' => $totalBeaten,
                'verified_total' => count($rec['verified']),
                'created' => $created,
                'packs_completed' => [],
                'packs_in_progress' => [],
                'lists' => [],
                'achievements' => $found['active_achievement'] ? [[
                    'id' => 1,
                    'name' => $found['active_achievement']['name'],
                    'description' => 'Unlocked milestone achievement.',
                    'image_url' => null,
                    'color' => '#f59e0b',
                    'granted_at' => '2025-01-10',
                    'is_active' => true,
                ]] : [],
                'calculator' => [
                    'current_points' => $found['points'],
                    'current_world_rank' => $found['world_rank'],
                    'uncompleted_levels' => $uncompleted,
                    'leaderboard' => $leaderboard,
                ],
                'tags' => $tagStats,
                'recommended' => PlayerProfileService::computeRecommendedLevels(
                    $uncompWithPub,
                    $hardest,
                    array_slice(array_map(static fn (array $t): string => (string) $t['slug'], $tagStats), 0, 5),
                    $demonTagsMap,
                    '?demo=1'
                ),
            ],
        ];
    }

    /**
     * Dedicated Creator Account Profile for Demo Mode (/creators/:name?demo=1).
     *
     * @return array<string, mixed>|null
     */
    public static function creatorProfile(string $creatorName): ?array
    {
        $needle = mb_strtolower(trim($creatorName), 'UTF-8');
        if ($needle === '') {
            return null;
        }

        // If this creator is also a registered demo player (e.g. Trick), return their full profile on Created tab
        $asPlayer = self::playerProfile($creatorName);
        if ($asPlayer !== null) {
            $asPlayer['default_tab'] = 'created';
            return $asPlayer;
        }

        $creators = self::creators();
        $meta = null;
        foreach ($creators as $c) {
            if (mb_strtolower((string) $c['name'], 'UTF-8') === $needle) {
                $meta = $c;
                break;
            }
        }
        if ($meta === null) {
            return null;
        }

        $displayName = (string) $meta['name'];
        $created = [];
        $verifiedGroups = ['main' => [], 'extended' => [], 'legacy' => []];
        $tagCounts = [];
        $verCount = 0;

        foreach (DemoLevelProvider::allLevels() as $lv) {
            $isPub = strcasecmp((string) $lv['publisher'], $displayName) === 0;
            $isCr = false;
            foreach ((array) $lv['creators'] as $cn) {
                if (strcasecmp((string) $cn, $displayName) === 0) {
                    $isCr = true;
                    break;
                }
            }
            if ($isPub || $isCr) {
                $pos = (int) $lv['position'];
                $created[] = [
                    'position' => $pos,
                    'name' => (string) $lv['name'],
                    'tier' => ScoringService::tierForRank($pos),
                    'role' => $isPub ? 'Publisher' : 'Creator',
                    'url' => (string) $lv['url'],
                ];
                foreach ((array) ($lv['tags'] ?? []) as $tg) {
                    $slug = (string) $tg['slug'];
                    if (!isset($tagCounts[$slug])) {
                        $tagCounts[$slug] = ['slug' => $slug, 'name' => (string) $tg['name'], 'category' => (string) $tg['category'], 'color' => (string) $tg['color'], 'count' => 0];
                    }
                    $tagCounts[$slug]['count']++;
                }
            }
            if (strcasecmp((string) $lv['verifier'], $displayName) === 0) {
                $pos = (int) $lv['position'];
                $tier = ScoringService::tierForRank($pos);
                $verifiedGroups[$tier][] = [
                    'demon_id' => (int) $lv['id'],
                    'position' => $pos,
                    'name' => (string) $lv['name'],
                    'progress' => 100,
                    'score' => ScoringService::fullScore($pos),
                    'video_url' => (string) $lv['video_url'],
                    'url' => (string) $lv['url'],
                ];
                $verCount++;
            }
        }

        $tagStats = array_values($tagCounts);
        $totalCr = max(1, count($created));
        foreach ($tagStats as &$ts) {
            $ts['percent'] = round(($ts['count'] / $totalCr) * 100, 1);
        }
        unset($ts);

        return [
            'demo' => true,
            'is_creator_account' => true,
            'default_tab' => 'created',
            'id' => 0,
            'username' => strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', $displayName) ?: 'creator'),
            'display_name' => $displayName,
            'avatar_url' => Security::monogramAvatarDataUri($displayName),
            'country_code' => null,
            'country_name' => '',
            'subdivision_code' => null,
            'subdivision_name' => '',
            'flag' => '',
            'bio' => 'Geometry Dash level creator featured on the list.',
            'gd_username' => $displayName,
            'discord_username' => '',
            'socials' => [],
            'role' => 'creator',
            'points' => round((float) $meta['creator_score'], 2),
            'creator_score' => round((float) $meta['creator_score'], 2),
            'creator_rank' => (int) $meta['rank'],
            'bonus_points' => 0.0,
            'world_rank' => (int) $meta['rank'],
            'country_rank' => null,
            'hardest' => [
                'position' => (int) $meta['top_level_rank'],
                'name' => (string) $meta['top_level_name'],
                'url' => Config::url('demons/' . (int) $meta['top_level_rank'] . '?demo=1'),
            ],
            'primary_clan' => null,
            'clans' => [],
            'staff_badges' => [
                ['name' => 'Creator', 'description' => 'List level creator', 'image_url' => null, 'color' => '#ec4899', 'text_color' => '#ffffff'],
            ],
            'active_achievement' => null,
            'is_own_profile' => false,
            'tabs' => [
                'completed' => ['main' => [], 'extended' => [], 'legacy' => [], 'progress' => []],
                'verified' => $verifiedGroups,
                'completed_total' => $verCount,
                'verified_total' => $verCount,
                'created' => $created,
                'packs_completed' => [],
                'packs_in_progress' => [],
                'lists' => [],
                'achievements' => [],
                'calculator' => ['current_points' => 0, 'current_world_rank' => null, 'uncompleted_levels' => [], 'leaderboard' => []],
                'tags' => $tagStats,
            ],
        ];
    }
}
