<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ThemeManager;
use App\Services\DemoLevelProvider;
use App\Services\ExpansionService;
use App\Services\LevelRepository;

final class ListController extends BaseController
{
    /**
     * Landing home page (/) with hero, live counts, feature cards, Changelog & Staff.
     *
     * @param array<string, string> $params
     */
    public function landing(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $repo = new LevelRepository();
        $exp = new ExpansionService();

        $homeStats = $repo->homeStats();
        if ($isDemo && $homeStats['users'] === 0 && $homeStats['records'] === 0 && $homeStats['levels'] === 0) {
            $homeStats = ['users' => 0, 'records' => 0, 'levels' => count(DemoLevelProvider::allLevels())];
        }

        $clData = $exp->changelog($isDemo);
        $recentChangelog = [];
        foreach ((array) ($clData['groups'] ?? []) as $date => $entries) {
            foreach ((array) $entries as $entry) {
                $entry['date'] = $date;
                $recentChangelog[] = $entry;
                if (count($recentChangelog) >= 8) {
                    break 2;
                }
            }
        }

        $staffList = $exp->staffContacts($isDemo);

        return $this->render('pages/home', $request, [
            'pageTitle' => (string) Config::get('list.name', 'True DemonList'),
            'activeNav' => 'home',
            'isDemo' => $isDemo,
            'homeStats' => $homeStats,
            'recentChangelog' => $recentChangelog,
            'staffList' => $staffList,
            'sharedTheme' => ThemeManager::sharedTheme(),
        ]);
    }

    /**
     * Level List (/list) with search, 4-tier filter, tags, Enjoyment & pagination.
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = [], ?string $forcedTier = null): Response
    {
        $repo = new LevelRepository();
        $isDemo = is_demo_mode($request);

        $tier = $forcedTier ?? strtolower(trim((string) $request->query('tier', 'all')));
        if (!in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded', 'legacy'], true)) {
            $tier = 'all';
        }

        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'tier' => $tier,
            'creator' => trim((string) $request->query('creator', '')),
            'verifier' => trim((string) $request->query('verifier', '')),
            'victors_min' => $request->query('victors_min', ''),
            'victors_max' => $request->query('victors_max', ''),
            'rank_min' => $request->query('rank_min', ''),
            'rank_max' => $request->query('rank_max', ''),
            'tags' => trim((string) $request->query('tags', '')),
            'favorites' => (string) $request->query('favorites', ''),
            'completion_filter' => trim((string) $request->query('completion_filter', 'all')),
            'filter_user' => trim((string) $request->query('filter_user', '')),
            'filter_clan' => trim((string) $request->query('filter_clan', '')),
            'sort' => trim((string) $request->query('sort', 'rank_asc')),
        ];

        $result = $isDemo
            ? DemoLevelProvider::search($filters, 1)
            : $repo->search($filters, 1, null, Session::userId());

        $tags = $isDemo ? DemoLevelProvider::defaultTags() : $repo->listAllTags();
        $tagsByCategory = [];
        foreach ($tags as $tag) {
            $cat = (string) ($tag['category'] ?? 'other');
            $tagsByCategory[$cat][] = $tag;
        }

        $pageTitle = match ($tier) {
            'main' => __('filters.tier_main'),
            'extended' => __('filters.tier_extended'),
            'advanced' => __('filters.tier_advanced'),
            'unbounded' => __('filters.tier_unbounded'),
            default => __('nav.main_list') . ' — ' . (string) Config::get('list.name', 'True DemonList'),
        };

        return $this->render('pages/list', $request, [
            'pageTitle' => $pageTitle,
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'filters' => $filters,
            'initialData' => $result,
            'tagsByCategory' => $tagsByCategory,
            'sharedTheme' => ThemeManager::sharedTheme(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function extended(Request $request, array $params = []): Response
    {
        return Response::redirect(nav_url('list?tier=extended'));
    }

    /**
     * @param array<string, string> $params
     */
    public function legacy(Request $request, array $params = []): Response
    {
        return Response::redirect(nav_url('list?tier=unbounded'));
    }

    /**
     * Preview a published custom theme directly on the level list.
     *
     * @param array<string, string> $params
     */
    public function sharedTheme(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $themeRow = ThemeManager::findBySlug($slug);
        if ($themeRow === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('errors.not_found_title'),
                'statusCode' => 404,
                'errorMessage' => __('errors.not_found_message'),
                'requestPath' => $request->path,
            ], 404);
        }

        ThemeManager::setSharedTheme($themeRow);
        return $this->index($request);
    }
}
