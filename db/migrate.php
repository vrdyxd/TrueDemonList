<?php
declare(strict_types=1);

/**
 * Clean Database Migration Runner (CLI & protected Web mode).
 *
 * Usage (CLI):
 *   php db/migrate.php
 *   php db/migrate.php --status
 *
 * Usage (Web — InfinityFree has no SSH, so you can run via browser once):
 *   /db/migrate.php?token=YOUR_MIGRATE_TOKEN
 *   (temporarily allow db/migrate.php or invoke via /admin/migrate in Phase 5)
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Core\Migrator;

$isCli = PHP_SAPI === 'cli';

if (!$isCli) {
    header('Content-Type: text/plain; charset=UTF-8');
    $expectedToken = (string) Config::get('app.migrate_token', '');
    $providedToken = (string) ($_GET['token'] ?? '');

    if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
        http_response_code(403);
        echo "Forbidden: configure app.migrate_token in config/local.php and pass ?token=...\n";
        exit;
    }
}

$statusOnly = $isCli
    ? in_array('--status', $argv ?? [], true)
    : (($_GET['status'] ?? '') === '1');

try {
    $pdo = Database::connection();
    $migrator = new Migrator(
        $pdo,
        __DIR__ . '/migrations',
        (int) Config::hostingLimit('max_execution_guard_seconds', 18)
    );

    if ($statusOnly) {
        $rows = $migrator->status();
        foreach ($rows as $row) {
            $flag = $row['applied'] ? 'APPLIED' : 'PENDING';
            echo sprintf("[%s] %s%s\n", $flag, $row['version'], $row['applied_at'] ? ' (' . $row['applied_at'] . ')' : '');
        }
        exit(0);
    }

    $result = $migrator->runPending();
    foreach ($result['logs'] as $line) {
        echo $line . "\n";
    }

    if ($result['stopped_early']) {
        echo "[INFO] Soft execution-time guard reached. Re-run to finish remaining migrations.\n";
    }
    exit(0);
} catch (Throwable $e) {
    if (!$isCli) {
        http_response_code(500);
    }
    echo '[ERROR] ' . $e->getMessage() . "\n";
    exit(1);
}
