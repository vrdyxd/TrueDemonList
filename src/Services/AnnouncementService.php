<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use Throwable;

/**
 * Automatic Telegram Channel + Discord Webhook Broadcaster (Item 11).
 *
 * Works DIRECTLY from PHP on ANY hosting (no separate Telegram bot server required!):
 *   - Uses Telegram Bot API HTTPS (`sendPhoto` / `sendMessage`) with `telegram_bot_token` & `telegram_channel_id`
 *   - Uses Discord Webhook (TEXT ONLY — no image attachments)
 *   - Main List (#1-#75) & Extended List (#76-#150): posts IMMEDIATELY (3-card site-style PNG in Telegram, text-only in Discord)
 *   - Advanced (#151-#300) & Unbounded (#301+): queued as text-only daily digest (batched into 1 post/day)
 *   - Always ends with linked "Check it out!"
 */
final class AnnouncementService
{
    public static function tierOf(int $rank): string
    {
        if ($rank <= 75) return 'main';
        if ($rank <= 150) return 'extended';
        if ($rank <= 300) return 'advanced';
        return 'unbounded';
    }

    public static function tierLabel(string $tier): string
    {
        return match ($tier) {
            'main' => 'Main List',
            'extended' => 'Extended List',
            'advanced' => 'Advanced List',
            default => 'Unbounded List',
        };
    }

    /**
     * Triggered when a new level is placed on the list.
     */
    public static function onLevelPlaced(\PDO $pdo, int $position, string $name, int $requirement): void
    {
        if (!(bool) Config::get('list.autopost.enabled', true)) {
            return;
        }
        $tier = self::tierOf($position);
        $above = self::levelNameAt($pdo, $position - 1);
        $below = self::levelNameAt($pdo, $position + 1);
        $posClause = self::neighborClause($above, $below);
        $pctStr = $position <= 300 ? ", with a list percent of {$requirement}%" : '';

        $pushClause = '';
        if ($tier === 'main') {
            $pMain = self::levelNameAt($pdo, 76);
            $pExt = self::levelNameAt($pdo, 151);
            if ($pMain !== null && $pExt !== null) {
                $pushClause = " This change pushes {$pMain} out of the Main List and {$pExt} out of the Extended List.";
            } elseif ($pMain !== null) {
                $pushClause = " This change pushes {$pMain} out of the Main List.";
            }
        } elseif ($tier === 'extended') {
            $pExt = self::levelNameAt($pdo, 151);
            $pAdv = self::levelNameAt($pdo, 301);
            if ($pExt !== null && $pAdv !== null) {
                $pushClause = " This change pushes {$pExt} out of the Extended List and {$pAdv} out of the Advanced List.";
            } elseif ($pExt !== null) {
                $pushClause = " This change pushes {$pExt} out of the Extended List.";
            }
        } elseif ($tier === 'advanced') {
            $pAdv = self::levelNameAt($pdo, 301);
            if ($pAdv !== null) {
                $pushClause = " This change pushes {$pAdv} out of the Advanced List.";
            }
        }

        $text = "{$name} has been placed at #{$position}{$posClause}{$pctStr}.{$pushClause}";
        $link = Config::publicUrl('demons/' . $position);

        self::dispatchOrQueue($pdo, $tier, 'added', $text, $link, $position);
    }

