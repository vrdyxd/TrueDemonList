<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\NotificationService;

final class AuthController extends BaseController
{
    /**
     * @param array<string, string> $params
     */
    public function loginForm(Request $request, array $params = []): Response
    {
        if (AuthService::currentUser() !== null) {
            return Response::redirect(Config::url('account'));
        }

        return $this->render('pages/login', $request, [
            'pageTitle' => __('nav.login'),
            'activeNav' => 'profile',
            'next' => AuthService::safeNextPath((string) $request->query('next', '')),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function login(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('login'));
        }

        $identifier = (string) $request->input('identifier', '');
        $password = (string) $request->input('password', '');
        $next = AuthService::safeNextPath((string) $request->input('next', ''));

        $res = AuthService::attemptLogin($identifier, $password);
        if (!$res['ok']) {
            return $this->render('pages/login', $request, [
                'pageTitle' => __('nav.login'),
                'activeNav' => 'profile',
                'next' => $next,
                'identifier' => $identifier,
                'error' => $res['error'] ?? __('auth.invalid_credentials'),
            ], 422);
        }

        return Response::redirect($next);
    }

    /**
     * @param array<string, string> $params
     */
    public function registerForm(Request $request, array $params = []): Response
    {
        if (AuthService::currentUser() !== null) {
            return Response::redirect(Config::url('account'));
        }

        return $this->render('pages/register', $request, [
            'pageTitle' => __('nav.register'),
            'activeNav' => 'profile',
            'countries' => AuthService::countries(),
            'error' => Session::flash('error'),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function register(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('register'));
        }

        $res = AuthService::register($request->post);
        if (!$res['ok']) {
            return $this->render('pages/register', $request, [
                'pageTitle' => __('nav.register'),
                'activeNav' => 'profile',
                'countries' => AuthService::countries(),
                'old' => $request->post,
                'error' => $res['error'] ?? 'Registration failed.',
            ], 422);
        }

        Session::flash('success', __('auth.welcome_registered'));
        return Response::redirect(Config::url('account'));
    }

    /**
     * GET /auth/bot-login?token=... — Single-use magic login link issued by Telegram or Discord bot.
     *
     * @param array<string, string> $params
     */
    public function botLogin(Request $request, array $params = []): Response
    {
        $token = trim((string) $request->query('token', ''));
        $uid = NotificationService::consumeBotLogin($token, false);
        return $this->completeBotSignIn($uid);
    }

    /**
     * POST /auth/bot-code — Sign in using 6-digit code issued by Telegram or Discord bot (/login).
     *
     * @param array<string, string> $params
     */
    public function botCodeLogin(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('login'));
        }
        $code = trim((string) $request->input('bot_code', ''));
        $uid = NotificationService::consumeBotLogin($code, true);
        return $this->completeBotSignIn($uid);
    }

    private function completeBotSignIn(?int $uid): Response
    {
        if ($uid === null || $uid <= 0) {
            Session::flash('error', __('auth.bot_login_invalid'));
            return Response::redirect(Config::url('login'));
        }
        $pdo = \App\Core\Database::tryConnection();
        if ($pdo === null) {
            Session::flash('error', __('auth.db_unavailable'));
            return Response::redirect(Config::url('login'));
        }
        $stmt = $pdo->prepare('SELECT id, is_banned FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $uid]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            Session::flash('error', __('auth.bot_login_invalid'));
            return Response::redirect(Config::url('login'));
        }
        if (!empty($row['is_banned'])) {
            Session::flash('error', __('auth.account_banned'));
            return Response::redirect(Config::url('login'));
        }
        Session::start();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Session::forget('dll_local_virtual');
        Session::set('auth_user_id', (int) $row['id']);
        Session::flash('success', __('auth.bot_login_ok'));
        return Response::redirect(Config::url('account'));
    }

    /**
     * Localhost-only 1-click sign-in into the Local Owner profile.
     *
     * @param array<string, string> $params
     */
    public function localProfile(Request $request, array $params = []): Response
    {
        if (!is_local_host()) {
            return Response::html('Forbidden', 403);
        }
        AuthService::ensureLocalDevProfile(true);
        Session::flash('success', __('auth.local_profile_active'));
        return Response::redirect(Config::url(''));
    }

