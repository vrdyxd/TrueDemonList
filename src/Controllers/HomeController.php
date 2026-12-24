<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\ThemeManager;
use App\Services\LegacyImporter;
use Throwable;

final class HomeController extends BaseController
{
    /**
     * @param array<string, string> $params
     */
    public function index(Request $request, array $params = []): Response
    {
        $dbConnected = false;
        $appliedCount = 0;
        $migrationStatus = [];

        $migrationsDir = Config::rootPath('db/migrations');
        $files = glob($migrationsDir . '/*.sql') ?: [];
        sort($files, SORT_NATURAL);

        $pdo = Database::tryConnection();
        if ($pdo !== null) {
            $dbConnected = true;
            try {
                $migrator = new Migrator($pdo, $migrationsDir);
                $migrationStatus = $migrator->status();
                foreach ($migrationStatus as $item) {
                    if ($item['applied']) {
                        $appliedCount++;
                    }
                }
            } catch (Throwable) {
                $migrationStatus = array_map(
                    static fn (string $file): array => [
                        'version' => basename($file, '.sql'),
                        'applied' => false,
                        'applied_at' => null,
                    ],
                    $files
                );
            }
        } else {
            $migrationStatus = array_map(
                static fn (string $file): array => [
                    'version' => basename($file, '.sql'),
                    'applied' => false,
                    'applied_at' => null,
                ],
                $files
            );
        }

        return $this->render('pages/foundation_home', $request, [
            'pageTitle' => (string) Config::get('list.name', 'True DemonList'),
            'activeNav' => 'home',
            'dbConnected' => $dbConnected,
            'appliedCount' => $appliedCount,
            'migrationStatus' => $migrationStatus,
            'sharedTheme' => ThemeManager::sharedTheme(),
        ]);
    }

    /**
     * Load a published custom theme via /theme/:slug and preview it live.
     *
     * @param array<string, string> $params
     */
    public function sharedTheme(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $themeRow = ThemeManager::findBySlug($slug);
        if ($themeRow === null) {
            return $this->render('pages/error', $request, [
                'pageTitle' => '404 — ' . __('errors.not_found_title'),
                'statusCode' => 404,
                'errorMessage' => __('errors.not_found_message'),
                'requestPath' => $request->path,
            ], 404);
        }

        ThemeManager::setSharedTheme($themeRow);
        return $this->index($request);
    }

    /**
     * Protected browser migration runner for InfinityFree (no SSH required).
     * Requires app.migrate_token set in config/local.php and ?token=...
     *
     * @param array<string, string> $params
     */
    public function migrateWeb(Request $request, array $params = []): Response
    {
        $expected = (string) Config::get('app.migrate_token', '');
        $provided = (string) $request->query('token', '');

        if ($expected === '' || !hash_equals($expected, $provided)) {
            return Response::text("Forbidden: set app.migrate_token in config/local.php and supply ?token=...\n", 403);
        }

        try {
            $pdo = Database::connection();
            $migrator = new Migrator(
                $pdo,
                Config::rootPath('db/migrations'),
                (int) Config::hostingLimit('max_execution_guard_seconds', 18)
            );

            if ((string) $request->query('status', '') === '1') {
                $lines = [];
                foreach ($migrator->status() as $row) {
                    $lines[] = sprintf(
                        '[%s] %s%s',
                        $row['applied'] ? 'APPLIED' : 'PENDING',
                        $row['version'],
                        $row['applied_at'] ? ' (' . $row['applied_at'] . ')' : ''
                    );
                }
                return Response::text(implode("\n", $lines) . "\n");
            }

            $result = $migrator->runPending();
            $output = implode("\n", $result['logs']) . "\n";
            if ($result['stopped_early']) {
                $output .= "[INFO] Soft time guard reached. Reload once more to continue.\n";
            }
            return Response::text($output);
        } catch (Throwable $e) {
            return Response::text('[ERROR] ' . $e->getMessage() . "\n", 500);
        }
    }

    /**
     * Protected web trigger for importing legacy DB into clean v2 DB (for InfinityFree without SSH).
     * Requires app.migrate_token set in config/local.php and ?token=...
     *
     * @param array<string, string> $params
     */
    public function importLegacyWeb(Request $request, array $params = []): Response
    {
        $expected = (string) Config::get('app.migrate_token', '');
        $provided = (string) $request->query('token', '');

        if ($expected === '' || !hash_equals($expected, $provided)) {
            return Response::text("Forbidden: set app.migrate_token in config/local.php and supply ?token=...\n", 403);
        }

        $dryRun = (string) $request->query('dry_run', '') === '1';

        try {
            $legacyPdo = LegacyImporter::createLegacyPdo();
            $targetPdo = Database::connection();
            $importer = new LegacyImporter(
                $legacyPdo,
                $targetPdo,
                (int) Config::hostingLimit('max_execution_guard_seconds', 18)
            );
            $result = $importer->run($dryRun);
            return Response::text(implode("\n", $result['logs']) . "\n");
        } catch (Throwable $e) {
            return Response::text('[ERROR] ' . $e->getMessage() . "\n", 500);
        }
    }
}
