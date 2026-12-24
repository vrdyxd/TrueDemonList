<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use App\Core\Session;
use Throwable;

final class AuthService
{
    private static bool $loadedCurrent = false;
    /** @var array<string, mixed>|null */
    private static ?array $currentUser = null;
    /** @var array<string, string>|null */
    private static ?array $countriesCache = null;

    /**
     * Virtual local owner user returned on localhost when MySQL is not configured yet.
     *
     * @return array<string, mixed>
     */
    public static function virtualLocalUser(): array
    {
        $row = [
            'id' => 999999,
            'username' => 'local',
            'display_name' => 'Local Owner',
            'email' => 'local@localhost',
            'role' => 'owner',
            'country_code' => 'RU',
            'subdivision_code' => null,
            'avatar_url' => null,
            'bio' => 'Local developer profile (localhost). Connect MySQL + run migrations to persist changes.',
            'youtube_channel' => null,
            'twitch_url' => null,
            'twitter_url' => null,
            'gd_username' => 'LocalPlayer',
            'discord_user_id' => null,
            'discord_username' => null,
            'discord_avatar_hash' => null,
            'discord_dm_enabled' => 0,
            'telegram_chat_id' => null,
            'telegram_username' => null,
            'telegram_link_token' => null,
            'notification_prefs' => null,
            'pinned_demon_ids' => null,
            'featured_video_url' => null,
            'active_achievement_id' => null,
            'points' => 0.0,
            'bonus_points' => 0.0,
            'is_banned' => 0,
            'is_local_virtual' => true,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $row['resolved_avatar'] = Security::resolveAvatarUrl($row);
        return $row;
    }

    /**
     * When running locally (localhost / 127.0.0.1 / ::1), automatically create and sign in
     * a ready-to-use Local Owner profile (both with MySQL and without MySQL).
     * Respects explicit user logout via Session('dll_local_logged_out').
     */
    public static function ensureLocalDevProfile(bool $force = false): bool
    {
        if (!is_local_host() || !(bool) Config::get('app.local_auto_profile', true)) {
            return false;
        }
        if ($force) {
            Session::forget('dll_local_logged_out');
        }
        if (!$force && Session::get('dll_local_logged_out', false)) {
            return false;
        }
        if (!$force && (Session::userId() !== null || Session::get('dll_local_virtual', false))) {
            return true;
        }

        $pdo = Database::tryConnection();
        if ($pdo !== null) {
            try {
                $stmt = $pdo->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
                $stmt->execute([':u' => 'local']);
                $id = $stmt->fetchColumn();
                if ($id === false) {
                    $ins = $pdo->prepare(
                        'INSERT INTO users (username, display_name, email, password_hash, country_code, role, bio)
                         VALUES (:u, :dn, :e, :h, :cc, "owner", :bio)'
                    );
                    $ins->execute([
                        ':u' => 'local',
                        ':dn' => 'Local Owner',
                        ':e' => 'local@localhost',
                        ':h' => password_hash('localdev123', PASSWORD_DEFAULT),
                        ':cc' => 'RU',
                        ':bio' => 'Local owner profile automatically created on localhost.',
                    ]);
                    $id = (int) $pdo->lastInsertId();
                } else {
                    $id = (int) $id;
                    $pdo->prepare("UPDATE users SET role = 'owner', is_banned = 0 WHERE id = :id")->execute([':id' => $id]);
                }
                Session::forget('dll_local_virtual');
                Session::set('auth_user_id', $id);
                self::$loadedCurrent = false;
                return true;
            } catch (Throwable) {
                // DB connected but migrations not applied yet — fall back cleanly to virtual local profile
            }
        }

        Session::forget('auth_user_id');
        Session::set('dll_local_virtual', true);
        self::$currentUser = self::virtualLocalUser();
        self::$loadedCurrent = true;
        return true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function currentUser(bool $fresh = false): ?array
    {
        if (self::$loadedCurrent && !$fresh) {
            return self::$currentUser;
        }
        self::$loadedCurrent = true;

        $uid = Session::userId();
        if ($uid === null) {
            if (is_local_host()
                && (bool) Config::get('app.local_auto_profile', true)
                && Session::get('dll_local_virtual', false)
                && !Session::get('dll_local_logged_out', false)) {
                self::$currentUser = self::virtualLocalUser();
                return self::$currentUser;
            }
            self::$currentUser = null;
            return null;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            if (is_local_host() && (bool) Config::get('app.local_auto_profile', true) && !Session::get('dll_local_logged_out', false)) {
                self::$currentUser = self::virtualLocalUser();
                return self::$currentUser;
            }
            self::$currentUser = null;
            return null;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $uid]);
            $row = $stmt->fetch();
            if (!is_array($row) || !empty($row['is_banned'])) {
                self::logout();
                self::$currentUser = null;
                return null;
            }
            unset($row['password_hash']);
            $row['resolved_avatar'] = Security::resolveAvatarUrl($row);
            self::$currentUser = $row;
            return $row;
        } catch (Throwable) {
            if (is_local_host() && (bool) Config::get('app.local_auto_profile', true) && !Session::get('dll_local_logged_out', false)) {
                self::$currentUser = self::virtualLocalUser();
                return self::$currentUser;
            }
            self::$currentUser = null;
            return null;
        }
    }

