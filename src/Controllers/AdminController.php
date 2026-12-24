<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\StatsService;
use Throwable;

final class AdminController extends BaseController
{
    /** @var list<string> */
    private const SECTIONS = ['submissions', 'records', 'levels', 'pending', 'upcoming', 'tags', 'achievements', 'clans', 'packs', 'users', 'staff_activity', 'platform'];

    /**
     * GET /admin
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::redirect(Config::url('login?next=' . rawurlencode(Config::url('admin'))));
        }

        if (!AdminService::canReview($user)) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '403 — Forbidden',
                'statusCode' => 403,
                'errorMessage' => __('admin.forbidden'),
                'requestPath' => $request->path,
            ], 403);
        }

        $section = strtolower(trim((string) $request->query('section', 'submissions')));
        if (!in_array($section, self::SECTIONS, true)) {
            $section = 'submissions';
        }
        if ($section !== 'submissions' && !AdminService::canEdit($user)) {
            $section = 'submissions';
        }

        $editLevelId = is_numeric($request->query('edit_level', null)) ? (int) $request->query('edit_level') : null;
        $userQuery = trim((string) $request->query('q', ''));

        $service = new AdminService();
        $data = $service->dashboardData($section, $editLevelId, $userQuery);

        // Optional 1-click "Place on List ->" prefill from Pending List into Level Editor
        $fromPendingId = is_numeric($request->query('from_pending', null)) ? (int) $request->query('from_pending') : 0;
        if ($section === 'levels' && empty($data['edit_level']) && $fromPendingId > 0) {
            $pend = $service->findPendingLevel($fromPendingId);
            if ($pend !== null) {
                $data['edit_level'] = [
                    'id' => 0,
                    'position' => (int) ($pend['expected_position'] ?: (count($data['levels'] ?? []) + 1)),
                    'name' => (string) $pend['name'],
                    'publisher' => (string) ($pend['publisher'] ?: $pend['creators']),
                    'creator' => (string) $pend['creators'],
                    'verifier' => (string) $pend['verifier'],
                    'level_id' => (string) ($pend['level_id'] ?? ''),
                    'video_url' => (string) ($pend['video_url'] ?? ''),
                    'banner_url' => (string) ($pend['banner_url'] ?? ''),
                    'requirement' => 100,
                ];
            }
        }

        return $this->render('pages/admin', $request, [
            'pageTitle' => __('nav.admin'),
            'activeNav' => 'admin',
            'user' => $user,
            'canEdit' => AdminService::canEdit($user),
            'isOwner' => AdminService::isOwner($user),
            'section' => $section,
            'data' => $data,
            'userQuery' => $userQuery,
            'newPlainToken' => Session::flash('new_api_token'),
            'newResetLink' => Session::flash('new_reset_link'),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /admin/action
     *
     * @param array<string, string> $params
     */
    public function action(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if ($user === null || !AdminService::canReview($user)) {
            return Response::redirect(Config::url('login'));
        }

        $section = strtolower(trim((string) $request->input('section', 'submissions')));
        if (!in_array($section, self::SECTIONS, true)) {
            $section = 'submissions';
        }
        $backUrl = Config::url('admin?section=' . $section);

        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($backUrl);
        }

        $service = new AdminService();
        $act = (string) $request->input('act', '');
        $uid = (int) $user['id'];

        // Actions allowed for list_helper+
        if ($act === 'approve_submission' || $act === 'reject_submission') {
            $res = $service->reviewSubmission(
                (int) $request->input('submission_id', 0),
                $uid,
                $act === 'approve_submission',
                (string) $request->input('review_note', '')
            );
            Session::flash($res['ok'] ? 'success' : 'error', (string) ($res['ok'] ? ($res['message'] ?? 'OK') : ($res['error'] ?? 'Error')));
            return Response::redirect($backUrl);
        }
        if ($act === 'claim_submission') {
            $res = $service->claimSubmission((int) $request->input('submission_id', 0), $uid);
            Session::flash($res['ok'] ? 'success' : 'error', (string) ($res['ok'] ? ($res['message'] ?? 'OK') : ($res['error'] ?? 'Error')));
            return Response::redirect($backUrl);
        }

        // Everything else requires list_editor or owner
        if (!AdminService::canEdit($user)) {
            Session::flash('error', __('admin.forbidden'));
            return Response::redirect($backUrl);
        }

