<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Security;
use PDO;
use Throwable;

final class LevelRepository
{
    /**
     * Resolve banner metadata for a level row.
     * Supports:
     *  - Static banner only (PNG/JPG/WebP)
     *  - Separate static preview + animated URL (GIF/WebP/APNG/MP4/WebM)
     *  - Standalone animated URL in banner_url (frozen at rest, plays on hover)
     *
     * @param array<string, mixed> $row
     * @return array{
     *   has_banner: bool,
     *   static_url: string|null,
     *   animated_url: string|null,
     *   is_animated: bool,
     *   media_type: string,
     *   position: string
     * }
     */
    public static function resolveBanner(array $row): array
    {
        if (!Config::featureEnabled('level_banners_enabled')) {
            return [
                'has_banner' => false,
                'static_url' => null,
                'animated_url' => null,
                'is_animated' => false,
                'media_type' => 'none',
                'position' => 'center',
            ];
        }

        $rawStatic = isset($row['banner_url']) ? (string) $row['banner_url'] : '';
        if ($rawStatic === '') {
            $rawStatic = (string) Config::get('list.branding.default_banner_url', '');
        }
        $rawAnimated = isset($row['banner_animated_url']) ? (string) $row['banner_animated_url'] : '';

        $staticUrl = self::sanitizeBannerOrDemoUri($rawStatic);
        $animatedUrl = self::sanitizeBannerOrDemoUri($rawAnimated);
        $position = Security::sanitizeObjectPosition(isset($row['banner_position']) ? (string) $row['banner_position'] : 'center');

        // Auto-detect if banner_url itself points to an animated asset (GIF / WebM / MP4 / APNG)
        if ($animatedUrl === null && $staticUrl !== null && self::looksAnimatedUrl($staticUrl)) {
            $animatedUrl = $staticUrl;
            $staticUrl = null;
        }

        $animatedAllowed = (bool) Config::hostingLimit('enable_animated_banners', true);
        if (!$animatedAllowed) {
            if ($staticUrl === null && $animatedUrl !== null && !self::looksVideoUrl($animatedUrl)) {
                $staticUrl = $animatedUrl;
            }
            $animatedUrl = null;
        }

        $isAnimated = $animatedUrl !== null;
        $hasBanner = $staticUrl !== null || $animatedUrl !== null;
        $mediaType = 'none';
        if ($hasBanner) {
            $probe = $animatedUrl ?? $staticUrl ?? '';
            $mediaType = self::looksVideoUrl($probe) ? 'video' : 'image';
        }

        return [
            'has_banner' => $hasBanner,
            'static_url' => $staticUrl,
            'animated_url' => $animatedUrl,
            'is_animated' => $isAnimated,
            'media_type' => $mediaType,
            'position' => $position,
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{
     *   db_connected: bool,
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   has_more: bool
     * }
     */
    public function search(array $filters, int $page = 1, ?int $perPage = null, ?int $currentUserId = null): array
    {
        $defaultPerPage = (int) Config::hostingLimit('ajax_page_size', 25);
        $maxPerPage = (int) Config::hostingLimit('max_page_size', 50);
        $limit = max(1, min($maxPerPage, $perPage ?? $defaultPerPage));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [
                'db_connected' => false,
                'items' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $limit,
                'has_more' => false,
            ];
        }

        $hasBannerCols = $this->demonsHasBannerColumns($pdo);
        $bannerSelect = $hasBannerCols
            ? 'd.banner_url, d.banner_animated_url, d.banner_position'
            : 'NULL AS banner_url, NULL AS banner_animated_url, "center" AS banner_position';

        $where = ['1 = 1'];
        $params = [];

        // Tier filter (Main 1-75, Extended 76-150, Advanced 151-300, Unbounded 301+)
        $tier = strtolower(trim((string) ($filters['tier'] ?? 'all')));
        $mainLimit = ScoringService::mainLimit();
        $extLimit = ScoringService::extendedLimit();
        $advLimit = max($extLimit + 1, (int) Config::get('list.tiers.advanced_limit', 300));
        if ($tier === 'main') {
            $where[] = 'd.position <= :tier_main_max';
            $params[':tier_main_max'] = $mainLimit;
        } elseif ($tier === 'extended') {
            $where[] = 'd.position > :tier_ext_min AND d.position <= :tier_ext_max';
            $params[':tier_ext_min'] = $mainLimit;
            $params[':tier_ext_max'] = $extLimit;
        } elseif ($tier === 'advanced') {
            $where[] = 'd.position > :tier_adv_min AND d.position <= :tier_adv_max';
            $params[':tier_adv_min'] = $extLimit;
            $params[':tier_adv_max'] = $advLimit;
        } elseif ($tier === 'unbounded' || $tier === 'legacy') {
            $where[] = '(d.position > :tier_unb_min OR d.legacy = 1)';
            $params[':tier_unb_min'] = $advLimit;
        }

        // Full-text search across name, creators, publisher, verifier, level_id
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $likeQ = '%' . $q . '%';
            $where[] = '(d.name LIKE :q1 OR d.creator LIKE :q2 OR d.creator_more LIKE :q3 OR d.publisher LIKE :q4 OR d.verifier LIKE :q5 OR d.level_id LIKE :q6)';
            $params[':q1'] = $likeQ;
            $params[':q2'] = $likeQ;
            $params[':q3'] = $likeQ;
            $params[':q4'] = $likeQ;
            $params[':q5'] = $likeQ;
            $params[':q6'] = $likeQ;
        }

        // Creator filter
        $creator = trim((string) ($filters['creator'] ?? ''));
        if ($creator !== '') {
            $likeCreator = '%' . $creator . '%';
            $where[] = '(d.creator LIKE :creator1 OR d.creator_more LIKE :creator2 OR d.publisher LIKE :creator3)';
            $params[':creator1'] = $likeCreator;
            $params[':creator2'] = $likeCreator;
            $params[':creator3'] = $likeCreator;
        }

        // Verifier filter
        $verifier = trim((string) ($filters['verifier'] ?? ''));
        if ($verifier !== '') {
            $where[] = 'd.verifier LIKE :verifier';
            $params[':verifier'] = '%' . $verifier . '%';
        }

        // Rank range
        if (isset($filters['rank_min']) && is_numeric($filters['rank_min']) && (int) $filters['rank_min'] > 0) {
            $where[] = 'd.position >= :rank_min';
            $params[':rank_min'] = (int) $filters['rank_min'];
        }
        if (isset($filters['rank_max']) && is_numeric($filters['rank_max']) && (int) $filters['rank_max'] > 0) {
            $where[] = 'd.position <= :rank_max';
            $params[':rank_max'] = (int) $filters['rank_max'];
        }

        // Tags filter (level must contain ALL selected tag slugs)
        $tagSlugs = $this->parseTagSlugs($filters['tags'] ?? '');
        foreach ($tagSlugs as $idx => $slug) {
            $pKey = ':tag_' . $idx;
            $where[] = "EXISTS (
                SELECT 1 FROM demon_tags dt
                INNER JOIN tags t ON t.id = dt.tag_id
                WHERE dt.demon_id = d.id AND t.slug = {$pKey}
            )";
            $params[$pKey] = $slug;
        }

