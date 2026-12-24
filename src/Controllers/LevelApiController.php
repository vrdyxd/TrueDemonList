<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\DemoLevelProvider;
use App\Services\LevelRepository;
use Throwable;

final class LevelApiController extends BaseController
{
    /**
     * GET /api/levels — AJAX search, filter, and lazy pagination.
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $page = max(1, (int) $request->query('page', 1));
        $perPageRaw = $request->query('per_page', null);
        $perPage = is_numeric($perPageRaw) ? (int) $perPageRaw : null;

        $favIdsRaw = trim((string) $request->query('favorite_ids', ''));
        $favIds = $favIdsRaw !== ''
            ? array_values(array_filter(array_map('intval', explode(',', $favIdsRaw)), static fn (int $v): bool => $v > 0))
            : [];

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tier' => trim((string) $request->query('tier', 'all')),
            'creator' => trim((string) $request->query('creator', '')),
            'verifier' => trim((string) $request->query('verifier', '')),
            'victors_min' => $request->query('victors_min', ''),
            'victors_max' => $request->query('victors_max', ''),
            'rank_min' => $request->query('rank_min', ''),
            'rank_max' => $request->query('rank_max', ''),
            'tags' => trim((string) $request->query('tags', '')),
            'favorites' => (string) $request->query('favorites', ''),
            'favorite_ids' => $favIds,
            'completion_filter' => trim((string) $request->query('completion_filter', 'all')),
            'filter_user' => trim((string) $request->query('filter_user', '')),
            'filter_clan' => trim((string) $request->query('filter_clan', '')),
            'sort' => trim((string) $request->query('sort', 'rank_asc')),
        ];

        $result = $isDemo
            ? DemoLevelProvider::search($filters, $page, $perPage)
            : (new LevelRepository())->search($filters, $page, $perPage, Session::userId());

        return $this->json(array_merge(['ok' => true], $result));
    }

    /**
     * POST /api/favorites/toggle — Toggle favorite for logged-in user (or localStorage hint for guests).
     *
     * @param array<string, string> $params
     */
    public function toggleFavorite(Request $request, array $params = []): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }

        $demonId = (int) $request->input('demon_id', 0);
        if ($demonId <= 0) {
            return $this->json(['ok' => false, 'error' => 'Invalid level ID.'], 422);
        }

        $userId = Session::userId();
        if ($userId === null) {
            return $this->json([
                'ok' => true,
                'storage' => 'local',
                'demon_id' => $demonId,
            ]);
        }

        try {
            $repo = new LevelRepository();
            $isFavorite = $repo->toggleFavorite($userId, $demonId);
            return $this->json([
                'ok' => true,
                'storage' => 'db',
                'demon_id' => $demonId,
                'is_favorite' => $isFavorite,
            ]);
        } catch (Throwable) {
            return $this->json(['ok' => false, 'error' => 'Could not update favorite.'], 500);
        }
    }

    /**
     * POST /api/levels/:rank/rate — Victors-only Community Rating (Gameplay / Decoration / Fun).
     *
     * @param array<string, string> $params
     */
    public function rate(Request $request, array $params): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }

        $userId = Session::userId();
        if ($userId === null) {
            return $this->json(['ok' => false, 'error' => __('level.rate_login_hint')], 401);
        }

        $rank = isset($params['rank']) ? (int) $params['rank'] : 0;
        $gameplay = (int) $request->input('gameplay', 0);
        $decoration = (int) $request->input('decoration', 0);
        $fun = (int) $request->input('fun', 0);

        $repo = new LevelRepository();
        $result = $repo->submitRating($rank, $userId, $gameplay, $decoration, $fun);

        return $this->json($result, $result['ok'] ? 200 : 403);
    }
}
