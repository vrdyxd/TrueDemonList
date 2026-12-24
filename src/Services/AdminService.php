<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Security;
use PDO;
use Throwable;

/**
 * Unified Admin Service with strict RBAC:
 *  - list_helper: review submissions
 *  - list_editor: manage levels (with banners & tags), tags, achievements, clans, packs, users (ban/bonus)
 *  - owner: change roles, manage UI translation overrides, bot API tokens, and migrations
 */
final class AdminService
{
    public static function canReview(?array $user): bool
    {
        return AuthService::isStaff($user);
    }

    public static function canEdit(?array $user): bool
    {
        return $user !== null && in_array((string) ($user['role'] ?? ''), ['list_editor', 'owner'], true);
    }

    public static function isOwner(?array $user): bool
    {
        return $user !== null && (string) ($user['role'] ?? '') === 'owner';
    }

    /**
     * Load summary counts + active section data for /admin.
     *
     * @return array<string, mixed>
     */
    public function dashboardData(string $section, ?int $editLevelId = null, string $userQuery = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'counts' => []];
        }

        try {
            $counts = [
                'pending_submissions' => (int) $pdo->query("SELECT COUNT(*) FROM submissions WHERE status = 'pending'")->fetchColumn(),
                'levels' => (int) $pdo->query('SELECT COUNT(*) FROM demons')->fetchColumn(),
                'users' => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                'clans' => (int) $pdo->query('SELECT COUNT(*) FROM clans')->fetchColumn(),
                'achievements' => (int) $pdo->query('SELECT COUNT(*) FROM achievements')->fetchColumn(),
                'packs' => (int) $pdo->query('SELECT COUNT(*) FROM packs')->fetchColumn(),
            ];

            $payload = ['db_connected' => true, 'counts' => $counts];

            if ($section === 'submissions') {
                $subs = $pdo->query(
                    "SELECT s.*, d.position AS demon_position, u.username AS submitter_username, u.display_name AS submitter_display_name
                     FROM submissions s
                     LEFT JOIN demons d ON d.id = s.demon_id
                     LEFT JOIN users u ON u.id = s.submitted_by_user_id
                     ORDER BY FIELD(s.status, 'pending', 'approved', 'rejected'), s.created_at DESC
                     LIMIT 80"
                )->fetchAll();
                // Flag duplicate video URLs & Anti-Cheat Anomalous Skill Jumps (Items 42 & 43)
                $vidCounts = [];
                foreach ($subs as $s) {
                    $v = strtolower(trim((string) ($s['video_url'] ?? '')));
                    if ($v !== '') $vidCounts[$v] = ($vidCounts[$v] ?? 0) + 1;
                }
                $hardestCache = [];
                $hStmt = $pdo->prepare(
                    'SELECT MIN(d.position) FROM completions c INNER JOIN demons d ON d.id = c.demon_id WHERE c.user_id = :u AND c.progress >= 100'
                );
                foreach ($subs as &$s) {
                    $v = strtolower(trim((string) ($s['video_url'] ?? '')));
                    $s['is_duplicate_video'] = $v !== '' && ($vidCounts[$v] ?? 0) > 1;
                    $s['video_embed'] = Security::youtubeEmbedUrl((string) ($s['video_url'] ?? ''));
                    $s['anomaly_warning'] = '';

                    if (($s['type'] ?? '') === 'completion' && ($s['status'] ?? '') === 'pending' && !empty($s['demon_position'])) {
                        $subRank = (int) $s['demon_position'];
                        $subUid = !empty($s['submitted_by_user_id']) ? (int) $s['submitted_by_user_id'] : 0;
                        if ($subUid > 0) {
                            if (!array_key_exists($subUid, $hardestCache)) {
                                $hStmt->execute([':u' => $subUid]);
                                $hv = $hStmt->fetchColumn();
                                $hardestCache[$subUid] = ($hv !== false && $hv !== null) ? (int) $hv : null;
                            }
                            $bestRank = $hardestCache[$subUid];
                            if ($bestRank === null && $subRank <= 25) {
                                $s['anomaly_warning'] = "Anomaly: Top-{$subRank} with no prior beaten levels (Raw Footage required)";
                            } elseif ($bestRank !== null && ($bestRank - $subRank) >= 35) {
                                $jump = $bestRank - $subRank;
                                $s['anomaly_warning'] = "Anomaly: +{$jump} rank jump (Hardest #{$bestRank} -> #{$subRank}) — check Raw Footage";
                            }
                        } elseif ($subRank <= 25) {
                            $s['anomaly_warning'] = "Anomaly: Guest Top-{$subRank} record (Raw Footage required)";
                        }
                    }
                }
                unset($s);
                $payload['submissions'] = $subs;
                $payload['staff_applications'] = [];
                try {
                    $payload['staff_applications'] = $pdo->query(
                        "SELECT * FROM staff_applications
                         ORDER BY FIELD(status, 'pending', 'approved', 'rejected'), created_at DESC
                         LIMIT 50"
                    )->fetchAll();
                } catch (Throwable) {
                }
            } elseif ($section === 'records') {
                $qRec = trim($userQuery);
                if ($qRec !== '') {
                    $rs = $pdo->prepare(
                        'SELECT c.*, d.position AS demon_position, d.name AS demon_name, u.username AS linked_username
                         FROM completions c
                         INNER JOIN demons d ON d.id = c.demon_id
                         LEFT JOIN users u ON u.id = c.user_id
                         WHERE c.player_name LIKE :q1 OR d.name LIKE :q2 OR u.username LIKE :q3
                         ORDER BY c.created_at DESC
                         LIMIT 100'
                    );
                    $lk = '%' . $qRec . '%';
                    $rs->execute([':q1' => $lk, ':q2' => $lk, ':q3' => $lk]);
                    $payload['records'] = $rs->fetchAll();
                } else {
                    $payload['records'] = $pdo->query(
                        'SELECT c.*, d.position AS demon_position, d.name AS demon_name, u.username AS linked_username
                         FROM completions c
                         INNER JOIN demons d ON d.id = c.demon_id
                         LEFT JOIN users u ON u.id = c.user_id
                         ORDER BY c.created_at DESC
                         LIMIT 100'
                    )->fetchAll();
                }
                $payload['orphan_count'] = (int) $pdo->query('SELECT COUNT(*) FROM completions WHERE user_id IS NULL')->fetchColumn();
                $payload['all_levels'] = $pdo->query('SELECT id, position, name, requirement FROM demons ORDER BY position ASC')->fetchAll();
            } elseif ($section === 'pending') {
                $payload['pending_levels'] = (new ExpansionService())->pendingLevels(false)['items'];
                $payload['pending_submissions_demons'] = (new ExpansionService())->pendingLevels(false)['submissions'];
            } elseif ($section === 'upcoming') {
                $payload['upcoming'] = (new ExpansionService())->upcomingDemons(false)['items'];
            } elseif ($section === 'levels') {
                $hasBanner = $this->hasBannerColumns($pdo);
                $bCols = $hasBanner
                    ? 'd.banner_url, d.banner_animated_url, d.banner_position'
                    : 'NULL AS banner_url, NULL AS banner_animated_url, "center" AS banner_position';
                $payload['levels'] = $pdo->query(
                    "SELECT d.id, d.position, d.name, d.publisher, d.verifier, d.requirement,
                            d.creator, d.creator_more, d.video_url, d.thumbnail_url, {$bCols},
                            d.level_id, d.level_password, d.level_length, d.object_count,
                            d.gd_version, d.song, d.description, d.legacy
                     FROM demons d
                     ORDER BY d.position ASC"
                )->fetchAll();
                $payload['all_tags'] = (new LevelRepository())->listAllTags();
                $payload['edit_level'] = null;
                $payload['edit_level_tags'] = [];

                if ($editLevelId !== null && $editLevelId > 0) {
                    foreach ($payload['levels'] as $lv) {
                        if ((int) $lv['id'] === $editLevelId) {
                            $payload['edit_level'] = $lv;
                            break;
                        }
                    }
                    $tStmt = $pdo->prepare('SELECT tag_id FROM demon_tags WHERE demon_id = :d');
                    $tStmt->execute([':d' => $editLevelId]);
                    $payload['edit_level_tags'] = array_map('intval', $tStmt->fetchAll(PDO::FETCH_COLUMN));
                }
            } elseif ($section === 'tags') {
                $payload['tags'] = $pdo->query(
                    'SELECT id, category, slug, name, color, sort_order, is_active,
                            (SELECT COUNT(*) FROM demon_tags dt WHERE dt.tag_id = tags.id) AS usage_count
                     FROM tags
                     ORDER BY FIELD(category, "version", "length", "gameplay", "mode", "other"), sort_order ASC, name ASC'
                )->fetchAll();
            } elseif ($section === 'achievements') {
                $payload['achievements'] = $pdo->query(
                    'SELECT a.*, (SELECT COUNT(*) FROM user_achievements ua WHERE ua.achievement_id = a.id) AS holders_count
                     FROM achievements a
                     ORDER BY a.created_at DESC'
                )->fetchAll();
            } elseif ($section === 'clans') {
                $payload['clans'] = $pdo->query(
                    "SELECT c.*, u.username AS owner_username,
                            (SELECT COUNT(*) FROM clan_members cm WHERE cm.clan_id = c.id AND cm.status = 'active') AS member_count
                     FROM clans c
                     INNER JOIN users u ON u.id = c.owner_user_id
                     ORDER BY c.created_at DESC
                     LIMIT 100"
                )->fetchAll();
            } elseif ($section === 'packs') {
                $payload['packs'] = (new StatsService())->approvedPacks(null);
                $payload['all_levels'] = $pdo->query('SELECT id, position, name FROM demons ORDER BY position ASC')->fetchAll();
            } elseif ($section === 'users') {
                if (trim($userQuery) !== '') {
                    $uStmt = $pdo->prepare(
                        'SELECT id, username, display_name, role, country_code, points, bonus_points, is_banned, created_at
                         FROM users
                         WHERE username LIKE :q1 OR display_name LIKE :q2 OR email LIKE :q3
                         ORDER BY points DESC, id ASC
                         LIMIT 80'
                    );
                    $likeU = '%' . trim($userQuery) . '%';
                    $uStmt->execute([':q1' => $likeU, ':q2' => $likeU, ':q3' => $likeU]);
                    $payload['users'] = $uStmt->fetchAll();
                } else {
                    $payload['users'] = $pdo->query(
                        'SELECT id, username, display_name, role, country_code, points, bonus_points, is_banned, created_at
                         FROM users
                         ORDER BY FIELD(role, "owner", "list_editor", "list_helper", "player"), points DESC
                         LIMIT 80'
                    )->fetchAll();
                }
            } elseif ($section === 'staff_activity') {
                $staffRows = $pdo->query(
                    "SELECT id, username, display_name, role
                     FROM users
                     WHERE role IN ('owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper')
                     ORDER BY FIELD(role, 'owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper'), id ASC"
                )->fetchAll();

                $revMap = [];
                $revQ = $pdo->query(
                    "SELECT reviewed_by_user_id AS uid,
                            COUNT(*) AS rev_total,
                            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS rev_approved,
                            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rev_rejected,
                            SUM(CASE WHEN reviewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS rev_7d,
                            SUM(CASE WHEN reviewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS rev_30d,
                            AVG(CASE WHEN reviewed_at IS NOT NULL AND reviewed_at >= created_at THEN TIMESTAMPDIFF(MINUTE, created_at, reviewed_at) ELSE NULL END) AS avg_wait_min,
                            MAX(reviewed_at) AS last_review_at
                     FROM submissions
                     WHERE reviewed_by_user_id IS NOT NULL AND status IN ('approved', 'rejected')
                     GROUP BY reviewed_by_user_id"
                );
                foreach ($revQ->fetchAll() as $rr) {
                    $revMap[(int) $rr['uid']] = $rr;
                }

                $auditMap = [];
                try {
                    $auQ = $pdo->query(
                        'SELECT actor_user_id AS uid,
                                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS audit_7d,
                                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS audit_30d,
                                MAX(created_at) AS last_audit_at
                         FROM audit_logs
                         WHERE actor_user_id IS NOT NULL
                         GROUP BY actor_user_id'
                    );
                    foreach ($auQ->fetchAll() as $ar) {
                        $auditMap[(int) $ar['uid']] = $ar;
                    }
                } catch (Throwable) {
                }

                $members = [];
                $maxRev30 = 1;
                foreach ($staffRows as $sr) {
                    $sid = (int) $sr['id'];
                    $rv = $revMap[$sid] ?? [];
                    $au = $auditMap[$sid] ?? [];
                    $r7 = (int) ($rv['rev_7d'] ?? 0);
                    $r30 = (int) ($rv['rev_30d'] ?? 0);
                    $rTot = (int) ($rv['rev_total'] ?? 0);
                    $rApp = (int) ($rv['rev_approved'] ?? 0);
                    $rRej = (int) ($rv['rev_rejected'] ?? 0);
                    $maxRev30 = max($maxRev30, $r30);

                    $lastRev = isset($rv['last_review_at']) ? (string) $rv['last_review_at'] : '';
                    $lastAud = isset($au['last_audit_at']) ? (string) $au['last_audit_at'] : '';
                    $lastActive = $lastRev >= $lastAud ? $lastRev : $lastAud;
                    $inactiveDays = null;
                    if ($lastActive !== '') {
                        $ts = strtotime($lastActive);
                        if ($ts !== false) {
                            $inactiveDays = max(0, (int) floor((time() - $ts) / 86400));
                        }
                    }

                    $members[] = [
                        'id' => $sid,
                        'username' => (string) $sr['username'],
                        'display_name' => (string) ($sr['display_name'] ?: $sr['username']),
                        'role' => (string) $sr['role'],
                        'rev_7d' => $r7,
                        'rev_30d' => $r30,
                        'rev_total' => $rTot,
                        'rev_approved' => $rApp,
                        'rev_rejected' => $rRej,
                        'approval_rate' => $rTot > 0 ? round(($rApp / $rTot) * 100, 1) : null,
                        'avg_wait_min' => isset($rv['avg_wait_min']) && $rv['avg_wait_min'] !== null ? round((float) $rv['avg_wait_min'], 1) : null,
                        'audit_7d' => (int) ($au['audit_7d'] ?? 0),
                        'audit_30d' => (int) ($au['audit_30d'] ?? 0),
                        'last_active' => $lastActive,
                        'inactive_days' => $inactiveDays,
                    ];
                }
                usort($members, static fn (array $a, array $b): int => ($b['rev_30d'] <=> $a['rev_30d']) ?: ($b['audit_30d'] <=> $a['audit_30d']) ?: ($b['rev_total'] <=> $a['rev_total']));

                $qSummary = $pdo->query(
                    "SELECT
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_now,
                        MIN(CASE WHEN status = 'pending' THEN created_at ELSE NULL END) AS oldest_pending_at,
                        SUM(CASE WHEN status IN ('approved', 'rejected') AND reviewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS reviewed_7d,
                        SUM(CASE WHEN status IN ('approved', 'rejected') AND reviewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS reviewed_30d,
                        AVG(CASE WHEN status IN ('approved', 'rejected') AND reviewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND reviewed_at >= created_at
                                 THEN TIMESTAMPDIFF(MINUTE, created_at, reviewed_at) ELSE NULL END) AS avg_wait_30d_min
                     FROM submissions"
                )->fetch() ?: [];

                $oldestWaitMin = null;
                if (!empty($qSummary['oldest_pending_at'])) {
                    $oTs = strtotime((string) $qSummary['oldest_pending_at']);
                    if ($oTs !== false) {
                        $oldestWaitMin = max(0, (int) round((time() - $oTs) / 60));
                    }
                }

                // 14-day daily moderation timeline
                $dailyRaw = [];
                $dQ = $pdo->query(
                    "SELECT DATE(reviewed_at) AS day,
                            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
                            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected
                     FROM submissions
                     WHERE status IN ('approved', 'rejected') AND reviewed_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
                     GROUP BY DATE(reviewed_at)
                     ORDER BY day ASC"
                );
                foreach ($dQ->fetchAll() as $dr) {
                    $dailyRaw[(string) $dr['day']] = [
                        'approved' => (int) ($dr['approved'] ?? 0),
                        'rejected' => (int) ($dr['rejected'] ?? 0),
                    ];
                }
                $dailySeries = [];
                $dailyMax = 1;
                for ($i = 13; $i >= 0; $i--) {
                    $dayKey = date('Y-m-d', strtotime("-{$i} days"));
                    $app = $dailyRaw[$dayKey]['approved'] ?? 0;
                    $rej = $dailyRaw[$dayKey]['rejected'] ?? 0;
                    $tot = $app + $rej;
                    $dailyMax = max($dailyMax, $tot);
                    $dailySeries[] = [
                        'day' => $dayKey,
                        'label' => date('d.m', strtotime($dayKey)),
                        'approved' => $app,
                        'rejected' => $rej,
                        'total' => $tot,
                    ];
                }

                $payload['staff_activity'] = [
                    'summary' => [
                        'pending_now' => (int) ($qSummary['pending_now'] ?? 0),
                        'reviewed_7d' => (int) ($qSummary['reviewed_7d'] ?? 0),
                        'reviewed_30d' => (int) ($qSummary['reviewed_30d'] ?? 0),
                        'avg_wait_30d_min' => isset($qSummary['avg_wait_30d_min']) && $qSummary['avg_wait_30d_min'] !== null
                            ? round((float) $qSummary['avg_wait_30d_min'], 1) : null,
                        'oldest_pending_min' => $oldestWaitMin,
                    ],
                    'members' => $members,
                    'max_rev_30d' => $maxRev30,
                    'daily' => $dailySeries,
                    'daily_max' => $dailyMax,
                ];
            } elseif ($section === 'platform') {
                $payload['translations'] = $pdo->query(
                    'SELECT id, locale, translation_key, value, updated_at FROM translations ORDER BY locale ASC, translation_key ASC LIMIT 120'
                )->fetchAll();
                $payload['api_tokens'] = $pdo->query(
                    'SELECT id, name, scopes, is_active, last_used_at, created_at FROM api_tokens ORDER BY created_at DESC'
                )->fetchAll();
                $payload['audit_logs'] = AuditService::recent(50);
                $payload['staff_badges'] = $pdo->query('SELECT id, name, color FROM badges WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
                $gStmt = $pdo->query("SELECT setting_key, setting_value FROM app_settings WHERE setting_key IN ('guidelines_ru', 'guidelines_en')");
                $gMap = [];
                foreach ($gStmt->fetchAll() as $gr) {
                    $gMap[(string) $gr['setting_key']] = (string) $gr['setting_value'];
                }
                $payload['guidelines_ru'] = $gMap['guidelines_ru'] ?? '';
                $payload['guidelines_en'] = $gMap['guidelines_en'] ?? '';

                // Load current Home Hero texts (DB override -> SITE_CONFIG -> lang default) for easy editing
                $heroMap = [];
                foreach ($payload['translations'] as $tr) {
                    if (in_array((string) $tr['translation_key'], ['home.hero_title', 'home.hero_subtitle'], true)) {
                        $heroMap[(string) $tr['locale'] . '.' . (string) $tr['translation_key']] = (string) $tr['value'];
                    }
                }
                foreach (['ru', 'en'] as $loc) {
                    $langArr = @require Config::rootPath('lang/' . $loc . '.php');
                    $defTitle = is_array($langArr) ? (string) ($langArr['home']['hero_title'] ?? '') : '';
                    $defSub = is_array($langArr) ? (string) ($langArr['home']['hero_subtitle'] ?? '') : '';
                    $cfgTitle = Config::get('list.hero_title', '');
                    $cfgSub = Config::get('list.hero_subtitle', '');
                    $cfgTitleStr = is_array($cfgTitle) ? trim((string) ($cfgTitle[$loc] ?? $cfgTitle['en'] ?? '')) : trim((string) $cfgTitle);
                    $cfgSubStr = is_array($cfgSub) ? trim((string) ($cfgSub[$loc] ?? $cfgSub['en'] ?? '')) : trim((string) $cfgSub);

                    $payload['hero_title_' . $loc] = $heroMap[$loc . '.home.hero_title'] ?? ($cfgTitleStr !== '' ? $cfgTitleStr : $defTitle);
                    $payload['hero_subtitle_' . $loc] = $heroMap[$loc . '.home.hero_subtitle'] ?? ($cfgSubStr !== '' ? $cfgSubStr : $defSub);
                }
            }

            return $payload;
        } catch (Throwable) {
            return ['db_connected' => false, 'counts' => []];
        }
    }

    /**
     * Review a pending submission (approve/reject) with automatic completion upsert, points sync & notification.
     *
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function reviewSubmission(int $submissionId, int $reviewerId, bool $approve, string $reviewNote = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $stmt = $pdo->prepare('SELECT * FROM submissions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $submissionId]);
        $sub = $stmt->fetch();
        if (!is_array($sub)) {
            return ['ok' => false, 'error' => 'Submission not found.'];
        }
        if ($sub['status'] !== 'pending') {
            return ['ok' => false, 'error' => 'Submission has already been reviewed.'];
        }

        $note = trim($reviewNote) !== '' ? mb_substr(trim($reviewNote), 0, 255, 'UTF-8') : null;
        $status = $approve ? 'approved' : 'rejected';

        try {
            Database::transaction(static function (PDO $tx) use ($sub, $reviewerId, $approve, $status, $note, $submissionId): void {
                $upd = $tx->prepare(
                    'UPDATE submissions SET status = :st, review_note = :note, reviewed_by_user_id = :rev, reviewed_at = NOW() WHERE id = :id'
                );
                $upd->execute([':st' => $status, ':note' => $note, ':rev' => $reviewerId, ':id' => $submissionId]);

                if ($approve && $sub['type'] === 'completion' && !empty($sub['demon_id'])) {
                    $ins = $tx->prepare(
                        'INSERT INTO completions (demon_id, user_id, player_name, video_url, raw_footage_url, progress, refresh_rate, platform, notes)
                         VALUES (:did, :uid, :pname, :vid, :raw, :prog, :fps, :plat, :notes)
                         ON DUPLICATE KEY UPDATE
                            progress = GREATEST(progress, VALUES(progress)),
                            video_url = VALUES(video_url),
                            raw_footage_url = COALESCE(VALUES(raw_footage_url), raw_footage_url),
                            user_id = COALESCE(VALUES(user_id), user_id)'
                    );
                    $ins->execute([
                        ':did' => (int) $sub['demon_id'],
                        ':uid' => !empty($sub['submitted_by_user_id']) ? (int) $sub['submitted_by_user_id'] : null,
                        ':pname' => (string) ($sub['player_name'] ?: 'Player'),
                        ':vid' => (string) ($sub['video_url'] ?: ''),
                        ':raw' => $sub['raw_footage_url'] ?: null,
                        ':prog' => max(1, min(100, (int) ($sub['progress'] ?? 100))),
                        ':fps' => !empty($sub['refresh_rate']) ? (int) $sub['refresh_rate'] : null,
                        ':plat' => $sub['platform'] ?: null,
                        ':notes' => $sub['notes'] ?: null,
                    ]);
                } elseif ($approve && $sub['type'] === 'upcoming') {
                    $pj = json_decode((string) ($sub['payload_json'] ?? '{}'), true) ?: [];
                    $stUp = in_array((string) ($pj['status'] ?? ''), ['verifying', 'decorating', 'open_verification', 'verified_soon'], true)
                        ? (string) $pj['status']
                        : 'verifying';
                    $tx->prepare(
                        'INSERT INTO upcoming_demons (name, creators, verifier, wr_percent, wr_holder, expected_rank, video_url, status, notes)
                         VALUES (:n, :c, :v, :wr, :wrh, :exp, :vid, :st, :notes)'
                    )->execute([
                        ':n' => (string) $sub['demon_name'],
                        ':c' => (string) ($pj['creators'] ?? $sub['publisher'] ?? ''),
                        ':v' => (string) ($pj['verifier'] ?? ''),
                        ':wr' => max(0, min(100, (int) ($pj['wr_percent'] ?? $sub['progress'] ?? 0))),
                        ':wrh' => trim((string) ($pj['wr_holder'] ?? '')) ?: null,
                        ':exp' => trim((string) ($pj['expected_rank'] ?? '')) ?: null,
                        ':vid' => $sub['video_url'] ?: null,
                        ':st' => $stUp,
                        ':notes' => $sub['notes'] ?: null,
                    ]);
                } elseif ($approve && $sub['type'] === 'pack') {
                    $pj = json_decode((string) ($sub['payload_json'] ?? '{}'), true) ?: [];
                    $slug = Security::slugify((string) $sub['demon_name'], 'pack') . '-' . substr(Security::generateSlug(2), 0, 4);
                    $tx->prepare(
                        'INSERT INTO packs (slug, name, description, color, bonus_points, is_approved, created_by_user_id)
                         VALUES (:s, :n, :d, :c, :b, 1, :u)'
                    )->execute([
                        ':s' => $slug,
                        ':n' => mb_substr((string) $sub['demon_name'], 0, 120, 'UTF-8'),
                        ':d' => $sub['notes'] ?: null,
                        ':c' => Security::sanitizeHexColor((string) ($pj['color'] ?? '')) ?? '#6366f1',
                        ':b' => max(0.0, round((float) ($pj['bonus_points'] ?? 0), 2)),
                        ':u' => $reviewerId ?: null,
                    ]);
                    $newPackId = (int) $tx->lastInsertId();
                    $dIds = isset($pj['demon_ids']) && is_array($pj['demon_ids']) ? array_map('intval', $pj['demon_ids']) : [];
                    if ($dIds !== []) {
                        $plIns = $tx->prepare('INSERT IGNORE INTO pack_levels (pack_id, demon_id, sort_order) VALUES (:p, :d, :so)');
                        foreach ($dIds as $i => $did) {
                            if ($did > 0) $plIns->execute([':p' => $newPackId, ':d' => $did, ':so' => $i + 1]);
                        }
                    }
                }
            });

            if ($approve && $sub['type'] === 'completion') {
                (new StatsService())->syncUserPoints($pdo);
                if (!empty($sub['submitted_by_user_id'])) {
                    (new AchievementService())->evaluateAutoAchievements((int) $sub['submitted_by_user_id']);
                }
                if (!empty($sub['demon_id'])) {
                    $rk = (int) ($pdo->query('SELECT position FROM demons WHERE id = ' . (int) $sub['demon_id'])->fetchColumn() ?: 999);
                    DiscordWebhookService::announceRecordApproved(
                        (string) ($sub['player_name'] ?: 'Player'),
                        (string) $sub['demon_name'],
                        $rk,
                        (int) ($sub['progress'] ?? 100),
                        $sub['video_url'] ? (string) $sub['video_url'] : null
                    );
                }
            }

            AuditService::log(
                AuthService::currentUser(),
                $approve ? 'submission.approve' : 'submission.reject',
                'submission',
                $submissionId,
                ($approve ? 'Approved' : 'Rejected') . ' submission #' . $submissionId . ' (' . (string) $sub['demon_name'] . ')'
            );

            if (!empty($sub['submitted_by_user_id'])) {
                $targetUid = (int) $sub['submitted_by_user_id'];
                $dName = (string) $sub['demon_name'];
                NotificationService::notify(
                    $targetUid,
                    $approve ? 'record_approved' : 'record_rejected',
                    $approve
                        ? __('admin.notif_sub_approved', ['level' => $dName])
                        : __('admin.notif_sub_rejected', ['level' => $dName]),
                    $note ?? '',
                    'submit'
                );
            }

            return ['ok' => true, 'message' => $approve ? __('admin.sub_approved_ok') : __('admin.sub_rejected_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Create or update a level (with atomic position shifting, position_history log, banners & tags).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, id?: int, message?: string, error?: string}
     */
    public function saveLevel(array $input, int $actorUserId, ?int $levelId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $name = trim((string) ($input['name'] ?? ''));
        $publisher = trim((string) ($input['publisher'] ?? ''));
        $videoUrl = Security::sanitizeExternalUrl((string) ($input['video_url'] ?? ''), ['https', 'http'], 255);
        $position = max(1, (int) ($input['position'] ?? 1));
        $requirement = max(1, min(100, (int) ($input['requirement'] ?? 100)));

        if ($name === '' || $publisher === '' || $videoUrl === null) {
            return ['ok' => false, 'error' => __('admin.level_required_fields')];
        }

        // Capture previous rank BEFORE transaction shifts positions (for Telegram/Discord announcements)
        $prevPosition = null;
        if ($levelId !== null && $levelId > 0) {
            try {
                $oldQ = $pdo->prepare('SELECT position FROM demons WHERE id = :id LIMIT 1');
                $oldQ->execute([':id' => $levelId]);
                $ov = $oldQ->fetchColumn();
                if ($ov !== false) $prevPosition = (int) $ov;
            } catch (Throwable) {
            }
        }

        $creator = trim((string) ($input['creator'] ?? '')) ?: null;
        $creatorMore = trim((string) ($input['creator_more'] ?? '')) ?: null;
        $verifier = trim((string) ($input['verifier'] ?? '')) ?: null;
        $thumbUrl = Security::sanitizeMediaUrl((string) ($input['thumbnail_url'] ?? ''));
        $bannerUrl = Security::sanitizeMediaUrl((string) ($input['banner_url'] ?? ''));
        $bannerAnimUrl = Security::sanitizeMediaUrl((string) ($input['banner_animated_url'] ?? ''));
        $bannerPos = Security::sanitizeObjectPosition((string) ($input['banner_position'] ?? 'center'));
        $gdLevelId = trim((string) ($input['level_id'] ?? '')) ?: null;
        $levelPassword = trim((string) ($input['level_password'] ?? '')) ?: null;
        $levelLength = trim((string) ($input['level_length'] ?? '')) ?: null;
        $objectCount = is_numeric($input['object_count'] ?? null) && (int) $input['object_count'] > 0 ? (int) $input['object_count'] : null;
        $gdVersion = trim((string) ($input['gd_version'] ?? '')) ?: null;
        $song = trim((string) ($input['song'] ?? '')) ?: null;
        $description = trim((string) ($input['description'] ?? '')) ?: null;
        $legacy = $position > ScoringService::extendedLimit() ? 1 : 0;
        $moveNote = trim((string) ($input['position_note'] ?? '')) ?: null;
        $tagIds = isset($input['tag_ids']) && is_array($input['tag_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $input['tag_ids']), static fn (int $v): bool => $v > 0)))
            : [];

        $hasBanner = $this->hasBannerColumns($pdo);

        try {
            $savedId = Database::transaction(static function (PDO $tx) use (
                $levelId, $name, $publisher, $videoUrl, $position, $requirement,
                $creator, $creatorMore, $verifier, $thumbUrl, $bannerUrl, $bannerAnimUrl, $bannerPos,
                $gdLevelId, $levelPassword, $levelLength, $objectCount, $gdVersion, $song, $description,
                $legacy, $moveNote, $tagIds, $actorUserId, $hasBanner
            ): int {
                $maxPos = (int) $tx->query('SELECT COALESCE(MAX(position), 0) FROM demons')->fetchColumn();

                // Auto-link verifier_user_id / publisher_user_id if matching username exists
                $findUid = static function (?string $uName) use ($tx): ?int {
                    if ($uName === null || $uName === '') return null;
                    $s = $tx->prepare('SELECT id FROM users WHERE username = :u1 OR display_name = :u2 LIMIT 1');
                    $s->execute([':u1' => $uName, ':u2' => $uName]);
                    $v = $s->fetchColumn();
                    return $v !== false ? (int) $v : null;
                };
                $pubUid = $findUid($publisher);
                $verUid = $findUid($verifier);

                if ($levelId === null || $levelId <= 0) {
                    $targetPos = min($position, $maxPos + 1);
                    // Shift existing levels >= targetPos down safely (DESC avoids UNIQUE collision)
                    $tx->prepare('UPDATE demons SET position = position + 1 WHERE position >= :p ORDER BY position DESC')
                        ->execute([':p' => $targetPos]);

                    $slug = Security::slugify($name, 'level') . '-' . substr(Security::generateSlug(2), 0, 4);
                    $cols = 'position, name, slug, requirement, creator, creator_more, publisher, publisher_user_id, verifier, verifier_user_id, video_url, thumbnail_url, level_id, level_password, level_length, object_count, gd_version, song, description, legacy';
                    $vals = ':pos, :name, :slug, :req, :creator, :cmore, :pub, :puid, :ver, :vuid, :vid, :thumb, :lid, :lpw, :llen, :objs, :gdv, :song, :desc, :leg';
                    $bind = [
                        ':pos' => $targetPos, ':name' => $name, ':slug' => $slug, ':req' => $requirement,
                        ':creator' => $creator, ':cmore' => $creatorMore, ':pub' => $publisher, ':puid' => $pubUid,
                        ':ver' => $verifier, ':vuid' => $verUid, ':vid' => $videoUrl, ':thumb' => $thumbUrl,
                        ':lid' => $gdLevelId, ':lpw' => $levelPassword, ':llen' => $levelLength, ':objs' => $objectCount,
                        ':gdv' => $gdVersion, ':song' => $song, ':desc' => $description, ':leg' => $legacy,
                    ];

                    if ($hasBanner) {
                        $cols .= ', banner_url, banner_animated_url, banner_position';
                        $vals .= ', :burl, :banim, :bpos';
                        $bind[':burl'] = $bannerUrl;
                        $bind[':banim'] = $bannerAnimUrl;
                        $bind[':bpos'] = $bannerPos;
                    }

                    $tx->prepare("INSERT INTO demons ({$cols}) VALUES ({$vals})")->execute($bind);
                    $newId = (int) $tx->lastInsertId();

                    $tx->prepare(
                        "INSERT INTO position_history (demon_id, old_position, new_position, action, changed_by_user_id, note)
                         VALUES (:d, NULL, :np, 'added', :u, :note)"
                    )->execute([':d' => $newId, ':np' => $targetPos, ':u' => $actorUserId, ':note' => $moveNote ?? 'Placed on list']);

                    $idForTags = $newId;
                } else {
                    $curStmt = $tx->prepare('SELECT position FROM demons WHERE id = :id LIMIT 1 FOR UPDATE');
                    $curStmt->execute([':id' => $levelId]);
                    $oldPos = $curStmt->fetchColumn();
                    if ($oldPos === false) {
                        throw new \RuntimeException('Level not found.');
                    }
                    $oldPos = (int) $oldPos;
                    $targetPos = max(1, min($position, $maxPos));

                    if ($targetPos !== $oldPos) {
                        // Park moving row safely out of unique range before shifting neighbors
                        $tx->prepare('UPDATE demons SET position = 999999 WHERE id = :id')->execute([':id' => $levelId]);
                        if ($targetPos < $oldPos) {
                            $tx->prepare('UPDATE demons SET position = position + 1 WHERE position >= :t AND position < :o ORDER BY position DESC')
                                ->execute([':t' => $targetPos, ':o' => $oldPos]);
                        } else {
                            $tx->prepare('UPDATE demons SET position = position - 1 WHERE position > :o AND position <= :t ORDER BY position ASC')
                                ->execute([':o' => $oldPos, ':t' => $targetPos]);
                        }
                        $tx->prepare('UPDATE demons SET position = :t WHERE id = :id')->execute([':t' => $targetPos, ':id' => $levelId]);

                        $action = ($oldPos <= ScoringService::extendedLimit() && $targetPos > ScoringService::extendedLimit()) ? 'legacy' : 'moved';
                        $tx->prepare(
                            'INSERT INTO position_history (demon_id, old_position, new_position, action, changed_by_user_id, note)
                             VALUES (:d, :op, :np, :act, :u, :note)'
                        )->execute([
                            ':d' => $levelId, ':op' => $oldPos, ':np' => $targetPos,
                            ':act' => $action, ':u' => $actorUserId, ':note' => $moveNote,
                        ]);
                    }

                    $setSql = 'name = :name, requirement = :req, creator = :creator, creator_more = :cmore,
                               publisher = :pub, publisher_user_id = :puid, verifier = :ver, verifier_user_id = :vuid,
                               video_url = :vid, thumbnail_url = :thumb, level_id = :lid, level_password = :lpw,
                               level_length = :llen, object_count = :objs, gd_version = :gdv, song = :song,
                               description = :desc, legacy = :leg';
                    $bind = [
                        ':name' => $name, ':req' => $requirement, ':creator' => $creator, ':cmore' => $creatorMore,
                        ':pub' => $publisher, ':puid' => $pubUid, ':ver' => $verifier, ':vuid' => $verUid,
                        ':vid' => $videoUrl, ':thumb' => $thumbUrl, ':lid' => $gdLevelId, ':lpw' => $levelPassword,
                        ':llen' => $levelLength, ':objs' => $objectCount, ':gdv' => $gdVersion, ':song' => $song,
                        ':desc' => $description, ':leg' => $legacy, ':id' => $levelId,
                    ];

                    if ($hasBanner) {
                        $setSql .= ', banner_url = :burl, banner_animated_url = :banim, banner_position = :bpos';
                        $bind[':burl'] = $bannerUrl;
                        $bind[':banim'] = $bannerAnimUrl;
                        $bind[':bpos'] = $bannerPos;
                    }

                    $tx->prepare("UPDATE demons SET {$setSql} WHERE id = :id")->execute($bind);
                    $idForTags = $levelId;
                }

                // Sync demon_tags cleanly
                $tx->prepare('DELETE FROM demon_tags WHERE demon_id = :d')->execute([':d' => $idForTags]);
                if ($tagIds !== []) {
                    $tIns = $tx->prepare('INSERT IGNORE INTO demon_tags (demon_id, tag_id, added_by_user_id) VALUES (:d, :t, :u)');
                    foreach ($tagIds as $tid) {
                        $tIns->execute([':d' => $idForTags, ':t' => $tid, ':u' => $actorUserId]);
                    }
                }

                return $idForTags;
            });

            // Best-effort save Newgrounds song_id (migration 009)
            $songId = preg_replace('/[^0-9]/', '', trim((string) ($input['song_id'] ?? ''))) ?? '';
            try {
                $pdo->prepare('UPDATE demons SET song_id = :sid WHERE id = :id')
                    ->execute([':sid' => $songId !== '' ? $songId : null, ':id' => $savedId]);
            } catch (Throwable) {
            }

            (new FileCache())->clear();
            if ($levelId === null || $levelId <= 0) {
                AnnouncementService::onLevelPlaced($pdo, $position, $name, $requirement);
            } elseif ($prevPosition !== null && $prevPosition !== $position) {
                AnnouncementService::onLevelMoved($pdo, $prevPosition, $position, $name);
            }
            AuditService::log(
                AuthService::currentUser(),
                ($levelId === null || $levelId <= 0) ? 'level.create' : 'level.update',
                'demon',
                $savedId,
                sprintf('Saved #%d %s', $position, $name)
            );
            return ['ok' => true, 'id' => $savedId, 'message' => __('admin.level_saved_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Batch import levels from JSON array or CSV rows (Item 44).
     * Supported CSV columns: position,name,publisher,verifier,requirement,video_url,level_id,song,song_id,level_length
     *
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function importLevelsBatch(string $rawPayload, int $actorUserId): array
    {
        $raw = trim($rawPayload);
        if ($raw === '') {
            return ['ok' => false, 'error' => 'Paste JSON or CSV data first.'];
        }

        $rows = [];
        if (str_starts_with($raw, '[') || str_starts_with($raw, '{')) {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                $rows = isset($dec['levels']) && is_array($dec['levels']) ? $dec['levels'] : (array_is_list($dec) ? $dec : [$dec]);
            }
        } else {
            $lines = preg_split('/\r?\n/', $raw) ?: [];
            $headers = null;
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '') continue;
                $cols = str_getcsv($line);
                if ($headers === null) {
                    $firstLower = strtolower(trim((string) ($cols[0] ?? '')));
                    if (in_array($firstLower, ['position', 'rank', 'name'], true)) {
                        $headers = array_map(static fn ($h): string => strtolower(trim((string) $h)), $cols);
                        continue;
                    }
                    $headers = ['position', 'name', 'publisher', 'verifier', 'requirement', 'video_url', 'level_id', 'song', 'song_id', 'level_length'];
                }
                $assoc = [];
                foreach ($headers as $idx => $hName) {
                    $assoc[$hName] = trim((string) ($cols[$idx] ?? ''));
                }
                $rows[] = $assoc;
            }
        }

        if ($rows === []) {
            return ['ok' => false, 'error' => 'No valid JSON or CSV rows found.'];
        }

        $imported = 0;
        $skipped = 0;
        $nextFallbackPos = 1;
        foreach (array_slice($rows, 0, 500) as $r) {
            if (!is_array($r)) { $skipped++; continue; }
            $name = trim((string) ($r['name'] ?? ''));
            $pub = trim((string) ($r['publisher'] ?? $r['creator'] ?? 'Unknown'));
            $vid = trim((string) ($r['video_url'] ?? $r['video'] ?? 'https://youtu.be/dQw4w9WgXcQ'));
            if ($name === '') { $skipped++; continue; }
            $pos = max(1, (int) ($r['position'] ?? $r['rank'] ?? $nextFallbackPos));
            $res = $this->saveLevel([
                'position' => $pos,
                'name' => $name,
                'publisher' => $pub !== '' ? $pub : 'Unknown',
                'creator' => (string) ($r['creator'] ?? $pub),
                'verifier' => (string) ($r['verifier'] ?? ''),
                'requirement' => (int) ($r['requirement'] ?? $r['list_pct'] ?? 100),
                'video_url' => $vid,
                'level_id' => (string) ($r['level_id'] ?? $r['ingame_id'] ?? ''),
                'song' => (string) ($r['song'] ?? ''),
                'song_id' => (string) ($r['song_id'] ?? ''),
                'level_length' => (string) ($r['level_length'] ?? $r['length'] ?? ''),
            ], $actorUserId, null);
            if (!empty($res['ok'])) {
                $imported++;
                $nextFallbackPos = $pos + 1;
            } else {
                $skipped++;
            }
        }

        return ['ok' => true, 'message' => "Batch import complete: {$imported} levels imported, {$skipped} skipped."];
    }

    public function deleteLevel(int $levelId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        try {
            Database::transaction(static function (PDO $tx) use ($levelId): void {
                $stmt = $tx->prepare('SELECT position FROM demons WHERE id = :id LIMIT 1 FOR UPDATE');
                $stmt->execute([':id' => $levelId]);
                $pos = $stmt->fetchColumn();
                if ($pos === false) {
                    throw new \RuntimeException('Level not found.');
                }
                $tx->prepare('DELETE FROM demons WHERE id = :id')->execute([':id' => $levelId]);
                $tx->prepare('UPDATE demons SET position = position - 1 WHERE position > :p ORDER BY position ASC')
                    ->execute([':p' => (int) $pos]);
            });
            (new FileCache())->clear();
            return ['ok' => true, 'message' => __('admin.level_deleted_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function createTag(array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $name = trim((string) ($input['name'] ?? ''));
        $cat = (string) ($input['category'] ?? 'gameplay');
        if (!in_array($cat, ['version', 'length', 'gameplay', 'mode', 'other'], true)) $cat = 'gameplay';
        $color = Security::sanitizeHexColor((string) ($input['color'] ?? '')) ?? '#6366f1';
        $sort = max(0, (int) ($input['sort_order'] ?? 100));
        if ($name === '') return ['ok' => false, 'error' => 'Tag name required.'];

        $slug = Security::slugify($name, 'tag');
        $pdo->prepare('INSERT INTO tags (category, slug, name, color, sort_order) VALUES (:c, :s, :n, :col, :so)')
            ->execute([':c' => $cat, ':s' => $slug, ':n' => mb_substr($name, 0, 64, 'UTF-8'), ':col' => $color, ':so' => $sort]);
        (new FileCache())->forget('all_active_tags');
        return ['ok' => true, 'message' => __('admin.tag_created_ok')];
    }

    public function deleteTag(int $tagId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('DELETE FROM tags WHERE id = :id')->execute([':id' => $tagId]);
        (new FileCache())->forget('all_active_tags');
        return ['ok' => true, 'message' => __('admin.tag_deleted_ok')];
    }

    public function createAchievement(array $input, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'Achievement name required.'];
        $desc = trim((string) ($input['description'] ?? '')) ?: null;
        $img = Security::sanitizeMediaUrl((string) ($input['image_url'] ?? ''));
        $color = Security::sanitizeHexColor((string) ($input['color'] ?? '')) ?? '#6366f1';
        $slug = Security::slugify($name, 'ach') . '-' . substr(Security::generateSlug(2), 0, 4);

        $pdo->prepare('INSERT INTO achievements (slug, name, description, image_url, color, created_by_user_id) VALUES (:s, :n, :d, :i, :c, :u)')
            ->execute([':s' => $slug, ':n' => mb_substr($name, 0, 80, 'UTF-8'), ':d' => $desc, ':i' => $img, ':c' => $color, ':u' => $actorUserId]);
        return ['ok' => true, 'message' => __('admin.ach_created_ok')];
    }

    public function grantAchievementByUsername(int $achievementId, string $username, int $actorUserId, string $note = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $u = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
        $u->execute([':u' => trim($username)]);
        $uid = $u->fetchColumn();
        if ($uid === false) return ['ok' => false, 'error' => __('clans.user_not_found')];

        return (new AchievementService())->grantToUser($achievementId, (int) $uid, $actorUserId, $note);
    }

    public function createPack(array $input, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'Pack name required.'];
        $desc = trim((string) ($input['description'] ?? '')) ?: null;
        $color = Security::sanitizeHexColor((string) ($input['color'] ?? '')) ?? '#6366f1';
        $bonus = max(0.0, round((float) ($input['bonus_points'] ?? 0), 2));
        $demonIds = isset($input['demon_ids']) && is_array($input['demon_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $input['demon_ids']), static fn (int $v): bool => $v > 0)))
            : [];

        $slug = Security::slugify($name, 'pack') . '-' . substr(Security::generateSlug(2), 0, 4);

        Database::transaction(static function (PDO $tx) use ($slug, $name, $desc, $color, $bonus, $actorUserId, $demonIds): void {
            $tx->prepare('INSERT INTO packs (slug, name, description, color, bonus_points, is_approved, created_by_user_id) VALUES (:s, :n, :d, :c, :b, 1, :u)')
                ->execute([':s' => $slug, ':n' => mb_substr($name, 0, 120, 'UTF-8'), ':d' => $desc, ':c' => $color, ':b' => $bonus, ':u' => $actorUserId]);
            $packId = (int) $tx->lastInsertId();
            $ins = $tx->prepare('INSERT IGNORE INTO pack_levels (pack_id, demon_id, sort_order) VALUES (:p, :d, :so)');
            foreach ($demonIds as $idx => $did) {
                $ins->execute([':p' => $packId, ':d' => $did, ':so' => $idx + 1]);
            }
        });
        return ['ok' => true, 'message' => __('admin.pack_created_ok')];
    }

    public function deletePack(int $packId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('DELETE FROM packs WHERE id = :id')->execute([':id' => $packId]);
        return ['ok' => true, 'message' => __('admin.pack_deleted_ok')];
    }

    public function moderateClan(int $clanId, string $act): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        if ($act === 'verify') {
            $pdo->prepare('UPDATE clans SET is_verified = 1 - is_verified WHERE id = :id')->execute([':id' => $clanId]);
            return ['ok' => true, 'message' => __('admin.clan_updated_ok')];
        }
        if ($act === 'delete') {
            $pdo->prepare('DELETE FROM clans WHERE id = :id')->execute([':id' => $clanId]);
            return ['ok' => true, 'message' => __('admin.clan_deleted_ok')];
        }
        return ['ok' => false, 'error' => 'Unknown action.'];
    }

    public function updateUser(int $targetUserId, array $input, array $actorUser): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $isBanned = !empty($input['is_banned']) ? 1 : 0;
        $bonus = round((float) ($input['bonus_points'] ?? 0), 2);
        if (self::isOwner($actorUser) && isset($input['role'])) {
            $role = (string) $input['role'];
            if (!in_array($role, ['player', 'list_helper', 'list_editor', 'owner'], true)) {
                $role = 'player';
            }
            $pdo->prepare('UPDATE users SET role = :r, is_banned = :b, bonus_points = :bp WHERE id = :id')
                ->execute([':r' => $role, ':b' => $isBanned, ':bp' => $bonus, ':id' => $targetUserId]);
        } else {
            $pdo->prepare('UPDATE users SET is_banned = :b, bonus_points = :bp WHERE id = :id')
                ->execute([':b' => $isBanned, ':bp' => $bonus, ':id' => $targetUserId]);
        }
        (new StatsService())->syncUserPoints($pdo);
        return ['ok' => true, 'message' => __('admin.user_updated_ok')];
    }

    public function saveTranslation(string $locale, string $key, string $value, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $locale = strtolower(trim($locale));
        $key = trim($key);
        if (!in_array($locale, ['en', 'ru'], true) || $key === '') {
            return ['ok' => false, 'error' => 'Invalid locale or key.'];
        }

        $pdo->prepare(
            'INSERT INTO translations (locale, translation_key, value, updated_by_user_id)
             VALUES (:l, :k, :v, :u)
             ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by_user_id = VALUES(updated_by_user_id)'
        )->execute([':l' => $locale, ':k' => mb_substr($key, 0, 120, 'UTF-8'), ':v' => $value, ':u' => $actorUserId]);

        (new FileCache())->forget('i18n_overrides_' . $locale);
        return ['ok' => true, 'message' => __('admin.translation_saved_ok')];
    }

    /**
     * Save configurable Home Hero title & subtitle (RU and EN) into `translations` overrides.
     *
     * @param array<string, mixed> $post
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function saveHomeHero(array $post, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $ins = $pdo->prepare(
            'INSERT INTO translations (locale, translation_key, value, updated_by_user_id)
             VALUES (:l, :k, :v, :u)
             ON DUPLICATE KEY UPDATE value = VALUES(value), updated_by_user_id = VALUES(updated_by_user_id)'
        );
        $del = $pdo->prepare('DELETE FROM translations WHERE locale = :l AND translation_key = :k');

        $cache = new FileCache();
        foreach (['ru', 'en'] as $loc) {
            foreach (['hero_title' => 'home.hero_title', 'hero_subtitle' => 'home.hero_subtitle'] as $field => $key) {
                $val = trim((string) ($post[$field . '_' . $loc] ?? ''));
                if ($val === '') {
                    $del->execute([':l' => $loc, ':k' => $key]);
                } else {
                    $ins->execute([
                        ':l' => $loc,
                        ':k' => $key,
                        ':v' => mb_substr($val, 0, 500, 'UTF-8'),
                        ':u' => $actorUserId,
                    ]);
                }
            }
            $cache->forget('i18n_overrides_' . $loc);
        }

        AuditService::log($actorUserId, 'update_home_hero', 'settings', null, 'Updated main menu hero title/subtitle');
        return ['ok' => true, 'message' => __('admin.hero_saved_ok')];
    }

    /**
     * Create a new Bot API token (returns plain token ONCE; only SHA-256 hash is stored).
     *
     * @return array{ok: bool, plain_token?: string, error?: string}
     */
    public function createApiToken(string $name, string $scopes, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $name = trim($name);
        if ($name === '') return ['ok' => false, 'error' => 'Token name required.'];

        $plain = 'dll_' . bin2hex(random_bytes(24));
        $hash = hash('sha256', $plain);
        $pdo->prepare('INSERT INTO api_tokens (name, token_hash, scopes, created_by_user_id, is_active) VALUES (:n, :h, :s, :u, 1)')
            ->execute([
                ':n' => mb_substr($name, 0, 80, 'UTF-8'),
                ':h' => $hash,
                ':s' => mb_substr(trim($scopes) ?: 'read,notify', 0, 255, 'UTF-8'),
                ':u' => $actorUserId,
            ]);

        return ['ok' => true, 'plain_token' => $plain];
    }

    public function revokeApiToken(int $tokenId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('UPDATE api_tokens SET is_active = 0 WHERE id = :id')->execute([':id' => $tokenId]);
        return ['ok' => true, 'message' => __('admin.token_revoked_ok')];
    }

    /**
     * 4.2 Claim/lock a pending submission so two helpers don't double-review it.
     */
    public function claimSubmission(int $submissionId, int $staffUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        try {
            $pdo->prepare('UPDATE submissions SET claimed_by_user_id = :u, claimed_at = NOW() WHERE id = :id AND status = "pending"')
                ->execute([':u' => $staffUserId, ':id' => $submissionId]);
            return ['ok' => true, 'message' => __('admin.sub_claimed_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Add a completion record directly in Admin (supports unregistered players with user_id = NULL).
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function addCompletion(array $input, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $demonId = (int) ($input['demon_id'] ?? 0);
        $playerName = trim((string) ($input['player_name'] ?? ''));
        $progress = max(1, min(100, (int) ($input['progress'] ?? 100)));
        $videoUrl = Security::sanitizeExternalUrl((string) ($input['video_url'] ?? ''), ['https', 'http'], 255);
        $rawUrl = Security::sanitizeExternalUrl((string) ($input['raw_footage_url'] ?? ''), ['https', 'http'], 255);
        $platform = mb_substr(trim((string) ($input['platform'] ?? 'PC')), 0, 50, 'UTF-8');
        $fps = (int) ($input['refresh_rate'] ?? 0);
        $refreshRate = ($fps >= 30 && $fps <= 2000) ? $fps : null;
        $notes = trim((string) ($input['notes'] ?? '')) ?: null;
        $linkIfExists = !empty($input['link_if_exists']);

        if ($demonId <= 0 || $playerName === '' || $videoUrl === null) {
            return ['ok' => false, 'error' => __('admin.add_record_required')];
        }

        $dStmt = $pdo->prepare('SELECT id, name FROM demons WHERE id = :id LIMIT 1');
        $dStmt->execute([':id' => $demonId]);
        $demon = $dStmt->fetch();
        if (!is_array($demon)) {
            return ['ok' => false, 'error' => 'Level not found.'];
        }

        $uid = null;
        if ($linkIfExists) {
            $uStmt = $pdo->prepare('SELECT id FROM users WHERE LOWER(username) = LOWER(:u1) OR LOWER(display_name) = LOWER(:u2) LIMIT 1');
            $uStmt->execute([':u1' => $playerName, ':u2' => $playerName]);
            $foundUid = $uStmt->fetchColumn();
            if ($foundUid !== false) {
                $uid = (int) $foundUid;
            }
        }

        try {
            $pdo->prepare(
                'INSERT INTO completions (demon_id, user_id, player_name, video_url, raw_footage_url, progress, refresh_rate, platform, notes)
                 VALUES (:did, :uid, :pname, :vid, :raw, :prog, :fps, :plat, :notes)
                 ON DUPLICATE KEY UPDATE
                    progress = GREATEST(progress, VALUES(progress)),
                    video_url = VALUES(video_url),
                    raw_footage_url = COALESCE(VALUES(raw_footage_url), raw_footage_url),
                    user_id = COALESCE(VALUES(user_id), user_id)'
            )->execute([
                ':did' => $demonId,
                ':uid' => $uid,
                ':pname' => mb_substr($playerName, 0, 120, 'UTF-8'),
                ':vid' => $videoUrl,
                ':raw' => $rawUrl,
                ':prog' => $progress,
                ':fps' => $refreshRate,
                ':plat' => $platform !== '' ? $platform : null,
                ':notes' => $notes,
            ]);

            if ($uid !== null) {
                (new StatsService())->syncUserPoints($pdo);
                (new AchievementService())->evaluateAutoAchievements($uid);
            } else {
                (new FileCache())->clear();
            }

            AuditService::log(
                AuthService::currentUser(),
                'record.add',
                'completion',
                $demonId,
                sprintf('Added %d%% record on %s for %s%s', $progress, (string) $demon['name'], $playerName, $uid === null ? ' (unregistered)' : '')
            );
            return ['ok' => true, 'message' => __('admin.record_added_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Review a Staff Application (approve / reject).
     *
     * @return array{ok: bool, message?: string, error?: string}
     */
    public function reviewStaffApplication(int $appId, int $reviewerId, bool $approve, string $reviewNote = ''): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        try {
            $s = $pdo->prepare('SELECT * FROM staff_applications WHERE id = :id LIMIT 1');
            $s->execute([':id' => $appId]);
            $app = $s->fetch();
            if (!is_array($app)) return ['ok' => false, 'error' => 'Application not found.'];

            $st = $approve ? 'approved' : 'rejected';
            $note = trim($reviewNote) !== '' ? mb_substr(trim($reviewNote), 0, 255, 'UTF-8') : null;
            $pdo->prepare('UPDATE staff_applications SET status = :st, review_note = :n, reviewed_by_user_id = :r, reviewed_at = NOW() WHERE id = :id')
                ->execute([':st' => $st, ':n' => $note, ':r' => $reviewerId, ':id' => $appId]);

            if (!empty($app['user_id'])) {
                NotificationService::notify(
                    (int) $app['user_id'],
                    'system',
                    __('apply.notif_reviewed_title', ['role' => (string) $app['role_applied']]),
                    $approve ? __('apply.notif_approved_body') : ($note ?? __('apply.notif_rejected_body')),
                    'apply'
                );
            }
            AuditService::log(AuthService::currentUser(), 'staff_app.' . $st, 'staff_application', $appId, "Marked staff application #{$appId} as {$st}");
            return ['ok' => true, 'message' => $approve ? __('admin.sub_approved_ok') : __('admin.sub_rejected_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 4.1 Update or delete an existing approved completion record.
     */
    public function updateCompletion(int $completionId, int $progress, string $videoUrl): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $vid = Security::sanitizeExternalUrl($videoUrl, ['https', 'http'], 255);
        if ($vid === null) return ['ok' => false, 'error' => 'Invalid video URL.'];
        $pdo->prepare('UPDATE completions SET progress = :p, video_url = :v WHERE id = :id')
            ->execute([':p' => max(1, min(100, $progress)), ':v' => $vid, ':id' => $completionId]);
        (new StatsService())->syncUserPoints($pdo);
        AuditService::log(AuthService::currentUser(), 'record.update', 'completion', $completionId, "Updated completion #{$completionId} ({$progress}%)");
        return ['ok' => true, 'message' => __('admin.record_updated_ok')];
    }

    public function deleteCompletion(int $completionId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('DELETE FROM completions WHERE id = :id')->execute([':id' => $completionId]);
        (new StatsService())->syncUserPoints($pdo);
        AuditService::log(AuthService::currentUser(), 'record.delete', 'completion', $completionId, "Deleted completion #{$completionId}");
        return ['ok' => true, 'message' => __('admin.record_deleted_ok')];
    }

    /**
     * 4.1 Link unowned completions (user_id IS NULL) matching player_name onto a registered user.
     */
    public function mergeOrphanRecords(string $playerName, string $targetUsername): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $u = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
        $u->execute([':u' => trim($targetUsername)]);
        $uid = (int) ($u->fetchColumn() ?: 0);
        if ($uid <= 0) return ['ok' => false, 'error' => __('clans.user_not_found')];

        $upd = $pdo->prepare('UPDATE completions SET user_id = :uid WHERE user_id IS NULL AND player_name = :pn');
        $upd->execute([':uid' => $uid, ':pn' => trim($playerName)]);
        $cnt = $upd->rowCount();
        (new StatsService())->syncUserPoints($pdo);
        AuditService::log(AuthService::currentUser(), 'record.merge', 'user', $uid, "Linked {$cnt} orphan records '{$playerName}' -> @{$targetUsername}");
        return ['ok' => true, 'message' => __('admin.records_merged_ok', ['count' => $cnt])];
    }

    /**
     * 4.5 Edit an existing approved pack (name, bonus, levels).
     *
     * @param array<string, mixed> $input
     */
    public function updatePack(int $packId, array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'Pack name required.'];
        $bonus = max(0.0, round((float) ($input['bonus_points'] ?? 0), 2));
        $demonIds = isset($input['demon_ids']) && is_array($input['demon_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', $input['demon_ids']), static fn (int $v): bool => $v > 0)))
            : [];

        Database::transaction(static function (PDO $tx) use ($packId, $name, $bonus, $demonIds): void {
            $tx->prepare('UPDATE packs SET name = :n, bonus_points = :b WHERE id = :id')
                ->execute([':n' => mb_substr($name, 0, 120, 'UTF-8'), ':b' => $bonus, ':id' => $packId]);
            if ($demonIds !== []) {
                $tx->prepare('DELETE FROM pack_levels WHERE pack_id = :p')->execute([':p' => $packId]);
                $ins = $tx->prepare('INSERT IGNORE INTO pack_levels (pack_id, demon_id, sort_order) VALUES (:p, :d, :so)');
                foreach ($demonIds as $idx => $did) {
                    $ins->execute([':p' => $packId, ':d' => $did, ':so' => $idx + 1]);
                }
            }
        });
        (new StatsService())->syncUserPoints($pdo);
        return ['ok' => true, 'message' => __('admin.pack_updated_ok')];
    }

    /**
     * 4.5 Assign or remove a Staff Badge (badges / user_badges).
     */
    public function assignStaffBadge(string $username, int $badgeId, bool $remove = false): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $u = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
        $u->execute([':u' => trim($username)]);
        $uid = (int) ($u->fetchColumn() ?: 0);
        if ($uid <= 0) return ['ok' => false, 'error' => __('clans.user_not_found')];
        if ($remove) {
            $pdo->prepare('DELETE FROM user_badges WHERE user_id = :u AND badge_id = :b')->execute([':u' => $uid, ':b' => $badgeId]);
        } else {
            $pdo->prepare('INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (:u, :b)')->execute([':u' => $uid, ':b' => $badgeId]);
        }
        return ['ok' => true, 'message' => __('admin.badge_updated_ok')];
    }

    /**
     * 4.5 Save editable guidelines text (RU/EN) in app_settings.
     */
    public function saveGuidelines(string $locale, string $content): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $key = $locale === 'en' ? 'guidelines_en' : 'guidelines_ru';
        $pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        )->execute([':k' => $key, ':v' => trim($content)]);
        return ['ok' => true, 'message' => __('admin.guidelines_saved_ok')];
    }

    /**
     * 1.7 Save or delete an Upcoming / Unverified Demon.
     *
     * @param array<string, mixed> $input
     */
    public function saveUpcoming(array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'Name is required.'];
        $status = (string) ($input['status'] ?? 'verifying');
        if (!in_array($status, ['verifying', 'decorating', 'open_verification', 'verified_soon'], true)) {
            $status = 'verifying';
        }
        try {
            $pdo->prepare(
                'INSERT INTO upcoming_demons (name, creators, verifier, wr_percent, wr_holder, expected_rank, video_url, banner_url, status, notes, sort_order)
                 VALUES (:n, :c, :v, :wr, :wrh, :exp, :vid, :ban, :st, :notes, :so)'
            )->execute([
                ':n' => mb_substr($name, 0, 120, 'UTF-8'),
                ':c' => mb_substr(trim((string) ($input['creators'] ?? '')), 0, 255, 'UTF-8'),
                ':v' => mb_substr(trim((string) ($input['verifier'] ?? '')), 0, 100, 'UTF-8'),
                ':wr' => max(0, min(100, (int) ($input['wr_percent'] ?? 0))),
                ':wrh' => trim((string) ($input['wr_holder'] ?? '')) ?: null,
                ':exp' => trim((string) ($input['expected_rank'] ?? '')) ?: null,
                ':vid' => Security::sanitizeExternalUrl((string) ($input['video_url'] ?? ''), ['https', 'http'], 255),
                ':ban' => Security::sanitizeMediaUrl((string) ($input['banner_url'] ?? '')),
                ':st' => $status,
                ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
                ':so' => max(0, (int) ($input['sort_order'] ?? 100)),
            ]);
            return ['ok' => true, 'message' => __('admin.upcoming_saved_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function deleteUpcoming(int $id): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('DELETE FROM upcoming_demons WHERE id = :id')->execute([':id' => $id]);
        return ['ok' => true, 'message' => __('admin.upcoming_deleted_ok')];
    }

    /**
     * Save a Pending List level queued for imminent list placement.
     *
     * @param array<string, mixed> $input
     */
    public function savePendingLevel(array $input, ?int $actorUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') return ['ok' => false, 'error' => 'Level name is required.'];
        $status = (string) ($input['status'] ?? 'queued');
        if (!in_array($status, ['queued', 'voting', 'placing_soon', 'placed'], true)) {
            $status = 'queued';
        }
        $expPos = isset($input['expected_position']) && is_numeric($input['expected_position']) && (int) $input['expected_position'] > 0
            ? (int) $input['expected_position']
            : null;
        try {
            $pdo->prepare(
                'INSERT INTO pending_levels
                 (name, creators, publisher, verifier, level_id, expected_rank, expected_position, status, video_url, banner_url, eta_label, notes, sort_order, created_by_user_id)
                 VALUES (:n, :c, :p, :v, :lid, :er, :ep, :st, :vid, :ban, :eta, :notes, :so, :uid)'
            )->execute([
                ':n' => mb_substr($name, 0, 120, 'UTF-8'),
                ':c' => mb_substr(trim((string) ($input['creators'] ?? '')), 0, 255, 'UTF-8'),
                ':p' => mb_substr(trim((string) ($input['publisher'] ?? '')), 0, 100, 'UTF-8'),
                ':v' => mb_substr(trim((string) ($input['verifier'] ?? '')), 0, 100, 'UTF-8'),
                ':lid' => preg_replace('/[^0-9]/', '', (string) ($input['level_id'] ?? '')) ?: null,
                ':er' => trim((string) ($input['expected_rank'] ?? '')) ?: null,
                ':ep' => $expPos,
                ':st' => $status,
                ':vid' => Security::sanitizeExternalUrl((string) ($input['video_url'] ?? ''), ['https', 'http'], 255),
                ':ban' => Security::sanitizeMediaUrl((string) ($input['banner_url'] ?? '')),
                ':eta' => trim((string) ($input['eta_label'] ?? '')) ?: null,
                ':notes' => trim((string) ($input['notes'] ?? '')) ?: null,
                ':so' => max(0, (int) ($input['sort_order'] ?? 100)),
                ':uid' => $actorUserId,
            ]);
            AuditService::log(AuthService::currentUser(), 'pending.add', 'pending_level', (int) $pdo->lastInsertId(), "Added pending level '{$name}'");
            return ['ok' => true, 'message' => __('admin.pending_saved_ok')];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function deletePendingLevel(int $id): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare('DELETE FROM pending_levels WHERE id = :id')->execute([':id' => $id]);
        return ['ok' => true, 'message' => __('admin.pending_deleted_ok')];
    }

    public function markPendingPlaced(int $id): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $pdo->prepare("UPDATE pending_levels SET status = 'placed' WHERE id = :id")->execute([':id' => $id]);
        return ['ok' => true, 'message' => __('admin.pending_placed_ok')];
    }

    /**
     * Load a single pending level row to pre-fill the Admin Level Editor ("Place on List").
     *
     * @return array<string, mixed>|null
     */
    public function findPendingLevel(int $id): ?array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $id <= 0) return null;
        try {
            $s = $pdo->prepare('SELECT * FROM pending_levels WHERE id = :id LIMIT 1');
            $s->execute([':id' => $id]);
            $row = $s->fetch();
            return is_array($row) ? $row : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * 4.6 Drag-and-drop atomic level reorder (receives ordered array of demon IDs).
     *
     * @param list<int> $orderedIds
     */
    public function reorderLevels(array $orderedIds, int $actorUserId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderedIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) return ['ok' => false, 'error' => 'No level IDs provided.'];

        try {
            $moved = Database::transaction(static function (PDO $tx) use ($ids, $actorUserId): int {
                $oldMap = [];
                foreach ($tx->query('SELECT id, position FROM demons')->fetchAll() as $r) {
                    $oldMap[(int) $r['id']] = (int) $r['position'];
                }
                // Park all reordered rows out of unique range first
                $park = $tx->prepare('UPDATE demons SET position = :tmp WHERE id = :id');
                foreach ($ids as $idx => $id) {
                    if (isset($oldMap[$id])) {
                        $park->execute([':tmp' => 500000 + $idx, ':id' => $id]);
                    }
                }
                $place = $tx->prepare('UPDATE demons SET position = :pos, legacy = :leg WHERE id = :id');
                $hist = $tx->prepare('INSERT INTO position_history (demon_id, old_position, new_position, action, changed_by_user_id, note) VALUES (:d, :op, :np, "moved", :u, "Reordered via drag-and-drop")');
                $changes = 0;
                $pos = 1;
                foreach ($ids as $id) {
                    if (!isset($oldMap[$id])) continue;
                    $leg = $pos > ScoringService::extendedLimit() ? 1 : 0;
                    $place->execute([':pos' => $pos, ':leg' => $leg, ':id' => $id]);
                    if ($oldMap[$id] !== $pos) {
                        $hist->execute([':d' => $id, ':op' => $oldMap[$id], ':np' => $pos, ':u' => $actorUserId]);
                        $changes++;
                    }
                    $pos++;
                }
                return $changes;
            });

            (new FileCache())->clear();
            AuditService::log(AuthService::currentUser(), 'level.reorder', 'demons', null, "Drag-and-drop reordered levels ({$moved} moved)");
            return ['ok' => true, 'moved' => $moved];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * 4.6 Export JSON / CSV / lightweight SQL dump of core list tables.
     */
    public function exportBackup(string $format): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $demons = $pdo->query('SELECT position, name, publisher, verifier, creator, requirement, level_id, video_url, banner_url FROM demons ORDER BY position ASC')->fetchAll();

        if ($format === 'csv') {
            $lines = ["position,name,publisher,verifier,requirement,level_id,video_url"];
            foreach ($demons as $d) {
                $row = array_map(static fn ($v): string => '"' . str_replace('"', '""', (string) ($v ?? '')) . '"', [
                    $d['position'], $d['name'], $d['publisher'], $d['verifier'], $d['requirement'], $d['level_id'], $d['video_url'],
                ]);
                $lines[] = implode(',', $row);
            }
            return ['ok' => true, 'filename' => 'tdl-levels-' . date('Y-m-d') . '.csv', 'mime' => 'text/csv; charset=UTF-8', 'content' => implode("\n", $lines) . "\n"];
        }

        $players = $pdo->query('SELECT id, username, display_name, country_code, points, bonus_points, role FROM users ORDER BY points DESC')->fetchAll();
        $completions = $pdo->query('SELECT id, demon_id, user_id, player_name, progress, video_url, created_at FROM completions ORDER BY id ASC')->fetchAll();

        return [
            'ok' => true,
            'filename' => 'tdl-backup-' . date('Y-m-d') . '.json',
            'mime' => 'application/json; charset=UTF-8',
            'content' => (string) json_encode([
                'exported_at' => gmdate('c'),
                'version' => Config::get('app.version', '2.0.0'),
                'demons' => $demons,
                'players' => $players,
                'completions' => $completions,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    private function hasBannerColumns(PDO $pdo): bool
    {
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'demons' AND column_name = 'banner_url'"
        );
        return $stmt && (int) $stmt->fetchColumn() > 0;
    }
}