    /**
     * Triggered when an existing level is raised, lowered, or swapped (±1 rank).
     */
    public static function onLevelMoved(\PDO $pdo, int $oldPos, int $newPos, string $name): void
    {
        if (!(bool) Config::get('list.autopost.enabled', true) || $oldPos === $newPos) {
            return;
        }
        $oldTier = self::tierOf($oldPos);
        $newTier = self::tierOf($newPos);
        $link = Config::publicUrl('demons/' . $newPos);

        // Exact swap (±1 rank) template from шаблоны.txt
        if (abs($newPos - $oldPos) === 1) {
            $other = self::levelNameAt($pdo, $oldPos) ?? ('Level #' . $oldPos);
            $topName = $newPos < $oldPos ? $name : $other;
            $botName = $newPos < $oldPos ? $other : $name;
            $topRank = min($oldPos, $newPos);
            $botRank = max($oldPos, $newPos);
            $text = "{$topName} and {$botName} have been swapped, with {$topName} now above at #{$topRank} and {$botName} below at #{$botRank}.";
            $targetTier = self::tierOf($topRank);
            self::dispatchOrQueue($pdo, $targetTier, 'swapped', $text, $link, $newPos);
            return;
        }

        $above = self::levelNameAt($pdo, $newPos - 1);
        $below = self::levelNameAt($pdo, $newPos + 1);
        $posClause = self::neighborClause($above, $below);
        $pushClause = '';

        if ($newPos < $oldPos) {
            // Raised
            if ($oldTier === 'extended' && $newTier === 'main') {
                $pushed = self::levelNameAt($pdo, 76);
                if ($pushed !== null) {
                    $pushClause = " This change pushes {$pushed} into the Extended List.";
                }
            } elseif ($oldTier === 'advanced' && $newTier === 'extended') {
                $pushed = self::levelNameAt($pdo, 151);
                if ($pushed !== null) {
                    $pushClause = " This change pushes {$pushed} into the Advanced List.";
                }
            }
            $text = "{$name} has been raised from #{$oldPos} to #{$newPos}{$posClause}.{$pushClause}";
            $targetTier = ($newTier === 'main' || $oldTier === 'main')
                ? 'main'
                : (($newTier === 'extended' || $oldTier === 'extended') ? 'extended' : $newTier);
            self::dispatchOrQueue($pdo, $targetTier, 'raised', $text, $link, $newPos);
        } else {
            // Lowered
            if ($oldTier === 'main' && $newTier === 'extended') {
                $raised = self::levelNameAt($pdo, 75);
                if ($raised !== null) {
                    $pushClause = " This change raises {$raised} into the Main List.";
                }
            } elseif ($oldTier === 'extended' && $newTier === 'advanced') {
                $raised = self::levelNameAt($pdo, 150);
                if ($raised !== null) {
                    $pushClause = " This change raises {$raised} into the Extended List.";
                }
            }
            $text = "{$name} has been lowered from #{$oldPos} to #{$newPos}{$posClause}.{$pushClause}";
            $targetTier = ($oldTier === 'main' || $newTier === 'main')
                ? 'main'
                : (($oldTier === 'extended' || $newTier === 'extended') ? 'extended' : $newTier);
            self::dispatchOrQueue($pdo, $targetTier, 'lowered', $text, $link, $newPos);
        }
    }

    /**
     * Post immediately with 3-card PNG (Telegram) and text-only (Discord) for Main & Extended,
     * or queue text-only for daily batch on Advanced & Unbounded.
     */
    private static function dispatchOrQueue(\PDO $pdo, string $tier, string $action, string $body, string $link, int $centerRank): void
    {
        $batchAdvUnb = (bool) Config::get(
            'list.autopost.batch_advanced_unbounded',
            Config::get('list.autopost.batch_extended_advanced', true)
        );
        if ($batchAdvUnb && in_array($tier, ['advanced', 'unbounded'], true)) {
            try {
                $pdo->prepare(
                    'INSERT INTO daily_announcements (tier, action, message_text, link_url) VALUES (:t, :a, :m, :u)'
                )->execute([':t' => $tier, ':a' => $action, ':m' => $body, ':u' => $link]);
                return;
            } catch (Throwable) {
                // If migration 010 isn't applied yet, fall through and send text directly
            }
        }

        $pngPath = null;
        $allowImg = (bool) Config::get(
            'list.autopost.image_for_main_extended',
            Config::get('list.autopost.image_for_main_list', true)
        );
        if (in_array($tier, ['main', 'extended'], true) && $allowImg) {
            $cards = self::loadThreeCards($pdo, $centerRank);
            $pngPath = PlacementCardRenderer::renderThreeCardPng($cards, $centerRank);
        }

        $tgHtml = htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . "\n\n<a href=\"" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Check it out!</a>';
        $dsMd = $body . "\n\n[Check it out!](" . $link . ')';

        self::sendTelegram($tgHtml, $pngPath);
        // Discord Webhook posts text only (no photo attachment)
        self::sendDiscord($dsMd, null);

        if ($pngPath !== null && is_file($pngPath)) {
            @unlink($pngPath);
        }
    }

