<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ActivityService;
use App\Services\AuthService;
use App\Services\DemoStatsProvider;
use App\Services\StatsService;

/**
 * Interactive Hub Controller:
 *  - GET  /higher-lower                (Higher or Lower mini-game)
 *  - POST /api/higher-lower/score      (Save Higher or Lower streak)
 *  - GET  /wrapped                     (Demonlist Wrapped + PNG generator)
 *  - GET  /badge/player/:id.svg        (Live embeddable SVG profile badge)
 */
final class ActivityController extends BaseController
{
    /**
     * @param array<string, string> $params
     */
    public function higherLower(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $tier = strtolower(trim((string) $request->query('tier', 'all')));
        if (!in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded'], true)) {
            $tier = 'all';
        }

        $svc = new ActivityService();
        $pool = $svc->higherLowerPool($tier, $isDemo);
        $leaderboard = $svc->higherLowerLeaderboard('', $isDemo);

        return $this->render('pages/higher_lower', $request, [
            'pageTitle' => __('higher_lower.title'),
            'activeNav' => 'interactive',
            'isDemo' => $isDemo,
            'tier' => $tier,
            'pool' => $pool,
            'leaderboard' => $leaderboard,
            'user' => AuthService::currentUser(),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function saveHigherLowerScore(Request $request, array $params = []): Response
    {
        if ($csrf = $this->requireCsrf($request)) {
            return $csrf;
        }
        if (!(new RateLimiter())->allow('hl_score', RateLimiter::clientIp(), 20, 300)) {
            return $this->json(['ok' => false, 'error' => 'Rate limit exceeded.'], 429);
        }

        $body = $request->json() ?? $request->post;
        $user = AuthService::currentUser();
        $playerName = $user !== null ? AuthService::displayName($user) : trim((string) ($body['player_name'] ?? 'Guest'));
        $tier = (string) ($body['tier'] ?? 'all');
        $streak = (int) ($body['streak'] ?? 0);

        if ($streak < 1) {
            return $this->json(['ok' => false, 'error' => 'Streak must be at least 1.'], 422);
        }

        $res = (new ActivityService())->saveHigherLowerScore(
            $user !== null ? (int) $user['id'] : null,
            $playerName,
            $tier,
            $streak
        );
        return $this->json($res, $res['ok'] ? 200 : 400);
    }

    /**
     * @param array<string, string> $params
     */
    public function wrapped(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $user = AuthService::currentUser();

        $playerQuery = trim((string) $request->query('player', ''));
        if ($playerQuery === '') {
            if ($isDemo) {
                $playerQuery = 'zoink';
            } elseif ($user !== null) {
                $playerQuery = (string) $user['id'];
            }
        }

        $period = strtolower(trim((string) $request->query('period', 'year')));
        if (!in_array($period, ['month', 'year', 'all'], true)) {
            $period = 'year';
        }
        $year = is_numeric($request->query('year', '')) ? (int) $request->query('year') : (int) date('Y');
        $month = is_numeric($request->query('month', '')) ? (int) $request->query('month') : (int) date('n');

        $wrapped = $playerQuery !== ''
            ? (new ActivityService())->buildWrapped($playerQuery, $period, $year, $month, $isDemo)
            : null;

        $playerOptions = $isDemo
            ? DemoStatsProvider::players()
            : ((new StatsService())->loadAllRankedPlayers() ?? []);

        return $this->render('pages/wrapped', $request, [
            'pageTitle' => __('wrapped.title'),
            'activeNav' => 'interactive',
            'isDemo' => $isDemo,
            'playerQuery' => $playerQuery,
            'period' => $period,
            'year' => $year,
            'month' => $month,
            'wrapped' => $wrapped,
            'playerOptions' => array_slice($playerOptions, 0, 200),
        ]);
    }

    /**
     * GET /badge/player/:id(.svg) — Live embeddable SVG profile badge.
     *
     * @param array<string, string> $params
     */
    public function playerBadgeSvg(Request $request, array $params): Response
    {
        $id = (string) ($params['id'] ?? '');
        $style = (string) $request->query('style', 'card');
        $theme = (string) $request->query('theme', 'dark');
        $isDemo = is_demo_mode($request);

        $svg = (new ActivityService())->renderPlayerBadgeSvg($id, $style, $theme, $isDemo);
        if ($svg === null) {
            $errSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="260" height="36" viewBox="0 0 260 36"><rect width="260" height="36" rx="8" fill="#131b2e"/><text x="130" y="22" text-anchor="middle" fill="#94a3b8" font-family="system-ui,sans-serif" font-size="12" font-weight="700">Player not found</text></svg>';
            return new Response($errSvg, 404, [
                'Content-Type' => 'image/svg+xml; charset=UTF-8',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return new Response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