    /**
     * @param array<string, mixed>|null $user
     */
    public static function isStaff(?array $user = null): bool
    {
        $u = $user ?? self::currentUser();
        if ($u === null) {
            return false;
        }
        return in_array((string) ($u['role'] ?? 'player'), ['list_helper', 'list_editor', 'owner'], true);
    }

    /**
     * @return array{ok: bool, error?: string, user?: array<string, mixed>}
     */
    public static function attemptLogin(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return ['ok' => false, 'error' => __('auth.invalid_credentials')];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $stmt = $pdo->prepare(
            'SELECT id, username, display_name, email, password_hash, role, is_banned,
                    failed_login_attempts, login_locked_until
             FROM users
             WHERE username = :ident1 OR email = :ident2
             LIMIT 1'
        );
        $stmt->execute([':ident1' => $identifier, ':ident2' => $identifier]);
        $user = $stmt->fetch();

        if (!is_array($user)) {
            return ['ok' => false, 'error' => __('auth.invalid_credentials')];
        }

        if (!empty($user['is_banned'])) {
            return ['ok' => false, 'error' => __('auth.account_banned')];
        }

        if (!empty($user['login_locked_until'])) {
            $lockedUntilTs = strtotime((string) $user['login_locked_until']);
            if ($lockedUntilTs !== false && $lockedUntilTs > time()) {
                $mins = max(1, (int) ceil(($lockedUntilTs - time()) / 60));
                return ['ok' => false, 'error' => __('auth.account_locked', ['minutes' => $mins])];
            }
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            $attempts = (int) ($user['failed_login_attempts'] ?? 0) + 1;
            $maxAttempts = max(3, (int) Config::get('security.login_max_attempts', 5));
            $lockSeconds = max(60, (int) Config::get('security.login_lockout_seconds', 900));
            $lockedUntil = $attempts >= $maxAttempts ? date('Y-m-d H:i:s', time() + $lockSeconds) : null;

            $upd = $pdo->prepare(
                'UPDATE users SET failed_login_attempts = :a, login_locked_until = :l WHERE id = :id'
            );
            $upd->execute([
                ':a' => $attempts,
                ':l' => $lockedUntil,
                ':id' => (int) $user['id'],
            ]);

            return ['ok' => false, 'error' => __('auth.invalid_credentials')];
        }

        // Clear failed attempts and upgrade password hash if needed
        $needsRehash = password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT);
        if ($needsRehash) {
            $upd = $pdo->prepare(
                'UPDATE users SET failed_login_attempts = 0, login_locked_until = NULL, password_hash = :h WHERE id = :id'
            );
            $upd->execute([
                ':h' => password_hash($password, PASSWORD_DEFAULT),
                ':id' => (int) $user['id'],
            ]);
        } else {
            $upd = $pdo->prepare(
                'UPDATE users SET failed_login_attempts = 0, login_locked_until = NULL WHERE id = :id'
            );
            $upd->execute([':id' => (int) $user['id']]);
        }

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Session::set('auth_user_id', (int) $user['id']);
        self::$loadedCurrent = false;