        $res = match ($act) {
            'save_level' => $service->saveLevel(
                $request->post,
                $uid,
                is_numeric($request->input('id', null)) && (int) $request->input('id') > 0 ? (int) $request->input('id') : null
            ),
            'delete_level' => $service->deleteLevel((int) $request->input('id', 0)),
            'add_record' => $service->addCompletion($request->post, $uid),
            'update_record' => $service->updateCompletion((int) $request->input('id', 0), (int) $request->input('progress', 100), (string) $request->input('video_url', '')),
            'delete_record' => $service->deleteCompletion((int) $request->input('id', 0)),
            'merge_records' => $service->mergeOrphanRecords((string) $request->input('player_name', ''), (string) $request->input('target_username', '')),
            'approve_staff_app' => $service->reviewStaffApplication((int) $request->input('app_id', 0), $uid, true, (string) $request->input('review_note', '')),
            'reject_staff_app' => $service->reviewStaffApplication((int) $request->input('app_id', 0), $uid, false, (string) $request->input('review_note', '')),
            'save_pending' => $service->savePendingLevel($request->post, $uid),
            'delete_pending' => $service->deletePendingLevel((int) $request->input('id', 0)),
            'mark_pending_placed' => $service->markPendingPlaced((int) $request->input('id', 0)),
            'save_upcoming' => $service->saveUpcoming($request->post),
            'delete_upcoming' => $service->deleteUpcoming((int) $request->input('id', 0)),
            'create_tag' => $service->createTag($request->post),
            'delete_tag' => $service->deleteTag((int) $request->input('id', 0)),
            'create_achievement' => $service->createAchievement($request->post, $uid),
            'grant_achievement' => $service->grantAchievementByUsername(
                (int) $request->input('achievement_id', 0),
                (string) $request->input('username', ''),
                $uid,
                (string) $request->input('grant_note', '')
            ),
            'create_pack' => $service->createPack($request->post, $uid),
            'update_pack' => $service->updatePack((int) $request->input('id', 0), $request->post),
            'delete_pack' => $service->deletePack((int) $request->input('id', 0)),
            'clan_verify' => $service->moderateClan((int) $request->input('id', 0), 'verify'),
            'clan_delete' => $service->moderateClan((int) $request->input('id', 0), 'delete'),
            'update_user' => $service->updateUser((int) $request->input('user_id', 0), $request->post, $user),
            'assign_badge' => $service->assignStaffBadge((string) $request->input('username', ''), (int) $request->input('badge_id', 0), !empty($request->input('remove', ''))),
            'save_guidelines' => $service->saveGuidelines((string) $request->input('locale', 'ru'), (string) $request->input('content', '')),
            'gen_reset_link' => (static function () use ($request): array {
                $r = AuthService::createPasswordReset((string) $request->input('username', ''), true);
                if ($r['ok'] && !empty($r['token'])) {
                    Session::flash('new_reset_link', Config::publicUrl('reset-password?token=' . $r['token']));
                    return ['ok' => true, 'message' => __('admin.reset_link_ok')];
                }
                return $r;
            })(),
            'sync_points' => (static function (): array {
                $r = (new StatsService())->syncUserPoints();
                return $r['ok']
                    ? ['ok' => true, 'message' => sprintf('Synced %d users (%d updated).', $r['processed'], $r['updated'])]
                    : ['ok' => false, 'error' => __('auth.db_unavailable')];
            })(),
            'clear_cache' => ['ok' => true, 'message' => sprintf('Cleared %d cache entries.', (new FileCache())->clear())],
            default => null,
        };

