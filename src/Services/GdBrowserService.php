<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\FileCache;
use Throwable;

/**
 * Geometry Dash Level Metadata Auto-Fill Client.
 * Primary source: https://boomlings.dev/ (official GD API proxy)
 * Fallback source: https://gdbrowser.com/api/level/{id}
 */
final class GdBrowserService
{
    /**
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    public static function fetchLevel(string $rawLevelId): array
    {
        $levelId = preg_replace('/[^0-9]/', '', trim($rawLevelId)) ?? '';
        if ($levelId === '' || strlen($levelId) > 12) {
            return ['ok' => false, 'error' => 'Invalid Geometry Dash Level ID.'];
        }

        $cache = new FileCache();
        $cacheKey = 'boomlings_level_v2_' . $levelId;
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return ['ok' => true, 'data' => $cached];
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "Accept: application/json\r\nUser-Agent: TrueDemonList/3.0\r\n",
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);

        // 1. Primary: boomlings.dev API endpoints
        $endpoints = [
            'https://boomlings.dev/api/v1/level/' . rawurlencode($levelId),
            'https://boomlings.dev/api/level/' . rawurlencode($levelId),
            'https://gdbrowser.com/api/level/' . rawurlencode($levelId),
        ];

        $json = null;
        $source = 'boomlings.dev';
        foreach ($endpoints as $idx => $url) {
            try {
                $raw = @file_get_contents($url, false, $ctx);
                if (!is_string($raw) || $raw === '' || trim($raw) === '-1') {
                    continue;
                }
                $decoded = json_decode($raw, true);
                if (!is_array($decoded)) {
                    continue;
                }
                // Unwrap nested {"data": {...}} or {"level": {...}} envelopes from boomlings.dev
                $candidate = isset($decoded['data']) && is_array($decoded['data'])
                    ? $decoded['data']
                    : (isset($decoded['level']) && is_array($decoded['level']) ? $decoded['level'] : $decoded);

                if (!empty($candidate['name'])) {
                    $json = $candidate;
                    $source = $idx < 2 ? 'boomlings.dev' : 'gdbrowser.com';
                    break;
                }
            } catch (Throwable) {
                continue;
            }
        }

        if ($json === null) {
            return ['ok' => false, 'error' => 'Level not found on boomlings.dev (or API unavailable).'];
        }

        $songName = trim((string) ($json['songName'] ?? $json['song_name'] ?? ($json['song']['name'] ?? '')));
        $songAuthor = trim((string) ($json['songAuthor'] ?? $json['song_author'] ?? ($json['song']['author'] ?? '')));
        $songStr = $songName !== '' ? ($songAuthor !== '' ? "{$songName} — {$songAuthor}" : $songName) : '';

        $rawSongId = $json['songID'] ?? $json['song_id'] ?? ($json['song']['id'] ?? '');
        $songIdClean = preg_replace('/[^0-9]/', '', (string) $rawSongId) ?? '';
        $songId = ($songIdClean !== '' && $songIdClean !== '0') ? $songIdClean : '';

        $rawLength = trim((string) ($json['length'] ?? $json['duration'] ?? ''));
        if (isset($json['length_seconds']) && is_numeric($json['length_seconds'])) {
            $rawLength = (string) (int) $json['length_seconds'];
        }
        $lengthFormatted = format_length_mmss($rawLength);

        $author = trim((string) ($json['author'] ?? $json['creator'] ?? $json['publisher'] ?? ''));
        $passwordRaw = $json['password'] ?? $json['copy_password'] ?? '';
        $password = ($passwordRaw !== '' && $passwordRaw !== null && $passwordRaw !== '0')
            ? (string) $passwordRaw
            : 'Free Copy';

        $mapped = [
            'level_id' => (string) ($json['id'] ?? $json['level_id'] ?? $levelId),
            'name' => trim((string) $json['name']),
            'publisher' => $author,
            'creator' => $author,
            'level_length' => $lengthFormatted !== '' ? $lengthFormatted : $rawLength,
            'object_count' => isset($json['objects']) && is_numeric($json['objects']) ? (int) $json['objects'] : null,
            'gd_version' => trim((string) ($json['version'] ?? $json['gameVersion'] ?? '')),
            'level_password' => $password,
            'song' => $songStr,
            'song_id' => $songId,
            'description' => trim((string) ($json['description'] ?? '')),
            'source' => $source,
        ];

        $cache->set($cacheKey, $mapped, 1800);
        return ['ok' => true, 'data' => $mapped];
    }
}
