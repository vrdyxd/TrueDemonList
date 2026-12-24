<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\DemoStatsProvider;
use App\Services\StatsService;

final class StatsController extends BaseController
{
    /**
     * GET /stats — Stats Viewer (Players, Creators, Countries + Interactive World Map Heatmap)
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $tab = strtolower(trim((string) $request->query('tab', 'players')));
        if (!in_array($tab, ['players', 'creators', 'countries'], true)) {
            $tab = 'players';
        }

        $q = trim((string) $request->query('q', ''));
        $country = strtoupper(trim((string) $request->query('country', '')));

        if ($isDemo) {
            $playersAll = DemoStatsProvider::players();
            $players = [
                'db_connected' => false,
                'demo' => true,
                'items' => array_values(array_filter($playersAll, static function (array $p) use ($q, $country): bool {
                    if ($country !== '' && $p['country_code'] !== $country) return false;
                    if ($q !== '' && !str_contains(mb_strtolower($p['display_name'] . ' ' . $p['username'] . ' ' . ($p['clan_tag'] ?? ''), 'UTF-8'), mb_strtolower($q, 'UTF-8'))) return false;
                    return true;
                })),
                'total' => count($playersAll),
                'page' => 1,
                'per_page' => 50,
                'has_more' => false,
            ];
            $creators = ['db_connected' => false, 'demo' => true, 'items' => DemoStatsProvider::creators(), 'total' => 6, 'page' => 1, 'per_page' => 50, 'has_more' => false];
            $countries = DemoStatsProvider::countries();
        } else {
            $service = new StatsService();
            $players = $service->playersLeaderboard(['q' => $q, 'country' => $country], 1);
            $creators = $service->creatorsLeaderboard(['q' => $q], 1);
            $countries = $service->countriesLeaderboard();
        }

        return $this->render('pages/stats', $request, [
            'pageTitle' => __('nav.stats_viewer'),
            'activeNav' => 'explore',
            'activeTab' => $tab,
            'isDemo' => $isDemo,
            'searchQuery' => $q,
            'selectedCountry' => $country,
            'playersData' => $players,
            'creatorsData' => $creators,
            'countriesData' => $countries,
            'allCountries' => AuthService::countries(),
        ]);
    }

    /**
     * GET /api/stats — AJAX pagination/filter endpoint for Stats Viewer.
     *
     * @param array<string, string> $params
     */
    public function apiStats(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $tab = strtolower(trim((string) $request->query('tab', 'players')));
        $page = max(1, (int) $request->query('page', 1));
        $q = trim((string) $request->query('q', ''));
        $country = strtoupper(trim((string) $request->query('country', '')));

        if ($isDemo) {
            if ($tab === 'creators') {
                return $this->json(['ok' => true, 'tab' => 'creators', 'items' => DemoStatsProvider::creators(), 'total' => 6, 'page' => 1, 'has_more' => false]);
            }
            if ($tab === 'countries') {
                return $this->json(array_merge(['ok' => true, 'tab' => 'countries'], DemoStatsProvider::countries()));
            }
            $all = DemoStatsProvider::players();
            $filtered = array_values(array_filter($all, static function (array $p) use ($q, $country): bool {
                if ($country !== '' && $p['country_code'] !== $country) return false;
                if ($q !== '' && !str_contains(mb_strtolower($p['display_name'] . ' ' . $p['username'], 'UTF-8'), mb_strtolower($q, 'UTF-8'))) return false;
                return true;
            }));
            return $this->json(['ok' => true, 'tab' => 'players', 'items' => $filtered, 'total' => count($filtered), 'page' => 1, 'has_more' => false]);
        }

        $service = new StatsService();
        if ($tab === 'creators') {
            return $this->json(array_merge(['ok' => true, 'tab' => 'creators'], $service->creatorsLeaderboard(['q' => $q], $page)));
        }
        if ($tab === 'countries') {
            return $this->json(array_merge(['ok' => true, 'tab' => 'countries'], $service->countriesLeaderboard()));
        }
        return $this->json(array_merge(['ok' => true, 'tab' => 'players'], $service->playersLeaderboard(['q' => $q, 'country' => $country], $page)));
    }

    /**
     * GET /packs — Approved Packs list.
     *
     * @param array<string, string> $params
     */
    public function packs(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $packs = $isDemo
            ? (DemoStatsProvider::playerProfile('1')['tabs']['packs_completed'] ?? [])
            : (new StatsService())->approvedPacks(Session::userId());

        return $this->render('pages/packs', $request, [
            'pageTitle' => __('nav.packs'),
            'activeNav' => 'explore',
            'packs' => $packs,
            'isDemo' => $isDemo,
        ]);
    }
}
