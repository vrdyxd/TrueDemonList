<?php
declare(strict_types=1);

/**
 * CLI Legacy Database -> Clean v2 Database Importer.
 *
 * Usage:
 *   php db/import_legacy.php --dry-run
 *   php db/import_legacy.php
 *
 * On InfinityFree (without SSH), invoke via protected web route:
 *   /install/import-legacy?token=YOUR_MIGRATE_TOKEN
 *   /install/import-legacy?token=YOUR_MIGRATE_TOKEN&dry_run=1
 */

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\Config;
use App\Core\Database;
use App\Services\LegacyImporter;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Use CLI or /install/import-legacy?token=...\n";
    exit(1);
}

$dryRun = in_array('--dry-run', $argv ?? [], true);

try {
    $legacyPdo = LegacyImporter::createLegacyPdo();
    $targetPdo = Database::connection();

    $importer = new LegacyImporter(
        $legacyPdo,
        $targetPdo,
        (int) Config::hostingLimit('max_execution_guard_seconds', 18)
    );
    $result = $importer->run($dryRun);
    foreach ($result['logs'] as $line) {
        echo $line . "\n";
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}
