<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\DemoStatsProvider;
use App\Services\PlayerProfileService;

final class PlayerController extends BaseController
{
    /**
     * GET /players/:id — Player Profile with Left Sidebar & all 7 Right Tabs.
     *
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $identifier = trim(rawurldecode((string) ($params['id'] ?? '')));
        $isDemo = is_demo_mode($request);

        $profile = $isDemo
            ? DemoStatsProvider::playerProfile($identifier)
            : (new PlayerProfileService())->loadProfile($identifier, Session::userId());

        if ($profile === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('profile.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('profile.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/player_profile', $request, [
            'pageTitle' => (string) $profile['display_name'],
            'pageDescription' => (string) $profile['display_name'] . ' — ' . number_format((float) $profile['points'], 2) . ' pts',
            'activeNav' => 'explore',
            'profile' => $profile,
            'isDemo' => $isDemo,
        ]);
    }

    /**
     * GET /creators/:name — Dedicated Creator Account Profile (registered or auto-assembled).
     *
     * @param array<string, string> $params
     */
    public function showCreator(Request $request, array $params): Response
    {
        $creatorName = trim(rawurldecode((string) ($params['name'] ?? '')));
        $isDemo = is_demo_mode($request);

        $profile = $isDemo
            ? DemoStatsProvider::creatorProfile($creatorName)
            : (new PlayerProfileService())->loadCreatorProfile($creatorName, Session::userId());

        if ($profile === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('profile.not_found'),
                'statusCode' => 404,
                'errorMessage' => __('profile.not_found'),
                'requestPath' => $request->path,
            ], 404);
        }

        return $this->render('pages/player_profile', $request, [
            'pageTitle' => (string) $profile['display_name'],
            'pageDescription' => (string) $profile['display_name'] . ' — Creator Profile',
            'activeNav' => 'explore',
            'profile' => $profile,
            'isDemo' => $isDemo,
        ]);
    }
}
