<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use Throwable;

/**
 * In-App Notifications + Discord DM Delivery & Discord Account Linking Service.
 * Uses short cURL/stream timeouts so Discord API calls never stall InfinityFree requests.
 */
final class NotificationService
{
    /**
     * Create an In-App notification and optionally deliver a Discord DM if linked & enabled.
     *
     * @param array<string, mixed> $payload
     */
    public static function notify(
        int $userId,
        string $type,
        string $title,
        string $body = '',
        ?string $linkUrl = null,
        array $payload = [],
        bool $sendDiscordDm = true
    ): ?int {
        $pdo = Database::tryConnection();
        if ($pdo === null || $userId <= 0) {
            return null;
        }

        try {
            $prefs = self::userNotificationPrefs($pdo, $userId);
            $cat = self::categoryForType($type);
            if (!empty($prefs['in_app']) && ($prefs['in_app'][$cat] ?? true) === false) {
                // User muted in-app for this category; still respect external channels if enabled
                $notifId = 0;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO notifications (user_id, type, title, body, link_url, payload_json)
                     VALUES (:uid, :type, :title, :body, :link, :payload)'
                );
                $stmt->execute([
                    ':uid' => $userId,
                    ':type' => mb_substr($type, 0, 48, 'UTF-8'),
                    ':title' => mb_substr($title, 0, 160, 'UTF-8'),
                    ':body' => $body !== '' ? $body : null,
                    ':link' => $linkUrl !== null && $linkUrl !== '' ? mb_substr($linkUrl, 0, 255, 'UTF-8') : null,
                    ':payload' => $payload !== [] ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                ]);
                $notifId = (int) $pdo->lastInsertId();
            }

            if ($sendDiscordDm && Config::featureEnabled('discord_dm_enabled') && (($prefs['discord'][$cat] ?? true) !== false)) {
                self::tryDeliverDiscordDm($pdo, $notifId, $userId, $title, $body, $linkUrl);
            }

            if (($prefs['telegram'][$cat] ?? true) !== false) {
                self::tryDeliverTelegram($pdo, $userId, $title, $body, $linkUrl);
            }

            return $notifId > 0 ? $notifId : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function unreadCount(int $userId): int
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $userId <= 0) {
            return 0;
        }
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND is_read = 0');
            $stmt->execute([':u' => $userId]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array{items: list<array<string, mixed>>, unread_count: int, total: int, has_more: bool}
     */
    public static function listForUser(int $userId, bool $unreadOnly = false, int $page = 1, int $perPage = 20): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || $userId <= 0) {
            return ['items' => [], 'unread_count' => 0, 'total' => 0, 'has_more' => false];
        }

        $page = max(1, $page);
        $limit = max(1, min(50, $perPage));
        $offset = ($page - 1) * $limit;
        $where = $unreadOnly ? 'user_id = :u AND is_read = 0' : 'user_id = :u';

        try {
            $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE {$where}");
            $cntStmt->execute([':u' => $userId]);
            $total = (int) $cntStmt->fetchColumn();

            $stmt = $pdo->prepare(
                "SELECT id, type, title, body, link_url, is_read, discord_dm_sent, created_at
                 FROM notifications
                 WHERE {$where}
                 ORDER BY is_read ASC, created_at DESC, id DESC
                 LIMIT :lim OFFSET :off"
            );
            $stmt->bindValue(':u', $userId, \PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
            $stmt->execute();

            $items = $stmt->fetchAll();
            return [
                'items' => $items,
                'unread_count' => self::unreadCount($userId),
                'total' => $total,
                'has_more' => ($offset + count($items)) < $total,
            ];
        } catch (Throwable) {
            return ['items' => [], 'unread_count' => 0, 'total' => 0, 'has_more' => false];
        }
    }

