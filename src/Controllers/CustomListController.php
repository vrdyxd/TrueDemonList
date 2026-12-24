<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\CustomListService;
use App\Services\DemoSocialProvider;

final class CustomListController extends BaseController
{
    /**
     * GET /lists
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $q = trim((string) $request->query('q', ''));
        $user = AuthService::currentUser();

        if ($isDemo) {
            $lists = DemoSocialProvider::customLists();
            $data = ['db_connected' => false, 'items' => $lists, 'mine' => []];
        } else {
            $data = (new CustomListService())->directory($q, Session::userId());
        }

        return $this->render('pages/custom_lists', $request, [
            'pageTitle' => __('nav.custom_lists'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'searchQuery' => $q,
            'user' => $user,
            'lists' => $data['items'],
            'myLists' => $data['mine'],
            'dbConnected' => $data['db_connected'],
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /lists/create
     *
     * @param array<string, string> $params
     */
    public function create(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('lists'));
        }

        $userId = Session::userId();
        if ($userId === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login?next=' . rawurlencode(Config::url('lists'))));
        }

        $res = (new CustomListService())->create($userId, $request->post);
        if (!$res['ok']) {
            Session::flash('error', $res['error'] ?? 'Error');
            return Response::redirect(Config::url('lists'));
        }

        Session::flash('success', __('custom_lists.created_ok'));
        return Response::redirect(Config::url('lists/' . rawurlencode((string) $res['slug'])));
    }

    /**
     * GET /lists/:slug
     *
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $isDemo = is_demo_mode($request);

        $list = $isDemo
            ? DemoSocialProvider::customListBySlug($slug)
            : (new CustomListService())->findBySlug($slug, Session::userId());

        if ($list === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('custom_lists.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('custom_lists.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/custom_list_detail', $request, [
            'pageTitle' => (string) $list['title'],
            'activeNav' => 'explore',
            'list' => $list,
            'isDemo' => $isDemo,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * POST /lists/:slug/action
     *
     * @param array<string, string> $params
     */
    public function action(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $backUrl = Config::url('lists/' . rawurlencode($slug));

        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect($backUrl);
        }

        $userId = Session::userId();
        if ($userId === null) {
            Session::flash('error', __('auth.login_required'));
            return Response::redirect(Config::url('login'));
        }

        $service = new CustomListService();
        $act = (string) $request->input('act', '');

        if ($act === 'import') {
            $rawIds = $request->post['demon_ids'] ?? [$request->input('demon_id', 0)];
            $ids = is_array($rawIds) ? array_map('intval', $rawIds) : [(int) $rawIds];
            $res = $service->importLevels($slug, $userId, $ids, (string) $request->input('note', ''));
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok']
                ? __('custom_lists.imported_count', ['count' => (int) $res['added']])
                : ($res['error'] ?? 'Error'));
            return Response::redirect($backUrl);
        }

        if ($act === 'add_custom') {
            $res = $service->addCustomLevel($slug, $userId, $request->post);
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('custom_lists.custom_added_ok') : ($res['error'] ?? 'Error'));
            return Response::redirect($backUrl);
        }

        if ($act === 'remove') {
            $service->removeLevel($slug, $userId, (int) $request->input('demon_id', 0), (int) $request->input('entry_id', 0));
            return Response::redirect($backUrl);
        }

        if ($act === 'move_up' || $act === 'move_down') {
            $service->moveLevel($slug, $userId, (int) $request->input('demon_id', 0), $act === 'move_up' ? 'up' : 'down', (int) $request->input('entry_id', 0));
            return Response::redirect($backUrl);
        }

        if ($act === 'update_meta') {
            $service->updateMeta($slug, $userId, $request->post);
            Session::flash('success', __('custom_lists.updated_ok'));
            return Response::redirect($backUrl);
        }

        if ($act === 'delete') {
            if ($service->deleteList($slug, $userId)) {
                Session::flash('success', __('custom_lists.deleted_ok'));
                return Response::redirect(Config::url('lists'));
            }
        }

        return Response::redirect($backUrl);
    }

    /**
     * GET /api/custom-lists/:slug/levels — JSON pool for Roulette & Wheel Spinner.
     *
     * @param array<string, string> $params
     */
    public function apiLevels(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $list = (new CustomListService())->findBySlug($slug, Session::userId());
        if ($list === null) {
            return Response::json(['ok' => false, 'items' => []], 404);
        }
        $items = [];
        foreach ((array) ($list['levels'] ?? []) as $lv) {
            $thumb = $lv['thumbnail_url'] ?? ($lv['banner']['static_url'] ?? null);
            $items[] = [
                'id' => (int) ($lv['demon_id'] ?: $lv['entry_id']),
                'position' => (int) $lv['custom_position'],
                'name' => (string) $lv['name'],
                'publisher' => (string) ($lv['publisher'] ?? ''),
                'verifier' => (string) ($lv['verifier'] ?? ''),
                'thumbnail_url' => $thumb,
                'url' => (string) ($lv['official_url'] ?? '#'),
            ];
        }
        return Response::json(['ok' => true, 'items' => $items, 'has_more' => false]);
    }
}
