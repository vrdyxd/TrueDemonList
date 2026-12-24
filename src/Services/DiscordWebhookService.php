<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use Throwable;

/**
 * Rich Discord Webhook Auto-Poster (item 3.1).
 * Uses discord.webhook_url from config/local.php with a strict 3-second timeout
 * so InfinityFree requests never hang if Discord is slow.
 */
final class DiscordWebhookService
{
    public static function isEnabled(): bool
    {
        return trim((string) Config::get('discord.webhook_url', '')) !== '';
    }

    /**
     * @param list<array{name: string, value: string, inline?: bool}> $fields
     */
    public static function sendEmbed(
        string $title,
        string $description,
        int $color = 0x6366F1,
        array $fields = [],
        ?string $url = null,
        ?string $imageUrl = null
    ): bool {
        $webhookUrl = trim((string) Config::get('discord.webhook_url', ''));
        if ($webhookUrl === '' || !str_starts_with($webhookUrl, 'https://')) {
            return false;
        }

        $embed = [
            'title' => mb_substr($title, 0, 240, 'UTF-8'),
            'description' => mb_substr($description, 0, 2000, 'UTF-8'),
            'color' => $color,
            'timestamp' => gmdate('c'),
            'footer' => ['text' => (string) Config::get('list.name', 'True DemonList')],
        ];
        if ($url !== null && $url !== '') {
            $embed['url'] = $url;
        }
        if ($fields !== []) {
            $embed['fields'] = $fields;
        }
        if ($imageUrl !== null && str_starts_with($imageUrl, 'https://')) {
            $embed['image'] = ['url' => $imageUrl];
        }

        $payload = json_encode(['embeds' => [$embed]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payload)) {
            return false;
        }

        try {
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\nUser-Agent: TrueDemonList/3.0\r\n",
                    'content' => $payload,
                    'timeout' => 3,
                    'ignore_errors' => true,
                ],
            ]);
            $res = @file_get_contents($webhookUrl, false, $ctx);
            return $res !== false;
        } catch (Throwable) {
            return false;
        }
    }

    public static function announceLevelPlaced(string $name, int $position, string $publisher, ?string $verifier, ?string $bannerUrl = null): void
    {
        self::sendEmbed(
            "New Level Placed: #{$position} {$name}",
            "Placed at **#{$position}** on the list.",
            0x22C55E,
            [
                ['name' => 'Publisher', 'value' => $publisher, 'inline' => true],
                ['name' => 'Verifier', 'value' => $verifier ?: '—', 'inline' => true],
                ['name' => '100% Points', 'value' => number_format(ScoringService::fullScore($position), 2), 'inline' => true],
            ],
            Config::publicUrl('demons/' . $position),
            $bannerUrl
        );
    }

    public static function announceLevelMoved(string $name, int $oldPos, int $newPos, ?string $note = null): void
    {
        $arrow = $newPos < $oldPos ? '↑ Raised' : '↓ Lowered';
        $color = $newPos === 1 ? 0xF59E0B : ($newPos > ScoringService::extendedLimit() ? 0x64748B : 0x6366F1);
        self::sendEmbed(
            "{$arrow}: {$name} (#{$oldPos} → #{$newPos})",
            $note !== null && $note !== '' ? $note : "Position updated from #{$oldPos} to #{$newPos}.",
            $color,
            [
                ['name' => 'Old Rank', 'value' => "#{$oldPos}", 'inline' => true],
                ['name' => 'New Rank', 'value' => "#{$newPos}", 'inline' => true],
            ],
            Config::publicUrl('demons/' . $newPos)
        );
    }

    public static function announceRecordApproved(string $player, string $levelName, int $rank, int $progress, ?string $videoUrl = null): void
    {
        if ($rank > 25) {
            return; // Keep webhook channel clean: broadcast Top-25 records
        }
        self::sendEmbed(
            "Record Approved: {$player} — {$levelName} ({$progress}%)",
            $videoUrl ? "Watch proof: {$videoUrl}" : "Verified record on #{$rank} {$levelName}.",
            0x06B6D4,
            [
                ['name' => 'Player', 'value' => $player, 'inline' => true],
                ['name' => 'Level', 'value' => "#{$rank} {$levelName}", 'inline' => true],
                ['name' => 'Progress', 'value' => "{$progress}%", 'inline' => true],
            ],
            Config::publicUrl('demons/' . $rank)
        );
    }
}
