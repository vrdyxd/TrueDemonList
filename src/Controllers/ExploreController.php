<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\LevelRepository;
use App\Services\ScoringService;

final class ExploreController extends BaseController
{
    /**
     * GET /guidelines
     *
     * @param array<string, string> $params
     */
    public function guidelines(Request $request, array $params = []): Response
    {
        $sampleRows = [
            ['label' => '#1', 'rank' => 1],
            ['label' => '#10', 'rank' => 10],
            ['label' => '#50', 'rank' => 50],
            ['label' => '#75 (' . __('list.tier_main_badge') . ')', 'rank' => 75],
            ['label' => '#150 (' . __('list.tier_extended_badge') . ')', 'rank' => 150],
            ['label' => '#151–160', 'rank' => 151],
            ['label' => '#161–170', 'rank' => 161],
            ['label' => '#171–180', 'rank' => 171],
            ['label' => '#201–210', 'rank' => 201],
            ['label' => '#241–250', 'rank' => 241],
            ['label' => '#251–265', 'rank' => 251],
            ['label' => '#266–280', 'rank' => 266],
        ];

        $scoringTable = [];
        foreach ($sampleRows as $row) {
            $r = $row['rank'];
            $scoringTable[] = [
                'label' => $row['label'],
                'full' => ScoringService::fullScore($r),
                'list_pct' => ScoringService::listPercentScore($r),
            ];
        }

        $customGuidelines = '';
        $pdo = \App\Core\Database::tryConnection();
        if ($pdo !== null) {
            try {
                $gKey = current_locale() === 'en' ? 'guidelines_en' : 'guidelines_ru';
                $gs = $pdo->prepare('SELECT setting_value FROM app_settings WHERE setting_key = :k LIMIT 1');
                $gs->execute([':k' => $gKey]);
                $val = $gs->fetchColumn();
                if (is_string($val)) $customGuidelines = trim($val);
            } catch (\Throwable) {
            }
        }

        return $this->render('pages/guidelines', $request, [
            'pageTitle' => __('guidelines.title'),
            'activeNav' => 'info',
            'scoringTable' => $scoringTable,
            'customGuidelines' => $customGuidelines,
        ]);
    }

    /**
     * GET /roulette
     *
     * @param array<string, string> $params
     */
    public function roulette(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $exp = new \App\Services\ExpansionService();
        $tags = $isDemo ? \App\Services\DemoLevelProvider::defaultTags() : (new LevelRepository())->listAllTags();
        $customLists = $isDemo ? [] : (new \App\Services\CustomListService())->directory('', null)['items'];

        return $this->render('pages/roulette', $request, [
            'pageTitle' => __('roulette.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'leaderboard' => $exp->rouletteLeaderboard('', $isDemo),
            'allTags' => $tags,
            'customLists' => $customLists,
        ]);
    }

    /**
     * GET /time-machine
     *
     * @param array<string, string> $params
     */
    public function timeMachine(Request $request, array $params = []): Response
    {
        $isDemo = is_demo_mode($request);
        $date = trim((string) $request->query('date', date('Y-m-d')));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = date('Y-m-d');
        }

        $repo = new LevelRepository();
        $activeDates = $repo->activeChangelogDates($isDemo);
        $snapshot = $isDemo
            ? array_map(static fn (array $lv): array => [
                'rank' => (int) $lv['position'],
                'name' => (string) $lv['name'],
                'publisher' => (string) $lv['publisher'],
                'verifier' => (string) $lv['verifier'],
                'current_rank' => (int) $lv['position'],
                'score_full' => (float) $lv['score_full'],
            ], \App\Services\DemoLevelProvider::allLevels())
            : $repo->timeMachineSnapshot($date);

        return $this->render('pages/time_machine', $request, [
            'pageTitle' => __('time_machine.title'),
            'activeNav' => 'explore',
            'isDemo' => $isDemo,
            'selectedDate' => $date,
            'activeDates' => $activeDates,
            'snapshot' => $snapshot,
        ]);
    }
}
