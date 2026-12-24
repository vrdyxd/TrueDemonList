<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Custom Player Lists Service:
 * - Players create Public or Unlisted lists by importing official listed levels.
 * - Custom lists NEVER grant points.
 */
final class CustomListService
{
    /**
     * @return array{db_connected: bool, items: list<array<string, mixed>>, mine: list<array<string, mixed>>}
     */
    public function directory(string $query = '', ?int $viewerUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => [], 'mine' => []];
        }

        try {
            $params = [];
            $where = "cl.visibility = 'public'";
            $q = trim($query);
            if ($q !== '') {
                $likeQ = '%' . $q . '%';
                $where .= ' AND (cl.title LIKE :q1 OR cl.description LIKE :q2 OR u.username LIKE :q3 OR u.display_name LIKE :q4)';
                $params[':q1'] = $likeQ;
                $params[':q2'] = $likeQ;
                $params[':q3'] = $likeQ;
                $params[':q4'] = $likeQ;
            }

            $stmt = $pdo->prepare(
                "SELECT cl.id, cl.slug, cl.owner_user_id, cl.title, cl.description, cl.visibility,
                        cl.is_featured, cl.views_count, cl.updated_at,
                        u.username AS owner_username, u.display_name AS owner_display_name,
                        (SELECT COUNT(*) FROM custom_list_levels cll WHERE cll.custom_list_id = cl.id) AS levels_count
                 FROM custom_lists cl
                 INNER JOIN users u ON u.id = cl.owner_user_id
                 WHERE {$where}
                 ORDER BY cl.is_featured DESC, cl.views_count DESC, cl.updated_at DESC
                 LIMIT 60"
            );
            $stmt->execute($params);
            $items = $stmt->fetchAll();
            foreach ($items as &$item) {
                $item['owner_name'] = AuthService::displayName([
                    'username' => $item['owner_username'],
                    'display_name' => $item['owner_display_name'],
                ]);
                $item['url'] = Config::url('lists/' . rawurlencode((string) $item['slug']));
            }
            unset($item);

            $mine = [];
            if ($viewerUserId !== null) {
                $mStmt = $pdo->prepare(
                    "SELECT cl.id, cl.slug, cl.title, cl.visibility, cl.views_count, cl.updated_at,
                            (SELECT COUNT(*) FROM custom_list_levels cll WHERE cll.custom_list_id = cl.id) AS levels_count
                     FROM custom_lists cl
                     WHERE cl.owner_user_id = :u
                     ORDER BY cl.updated_at DESC"
                );
                $mStmt->execute([':u' => $viewerUserId]);
                $mine = $mStmt->fetchAll();
                foreach ($mine as &$m) {
                    $m['url'] = Config::url('lists/' . rawurlencode((string) $m['slug']));
                }
                unset($m);
            }

            return ['db_connected' => true, 'items' => $items, 'mine' => $mine];
        } catch (Throwable) {
            return ['db_connected' => false, 'items' => [], 'mine' => []];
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
                'SELECT cl.*, u.username AS owner_username, u.display_name AS owner_display_name
                 FROM custom_lists cl
                 INNER JOIN users u ON u.id = cl.owner_user_id
                 WHERE cl.slug = :slug
                 LIMIT 1'
            );
            $stmt->execute([':slug' => $slug]);
            $list = $stmt->fetch();
            if (!is_array($list)) {
                return null;
            }

            $listId = (int) $list['id'];
            $isOwner = $viewerUserId !== null && (int) $list['owner_user_id'] === $viewerUserId;
            $list['is_owner'] = $isOwner;
            $list['owner_name'] = AuthService::displayName([
                'username' => $list['owner_username'],
                'display_name' => $list['owner_display_name'],
            ]);

            if (!$isOwner) {
                $pdo->prepare('UPDATE custom_lists SET views_count = views_count + 1 WHERE id = :id')->execute([':id' => $listId]);
            }

            // Check optional banner columns safely
            $hasBanner = false;
            $colCheck = $pdo->query(
                "SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'demons' AND column_name = 'banner_url'"
            );
            if ($colCheck && (int) $colCheck->fetchColumn() > 0) {
                $hasBanner = true;
            }
            $bannerCols = $hasBanner
                ? 'd.banner_url, d.banner_animated_url, d.banner_position'
                : 'NULL AS banner_url, NULL AS banner_animated_url, "center" AS banner_position';

            $hasCustomCols = (int) $pdo->query(
                "SELECT COUNT(*) FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'custom_list_levels' AND column_name = 'custom_name'"
            )->fetchColumn() > 0;
            $customSelect = $hasCustomCols
                ? 'cll.custom_name, cll.custom_creator, cll.custom_level_id, cll.custom_video_url,'
                : 'NULL AS custom_name, NULL AS custom_creator, NULL AS custom_level_id, NULL AS custom_video_url,';

            $lvStmt = $pdo->prepare(
                "SELECT cll.id AS entry_id, cll.position AS custom_position, cll.note,
                        {$customSelect}
                        d.id AS demon_id, d.position AS official_rank, d.name, d.publisher, d.verifier,
                        d.video_url, d.thumbnail_url, {$bannerCols}
                 FROM custom_list_levels cll
                 LEFT JOIN demons d ON d.id = cll.demon_id
                 WHERE cll.custom_list_id = :lid
                 ORDER BY cll.position ASC, cll.id ASC"
            );
            $lvStmt->execute([':lid' => $listId]);
            $levels = $lvStmt->fetchAll();

            foreach ($levels as &$lv) {
                $isCustom = empty($lv['demon_id']);
                $lv['is_custom'] = $isCustom;
                if ($isCustom) {
                    $lv['name'] = (string) ($lv['custom_name'] ?? 'Custom Level');
                    $lv['publisher'] = (string) ($lv['custom_creator'] ?? '');
                    $lv['video_url'] = (string) ($lv['custom_video_url'] ?? '');
                    $lv['level_id'] = (string) ($lv['custom_level_id'] ?? '');
                    $lv['banner'] = ['has_banner' => false, 'is_animated' => false];
                    $lv['official_url'] = $lv['video_url'] !== '' ? $lv['video_url'] : '#';
                } else {
                    $lv['banner'] = LevelRepository::resolveBanner($lv);
                    $lv['official_url'] = Config::url('demons/' . (int) $lv['official_rank']);
                }
            }
            unset($lv);

            $list['levels'] = $levels;

            // Load official demons catalog for owner's quick import selector
            $list['available_demons'] = [];
            if ($isOwner) {
                $existingIds = array_map(static fn (array $r): int => (int) $r['demon_id'], $levels);
                $allD = $pdo->query('SELECT id, position, name, publisher FROM demons ORDER BY position ASC')->fetchAll();
                foreach ($allD as $d) {
                    if (!in_array((int) $d['id'], $existingIds, true)) {
                        $list['available_demons'][] = $d;
                    }
                }
            }

            return $list;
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
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $visibility = (string) ($input['visibility'] ?? 'public');
        if (!in_array($visibility, ['public', 'unlisted'], true)) {
            $visibility = 'public';
        }

        if (mb_strlen($title, 'UTF-8') < 2 || mb_strlen($title, 'UTF-8') > 120) {
            return ['ok' => false, 'error' => __('custom_lists.invalid_title')];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $slug = substr(Security::slugify($title, 'list'), 0, 68) . '-' . substr(Security::generateSlug(4), 0, 8);

        $ins = $pdo->prepare(
            'INSERT INTO custom_lists (slug, owner_user_id, title, description, visibility)
             VALUES (:s, :u, :t, :d, :v)'
        );
        $ins->execute([
            ':s' => $slug,
            ':u' => $ownerUserId,
            ':t' => $title,
            ':d' => $description !== '' ? mb_substr($description, 0, 1000, 'UTF-8') : null,
            ':v' => $visibility,
        ]);

        return ['ok' => true, 'slug' => $slug];
    }

    /**
     * Import one or multiple official levels into a custom list.
     *
     * @param list<int> $demonIds
     * @return array{ok: bool, added: int, error?: string}
     */
    public function importLevels(string $slug, int $ownerUserId, array $demonIds, string $note = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'added' => 0, 'error' => __('auth.db_unavailable')];
        }

        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return ['ok' => false, 'added' => 0, 'error' => __('custom_lists.no_permission')];
        }

        $listId = (int) $list['id'];
        $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM custom_list_levels WHERE custom_list_id = :lid');
        $maxStmt->execute([':lid' => $listId]);
        $nextPos = (int) $maxStmt->fetchColumn() + 1;

        $ins = $pdo->prepare(
            'INSERT IGNORE INTO custom_list_levels (custom_list_id, demon_id, position, note)
             VALUES (:lid, :did, :pos, :note)'
        );
        $cleanNote = trim($note) !== '' ? mb_substr(trim($note), 0, 255, 'UTF-8') : null;
        $added = 0;

        foreach ($demonIds as $did) {
            $id = (int) $did;
            if ($id <= 0) {
                continue;
            }
            $ins->execute([':lid' => $listId, ':did' => $id, ':pos' => $nextPos, ':note' => $cleanNote]);
            if ($ins->rowCount() > 0) {
                $nextPos++;
                $added++;
            }
        }

        return ['ok' => true, 'added' => $added];
    }

    /**
     * Add a user-authored custom level (not required to exist in official demons table).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public function addCustomLevel(string $slug, int $ownerUserId, array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }
        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return ['ok' => false, 'error' => __('custom_lists.no_permission')];
        }
        $name = trim((string) ($input['custom_name'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'error' => __('custom_lists.custom_name_required')];
        }
        $creator = trim((string) ($input['custom_creator'] ?? ''));
        $levelId = trim((string) ($input['custom_level_id'] ?? ''));
        $videoUrl = Security::sanitizeExternalUrl(isset($input['custom_video_url']) ? (string) $input['custom_video_url'] : null, ['https', 'http'], 255);
        $note = trim((string) ($input['note'] ?? ''));

        $listId = (int) $list['id'];
        $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(position), 0) FROM custom_list_levels WHERE custom_list_id = :lid');
        $maxStmt->execute([':lid' => $listId]);
        $nextPos = (int) $maxStmt->fetchColumn() + 1;

        try {
            $pdo->prepare(
                'INSERT INTO custom_list_levels
                    (custom_list_id, demon_id, custom_name, custom_creator, custom_level_id, custom_video_url, position, note)
                 VALUES
                    (:lid, NULL, :cname, :ccr, :clid, :cvid, :pos, :note)'
            )->execute([
                ':lid' => $listId,
                ':cname' => mb_substr($name, 0, 120, 'UTF-8'),
                ':ccr' => $creator !== '' ? mb_substr($creator, 0, 120, 'UTF-8') : null,
                ':clid' => $levelId !== '' ? mb_substr($levelId, 0, 32, 'UTF-8') : null,
                ':cvid' => $videoUrl,
                ':pos' => $nextPos,
                ':note' => $note !== '' ? mb_substr($note, 0, 255, 'UTF-8') : null,
            ]);
            return ['ok' => true];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'Run migration 010 to enable custom levels in Custom Lists.'];
        }
    }

    public function removeLevel(string $slug, int $ownerUserId, int $demonId, int $entryId = 0): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return false;
        }

        $listId = (int) $list['id'];
        if ($entryId > 0) {
            $pdo->prepare('DELETE FROM custom_list_levels WHERE custom_list_id = :lid AND id = :eid')
                ->execute([':lid' => $listId, ':eid' => $entryId]);
        } else {
            $pdo->prepare('DELETE FROM custom_list_levels WHERE custom_list_id = :lid AND demon_id = :did')
                ->execute([':lid' => $listId, ':did' => $demonId]);
        }
        $this->renumber($pdo, $listId);
        return true;
    }

    public function moveLevel(string $slug, int $ownerUserId, int $demonId, string $direction, int $entryId = 0): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return false;
        }

        $listId = (int) $list['id'];
        $rows = $pdo->prepare('SELECT id, demon_id, position FROM custom_list_levels WHERE custom_list_id = :lid ORDER BY position ASC, id ASC');
        $rows->execute([':lid' => $listId]);
        $entries = $rows->fetchAll();

        $idx = null;
        foreach ($entries as $i => $e) {
            if (($entryId > 0 && (int) $e['id'] === $entryId) || ($entryId === 0 && (int) ($e['demon_id'] ?? 0) === $demonId)) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            return false;
        }

        $swapIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (!isset($entries[$swapIdx])) {
            return false;
        }

        $tmp = $entries[$idx];
        $entries[$idx] = $entries[$swapIdx];
        $entries[$swapIdx] = $tmp;

        $upd = $pdo->prepare('UPDATE custom_list_levels SET position = :p WHERE id = :id');
        foreach ($entries as $pos => $entry) {
            $upd->execute([':p' => $pos + 1, ':id' => (int) $entry['id']]);
        }
        return true;
    }

    public function updateMeta(string $slug, int $ownerUserId, array $input): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return false;
        }

        $title = trim((string) ($input['title'] ?? $list['title']));
        if ($title === '') {
            $title = (string) $list['title'];
        }
        $desc = trim((string) ($input['description'] ?? ''));
        $vis = (string) ($input['visibility'] ?? $list['visibility']);
        if (!in_array($vis, ['public', 'unlisted'], true)) {
            $vis = 'public';
        }

        $upd = $pdo->prepare('UPDATE custom_lists SET title = :t, description = :d, visibility = :v WHERE id = :id');
        return $upd->execute([
            ':t' => mb_substr($title, 0, 120, 'UTF-8'),
            ':d' => $desc !== '' ? mb_substr($desc, 0, 1000, 'UTF-8') : null,
            ':v' => $vis,
            ':id' => (int) $list['id'],
        ]);
    }

    public function deleteList(string $slug, int $ownerUserId): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $list = $this->ownedList($pdo, $slug, $ownerUserId);
        if ($list === null) {
            return false;
        }
        return $pdo->prepare('DELETE FROM custom_lists WHERE id = :id')->execute([':id' => (int) $list['id']]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function ownedList(\PDO $pdo, string $slug, int $ownerUserId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM custom_lists WHERE slug = :s AND owner_user_id = :u LIMIT 1');
        $stmt->execute([':s' => $slug, ':u' => $ownerUserId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    private function renumber(\PDO $pdo, int $listId): void
    {
        $stmt = $pdo->prepare('SELECT id FROM custom_list_levels WHERE custom_list_id = :lid ORDER BY position ASC, id ASC');
        $stmt->execute([':lid' => $listId]);
        $upd = $pdo->prepare('UPDATE custom_list_levels SET position = :p WHERE id = :id');
        $pos = 1;
        foreach ($stmt->fetchAll() as $row) {
            $upd->execute([':p' => $pos++, ':id' => (int) $row['id']]);
        }
    }
}
