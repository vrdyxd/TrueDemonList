<?php
declare(strict_types=1);

// Allow PHP built-in dev server (`php -S localhost:8000 index.php`) to serve safe static assets
if (PHP_SAPI === 'cli-server') {
    $staticPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $fullStatic = realpath(__DIR__ . $staticPath);
    $normRoot = str_replace('\\', '/', (string) realpath(__DIR__));
    $normStatic = $fullStatic !== false ? str_replace('\\', '/', $fullStatic) : '';
    if ($fullStatic !== false && is_file($fullStatic) && str_starts_with($normStatic, $normRoot)) {
        if (preg_match('#^/(assets/|config/assets/|manifest\.webmanifest$|sw\.js$|favicon\.ico$)#', $staticPath)) {
            return false;
        }
    }
}

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/router.php';

use App\Core\Config;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\ThemeManager;
use App\Services\AuthService;

$request = Request::capture();

// Sync sticky demo mode early (?demo=1 enables, ?demo=0 exits)
is_demo_mode($request);

// Auto-create / attach Local Owner profile when running on localhost (127.0.0.1 / ::1)
AuthService::ensureLocalDevProfile();

try {
    I18n::boot($request);
    ThemeManager::boot($request);

    $router = build_router();
    $response = $router->dispatch($request);
    $response->send();
} catch (\Throwable $e) {
    $logDir = Config::rootPath('storage/logs');
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    @file_put_contents(
        $logDir . '/error.log',
        sprintf("[%s] FATAL %s: %s in %s:%d\n", date('Y-m-d H:i:s'), get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()),
        FILE_APPEND
    );

    $isApi = str_starts_with($request->path, '/api/') || $request->expectsJson();
    $debug = (bool) Config::get('app.debug', false) || is_local_host();
    $msg = $debug ? (get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine()) : 'Internal server error.';
    if ($isApi) {
        Response::json([
            'ok' => false,
            'error' => $msg,
        ], 500)->send();
    } else {
        Response::html(
            '<!doctype html><meta charset="utf-8"><title>500</title><body style="font-family:sans-serif;padding:40px;"><h1>500 — Server Error</h1><p>'
            . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')
            . '</p></body>',
            500
        )->send();
    }
}

if (PHP_SAPI === 'cli-server') {
    exit;
}
