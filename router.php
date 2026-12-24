<?php
declare(strict_types=1);

use App\Controllers\AchievementController;
use App\Controllers\ActivityController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BotApiController;
use App\Controllers\ClanController;
use App\Controllers\CustomListController;
use App\Controllers\DiscordOAuthController;
use App\Controllers\ExpansionController;
use App\Controllers\ExploreController;
use App\Controllers\GlobalApiController;
use App\Controllers\HomeController;
use App\Controllers\LevelApiController;
use App\Controllers\LevelController;
use App\Controllers\ListController;
use App\Controllers\NotificationController;
use App\Controllers\PlayerController;
use App\Controllers\StatsController;
use App\Controllers\SubmitController;
use App\Controllers\ThemeApiController;
use App\Core\Router;

if (!function_exists('build_router')) {
    function build_router(): Router
    {
        $router = new Router();

        // Core Landing Home, Level List, Tiers, Level Detail, Explore & Info
        $router->get('/', [ListController::class, 'landing'], [], 'home');
        $router->get('/list', [ListController::class, 'index'], [], 'list.index');
        $router->get('/main', [ListController::class, 'index'], [], 'list.main');
        $router->get('/extended', [ListController::class, 'extended'], [], 'list.extended');
        $router->get('/legacy', [ListController::class, 'legacy'], [], 'list.legacy');
        $router->get('/demons/:rank', [LevelController::class, 'show'], ['rank' => '[0-9]+'], 'level.show');
        $router->get('/level/:rank', [LevelController::class, 'show'], ['rank' => '[0-9]+'], 'level.alias');
        $router->get('/guidelines', [ExploreController::class, 'guidelines'], [], 'guidelines');
        $router->get('/roulette', [ExploreController::class, 'roulette'], [], 'roulette');
        $router->get('/higher-lower', [ActivityController::class, 'higherLower'], [], 'higher_lower');
        $router->post('/api/higher-lower/score', [ActivityController::class, 'saveHigherLowerScore'], [], 'api.higher_lower.score');
        $router->get('/wrapped', [ActivityController::class, 'wrapped'], [], 'wrapped');
        $router->get('/time-machine', [ExploreController::class, 'timeMachine'], [], 'time_machine');

        // Expansion Pages: Changelog + RSS, Player & Level Compare, To-Do Queue, Overlays, Upcoming, Themes
        $router->get('/changelog', [ExpansionController::class, 'changelog'], [], 'changelog');
        $router->get('/changelog.xml', [ExpansionController::class, 'changelogRss'], [], 'changelog.rss');
        $router->get('/compare', [ExpansionController::class, 'compare'], [], 'compare');
        $router->get('/compare-levels', [ExpansionController::class, 'compareLevels'], [], 'compare.levels');
        $router->get('/todo', [ExpansionController::class, 'todoQueue'], [], 'todo.index');
        $router->post('/todo/action', [ExpansionController::class, 'todoAction'], [], 'todo.action');
        $router->post('/api/todo/toggle', [ExpansionController::class, 'todoToggleApi'], [], 'api.todo.toggle');
        $router->get('/overlay/player/:id', [ExpansionController::class, 'overlayPlayer'], ['id' => '[0-9a-zA-Z_\-.]+'], 'overlay.player');
        $router->get('/overlay/level/:rank', [ExpansionController::class, 'overlayLevel'], ['rank' => '[0-9]+'], 'overlay.level');
        $router->get('/badge/player/:id', [ActivityController::class, 'playerBadgeSvg'], ['id' => '[0-9a-zA-Z_\-.]+'], 'badge.player');
        $router->get('/contacts', [ExpansionController::class, 'contacts'], [], 'contacts');
        $router->get('/pending', [ExpansionController::class, 'pending'], [], 'pending');
        $router->get('/pending/:id', [ExpansionController::class, 'pendingShow'], ['id' => '[0-9]+'], 'pending.show');
        $router->get('/upcoming', [ExpansionController::class, 'upcoming'], [], 'upcoming');
        $router->get('/upcoming/:id', [ExpansionController::class, 'upcomingShow'], ['id' => '[0-9]+'], 'upcoming.show');
        $router->get('/themes', [ExpansionController::class, 'themesGallery'], [], 'themes.gallery');
        $router->get('/sitemap.xml', [ExpansionController::class, 'sitemap'], [], 'seo.sitemap');
        $router->get('/robots.txt', [ExpansionController::class, 'robots'], [], 'seo.robots');

        // Stats Viewer, Player Profiles, Creator Profiles, Packs, Auth, Submitter, Staff Applications
        $router->get('/stats', [StatsController::class, 'index'], [], 'stats');
        $router->get('/players/:id', [PlayerController::class, 'show'], ['id' => '[0-9a-zA-Z_\-.]+'], 'players.show');
        $router->get('/creators/:name', [PlayerController::class, 'showCreator'], ['name' => '[^/]+'], 'creators.show');
        $router->get('/packs', [StatsController::class, 'packs'], [], 'packs');
        $router->get('/submit', [SubmitController::class, 'index'], [], 'submit');
        $router->post('/submit', [SubmitController::class, 'store'], [], 'submit.store');
        $router->get('/apply', [SubmitController::class, 'applyForm'], [], 'apply');
        $router->post('/apply', [SubmitController::class, 'applyStore'], [], 'apply.store');
        $router->get('/login', [AuthController::class, 'loginForm'], [], 'auth.login');
        $router->post('/login', [AuthController::class, 'login'], [], 'auth.login.post');
        $router->get('/auth/bot-login', [AuthController::class, 'botLogin'], [], 'auth.bot_login');
        $router->post('/auth/bot-code', [AuthController::class, 'botCodeLogin'], [], 'auth.bot_code');
        $router->get('/auth/local-profile', [AuthController::class, 'localProfile'], [], 'auth.local');
        $router->get('/register', [AuthController::class, 'registerForm'], [], 'auth.register');
        $router->post('/register', [AuthController::class, 'register'], [], 'auth.register.post');
        $router->post('/logout', [AuthController::class, 'logout'], [], 'auth.logout');
        $router->get('/account', [AuthController::class, 'account'], [], 'account');
        $router->post('/account', [AuthController::class, 'updateAccount'], [], 'account.update');
        $router->get('/auth/discord', [DiscordOAuthController::class, 'redirect'], [], 'auth.discord');
        $router->get('/auth/discord/callback', [DiscordOAuthController::class, 'callback'], [], 'auth.discord.cb');
        $router->get('/forgot-password', [DiscordOAuthController::class, 'forgotForm'], [], 'auth.forgot');
        $router->post('/forgot-password', [DiscordOAuthController::class, 'sendReset'], [], 'auth.forgot.post');
        $router->get('/reset-password', [DiscordOAuthController::class, 'resetForm'], [], 'auth.reset');
        $router->post('/reset-password', [DiscordOAuthController::class, 'applyReset'], [], 'auth.reset.post');

        // Social: Clans, Custom Lists, Achievements, Notifications
        $router->get('/clans', [ClanController::class, 'index'], [], 'clans.index');
        $router->get('/my-clans', [ClanController::class, 'myClans'], [], 'clans.mine');
        $router->post('/clans/create', [ClanController::class, 'create'], [], 'clans.create');
        $router->get('/clans/:slug', [ClanController::class, 'show'], ['slug' => '[a-z0-9\-]+'], 'clans.show');
        $router->post('/clans/:slug/action', [ClanController::class, 'action'], ['slug' => '[a-z0-9\-]+'], 'clans.action');

        $router->get('/lists', [CustomListController::class, 'index'], [], 'lists.index');
        $router->post('/lists/create', [CustomListController::class, 'create'], [], 'lists.create');
        $router->get('/lists/:slug', [CustomListController::class, 'show'], ['slug' => '[a-z0-9\-]+'], 'lists.show');
        $router->post('/lists/:slug/action', [CustomListController::class, 'action'], ['slug' => '[a-z0-9\-]+'], 'lists.action');
        $router->get('/api/custom-lists/:slug/levels', [CustomListController::class, 'apiLevels'], ['slug' => '[a-z0-9\-]+'], 'api.lists.levels');

        $router->get('/achievements', [AchievementController::class, 'index'], [], 'achievements.index');
        $router->get('/notifications', [NotificationController::class, 'index'], [], 'notifications');

        // Admin Panel + Drag Reorder + Chunked Points Sync + Export Backup
        $router->get('/admin', [AdminController::class, 'index'], [], 'admin.index');
        $router->post('/admin/action', [AdminController::class, 'action'], [], 'admin.action');
        $router->post('/admin/levels/reorder', [AdminController::class, 'reorderLevels'], [], 'admin.reorder');
        $router->post('/admin/sync-points-chunk', [AdminController::class, 'syncPointsChunk'], [], 'admin.sync_chunk');
        $router->get('/admin/export', [AdminController::class, 'export'], [], 'admin.export');

        // Foundation, Themes, Installer & Legacy Importer
        $router->get('/theme/:slug', [ListController::class, 'sharedTheme'], ['slug' => '[a-z0-9\-]+'], 'theme.shared');
        $router->get('/system', [HomeController::class, 'index'], [], 'system.status');
        $router->get('/install/migrate', [HomeController::class, 'migrateWeb'], [], 'install.migrate');
        $router->get('/install/import-legacy', [HomeController::class, 'importLegacyWeb'], [], 'install.import_legacy');

        // Internal AJAX API
        $router->get('/api/health', [ThemeApiController::class, 'health'], [], 'api.health');
        $router->get('/api/subdivisions', [ThemeApiController::class, 'subdivisions'], [], 'api.subdivisions');
        $router->get('/api/search', [ExpansionController::class, 'globalSearch'], [], 'api.search');
        $router->get('/api/image-proxy', [ExpansionController::class, 'imageProxy'], [], 'api.image_proxy');
        $router->get('/api/gd-level/:id', [ExpansionController::class, 'gdBrowserLookup'], ['id' => '[0-9]+'], 'api.gd_level');
        $router->post('/api/themes/publish', [ThemeApiController::class, 'publish'], [], 'api.themes.publish');
        $router->get('/api/themes/:slug', [ThemeApiController::class, 'show'], ['slug' => '[a-z0-9\-]+'], 'api.themes.show');
        $router->post('/api/themes/:slug/like', [ExpansionController::class, 'likeTheme'], ['slug' => '[a-z0-9\-]+'], 'api.themes.like');
        $router->post('/api/locale', [ThemeApiController::class, 'setLocale'], [], 'api.locale');
        $router->get('/api/levels', [LevelApiController::class, 'index'], [], 'api.levels');
        $router->post('/api/favorites/toggle', [LevelApiController::class, 'toggleFavorite'], [], 'api.favorites.toggle');
        $router->post('/api/levels/:rank/rate', [LevelApiController::class, 'rate'], ['rank' => '[0-9]+'], 'api.levels.rate');
        $router->post('/api/levels/:rank/comments', [ExpansionController::class, 'postComment'], ['rank' => '[0-9]+'], 'api.levels.comments');
        $router->post('/api/comments/:id/report', [ExpansionController::class, 'reportComment'], ['id' => '[0-9]+'], 'api.comments.report');
        $router->post('/api/roulette/score', [ExpansionController::class, 'saveRouletteScore'], [], 'api.roulette.score');
        $router->get('/api/stats', [StatsController::class, 'apiStats'], [], 'api.stats');
        $router->post('/api/account/active-achievement', [AuthController::class, 'setActiveAchievement'], [], 'api.account.active_achievement');
        $router->get('/api/notifications', [NotificationController::class, 'apiList'], [], 'api.notifications.list');
        $router->post('/api/notifications/read', [NotificationController::class, 'apiMarkRead'], [], 'api.notifications.read');
        $router->post('/api/notifications/read-all', [NotificationController::class, 'apiMarkAllRead'], [], 'api.notifications.read_all');

        // Public & Discord/Telegram Bot API (v1) + Extended Public REST API v1 + Docs
        $router->get('/api/docs', [BotApiController::class, 'docs'], [], 'api.docs');
        $router->post('/api/v1/bot/flush-digest', [AdminController::class, 'flushDigestApi'], [], 'api.v1.bot.flush_digest');
        $router->get('/api/v1/bot/flush-digest', [AdminController::class, 'flushDigestApi'], [], 'api.v1.bot.flush_digest.get');

        // Structured public REST GET endpoints (/api/v1/*)
        $router->get('/api/v1/changelog/list', [GlobalApiController::class, 'changelogList'], [], 'api.v1.global.changelog');
        $router->get('/api/v1/contact/list', [GlobalApiController::class, 'contactList'], [], 'api.v1.global.contact');
        $router->get('/api/v1/country/list', [GlobalApiController::class, 'countryList'], [], 'api.v1.global.country');
        $router->get('/api/v1/leaderboard/user/list', [GlobalApiController::class, 'leaderboardUserList'], [], 'api.v1.global.lb_user');
        $router->get('/api/v1/leaderboard/country/list', [GlobalApiController::class, 'leaderboardCountryList'], [], 'api.v1.global.lb_country');
        $router->get('/api/v1/leaderboard/country/main/get', [GlobalApiController::class, 'leaderboardCountryMainGet'], [], 'api.v1.global.lb_country_main');
        $router->get('/api/v1/leaderboard/country/advanced/get', [GlobalApiController::class, 'leaderboardCountryAdvancedGet'], [], 'api.v1.global.lb_country_adv');
        $router->get('/api/v1/level/classic/get', [GlobalApiController::class, 'levelClassicGet'], [], 'api.v1.global.classic_get');
        $router->get('/api/v1/level/classic/list', [GlobalApiController::class, 'levelClassicList'], [], 'api.v1.global.classic_list');
        $router->get('/api/v1/level/classic/history/list', [GlobalApiController::class, 'levelClassicHistoryList'], [], 'api.v1.global.classic_history');
        $router->get('/api/v1/level/classic/record/list', [GlobalApiController::class, 'levelClassicRecordList'], [], 'api.v1.global.classic_records');
        $router->get('/api/v1/level/classic/time_machine/get', [GlobalApiController::class, 'levelClassicTimeMachineGet'], [], 'api.v1.global.tm_get');
        $router->get('/api/v1/level/classic/time_machine/date/list', [GlobalApiController::class, 'levelClassicTimeMachineDateList'], [], 'api.v1.global.tm_dates');
        $router->get('/api/v1/level/future/get', [GlobalApiController::class, 'levelFutureGet'], [], 'api.v1.global.future_get');
        $router->get('/api/v1/level/future/list', [GlobalApiController::class, 'levelFutureList'], [], 'api.v1.global.future_list');
        $router->get('/api/v1/user/get', [GlobalApiController::class, 'userGet'], [], 'api.v1.global.user_get');
        $router->get('/api/v1/user/record/list', [GlobalApiController::class, 'userRecordList'], [], 'api.v1.global.user_records');

        // Legacy & Bot endpoints
        $router->get('/api/v1/levels', [BotApiController::class, 'levels'], [], 'api.v1.levels');
        $router->get('/api/v1/pending', [BotApiController::class, 'pending'], [], 'api.v1.pending');
        $router->get('/api/v1/upcoming', [BotApiController::class, 'upcoming'], [], 'api.v1.upcoming');
        $router->get('/api/v1/changelog', [BotApiController::class, 'changelog'], [], 'api.v1.changelog');
        $router->get('/api/v1/random', [BotApiController::class, 'randomLevel'], [], 'api.v1.random');
        $router->get('/api/v1/levels/:query', [BotApiController::class, 'levelLookup'], ['query' => '[^/]+'], 'api.v1.levels.lookup');
        $router->get('/api/v1/players/:query', [BotApiController::class, 'playerLookup'], ['query' => '[^/]+'], 'api.v1.players.lookup');
        $router->get('/api/v1/leaderboard', [BotApiController::class, 'leaderboard'], [], 'api.v1.leaderboard');
        $router->post('/api/v1/bot/notify', [BotApiController::class, 'notify'], [], 'api.v1.bot.notify');
        $router->post('/api/v1/bot/sync-points', [BotApiController::class, 'syncPoints'], [], 'api.v1.bot.sync_points');
        $router->post('/api/v1/bot/submit', [BotApiController::class, 'botSubmit'], [], 'api.v1.bot.submit');
        $router->post('/api/v1/bot/review', [BotApiController::class, 'botReview'], [], 'api.v1.bot.review');
        $router->post('/api/v1/bot/telegram-link', [BotApiController::class, 'botTelegramLink'], [], 'api.v1.bot.tg_link');
        $router->post('/api/v1/bot/discord-link', [BotApiController::class, 'botDiscordLink'], [], 'api.v1.bot.dc_link');
        $router->post('/api/v1/bot/auth-login', [BotApiController::class, 'botAuthLogin'], [], 'api.v1.bot.auth_login');

        return $router;
    }
}

// Support PHP's built-in development server: `php -S 127.0.0.1:8000 router.php`
if (PHP_SAPI === 'cli-server' && !defined('DLL_CLI_SERVER_ROUTED')) {
    define('DLL_CLI_SERVER_ROUTED', true);
    $uriPath = rawurldecode((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));
    $fullPath = __DIR__ . $uriPath;

    // Mirror .htaccess restrictions for internal paths
    if (preg_match('#^/(src|db|lang|views|storage|bots|tests|mods|\.git)(/|$)#i', $uriPath) === 1
        || preg_match('#^/config/(?!assets/)#i', $uriPath) === 1
        || preg_match('#^/(config\.php|bootstrap\.php|router\.php|\.env)#i', $uriPath) === 1
        || preg_match('#\.(sql|log|bak|ini|sh|py)$#i', $uriPath) === 1
    ) {
        http_response_code(403);
        echo '403 Forbidden';
        return true;
    }

    if ($uriPath !== '/' && is_file($fullPath)) {
        return false;
    }

    require __DIR__ . '/index.php';
    return true;
}