    /**
     * @param array<string, string> $params
     */
    public function logout(Request $request, array $params = []): Response
    {
        if (Security::verifyCsrfToken($request->csrfFromRequest())) {
            AuthService::logout();
        }
        return Response::redirect(Config::url(''));
    }

    /**
     * @param array<string, string> $params
     */
    public function account(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::redirect(Config::url('login?next=' . rawurlencode(Config::url('account'))));
        }

        return $this->render('pages/account', $request, [
            'pageTitle' => __('nav.account_settings'),
            'activeNav' => 'profile',
            'user' => $user,
            'countries' => AuthService::countries(),
            'subdivisions' => AuthService::subdivisions(),
            'discordOauthEnabled' => trim((string) Config::get('discord.client_id', '')) !== '',
            'discordBotToken' => NotificationService::activeDiscordBotToken((int) $user['id']),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    /**
     * @param array<string, string> $params
     */
    public function updateAccount(Request $request, array $params = []): Response
    {
        $user = AuthService::currentUser();
        if ($user === null) {
            return Response::redirect(Config::url('login'));
        }

        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('account'));
        }

        $action = (string) $request->input('action', 'profile');
        if ($action === 'password') {
            $res = AuthService::changePassword(
                (int) $user['id'],
                (string) $request->input('current_password', ''),
                (string) $request->input('new_password', ''),
                (string) $request->input('new_password_confirm', '')
            );
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('account.password_updated') : ($res['error'] ?? 'Error'));
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'discord_request') {
            $res = NotificationService::requestDiscordLink((int) $user['id'], (string) $request->input('discord_user_id', ''));
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('social.discord_code_sent') : ($res['error'] ?? 'Error'));
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'discord_confirm') {
            $res = NotificationService::confirmDiscordLink((int) $user['id'], (string) $request->input('discord_code', ''));
            Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('social.discord_linked_ok') : ($res['error'] ?? 'Error'));
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'discord_unlink') {
            NotificationService::unlinkDiscord((int) $user['id']);
            Session::flash('success', __('social.discord_unlinked_ok'));
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'discord_bot_token') {
            $tok = NotificationService::generateDiscordBotToken((int) $user['id']);
            Session::flash($tok ? 'success' : 'error', $tok ? __('social.discord_bot_token_created', ['token' => $tok]) : 'Could not generate Discord bot link token.');
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'tg_generate') {
            $tok = NotificationService::generateTelegramToken((int) $user['id']);
            Session::flash($tok ? 'success' : 'error', $tok ? __('social.tg_token_created', ['token' => $tok]) : 'Could not generate Telegram token.');
            return Response::redirect(Config::url('account'));
        }

        if ($action === 'tg_unlink') {
            NotificationService::unlinkTelegram((int) $user['id']);
            Session::flash('success', __('social.tg_unlinked_ok'));
            return Response::redirect(Config::url('account'));
        }

        $res = AuthService::updateAccount((int) $user['id'], $request->post);
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('account.profile_saved') : ($res['error'] ?? 'Error'));
        return Response::redirect(Config::url('account'));
    }

    /**
     * POST /api/account/active-achievement — Select active badge from Player Profile Tab 5.
     *
     * @param array<string, string> $params
     */
    public function setActiveAchievement(Request $request, array $params = []): Response
    {
        if ($csrfError = $this->requireCsrf($request)) {
            return $csrfError;
        }

        $userId = Session::userId();
        if ($userId === null) {
            return $this->json(['ok' => false, 'error' => __('auth.login_required')], 401);
        }

        $achRaw = $request->input('achievement_id', null);
        $achId = is_numeric($achRaw) && (int) $achRaw > 0 ? (int) $achRaw : null;

        $res = AuthService::setActiveAchievement($userId, $achId);
        return $this->json($res, $res['ok'] ? 200 : 422);
    }
}