    public static function markRead(int $userId, int $notificationId): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return false;
        }
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = :id AND user_id = :u'
        );
        return $stmt->execute([':id' => $notificationId, ':u' => $userId]);
    }

    public static function markAllRead(int $userId): int
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return 0;
        }
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = :u AND is_read = 0'
        );
        $stmt->execute([':u' => $userId]);
        return $stmt->rowCount();
    }

    /**
     * Initiate Discord account linking by sending a 6-digit verification code via Bot DM.
     *
     * @return array{ok: bool, error?: string}
     */
    public static function requestDiscordLink(int $userId, string $discordUserId): array
    {
        $cleanDiscordId = preg_replace('/[^0-9]/', '', trim($discordUserId)) ?? '';
        if (strlen($cleanDiscordId) < 16 || strlen($cleanDiscordId) > 22) {
            return ['ok' => false, 'error' => __('social.discord_invalid_id')];
        }

        $botToken = trim((string) Config::get('discord.bot_token', ''));
        if ($botToken === '') {
            return ['ok' => false, 'error' => __('social.discord_bot_not_configured')];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        // Ensure Discord ID is not already linked to another user
        $dup = $pdo->prepare('SELECT id FROM users WHERE discord_user_id = :did AND id <> :uid LIMIT 1');
        $dup->execute([':did' => $cleanDiscordId, ':uid' => $userId]);
        if ($dup->fetchColumn()) {
            return ['ok' => false, 'error' => __('social.discord_already_linked')];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $listName = (string) Config::get('list.name', 'True DemonList');
        $dmResult = self::sendRawDiscordDm(
            $botToken,
            $cleanDiscordId,
            sprintf("**%s** — Verification code to link your Discord account: `%s` (expires in 15 minutes).", $listName, $code)
        );

        if (!$dmResult['ok']) {
            return ['ok' => false, 'error' => __('social.discord_dm_failed')];
        }

        $upd = $pdo->prepare(
            'UPDATE users
             SET discord_link_pending_user_id = :did,
                 discord_link_code_hash = :hash,
                 discord_link_code_expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE),
                 discord_link_requested_at = NOW()
             WHERE id = :uid'
        );
        $upd->execute([
            ':did' => $cleanDiscordId,
            ':hash' => password_hash($code, PASSWORD_DEFAULT),
            ':uid' => $userId,
        ]);

        return ['ok' => true];
    }

    /**
     * Confirm 6-digit Discord verification code and save discord_user_id + avatar hash.
     *
     * @return array{ok: bool, error?: string}
     */
    public static function confirmDiscordLink(int $userId, string $code): array
    {
        $cleanCode = preg_replace('/[^0-9]/', '', trim($code)) ?? '';
        if (strlen($cleanCode) !== 6) {
            return ['ok' => false, 'error' => __('social.discord_invalid_code')];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => __('auth.db_unavailable')];
        }

        $stmt = $pdo->prepare(
            'SELECT discord_link_pending_user_id, discord_link_code_hash, discord_link_code_expires_at
             FROM users WHERE id = :uid LIMIT 1'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        if (!is_array($row) || empty($row['discord_link_pending_user_id']) || empty($row['discord_link_code_hash'])) {
            return ['ok' => false, 'error' => __('social.discord_no_pending')];
        }

        $expiresTs = strtotime((string) ($row['discord_link_code_expires_at'] ?? ''));
        if ($expiresTs === false || $expiresTs < time()) {
            return ['ok' => false, 'error' => __('social.discord_code_expired')];
        }

        if (!password_verify($cleanCode, (string) $row['discord_link_code_hash'])) {
            return ['ok' => false, 'error' => __('social.discord_invalid_code')];
        }

        $discordId = (string) $row['discord_link_pending_user_id'];
        $discordUser = self::fetchDiscordUser((string) Config::get('discord.bot_token', ''), $discordId);

        $upd = $pdo->prepare(
            'UPDATE users
             SET discord_user_id = :did,
                 discord_username = :uname,
                 discord_avatar_hash = :ahash,
                 discord_link_pending_user_id = NULL,
                 discord_link_code_hash = NULL,
                 discord_link_code_expires_at = NULL
             WHERE id = :uid'
        );
        $upd->execute([
            ':did' => $discordId,
            ':uname' => $discordUser['username'] ?? null,
            ':ahash' => $discordUser['avatar'] ?? null,
            ':uid' => $userId,
        ]);

        return ['ok' => true];
    }

    public static function unlinkDiscord(int $userId): void
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return;
        }
        $stmt = $pdo->prepare(
            'UPDATE users
             SET discord_user_id = NULL, discord_username = NULL, discord_avatar_hash = NULL,
                 discord_link_pending_user_id = NULL, discord_link_code_hash = NULL, discord_link_code_expires_at = NULL
             WHERE id = :uid'
        );
        $stmt->execute([':uid' => $userId]);
    }

    /**
     * 3.3 Generate a 1-time Telegram link token (/start <token> in Telegram bot).
     */
    public static function generateTelegramToken(int $userId): ?string
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return null;
        try {
            $token = 'tg_' . bin2hex(random_bytes(8));
            $pdo->prepare('UPDATE users SET telegram_link_token = :t WHERE id = :u')->execute([':t' => $token, ':u' => $userId]);
            return $token;
        } catch (Throwable) {
            return null;
        }
    }

    public static function confirmTelegramStart(string $token, string $chatId, ?string $tgUsername = null): bool
    {
        $pdo = Database::tryConnection();
        if ($pdo === null || trim($token) === '' || trim($chatId) === '') return false;
        try {
            $upd = $pdo->prepare(
                'UPDATE users SET telegram_chat_id = :c, telegram_username = :un, telegram_link_token = NULL
                 WHERE telegram_link_token = :t'
            );
            $upd->execute([
                ':c' => mb_substr(trim($chatId), 0, 32, 'UTF-8'),
                ':un' => $tgUsername ? mb_substr(trim($tgUsername), 0, 64, 'UTF-8') : null,
                ':t' => trim($token),
            ]);
            return $upd->rowCount() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    public static function unlinkTelegram(int $userId): void
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) return;
        try {
            $pdo->prepare('UPDATE users SET telegram_chat_id = NULL, telegram_username = NULL, telegram_link_token = NULL WHERE id = :u')
                ->execute([':u' => $userId]);
        } catch (Throwable) {
        }
    }

    /**
     * Generate a 15-minute 1-time Discord bot link token (`/link dc_...` in Discord bot).
     * Stored in storage/cache/bot_auth/ (no extra DB migration needed).
     */
    public static function generateDiscordBotToken(int $userId): ?string
    {
        if ($userId <= 0) return null;
        $token = 'dc_' . bin2hex(random_bytes(8));
        $expires = time() + 900;
        if (!self::botAuthWrite('dclink_' . $token, ['user_id' => $userId, 'token' => $token], $expires)) {
            return null;
        }
        self::botAuthWrite('dclink_user_' . $userId, ['token' => $token], $expires);
        return $token;
    }

    public static function activeDiscordBotToken(int $userId): ?string
    {
        if ($userId <= 0) return null;
        $rec = self::botAuthRead('dclink_user_' . $userId);
        return is_array($rec) && !empty($rec['token']) ? (string) $rec['token'] : null;
    }

    /**
     * Confirm `/link dc_...` from the Discord bot and bind discord_user_id to the user account.
     *
     * @return array{ok: bool, error?: string, username?: string}
     */
    public static function confirmDiscordBotLink(string $token, string $discordUserId, ?string $discordUsername = null, ?string $discordAvatarHash = null): array
    {
        $cleanTok = trim($token);
        $cleanDid = preg_replace('/[^0-9]/', '', trim($discordUserId)) ?? '';
        if ($cleanTok === '' || strlen($cleanDid) < 15 || strlen($cleanDid) > 24) {
            return ['ok' => false, 'error' => 'Invalid token or Discord user ID.'];
        }
        $rec = self::botAuthRead('dclink_' . $cleanTok);
        if (!is_array($rec) || empty($rec['user_id'])) {
            return ['ok' => false, 'error' => 'Invalid or expired link token.'];
        }
        $uid = (int) $rec['user_id'];
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => 'Database unavailable.'];
        }
        try {
            $dup = $pdo->prepare('SELECT id FROM users WHERE discord_user_id = :did AND id <> :uid LIMIT 1');
            $dup->execute([':did' => $cleanDid, ':uid' => $uid]);
            if ($dup->fetchColumn()) {
                return ['ok' => false, 'error' => 'This Discord account is already linked to another site user.'];
            }
            $pdo->prepare(
                'UPDATE users SET discord_user_id = :did, discord_username = :un, discord_avatar_hash = :ah WHERE id = :uid'
            )->execute([
                ':did' => $cleanDid,
                ':un' => $discordUsername !== null && trim($discordUsername) !== '' ? mb_substr(trim($discordUsername), 0, 64, 'UTF-8') : null,
                ':ah' => $discordAvatarHash !== null && trim($discordAvatarHash) !== '' ? mb_substr(trim($discordAvatarHash), 0, 128, 'UTF-8') : null,
                ':uid' => $uid,
            ]);
            self::botAuthDelete('dclink_' . $cleanTok);
            self::botAuthDelete('dclink_user_' . $uid);
            $uStmt = $pdo->prepare('SELECT username FROM users WHERE id = :uid LIMIT 1');
            $uStmt->execute([':uid' => $uid]);
            return ['ok' => true, 'username' => (string) ($uStmt->fetchColumn() ?: '')];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'Failed to save Discord link.'];
        }
    }

    /**
     * Issue a single-use 10-minute magic login token AND 6-digit login code for Telegram/Discord bot auth.
     *
     * @return array{token: string, code: string, login_url: string, expires_in: int}|null
     */
    public static function createBotLoginSession(int $userId, string $provider): ?array
    {
        if ($userId <= 0) return null;
        $token = bin2hex(random_bytes(24));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttl = 600;
        $expires = time() + $ttl;
        $payload = [
            'user_id' => $userId,
            'provider' => $provider,
            'token' => $token,
            'code' => $code,
        ];
        if (!self::botAuthWrite('login_tok_' . $token, $payload, $expires)) {
            return null;
        }
        self::botAuthWrite('login_code_' . $code, $payload, $expires);
        return [
            'token' => $token,
            'code' => $code,
            'login_url' => Config::publicUrl('auth/bot-login?token=' . rawurlencode($token)),
            'expires_in' => $ttl,
        ];
    }

    /**
     * Consume a single-use bot login magic token OR 6-digit code and return the user_id.
     */
    public static function consumeBotLogin(string $value, bool $isCode = false): ?int
    {
        $clean = $isCode ? (preg_replace('/[^0-9]/', '', trim($value)) ?? '') : trim($value);
        if ($clean === '' || ($isCode && strlen($clean) !== 6) || (!$isCode && strlen($clean) < 32)) {
            return null;
        }
        $key = ($isCode ? 'login_code_' : 'login_tok_') . $clean;
        $rec = self::botAuthRead($key);
        if (!is_array($rec) || empty($rec['user_id'])) {
            return null;
        }
        // Invalidate both token and code immediately (single-use)
        if (!empty($rec['token'])) self::botAuthDelete('login_tok_' . (string) $rec['token']);
        if (!empty($rec['code'])) self::botAuthDelete('login_code_' . (string) $rec['code']);
        return (int) $rec['user_id'];
    }

    private static function botAuthPath(string $key): string
    {
        return Config::rootPath('storage/cache/bot_auth') . '/' . hash('sha256', $key) . '.json';
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function botAuthWrite(string $key, array $data, int $expiresAt): bool
    {
        $dir = Config::rootPath('storage/cache/bot_auth');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        $json = json_encode(['expires_at' => $expiresAt, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) return false;
        $path = self::botAuthPath($key);
        $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $json, LOCK_EX) === false) return false;
        return @rename($tmp, $path);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function botAuthRead(string $key): ?array
    {
        $path = self::botAuthPath($key);
        if (!is_file($path)) return null;
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') return null;
        $dec = json_decode($raw, true);
        if (!is_array($dec) || empty($dec['expires_at']) || !is_array($dec['data'] ?? null)) {
            @unlink($path);
            return null;
        }
        if ((int) $dec['expires_at'] < time()) {
            @unlink($path);
            return null;
        }
        return $dec['data'];
    }

    private static function botAuthDelete(string $key): void
    {
        $path = self::botAuthPath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function sendRawTelegram(string $chatId, string $text): bool
    {
        $tgToken = trim((string) Config::get('telegram.bot_token', ''));
        if ($tgToken === '' || $chatId === '') return false;
        try {
            $payload = json_encode(['chat_id' => $chatId, 'text' => mb_substr($text, 0, 3800, 'UTF-8')], JSON_UNESCAPED_UNICODE);
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => (string) $payload,
                    'timeout' => 3,
                    'ignore_errors' => true,
                ],
            ]);
            $res = @file_get_contents("https://api.telegram.org/bot{$tgToken}/sendMessage", false, $ctx);
            return $res !== false;
        } catch (Throwable) {
            return false;
        }
    }

    private static function tryDeliverTelegram(\PDO $pdo, int $userId, string $title, string $body, ?string $linkUrl): void
    {
        if (trim((string) Config::get('telegram.bot_token', '')) === '') return;
        try {
            $s = $pdo->prepare('SELECT telegram_chat_id FROM users WHERE id = :u LIMIT 1');
            $s->execute([':u' => $userId]);
            $chatId = (string) ($s->fetchColumn() ?: '');
            if ($chatId === '') return;
            $listName = (string) Config::get('list.name', 'True DemonList');
            $lines = ["[{$listName}] {$title}"];
            if ($body !== '') $lines[] = $body;
            if ($linkUrl) $lines[] = str_starts_with($linkUrl, 'http') ? $linkUrl : Config::publicUrl($linkUrl);
            self::sendRawTelegram($chatId, implode("\n", $lines));
        } catch (Throwable) {
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function userNotificationPrefs(\PDO $pdo, int $userId): array
    {
        try {
            $s = $pdo->prepare('SELECT notification_prefs FROM users WHERE id = :u LIMIT 1');
            $s->execute([':u' => $userId]);
            $raw = $s->fetchColumn();
            if (is_string($raw) && $raw !== '') {
                $dec = json_decode($raw, true);
                if (is_array($dec)) return $dec;
            }
        } catch (Throwable) {
        }
        return [];
    }

    private static function categoryForType(string $type): string
    {
        if (str_contains($type, 'record')) return 'records';
        if (str_contains($type, 'clan')) return 'clans';
        if (str_contains($type, 'achiev')) return 'achievements';
        return 'system';
    }

    private static function tryDeliverDiscordDm(
        \PDO $pdo,
        int $notifId,
        int $userId,
        string $title,
        string $body,
        ?string $linkUrl
    ): void {
        $botToken = trim((string) Config::get('discord.bot_token', ''));
        if ($botToken === '') {
            return;
        }

        $uStmt = $pdo->prepare('SELECT discord_user_id, discord_dm_enabled FROM users WHERE id = :u LIMIT 1');
        $uStmt->execute([':u' => $userId]);
        $user = $uStmt->fetch();
        if (!is_array($user) || empty($user['discord_user_id']) || empty($user['discord_dm_enabled'])) {
            return;
        }

        $listName = (string) Config::get('list.name', 'True DemonList');
        $lines = ['**[' . $listName . '] ' . $title . '**'];
        if ($body !== '') {
            $lines[] = $body;
        }
        if ($linkUrl !== null && $linkUrl !== '') {
            $fullLink = str_starts_with($linkUrl, 'http') ? $linkUrl : Config::publicUrl($linkUrl);
            $lines[] = $fullLink;
        }

        $res = self::sendRawDiscordDm($botToken, (string) $user['discord_user_id'], implode("\n", $lines));

        $upd = $pdo->prepare(
            'UPDATE notifications
             SET discord_dm_sent = :sent, discord_dm_error = :err, discord_dm_sent_at = :sent_at
             WHERE id = :id'
        );
        $upd->execute([
            ':sent' => $res['ok'] ? 1 : 0,
            ':err' => $res['ok'] ? null : mb_substr((string) ($res['error'] ?? 'Unknown error'), 0, 255, 'UTF-8'),
            ':sent_at' => $res['ok'] ? date('Y-m-d H:i:s') : null,
            ':id' => $notifId,
        ]);
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function sendRawDiscordDm(string $botToken, string $discordUserId, string $content): array
    {
        if ($botToken === '' || $discordUserId === '') {
            return ['ok' => false, 'error' => 'Missing Discord token or user ID.'];
        }

        $baseUrl = rtrim((string) Config::get('discord.bot_api_base_url', 'https://discord.com/api/v10'), '/');

        $chRes = self::discordHttpRequest('POST', $baseUrl . '/users/@me/channels', $botToken, [
            'recipient_id' => $discordUserId,
        ]);
        if (!$chRes['ok'] || empty($chRes['data']['id'])) {
            return ['ok' => false, 'error' => $chRes['error'] ?? 'Could not open DM channel.'];
        }

        $dmChannelId = (string) $chRes['data']['id'];
        $msgRes = self::discordHttpRequest('POST', $baseUrl . '/channels/' . rawurlencode($dmChannelId) . '/messages', $botToken, [
            'content' => mb_substr($content, 0, 1900, 'UTF-8'),
        ]);

        return $msgRes['ok']
            ? ['ok' => true]
            : ['ok' => false, 'error' => $msgRes['error'] ?? 'Could not send DM message.'];
    }

    /**
     * @return array{username?: string, avatar?: string|null}
     */
    private static function fetchDiscordUser(string $botToken, string $discordUserId): array
    {
        if ($botToken === '') {
            return [];
        }
        $baseUrl = rtrim((string) Config::get('discord.bot_api_base_url', 'https://discord.com/api/v10'), '/');
        $res = self::discordHttpRequest('GET', $baseUrl . '/users/' . rawurlencode($discordUserId), $botToken);
        if (!$res['ok'] || !is_array($res['data'])) {
            return [];
        }
        return [
            'username' => isset($res['data']['username']) ? (string) $res['data']['username'] : '',
            'avatar' => isset($res['data']['avatar']) ? (string) $res['data']['avatar'] : null,
        ];
    }

    /**
     * Lightweight Discord REST call with strict 4s timeout (InfinityFree-safe).
     *
     * @param array<string, mixed>|null $jsonBody
     * @return array{ok: bool, status: int, data?: array<string, mixed>, error?: string}
     */
    private static function discordHttpRequest(string $method, string $url, string $botToken, ?array $jsonBody = null): array
    {
        $headers = [
            'Authorization: Bot ' . $botToken,
            'Content-Type: application/json',
            'User-Agent: TrueDemonList/3.0',
        ];
        $encoded = $jsonBody !== null ? json_encode($jsonBody, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['ok' => false, 'status' => 0, 'error' => 'cURL init failed'];
            }
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 4,
            ]);
            if ($encoded !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $encoded);
            }
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if (!is_string($raw)) {
                return ['ok' => false, 'status' => $code, 'error' => $err !== '' ? $err : 'Request failed'];
            }
            $decoded = json_decode($raw, true);
            return [
                'ok' => $code >= 200 && $code < 300,
                'status' => $code,
                'data' => is_array($decoded) ? $decoded : [],
                'error' => ($code >= 200 && $code < 300) ? '' : (string) ($decoded['message'] ?? ('HTTP ' . $code)),
            ];
        }

        // Stream context fallback when cURL extension is unavailable
        $opts = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $encoded ?? '',
                'timeout' => 4,
                'ignore_errors' => true,
            ],
        ];
        $raw = @file_get_contents($url, false, stream_context_create($opts));
        if (!is_string($raw)) {
            return ['ok' => false, 'status' => 0, 'error' => 'Stream request failed'];
        }
        $decoded = json_decode($raw, true);
        $statusLine = $http_response_header[0] ?? '';
        $code = preg_match('/\s(\d{3})\s/', $statusLine, $m) === 1 ? (int) $m[1] : 0;

        return [
            'ok' => $code >= 200 && $code < 300,
            'status' => $code,
            'data' => is_array($decoded) ? $decoded : [],
            'error' => ($code >= 200 && $code < 300) ? '' : (string) ($decoded['message'] ?? ('HTTP ' . $code)),
        ];
    }
}
