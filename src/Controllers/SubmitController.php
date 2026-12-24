<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\ScoringService;
use Throwable;

final class SubmitController extends BaseController
{
    /** @var list<string> */
    private const SUBMIT_TYPES = ['completion', 'demon', 'upcoming', 'pack', 'opinion', 'idea'];

    /** @var list<string> */
    private const STAFF_ROLES = ['list_helper', 'list_editor', 'exposer'];

    /**
     * GET /submit
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        $type = strtolower(trim((string) $request->query('type', 'completion')));
        if (!in_array($type, self::SUBMIT_TYPES, true)) {
            $type = 'completion';
        }

        $preselectedDemon = trim((string) $request->query('demon', ''));
        $prefillProgress = is_numeric($request->query('progress', ''))
            ? max(1, min(100, (int) $request->query('progress')))
            : 100;
        $prefillVideo = Security::sanitizeExternalUrl((string) $request->query('video', ''), ['https', 'http'], 255) ?? '';
        $demons = [];
        $recentSubmissions = [];
        $dbConnected = false;

        $pdo = Database::tryConnection();
        if ($pdo !== null) {
            $dbConnected = true;
            try {
                $demons = $pdo->query('SELECT id, position, name, requirement FROM demons ORDER BY position ASC')->fetchAll();
                if ($user !== null) {
                    $subStmt = $pdo->prepare(
                        'SELECT id, type, demon_name, progress, status, review_note, created_at
                         FROM submissions
                         WHERE submitted_by_user_id = :u
                         ORDER BY created_at DESC
                         LIMIT 25'
                    );
                    $subStmt->execute([':u' => (int) $user['id']]);
                    $recentSubmissions = $subStmt->fetchAll();
                }
            } catch (Throwable) {
                $dbConnected = false;
            }
        }

        return $this->render('pages/submit', $request, [
            'pageTitle' => __('nav.submit'),
            'activeNav' => 'submit',
            'activeType' => $type,
            'preselectedDemon' => $preselectedDemon,
            'prefillProgress' => $prefillProgress,
            'prefillVideo' => $prefillVideo,
            'user' => $user,
            'demons' => $demons,
            'recentSubmissions' => $recentSubmissions,
            'dbConnected' => $dbConnected,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /submit
     *
     * @param array<string, string> $params
     */
    public function store(Request $request, array $params = []): Response
    {
        $type = strtolower(trim((string) $request->input('type', 'completion')));
        if (!in_array($type, self::SUBMIT_TYPES, true)) {
            $type = 'completion';
        }
        $backUrl = Config::url('submit?type=' . $type);

        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($backUrl);
        }

        $user = AuthService::currentUser();
        if ($user === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login?next=' . rawurlencode($backUrl)));
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            Session::flash('error', __('auth.db_unavailable'));
            return Response::redirect($backUrl);
        }

        $rawVideo = trim((string) $request->input('video_url', ''));
        $videoUrl = $rawVideo !== '' ? Security::sanitizeExternalUrl($rawVideo, ['https', 'http'], 255) : null;
        $rawUrl = Security::sanitizeExternalUrl((string) $request->input('raw_footage_url', ''), ['https', 'http'], 255);
        $notes = trim((string) $request->input('notes', ''));
        $notes = $notes !== '' ? mb_substr($notes, 0, 2000, 'UTF-8') : null;
        $playerLabel = AuthService::displayName($user);
        $uid = (int) $user['id'];

