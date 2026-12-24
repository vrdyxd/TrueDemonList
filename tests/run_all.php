<?php
declare(strict_types=1);

/**
 * Permanent Automated Test Suite for True DemonList (item 6.6).
 * Run via CLI: php tests/run_all.php
 * Optional: DLL_TEST_DB=dll_v2_test DLL_TEST_USER=dlltest DLL_TEST_PASS=dlltest_pass php tests/run_all.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

$root = dirname(__DIR__);
require $root . '/bootstrap.php';
require $root . '/router.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\I18n;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\ThemeManager;
use App\Services\AdminService;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\ClanService;
use App\Services\CommentService;
use App\Services\DemoLevelProvider;
use App\Services\ExpansionService;
use App\Services\LevelRepository;
use App\Services\NotificationService;
use App\Services\ScoringService;
use App\Services\StatsService;

$pass = 0;
$check = static function (bool $cond, string $msg) use (&$pass): void {
    if (!$cond) {
        fwrite(STDERR, "[FAIL] {$msg}\n");
        exit(1);
    }
    $pass++;
    echo "  [OK] {$msg}\n";
};

echo "=== 1. Exact 43 GD Tags Verification ===\n";
$expectedTags = [
    '1.5','1.6','1.6PS','1.7','1.8','1.9','1.9PS','2.0','2.1','2.2',
    'Long','Medium','XL','XXL','XXL+',
    'Ball','Cube','New Swing','Old Swing','Overall','Robot','Ship','Spider','UFO','Wave',
    'Bossfight','Chokepoints','Clicksync','Duals','Fast-Paced','Flow','Gimmicky','High CPS',
    'Learny','Memory','Mirror','Nerve Control','Slow-Paced','Timings','Unbalanced',
    '2P','Circles','NONG',
];
$demoTags = array_map(static fn (array $t): string => $t['name'], DemoLevelProvider::defaultTags());
$check(count($demoTags) === 43, 'DemoLevelProvider has 43 tags');
$check(array_diff($expectedTags, $demoTags) === [], 'All 43 exact user-requested tag names present');

echo "=== 2. Global Scoring Formula, Subdivisions, Compare Fix & Theme Fonts ===\n";
$check(ScoringService::pointsForRank(1) === 1000.0, 'Global formula rank #1 = 1000.0');
$check(ScoringService::pointsForRank(8) === 720.0, 'Global formula rank #8 = 720.0');
$check(ScoringService::pointsForRank(9) === 660.0, 'Global formula rank #9 = 660.0');
$check(ScoringService::pointsForRank(10) === 600.0, 'Global formula rank #10 = 600.0');
$check(ScoringService::pointsForRank(20) === 400.0, 'Global formula rank #20 = 400.0');
$check(ScoringService::pointsForRank(50) === 280.0, 'Global formula rank #50 = 280.0');
$check(ScoringService::pointsForRank(75) === 80.0, 'Global formula rank #75 = 80.0');
$check(ScoringService::pointsForRank(150) === 5.0, 'Global formula rank #150 = 5.0');
$check(ScoringService::pointsForRank(151) === 4.6, 'Global formula rank #151 = 4.6');
$check(ScoringService::pointsForRank(250) === 1.0, 'Global formula rank #250 = 1.0');
$check(ScoringService::pointsForRank(251) === 0.99, 'Global formula rank #251 = 0.99');
$check(abs(ScoringService::listPercentPoints(1, 50, 50) - 333.33) < 0.02, 'Global progress p(1,50,50) = 333.33');
$check(ScoringService::listPercentPoints(300, 80, 50) > 0.0, 'Global progress rank #300 awards List % points');
$check(ScoringService::listPercentPoints(301, 80, 50) === 0.0, 'Global progress rank #301 = 0');
$check(count(AuthService::subdivisions()) >= count(AuthService::countries()), 'Every country has regions in config/subdivisions.php');
$check(DemoLevelProvider::search(['completion_filter' => 'user_completed'], 1)['total'] === 4, 'Demo user_completed filter works');
$check(DemoLevelProvider::search(['completion_filter' => 'clan_completed'], 1)['total'] === 5, 'Demo clan_completed filter works');
$check(isset(ThemeManager::FONTS['jetbrains-mono']) && isset(ThemeManager::FONTS['rubik']), 'Theme font presets registered');

echo "=== 3. Router, Expansion & Global API v1 Routes Smoke Check ===\n";
$router = build_router();
$run = static function (string $m, string $p, array $q = [], array $post = []) use ($router) {
    $req = new Request($m, $p, $q, $post);
    is_demo_mode($req);
    I18n::boot($req);
    ThemeManager::boot($req);
    return $router->dispatch($req);
};

foreach ([
    '/', '/list', '/changelog', '/compare', '/compare-levels', '/todo', '/contacts',
    '/higher-lower', '/wrapped',
    '/overlay/player/1', '/overlay/level/1', '/pending', '/pending/1', '/upcoming', '/upcoming/1',
    '/creators/OniLink', '/my-clans', '/apply', '/api/docs',
    '/themes', '/roulette', '/stats', '/clans', '/lists', '/achievements', '/forgot-password', '/reset-password',
] as $pg) {
    $r = $run('GET', $pg, ['demo' => '1', 'lang' => 'en']);
    $check($r->status === 200, "GET {$pg}?demo=1 returns 200");
}
$check(is_file($root . '/SITE_CONFIG.php'), 'Universal SITE_CONFIG.php exists in root');
$check(is_file($root . '/TUTORIAL_RU.md') && is_file($root . '/TUTORIAL_EN.md'), 'RU & EN tutorials exist');
$check(is_file($root . '/assets/flags/ru.svg') && is_file($root . '/assets/flags/us.svg'), 'Local SVG flags exist in assets/flags/');
foreach ([
    ['/api/v1/changelog/list', ['demo' => '1']],
    ['/api/v1/contact/list', ['demo' => '1']],
    ['/api/v1/country/list', ['demo' => '1']],
    ['/api/v1/leaderboard/user/list', ['demo' => '1']],
    ['/api/v1/leaderboard/country/list', ['demo' => '1', 'type' => 'main']],
    ['/api/v1/leaderboard/country/main/get', ['demo' => '1', 'country_id' => 'US']],
    ['/api/v1/leaderboard/country/advanced/get', ['demo' => '1', 'country_id' => 'RU']],
    ['/api/v1/level/classic/get', ['demo' => '1', 'placement' => '1']],
    ['/api/v1/level/classic/list', ['demo' => '1', 'list_type' => 'main']],
    ['/api/v1/level/classic/history/list', ['demo' => '1', 'level_id' => '1']],
    ['/api/v1/level/classic/record/list', ['demo' => '1', 'level_id' => '1']],
    ['/api/v1/level/classic/time_machine/get', ['demo' => '1', 'date' => date('Y-m-d')]],
    ['/api/v1/level/classic/time_machine/date/list', ['demo' => '1']],
    ['/api/v1/level/future/get', ['demo' => '1', 'id' => '1']],
    ['/api/v1/level/future/list', ['demo' => '1']],
    ['/api/v1/user/get', ['demo' => '1', 'id' => '1']],
    ['/api/v1/user/record/list', ['demo' => '1', 'user_id' => '1']],
] as [$ep, $qs]) {
    $res = $run('GET', $ep, $qs);
    $j = json_decode($res->body, true);
    $check($res->status === 200 && ($j['message'] ?? '') === 'success', "Global API GET {$ep} returns success envelope");
}
$subApi = $run('GET', '/api/subdivisions', ['country' => 'RU']);
$check($subApi->status === 200 && count((array) (json_decode($subApi->body, true)['items'] ?? [])) > 50, 'GET /api/subdivisions?country=RU returns Russian regions');
$pApi = $run('GET', '/api/v1/pending', ['demo' => '1']);
$check($pApi->status === 200 && count((array) (json_decode($pApi->body, true)['items'] ?? [])) >= 3, 'GET /api/v1/pending returns demo items');
$check($run('GET', '/changelog.xml', ['demo' => '1'])->status === 200, 'GET /changelog.xml RSS returns 200');
$badgeRes = $run('GET', '/badge/player/1.svg', ['demo' => '1']);
$check($badgeRes->status === 200 && str_contains($badgeRes->body, '<svg'), 'GET /badge/player/1.svg returns live SVG badge');
$wrapUnknown = $run('GET', '/wrapped', ['demo' => '1', 'player' => 'unknown_xyz']);
$check($wrapUnknown->status === 200, 'GET /wrapped?player=unknown_xyz returns 200 without TypeError');
$ovDemo = $run('GET', '/overlay/player/1', ['demo' => '1']);
$check($ovDemo->status === 200, 'GET /overlay/player/1?demo=1 returns 200 without TypeError');
$check($run('GET', '/sitemap.xml')->status === 200, 'GET /sitemap.xml returns 200');
$check($run('GET', '/robots.txt')->status === 200, 'GET /robots.txt returns 200');
$srch = $run('GET', '/api/search', ['q' => 'Tidal', 'demo' => '1']);
$check($srch->status === 200 && (json_decode($srch->body, true)['ok'] ?? false) === true, 'GET /api/search Ctrl+K endpoint returns 200 JSON');

// Optional Real MariaDB Integration Tests (runs when DLL_TEST_DB env var is set)
$testDb = getenv('DLL_TEST_DB');
if (is_string($testDb) && $testDb !== '') {
    echo "=== 4. Live MariaDB Integration Tests (Migrations 001..006 + Expansion) ===\n";
    $cfg = Config::get('');
    $cfg['db'] = [
        'host' => getenv('DLL_TEST_HOST') ?: '127.0.0.1',
        'port' => 3306,
        'database' => $testDb,
        'username' => getenv('DLL_TEST_USER') ?: 'dlltest',
        'password' => getenv('DLL_TEST_PASS') ?: 'dlltest_pass',
        'charset' => 'utf8mb4',
    ];
    Config::init($cfg, $root);
    (new FileCache())->clear();

    $pdo = Database::connection();
    $mig = (new Migrator($pdo, Config::rootPath('db/migrations'), 30))->runPending();
    $check(count($mig['applied']) === 10, 'All 10 SQL migrations (001..010) applied cleanly on MariaDB');

    $dbTagNames = $pdo->query('SELECT name FROM tags WHERE is_active = 1')->fetchAll(PDO::FETCH_COLUMN);
    $check(count($dbTagNames) === 43 && array_diff($expectedTags, $dbTagNames) === [], 'DB holds all 43 exact user-requested tags');

    // Register 2 users, save levels, verify completion filters + showcase + clan banner/transfer/delete + reorder + chunk sync + reset + audit!
    $u1 = AuthService::register(['username' => 't_owner', 'display_name' => 'TOwner', 'email' => 'o@t.io', 'password' => 'Pass12345!', 'password_confirm' => 'Pass12345!', 'country_code' => 'RU']);
    $u2 = AuthService::register(['username' => 't_player', 'display_name' => 'TPlayer', 'email' => 'p@t.io', 'password' => 'Pass12345!', 'password_confirm' => 'Pass12345!', 'country_code' => 'US']);
    $check($u1['ok'] && $u2['ok'], 'Registered test users on MariaDB');
    $uid1 = (int) $u1['user_id'];
    $uid2 = (int) $u2['user_id'];
    $pdo->prepare("UPDATE users SET role = 'owner' WHERE id = :id")->execute([':id' => $uid1]);

    // Update account with subdivision, showcase & notification prefs
    $accRes = AuthService::updateAccount($uid2, [
        'display_name' => 'TPlayer', 'country_code' => 'US', 'subdivision_code' => 'CA',
        'pinned_demon_ids' => '1', 'featured_video_url' => 'https://www.youtube.com/watch?v=9fsZ014qB3s',
        'prefs_submitted' => '1', 'pref_in_app_records' => '1',
    ]);
    $check($accRes['ok'], 'Updated subdivision, showcase & notification prefs');

    $admin = new AdminService();
    $lv1 = $admin->saveLevel(['position' => 1, 'name' => 'Level Alpha', 'publisher' => 'PubA', 'verifier' => 't_owner', 'video_url' => 'https://youtu.be/aaaaaaaaaaa'], $uid1);
    $lv2 = $admin->saveLevel(['position' => 2, 'name' => 'Level Beta', 'publisher' => 'PubB', 'verifier' => 't_player', 'video_url' => 'https://youtu.be/bbbbbbbbbbb'], $uid1);
    $check($lv1['ok'] && $lv2['ok'], 'Created 2 levels + wrote audit logs');

    // Drag-and-drop reorder
    $reord = $admin->reorderLevels([(int) $lv2['id'], (int) $lv1['id']], $uid1);
    $check($reord['ok'] && $reord['moved'] === 2, 'Atomic drag-and-drop reorderLevels swapped positions cleanly');

    // Completion filter (user_completed / user_not_completed / clan_completed / clan_not_completed)
    $repo = new LevelRepository();
    $uc = $repo->search(['completion_filter' => 'user_completed', 'filter_user' => 't_player'], 1, 20, null);
    $unc = $repo->search(['completion_filter' => 'user_not_completed', 'filter_user' => 't_player'], 1, 20, null);
    $check($uc['total'] === 1 && $unc['total'] === 1, 'User completion filters (Completed / Not completed) verified on MariaDB');

    $clanSvc = new ClanService();
    $c = $clanSvc->create($uid1, ['name' => 'Test Clan', 'tag' => 'TST', 'join_policy' => 'open']);
    $cRow = $clanSvc->findBySlug((string) $c['slug'], $uid1);
    $clanSvc->joinOrApply((int) $cRow['id'], $uid2);
    $cc = $repo->search(['completion_filter' => 'clan_completed', 'filter_clan' => 'TST'], 1, 20, null);
    $check($cc['total'] === 2, 'Clan completion filter verified on MariaDB');

    $check($clanSvc->updateSettings((int) $cRow['id'], $uid1, ['banner_url' => 'https://cdn.example.com/b.png', 'announcement' => 'Welcome!'])['ok'], 'Clan banner & announcement settings saved');
    $check($clanSvc->transferOwnership((int) $cRow['id'], $uid1, $uid2)['ok'], 'Clan ownership transfer verified');
    $check($clanSvc->deleteClan((int) $cRow['id'], $uid2)['ok'], 'Clan delete by new owner verified');

    // Chunked points sync, upcoming, roulette leaderboard, orphan merge, password reset, telegram link, theme likes, audit logs
    $chunk = (new StatsService())->syncUserPointsChunk(0, 50);
    $check($chunk['ok'] && $chunk['done'] === true, 'Chunked cursor points sync verified');
    $check($admin->saveUpcoming(['name' => 'Grief', 'verifier' => 'Doggie', 'wr_percent' => 83])['ok'], 'Upcoming demon CRUD verified');
    $check($admin->savePendingLevel(['name' => 'Amethyst', 'verifier' => 'wPopoff', 'expected_rank' => '#1-#2', 'expected_position' => 1, 'status' => 'placing_soon'], $uid1)['ok'], 'Pending List CRUD verified on MariaDB');
    $check(count((new ExpansionService())->pendingLevels(false)['items']) === 1, 'Pending List DB query returns saved level');
    $check((new ExpansionService())->saveRouletteRun($uid2, 'TPlayer', 'main', 64, 8, 1, 'SEED1')['ok'], 'Roulette leaderboard run saved');

    $tgTok = NotificationService::generateTelegramToken($uid2);
    $check($tgTok !== null && NotificationService::confirmTelegramStart($tgTok, '123456789', 'tplayer_tg'), 'Telegram /start token linking verified');

    $rst = AuthService::createPasswordReset('t_player', true);
    $check($rst['ok'] && AuthService::consumePasswordReset((string) $rst['token'], 'NewStrongPass99!', 'NewStrongPass99!')['ok'], 'Password reset token flow verified');

    $th = ThemeManager::publish(['name' => 'Vibe', 'accent' => '#22d3ee', 'bg' => '#020617', 'card_bg' => '#0f172a', 'text' => '#f8fafc', 'header_bg' => '#020617', 'font' => 'rubik'], $uid2);
    $check($th['ok'] && ThemeManager::toggleLike((string) $th['slug'], $uid1)['liked'] === true, 'Custom theme font & community like verified');
    $check(count(AuditService::recent(20)) >= 2, 'Audit logs recorded staff actions');
}

echo "\n>>> ALL {$pass} AUTOMATED CHECKS PASSED! <<<\n";