        // Favorites filter
        $favoritesOnly = !empty($filters['favorites']) && (string) $filters['favorites'] !== '0';
        if ($favoritesOnly) {
            if ($currentUserId !== null) {
                $where[] = 'EXISTS (SELECT 1 FROM user_favorites uf WHERE uf.demon_id = d.id AND uf.user_id = :fav_uid)';
                $params[':fav_uid'] = $currentUserId;
            } elseif (!empty($filters['favorite_ids']) && is_array($filters['favorite_ids'])) {
                $cleanIds = array_values(array_filter(array_map('intval', $filters['favorite_ids']), static fn (int $id): bool => $id > 0));
                if ($cleanIds === []) {
                    return [
                        'db_connected' => true,
                        'items' => [],
                        'total' => 0,
                        'page' => $page,
                        'per_page' => $limit,
                        'has_more' => false,
                    ];
                }
                $inPlaceholders = [];
                foreach (array_slice($cleanIds, 0, 200) as $idx => $favId) {
                    $pk = ':fid_' . $idx;
                    $inPlaceholders[] = $pk;
                    $params[$pk] = $favId;
                }
                $where[] = 'd.id IN (' . implode(', ', $inPlaceholders) . ')';
            } else {
                return [
                    'db_connected' => true,
                    'items' => [],
                    'total' => 0,
                    'page' => $page,
                    'per_page' => $limit,
                    'has_more' => false,
                ];
            }
        }

