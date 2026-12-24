<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Database;
use App\Core\I18n;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ThemeManager;

final class ThemeApiController extends BaseController
{
    /**
     * POST /api/themes/publish
     *
     * @param array<string, string> $params
     */
    public function publish(Request $request, array $params = []): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }

        $payload = $request->json() ?? $request->post;
        $result = ThemeManager::publish($payload, Session::userId());
        return $this->json($result, $result['ok'] ? 200 : 422);
    }

    /**
     * GET /api/themes/:slug
     *
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $theme = ThemeManager::findBySlug($slug);
        if ($theme === null) {
            return $this->json(['ok' => false, 'error' => 'Theme not found.'], 404);
        }

        return $this->json([
            'ok' => true,
            'theme' => [
                'slug' => (string) $theme['slug'],
                'name' => (string) $theme['name'],
                'base_preset' => (string) $theme['base_preset'],
                'accent' => (string) $theme['accent_color'],
                'bg' => (string) $theme['bg_color'],
                'card_bg' => (string) $theme['card_bg_color'],
                'text' => (string) $theme['text_color'],
                'header_bg' => (string) $theme['header_bg_color'],
                'background' => (string) $theme['background_style'],
                'views_count' => (int) $theme['views_count'],
            ],
        ]);
    }

    /**
     * POST /api/locale
     *
     * @param array<string, string> $params
     */
    public function setLocale(Request $request, array $params = []): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }

        $requested = strtolower(trim((string) $request->input('locale', '')));
        if (!in_array($requested, I18n::supportedLocales(), true)) {
            return $this->json(['ok' => false, 'error' => 'Unsupported locale.'], 422);
        }

        Session::setCookie(I18n::COOKIE_NAME, $requested, 365, false);
        I18n::setLocale($requested);

        return $this->json([
            'ok' => true,
            'locale' => I18n::locale(),
            'dictionary' => I18n::clientDictionary(),
        ]);
    }

    /**
     * GET /api/subdivisions?country=RU — Regions / states / oblasts for a country.
     *
     * @param array<string, string> $params
     */
    public function subdivisions(Request $request, array $params = []): Response
    {
        $cc = strtoupper(trim((string) $request->query('country', '')));
        $all = \App\Services\AuthService::subdivisions();
        $items = ($cc !== '' && isset($all[$cc])) ? $all[$cc] : [];
        return $this->json([
            'ok' => true,
            'country' => $cc,
            'items' => $items,
        ]);
    }

    /**
     * GET /api/health
     *
     * @param array<string, string> $params
     */
    public function health(Request $request, array $params = []): Response
    {
        $pdo = Database::tryConnection();
        return $this->json([
            'ok' => true,
            'app' => (string) Config::get('list.name', 'True DemonList'),
            'slug' => (string) Config::get('list.slug', 'demonlist'),
            'version' => (string) Config::get('app.version', '2.0.0-phase1'),
            'infinityfree_mode' => Config::isInfinityFreeMode(),
            'db_connected' => $pdo !== null,
            'locale' => I18n::locale(),
        ]);
    }
}
