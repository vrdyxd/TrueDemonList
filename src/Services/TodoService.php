<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use Throwable;

/**
 * Play Later / To-Do Queue Service (Item 46):
 * Lets players maintain a prioritized queue of levels they plan to beat
 * and computes exact projected list points & projected world rank if completed.
 */
final class TodoService
{
    /**
     * @return array{
     *   items: list<array<string, mixed>>,
     *   available_demons: list<array<string, mixed>>,
     *   current_points: float,
     *   added_points: float,
     *   projected_points: float,
     *   projected_rank: int|null
     * }
     */
    public function listForUser(?int $userId, bool $isDemo = false): array
    {
        if ($isDemo || $userId === null) {
            $demoLevels = DemoLevelProvider::allLevels();
            $sample = array_slice($demoLevels, 0, 3);
            $items = [];
            $added = 0.0;
            foreach ($sample as $idx => $lv) {
                $pts = (float) $lv['score_full'];
                $added += $pts;
                $items[] = [
                    'demon_id' => (int) $lv['id'],
                    'position' => (int) $lv['position'],
                    'name' => (string) $lv['name'],
                    'publisher' => (string) $lv['publisher'],
                    'priority' => $idx + 1,
                    'score_full' => $pts,
                    'gain_points' => $pts,
                    'already_beaten' => false,
                    'url' => (string) $lv['url'],
                ];
            }
            return [
                'items' => $items,
                'available_demons' => $demoLevels,
                'current_points' => 1850.0,
                'added_points' => round($added, 2),
                'projected_points' => round(1850.0 + $added, 2),
                'projected_rank' => 2,
            ];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['items' => [], 'available_demons' => [], 'current_points' => 0.0, 'added_points' => 0.0, 'projected_points' => 0.0, 'projected_rank' => null];
        }

        try {
            $uStmt = $pdo->prepare('SELECT points FROM users WHERE id = :u LIMIT 1');
            $uStmt->execute([':u' => $userId]);
            $currentPoints = round((float) ($uStmt->fetchColumn() ?: 0.0), 2);

            // Already earned score per demon (so projected gain is exact, even for existing List % runs!)
            $earnedByDemon = [];
            $cStmt = $pdo->prepare(
                'SELECT c.demon_id, c.progress, d.position, d.requirement
                 FROM completions c INNER JOIN demons d ON d.id = c.demon_id
                 WHERE c.user_id = :u'
            );
            $cStmt->execute([':u' => $userId]);
            foreach ($cStmt->fetchAll() as $cr) {
                $dId = (int) $cr['demon_id'];
                $s = ScoringService::scoreForProgress((int) $cr['position'], (int) $cr['requirement'], (int) $cr['progress']);
                $earnedByDemon[$dId] = max($earnedByDemon[$dId] ?? 0.0, $s);
            }
            $vStmt = $pdo->prepare('SELECT id, position FROM demons WHERE verifier_user_id = :u');
            $vStmt->execute([':u' => $userId]);
            foreach ($vStmt->fetchAll() as $vr) {
                $earnedByDemon[(int) $vr['id']] = ScoringService::fullScore((int) $vr['position']);
            }

            $rows = [];
            try {
                $q = $pdo->prepare(
                    'SELECT t.demon_id, t.priority, t.note, d.position, d.name, d.publisher
                     FROM user_todo_levels t
                     INNER JOIN demons d ON d.id = t.demon_id
                     WHERE t.user_id = :u
                     ORDER BY t.priority ASC, t.id ASC'
                );
                $q->execute([':u' => $userId]);
                $rows = $q->fetchAll();
            } catch (Throwable) {
                $rows = [];
            }

            $items = [];
            $todoIds = [];
            $addedPoints = 0.0;
            foreach ($rows as $r) {
                $dId = (int) $r['demon_id'];
                $pos = (int) $r['position'];
                $full = ScoringService::fullScore($pos);
                $already = $earnedByDemon[$dId] ?? 0.0;
                $gain = max(0.0, round($full - $already, 2));
                $addedPoints += $gain;
                $todoIds[$dId] = true;
                $items[] = [
                    'demon_id' => $dId,
                    'position' => $pos,
                    'name' => (string) $r['name'],
                    'publisher' => (string) ($r['publisher'] ?? ''),
                    'priority' => (int) $r['priority'],
                    'note' => (string) ($r['note'] ?? ''),
                    'score_full' => $full,
                    'gain_points' => $gain,
                    'already_beaten' => $gain <= 0.001,
                    'url' => Config::url('demons/' . $pos),
                ];
            }

            $projected = round($currentPoints + $addedPoints, 2);
            $rStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE is_banned = 0 AND points > :p');
            $rStmt->execute([':p' => $projected]);
            $projectedRank = (int) $rStmt->fetchColumn() + 1;

            $available = [];
            foreach ($pdo->query('SELECT id, position, name, publisher FROM demons ORDER BY position ASC LIMIT 400')->fetchAll() as $d) {
                if (!isset($todoIds[(int) $d['id']])) {
                    $available[] = $d;
                }
            }

            return [
                'items' => $items,
                'available_demons' => $available,
                'current_points' => $currentPoints,
                'added_points' => round($addedPoints, 2),
                'projected_points' => $projected,
                'projected_rank' => $projectedRank,
            ];
        } catch (Throwable) {
            return ['items' => [], 'available_demons' => [], 'current_points' => 0.0, 'added_points' => 0.0, 'projected_points' => 0.0, 'projected_rank' => null];
        }
    }