        // Owner-only platform actions
        if ($res === null && AdminService::isOwner($user)) {
            if ($act === 'save_translation') {
                $res = $service->saveTranslation(
                    (string) $request->input('locale', ''),
                    (string) $request->input('translation_key', ''),
                    (string) $request->input('value', ''),
                    $uid
                );
            } elseif ($act === 'save_home_hero') {
                $res = $service->saveHomeHero($request->post, $uid);
            } elseif ($act === 'create_api_token') {
                $tokRes = $service->createApiToken(
                    (string) $request->input('name', ''),
                    (string) $request->input('scopes', 'read,notify'),
                    $uid
                );
                if ($tokRes['ok'] && !empty($tokRes['plain_token'])) {
                    Session::flash('new_api_token', (string) $tokRes['plain_token']);
                    $res = ['ok' => true, 'message' => __('admin.token_created_ok')];
                } else {
                    $res = $tokRes;
                }
            } elseif ($act === 'revoke_api_token') {
                $res = $service->revokeApiToken((int) $request->input('id', 0));
            } elseif ($act === 'import_levels_batch') {
                $res = $service->importLevelsBatch((string) $request->input('batch_payload', ''), $uid);
            } elseif ($act === 'flush_daily_digest') {
                $res = \App\Services\AnnouncementService::flushDailyDigest();
            } elseif ($act === 'run_migrations') {
                try {
                    $pdo = Database::connection();
                    $migrator = new Migrator(
                        $pdo,
                        Config::rootPath('db/migrations'),
                        (int) Config::hostingLimit('max_execution_guard_seconds', 18)
                    );
                    $mr = $migrator->runPending();
                    $res = ['ok' => true, 'message' => implode(' | ', $mr['logs'])];
                } catch (Throwable $e) {
                    $res = ['ok' => false, 'error' => $e->getMessage()];
                }
            }
        }

        if ($res === null) {
            $res = ['ok' => false, 'error' => __('admin.forbidden')];
        }

        Session::flash($res['ok'] ? 'success' : 'error', (string) ($res['ok'] ? ($res['message'] ?? 'OK') : ($res['error'] ?? 'Error')));
        return Response::redirect($backUrl);
    }

    /**
     * POST /admin/levels/reorder — AJAX drag-and-drop atomic level reorder (4.6).
     */
    public function reorderLevels(Request $request, array $params = []): Response
    {
        if ($csrf = $this->requireCsrf($request)) return $csrf;
        $user = AuthService::currentUser();
        if (!AdminService::canEdit($user)) return $this->json(['ok' => false, 'error' => __('admin.forbidden')], 403);
        $body = $request->json() ?? $request->post;
        $ids = isset($body['ids']) && is_array($body['ids']) ? $body['ids'] : [];
        $res = (new AdminService())->reorderLevels($ids, (int) $user['id']);
        return $this->json($res, $res['ok'] ? 200 : 400);
    }

    /**
     * POST /admin/sync-points-chunk — AJAX cursor-based chunked points sync (6.1).
     */
    public function syncPointsChunk(Request $request, array $params = []): Response
    {
        if ($csrf = $this->requireCsrf($request)) return $csrf;
        $user = AuthService::currentUser();
        if (!AdminService::canEdit($user)) return $this->json(['ok' => false, 'error' => __('admin.forbidden')], 403);
        $body = $request->json() ?? $request->post;
        $offset = max(0, (int) ($body['offset'] ?? 0));
        $chunk = max(10, min(250, (int) ($body['chunk'] ?? Config::hostingLimit('inline_points_recalc_limit', 60))));
        return $this->json((new StatsService())->syncUserPointsChunk($offset, $chunk));
    }

    /**
     * GET /admin/export?format=json|csv — Download full list backup (4.6).
     */
    public function export(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if (!AdminService::canEdit($user)) return Response::text('Forbidden', 403);
        $format = strtolower((string) $request->query('format', 'json')) === 'csv' ? 'csv' : 'json';
        $res = (new AdminService())->exportBackup($format);
        if (!$res['ok']) return Response::text((string) ($res['error'] ?? 'Error'), 500);
        return Response::download((string) $res['content'], (string) $res['filename'], (string) $res['mime']);
    }

    /**
     * GET/POST /api/v1/bot/flush-digest — Cron/Bot trigger to publish daily Extended/Advanced text digest.
     */
    public function flushDigestApi(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        $isStaff = $user !== null && AdminService::canEdit($user);
        $headerKey = trim((string) ($request->query('key', '') ?: ($_SERVER['HTTP_X_API_KEY'] ?? '')));
        $secretKey = trim((string) Config::get('app.cron_secret', ''));
        if (!$isStaff && ($secretKey === '' || !hash_equals($secretKey, $headerKey))) {
            return $this->json(['ok' => false, 'error' => 'Unauthorized'], 403);
        }
        return $this->json(\App\Services\AnnouncementService::flushDailyDigest());
    }
}
