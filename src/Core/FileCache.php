<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight toggleable JSON file cache for reducing MySQL load on InfinityFree.
 */
final class FileCache
{
    private string $dir;
    private bool $enabled;
    private int $defaultTtl;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? Config::rootPath('storage/cache');
        $this->enabled = (bool) Config::hostingLimit('enable_file_cache', true);
        $this->defaultTtl = max(5, (int) Config::hostingLimit('cache_ttl_seconds', 120));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->enabled) {
            return $default;
        }

        $path = $this->pathFor($key);
        if (!is_file($path)) {
            return $default;
        }

        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['expires_at']) || !array_key_exists('value', $decoded)) {
            return $default;
        }

        if ((int) $decoded['expires_at'] < time()) {
            @unlink($path);
            return $default;
        }

        return $decoded['value'];
    }

    public function set(string $key, mixed $value, ?int $ttlSeconds = null): bool
    {
        if (!$this->enabled) {
            return false;
        }

        if (!is_dir($this->dir) && !@mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            return false;
        }

        $ttl = $ttlSeconds ?? $this->defaultTtl;
        $payload = json_encode([
            'key' => $key,
            'expires_at' => time() + max(1, $ttl),
            'value' => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!is_string($payload)) {
            return false;
        }

        $path = $this->pathFor($key);
        $tmpPath = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmpPath, $payload, LOCK_EX) === false) {
            return false;
        }

        return @rename($tmpPath, $path);
    }

    public function forget(string $key): void
    {
        $path = $this->pathFor($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function forgetPrefix(string $prefix): int
    {
        if (!is_dir($this->dir)) {
            return 0;
        }
        $removed = 0;
        $files = glob($this->dir . '/*.cache.json');
        if (!is_array($files)) {
            return 0;
        }
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            $dec = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($dec) && isset($dec['key']) && str_starts_with((string) $dec['key'], $prefix)) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }
        return $removed;
    }

    public function clear(): int
    {
        if (!is_dir($this->dir)) {
            return 0;
        }

        $removed = 0;
        $files = glob($this->dir . '/*.cache.json');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }
        return $removed;
    }

    private function pathFor(string $key): string
    {
        return rtrim($this->dir, '/') . '/' . hash('sha256', $key) . '.cache.json';
    }
}
