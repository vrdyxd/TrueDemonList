<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Security;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Idempotent Legacy Database -> Clean v2 Database Importer.
 *
 * Uses legacy_*_id columns so repeated runs (e.g. after InfinityFree soft time guard)
 * safely skip already-imported records and resume from where they paused.
 */
final class LegacyImporter
{
    public function __construct(
        private readonly PDO $legacyPdo,
        private readonly PDO $targetPdo,
        private readonly int $maxSecondsGuard = 18
    ) {
    }

    public static function createLegacyPdo(): PDO
    {
        $cfg = (array) Config::get('legacy_db', []);
        if (empty($cfg['host']) || empty($cfg['database'])) {
            // Optional fallback to local gitignored backup of old config.php
            $backupPath = Config::rootPath('config/legacy_config.bak.php');
            if (is_file($backupPath)) {
                $old = require $backupPath;
                if (is_array($old) && isset($old['db']) && is_array($old['db'])) {
                    $cfg = $old['db'];
                }
            }
        }

        if (empty($cfg['host']) || empty($cfg['database'])) {
            throw new RuntimeException('Legacy DB credentials are not configured in config/local.php (legacy_db).');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) $cfg['host'],
            (int) ($cfg['port'] ?? 3306),
            (string) $cfg['database'],
            (string) ($cfg['charset'] ?? 'utf8mb4')
        );

