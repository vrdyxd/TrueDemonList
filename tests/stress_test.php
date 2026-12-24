<?php
declare(strict_types=1);

/**
 * True DemonList — Edge-Case Fuzz & Stress-Test Suite
 * Run locally with: php tests/stress_test.php
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../router.php';

use App\Core\Request;
use App\Services\ScoringService;

$router = build_router();
$passed = 0;
$failed = 0;

$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
};

$dispatch = static function (string $method, string $path, array $query = []) use ($router) {
    $req = new Request($method, $path, $query, [], [], ['REMOTE_ADDR' => '127.0.0.1'], '');
    return $router->dispatch($req);
};

echo "=== 1. Edge-Case & Null-Safety Fuzz Checks (Zero HTTP 500) ===\n";
$fuzzCases = [
    ['GET', '/wrapped', ['demo' => '1']],
    ['GET', '/wrapped', ['demo' => '1', 'player' => 'nonexistent_user_xyz']],
    ['GET', '/wrapped', ['demo' => '1', 'period' => 'month', 'year' => '2026', 'month' => '13']],
    ['GET', '/wrapped', ['demo' => '1', 'period' => 'invalid', 'year' => '-5']],
    ['GET', '/overlay/player/1', ['demo' => '1']],
    ['GET', '/overlay/player/nonexistent', ['demo' => '1']],
    ['GET', '/overlay/level/1', ['demo' => '1']],
    ['GET', '/overlay/level/999999', ['demo' => '1']],
    ['GET', '/badge/player/1.svg', ['demo' => '1']],
    ['GET', '/badge/player/1.svg', ['demo' => '1', 'theme' => 'light', 'style' => 'compact']],
    ['GET', '/badge/player/nonexistent.svg', ['demo' => '1']],
    ['GET', '/compare', ['demo' => '1', 'p1' => 'nobody', 'p2' => 'ghost']],
    ['GET', '/compare-levels', ['demo' => '1', 'l1' => '99999', 'l2' => '-1']],
    ['GET', '/demons/0', ['demo' => '1']],
    ['GET', '/demons/999999', ['demo' => '1']],
    ['GET', '/players/nonexistent_xyz', ['demo' => '1']],
    ['GET', '/list', ['demo' => '1', 'page' => '9999', 'tier' => 'unbounded', 'q' => '<script>alert(1)</script>']],
    ['GET', '/pending', ['demo' => '1']],
    ['GET', '/contacts', ['demo' => '1']],
    ['GET', '/higher-lower', ['demo' => '1']],
    ['GET', '/api/v1/levels', ['demo' => '1', 'tier' => 'unbounded', 'q' => 'a', 'limit' => '25', 'page' => '1']],
    ['GET', '/api/v1/level/classic/get', ['demo' => '1', 'ingame_id' => '999999999']],
    ['GET', '/api/v1/level/classic/list', ['demo' => '1', 'list_type' => 'unbounded', 'limit' => '50']],
];

foreach ($fuzzCases as [$m, $p, $q]) {
    try {
        $res = $dispatch($m, $p, $q);
        $ok = $res->status >= 200 && $res->status < 500;
        $assert($ok, "{$m} {$p}?" . http_build_query($q) . " -> HTTP {$res->status}");
    } catch (Throwable $e) {
        $assert(false, "{$m} {$p} threw " . get_class($e) . ': ' . $e->getMessage());
    }
}

echo "\n=== 2. XSS & HTML Safety Check ===\n";
$xssRes = $dispatch('GET', '/list', ['demo' => '1', 'q' => '<script>alert(1)</script>']);
$assert(!str_contains($xssRes->body, '<script>alert(1)</script>'), 'Unescaped <script> tag blocked on /list?q=');

$pendingRes = $dispatch('GET', '/pending', ['demo' => '1']);
$assert(str_contains($pendingRes->body, '/list'), 'Pending List Main List button links to /list');

$contactsRes = $dispatch('GET', '/contacts', ['demo' => '1']);
$assert(str_contains($contactsRes->body, 'dll-discord-modal'), 'Contacts page renders Discord modal markup');

echo "\n=== 3. Scoring Curve Stress Test (5,000 Ranks & 50,000 Progress Evaluations) ===\n";
$t0 = microtime(true);
$prev = INF;
$monoOk = true;
for ($r = 1; $r <= 5000; $r++) {
    $pts = ScoringService::pointsForRank($r);
    if (!is_finite($pts) || $pts < 0 || $pts > $prev + 1e-9) {
        $monoOk = false;
        break;
    }
    $prev = $pts;
}
$scoreMs = round((microtime(true) - $t0) * 1000, 2);
$assert($monoOk, "5,000-rank scoring curve monotonic & finite ({$scoreMs} ms)");

$t1 = microtime(true);
$sum = 0.0;
for ($i = 0; $i < 50000; $i++) {
    $rank = ($i % 500) + 1;
    $prog = 50 + ($i % 51);
    $sum += ScoringService::progressPoints($rank, $prog, 60);
}
$progMs = round((microtime(true) - $t1) * 1000, 2);
$assert(is_finite($sum) && $sum > 0, "50,000 progress score evaluations completed ({$progMs} ms)");

echo "\n=== 4. Router Throughput Stress Test (200 Dispatches) ===\n";
$t2 = microtime(true);
$routes = ['/list', '/stats', '/higher-lower', '/wrapped', '/contacts', '/pending', '/api/v1/levels', '/badge/player/1.svg'];
$allOk = true;
for ($i = 0; $i < 200; $i++) {
    $res = $dispatch('GET', $routes[$i % count($routes)], ['demo' => '1']);
    if ($res->status !== 200) {
        $allOk = false;
        break;
    }
}
$dispSec = max(0.001, microtime(true) - $t2);
$rps = round(200 / $dispSec, 1);
$memMb = round(memory_get_peak_usage(true) / (1024 * 1024), 2);
$assert($allOk, "200 sequential route dispatches passed ({$rps} req/s, peak RAM {$memMb} MB)");

echo "\n===================================================\n";
echo "Stress Test Results: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