        // Completion status filter: All / Completed by User / Not by User / Completed by Clan / Not by Clan
        $compFilter = strtolower(trim((string) ($filters['completion_filter'] ?? 'all')));
        if (in_array($compFilter, ['user_completed', 'user_not_completed'], true)) {
            $targetUserId = $currentUserId;
            $targetUserName = trim((string) ($filters['filter_user'] ?? ''));
            if ($targetUserName !== '') {
                try {
                    $uStmt = $pdo->prepare('SELECT id FROM users WHERE username = :u1 OR display_name = :u2 LIMIT 1');
                    $uStmt->execute([':u1' => $targetUserName, ':u2' => $targetUserName]);
                    $foundUid = $uStmt->fetchColumn();
                    $targetUserId = $foundUid !== false ? (int) $foundUid : -1;
                } catch (Throwable) {
                    $targetUserId = -1;
                }
            }
            if ($targetUserId === null || $targetUserId <= 0) {
                if ($compFilter === 'user_completed') {
                    return [
                        'db_connected' => true, 'items' => [], 'total' => 0,
                        'page' => $page, 'per_page' => $limit, 'has_more' => false,
                    ];
                }
            } else {
                $cond = '(EXISTS (SELECT 1 FROM completions cf_c WHERE cf_c.demon_id = d.id AND cf_c.progress >= 100 AND cf_c.user_id = :cf_uid1) OR d.verifier_user_id = :cf_uid2)';
                $where[] = $compFilter === 'user_completed' ? $cond : 'NOT ' . $cond;
                $params[':cf_uid1'] = $targetUserId;
                $params[':cf_uid2'] = $targetUserId;
            }
        } elseif (in_array($compFilter, ['clan_completed', 'clan_not_completed'], true)) {
            $targetClanId = null;
            $targetClanQuery = trim((string) ($filters['filter_clan'] ?? ''));
            try {
                if ($targetClanQuery !== '') {
                    $cStmt = $pdo->prepare('SELECT id FROM clans WHERE tag = :c1 OR slug = :c2 OR name = :c3 LIMIT 1');
                    $cStmt->execute([':c1' => strtoupper($targetClanQuery), ':c2' => strtolower($targetClanQuery), ':c3' => $targetClanQuery]);
                    $foundCid = $cStmt->fetchColumn();
                    $targetClanId = $foundCid !== false ? (int) $foundCid : -1;
                } elseif ($currentUserId !== null) {
                    $cmStmt = $pdo->prepare("SELECT clan_id FROM clan_members WHERE user_id = :u AND status = 'active' ORDER BY is_primary DESC, joined_at ASC LIMIT 1");
                    $cmStmt->execute([':u' => $currentUserId]);
                    $foundCid = $cmStmt->fetchColumn();
                    $targetClanId = $foundCid !== false ? (int) $foundCid : -1;
                }
            } catch (Throwable) {
                $targetClanId = -1;
            }

            if ($targetClanId === null || $targetClanId <= 0) {
                if ($compFilter === 'clan_completed') {
                    return [
                        'db_connected' => true, 'items' => [], 'total' => 0,
                        'page' => $page, 'per_page' => $limit, 'has_more' => false,
                    ];
                }
            } else {
                $cond = "EXISTS (
                    SELECT 1 FROM clan_members cf_cm
                    WHERE cf_cm.clan_id = :cf_cid AND cf_cm.status = 'active'
                      AND (
                        EXISTS (SELECT 1 FROM completions cf_cc WHERE cf_cc.demon_id = d.id AND cf_cc.progress >= 100 AND cf_cc.user_id = cf_cm.user_id)
                        OR d.verifier_user_id = cf_cm.user_id
                      )
                )";
                $where[] = $compFilter === 'clan_completed' ? $cond : 'NOT ' . $cond;
                $params[':cf_cid'] = $targetClanId;
            }
        }

        // Victor count filter via correlated subquery
        $victorsExpr = '(SELECT COUNT(*) FROM completions c WHERE c.demon_id = d.id AND c.progress >= 100)';
        if (isset($filters['victors_min']) && is_numeric($filters['victors_min']) && (int) $filters['victors_min'] >= 0) {
            $where[] = $victorsExpr . ' >= :victors_min';
            $params[':victors_min'] = (int) $filters['victors_min'];
        }
        if (isset($filters['victors_max']) && is_numeric($filters['victors_max']) && (int) $filters['victors_max'] >= 0) {
            $where[] = $victorsExpr . ' <= :victors_max';
            $params[':victors_max'] = (int) $filters['victors_max'];
        }

        $whereSql = implode(' AND ', $where);

        // Sort order (strict whitelist)
        $sort = strtolower(trim((string) ($filters['sort'] ?? 'rank_asc')));
        $orderSql = match ($sort) {
            'rank_desc' => 'd.position DESC',
            'victors_desc' => 'victor_count DESC, d.position ASC',
            'enjoyment_desc' => 'enjoyment_avg DESC, d.position ASC',
            'name_asc' => 'd.name ASC, d.position ASC',
            default => 'd.position ASC',
        };

        try {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM demons d WHERE {$whereSql}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $favSelect = $currentUserId !== null
                ? 'EXISTS(SELECT 1 FROM user_favorites uf2 WHERE uf2.demon_id = d.id AND uf2.user_id = :sel_uid) AS is_favorite'
                : '0 AS is_favorite';
            $enjoySelect = '(SELECT ROUND(AVG(dr.fun), 1) FROM demon_ratings dr WHERE dr.demon_id = d.id) AS enjoyment_avg';

            $sql = "SELECT
                        d.id, d.position, d.name, d.slug, d.difficulty, d.requirement,
                        d.creator, d.creator_more, d.publisher, d.publisher_user_id,
                        d.verifier, d.verifier_user_id, d.video_url, d.thumbnail_url,
                        {$bannerSelect},
                        d.level_id, d.level_password, d.level_length, d.object_count,
                        d.gd_version, d.song, d.legacy,
                        {$victorsExpr} AS victor_count,
                        {$enjoySelect},
                        {$favSelect}
                    FROM demons d
                    WHERE {$whereSql}
                    ORDER BY {$orderSql}
                    LIMIT :lim OFFSET :off";

            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            if ($currentUserId !== null) {
                $stmt->bindValue(':sel_uid', $currentUserId, PDO::PARAM_INT);
            }
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll();
            $tagsByDemon = $this->fetchTagsForDemonIds($pdo, array_map(static fn (array $r): int => (int) $r['id'], $rows));

            $items = [];
            foreach ($rows as $row) {
                $id = (int) $row['id'];
                $items[] = $this->hydrateLevelCard($row, $tagsByDemon[$id] ?? []);
            }

            return [
                'db_connected' => true,
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'per_page' => $limit,
                'has_more' => ($offset + count($items)) < $total,
            ];
        } catch (Throwable) {
            return [
                'db_connected' => false,
                'items' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $limit,
                'has_more' => false,
            ];
        }
    }

    /**
     * Load complete Level Detail Page payload for `/demons/:rank`.
     *
     * @return array<string, mixed>|null
     */
    public function findByRank(int $rank, ?int $currentUserId = null): ?array
    {
        if ($rank <= 0) {
            return null;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        $hasBannerCols = $this->demonsHasBannerColumns($pdo);
        $bannerSelect = $hasBannerCols
            ? 'd.banner_url, d.banner_animated_url, d.banner_position'
            : 'NULL AS banner_url, NULL AS banner_animated_url, "center" AS banner_position';

        try {
            $stmt = $pdo->prepare(
                "SELECT d.id, d.position, d.name, d.slug, d.difficulty, d.requirement,
                        d.creator, d.creator_more, d.publisher, d.publisher_user_id,
                        d.verifier, d.verifier_user_id, d.video_url, d.thumbnail_url,
                        {$bannerSelect},
                        d.level_id, d.level_password, d.level_length, d.object_count,
                        d.gd_version, d.song, d.description, d.legacy,
                        (SELECT COUNT(*) FROM completions c WHERE c.demon_id = d.id AND c.progress >= 100) AS victor_count
                 FROM demons d
                 WHERE d.position = :rank
                 LIMIT 1"
            );
            $stmt->execute([':rank' => $rank]);
            $row = $stmt->fetch();
            if (!is_array($row)) {
                return null;
            }

            $demonId = (int) $row['id'];
            $tagsMap = $this->fetchTagsForDemonIds($pdo, [$demonId]);
            $level = $this->hydrateLevelCard($row, $tagsMap[$demonId] ?? []);
            $level['description'] = (string) ($row['description'] ?? '');
            $level['youtube_id'] = Security::extractYouTubeId((string) ($row['video_url'] ?? ''));

            // Favorite state
            $level['is_favorite'] = false;
            if ($currentUserId !== null) {
                $fStmt = $pdo->prepare('SELECT 1 FROM user_favorites WHERE user_id = :u AND demon_id = :d LIMIT 1');
                $fStmt->execute([':u' => $currentUserId, ':d' => $demonId]);
                $level['is_favorite'] = (bool) $fStmt->fetchColumn();
            }

            // Adjacent ranks
            $prevStmt = $pdo->prepare('SELECT MAX(position) FROM demons WHERE position < :r');
            $prevStmt->execute([':r' => $rank]);
            $prevVal = $prevStmt->fetchColumn();
            $nextStmt = $pdo->prepare('SELECT MIN(position) FROM demons WHERE position > :r');
            $nextStmt->execute([':r' => $rank]);
            $nextVal = $nextStmt->fetchColumn();
            $level['prev_rank'] = $prevVal !== false && $prevVal !== null ? (int) $prevVal : null;
            $level['next_rank'] = $nextVal !== false && $nextVal !== null ? (int) $nextVal : null;

            // Position History
            $histStmt = $pdo->prepare(
                'SELECT id, old_position, new_position, action, note, created_at
                 FROM position_history
                 WHERE demon_id = :id
                 ORDER BY created_at ASC, id ASC'
            );
            $histStmt->execute([':id' => $demonId]);
            $level['position_history'] = $histStmt->fetchAll();

            // Community Rating (victors-only voting check)
            $level['community_rating'] = $this->fetchCommunityRating($pdo, $demonId, $row, $currentUserId);

            // Similar Levels (ordered by shared tags count)
            $level['similar_levels'] = $this->fetchSimilarLevels($pdo, $demonId, $hasBannerCols);

            // Approved Records with user clan tag
            $recStmt = $pdo->prepare(
                "SELECT c.id, c.user_id, c.player_name, c.video_url, c.progress,
                        c.refresh_rate, c.platform, c.is_verifier_record, c.created_at,
                        u.username, u.display_name, u.country_code,
                        (SELECT cl.tag FROM clan_members cm
                         INNER JOIN clans cl ON cl.id = cm.clan_id
                         WHERE cm.user_id = c.user_id AND cm.status = 'active'
                         ORDER BY cm.is_primary DESC, cm.joined_at ASC
                         LIMIT 1) AS clan_tag,
                        (SELECT cl.slug FROM clan_members cm
                         INNER JOIN clans cl ON cl.id = cm.clan_id
                         WHERE cm.user_id = c.user_id AND cm.status = 'active'
                         ORDER BY cm.is_primary DESC, cm.joined_at ASC
                         LIMIT 1) AS clan_slug
                 FROM completions c
                 LEFT JOIN users u ON u.id = c.user_id
                 WHERE c.demon_id = :id
                 ORDER BY (c.progress >= 100) DESC, c.is_verifier_record DESC, c.progress DESC, c.created_at ASC"
            );
            $recStmt->execute([':id' => $demonId]);
            $level['records'] = $recStmt->fetchAll();

            return $level;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return list<array{id: int, category: string, slug: string, name: string, color: string}>
     */
    public function listAllTags(): array
    {
        $cache = new FileCache();
        $cached = $cache->get('all_active_tags', null);
        if (is_array($cached)) {
            return $cached;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return DemoLevelProvider::defaultTags();
        }

        try {
            $rows = $pdo->query(
                'SELECT id, category, slug, name, color
                 FROM tags
                 WHERE is_active = 1
                 ORDER BY FIELD(category, "version", "length", "gameplay", "mode", "other"), sort_order ASC, name ASC'
            )->fetchAll();

            $cache->set('all_active_tags', $rows, 300);
            return $rows;
        } catch (Throwable) {
            return DemoLevelProvider::defaultTags();
        }
    }

    public function toggleFavorite(int $userId, int $demonId): bool
    {
        $pdo = Database::connection();
        $check = $pdo->prepare('SELECT 1 FROM user_favorites WHERE user_id = :u AND demon_id = :d LIMIT 1');
        $check->execute([':u' => $userId, ':d' => $demonId]);
        if ($check->fetchColumn()) {
            $del = $pdo->prepare('DELETE FROM user_favorites WHERE user_id = :u AND demon_id = :d');
            $del->execute([':u' => $userId, ':d' => $demonId]);
            return false;
        }

        $ins = $pdo->prepare('INSERT IGNORE INTO user_favorites (user_id, demon_id) VALUES (:u, :d)');
        $ins->execute([':u' => $userId, ':d' => $demonId]);
        return true;
    }

    /**
     * Submit or update a victor-only community rating (1..10).
     *
     * @return array{ok: bool, error?: string, community_rating?: array<string, mixed>}
     */
    public function submitRating(int $rank, int $userId, int $gameplay, int $decoration, int $fun): array
    {
        if (!Config::featureEnabled('community_ratings_enabled')) {
            return ['ok' => false, 'error' => 'Community ratings are disabled.'];
        }

        foreach ([$gameplay, $decoration, $fun] as $score) {
            if ($score < 1 || $score > 10) {
                return ['ok' => false, 'error' => 'Scores must be between 1 and 10.'];
            }
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => 'Database is not connected.'];
        }

        $stmt = $pdo->prepare('SELECT id, verifier_user_id FROM demons WHERE position = :rank LIMIT 1');
        $stmt->execute([':rank' => $rank]);
        $demon = $stmt->fetch();
        if (!is_array($demon)) {
            return ['ok' => false, 'error' => 'Level not found.'];
        }

        $demonId = (int) $demon['id'];
        if (!$this->isUserVictor($pdo, $demonId, $demon, $userId)) {
            return ['ok' => false, 'error' => __('level.victors_only')];
        }

        $upsert = $pdo->prepare(
            'INSERT INTO demon_ratings (demon_id, user_id, gameplay, decoration, fun)
             VALUES (:d, :u, :g, :dec, :f)
             ON DUPLICATE KEY UPDATE
                gameplay = VALUES(gameplay),
                decoration = VALUES(decoration),
                fun = VALUES(fun)'
        );
        $upsert->execute([
            ':d' => $demonId,
            ':u' => $userId,
            ':g' => $gameplay,
            ':dec' => $decoration,
            ':f' => $fun,
        ]);

        return [
            'ok' => true,
            'community_rating' => $this->fetchCommunityRating($pdo, $demonId, $demon, $userId),
        ];
    }

    /**
     * Reconstruct ranking as of YYYY-MM-DD using demons + position_history.
     *
     * @return list<array<string, mixed>>
     */
    public function timeMachineSnapshot(string $date): array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return [];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }

        $cutoff = $date . ' 23:59:59';
        try {
            $demons = $pdo->prepare(
                'SELECT id, position, name, publisher, verifier, requirement, created_at
                 FROM demons
                 WHERE created_at <= :cutoff
                 ORDER BY position ASC'
            );
            $demons->execute([':cutoff' => $cutoff]);
            $rows = $demons->fetchAll();

            $histStmt = $pdo->prepare(
                'SELECT demon_id, old_position, new_position, action
                 FROM position_history
                 WHERE created_at > :cutoff
                 ORDER BY created_at DESC, id DESC'
            );
            $histStmt->execute([':cutoff' => $cutoff]);
            $futureMoves = $histStmt->fetchAll();

            $posById = [];
            $metaById = [];
            foreach ($rows as $r) {
                $id = (int) $r['id'];
                $posById[$id] = (int) $r['position'];
                $metaById[$id] = $r;
            }

            foreach ($futureMoves as $move) {
                $id = (int) $move['demon_id'];
                if (!isset($posById[$id])) {
                    continue;
                }
                if ($move['action'] === 'added' && $move['old_position'] === null) {
                    unset($posById[$id]);
                } elseif ($move['old_position'] !== null) {
                    $posById[$id] = (int) $move['old_position'];
                }
            }

            asort($posById, SORT_NUMERIC);
            $snapshot = [];
            $rank = 1;
            foreach ($posById as $id => $oldPos) {
                $m = $metaById[$id];
                $snapshot[] = [
                    'rank' => $rank,
                    'recorded_rank' => $oldPos,
                    'name' => (string) $m['name'],
                    'publisher' => (string) $m['publisher'],
                    'verifier' => (string) ($m['verifier'] ?? ''),
                    'current_rank' => (int) $m['position'],
                    'score_full' => ScoringService::fullScore($rank),
                ];
                $rank++;
            }

            return $snapshot;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * All YYYY-MM-DD dates that contain recorded additions/position changes (for Time Machine calendar).
     *
     * @return list<string>
     */
    public function activeChangelogDates(bool $isDemo = false): array
    {
        if ($isDemo) {
            return [
                date('Y-m-d'),
                date('Y-m-d', strtotime('-5 days')),
                date('Y-m-d', strtotime('-12 days')),
                date('Y-m-d', strtotime('-24 days')),
            ];
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }
        try {
            $dates = $pdo->query('SELECT DISTINCT DATE(created_at) AS d FROM position_history ORDER BY d DESC LIMIT 1000')->fetchAll(\PDO::FETCH_COLUMN);
            return array_values(array_filter(array_map('strval', $dates)));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Live aggregate counts for the True DemonList landing home page.
     *
     * @return array{users: int, records: int, levels: int}
     */
    public function homeStats(): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['users' => 0, 'records' => 0, 'levels' => 0];
        }
        try {
            $users = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_banned = 0')->fetchColumn();
            $records = (int) $pdo->query('SELECT COUNT(*) FROM completions')->fetchColumn();
            $levels = (int) $pdo->query('SELECT COUNT(*) FROM demons')->fetchColumn();
            return ['users' => $users, 'records' => $records, 'levels' => $levels];
        } catch (Throwable) {
            return ['users' => 0, 'records' => 0, 'levels' => 0];
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param list<array<string, mixed>> $tags
     * @return array<string, mixed>
     */
    private function hydrateLevelCard(array $row, array $tags): array
    {
        $position = (int) $row['position'];
        $requirement = max(1, min(100, (int) ($row['requirement'] ?? 100)));
        $videoUrl = (string) ($row['video_url'] ?? '');
        $ytId = Security::extractYouTubeId($videoUrl);
        $thumb = Security::sanitizeMediaUrl(isset($row['thumbnail_url']) ? (string) $row['thumbnail_url'] : null);
        if ($thumb === null && $ytId !== null) {
            $thumb = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
        }

        return [
            'id' => (int) $row['id'],
            'position' => $position,
            'name' => (string) $row['name'],
            'slug' => (string) ($row['slug'] ?? Security::slugify((string) $row['name'])),
            'tier' => ScoringService::tierForRank($position),
            'difficulty' => (string) ($row['difficulty'] ?? 'Extreme Demon'),
            'requirement' => $requirement,
            'creators' => self::parseCreators($row),
            'publisher' => (string) ($row['publisher'] ?? ''),
            'publisher_user_id' => isset($row['publisher_user_id']) ? (int) $row['publisher_user_id'] : null,
            'verifier' => (string) ($row['verifier'] ?? ''),
            'verifier_user_id' => isset($row['verifier_user_id']) ? (int) $row['verifier_user_id'] : null,
            'video_url' => $videoUrl,
            'thumbnail_url' => $thumb,
            'banner' => self::resolveBanner($row),
            'level_id' => (string) ($row['level_id'] ?? ''),
            'level_password' => (string) ($row['level_password'] ?? ''),
            'level_length' => (string) ($row['level_length'] ?? ''),
            'object_count' => isset($row['object_count']) && $row['object_count'] !== null ? (int) $row['object_count'] : null,
            'gd_version' => (string) ($row['gd_version'] ?? ''),
            'song' => (string) ($row['song'] ?? ''),
            'song_id' => (string) ($row['song_id'] ?? ''),
            'victor_count' => (int) ($row['victor_count'] ?? 0),
            'enjoyment_avg' => isset($row['enjoyment_avg']) && $row['enjoyment_avg'] !== null ? round((float) $row['enjoyment_avg'], 1) : null,
            'score_full' => ScoringService::fullScore($position),
            'score_list_percent' => ScoringService::listPercentScore($position),
            'is_favorite' => !empty($row['is_favorite']),
            'tags' => $tags,
            'url' => Config::url('demons/' . $position),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return list<string>
     */
    public static function parseCreators(array $row): array
    {
        $rawParts = [];
        foreach (['creator', 'creator_more'] as $field) {
            if (!empty($row[$field])) {
                $rawParts[] = (string) $row[$field];
            }
        }
        $joined = implode(',', $rawParts);
        if (trim($joined) === '' && !empty($row['publisher'])) {
            return [trim((string) $row['publisher'])];
        }

        $names = preg_split('/[,;\n]+/', $joined) ?: [];
        $unique = [];
        $seen = [];
        foreach ($names as $name) {
            $clean = trim($name);
            if ($clean === '') {
                continue;
            }
            $low = mb_strtolower($clean, 'UTF-8');
            if (!isset($seen[$low])) {
                $seen[$low] = true;
                $unique[] = $clean;
            }
        }
        return $unique;
    }

    /**
     * @param list<int> $demonIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function fetchTagsForDemonIds(PDO $pdo, array $demonIds): array
    {
        if ($demonIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($demonIds), '?'));
        $stmt = $pdo->prepare(
            "SELECT dt.demon_id, t.slug, t.name, t.category, t.color
             FROM demon_tags dt
             INNER JOIN tags t ON t.id = dt.tag_id
             WHERE dt.demon_id IN ({$placeholders}) AND t.is_active = 1
             ORDER BY t.sort_order ASC, t.name ASC"
        );
        $stmt->execute($demonIds);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $dId = (int) $row['demon_id'];
            $map[$dId][] = [
                'slug' => (string) $row['slug'],
                'name' => (string) $row['name'],
                'category' => (string) $row['category'],
                'color' => (string) $row['color'],
            ];
        }
        return $map;
    }

    /**
     * @param array<string, mixed> $demonRow
     * @return array<string, mixed>
     */
    private function fetchCommunityRating(PDO $pdo, int $demonId, array $demonRow, ?int $currentUserId): array
    {
        $agg = $pdo->prepare(
            'SELECT COUNT(*) AS votes_count,
                    ROUND(AVG(gameplay), 2) AS avg_gameplay,
                    ROUND(AVG(decoration), 2) AS avg_decoration,
                    ROUND(AVG(fun), 2) AS avg_fun
             FROM demon_ratings
             WHERE demon_id = :id'
        );
        $agg->execute([':id' => $demonId]);
        $stats = $agg->fetch() ?: [];

        $votes = (int) ($stats['votes_count'] ?? 0);
        $g = $votes > 0 ? (float) $stats['avg_gameplay'] : 0.0;
        $d = $votes > 0 ? (float) $stats['avg_decoration'] : 0.0;
        $f = $votes > 0 ? (float) $stats['avg_fun'] : 0.0;

        $canVote = false;
        $userVote = null;
        if ($currentUserId !== null) {
            $canVote = $this->isUserVictor($pdo, $demonId, $demonRow, $currentUserId);
            $uStmt = $pdo->prepare(
                'SELECT gameplay, decoration, fun FROM demon_ratings WHERE demon_id = :d AND user_id = :u LIMIT 1'
            );
            $uStmt->execute([':d' => $demonId, ':u' => $currentUserId]);
            $uRow = $uStmt->fetch();
            if (is_array($uRow)) {
                $userVote = [
                    'gameplay' => (int) $uRow['gameplay'],
                    'decoration' => (int) $uRow['decoration'],
                    'fun' => (int) $uRow['fun'],
                ];
            }
        }

        return [
            'votes_count' => $votes,
            'avg_gameplay' => $g,
            'avg_decoration' => $d,
            'avg_fun' => $f,
            'avg_overall' => $votes > 0 ? round(($g + $d + $f) / 3.0, 2) : 0.0,
            'can_vote' => $canVote,
            'user_vote' => $userVote,
        ];
    }

    /**
     * Strict 100% victor verification: approved 100% completion OR verified_by user match.
     *
     * @param array<string, mixed> $demonRow
     */
    private function isUserVictor(PDO $pdo, int $demonId, array $demonRow, int $userId): bool
    {
        if (isset($demonRow['verifier_user_id']) && (int) $demonRow['verifier_user_id'] === $userId) {
            return true;
        }

        $stmt = $pdo->prepare(
            'SELECT 1 FROM completions WHERE demon_id = :d AND user_id = :u AND progress >= 100 LIMIT 1'
        );
        $stmt->execute([':d' => $demonId, ':u' => $userId]);
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchSimilarLevels(PDO $pdo, int $demonId, bool $hasBannerCols): array
    {
        $bannerSelect = $hasBannerCols
            ? 'd.banner_url, d.banner_animated_url, d.banner_position'
            : 'NULL AS banner_url, NULL AS banner_animated_url, "center" AS banner_position';

        $stmt = $pdo->prepare(
            "SELECT d.id, d.position, d.name, d.publisher, d.verifier, {$bannerSelect},
                    COUNT(dt2.tag_id) AS shared_tags
             FROM demon_tags dt1
             INNER JOIN demon_tags dt2 ON dt1.tag_id = dt2.tag_id AND dt2.demon_id <> dt1.demon_id
             INNER JOIN demons d ON d.id = dt2.demon_id
             WHERE dt1.demon_id = :id
             GROUP BY d.id
             ORDER BY shared_tags DESC, d.position ASC
             LIMIT 6"
        );
        $stmt->execute([':id' => $demonId]);
        $rows = $stmt->fetchAll();

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => (int) $r['id'],
                'position' => (int) $r['position'],
                'name' => (string) $r['name'],
                'publisher' => (string) ($r['publisher'] ?? ''),
                'shared_tags' => (int) $r['shared_tags'],
                'banner' => self::resolveBanner($r),
                'url' => Config::url('demons/' . (int) $r['position']),
            ];
        }
        return $out;
    }

    private function demonsHasBannerColumns(PDO $pdo): bool
    {
        static $cached = null;
        if (is_bool($cached)) {
            return $cached;
        }
        try {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'demons' AND column_name = 'banner_url'"
            );
            $stmt->execute();
            $cached = (int) $stmt->fetchColumn() > 0;
            return $cached;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    private function parseTagSlugs(mixed $raw): array
    {
        $list = is_array($raw) ? $raw : explode(',', (string) $raw);
        $clean = [];
        foreach ($list as $item) {
            $slug = strtolower(trim((string) $item));
            if ($slug !== '' && preg_match('/^[a-z0-9\-]{1,64}$/', $slug) === 1) {
                $clean[] = $slug;
            }
        }
        return array_values(array_unique(array_slice($clean, 0, 12)));
    }

    private static function sanitizeBannerOrDemoUri(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }
        $trimmed = trim($url);
        // Allow trusted internal SVG demo banners generated by DemoLevelProvider
        if (str_starts_with($trimmed, 'data:image/svg+xml;charset=UTF-8,')) {
            return $trimmed;
        }
        return Security::sanitizeMediaUrl($trimmed);
    }

    private static function looksAnimatedUrl(string $url): bool
    {
        if (str_starts_with($url, 'data:image/svg+xml;charset=UTF-8,')) {
            return str_contains(rawurldecode($url), '<animate');
        }
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: $url));
        return (bool) preg_match('/\.(gif|apng|mp4|webm)$/', $path);
    }

    private static function looksVideoUrl(string $url): bool
    {
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?: $url));
        return (bool) preg_match('/\.(mp4|webm)$/', $path);
    }
}