        try {
            if ($type === 'completion') {
                if ($videoUrl === null) {
                    Session::flash('error', __('submit.invalid_video_url'));
                    return Response::redirect($backUrl);
                }
                $demonId = (int) $request->input('demon_id', 0);
                $progress = max(1, min(100, (int) $request->input('progress', 100)));
                $platform = mb_substr(trim((string) $request->input('platform', 'PC')), 0, 50, 'UTF-8');
                $fps = (int) $request->input('refresh_rate', 0);
                $refreshRate = ($fps >= 30 && $fps <= 2000) ? $fps : null;

                $dStmt = $pdo->prepare('SELECT id, name, position, requirement FROM demons WHERE id = :id LIMIT 1');
                $dStmt->execute([':id' => $demonId]);
                $demon = $dStmt->fetch();
                if (!is_array($demon)) {
                    Session::flash('error', __('submit.select_valid_level'));
                    return Response::redirect($backUrl);
                }

                $minReq = ((int) $demon['position'] > ScoringService::listPercentMaxRank())
                    ? 100
                    : (int) $demon['requirement'];

                if ($progress < $minReq) {
                    Session::flash('error', __('submit.progress_below_requirement', ['req' => $minReq]));
                    return Response::redirect($backUrl);
                }

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_id, demon_name, player_name, submitted_by_user_id, video_url, raw_footage_url, platform, refresh_rate, progress, notes, status)
                     VALUES
                        ("completion", :did, :dname, :player, :uid, :vid, :raw, :plat, :fps, :prog, :notes, "pending")'
                )->execute([
                    ':did' => $demonId,
                    ':dname' => (string) $demon['name'],
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':vid' => $videoUrl,
                    ':raw' => $rawUrl,
                    ':plat' => $platform !== '' ? $platform : null,
                    ':fps' => $refreshRate,
                    ':prog' => $progress,
                    ':notes' => $notes,
                ]);
            } elseif ($type === 'demon') {
                if ($videoUrl === null) {
                    Session::flash('error', __('submit.invalid_video_url'));
                    return Response::redirect($backUrl);
                }
                $demonName = trim((string) $request->input('demon_name', ''));
                $publisher = trim((string) $request->input('publisher', ''));
                $creatorsRaw = trim((string) $request->input('creators', ''));
                $creatorsList = array_values(array_filter(array_map('trim', explode(',', $creatorsRaw)), static fn (string $v): bool => $v !== ''));
                $difficulty = trim((string) $request->input('difficulty', 'Extreme Demon'));
                if ($demonName === '' || $publisher === '') {
                    Session::flash('error', __('submit.level_fields_required'));
                    return Response::redirect($backUrl);
                }
                $notesWithCreators = $creatorsList !== []
                    ? ('Creators: ' . implode(', ', $creatorsList) . ($notes !== null && $notes !== '' ? "\n" . $notes : ''))
                    : $notes;
                $payloadJson = $creatorsList !== []
                    ? json_encode(['creators' => $creatorsList], JSON_UNESCAPED_UNICODE)
                    : null;

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_name, difficulty, publisher, player_name, submitted_by_user_id, video_url, notes, payload_json, status)
                     VALUES
                        ("demon", :dname, :diff, :pub, :player, :uid, :vid, :notes, :pj, "pending")'
                )->execute([
                    ':dname' => mb_substr($demonName, 0, 120, 'UTF-8'),
                    ':diff' => mb_substr($difficulty !== '' ? $difficulty : 'Extreme Demon', 0, 50, 'UTF-8'),
                    ':pub' => mb_substr($publisher, 0, 120, 'UTF-8'),
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':vid' => $videoUrl,
                    ':notes' => $notesWithCreators,
                    ':pj' => $payloadJson,
                ]);
            } elseif ($type === 'upcoming') {
                $name = trim((string) $request->input('demon_name', ''));
                $creators = trim((string) $request->input('creators', ''));
                $verifier = trim((string) $request->input('verifier', ''));
                $wrPct = max(0, min(100, (int) $request->input('wr_percent', 0)));
                $wrHolder = trim((string) $request->input('wr_holder', ''));
                $expRank = trim((string) $request->input('expected_rank', ''));
                $upStatus = (string) $request->input('upcoming_status', 'verifying');
                if (!in_array($upStatus, ['verifying', 'decorating', 'open_verification', 'verified_soon'], true)) {
                    $upStatus = 'verifying';
                }
                if ($name === '' || $videoUrl === null) {
                    Session::flash('error', __('submit.upcoming_fields_required'));
                    return Response::redirect($backUrl);
                }
                $payload = json_encode([
                    'creators' => $creators,
                    'verifier' => $verifier,
                    'wr_percent' => $wrPct,
                    'wr_holder' => $wrHolder,
                    'expected_rank' => $expRank,
                    'status' => $upStatus,
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_name, publisher, player_name, submitted_by_user_id, video_url, progress, notes, payload_json, status)
                     VALUES
                        ("upcoming", :dname, :pub, :player, :uid, :vid, :wr, :notes, :pj, "pending")'
                )->execute([
                    ':dname' => mb_substr($name, 0, 120, 'UTF-8'),
                    ':pub' => mb_substr($creators !== '' ? $creators : $verifier, 0, 120, 'UTF-8'),
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':vid' => $videoUrl,
                    ':wr' => $wrPct,
                    ':notes' => $notes,
                    ':pj' => $payload,
                ]);
            } elseif ($type === 'pack') {
                $packName = trim((string) $request->input('pack_name', ''));
                $bonus = max(0.0, min(500.0, round((float) $request->input('bonus_points', 0), 2)));
                $color = Security::sanitizeHexColor((string) $request->input('color', '')) ?? '#6366f1';
                $rawIds = $request->post['demon_ids'] ?? [];
                $demonIds = is_array($rawIds)
                    ? array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $v): bool => $v > 0)))
                    : [];
                $customLevels = trim((string) $request->input('pack_levels_text', ''));
                if ($packName === '' || ($demonIds === [] && $customLevels === '')) {
                    Session::flash('error', __('submit.pack_fields_required'));
                    return Response::redirect($backUrl);
                }
                $payload = json_encode([
                    'bonus_points' => $bonus,
                    'color' => $color,
                    'demon_ids' => $demonIds,
                    'levels_text' => $customLevels,
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_name, player_name, submitted_by_user_id, notes, payload_json, status)
                     VALUES
                        ("pack", :dname, :player, :uid, :notes, :pj, "pending")'
                )->execute([
                    ':dname' => mb_substr($packName, 0, 120, 'UTF-8'),
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':notes' => $notes,
                    ':pj' => $payload,
                ]);
            } elseif ($type === 'opinion') {
                $demonId = (int) $request->input('demon_id', 0);
                $proposed = trim((string) $request->input('proposed_placement', ''));
                $prog = max(0, min(100, (int) $request->input('progress', 0)));
                $dStmt = $pdo->prepare('SELECT id, name, position FROM demons WHERE id = :id LIMIT 1');
                $dStmt->execute([':id' => $demonId]);
                $demon = $dStmt->fetch();
                if (!is_array($demon) || $proposed === '' || $notes === null) {
                    Session::flash('error', __('submit.opinion_fields_required'));
                    return Response::redirect($backUrl);
                }
                $payload = json_encode([
                    'current_position' => (int) $demon['position'],
                    'proposed_placement' => mb_substr($proposed, 0, 120, 'UTF-8'),
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_id, demon_name, player_name, submitted_by_user_id, video_url, progress, notes, payload_json, status)
                     VALUES
                        ("opinion", :did, :dname, :player, :uid, :vid, :prog, :notes, :pj, "pending")'
                )->execute([
                    ':did' => $demonId,
                    ':dname' => (string) $demon['name'],
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':vid' => $videoUrl,
                    ':prog' => $prog > 0 ? $prog : null,
                    ':notes' => $notes,
                    ':pj' => $payload,
                ]);
            } else { // idea
                $ideaTitle = trim((string) $request->input('idea_title', ''));
                $category = trim((string) $request->input('idea_category', 'feature'));
                if ($ideaTitle === '' || $notes === null) {
                    Session::flash('error', __('submit.idea_fields_required'));
                    return Response::redirect($backUrl);
                }
                $payload = json_encode([
                    'category' => mb_substr($category, 0, 50, 'UTF-8'),
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare(
                    'INSERT INTO submissions
                        (type, demon_name, difficulty, player_name, submitted_by_user_id, notes, payload_json, status)
                     VALUES
                        ("idea", :dname, :cat, :player, :uid, :notes, :pj, "pending")'
                )->execute([
                    ':dname' => mb_substr($ideaTitle, 0, 120, 'UTF-8'),
                    ':cat' => mb_substr($category, 0, 50, 'UTF-8'),
                    ':player' => $playerLabel,
                    ':uid' => $uid,
                    ':notes' => $notes,
                    ':pj' => $payload,
                ]);
            }

            Session::flash('success', __('submit.submitted_ok'));
        } catch (Throwable) {
            Session::flash('error', __('submit.submit_error'));
        }

        return Response::redirect($backUrl);
    }

    /**
     * GET /apply — Staff Application Form (List Helper / List Editor / Exposer).
     *
     * @param array<string, string> $params
     */
    public function applyForm(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        $selectedRole = strtolower(trim((string) $request->query('role', 'list_helper')));
        if (!in_array($selectedRole, self::STAFF_ROLES, true)) {
            $selectedRole = 'list_helper';
        }

        $myApps = [];
        $pdo = Database::tryConnection();
        if ($pdo !== null && $user !== null) {
            try {
                $stmt = $pdo->prepare(
                    'SELECT id, role_applied, status, review_note, created_at
                     FROM staff_applications
                     WHERE user_id = :u
                     ORDER BY created_at DESC
                     LIMIT 10'
                );
                $stmt->execute([':u' => (int) $user['id']]);
                $myApps = $stmt->fetchAll();
            } catch (Throwable) {
            }
        }

        return $this->render('pages/apply', $request, [
            'pageTitle' => __('apply.title'),
            'activeNav' => 'info',
            'user' => $user,
            'selectedRole' => $selectedRole,
            'myApplications' => $myApps,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /apply — Store Staff Application.
     *
     * @param array<string, string> $params
     */
    public function applyStore(Request $request, array $params = []): Response
    {
        $backUrl = Config::url('apply');
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($backUrl);
        }

        $user = AuthService::currentUser();
        $role = strtolower(trim((string) $request->input('role_applied', 'list_helper')));
        if (!in_array($role, self::STAFF_ROLES, true)) {
            $role = 'list_helper';
        }

        $username = $user !== null
            ? (string) $user['username']
            : trim((string) $request->input('username', ''));
        $discord = trim((string) $request->input('discord_handle', ''));
        $telegram = trim((string) $request->input('telegram_handle', ''));
        $ageTz = trim((string) $request->input('age_timezone', ''));
        $hardest = trim((string) $request->input('hardest_demon', ''));

        // Role-specific questions
        $roleAnswers = match ($role) {
            'list_editor' => [
                'editor_experience' => trim((string) $request->input('q_editor_exp', '')),
                'placement_evaluation' => trim((string) $request->input('q_editor_placement', '')),
                'availability' => trim((string) $request->input('q_editor_activity', '')),
            ],
            'exposer' => [
                'cheat_detection_methods' => trim((string) $request->input('q_exposer_methods', '')),
                'analysis_tools' => trim((string) $request->input('q_exposer_tools', '')),
                'past_cases' => trim((string) $request->input('q_exposer_cases', '')),
            ],
            default => [
                'raw_footage_experience' => trim((string) $request->input('q_helper_raw', '')),
                'mods_rules_knowledge' => trim((string) $request->input('q_helper_mods', '')),
                'daily_capacity_and_handling' => trim((string) $request->input('q_helper_volume', '')),
            ],
        };

        $nonEmpty = array_filter($roleAnswers, static fn (string $v): bool => $v !== '');
        if ($username === '' || ($discord === '' && $telegram === '') || count($nonEmpty) < count($roleAnswers)) {
            Session::flash('error', __('apply.required_fields'));
            return Response::redirect(Config::url('apply?role=' . $role));
        }

        $vals = array_values($roleAnswers);
        $experience = $vals[0] ?? '';
        $motivation = trim(($vals[1] ?? '') . "\n\n" . ($vals[2] ?? ''));
        $answersJson = json_encode($roleAnswers, JSON_UNESCAPED_UNICODE);

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            Session::flash('error', __('auth.db_unavailable'));
            return Response::redirect($backUrl);
        }

        try {
            $pdo->prepare(
                'INSERT INTO staff_applications
                    (user_id, username, role_applied, discord_handle, telegram_handle, age_timezone, hardest_demon, experience, motivation, status)
                 VALUES
                    (:uid, :uname, :role, :dc, :tg, :atz, :hrd, :exp, :mot, "pending")'
            )->execute([
                ':uid' => $user !== null ? (int) $user['id'] : null,
                ':uname' => mb_substr($username, 0, 64, 'UTF-8'),
                ':role' => $role,
                ':dc' => mb_substr($discord, 0, 80, 'UTF-8'),
                ':tg' => $telegram !== '' ? mb_substr($telegram, 0, 80, 'UTF-8') : null,
                ':atz' => $ageTz !== '' ? mb_substr($ageTz, 0, 80, 'UTF-8') : null,
                ':hrd' => $hardest !== '' ? mb_substr($hardest, 0, 120, 'UTF-8') : null,
                ':exp' => mb_substr($experience, 0, 3000, 'UTF-8'),
                ':mot' => mb_substr($motivation, 0, 3000, 'UTF-8'),
            ]);
            $appId = (int) $pdo->lastInsertId();
            try {
                $pdo->prepare('UPDATE staff_applications SET answers_json = :aj WHERE id = :id')
                    ->execute([':aj' => $answersJson, ':id' => $appId]);
            } catch (Throwable) {
            }
            Session::flash('success', __('apply.submitted_ok'));
        } catch (Throwable) {
            Session::flash('error', __('submit.submit_error'));
        }

        return Response::redirect(Config::url('apply?role=' . $role));
    }
}
