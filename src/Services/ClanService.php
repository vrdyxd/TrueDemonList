<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Unlimited Clans Service:
 * - No member cap per clan, no clan-count cap per player.
 * - Supports open joining, applications (approved by owner/officer), and invites by username.
 * - Players choose one active clan as their primary [TAG] displayed everywhere next to their nick.
 */
final class ClanService
{
    /**
     * @return array{db_connected: bool, items: list<array<string, mixed>>, user_invites: list<array<string, mixed>>}
     */
    public function directory(string $query = '', ?int $viewerUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => [], 'user_invites' => []];
        }

        try {
            $params = [];
            $where = '1 = 1';
            $q = trim($query);
            if ($q !== '') {
                $likeQ = '%' . $q . '%';
                $where = '(c.name LIKE :q1 OR c.tag LIKE :q2 OR c.description LIKE :q3)';
                $params[':q1'] = $likeQ;
                $params[':q2'] = $likeQ;
                $params[':q3'] = $likeQ;
            }

            $stmt = $pdo->prepare(
                "SELECT c.id, c.name, c.tag, c.slug, c.description, c.avatar_url, c.accent_color,
                        c.owner_user_id, c.join_policy, c.is_verified, c.created_at,
                        u.username AS owner_username, u.display_name AS owner_display_name,
                        (SELECT COUNT(*) FROM clan_members cm WHERE cm.clan_id = c.id AND cm.status = 'active') AS member_count,
                        (SELECT COALESCE(SUM(u2.points), 0)
                         FROM clan_members cm2
                         INNER JOIN users u2 ON u2.id = cm2.user_id AND u2.is_banned = 0
                         WHERE cm2.clan_id = c.id AND cm2.status = 'active') AS total_points
                 FROM clans c
                 INNER JOIN users u ON u.id = c.owner_user_id
                 WHERE {$where}
                 ORDER BY total_points DESC, member_count DESC, c.created_at ASC"
            );
            $stmt->execute($params);
            $items = $stmt->fetchAll();

            foreach ($items as $idx => &$row) {
                $row['rank'] = $idx + 1;
                $row['total_points'] = round((float) ($row['total_points'] ?? 0), 2);
                $row['avatar_resolved'] = Security::sanitizeExternalUrl((string) ($row['avatar_url'] ?? ''))
                    ?? Security::monogramAvatarDataUri((string) $row['tag']);
                $row['url'] = Config::url('clans/' . rawurlencode((string) $row['slug']));
            }
            unset($row);

            $invites = [];
            if ($viewerUserId !== null) {
                $invStmt = $pdo->prepare(
                    "SELECT cm.id, cm.clan_id, c.name, c.tag, c.slug, cm.created_at
                     FROM clan_members cm
                     INNER JOIN clans c ON c.id = cm.clan_id
                     WHERE cm.user_id = :u AND cm.status = 'pending_invite'
                     ORDER BY cm.created_at DESC"
                );
                $invStmt->execute([':u' => $viewerUserId]);
                $invites = $invStmt->fetchAll();
            }

            return ['db_connected' => true, 'items' => $items, 'user_invites' => $invites];
        } catch (Throwable) {
            return ['db_connected' => false, 'items' => [], 'user_invites' => []];
        }
    }

    /**
     * Load all active clans, pending invites, and pending applications for a specific user (/my-clans).
     *
     * @return array{db_connected: bool, clans: list<array<string, mixed>>, invites: list<array<string, mixed>>, applications: list<array<string, mixed>>}
     */
    public function userClans(int $userId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'clans' => [], 'invites' => [], 'applications' => []];
        }

        try {
            $stmt = $pdo->prepare(
                "SELECT c.id, c.name, c.tag, c.slug, c.description, c.avatar_url, c.accent_color,
                        c.join_policy, c.is_verified, cm.role, cm.is_primary, cm.joined_at,
                        (SELECT COUNT(*) FROM clan_members cm2 WHERE cm2.clan_id = c.id AND cm2.status = 'active') AS member_count,
                        (SELECT COALESCE(SUM(u2.points), 0)
                         FROM clan_members cm3
                         INNER JOIN users u2 ON u2.id = cm3.user_id AND u2.is_banned = 0
                         WHERE cm3.clan_id = c.id AND cm3.status = 'active') AS total_points
                 FROM clan_members cm
                 INNER JOIN clans c ON c.id = cm.clan_id
                 WHERE cm.user_id = :u AND cm.status = 'active'
                 ORDER BY cm.is_primary DESC, cm.joined_at ASC"
            );
            $stmt->execute([':u' => $userId]);
            $clans = $stmt->fetchAll();
            foreach ($clans as &$row) {
                $row['total_points'] = round((float) ($row['total_points'] ?? 0), 2);
                $row['avatar_resolved'] = Security::sanitizeExternalUrl((string) ($row['avatar_url'] ?? ''))
                    ?? Security::monogramAvatarDataUri((string) $row['tag']);
                $row['url'] = Config::url('clans/' . rawurlencode((string) $row['slug']));
            }
            unset($row);

            $invStmt = $pdo->prepare(
                "SELECT cm.id, cm.clan_id, c.name, c.tag, c.slug, cm.created_at
                 FROM clan_members cm
                 INNER JOIN clans c ON c.id = cm.clan_id
                 WHERE cm.user_id = :u AND cm.status = 'pending_invite'
                 ORDER BY cm.created_at DESC"
            );
            $invStmt->execute([':u' => $userId]);
            $invites = $invStmt->fetchAll();

            $appStmt = $pdo->prepare(
                "SELECT cm.id, cm.clan_id, c.name, c.tag, c.slug, cm.created_at
                 FROM clan_members cm
                 INNER JOIN clans c ON c.id = cm.clan_id
                 WHERE cm.user_id = :u AND cm.status = 'pending_application'
                 ORDER BY cm.created_at DESC"
            );
            $appStmt->execute([':u' => $userId]);
            $applications = $appStmt->fetchAll();

            return ['db_connected' => true, 'clans' => $clans, 'invites' => $invites, 'applications' => $applications];
        } catch (Throwable) {
            return ['db_connected' => false, 'clans' => [], 'invites' => [], 'applications' => []];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug, ?int $viewerUserId = null): ?array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        try {
            $stmt = $pdo->prepare(
                'SELECT c.*, u.username AS owner_username, u.display_name AS owner_display_name
                 FROM clans c
                 INNER JOIN users u ON u.id = c.owner_user_id
                 WHERE c.slug = :slug
                 LIMIT 1'
            );
            $stmt->execute([':slug' => $slug]);
            $clan = $stmt->fetch();
            if (!is_array($clan)) {
                return null;
            }

            $clanId = (int) $clan['id'];
            $clan['avatar_resolved'] = Security::sanitizeExternalUrl((string) ($clan['avatar_url'] ?? ''))
                ?? Security::monogramAvatarDataUri((string) $clan['tag']);
            $clan['banner'] = LevelRepository::resolveBanner($clan);

            // 30-day clan activity points (records earned by clan members in the last 30 days)
            $pts30d = 0.0;
            try {
                $r30 = $pdo->prepare(
                    "SELECT d.position, d.requirement, c.progress
                     FROM completions c
                     INNER JOIN demons d ON d.id = c.demon_id
                     INNER JOIN clan_members cm ON cm.user_id = c.user_id AND cm.clan_id = :cid AND cm.status = 'active'
                     WHERE c.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
                );
                $r30->execute([':cid' => $clanId]);
                foreach ($r30->fetchAll() as $row30) {
                    $pts30d += ScoringService::scoreForProgress((int) $row30['position'], (int) $row30['requirement'], (int) $row30['progress']);
                }
            } catch (Throwable) {
            }
            $clan['points_30d'] = round($pts30d, 2);

            $memStmt = $pdo->prepare(
                "SELECT cm.id, cm.user_id, cm.role, cm.status, cm.is_primary, cm.joined_at, cm.created_at,
                        u.username, u.display_name, u.country_code, u.avatar_url,
                        u.discord_user_id, u.discord_avatar_hash, u.points
                 FROM clan_members cm
                 INNER JOIN users u ON u.id = cm.user_id
                 WHERE cm.clan_id = :cid AND cm.status = 'active'
                 ORDER BY FIELD(cm.role, 'owner', 'officer', 'member'), u.points DESC"
            );
            $memStmt->execute([':cid' => $clanId]);
            $members = $memStmt->fetchAll();

            $totalPoints = 0.0;
            foreach ($members as &$m) {
                $m['display_name'] = AuthService::displayName($m);
                $m['avatar_resolved'] = Security::resolveAvatarUrl($m);
                $m['flag'] = AuthService::flagEmoji(isset($m['country_code']) ? (string) $m['country_code'] : null);
                $totalPoints += (float) ($m['points'] ?? 0);
            }
            unset($m);

            $clan['members'] = $members;
            $clan['member_count'] = count($members);
            $clan['total_points'] = round($totalPoints, 2);

            // Viewer membership status
            $viewerMembership = null;
            if ($viewerUserId !== null) {
                $vStmt = $pdo->prepare('SELECT id, role, status, is_primary FROM clan_members WHERE clan_id = :cid AND user_id = :u LIMIT 1');
                $vStmt->execute([':cid' => $clanId, ':u' => $viewerUserId]);
                $vRow = $vStmt->fetch();
                $viewerMembership = is_array($vRow) ? $vRow : null;
            }
            $clan['viewer_membership'] = $viewerMembership;
            $canManage = $viewerMembership !== null
                && $viewerMembership['status'] === 'active'
                && in_array($viewerMembership['role'], ['owner', 'officer'], true);
            $clan['can_manage'] = $canManage;
            $clan['is_owner'] = $viewerMembership !== null && $viewerMembership['role'] === 'owner';

            $clan['pending_applications'] = [];
            $clan['pending_invites'] = [];
            if ($canManage) {
                $pStmt = $pdo->prepare(
                    "SELECT cm.id, cm.user_id, cm.status, cm.created_at, u.username, u.display_name, u.points
                     FROM clan_members cm
                     INNER JOIN users u ON u.id = cm.user_id
                     WHERE cm.clan_id = :cid AND cm.status IN ('pending_application', 'pending_invite')
                     ORDER BY cm.created_at DESC"
                );
                $pStmt->execute([':cid' => $clanId]);
                foreach ($pStmt->fetchAll() as $pRow) {
                    $pRow['display_name'] = AuthService::displayName($pRow);
                    if ($pRow['status'] === 'pending_application') {
                        $clan['pending_applications'][] = $pRow;
                    } else {
                        $clan['pending_invites'][] = $pRow;
                    }
                }
            }

            return $clan;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, slug?: string, error?: string}
     */
    public function create(int $ownerUserId, array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $tag = strtoupper(trim((string) ($input['tag'] ?? '')));
        $description = trim((string) ($input['description'] ?? ''));
        $joinPolicy = (string) ($input['join_policy'] ?? 'application');
        $avatarUrl = Security::sanitizeExternalUrl(isset($input['avatar_url']) ? (string) $input['avatar_url'] : null, ['https'], 512);
        $accentColor = Security::sanitizeHexColor(isset($input['accent_color']) ? (string) $input['accent_color'] : null) ?? '#6366f1';

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 80) {
            return ['ok' => false, 'error' => __('clans.invalid_name')];
        }
        if (preg_match('/^[A-Z0-9_\-]{2,10}$/', $tag) !== 1) {
            return ['ok' => false, 'error' => __('clans.invalid_tag')];
        }
        if (!in_array($joinPolicy, ['open', 'application', 'invite_only'], true)) {
            $joinPolicy = 'application';
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $baseSlug = Security::slugify($name, 'clan');
        $slug = $baseSlug;
        $dup = $pdo->prepare('SELECT id FROM clans WHERE name = :n OR slug = :s LIMIT 1');
        $dup->execute([':n' => $name, ':s' => $slug]);
        if ($dup->fetchColumn()) {
            $slug = substr($baseSlug, 0, 72) . '-' . substr(Security::generateSlug(3), 0, 6);
            $dupName = $pdo->prepare('SELECT id FROM clans WHERE name = :n LIMIT 1');
            $dupName->execute([':n' => $name]);
            if ($dupName->fetchColumn()) {
                return ['ok' => false, 'error' => __('clans.name_taken')];
            }
        }

        try {
            return Database::transaction(static function (\PDO $tx) use ($name, $tag, $slug, $description, $avatarUrl, $accentColor, $ownerUserId, $joinPolicy): array {
                $ins = $tx->prepare(
                    'INSERT INTO clans (name, tag, slug, description, avatar_url, accent_color, owner_user_id, join_policy)
                     VALUES (:n, :t, :s, :d, :a, :c, :o, :jp)'
                );
                $ins->execute([
                    ':n' => $name,
                    ':t' => $tag,
                    ':s' => $slug,
                    ':d' => $description !== '' ? mb_substr($description, 0, 1000, 'UTF-8') : null,
                    ':a' => $avatarUrl,
                    ':c' => $accentColor,
                    ':o' => $ownerUserId,
                    ':jp' => $joinPolicy,
                ]);
                $clanId = (int) $tx->lastInsertId();

                // Set as primary automatically ONLY if the user has no primary clan yet
                $hasPrimaryStmt = $tx->prepare("SELECT 1 FROM clan_members WHERE user_id = :u AND status = 'active' AND is_primary = 1 LIMIT 1");
                $hasPrimaryStmt->execute([':u' => $ownerUserId]);
                $isPrimary = $hasPrimaryStmt->fetchColumn() ? 0 : 1;

                $mIns = $tx->prepare(
                    "INSERT INTO clan_members (clan_id, user_id, role, status, is_primary, joined_at)
                     VALUES (:cid, :u, 'owner', 'active', :prim, NOW())"
                );
                $mIns->execute([':cid' => $clanId, ':u' => $ownerUserId, ':prim' => $isPrimary]);

                return ['ok' => true, 'slug' => $slug];
            });
        } catch (Throwable) {
            return ['ok' => false, 'error' => __('clans.create_failed')];
        }
    }

    /**
     * Join an open clan or submit an application (no clan limit per player!).
     *
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function joinOrApply(int $clanId, int $userId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $clan = $pdo->prepare('SELECT id, name, tag, slug, owner_user_id, join_policy FROM clans WHERE id = :id LIMIT 1');
        $clan->execute([':id' => $clanId]);
        $c = $clan->fetch();
        if (!is_array($c)) {
            return ['ok' => false, 'error' => __('clans.not_found')];
        }

        $existing = $pdo->prepare('SELECT id, status FROM clan_members WHERE clan_id = :cid AND user_id = :u LIMIT 1');
        $existing->execute([':cid' => $clanId, ':u' => $userId]);
        $ex = $existing->fetch();

        if (is_array($ex)) {
            if ($ex['status'] === 'active') {
                return ['ok' => false, 'error' => __('clans.already_member')];
            }
            if ($ex['status'] === 'pending_invite') {
                return $this->acceptInvite($clanId, $userId);
            }
            return ['ok' => false, 'error' => __('clans.application_pending')];
        }

        if ($c['join_policy'] === 'invite_only') {
            return ['ok' => false, 'error' => __('clans.invite_only_error')];
        }

        if ($c['join_policy'] === 'open') {
            $hasPrimary = $pdo->prepare("SELECT 1 FROM clan_members WHERE user_id = :u AND status = 'active' AND is_primary = 1 LIMIT 1");
            $hasPrimary->execute([':u' => $userId]);
            $isPrim = $hasPrimary->fetchColumn() ? 0 : 1;

            $ins = $pdo->prepare(
                "INSERT INTO clan_members (clan_id, user_id, role, status, is_primary, joined_at)
                 VALUES (:cid, :u, 'member', 'active', :p, NOW())"
            );
            $ins->execute([':cid' => $clanId, ':u' => $userId, ':p' => $isPrim]);
            return ['ok' => true, 'message' => __('clans.joined_ok')];
        }

        $ins = $pdo->prepare(
            "INSERT INTO clan_members (clan_id, user_id, role, status)
             VALUES (:cid, :u, 'member', 'pending_application')"
        );
        $ins->execute([':cid' => $clanId, ':u' => $userId]);

        NotificationService::notify(
            (int) $c['owner_user_id'],
            'clan_application',
            __('clans.notif_new_app_title', ['clan' => (string) $c['name']]),
            __('clans.notif_new_app_body'),
            'clans/' . rawurlencode((string) $c['slug'])
        );

        return ['ok' => true, 'message' => __('clans.application_sent')];
    }

    /**
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function inviteByUsername(int $clanId, int $actorUserId, string $targetUsername): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        if (!$this->canManage($pdo, $clanId, $actorUserId)) {
            return ['ok' => false, 'error' => __('clans.no_permission')];
        }

        $cStmt = $pdo->prepare('SELECT id, name, tag, slug FROM clans WHERE id = :id LIMIT 1');
        $cStmt->execute([':id' => $clanId]);
        $clan = $cStmt->fetch();
        if (!is_array($clan)) {
            return ['ok' => false, 'error' => __('clans.not_found')];
        }

        $uStmt = $pdo->prepare('SELECT id, username FROM users WHERE username = :u AND is_banned = 0 LIMIT 1');
        $uStmt->execute([':u' => trim($targetUsername)]);
        $target = $uStmt->fetch();
        if (!is_array($target)) {
            return ['ok' => false, 'error' => __('clans.user_not_found')];
        }

        $targetId = (int) $target['id'];
        $dup = $pdo->prepare('SELECT status FROM clan_members WHERE clan_id = :cid AND user_id = :u LIMIT 1');
        $dup->execute([':cid' => $clanId, ':u' => $targetId]);
        if ($dup->fetchColumn()) {
            return ['ok' => false, 'error' => __('clans.already_invited_or_member')];
        }

        $ins = $pdo->prepare(
            "INSERT INTO clan_members (clan_id, user_id, role, status, invited_by_user_id)
             VALUES (:cid, :u, 'member', 'pending_invite', :inv)"
        );
        $ins->execute([':cid' => $clanId, ':u' => $targetId, ':inv' => $actorUserId]);

        NotificationService::notify(
            $targetId,
            'clan_invite',
            __('clans.notif_invite_title', ['clan' => '[' . $clan['tag'] . '] ' . $clan['name']]),
            __('clans.notif_invite_body'),
            'clans/' . rawurlencode((string) $clan['slug'])
        );

        return ['ok' => true, 'message' => __('clans.invite_sent')];
    }

    /**
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function acceptInvite(int $clanId, int $userId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $hasPrimary = $pdo->prepare("SELECT 1 FROM clan_members WHERE user_id = :u AND status = 'active' AND is_primary = 1 LIMIT 1");
        $hasPrimary->execute([':u' => $userId]);
        $isPrim = $hasPrimary->fetchColumn() ? 0 : 1;

        $upd = $pdo->prepare(
            "UPDATE clan_members
             SET status = 'active', is_primary = :p, joined_at = NOW()
             WHERE clan_id = :cid AND user_id = :u AND status = 'pending_invite'"
        );
        $upd->execute([':p' => $isPrim, ':cid' => $clanId, ':u' => $userId]);
        return $upd->rowCount() > 0
            ? ['ok' => true, 'message' => __('clans.joined_ok')]
            : ['ok' => false, 'error' => __('clans.invite_not_found')];
    }

    /**
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function reviewApplication(int $clanId, int $actorUserId, int $targetUserId, bool $approve): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }
        if (!$this->canManage($pdo, $clanId, $actorUserId)) {
            return ['ok' => false, 'error' => __('clans.no_permission')];
        }

        $cStmt = $pdo->prepare('SELECT name, slug FROM clans WHERE id = :id LIMIT 1');
        $cStmt->execute([':id' => $clanId]);
        $clan = $cStmt->fetch();
        if (!is_array($clan)) {
            return ['ok' => false, 'error' => __('clans.not_found')];
        }

        if ($approve) {
            $hasPrimary = $pdo->prepare("SELECT 1 FROM clan_members WHERE user_id = :u AND status = 'active' AND is_primary = 1 LIMIT 1");
            $hasPrimary->execute([':u' => $targetUserId]);
            $isPrim = $hasPrimary->fetchColumn() ? 0 : 1;

            $upd = $pdo->prepare(
                "UPDATE clan_members
                 SET status = 'active', is_primary = :p, joined_at = NOW()
                 WHERE clan_id = :cid AND user_id = :u AND status = 'pending_application'"
            );
            $upd->execute([':p' => $isPrim, ':cid' => $clanId, ':u' => $targetUserId]);

            NotificationService::notify(
                $targetUserId,
                'clan_approved',
                __('clans.notif_approved_title', ['clan' => (string) $clan['name']]),
                __('clans.notif_approved_body'),
                'clans/' . rawurlencode((string) $clan['slug'])
            );
            return ['ok' => true, 'message' => __('clans.application_approved')];
        }

        $del = $pdo->prepare(
            "DELETE FROM clan_members WHERE clan_id = :cid AND user_id = :u AND status IN ('pending_application', 'pending_invite')"
        );
        $del->execute([':cid' => $clanId, ':u' => $targetUserId]);
        return ['ok' => true, 'message' => __('clans.application_rejected')];
    }

    public function setPrimaryClan(int $clanId, int $userId): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $check = $pdo->prepare("SELECT 1 FROM clan_members WHERE clan_id = :cid AND user_id = :u AND status = 'active' LIMIT 1");
        $check->execute([':cid' => $clanId, ':u' => $userId]);
        if (!$check->fetchColumn()) {
            return false;
        }

        $pdo->prepare('UPDATE clan_members SET is_primary = 0 WHERE user_id = :u')->execute([':u' => $userId]);
        $pdo->prepare('UPDATE clan_members SET is_primary = 1 WHERE clan_id = :cid AND user_id = :u')->execute([':cid' => $clanId, ':u' => $userId]);
        return true;
    }

    public function leaveOrKick(int $clanId, int $actorUserId, int $targetUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $mStmt = $pdo->prepare('SELECT role FROM clan_members WHERE clan_id = :cid AND user_id = :u LIMIT 1');
        $mStmt->execute([':cid' => $clanId, ':u' => $targetUserId]);
        $targetRole = $mStmt->fetchColumn();
        if ($targetRole === false) {
            return ['ok' => false, 'error' => __('clans.member_not_found')];
        }
        if ($targetRole === 'owner') {
            return ['ok' => false, 'error' => __('clans.owner_cannot_leave')];
        }

        if ($actorUserId !== $targetUserId && !$this->canManage($pdo, $clanId, $actorUserId)) {
            return ['ok' => false, 'error' => __('clans.no_permission')];
        }

        $pdo->prepare('DELETE FROM clan_members WHERE clan_id = :cid AND user_id = :u')->execute([':cid' => $clanId, ':u' => $targetUserId]);
        return ['ok' => true, 'message' => $actorUserId === $targetUserId ? __('clans.left_ok') : __('clans.kicked_ok')];
    }

    public function setMemberRole(int $clanId, int $ownerUserId, int $targetUserId, string $role): array
    {
        if (!in_array($role, ['officer', 'member'], true)) {
            return ['ok' => false, 'error' => 'Invalid role.'];
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $check = $pdo->prepare("SELECT 1 FROM clan_members WHERE clan_id = :cid AND user_id = :u AND role = 'owner' AND status = 'active' LIMIT 1");
        $check->execute([':cid' => $clanId, ':u' => $ownerUserId]);
        if (!$check->fetchColumn()) {
            return ['ok' => false, 'error' => __('clans.no_permission')];
        }

        $upd = $pdo->prepare("UPDATE clan_members SET role = :r WHERE clan_id = :cid AND user_id = :u AND role <> 'owner' AND status = 'active'");
        $upd->execute([':r' => $role, ':cid' => $clanId, ':u' => $targetUserId]);
        return ['ok' => true, 'message' => __('clans.role_updated')];
    }

    /**
     * 2.1 Transfer clan ownership to another active member.
     */
    public function transferOwnership(int $clanId, int $ownerUserId, int $newOwnerUserId): array
    {
        if ($ownerUserId === $newOwnerUserId) {
            return ['ok' => false, 'error' => 'Select another active member.'];
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $isOwner = $pdo->prepare("SELECT 1 FROM clan_members WHERE clan_id = :cid AND user_id = :u AND role = 'owner' AND status = 'active'");
        $isOwner->execute([':cid' => $clanId, ':u' => $ownerUserId]);
        if (!$isOwner->fetchColumn()) return ['ok' => false, 'error' => __('clans.no_permission')];

        $targetOk = $pdo->prepare("SELECT 1 FROM clan_members WHERE clan_id = :cid AND user_id = :u AND status = 'active'");
        $targetOk->execute([':cid' => $clanId, ':u' => $newOwnerUserId]);
        if (!$targetOk->fetchColumn()) return ['ok' => false, 'error' => __('clans.member_not_found')];

        Database::transaction(static function (\PDO $tx) use ($clanId, $ownerUserId, $newOwnerUserId): void {
            $tx->prepare('UPDATE clans SET owner_user_id = :nu WHERE id = :cid')->execute([':nu' => $newOwnerUserId, ':cid' => $clanId]);
            $tx->prepare("UPDATE clan_members SET role = 'officer' WHERE clan_id = :cid AND user_id = :ou")->execute([':cid' => $clanId, ':ou' => $ownerUserId]);
            $tx->prepare("UPDATE clan_members SET role = 'owner' WHERE clan_id = :cid AND user_id = :nu")->execute([':cid' => $clanId, ':nu' => $newOwnerUserId]);
        });
        return ['ok' => true, 'message' => __('clans.ownership_transferred')];
    }

    /**
     * 2.1 Delete clan by owner.
     */
    public function deleteClan(int $clanId, int $ownerUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $stmt = $pdo->prepare('DELETE FROM clans WHERE id = :cid AND owner_user_id = :ou');
        $stmt->execute([':cid' => $clanId, ':ou' => $ownerUserId]);
        if ($stmt->rowCount() <= 0) return ['ok' => false, 'error' => __('clans.no_permission')];
        return ['ok' => true, 'message' => __('clans.deleted_ok')];
    }

    /**
     * 2.2 Update clan banner, announcement & join policy (owner/officer).
     *
     * @param array<string, mixed> $input
     */
    public function updateSettings(int $clanId, int $actorUserId, array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        if (!$this->canManage($pdo, $clanId, $actorUserId)) {
            return ['ok' => false, 'error' => __('clans.no_permission')];
        }

        $bannerUrl = Security::sanitizeMediaUrl((string) ($input['banner_url'] ?? ''));
        $bannerAnim = Security::sanitizeMediaUrl((string) ($input['banner_animated_url'] ?? ''));
        $bannerPos = Security::sanitizeObjectPosition((string) ($input['banner_position'] ?? 'center'));
        $announcement = trim((string) ($input['announcement'] ?? ''));
        $announcement = $announcement !== '' ? mb_substr($announcement, 0, 1000, 'UTF-8') : null;
        $policy = (string) ($input['join_policy'] ?? 'application');
        if (!in_array($policy, ['open', 'application', 'invite_only'], true)) {
            $policy = 'application';
        }

        try {
            $pdo->prepare(
                'UPDATE clans SET banner_url = :bu, banner_animated_url = :ba, banner_position = :bp, announcement = :ann, join_policy = :pol WHERE id = :cid'
            )->execute([
                ':bu' => $bannerUrl, ':ba' => $bannerAnim, ':bp' => $bannerPos,
                ':ann' => $announcement, ':pol' => $policy, ':cid' => $clanId,
            ]);
            return ['ok' => true, 'message' => __('clans.settings_updated')];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'Apply migration 006 first to save clan banners/announcements.'];
        }
    }

    private function canManage(\PDO $pdo, int $clanId, int $userId): bool
    {
        $stmt = $pdo->prepare(
            "SELECT 1 FROM clan_members
             WHERE clan_id = :cid AND user_id = :u AND status = 'active' AND role IN ('owner', 'officer')
             LIMIT 1"
        );
        $stmt->execute([':cid' => $clanId, ':u' => $userId]);
        return (bool) $stmt->fetchColumn();
    }
}
