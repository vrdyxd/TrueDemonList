<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\ClanService;
use App\Services\DemoSocialProvider;

final class ClanController extends BaseController
{
    /**
     * GET /clans
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $q = trim((string) $request->query('q', ''));
        $user = AuthService::currentUser();

        if ($isDemo) {
            $clans = DemoSocialProvider::clans();
            if ($q !== '') {
                $ql = mb_strtolower($q, 'UTF-8');
                $clans = array_values(array_filter($clans, static fn (array $c): bool =>
                    str_contains(mb_strtolower($c['name'] . ' ' . $c['tag'], 'UTF-8'), $ql)
                ));
            }
            $data = ['db_connected' => false, 'items' => $clans, 'user_invites' => []];
        } else {
            $data = (new ClanService())->directory($q, Session::userId());
        }

        return $this->render('pages/clans', $request, [
            'pageTitle' => __('nav.clans'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'searchQuery' => $q,
            'user' => $user,
            'clans' => $data['items'],
            'userInvites' => $data['user_invites'],
            'dbConnected' => $data['db_connected'],
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * GET /my-clans — Logged-in player's clans, invites, and Create a Clan prompt.
     *
     * @param array<string, string> $params
     */
    public function myClans(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login?next=' . rawurlencode(Config::url('my-clans'))));
        }

        $data = (new ClanService())->userClans((int) $user['id']);

        return $this->render('pages/my_clans', $request, [
            'pageTitle' => __('nav.my_clans'),
            'activeNav' => 'profile',
            'user' => $user,
            'clans' => $data['clans'],
            'invites' => $data['invites'],
            'applications' => $data['applications'],
            'dbConnected' => $data['db_connected'],
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /clans/create
     *
     * @param array<string, string> $params
     */
    public function create(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('clans'));
        }

        $userId = Session::userId();
        if ($userId === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login?next=' . rawurlencode(Config::url('clans'))));
        }

        $res = (new ClanService())->create($userId, $request->post);
        if (!$res['ok']) {
            Session::flash('error', $res['error'] ?? __('clans.create_failed'));
            return Response::redirect(Config::url('clans'));
        }

        Session::flash('success', __('clans.created_ok'));
        return Response::redirect(Config::url('clans/' . rawurlencode((string) $res['slug'])));
    }

    /**
     * GET /clans/:slug
     *
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $isDemo = is_demo_mode($request);

        $clan = $isDemo
            ? DemoSocialProvider::clanBySlug($slug)
            : (new ClanService())->findBySlug($slug, Session::userId());

        if ($clan === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('clans.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('clans.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/clan_detail', $request, [
            'pageTitle' => '[' . $clan['tag'] . '] ' . $clan['name'],
            'activeNav' => 'explore',
            'clan' => $clan,
            'isDemo' => $isDemo,
            'isLoggedIn' => Session::userId() !== null,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /clans/:slug/action
     *
     * @param array<string, string> $params
     */
    public function action(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $backUrl = Config::url('clans/' . rawurlencode($slug));

        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($backUrl);
        }

        $userId = Session::userId();
        if ($userId === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login?next=' . rawurlencode($backUrl)));
        }

        $service = new ClanService();
        $clan = $service->findBySlug($slug, $userId);
        if ($clan === null) {
            Session::flash('error', __('clans.not_found'));
            return Response::redirect(Config::url('clans'));
        }

        $clanId = (int) $clan['id'];
        $act = (string) $request->input('act', '');
        $targetUserId = (int) $request->input('target_user_id', 0);

        $res = match ($act) {
            'join' => $service->joinOrApply($clanId, $userId),
            'accept_invite' => $service->acceptInvite($clanId, $userId),
            'decline_invite' => $service->leaveOrKick($clanId, $userId, $userId),
            'set_primary' => $service->setPrimaryClan($clanId, $userId)
                ? ['ok' => true, 'message' => __('clans.primary_updated')]
                : ['ok' => false, 'error' => __('clans.no_permission')],
            'leave' => $service->leaveOrKick($clanId, $userId, $userId),
            'kick' => $service->leaveOrKick($clanId, $userId, $targetUserId),
            'invite' => $service->inviteByUsername($clanId, $userId, (string) $request->input('username', '')),
            'approve' => $service->reviewApplication($clanId, $userId, $targetUserId, true),
            'reject' => $service->reviewApplication($clanId, $userId, $targetUserId, false),
            'promote' => $service->setMemberRole($clanId, $userId, $targetUserId, 'officer'),
            'demote' => $service->setMemberRole($clanId, $userId, $targetUserId, 'member'),
            'transfer_ownership' => $service->transferOwnership($clanId, $userId, $targetUserId),
            'update_settings' => $service->updateSettings($clanId, $userId, $request->post),
            'delete_clan' => $service->deleteClan($clanId, $userId),
            default => ['ok' => false, 'error' => 'Unknown clan action.'],
        };

        Session::flash($res['ok'] ? 'success' : 'error', (string) ($res['ok'] ? ($res['message'] ?? 'OK') : ($res['error'] ?? 'Error')));
        if ($act === 'delete_clan' && $res['ok']) {
            return Response::redirect(Config::url('clans'));
        }
        return Response::redirect($backUrl);
    }
}