        return ['ok' => true, 'user' => self::currentUser(true) ?? $user];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, user_id?: int}
     */
    public static function register(array $input): array
    {
        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['display_name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $password = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirm'] ?? '');
        $country = strtoupper(trim((string) ($input['country_code'] ?? '')));

        if (preg_match('/^[a-zA-Z0-9_\-.]{3,32}$/', $username) !== 1) {
            return ['ok' => false, 'error' => __('auth.invalid_username')];
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => __('auth.invalid_email')];
        }
        if (strlen($password) < 8) {
            return ['ok' => false, 'error' => __('auth.password_too_short')];
        }
        if ($password !== $passwordConfirm) {
            return ['ok' => false, 'error' => __('auth.passwords_mismatch')];
        }

        $countries = self::countries();
        $countryCode = ($country !== '' && isset($countries[$country])) ? $country : null;
        $cleanDisplay = $displayName !== '' ? mb_substr($displayName, 0, 60, 'UTF-8') : null;

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE username = :u OR (:e1 <> "" AND email = :e2) LIMIT 1');
        $dup->execute([':u' => $username, ':e1' => $email, ':e2' => $email]);
        if ($dup->fetchColumn()) {
            return ['ok' => false, 'error' => __('auth.username_or_email_taken')];
        }

        $ins = $pdo->prepare(
            'INSERT INTO users (username, display_name, email, password_hash, country_code, role)
             VALUES (:u, :dn, :e, :h, :cc, "player")'
        );
        $ins->execute([
            ':u' => $username,
            ':dn' => $cleanDisplay,
            ':e' => $email !== '' ? $email : null,
            ':h' => password_hash($password, PASSWORD_DEFAULT),
            ':cc' => $countryCode,
        ]);

        $newId = (int) $pdo->lastInsertId();
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        Session::set('auth_user_id', $newId);
        self::$loadedCurrent = false;

        return ['ok' => true, 'user_id' => $newId];
    }

    public static function logout(): void
    {
        Session::forget('auth_user_id');
        Session::forget('dll_local_virtual');
        if (is_local_host()) {
            Session::set('dll_local_logged_out', true);
        }
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$currentUser = null;
        self::$loadedCurrent = true;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string}
     */
    public static function updateAccount(int $userId, array $input): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $countries = self::countries();
        $displayName = trim((string) ($input['display_name'] ?? ''));
        $displayName = $displayName !== '' ? mb_substr($displayName, 0, 60, 'UTF-8') : null;

        $countryRaw = strtoupper(trim((string) ($input['country_code'] ?? '')));
        $countryCode = ($countryRaw !== '' && isset($countries[$countryRaw])) ? $countryRaw : null;

        $bio = trim((string) ($input['bio'] ?? ''));
        $bio = $bio !== '' ? mb_substr($bio, 0, 600, 'UTF-8') : null;

        $avatarRaw = trim((string) ($input['avatar_url'] ?? ''));
        $avatarUrl = null;
        if ($avatarRaw !== '') {
            $schemes = (array) Config::get('hosting.avatars.allowed_schemes', ['https']);
            $maxLen = (int) Config::get('hosting.avatars.max_url_length', 512);
            $avatarUrl = Security::sanitizeExternalUrl($avatarRaw, $schemes, $maxLen);
            if ($avatarUrl === null) {
                return ['ok' => false, 'error' => __('account.invalid_avatar_url')];
            }
        }

        $yt = Security::sanitizeExternalUrl(isset($input['youtube_channel']) ? (string) $input['youtube_channel'] : null, ['https'], 255);
        $twitch = Security::sanitizeExternalUrl(isset($input['twitch_url']) ? (string) $input['twitch_url'] : null, ['https'], 255);
        $twitter = Security::sanitizeExternalUrl(isset($input['twitter_url']) ? (string) $input['twitter_url'] : null, ['https'], 255);
        $tgRaw = trim((string) ($input['telegram_channel'] ?? ''));
        if ($tgRaw !== '' && str_starts_with($tgRaw, '@')) {
            $tgRaw = 'https://t.me/' . ltrim($tgRaw, '@');
        } elseif ($tgRaw !== '' && !str_contains($tgRaw, '://') && preg_match('/^[a-zA-Z0-9_]{3,64}$/', $tgRaw) === 1) {
            $tgRaw = 'https://t.me/' . $tgRaw;
        }
        $telegramChannel = Security::sanitizeExternalUrl($tgRaw !== '' ? $tgRaw : null, ['https'], 255);
        $gdUser = trim((string) ($input['gd_username'] ?? ''));
        $gdUser = $gdUser !== '' ? mb_substr($gdUser, 0, 60, 'UTF-8') : null;
        $discordDm = !empty($input['discord_dm_enabled']) ? 1 : 0;

        // Expansion fields (2.5 showcase, 2.7 subdivision, 3.5 notification prefs)
        $subdivision = strtoupper(trim((string) ($input['subdivision_code'] ?? '')));
        $subsForCountry = $countryCode ? (self::subdivisions()[$countryCode] ?? []) : [];
        $subdivisionCode = ($subdivision !== '' && isset($subsForCountry[$subdivision])) ? $subdivision : null;

        $pinnedRaw = preg_replace('/[^0-9,]/', '', (string) ($input['pinned_demon_ids'] ?? '')) ?? '';
        $pinnedArr = array_slice(array_unique(array_filter(array_map('intval', explode(',', $pinnedRaw)), static fn (int $v): bool => $v > 0)), 0, 5);
        $pinnedStr = $pinnedArr !== [] ? implode(',', $pinnedArr) : null;
        $featuredVideo = Security::sanitizeExternalUrl(isset($input['featured_video_url']) ? (string) $input['featured_video_url'] : null, ['https'], 255);

        $prefsJson = null;
        if (isset($input['prefs_submitted'])) {
            $cats = ['records', 'clans', 'achievements', 'system'];
            $prefs = ['in_app' => [], 'discord' => [], 'telegram' => []];
            foreach (['in_app', 'discord', 'telegram'] as $ch) {
                foreach ($cats as $cat) {
                    $prefs[$ch][$cat] = !empty($input["pref_{$ch}_{$cat}"]);
                }
            }
            $prefsJson = json_encode($prefs, JSON_UNESCAPED_UNICODE);
        }

        $stmt = $pdo->prepare(
            'UPDATE users
             SET display_name = :dn,
                 country_code = :cc,
                 bio = :bio,
                 avatar_url = :avatar,
                 youtube_channel = :yt,
                 twitch_url = :tw,
                 twitter_url = :x,
                 gd_username = :gd,
                 discord_dm_enabled = :dm
             WHERE id = :id'
        );
        $stmt->execute([
            ':dn' => $displayName, ':cc' => $countryCode, ':bio' => $bio,
            ':avatar' => $avatarUrl, ':yt' => $yt, ':tw' => $twitch,
            ':x' => $twitter, ':gd' => $gdUser, ':dm' => $discordDm, ':id' => $userId,
        ]);

        // Best-effort update of migration 006/008 columns
        try {
            $extraSql = 'UPDATE users SET subdivision_code = :sub, pinned_demon_ids = :pin, featured_video_url = :fv';
            $extraParams = [':sub' => $subdivisionCode, ':pin' => $pinnedStr, ':fv' => $featuredVideo, ':id' => $userId];
            if ($prefsJson !== null) {
                $extraSql .= ', notification_prefs = :np';
                $extraParams[':np'] = $prefsJson;
            }
            $pdo->prepare($extraSql . ' WHERE id = :id')->execute($extraParams);
        } catch (Throwable) {
        }
        try {
            $pdo->prepare('UPDATE users SET telegram_channel = :tg WHERE id = :id')
                ->execute([':tg' => $telegramChannel, ':id' => $userId]);
        } catch (Throwable) {
        }

        // Public contact links for ALL users (shown on player profile; staff toggle for /contacts)
        if (isset($input['staff_contacts_submitted'])) {
            $curRoleStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
            $curRoleStmt->execute([':id' => $userId]);
            $curRole = (string) ($curRoleStmt->fetchColumn() ?: 'player');

            $cTgRaw = trim((string) ($input['contact_telegram'] ?? ''));
            if ($cTgRaw !== '' && str_starts_with($cTgRaw, '@')) {
                $cTgRaw = 'https://t.me/' . ltrim($cTgRaw, '@');
            } elseif ($cTgRaw !== '' && !str_contains($cTgRaw, '://') && preg_match('/^[a-zA-Z0-9_]{3,64}$/', $cTgRaw) === 1) {
                $cTgRaw = 'https://t.me/' . $cTgRaw;
            }
            $cTg = Security::sanitizeExternalUrl($cTgRaw !== '' ? $cTgRaw : null, ['https'], 120);

            $cVkRaw = trim((string) ($input['contact_vk'] ?? ''));
            if ($cVkRaw !== '' && !str_contains($cVkRaw, '://')) {
                $cVkRaw = 'https://vk.com/' . ltrim($cVkRaw, '@/');
            }
            $cVk = Security::sanitizeExternalUrl($cVkRaw !== '' ? $cVkRaw : null, ['https'], 160);

            $cDc = trim((string) ($input['contact_discord'] ?? ''));
            $cDc = $cDc !== '' ? mb_substr($cDc, 0, 100, 'UTF-8') : null;

            $showContacts = self::isStaff(['role' => $curRole]) ? (!empty($input['show_in_contacts']) ? 1 : 0) : 0;

            try {
                $pdo->prepare(
                    'UPDATE users
                     SET contact_telegram = :ctg,
                         contact_discord = :cdc,
                         contact_vk = :cvk,
                         contact_role_label = NULL,
                         show_in_contacts = :sc
                     WHERE id = :id'
                )->execute([
                    ':ctg' => $cTg,
                    ':cdc' => $cDc,
                    ':cvk' => $cVk,
                    ':sc' => $showContacts,
                    ':id' => $userId,
                ]);
            } catch (Throwable) {
            }
        }

        self::$loadedCurrent = false;
        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => __('auth.password_too_short')];
        }
        if ($newPassword !== $confirmPassword) {
            return ['ok' => false, 'error' => __('auth.passwords_mismatch')];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $hash = (string) ($stmt->fetchColumn() ?: '');
        if ($hash === '' || !password_verify($currentPassword, $hash)) {
            return ['ok' => false, 'error' => __('account.wrong_current_password')];
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $upd->execute([
            ':h' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id' => $userId,
        ]);
        return ['ok' => true];
    }

    /**
     * Set or clear active displayed achievement badge (must be owned by user).
     *
     * @return array{ok: bool, error?: string}
     */
    public static function setActiveAchievement(int $userId, ?int $achievementId): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        if ($achievementId !== null && $achievementId > 0) {
            $check = $pdo->prepare(
                'SELECT 1 FROM user_achievements WHERE user_id = :u AND achievement_id = :a LIMIT 1'
            );
            $check->execute([':u' => $userId, ':a' => $achievementId]);
            if (!$check->fetchColumn()) {
                return ['ok' => false, 'error' => __('profile.achievement_not_owned')];
            }
        } else {
            $achievementId = null;
        }

        $upd = $pdo->prepare('UPDATE users SET active_achievement_id = :a WHERE id = :u');
        $upd->execute([':a' => $achievementId, ':u' => $userId]);
        self::$loadedCurrent = false;

        return ['ok' => true];
    }

    /**
     * @return array<string, string>
     */
    public static function countries(): array
    {
        if (self::$countriesCache !== null) {
            return self::$countriesCache;
        }
        $path = Config::rootPath('config/countries.php');
        if (is_file($path)) {
            $data = require $path;
            if (is_array($data)) {
                self::$countriesCache = $data;
                return self::$countriesCache;
            }
        }
        self::$countriesCache = [];
        return [];
    }

    public static function countryName(?string $code): string
    {
        if ($code === null || trim($code) === '') {
            return '';
        }
        $upper = strtoupper(trim($code));
        $list = self::countries();
        return $list[$upper] ?? $upper;
    }

    /**
     * Convert ISO 3166-1 alpha-2 country code into a Unicode flag emoji (zero image overhead).
     */
    public static function flagEmoji(?string $code): string
    {
        if ($code === null) {
            return '';
        }
        $upper = strtoupper(trim($code));
        if (preg_match('/^[A-Z]{2}$/', $upper) !== 1) {
            return '';
        }
        return mb_chr(0x1F1E6 + ord($upper[0]) - 65, 'UTF-8')
            . mb_chr(0x1F1E6 + ord($upper[1]) - 65, 'UTF-8');
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function displayName(array $user): string
    {
        $dn = trim((string) ($user['display_name'] ?? ''));
        return $dn !== '' ? $dn : (string) ($user['username'] ?? 'Player');
    }

    public static function safeNextPath(?string $raw): string
    {
        if ($raw === null) {
            return Config::url('');
        }
        $trimmed = trim($raw);
        if ($trimmed === '' || !str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return Config::url('');
        }
        return $trimmed;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function subdivisions(): array
    {
        static $cache = null;
        if (is_array($cache)) return $cache;
        $path = Config::rootPath('config/subdivisions.php');
        $data = is_file($path) ? require $path : [];
        $cache = is_array($data) ? $data : [];
        return $cache;
    }

    public static function subdivisionName(?string $countryCode, ?string $subCode): string
    {
        if (!$countryCode || !$subCode) return '';
        $subs = self::subdivisions();
        return $subs[strtoupper($countryCode)][strtoupper($subCode)] ?? '';
    }

    /**
     * 3.2 Discord OAuth2 1-click Login or Account Link.
     *
     * @param array<string, mixed> $discordProfile
     * @return array{ok: bool, user_id?: int, error?: string}
     */
    public static function loginOrLinkDiscord(array $discordProfile, ?int $currentUserId = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $dId = trim((string) ($discordProfile['id'] ?? ''));
        $dUser = trim((string) ($discordProfile['username'] ?? 'DiscordUser'));
        $dAvatar = isset($discordProfile['avatar']) ? (string) $discordProfile['avatar'] : null;
        if ($dId === '') return ['ok' => false, 'error' => 'Invalid Discord profile.'];

        // If logged in, link to current user
        if ($currentUserId !== null && $currentUserId > 0) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE discord_user_id = :d AND id <> :u LIMIT 1');
            $dup->execute([':d' => $dId, ':u' => $currentUserId]);
            if ($dup->fetchColumn()) {
                return ['ok' => false, 'error' => __('social.discord_already_linked')];
            }
            $pdo->prepare(
                'UPDATE users SET discord_user_id = :d, discord_username = :un, discord_avatar_hash = :av, discord_verified_at = NOW() WHERE id = :u'
            )->execute([':d' => $dId, ':un' => mb_substr($dUser, 0, 64, 'UTF-8'), ':av' => $dAvatar, ':u' => $currentUserId]);
            self::$loadedCurrent = false;
            return ['ok' => true, 'user_id' => $currentUserId];
        }

        // Guest login: find existing account by discord_user_id or auto-provision
        $stmt = $pdo->prepare('SELECT id, is_banned FROM users WHERE discord_user_id = :d LIMIT 1');
        $stmt->execute([':d' => $dId]);
        $row = $stmt->fetch();
        if (is_array($row)) {
            if (!empty($row['is_banned'])) return ['ok' => false, 'error' => __('auth.account_banned')];
            $uid = (int) $row['id'];
            $pdo->prepare('UPDATE users SET discord_username = :un, discord_avatar_hash = :av WHERE id = :u')
                ->execute([':un' => mb_substr($dUser, 0, 64, 'UTF-8'), ':av' => $dAvatar, ':u' => $uid]);
        } else {
            $baseName = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $dUser) ?: 'player';
            $uname = substr($baseName, 0, 22) . '_' . substr($dId, -4);
            $pdo->prepare(
                'INSERT INTO users (username, display_name, password_hash, role, discord_user_id, discord_username, discord_avatar_hash, discord_verified_at)
                 VALUES (:u, :dn, :ph, "player", :d, :dun, :av, NOW())'
            )->execute([
                ':u' => $uname, ':dn' => mb_substr($dUser, 0, 60, 'UTF-8'),
                ':ph' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                ':d' => $dId, ':dun' => mb_substr($dUser, 0, 64, 'UTF-8'), ':av' => $dAvatar,
            ]);
            $uid = (int) $pdo->lastInsertId();
        }

        Session::set('auth_user_id', $uid);
        self::$loadedCurrent = false;
        return ['ok' => true, 'user_id' => $uid];
    }

    /**
     * 4.4 Create a 1-time password reset token (delivers via Discord DM / Telegram or returns admin link).
     *
     * @return array{ok: bool, token?: string, channel?: string, error?: string}
     */
    public static function createPasswordReset(string $identifier, bool $adminMode = false): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $ident = trim($identifier);
        $s = $pdo->prepare('SELECT id, username, discord_user_id, telegram_chat_id FROM users WHERE username = :i1 OR email = :i2 LIMIT 1');
        $s->execute([':i1' => $ident, ':i2' => $ident]);
        $u = $s->fetch();
        if (!is_array($u)) return ['ok' => false, 'error' => __('clans.user_not_found')];

        $uid = (int) $u['id'];
        $token = bin2hex(random_bytes(20));
        $hash = hash('sha256', $token);
        $exp = date('Y-m-d H:i:s', time() + 1800);
        $resetUrl = Config::publicUrl('reset-password?token=' . $token);

        $channel = 'admin_link';
        if (!$adminMode) {
            if (!empty($u['discord_user_id']) && trim((string) Config::get('discord.bot_token', '')) !== '') {
                $channel = 'discord';
                NotificationService::sendRawDiscordDm(
                    (string) Config::get('discord.bot_token', ''),
                    (string) $u['discord_user_id'],
                    "Password reset link (valid 30 min): {$resetUrl}"
                );
            } elseif (!empty($u['telegram_chat_id']) && trim((string) Config::get('telegram.bot_token', '')) !== '') {
                $channel = 'telegram';
                NotificationService::sendRawTelegram(
                    (string) $u['telegram_chat_id'],
                    "Password reset link (valid 30 min): {$resetUrl}"
                );
            } else {
                return ['ok' => false, 'error' => __('auth.reset_no_channel')];
            }
        }

        $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, channel, expires_at) VALUES (:u, :h, :ch, :exp)')
            ->execute([':u' => $uid, ':h' => $hash, ':ch' => $channel, ':exp' => $exp]);

        return ['ok' => true, 'token' => $token, 'channel' => $channel];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function consumePasswordReset(string $token, string $newPassword, string $confirm): array
    {
        if (strlen($newPassword) < 8) return ['ok' => false, 'error' => __('auth.password_too_short')];
        if ($newPassword !== $confirm) return ['ok' => false, 'error' => __('auth.passwords_mismatch')];
        $pdo = Database::tryConnection();
        if ($pdo === null) return ['ok' => false, 'error' => __('auth.db_unavailable')];

        $hash = hash('sha256', trim($token));
        $s = $pdo->prepare('SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token_hash = :h LIMIT 1');
        $s->execute([':h' => $hash]);
        $row = $s->fetch();
        if (!is_array($row) || !empty($row['used_at']) || strtotime((string) $row['expires_at']) < time()) {
            return ['ok' => false, 'error' => __('auth.reset_token_invalid')];
        }

        $pdo->prepare('UPDATE users SET password_hash = :ph, failed_login_attempts = 0, login_locked_until = NULL WHERE id = :u')
            ->execute([':ph' => password_hash($newPassword, PASSWORD_DEFAULT), ':u' => (int) $row['user_id']]);
        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id')->execute([':id' => (int) $row['id']]);
        return ['ok' => true];
    }
}
