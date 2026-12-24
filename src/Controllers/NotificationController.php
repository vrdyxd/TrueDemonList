<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\NotificationService;

final class NotificationController extends BaseController
{
    /**
     * GET /notifications
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        $unreadOnly = (string) $request->query('filter', '') === 'unread';
        $page = max(1, (int) $request->query('page', 1));

        $feed = $user !== null
            ? NotificationService::listForUser((int) $user['id'], $unreadOnly, $page, 25)
            : ['items' => [], 'unread_count' => 0, 'total' => 0, 'has_more' => false];

        return $this->render('pages/notifications', $request, [
            'pageTitle' => __('nav.notifications'),
            'activeNav' => 'notifications',
            'user' => $user,
            'unreadOnly' => $unreadOnly,
            'page' => $page,
            'feed' => $feed,
        ]);
    }

    /**
     * GET /api/notifications — Lazy AJAX dropdown feed for navbar bell.
     *
     * @param array<string, string> $params
     */
    public function apiList(Request $request, array $params = []): Response
    {
        $userId = Session::userId();
        if ($userId === null) {
            return $this->json(['ok' => true, 'logged_in' => false, 'unread_count' => 0, 'items' => []]);
        }

        $feed = NotificationService::listForUser($userId, false, 1, 10);
        return $this->json([
            'ok' => true,
            'logged_in' => true,
            'unread_count' => $feed['unread_count'],
            'items' => $feed['items'],
        ]);
    }

    /**
     * POST /api/notifications/read
     *
     * @param array<string, string> $params
     */
    public function apiMarkRead(Request $request, array $params = []): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }
        $userId = Session::userId();
        if ($userId === null) {
            return $this->json(['ok' => false, 'error' => __('auth.login_required')], 401);
        }

        $id = (int) $request->input('id', 0);
        if ($id > 0) {
            NotificationService::markRead($userId, $id);
        }

        return $this->json([
            'ok' => true,
            'unread_count' => NotificationService::unreadCount($userId),
        ]);
    }

    /**
     * POST /api/notifications/read-all
     *
     * @param array<string, string> $params
     */
    public function apiMarkAllRead(Request $request, array $params = []): Response
    {
        if (!$request->isAjax() && !Security::verifyCsrfToken($request->csrfFromRequest())) {
            return Response::redirect(Config::url('notifications'));
        }
        if ($request->isAjax()) {
            if ($csrfError = $this->requireCsrf($request)) {
                return $csrfError;
            }
        }

        $userId = Session::userId();
        if ($userId === null) {
            return $request->isAjax()
                ? $this->json(['ok' => false, 'error' => __('auth.login_required')], 401)
                : Response::redirect(Config::url('login'));
        }

        NotificationService::markAllRead($userId);

        if ($request->isAjax()) {
            return $this->json(['ok' => true, 'unread_count' => 0]);
        }
        return Response::redirect(Config::url('notifications'));
    }
}