    public function add(int $userId, int $demonId, string $note = ''): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $demonId <= 0) return false;
        try {
            $maxP = (int) $pdo->query("SELECT COALESCE(MAX(priority), 0) FROM user_todo_levels WHERE user_id = {$userId}")->fetchColumn();
            $pdo->prepare(
                'INSERT IGNORE INTO user_todo_levels (user_id, demon_id, priority, note) VALUES (:u, :d, :p, :n)'
            )->execute([
                ':u' => $userId,
                ':d' => $demonId,
                ':p' => $maxP + 1,
                ':n' => trim($note) !== '' ? mb_substr(trim($note), 0, 255, 'UTF-8') : null,
            ]);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function toggle(int $userId, int $demonId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $demonId <= 0) return ['ok' => false];
        try {
            $chk = $pdo->prepare('SELECT 1 FROM user_todo_levels WHERE user_id = :u AND demon_id = :d');
            $chk->execute([':u' => $userId, ':d' => $demonId]);
            if ($chk->fetchColumn()) {
                $pdo->prepare('DELETE FROM user_todo_levels WHERE user_id = :u AND demon_id = :d')->execute([':u' => $userId, ':d' => $demonId]);
                return ['ok' => true, 'in_todo' => false];
            }
            $this->add($userId, $demonId);
            return ['ok' => true, 'in_todo' => true];
        } catch (Throwable) {
            return ['ok' => false];
        }
    }

    public function remove(int $userId, int $demonId): void
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return;
        try {
            $pdo->prepare('DELETE FROM user_todo_levels WHERE user_id = :u AND demon_id = :d')->execute([':u' => $userId, ':d' => $demonId]);
            $this->resequence($pdo, $userId);
        } catch (Throwable) {
        }
    }

    public function move(int $userId, int $demonId, int $delta): void
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return;
        try {
            $q = $pdo->prepare('SELECT id, demon_id FROM user_todo_levels WHERE user_id = :u ORDER BY priority ASC, id ASC');
            $q->execute([':u' => $userId]);
            $rows = $q->fetchAll();
            $idx = null;
            foreach ($rows as $i => $r) {
                if ((int) $r['demon_id'] === $demonId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx === null) return;
            $swap = $idx + $delta;
            if ($swap < 0 || $swap >= count($rows)) return;
            [$rows[$idx], $rows[$swap]] = [$rows[$swap], $rows[$idx]];
            $upd = $pdo->prepare('UPDATE user_todo_levels SET priority = :p WHERE id = :id');
            foreach ($rows as $i => $r) {
                $upd->execute([':p' => $i + 1, ':id' => (int) $r['id']]);
            }
        } catch (Throwable) {
        }
    }

    private function resequence(\PDO $pdo, int $userId): void
    {
        $q = $pdo->prepare('SELECT id FROM user_todo_levels WHERE user_id = :u ORDER BY priority ASC, id ASC');
        $q->execute([':u' => $userId]);
        $upd = $pdo->prepare('UPDATE user_todo_levels SET priority = :p WHERE id = :id');
        foreach ($q->fetchAll() as $i => $r) {
            $upd->execute([':p' => $i + 1, ':id' => (int) $r['id']]);
        }
    }
}