        return new PDO($dsn, (string) ($cfg['username'] ?? ''), (string) ($cfg['password'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /**
     * @return array{logs: list<string>, counts: array<string, int>, stopped_early: bool}
     */
    public function run(bool $dryRun = false): array
    {
        $started = microtime(true);
        $logs = [$dryRun ? '[DRY-RUN] Counting legacy records (no writes).' : '[START] Migrating legacy DB into clean v2 DB.'];
        $counts = [
            'users' => 0,
            'demons' => 0,
            'completions' => 0,
            'submissions' => 0,
            'position_history' => 0,
            'badges' => 0,
            'user_badges' => 0,
            'level_info' => 0,
            'app_settings' => 0,
        ];
        $stopped = false;

        $timeExpired = function () use ($started): bool {
            return $this->maxSecondsGuard > 0 && (microtime(true) - $started) >= $this->maxSecondsGuard;
        };

        // 1. Users
        $oldUsers = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM users ORDER BY id ASC');
        $userIdMap = $this->loadLegacyMap('users', 'legacy_user_id');
        $usernameMap = $this->loadUsernameMap();

        if (!$dryRun) {
            $insUser = $this->targetPdo->prepare(
                'INSERT IGNORE INTO users
                    (username, display_name, email, password_hash, role, country_code, youtube_channel,
                     discord_user_id, discord_username, points, bonus_points, is_banned, comments_disabled,
                     legacy_user_id, created_at)
                 VALUES
                    (:u, :dn, :e, :ph, :role, :cc, :yt, :did, :dun, :pts, :bpts, :ban, :cdis, :lid, :cat)'
            );
        }

        foreach ($oldUsers as $u) {
            $oldId = (int) $u['id'];
            if (isset($userIdMap[$oldId])) {
                continue;
            }
            if ($timeExpired()) {
                $stopped = true;
                break;
            }
            $counts['users']++;
            if ($dryRun) {
                continue;
            }

            $role = in_array((string) ($u['role'] ?? 'player'), ['player', 'list_helper', 'list_editor', 'owner'], true)
                ? (string) $u['role']
                : ((string) ($u['role'] ?? '') === 'admin' ? 'owner' : 'player');

            $insUser->execute([
                ':u' => (string) $u['username'],
                ':dn' => !empty($u['display_name']) ? (string) $u['display_name'] : null,
                ':e' => !empty($u['email']) ? (string) $u['email'] : null,
                ':ph' => (string) $u['password_hash'],
                ':role' => $role,
                ':cc' => !empty($u['country_code']) ? strtoupper((string) $u['country_code']) : null,
                ':yt' => !empty($u['youtube_channel']) ? (string) $u['youtube_channel'] : null,
                ':did' => !empty($u['discord_user_id']) ? (string) $u['discord_user_id'] : null,
                ':dun' => !empty($u['discord_username']) ? (string) $u['discord_username'] : null,
                ':pts' => (float) ($u['points'] ?? 0.0),
                ':bpts' => (float) ($u['bonus_points'] ?? 0.0),
                ':ban' => !empty($u['is_banned']) ? 1 : 0,
                ':cdis' => !empty($u['comments_disabled']) ? 1 : 0,
                ':lid' => $oldId,
                ':cat' => (string) ($u['created_at'] ?? date('Y-m-d H:i:s')),
            ]);

            $newId = (int) $this->targetPdo->lastInsertId();
            if ($newId > 0) {
                $userIdMap[$oldId] = $newId;
                $usernameMap[mb_strtolower((string) $u['username'], 'UTF-8')] = $newId;
            }
        }
        $logs[] = sprintf('[USERS] Processed %d new user(s).', $counts['users']);

        // 2. Demons
        $demonIdMap = $this->loadLegacyMap('demons', 'legacy_demon_id');
        if (!$stopped) {
            $oldDemons = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM demons ORDER BY position ASC');
            if (!$dryRun) {
                $insDemon = $this->targetPdo->prepare(
                    'INSERT IGNORE INTO demons
                        (position, name, slug, difficulty, requirement, creator, creator_more, publisher,
                         publisher_user_id, verifier, verifier_user_id, video_url, thumbnail_url, level_id,
                         level_length, song, object_count, description, legacy, legacy_demon_id, created_at)
                     VALUES
                        (:pos, :name, :slug, :diff, :req, :creator, :cmore, :pub, :puid, :ver, :vuid,
                         :vid, :thumb, :lid, :llen, :song, :objs, :desc, :leg, :ldid, :cat)'
                );
            }

            foreach ($oldDemons as $d) {
                $oldId = (int) $d['id'];
                if (isset($demonIdMap[$oldId])) {
                    continue;
                }
                if ($timeExpired()) {
                    $stopped = true;
                    break;
                }
                $counts['demons']++;
                if ($dryRun) {
                    continue;
                }

                $pubUid = !empty($d['publisher_user_id']) ? ($userIdMap[(int) $d['publisher_user_id']] ?? null) : null;
                $verUid = !empty($d['verifier_user_id']) ? ($userIdMap[(int) $d['verifier_user_id']] ?? null) : null;
                $slug = Security::slugify((string) $d['name'], 'demon') . '-' . $oldId;

                $insDemon->execute([
                    ':pos' => (int) $d['position'],
                    ':name' => (string) $d['name'],
                    ':slug' => $slug,
                    ':diff' => (string) ($d['difficulty'] ?? 'Extreme Demon'),
                    ':req' => max(1, min(100, (int) ($d['requirement'] ?? 100))),
                    ':creator' => $d['creator'] ?? null,
                    ':cmore' => $d['creator_more'] ?? null,
                    ':pub' => (string) ($d['publisher'] ?? 'Unknown'),
                    ':puid' => $pubUid,
                    ':ver' => $d['verifier'] ?? null,
                    ':vuid' => $verUid,
                    ':vid' => (string) ($d['video_url'] ?? ''),
                    ':thumb' => $d['thumbnail_url'] ?? null,
                    ':lid' => $d['level_id'] ?? null,
                    ':llen' => $d['level_length'] ?? null,
                    ':song' => $d['song'] ?? null,
                    ':objs' => isset($d['object_count']) ? (int) $d['object_count'] : null,
                    ':desc' => $d['description'] ?? null,
                    ':leg' => !empty($d['legacy']) ? 1 : 0,
                    ':ldid' => $oldId,
                    ':cat' => (string) ($d['created_at'] ?? date('Y-m-d H:i:s')),
                ]);
                $newDid = (int) $this->targetPdo->lastInsertId();
                if ($newDid > 0) {
                    $demonIdMap[$oldId] = $newDid;
                }
            }
            $logs[] = sprintf('[DEMONS] Processed %d new level(s).', $counts['demons']);
        }

        // 3. Completions
        if (!$stopped) {
            $oldComps = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM completions ORDER BY id ASC');
            $compMap = $this->loadLegacyMap('completions', 'legacy_completion_id');

            if (!$dryRun) {
                $insComp = $this->targetPdo->prepare(
                    'INSERT IGNORE INTO completions
                        (demon_id, user_id, player_name, video_url, progress, placement, notes, legacy_completion_id, created_at)
                     VALUES
                        (:did, :uid, :pname, :vid, :prog, :plc, :notes, :lcid, :cat)'
                );
            }

            foreach ($oldComps as $c) {
                $oldCid = (int) $c['id'];
                if (isset($compMap[$oldCid])) {
                    continue;
                }
                $newDemonId = $demonIdMap[(int) $c['demon_id']] ?? null;
                if ($newDemonId === null) {
                    continue;
                }
                if ($timeExpired()) {
                    $stopped = true;
                    break;
                }
                $counts['completions']++;
                if ($dryRun) {
                    continue;
                }

                $playerName = trim((string) ($c['player'] ?? ''));
                $matchedUid = $usernameMap[mb_strtolower($playerName, 'UTF-8')] ?? null;

                $insComp->execute([
                    ':did' => $newDemonId,
                    ':uid' => $matchedUid,
                    ':pname' => $playerName !== '' ? $playerName : 'Unknown',
                    ':vid' => (string) ($c['video_url'] ?? ''),
                    ':prog' => max(1, min(100, (int) ($c['progress'] ?? 100))),
                    ':plc' => isset($c['placement']) ? (int) $c['placement'] : null,
                    ':notes' => $c['notes'] ?? null,
                    ':lcid' => $oldCid,
                    ':cat' => (string) ($c['created_at'] ?? date('Y-m-d H:i:s')),
                ]);
            }
            $logs[] = sprintf('[COMPLETIONS] Processed %d new record(s).', $counts['completions']);
        }

        // 4. Submissions
        if (!$stopped) {
            $oldSubs = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM submissions ORDER BY id ASC');
            $subMap = $this->loadLegacyMap('submissions', 'legacy_submission_id');
            if (!$dryRun) {
                $insSub = $this->targetPdo->prepare(
                    'INSERT IGNORE INTO submissions
                        (type, demon_name, difficulty, publisher, player_name, submitted_by_user_id,
                         video_url, raw_footage_url, platform, refresh_rate, progress, notes, status,
                         review_note, legacy_submission_id, created_at, reviewed_at)
                     VALUES
                        (:type, :dname, :diff, :pub, :pname, :uid, :vid, :raw, :plat, :fps, :prog, :notes, :st, :rnote, :lsid, :cat, :rat)'
                );
            }

            foreach ($oldSubs as $s) {
                $oldSid = (int) $s['id'];
                if (isset($subMap[$oldSid])) {
                    continue;
                }
                if ($timeExpired()) {
                    $stopped = true;
                    break;
                }
                $counts['submissions']++;
                if ($dryRun) {
                    continue;
                }

                $uid = !empty($s['submitted_by_user_id']) ? ($userIdMap[(int) $s['submitted_by_user_id']] ?? null) : null;
                $insSub->execute([
                    ':type' => (string) ($s['type'] ?? 'completion'),
                    ':dname' => (string) ($s['demon_name'] ?? ''),
                    ':diff' => $s['difficulty'] ?? null,
                    ':pub' => $s['publisher'] ?? null,
                    ':pname' => $s['player'] ?? null,
                    ':uid' => $uid,
                    ':vid' => $s['video_url'] ?? null,
                    ':raw' => $s['raw_footage_url'] ?? null,
                    ':plat' => $s['platform'] ?? null,
                    ':fps' => isset($s['refresh_rate']) ? (int) $s['refresh_rate'] : null,
                    ':prog' => isset($s['progress']) ? (int) $s['progress'] : null,
                    ':notes' => $s['notes'] ?? null,
                    ':st' => (string) ($s['status'] ?? 'pending'),
                    ':rnote' => $s['review_note'] ?? null,
                    ':lsid' => $oldSid,
                    ':cat' => (string) ($s['created_at'] ?? date('Y-m-d H:i:s')),
                    ':rat' => $s['reviewed_at'] ?? null,
                ]);
            }
            $logs[] = sprintf('[SUBMISSIONS] Processed %d new submission(s).', $counts['submissions']);
        }

        // 5. Position History (demon_position_history -> position_history)
        if (!$stopped) {
            $oldHist = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM demon_position_history ORDER BY id ASC');
            $existingHistCount = (int) $this->targetPdo->query('SELECT COUNT(*) FROM position_history')->fetchColumn();
            if ($existingHistCount === 0 && $oldHist !== []) {
                if (!$dryRun) {
                    $insHist = $this->targetPdo->prepare(
                        'INSERT INTO position_history (demon_id, old_position, new_position, action, changed_by_user_id, note, created_at)
                         VALUES (:did, :op, :np, :act, :uid, :note, :cat)'
                    );
                }
                foreach ($oldHist as $h) {
                    $newDid = $demonIdMap[(int) $h['demon_id']] ?? null;
                    if ($newDid === null) continue;
                    $counts['position_history']++;
                    if ($dryRun) continue;
                    $uid = !empty($h['changed_by_user_id']) ? ($userIdMap[(int) $h['changed_by_user_id']] ?? null) : null;
                    $insHist->execute([
                        ':did' => $newDid,
                        ':op' => $h['old_position'] !== null ? (int) $h['old_position'] : null,
                        ':np' => (int) $h['new_position'],
                        ':act' => $h['old_position'] === null ? 'added' : 'moved',
                        ':uid' => $uid,
                        ':note' => $h['note'] ?? null,
                        ':cat' => (string) ($h['created_at'] ?? date('Y-m-d H:i:s')),
                    ]);
                }
            }
            $logs[] = sprintf('[POSITION_HISTORY] Processed %d row(s).', $counts['position_history']);
        }

        // 6. Badges, User Badges, Level Info & App Settings
        if (!$stopped && !$dryRun) {
            $oldBadges = $this->safeFetchAll($this->legacyPdo, 'SELECT * FROM badges');
            $badgeIdMap = [];
            $bIns = $this->targetPdo->prepare(
                'INSERT IGNORE INTO badges (name, description, image_url, color, text_color, is_active) VALUES (:n, :d, :i, :c, :tc, :a)'
            );
            foreach ($oldBadges as $b) {
                $bIns->execute([
                    ':n' => (string) $b['name'], ':d' => $b['description'] ?? null,
                    ':i' => $b['image_url'] ?? null, ':c' => (string) ($b['color'] ?? '#465A7A'),
                    ':tc' => (string) ($b['text_color'] ?? '#FFFFFF'), ':a' => !empty($b['is_active']) ? 1 : 0,
                ]);
                $counts['badges']++;
            }
            foreach ($this->targetPdo->query('SELECT id, name FROM badges')->fetchAll() as $tb) {
                foreach ($oldBadges as $ob) {
                    if ($ob['name'] === $tb['name']) {
                        $badgeIdMap[(int) $ob['id']] = (int) $tb['id'];
                    }
                }
            }
            $ubIns = $this->targetPdo->prepare('INSERT IGNORE INTO user_badges (user_id, badge_id, assigned_at) VALUES (:u, :b, :at)');
            foreach ($this->safeFetchAll($this->legacyPdo, 'SELECT * FROM user_badges') as $ub) {
                $nu = $userIdMap[(int) $ub['user_id']] ?? null;
                $nb = $badgeIdMap[(int) $ub['badge_id']] ?? null;
                if ($nu && $nb) {
                    $ubIns->execute([':u' => $nu, ':b' => $nb, ':at' => (string) ($ub['assigned_at'] ?? date('Y-m-d H:i:s'))]);
                    $counts['user_badges']++;
                }
            }

            $infoIns = $this->targetPdo->prepare(
                'INSERT IGNORE INTO demon_level_info_values (demon_id, row_key, row_value) VALUES (:d, :k, :v)'
            );
            foreach ($this->safeFetchAll($this->legacyPdo, 'SELECT * FROM demon_level_info_values') as $iv) {
                $nd = $demonIdMap[(int) $iv['demon_id']] ?? null;
                if ($nd) {
                    $infoIns->execute([':d' => $nd, ':k' => (string) $iv['row_key'], ':v' => (string) $iv['row_value']]);
                    $counts['level_info']++;
                }
            }

            $setIns = $this->targetPdo->prepare('INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (:k, :v)');
            foreach ($this->safeFetchAll($this->legacyPdo, 'SELECT * FROM app_settings') as $st) {
                $setIns->execute([':k' => (string) $st['setting_key'], ':v' => (string) $st['setting_value']]);
                $counts['app_settings']++;
            }

            // Recalculate points with the updated scoring formula
            $sync = (new StatsService())->syncUserPoints($this->targetPdo);
            $logs[] = sprintf('[POINTS] Synced %d user(s), updated %d score(s).', $sync['processed'], $sync['updated']);
        }

        if ($stopped) {
            $logs[] = '[PAUSE] Soft execution-time guard reached. Re-run to import remaining rows safely.';
        } else {
            $logs[] = '[DONE] Legacy import completed cleanly.';
        }

        return ['logs' => $logs, 'counts' => $counts, 'stopped_early' => $stopped];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function safeFetchAll(PDO $pdo, string $sql): array
    {
        try {
            return $pdo->query($sql)->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, int>
     */
    private function loadLegacyMap(string $table, string $legacyCol): array
    {
        $map = [];
        try {
            $rows = $this->targetPdo->query("SELECT id, {$legacyCol} FROM {$table} WHERE {$legacyCol} IS NOT NULL")->fetchAll();
            foreach ($rows as $r) {
                $map[(int) $r[$legacyCol]] = (int) $r['id'];
            }
        } catch (Throwable) {
        }
        return $map;
    }

    /**
     * @return array<string, int>
     */
    private function loadUsernameMap(): array
    {
        $map = [];
        try {
            foreach ($this->targetPdo->query('SELECT id, username FROM users')->fetchAll() as $r) {
                $map[mb_strtolower((string) $r['username'], 'UTF-8')] = (int) $r['id'];
            }
        } catch (Throwable) {
        }
        return $map;
    }
}
