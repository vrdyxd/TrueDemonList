<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Loads complete Player Profile payload (/players/:id) with Left Sidebar
 * and all 7 Right Tabs (Completed, Created, Packs, Lists, Achievements, Calculator, Tags).
 */
final class PlayerProfileService
{
    /**
     * @return array<string, mixed>|null
     */
    public function loadProfile(string $identifier, ?int $viewerUserId = null): ?array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            if (is_local_host() && ($identifier === 'local' || $identifier === '999999')) {
                return self::buildVirtualLocalProfile();
            }
            return null;
        }

        try {
            if (ctype_digit($identifier)) {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => (int) $identifier]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(username) = LOWER(:u1) OR LOWER(display_name) = LOWER(:u2) LIMIT 1');
                $stmt->execute([':u1' => $identifier, ':u2' => $identifier]);
            }
            $user = $stmt->fetch();
            if (!is_array($user)) {
                return null;
            }

            $userId = (int) $user['id'];
            $isOwnProfile = ($viewerUserId !== null && $viewerUserId === $userId);
            $cc = strtoupper(trim((string) ($user['country_code'] ?? '')));

            // World & Country rank from StatsService
            $statsService = new StatsService();
            $allRanked = $statsService->loadAllRankedPlayers() ?? [];
            $worldRank = null;
            $countryRank = null;
            $leaderboardThresholds = [];
            foreach ($allRanked as $row) {
                $leaderboardThresholds[] = [
                    'rank' => (int) $row['world_rank'],
                    'points' => (float) $row['points'],
                    'name' => (string) $row['display_name'],
                ];
                if ((int) $row['id'] === $userId) {
                    $worldRank = (int) $row['world_rank'];
                    $countryRank = $row['country_rank'] !== null ? (int) $row['country_rank'] : null;
                }
            }

            // Clans (active, primary first)
            $clanStmt = $pdo->prepare(
                "SELECT c.id, c.name, c.tag, c.slug, c.accent_color, cm.role, cm.is_primary
                 FROM clan_members cm
                 INNER JOIN clans c ON c.id = cm.clan_id
                 WHERE cm.user_id = :u AND cm.status = 'active'
                 ORDER BY cm.is_primary DESC, cm.joined_at ASC"
            );
            $clanStmt->execute([':u' => $userId]);
            $clans = $clanStmt->fetchAll();
            $primaryClan = $clans[0] ?? null;

            // Staff / community badges
            $badgeStmt = $pdo->prepare(
                'SELECT b.id, b.name, b.description, b.image_url, b.color, b.text_color
                 FROM user_badges ub
                 INNER JOIN badges b ON b.id = ub.badge_id
                 WHERE ub.user_id = :u AND b.is_active = 1
                 ORDER BY b.name ASC'
            );
            $badgeStmt->execute([':u' => $userId]);
            $staffBadges = $badgeStmt->fetchAll();

            // Tab 5: Achievements + active badge
            $achStmt = $pdo->prepare(
                'SELECT a.id, a.slug, a.name, a.description, a.image_url, a.color, ua.granted_at, ua.grant_note
                 FROM user_achievements ua
                 INNER JOIN achievements a ON a.id = ua.achievement_id
                 WHERE ua.user_id = :u AND a.is_active = 1
                 ORDER BY ua.granted_at DESC'
            );
            $achStmt->execute([':u' => $userId]);
            $achievements = $achStmt->fetchAll();
            $activeAchId = !empty($user['active_achievement_id']) ? (int) $user['active_achievement_id'] : null;
            $activeAchievement = null;
            foreach ($achievements as &$ach) {
                $ach['is_active'] = ($activeAchId !== null && (int) $ach['id'] === $activeAchId);
                if ($ach['is_active']) {
                    $activeAchievement = $ach;
                }
            }
            unset($ach);

            // Tab 1: Completed & Verified (grouped by Main / Extended / Legacy + Progress)
            $compStmt = $pdo->prepare(
                'SELECT c.demon_id, c.progress, c.video_url, c.is_verifier_record, c.created_at,
                        d.position, d.name, d.requirement
                 FROM completions c
                 INNER JOIN demons d ON d.id = c.demon_id
                 WHERE c.user_id = :u
                 ORDER BY d.position ASC'
            );
            $compStmt->execute([':u' => $userId]);
            $compRows = $compStmt->fetchAll();

            $verStmt = $pdo->prepare(
                'SELECT id AS demon_id, position, name, requirement, video_url, created_at
                 FROM demons
                 WHERE verifier_user_id = :u
                 ORDER BY position ASC'
            );
            $verStmt->execute([':u' => $userId]);
            $verRows = $verStmt->fetchAll();

            $tierFor4 = static function (int $pos): string {
                if ($pos <= 75) return 'main';
                if ($pos <= 150) return 'extended';
                if ($pos <= 300) return 'advanced';
                return 'unbounded';
            };
            $completedGroups = ['main' => [], 'extended' => [], 'advanced' => [], 'unbounded' => [], 'progress' => []];
            $verifiedGroups = ['main' => [], 'extended' => [], 'advanced' => [], 'unbounded' => []];
            $beaten100Ids = [];
            $hardest = null;

            foreach ($compRows as $c) {
                $pos = (int) $c['position'];
                $prog = (int) $c['progress'];
                $tier = $tierFor4($pos);
                $score = ScoringService::scoreForProgress($pos, (int) $c['requirement'], $prog);
                $entry = [
                    'demon_id' => (int) $c['demon_id'],
                    'position' => $pos,
                    'name' => (string) $c['name'],
                    'progress' => $prog,
                    'score' => $score,
                    'is_verification' => !empty($c['is_verifier_record']),
                    'video_url' => (string) ($c['video_url'] ?? ''),
                    'url' => Config::url('demons/' . $pos),
                ];

                if ($prog >= 100) {
                    $completedGroups[$tier][] = $entry;
                    $beaten100Ids[(int) $c['demon_id']] = true;
                    if ($hardest === null || $pos < $hardest['position']) {
                        $hardest = $entry;
                    }
                } elseif ($score > 0.0) {
                    $completedGroups['progress'][] = $entry;
                }
            }

            foreach ($verRows as $v) {
                $pos = (int) $v['position'];
                $dId = (int) $v['demon_id'];
                $tier = $tierFor4($pos);
                $entry = [
                    'demon_id' => $dId,
                    'position' => $pos,
                    'name' => (string) $v['name'],
                    'progress' => 100,
                    'score' => ScoringService::fullScore($pos),
                    'is_verification' => true,
                    'video_url' => (string) ($v['video_url'] ?? ''),
                    'url' => Config::url('demons/' . $pos),
                ];
                $verifiedGroups[$tier][] = $entry;
                // Also show verifications inside Completed (deduplicated)
                if (!isset($beaten100Ids[$dId])) {
                    $completedGroups[$tier][] = $entry;
                }
                $beaten100Ids[$dId] = true;
                if ($hardest === null || $pos < $hardest['position']) {
                    $hardest = $entry;
                }
            }
            foreach (['main', 'extended', 'advanced', 'unbounded'] as $tk) {
                usort($completedGroups[$tk], static fn (array $a, array $b): int => (int) $a['position'] <=> (int) $b['position']);
            }

            // Tab 2: Created levels (publisher or in creator/creator_more)
            $uNameLower = mb_strtolower((string) $user['username'], 'UTF-8');
            $dNameLower = mb_strtolower(AuthService::displayName($user), 'UTF-8');
            $gdNameLower = mb_strtolower(trim((string) ($user['gd_username'] ?? '')), 'UTF-8');
            $matchNames = array_values(array_unique(array_filter([$uNameLower, $dNameLower, $gdNameLower])));

            $allDemons = $pdo->query(
                'SELECT id, position, name, requirement, creator, creator_more, publisher, publisher_user_id
                 FROM demons
                 ORDER BY position ASC'
            )->fetchAll();

            $createdLevels = [];
            $uncompletedForCalc = [];
            foreach ($allDemons as $d) {
                $dId = (int) $d['id'];
                $pos = (int) $d['position'];
                $isPub = !empty($d['publisher_user_id']) && (int) $d['publisher_user_id'] === $userId;
                $isCreator = false;
                if (!$isPub) {
                    foreach (LevelRepository::parseCreators($d) as $cName) {
                        if (in_array(mb_strtolower($cName, 'UTF-8'), $matchNames, true)) {
                            $isCreator = true;
                            break;
                        }
                    }
                }
                if ($isPub || $isCreator) {
                    $createdLevels[] = [
                        'position' => $pos,
                        'name' => (string) $d['name'],
                        'tier' => ScoringService::tierForRank($pos),
                        'role' => $isPub ? 'Publisher' : 'Creator',
                        'url' => Config::url('demons/' . $pos),
                    ];
                }

                // Collect uncompleted demons for Tab 6 Calculator
                if (empty($beaten100Ids[$dId])) {
                    $uncompletedForCalc[] = [
                        'id' => $dId,
                        'position' => $pos,
                        'name' => (string) $d['name'],
                        'requirement' => (int) $d['requirement'],
                        'score_full' => ScoringService::fullScore($pos),
                        'score_list_percent' => ScoringService::listPercentScore($pos),
                    ];
                }
            }

            // Tab 3: Approved Packs
            $allPacks = $statsService->approvedPacks($userId);
            $completedPacks = array_values(array_filter($allPacks, static fn (array $p): bool => !empty($p['is_completed'])));
            $inProgressPacks = array_values(array_filter($allPacks, static fn (array $p): bool => empty($p['is_completed']) && $p['completed_count'] > 0));

            // Tab 4: Player's Custom Lists
            $visSql = $isOwnProfile ? '' : "AND cl.visibility = 'public'";
            $listStmt = $pdo->prepare(
                "SELECT cl.id, cl.slug, cl.title, cl.description, cl.visibility, cl.views_count, cl.created_at,
                        (SELECT COUNT(*) FROM custom_list_levels cll WHERE cll.custom_list_id = cl.id) AS levels_count
                 FROM custom_lists cl
                 WHERE cl.owner_user_id = :u {$visSql}
                 ORDER BY cl.updated_at DESC"
            );
            $listStmt->execute([':u' => $userId]);
            $customLists = $listStmt->fetchAll();

            // Tab 7: Tag Analysis Bar Chart across all 100%-beaten levels
            $tagStats = [];
            $beatenIdsList = array_keys($beaten100Ids);
            if ($beatenIdsList !== []) {
                $inPh = implode(',', array_fill(0, count($beatenIdsList), '?'));
                $tStmt = $pdo->prepare(
                    "SELECT t.slug, t.name, t.category, t.color, COUNT(*) AS cnt
                     FROM demon_tags dt
                     INNER JOIN tags t ON t.id = dt.tag_id
                     WHERE dt.demon_id IN ({$inPh}) AND t.is_active = 1
                     GROUP BY t.id
                     ORDER BY cnt DESC, t.name ASC"
                );
                $tStmt->execute($beatenIdsList);
                $totalBeaten = count($beatenIdsList);
                foreach ($tStmt->fetchAll() as $tr) {
                    $cnt = (int) $tr['cnt'];
                    $tagStats[] = [
                        'slug' => (string) $tr['slug'],
                        'name' => (string) $tr['name'],
                        'category' => (string) $tr['category'],
                        'color' => (string) $tr['color'],
                        'count' => $cnt,
                        'percent' => $totalBeaten > 0 ? round(($cnt / $totalBeaten) * 100, 1) : 0.0,
                    ];
                }
            }

            // Tab 8: Recommended Levels (tailored by hardest proximity + top-beaten tags)
            $uncompIds = array_map(static fn (array $u): int => (int) $u['id'], $uncompletedForCalc);
            $demonTagsMap = [];
            if ($uncompIds !== []) {
                try {
                    $inU = implode(',', array_fill(0, count($uncompIds), '?'));
                    $utStmt = $pdo->prepare(
                        "SELECT dt.demon_id, t.slug, t.name, t.color
                         FROM demon_tags dt
                         INNER JOIN tags t ON t.id = dt.tag_id
                         WHERE dt.demon_id IN ({$inU}) AND t.is_active = 1"
                    );
                    $utStmt->execute($uncompIds);
                    foreach ($utStmt->fetchAll() as $ut) {
                        $demonTagsMap[(int) $ut['demon_id']][] = [
                            'slug' => (string) $ut['slug'],
                            'name' => (string) $ut['name'],
                            'color' => (string) $ut['color'],
                        ];
                    }
                } catch (Throwable) {
                }
            }
            $uncompPubMap = [];
            foreach ($allDemons as $d) {
                $uncompPubMap[(int) $d['id']] = (string) ($d['publisher'] ?? '');
            }
            $uncompForRec = array_map(static fn (array $u): array => $u + ['publisher' => $uncompPubMap[(int) $u['id']] ?? ''], $uncompletedForCalc);
            $topTagSlugs = array_slice(array_map(static fn (array $t): string => (string) $t['slug'], $tagStats), 0, 5);
            $recommendedLevels = self::computeRecommendedLevels($uncompForRec, $hardest, $topTagSlugs, $demonTagsMap, '');

            // Build socials array (including public Telegram DM, VK, and Discord for ALL users)
            $socials = [];
            if (!empty($user['youtube_channel'])) $socials[] = ['type' => 'YouTube', 'icon' => 'play', 'url' => (string) $user['youtube_channel']];
            if (!empty($user['twitch_url'])) $socials[] = ['type' => 'Twitch', 'icon' => 'tv', 'url' => (string) $user['twitch_url']];
            if (!empty($user['twitter_url'])) $socials[] = ['type' => 'X', 'icon' => 'external', 'url' => (string) $user['twitter_url']];
            $tgPublic = !empty($user['contact_telegram']) ? (string) $user['contact_telegram'] : (string) ($user['telegram_channel'] ?? '');
            if ($tgPublic !== '') $socials[] = ['type' => 'Telegram', 'icon' => 'telegram', 'url' => $tgPublic];
            if (!empty($user['contact_vk'])) $socials[] = ['type' => 'VK', 'icon' => 'vk', 'url' => (string) $user['contact_vk']];
            $discordPublic = trim((string) (!empty($user['contact_discord']) ? $user['contact_discord'] : ($user['discord_username'] ?? '')));

            // 2.5 Profile Showcase (pinned levels & featured video)
            $pinnedLevels = [];
            $pinnedRaw = trim((string) ($user['pinned_demon_ids'] ?? ''));
            if ($pinnedRaw !== '') {
                $pIds = array_slice(array_filter(array_map('intval', explode(',', $pinnedRaw)), static fn (int $v): bool => $v > 0), 0, 5);
                if ($pIds !== []) {
                    $inP = implode(',', $pIds);
                    foreach ($pdo->query("SELECT id, position, name, publisher FROM demons WHERE id IN ({$inP}) ORDER BY position ASC")->fetchAll() as $pd) {
                        $pinnedLevels[] = [
                            'id' => (int) $pd['id'],
                            'position' => (int) $pd['position'],
                            'name' => (string) $pd['name'],
                            'score' => ScoringService::fullScore((int) $pd['position']),
                            'url' => Config::url('demons/' . (int) $pd['position']),
                        ];
                    }
                }
            }
            $subCode = isset($user['subdivision_code']) ? (string) $user['subdivision_code'] : '';
            $subName = ($cc !== '' && $subCode !== '') ? AuthService::subdivisionName($cc, $subCode) : '';

            return [
                'id' => $userId,
                'username' => (string) $user['username'],
                'display_name' => AuthService::displayName($user),
                'avatar_url' => Security::resolveAvatarUrl($user),
                'country_code' => $cc !== '' ? $cc : null,
                'country_name' => $cc !== '' ? AuthService::countryName($cc) : '',
                'subdivision_code' => $subCode !== '' ? $subCode : null,
                'subdivision_name' => $subName,
                'flag' => AuthService::flagEmoji($cc),
                'bio' => (string) ($user['bio'] ?? ''),
                'pinned_levels' => $pinnedLevels,
                'featured_video_url' => (string) ($user['featured_video_url'] ?? ''),
                'featured_video_embed' => Security::youtubeEmbedUrl((string) ($user['featured_video_url'] ?? '')),
                'gd_username' => (string) ($user['gd_username'] ?? ''),
                'discord_username' => $discordPublic,
                'socials' => $socials,
                'role' => (string) ($user['role'] ?? 'player'),
                'points' => round((float) ($user['points'] ?? 0.0), 2),
                'bonus_points' => round((float) ($user['bonus_points'] ?? 0.0), 2),
                'world_rank' => $worldRank,
                'country_rank' => $countryRank,
                'hardest' => $hardest,
                'primary_clan' => $primaryClan,
                'clans' => $clans,
                'staff_badges' => $staffBadges,
                'active_achievement' => $activeAchievement,
                'is_own_profile' => $isOwnProfile,
                'tabs' => [
                    'completed' => $completedGroups,
                    'verified' => $verifiedGroups,
                    'completed_total' => count($beaten100Ids),
                    'verified_total' => count($verRows),
                    'created' => $createdLevels,
                    'packs_completed' => $completedPacks,
                    'packs_in_progress' => $inProgressPacks,
                    'lists' => $customLists,
                    'achievements' => $achievements,
                    'calculator' => [
                        'current_points' => round((float) ($user['points'] ?? 0.0), 2),
                        'current_world_rank' => $worldRank,
                        'uncompleted_levels' => $uncompletedForCalc,
                        'leaderboard' => array_slice($leaderboardThresholds, 0, 250),
                    ],
                    'tags' => $tagStats,
                    'recommended' => $recommendedLevels,
                ],
            ];
        } catch (Throwable) {
            if (is_local_host() && ($identifier === 'local' || $identifier === '999999')) {
                return self::buildVirtualLocalProfile();
            }
            return null;
        }
    }

    /**
     * Recommend up to 8 uncompleted levels tailored to the player's hardest & favorite tags.
     *
     * @param list<array<string, mixed>> $uncompleted
     * @param array<string, mixed>|null $hardest
     * @param list<string> $topTagSlugs
     * @param array<int, list<array{slug: string, name: string, color: string}>> $demonTagsMap
     * @return list<array<string, mixed>>
     */
    public static function computeRecommendedLevels(
        array $uncompleted,
        ?array $hardest,
        array $topTagSlugs,
        array $demonTagsMap,
        string $urlSuffix = ''
    ): array {
        if ($uncompleted === []) {
            return [];
        }

        $hardestPos = $hardest !== null ? (int) ($hardest['position'] ?? 0) : 0;
        $scored = [];

        foreach ($uncompleted as $u) {
            $id = (int) ($u['id'] ?? 0);
            $pos = (int) ($u['position'] ?? 0);
            $tags = $demonTagsMap[$id] ?? [];
            $matched = [];
            foreach ($tags as $tg) {
                if (in_array((string) $tg['slug'], $topTagSlugs, true)) {
                    $matched[] = $tg;
                }
            }

            if ($hardestPos <= 0) {
                // Player has no completions yet: recommend more accessible levels first
                $relevance = (float) $pos * 0.5;
                $reason = 'starter';
            } else {
                $diff = $pos - $hardestPos; // negative = harder than hardest, positive = easier
                if ($diff < 0 && $diff >= -12) {
                    // Sweet-spot new hardest challenge
                    $relevance = 120.0 - abs($diff) * 4.0;
                    $reason = 'next_hardest';
                } elseif ($diff >= 0 && $diff <= 30) {
                    // Comfortable skill-range consistency pick
                    $relevance = 100.0 - $diff * 1.8;
                    $reason = 'skill_match';
                } else {
                    $relevance = max(5.0, 60.0 - abs($diff) * 0.8);
                    $reason = $matched !== [] ? 'tag_match' : 'skill_match';
                }
            }

            $relevance += count($matched) * 18.0;
            if (count($matched) >= 2 && $reason !== 'next_hardest') {
                $reason = 'tag_match';
            }

            $scored[] = [
                'id' => $id,
                'position' => $pos,
                'name' => (string) ($u['name'] ?? ''),
                'publisher' => (string) ($u['publisher'] ?? ''),
                'score_full' => round((float) ($u['score_full'] ?? ScoringService::fullScore($pos)), 2),
                'matching_tags' => array_slice($matched, 0, 3),
                'reason' => $reason,
                'url' => Config::url('demons/' . $pos) . $urlSuffix,
                '_sort' => $relevance,
            ];
        }

        usort($scored, static fn (array $a, array $b): int => ($b['_sort'] <=> $a['_sort']) ?: ($a['position'] <=> $b['position']));
        $top = array_slice($scored, 0, 8);
        foreach ($top as &$row) {
            unset($row['_sort']);
        }
        unset($row);
        return $top;
    }

    /**
     * Load a dedicated Creator Account Profile (/creators/:name).
     * If a registered user matches by username/display_name/gd_username, returns their full profile
     * with the Created tab pre-selected; otherwise builds a full Creator profile from list levels.
     *
     * @return array<string, mixed>|null
     */
    public function loadCreatorProfile(string $creatorName, ?int $viewerUserId = null): ?array
    {
        $cleanName = trim(rawurldecode($creatorName));
        if ($cleanName === '') {
            return null;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        try {
            // Check if this creator already has a registered user account
            $uStmt = $pdo->prepare(
                'SELECT id FROM users
                 WHERE LOWER(username) = LOWER(:n1) OR LOWER(display_name) = LOWER(:n2) OR LOWER(gd_username) = LOWER(:n3)
                 LIMIT 1'
            );
            $uStmt->execute([':n1' => $cleanName, ':n2' => $cleanName, ':n3' => $cleanName]);
            $uid = $uStmt->fetchColumn();
            if ($uid !== false) {
                $prof = $this->loadProfile((string) $uid, $viewerUserId);
                if ($prof !== null) {
                    $prof['default_tab'] = 'created';
                    return $prof;
                }
            }

            $needle = mb_strtolower($cleanName, 'UTF-8');
            $allDemons = $pdo->query(
                'SELECT id, position, name, requirement, creator, creator_more, publisher, verifier, video_url
                 FROM demons ORDER BY position ASC'
            )->fetchAll();

            $displayName = $cleanName;
            $created = [];
            $createdIds = [];
            $verifiedGroups = ['main' => [], 'extended' => [], 'legacy' => []];
            $verCount = 0;
            $topLevel = null;

            foreach ($allDemons as $d) {
                $pos = (int) $d['position'];
                $dId = (int) $d['id'];
                $pub = trim((string) ($d['publisher'] ?? ''));
                $isPub = $pub !== '' && mb_strtolower($pub, 'UTF-8') === $needle;
                $isCr = false;
                foreach (LevelRepository::parseCreators($d) as $cn) {
                    if (mb_strtolower($cn, 'UTF-8') === $needle) {
                        $isCr = true;
                        $displayName = $cn;
                        break;
                    }
                }
                if ($isPub) {
                    $displayName = $pub;
                }
                if ($isPub || $isCr) {
                    $entry = [
                        'position' => $pos,
                        'name' => (string) $d['name'],
                        'tier' => ScoringService::tierForRank($pos),
                        'role' => $isPub ? 'Publisher' : 'Creator',
                        'url' => Config::url('demons/' . $pos),
                    ];
                    $created[] = $entry;
                    $createdIds[] = $dId;
                    if ($topLevel === null || $pos < $topLevel['position']) {
                        $topLevel = $entry;
                    }
                }
                $ver = trim((string) ($d['verifier'] ?? ''));
                if ($ver !== '' && mb_strtolower($ver, 'UTF-8') === $needle) {
                    $tier = ScoringService::tierForRank($pos);
                    $verifiedGroups[$tier][] = [
                        'demon_id' => $dId,
                        'position' => $pos,
                        'name' => (string) $d['name'],
                        'progress' => 100,
                        'score' => ScoringService::fullScore($pos),
                        'video_url' => (string) ($d['video_url'] ?? ''),
                        'url' => Config::url('demons/' . $pos),
                    ];
                    $verCount++;
                }
            }

            // Also include any unlinked completions matching player_name
            $compStmt = $pdo->prepare(
                'SELECT c.demon_id, c.progress, c.video_url, d.position, d.name, d.requirement
                 FROM completions c
                 INNER JOIN demons d ON d.id = c.demon_id
                 WHERE LOWER(c.player_name) = LOWER(:pn)
                 ORDER BY d.position ASC'
            );
            $compStmt->execute([':pn' => $cleanName]);
            $completedGroups = ['main' => [], 'extended' => [], 'legacy' => [], 'progress' => []];
            $beatenCount = $verCount;
            foreach ($compStmt->fetchAll() as $c) {
                $pos = (int) $c['position'];
                $prog = (int) $c['progress'];
                $tier = ScoringService::tierForRank($pos);
                $score = ScoringService::scoreForProgress($pos, (int) $c['requirement'], $prog);
                $item = [
                    'demon_id' => (int) $c['demon_id'],
                    'position' => $pos,
                    'name' => (string) $c['name'],
                    'progress' => $prog,
                    'score' => $score,
                    'video_url' => (string) ($c['video_url'] ?? ''),
                    'url' => Config::url('demons/' . $pos),
                ];
                if ($prog >= 100) {
                    $completedGroups[$tier][] = $item;
                    $beatenCount++;
                } elseif ($score > 0.0) {
                    $completedGroups['progress'][] = $item;
                }
            }

            if ($created === [] && $beatenCount === 0) {
                return null;
            }

            // Creator rank & score from StatsService
            $creatorScore = 0.0;
            $creatorRank = null;
            $allCreators = (new StatsService())->creatorsLeaderboard([], 1, 500)['items'] ?? [];
            foreach ($allCreators as $cr) {
                if (mb_strtolower((string) $cr['name'], 'UTF-8') === $needle) {
                    $creatorScore = (float) $cr['creator_score'];
                    $creatorRank = (int) $cr['rank'];
                    break;
                }
            }

            // Tag analysis across created levels
            $tagStats = [];
            if ($createdIds !== []) {
                $inPh = implode(',', array_fill(0, count($createdIds), '?'));
                $tStmt = $pdo->prepare(
                    "SELECT t.slug, t.name, t.category, t.color, COUNT(*) AS cnt
                     FROM demon_tags dt
                     INNER JOIN tags t ON t.id = dt.tag_id
                     WHERE dt.demon_id IN ({$inPh}) AND t.is_active = 1
                     GROUP BY t.id
                     ORDER BY cnt DESC, t.name ASC"
                );
                $tStmt->execute($createdIds);
                $totalCr = count($createdIds);
                foreach ($tStmt->fetchAll() as $tr) {
                    $cnt = (int) $tr['cnt'];
                    $tagStats[] = [
                        'slug' => (string) $tr['slug'],
                        'name' => (string) $tr['name'],
                        'category' => (string) $tr['category'],
                        'color' => (string) $tr['color'],
                        'count' => $cnt,
                        'percent' => round(($cnt / $totalCr) * 100, 1),
                    ];
                }
            }

            return [
                'is_creator_account' => true,
                'default_tab' => 'created',
                'id' => 0,
                'username' => strtolower(preg_replace('/[^a-zA-Z0-9_\-.]/', '', $displayName) ?: 'creator'),
                'display_name' => $displayName,
                'avatar_url' => Security::monogramAvatarDataUri($displayName),
                'country_code' => null,
                'country_name' => '',
                'subdivision_code' => null,
                'subdivision_name' => '',
                'flag' => '',
                'bio' => '',
                'pinned_levels' => [],
                'featured_video_url' => '',
                'featured_video_embed' => null,
                'gd_username' => $displayName,
                'discord_username' => '',
                'socials' => [],
                'role' => 'creator',
                'points' => round($creatorScore, 2),
                'creator_score' => round($creatorScore, 2),
                'creator_rank' => $creatorRank,
                'bonus_points' => 0.0,
                'world_rank' => $creatorRank,
                'country_rank' => null,
                'hardest' => $topLevel,
                'primary_clan' => null,
                'clans' => [],
                'staff_badges' => [
                    ['name' => 'Creator', 'description' => 'List level creator', 'image_url' => null, 'color' => '#ec4899', 'text_color' => '#ffffff'],
                ],
                'active_achievement' => null,
                'is_own_profile' => false,
                'tabs' => [
                    'completed' => $completedGroups,
                    'verified' => $verifiedGroups,
                    'completed_total' => $beatenCount,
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
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Fallback local developer profile payload when running locally without MySQL tables.
     *
     * @return array<string, mixed>
     */
    public static function buildVirtualLocalProfile(): array
    {
        $u = AuthService::virtualLocalUser();
        $demoLevels = DemoLevelProvider::allLevels();
        $beaten = array_slice($demoLevels, 0, 2);
        $mainItems = [];
        $pts = 0.0;
        foreach ($beaten as $lv) {
            $pts += (float) $lv['score_full'];
            $mainItems[] = [
                'demon_id' => $lv['id'],
                'position' => $lv['position'],
                'name' => $lv['name'],
                'progress' => 100,
                'score' => $lv['score_full'],
                'video_url' => $lv['video_url'],
                'url' => nav_url('demons/' . $lv['position']),
            ];
        }
        return [
            'id' => 999999,
            'username' => 'local',
            'display_name' => 'Local Owner',
            'role' => 'owner',
            'avatar_url' => $u['resolved_avatar'],
            'country_code' => 'RU',
            'country_name' => 'Russia',
            'subdivision_code' => null,
            'subdivision_name' => null,
            'flag' => AuthService::flagEmoji('RU'),
            'bio' => $u['bio'],
            'gd_username' => 'LocalPlayer',
            'discord_username' => null,
            'socials' => [],
            'clans' => [],
            'staff_badges' => [[
                'name' => 'Local Owner',
                'color' => '#6366f1',
                'text_color' => '#ffffff',
                'description' => 'Auto-provisioned localhost Owner profile',
                'image_url' => null,
            ]],
            'active_achievement' => null,
            'pinned_levels' => [],
            'featured_video_embed' => null,
            'points' => round($pts, 2),
            'bonus_points' => 0.0,
            'world_rank' => 1,
            'country_rank' => 1,
            'hardest' => $mainItems[0] ?? null,
            'is_own' => true,
            'is_demo' => false,
            'tabs' => [
                'completed' => ['main' => $mainItems, 'extended' => [], 'legacy' => []],
                'verified' => ['main' => [], 'extended' => [], 'legacy' => []],
                'completed_total' => count($mainItems),
                'created' => [],
                'packs' => [],
                'lists' => [],
                'achievements' => [],
                'tag_radar' => [],
                'calculator' => [
                    'current_points' => round($pts, 2),
                    'current_rank' => 1,
                    'thresholds' => [],
                    'available_levels' => [],
                ],
            ],
        ];
    }
}
