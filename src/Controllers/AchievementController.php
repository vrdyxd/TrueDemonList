<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AchievementService;
use App\Services\DemoSocialProvider;

final class AchievementController extends BaseController
{
    /**
     * GET /achievements
     *
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);

        $data = $isDemo
            ? ['db_connected' => false, 'items' => DemoSocialProvider::achievements(), 'total_players' => 225]
            : (new AchievementService())->catalog(Session::userId());

        return $this->render('pages/achievements', $request, [
            'pageTitle' => __('profile.tab_achievements'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'isLoggedIn' => Session::userId() !== null,
            'achievements' => $data['items'],
            'dbConnected' => $data['db_connected'],
        ]);
    }
}
