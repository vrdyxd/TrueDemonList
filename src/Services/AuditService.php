<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\RateLimiter;
use Throwable;

/**
 * Staff Audit Trail Service (item 4.3).
 */
final class AuditService
{
    /**
     * @param array<string, mixed> $meta
     */
    public static function log(
        ?array $actorUser,
        string $action,
        string $entityType,
        string|int|null $entityId,
        string $summary,
        array $meta = []
    ): void {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return;
        }
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO audit_logs (actor_user_id, actor_username, action, entity_type, entity_id, summary, meta_json, ip_address)
                 VALUES (:uid, :uname, :act, :etype, :eid, :sum, :meta, :ip)'
            );
            $stmt->execute([
                ':uid' => $actorUser !== null ? (int) ($actorUser['id'] ?? 0) ?: null : null,
                ':uname' => $actorUser !== null ? (string) ($actorUser['username'] ?? 'staff') : 'system',
                ':act' => mb_substr($action, 0, 64, 'UTF-8'),
                ':etype' => mb_substr($entityType, 0, 48, 'UTF-8'),
                ':eid' => $entityId !== null ? mb_substr((string) $entityId, 0, 64, 'UTF-8') : null,
                ':sum' => mb_substr($summary, 0, 255, 'UTF-8'),
                ':meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                ':ip' => RateLimiter::clientIp(),
            ]);
        } catch (Throwable) {
            // Never block an admin action if migration 006 hasn't been applied yet
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function recent(int $limit = 60): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }
        try {
            $stmt = $pdo->prepare('SELECT * FROM audit_logs ORDER BY created_at DESC, id DESC LIMIT :lim');
            $stmt->bindValue(':lim', max(1, min(200, $limit)), \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }
}
