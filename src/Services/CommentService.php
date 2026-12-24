<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Level Comments Service (item 2.6).
 * Strictly gated behind config/list.php -> features.comments_enabled.
 */
final class CommentService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listForDemon(int $demonId, bool $victorsOnly = false): array
    {
        if (!Config::featureEnabled('comments_enabled')) {
            return [];
        }
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }
        try {
            $where = 'c.demon_id = :d AND c.is_hidden = 0';
            if ($victorsOnly) {
                $where .= ' AND c.is_victor = 1';
            }
            $stmt = $pdo->prepare(
                "SELECT c.id, c.demon_id, c.user_id, c.parent_id, c.body, c.is_victor, c.reports_count, c.created_at,
                        u.username, u.display_name, u.avatar_url, u.discord_user_id, u.discord_avatar_hash, u.country_code
                 FROM comments c
                 INNER JOIN users u ON u.id = c.user_id AND u.is_banned = 0
                 WHERE {$where}
                 ORDER BY c.created_at DESC
                 LIMIT 80"
            );
            $stmt->execute([':d' => $demonId]);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['display_name'] = AuthService::displayName($r);
                $r['avatar_resolved'] = Security::resolveAvatarUrl($r);
                $r['flag'] = AuthService::flagEmoji($r['country_code'] ?? null);
            }
            unset($r);
            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function post(int $demonId, int $userId, string $body, ?int $parentId = null): array
    {
        if (!Config::featureEnabled('comments_enabled')) {
            return ['ok' => false, 'error' => 'Comments are currently disabled.'];
        }
        $clean = trim($body);
        if (mb_strlen($clean, 'UTF-8') < 2 || mb_strlen($clean, 'UTF-8') > 1000) {
            return ['ok' => false, 'error' => 'Comment must be 2–1000 characters.'];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        try {
            $uStmt = $pdo->prepare('SELECT comments_disabled FROM users WHERE id = :u LIMIT 1');
            $uStmt->execute([':u' => $userId]);
            if ((int) $uStmt->fetchColumn() === 1) {
                return ['ok' => false, 'error' => 'Commenting is disabled on your account.'];
            }

            $vStmt = $pdo->prepare(
                'SELECT 1 FROM completions WHERE demon_id = :d1 AND user_id = :u1 AND progress >= 100
                 UNION
                 SELECT 1 FROM demons WHERE id = :d2 AND verifier_user_id = :u2
                 LIMIT 1'
            );
            $vStmt->execute([':d1' => $demonId, ':u1' => $userId, ':d2' => $demonId, ':u2' => $userId]);
            $isVictor = $vStmt->fetchColumn() ? 1 : 0;

            $ins = $pdo->prepare(
                'INSERT INTO comments (demon_id, user_id, parent_id, body, is_victor) VALUES (:d, :u, :p, :b, :v)'
            );
            $ins->execute([
                ':d' => $demonId,
                ':u' => $userId,
                ':p' => ($parentId !== null && $parentId > 0) ? $parentId : null,
                ':b' => $clean,
                ':v' => $isVictor,
            ]);
            return ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function report(int $commentId): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return false;
        try {
            $pdo->prepare('UPDATE comments SET reports_count = reports_count + 1 WHERE id = :id')->execute([':id' => $commentId]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
