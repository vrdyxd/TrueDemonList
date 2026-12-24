<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\DemoLevelProvider;
use App\Services\LevelRepository;

final class LevelController extends BaseController
{
    /**
     * GET /demons/:rank (and /level/:rank)
     *
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $rank = isset($params['rank']) ? (int) $params['rank'] : 0;
        $isDemo = is_demo_mode($request);

        $repo = new LevelRepository();
        $level = $isDemo
            ? DemoLevelProvider::findByRank($rank)
            : $repo->findByRank($rank, Session::userId());

        if ($level === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — #' . $rank,
                'statusCode' => 404,
                'errorMessage' => __('level.not_found_rank', ['rank' => $rank]),
                'requestPath' => $request->path,
            ], 404);
        }

        $commentsEnabled = Config::featureEnabled('comments_enabled');
        $comments = ($commentsEnabled && !$isDemo)
            ? (new \App\Services\CommentService())->listForDemon((int) $level['id'], (string) $request->query('comments_filter', '') === 'victors')
            : [];

        $ogImg = !empty($level['banner']['static_url'])
            ? (string) $level['banner']['static_url']
            : (!empty($level['thumbnail_url']) ? (string) $level['thumbnail_url'] : null);

        return $this->render('pages/level_detail', $request, [
            'pageTitle' => '#' . $level['position'] . ' ' . $level['name'],
            'ogTitle' => '#' . $level['position'] . ' ' . $level['name'] . ' — ' . number_format((float) $level['score_full'], 2) . ' pts',
            'ogDescription' => 'Published by ' . (string) $level['publisher'] . ' · Verified by ' . (string) ($level['verifier'] ?: '—') . ' · ' . (int) ($level['victor_count'] ?? 0) . ' victors',
            'ogImage' => $ogImg,
            'activeNav' => 'explore',
            'level' => $level,
            'isDemo' => $isDemo,
            'isLoggedIn' => Session::userId() !== null,
            'commentsEnabled' => $commentsEnabled,
            'comments' => $comments,
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }
}
