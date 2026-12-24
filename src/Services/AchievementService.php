<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Custom / Manual Achievements Service (showcase, granting with In-App + Discord DM notify, active badge).
 */
final class AchievementService
{
    /**
     * @return array{db_connected: bool, items: list<array<string, mixed>>, total_players: int}
     */
    public function catalog(?int $viewerUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => [], 'total_players' => 0];
        }

        try {
            $totalPlayers = max(1, (int) $pdo->query('SELECT COUNT(*) FROM users WHERE is_banned = 0')->fetchColumn());
            $activeAchId = null;
            $ownedIds = [];

            if ($viewerUserId !== null) {
                $aStmt = $pdo->prepare('SELECT active_achievement_id FROM users WHERE id = :u LIMIT 1');
                $aStmt->execute([':u' => $viewerUserId]);
                $val = $aStmt->fetchColumn();
                $activeAchId = $val !== false && $val !== null ? (int) $val : null;

                $oStmt = $pdo->prepare('SELECT achievement_id FROM user_achievements WHERE user_id = :u');
                $oStmt->execute([':u' => $viewerUserId]);
                foreach ($oStmt->fetchAll() as $r) {
                    $ownedIds[(int) $r['achievement_id']] = true;
                }
            }

            $rows = $pdo->query(
                'SELECT a.id, a.slug, a.name, a.description, a.image_url, a.color, a.created_at,
                        (SELECT COUNT(*) FROM user_achievements ua WHERE ua.achievement_id = a.id) AS holders_count
                 FROM achievements a
                 WHERE a.is_active = 1
                 ORDER BY holders_count DESC, a.name ASC'
            )->fetchAll();

            foreach ($rows as &$r) {
                $id = (int) $r['id'];
                $holders = (int) ($r['holders_count'] ?? 0);
                $r['rarity_percent'] = round(($holders / $totalPlayers) * 100, 1);
                $r['is_owned'] = !empty($ownedIds[$id]);
                $r['is_active_badge'] = ($activeAchId !== null && $activeAchId === $id);
                $r['image_resolved'] = Security::sanitizeMediaUrl(isset($r['image_url']) ? (string) $r['image_url'] : null);
            }
            unset($r);

            return ['db_connected' => true, 'items' => $rows, 'total_players' => $totalPlayers];
        } catch (Throwable) {
            return ['db_connected' => false, 'items' => [], 'total_players' => 0];
        }
    }

    /**
     * Grant an achievement to a user (used by Admin panel in Phase 5 & bot tools) and notify them.
     *
     * @return array{ok: bool, error?: string}
     */
    public function grantToUser(int $achievementId, int $userId, ?int $grantedByUserId = null, string $note = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $aStmt = $pdo->prepare('SELECT id, name FROM achievements WHERE id = :id AND is_active = 1 LIMIT 1');
        $aStmt->execute([':id' => $achievementId]);
        $ach = $aStmt->fetch();
        if (!is_array($ach)) {
            return ['ok' => false, 'error' => 'Achievement not found.'];
        }

        $ins = $pdo->prepare(
            'INSERT IGNORE INTO user_achievements (user_id, achievement_id, granted_by_user_id, grant_note)
             VALUES (:u, :a, :by, :note)'
        );
        $ins->execute([
            ':u' => $userId,
            ':a' => $achievementId,
            ':by' => $grantedByUserId,
            ':note' => trim($note) !== '' ? mb_substr(trim($note), 0, 255, 'UTF-8') : null,
        ]);

        if ($ins->rowCount() > 0) {
            NotificationService::notify(
                $userId,
                'achievement',
                __('achievements.notif_unlocked_title', ['name' => (string) $ach['name']]),
                __('achievements.notif_unlocked_body'),
                'players/' . $userId . '#tab-achievements'
            );
        }

        return ['ok' => true];
    }

    /**
     * Automatically evaluate & grant built-in milestone achievements for a player.
     *
     * @return int Number of newly unlocked achievements
     */
    public function evaluateAutoAchievements(int $userId): int
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $userId <= 0) {
            return 0;
        }

        try {
            $achBySlug = [];
            foreach ($pdo->query('SELECT id, slug FROM achievements WHERE is_active = 1')->fetchAll() as $a) {
                $achBySlug[(string) $a['slug']] = (int) $a['id'];
            }
            if ($achBySlug === []) {
                return 0;
            }

            $uStmt = $pdo->prepare('SELECT username, display_name, gd_username FROM users WHERE id = :u LIMIT 1');
            $uStmt->execute([':u' => $userId]);
            $uRow = $uStmt->fetch();
            if (!is_array($uRow)) {
                return 0;
            }

            // Completed 100% + verified demons
            $cStmt = $pdo->prepare('SELECT DISTINCT c.demon_id, d.position FROM completions c INNER JOIN demons d ON d.id = c.demon_id WHERE c.user_id = :u AND c.progress >= 100');
            $cStmt->execute([':u' => $userId]);
            $beaten = [];
            foreach ($cStmt->fetchAll() as $r) {
                $beaten[(int) $r['demon_id']] = (int) $r['position'];
            }

            $vStmt = $pdo->prepare('SELECT id, position FROM demons WHERE verifier_user_id = :u');
            $vStmt->execute([':u' => $userId]);
            $verifiedCount = 0;
            foreach ($vStmt->fetchAll() as $v) {
                $verifiedCount++;
                $beaten[(int) $v['id']] = (int) $v['position'];
            }

            $totalBeaten = count($beaten);
            $hardestPos = $beaten !== [] ? min($beaten) : null;

            // Created levels count
            $pubStmt = $pdo->prepare('SELECT COUNT(*) FROM demons WHERE publisher_user_id = :u');
            $pubStmt->execute([':u' => $userId]);
            $createdCount = (int) $pubStmt->fetchColumn();

            // Clan membership
            $clStmt = $pdo->prepare("SELECT COUNT(*) FROM clan_members WHERE user_id = :u AND status = 'active'");
            $clStmt->execute([':u' => $userId]);
            $inClan = (int) $clStmt->fetchColumn() > 0;

            // Roulette 100%
            $roulette100 = false;
            try {
                $rStmt = $pdo->prepare('SELECT MAX(score_reached) FROM roulette_runs WHERE user_id = :u');
                $rStmt->execute([':u' => $userId]);
                $roulette100 = (int) $rStmt->fetchColumn() >= 100;
            } catch (Throwable) {
            }

            // Tag counts across beaten levels
            $tagCounts = [];
            if ($beaten !== []) {
                $inPh = implode(',', array_fill(0, count($beaten), '?'));
                $tStmt = $pdo->prepare(
                    "SELECT t.slug, COUNT(*) AS cnt FROM demon_tags dt INNER JOIN tags t ON t.id = dt.tag_id WHERE dt.demon_id IN ({$inPh}) GROUP BY t.slug"
                );
                $tStmt->execute(array_keys($beaten));
                foreach ($tStmt->fetchAll() as $tr) {
                    $tagCounts[(string) $tr['slug']] = (int) $tr['cnt'];
                }
            }

            // Approved packs completed
            $packsDone = 0;
            foreach ((new StatsService())->approvedPacks($userId) as $pk) {
                if (!empty($pk['is_completed'])) {
                    $packsDone++;
                }
            }

            $earnedSlugs = [];
            if ($totalBeaten >= 1) $earnedSlugs[] = 'first-blood';
            if ($totalBeaten >= 5) $earnedSlugs[] = 'demon-hunter';
            if ($totalBeaten >= 15) $earnedSlugs[] = 'extreme-grinder';
            if ($totalBeaten >= 30) $earnedSlugs[] = 'list-veteran';
            if ($totalBeaten >= 50) $earnedSlugs[] = 'centurion';

            if ($hardestPos !== null && $hardestPos <= 150) $earnedSlugs[] = 'extended-conqueror';
            if ($hardestPos !== null && $hardestPos <= 75) $earnedSlugs[] = 'main-list-member';
            if ($hardestPos !== null && $hardestPos <= 25) $earnedSlugs[] = 'top-25-contender';
            if ($hardestPos !== null && $hardestPos <= 10) $earnedSlugs[] = 'top-10-legend';
            if ($hardestPos !== null && $hardestPos <= 3) $earnedSlugs[] = 'top-3-titan';
            if ($hardestPos !== null && $hardestPos === 1) $earnedSlugs[] = 'list-legend';

            if ($verifiedCount >= 1) $earnedSlugs[] = 'first-verification';
            if ($verifiedCount >= 3) $earnedSlugs[] = 'master-verifier';
            if ($createdCount >= 1) $earnedSlugs[] = 'list-creator';
            if ($createdCount >= 3) $earnedSlugs[] = 'community-architect';

            if (($tagCounts['wave'] ?? 0) >= 5) $earnedSlugs[] = 'wave-demon';
            if (($tagCounts['ship'] ?? 0) >= 5) $earnedSlugs[] = 'ship-ace';
            if (($tagCounts['memory'] ?? 0) >= 3) $earnedSlugs[] = 'memory-savant';
            if ((($tagCounts['xl'] ?? 0) + ($tagCounts['xxl'] ?? 0) + ($tagCounts['xxl-plus'] ?? 0)) >= 5) $earnedSlugs[] = 'endurance-runner';
            if (($tagCounts['timings'] ?? 0) >= 5) $earnedSlugs[] = 'timing-specialist';

            if ($packsDone >= 1) $earnedSlugs[] = 'pack-starter';
            if ($packsDone >= 5) $earnedSlugs[] = 'pack-master';
            if ($inClan) $earnedSlugs[] = 'clan-pioneer';
            if ($roulette100) $earnedSlugs[] = 'roulette-champion';

            $unlocked = 0;
            foreach ($earnedSlugs as $slug) {
                if (isset($achBySlug[$slug])) {
                    $res = $this->grantToUser($achBySlug[$slug], $userId, null, 'Auto-unlocked');
                    if (!empty($res['ok'])) {
                        $unlocked++;
                    }
                }
            }
            return $unlocked;
        } catch (Throwable) {
            return 0;
        }
    }
}
