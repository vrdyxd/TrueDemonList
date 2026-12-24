<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Security;
use App\Core\Session;
use App\Services\AuthService;

/**
 * Discord OAuth2 1-click Login/Link (item 3.2) & Password Reset flow (item 4.4).
 */
final class DiscordOAuthController extends BaseController
{
    public function redirect(Request $request, array $params = []): Response
    {
        $clientId = trim((string) Config::get('discord.client_id', ''));
        $redirectUri = trim((string) Config::get('discord.redirect_uri', '')) ?: Config::publicUrl('auth/discord/callback');

        if ($clientId === '') {
            Session::flash('error', __('auth.discord_oauth_not_configured'));
            return Response::redirect(Config::url(Session::userId() ? 'account' : 'login'));
        }

        $state = bin2hex(random_bytes(16));
        Session::set('discord_oauth_state', $state);

        $url = 'https://discord.com/api/oauth2/authorize?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'identify',
            'state' => $state,
        ]);
        return Response::redirect($url);
    }

    public function callback(Request $request, array $params = []): Response
    {
        $backUrl = Config::url(Session::userId() ? 'account' : 'login');
        $state = (string) $request->query('state', '');
        $expectedState = (string) Session::get('discord_oauth_state', '');
        Session::forget('discord_oauth_state');

        if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
            Session::flash('error', 'Invalid OAuth2 state.');
            return Response::redirect($backUrl);
        }

        $code = trim((string) $request->query('code', ''));
        $clientId = trim((string) Config::get('discord.client_id', ''));
        $clientSecret = trim((string) Config::get('discord.client_secret', ''));
        $redirectUri = trim((string) Config::get('discord.redirect_uri', '')) ?: Config::publicUrl('auth/discord/callback');

        if ($code === '' || $clientId === '' || $clientSecret === '') {
            Session::flash('error', __('auth.discord_oauth_not_configured'));
            return Response::redirect($backUrl);
        }

        // Exchange code -> access_token
        $tokenCtx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query([
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'grant_type' => 'authorization_code',
                    'code' => $code,
                    'redirect_uri' => $redirectUri,
                ]),
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);
        $tokenRaw = @file_get_contents('https://discord.com/api/v10/oauth2/token', false, $tokenCtx);
        $tokenJson = is_string($tokenRaw) ? json_decode($tokenRaw, true) : null;
        $accessToken = is_array($tokenJson) ? (string) ($tokenJson['access_token'] ?? '') : '';

        if ($accessToken === '') {
            Session::flash('error', 'Discord OAuth2 token exchange failed.');
            return Response::redirect($backUrl);
        }

        $meCtx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Authorization: Bearer {$accessToken}\r\nAccept: application/json\r\n",
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);
        $meRaw = @file_get_contents('https://discord.com/api/v10/users/@me', false, $meCtx);
        $meJson = is_string($meRaw) ? json_decode($meRaw, true) : null;
        if (!is_array($meJson) || empty($meJson['id'])) {
            Session::flash('error', 'Could not load Discord user profile.');
            return Response::redirect($backUrl);
        }

        $res = AuthService::loginOrLinkDiscord($meJson, Session::userId());
        if (!$res['ok']) {
            Session::flash('error', (string) ($res['error'] ?? 'Discord login failed.'));
            return Response::redirect($backUrl);
        }

        Session::flash('success', __('social.discord_linked_ok'));
        return Response::redirect(Config::url('account'));
    }

    public function forgotForm(Request $request, array $params = []): Response
    {
        return $this->render('pages/forgot_password', $request, [
            'pageTitle' => __('auth.forgot_title'),
            'error' => Session::flash('error'),
            'success' => Session::flash('success'),
        ]);
    }

    public function sendReset(Request $request, array $params = []): Response
    {
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('forgot-password'));
        }
        if (!(new RateLimiter())->allow('forgot_pw', RateLimiter::clientIp(), 5, 600)) {
            Session::flash('error', 'Too many reset attempts. Try later.');
            return Response::redirect(Config::url('forgot-password'));
        }
        $res = AuthService::createPasswordReset((string) $request->input('identifier', ''), false);
        Session::flash($res['ok'] ? 'success' : 'error', $res['ok'] ? __('auth.reset_sent_ok') : (string) ($res['error'] ?? 'Error'));
        return Response::redirect(Config::url('forgot-password'));
    }

    public function resetForm(Request $request, array $params = []): Response
    {
        return $this->render('pages/reset_password', $request, [
            'pageTitle' => __('auth.reset_title'),
            'token' => (string) $request->query('token', ''),
            'error' => Session::flash('error'),
        ]);
    }

    public function applyReset(Request $request, array $params = []): Response
    {
        $token = (string) $request->input('token', '');
        if (!Security::verifyCsrfToken($request->csrfFromRequest())) {
            Session::flash('error', 'Invalid CSRF token.');
            return Response::redirect(Config::url('reset-password?token=' . rawurlencode($token)));
        }
        $res = AuthService::consumePasswordReset(
            $token,
            (string) $request->input('password', ''),
            (string) $request->input('password_confirm', '')
        );
        if (!$res['ok']) {
            Session::flash('error', (string) ($res['error'] ?? 'Error'));
            return Response::redirect(Config::url('reset-password?token=' . rawurlencode($token)));
        }
        Session::flash('success', __('auth.reset_done_ok'));
        return Response::redirect(Config::url('login'));
    }
}