    /**
     * Publish all queued Advanced & Unbounded updates together as ONE clean daily text post (no image).
     *
     * @return array{ok: bool, count: int, message: string}
     */
    public static function flushDailyDigest(): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'count' => 0, 'message' => 'Database unavailable.'];
        }
        try {
            $rows = $pdo->query(
                'SELECT id, tier, action, message_text, link_url
                 FROM daily_announcements
                 WHERE posted_at IS NULL
                 ORDER BY id ASC
                 LIMIT 60'
            )->fetchAll();
        } catch (Throwable) {
            return ['ok' => false, 'count' => 0, 'message' => 'daily_announcements table not found (apply migration 010).'];
        }

        if ($rows === []) {
            return ['ok' => true, 'count' => 0, 'message' => 'No queued Advanced/Unbounded announcements to send.'];
        }

        $siteName = (string) Config::get('list.name', 'True DemonList');
        $dateStr = date('Y-m-d');
        $listLink = Config::publicUrl('changelog');

        $tgLines = ["<b>{$siteName} — Daily Advanced &amp; Unbounded Digest ({$dateStr})</b>", ''];
        $dsLines = ["**{$siteName} — Daily Advanced & Unbounded Digest ({$dateStr})**", ''];
        $ids = [];

        foreach ($rows as $r) {
            $ids[] = (int) $r['id'];
            $txt = (string) $r['message_text'];
            $url = (string) ($r['link_url'] ?: $listLink);
            $tgLines[] = '• ' . htmlspecialchars($txt, ENT_QUOTES, 'UTF-8')
                . ' <a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Check it out!</a>';
            $dsLines[] = '• ' . $txt . ' [Check it out!](' . $url . ')';
        }

        $tgLines[] = '';
        $tgLines[] = '<a href="' . htmlspecialchars($listLink, ENT_QUOTES, 'UTF-8') . '">Check it out!</a>';
        $dsLines[] = '';
        $dsLines[] = "[Check it out!]({$listLink})";

        self::sendTelegram(implode("\n", $tgLines), null);
        self::sendDiscord(implode("\n", $dsLines), null);

        $in = implode(',', $ids);
        $pdo->exec("UPDATE daily_announcements SET posted_at = NOW() WHERE id IN ({$in})");

        return ['ok' => true, 'count' => count($ids), 'message' => 'Published daily digest with ' . count($ids) . ' updates.'];
    }

    /**
     * Direct Telegram Bot API HTTPS call (works without any separate bot hosting!).
     */
    public static function sendTelegram(string $htmlText, ?string $pngPath = null): bool
    {
        $token = trim((string) Config::get('list.autopost.telegram_bot_token', Config::get('telegram.bot_token', '')));
        $chatId = trim((string) Config::get('list.autopost.telegram_channel_id', Config::get('telegram.channel_id', '')));
        if ($token === '' || $chatId === '') {
            return false;
        }

        try {
            if ($pngPath !== null && is_file($pngPath)) {
                $boundary = '----TDLBoundary' . bin2hex(random_bytes(8));
                $parts = [
                    'chat_id' => $chatId,
                    'caption' => mb_substr($htmlText, 0, 1000, 'UTF-8'),
                    'parse_mode' => 'HTML',
                ];
                $body = '';
                foreach ($parts as $k => $v) {
                    $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$k}\"\r\n\r\n{$v}\r\n";
                }
                $imgBytes = (string) @file_get_contents($pngPath);
                $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"photo\"; filename=\"placement.png\"\r\nContent-Type: image/png\r\n\r\n{$imgBytes}\r\n--{$boundary}--\r\n";

                $ctx = stream_context_create([
                    'http' => [
                        'method' => 'POST',
                        'header' => "Content-Type: multipart/form-data; boundary={$boundary}\r\n",
                        'content' => $body,
                        'timeout' => 6,
                        'ignore_errors' => true,
                    ],
                ]);
                return @file_get_contents("https://api.telegram.org/bot{$token}/sendPhoto", false, $ctx) !== false;
            }

            $payload = json_encode([
                'chat_id' => $chatId,
                'text' => mb_substr($htmlText, 0, 4000, 'UTF-8'),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => false,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => (string) $payload,
                    'timeout' => 5,
                    'ignore_errors' => true,
                ],
            ]);
            return @file_get_contents("https://api.telegram.org/bot{$token}/sendMessage", false, $ctx) !== false;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Direct Discord Webhook HTTPS call (text-only, no photo attachment).
     */
    public static function sendDiscord(string $markdownText, ?string $pngPath = null): bool
    {
        $webhook = trim((string) Config::get('list.autopost.discord_webhook_url', Config::get('discord.webhook_url', '')));
        if ($webhook === '' || !str_starts_with($webhook, 'https://')) {
            return false;
        }

        try {
            $payload = json_encode(['content' => mb_substr($markdownText, 0, 1950, 'UTF-8')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nUser-Agent: TrueDemonList/3.0\r\n",
                    'content' => (string) $payload,
                    'timeout' => 5,
                    'ignore_errors' => true,
                ],
            ]);
            return @file_get_contents($webhook, false, $ctx) !== false;
        } catch (Throwable) {
            return false;
        }
    }

    private static function levelNameAt(\PDO $pdo, int $pos): ?string
    {
        if ($pos <= 0) return null;
        try {
            $s = $pdo->prepare('SELECT name FROM demons WHERE position = :p LIMIT 1');
            $s->execute([':p' => $pos]);
            $v = $s->fetchColumn();
            return is_string($v) && $v !== '' ? $v : null;
        } catch (Throwable) {
            return null;
        }
    }

    private static function neighborClause(?string $above, ?string $below): string
    {
        if ($below !== null && $above !== null) {
            return ", above {$below} and below {$above}";
        }
        if ($below !== null) {
            return ", above {$below}";
        }
        if ($above !== null) {
            return ", below {$above}";
        }
        return '';
    }

    /**
     * Load 3 stacked cards centered on $centerRank ([rank-1 above], [centerRank middle], [rank+1 below]),
     * including thumbnails, banners, creators, victor count, and colored tags to match site card design.
     *
     * @return list<array<string, mixed>>
     */
    private static function loadThreeCards(\PDO $pdo, int $centerRank): array
    {
        try {
            $maxPos = (int) ($pdo->query('SELECT MAX(position) FROM demons')->fetchColumn() ?: 0);
            if ($centerRank <= 1) {
                $minR = 1;
                $maxR = 3;
            } elseif ($maxPos >= 3 && $centerRank >= $maxPos) {
                $minR = $maxPos - 2;
                $maxR = $maxPos;
            } else {
                $minR = max(1, $centerRank - 1);
                $maxR = $minR + 2;
            }

            try {
                $q = $pdo->prepare(
                    'SELECT d.id, d.position, d.name, d.creator, d.creator_more, d.publisher, d.verifier,
                            d.requirement, d.level_id, d.video_url, d.thumbnail_url, d.banner_url,
                            (SELECT COUNT(*) FROM completions c WHERE c.demon_id = d.id AND c.progress >= 100) AS victor_count
                     FROM demons d
                     WHERE d.position BETWEEN :a AND :b
                     ORDER BY d.position ASC'
                );
                $q->execute([':a' => $minR, ':b' => $maxR]);
                $rows = $q->fetchAll();
            } catch (Throwable) {
                $q = $pdo->prepare(
                    'SELECT d.id, d.position, d.name, d.creator, d.publisher, d.verifier,
                            d.requirement, d.level_id, d.video_url, d.thumbnail_url
                     FROM demons d
                     WHERE d.position BETWEEN :a AND :b
                     ORDER BY d.position ASC'
                );
                $q->execute([':a' => $minR, ':b' => $maxR]);
                $rows = $q->fetchAll();
            }

            foreach ($rows as &$r) {
                $pos = (int) $r['position'];
                $r['score_full'] = ScoringService::fullScore($pos);
                $r['score_list_percent'] = ScoringService::listPercentScore($pos);
                $r['youtube_id'] = \App\Core\Security::extractYouTubeId((string) ($r['video_url'] ?? ''));
                $tQ = $pdo->prepare('SELECT t.name, t.color FROM demon_tags dt INNER JOIN tags t ON t.id = dt.tag_id WHERE dt.demon_id = :id LIMIT 5');
                $tQ->execute([':id' => (int) $r['id']]);
                $r['tags'] = $tQ->fetchAll();
            }
            unset($r);
            return $rows;
        } catch (Throwable) {
            return [];
        }
    }
}
