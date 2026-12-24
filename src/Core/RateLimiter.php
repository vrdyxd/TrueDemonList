<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight file-backed sliding-window rate limiter (InfinityFree compatible, zero DB overhead).
 */
final class RateLimiter
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? Config::rootPath('storage/cache/ratelimit');
    }

    /**
     * Check and consume 1 hit for ($bucket, $subject). Returns true if allowed, false if limited.
     */
    public function allow(string $bucket, string $subject, int $maxAttempts, int $windowSeconds): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }
        if (!is_dir($this->dir) && !@mkdir($this->dir, 0775, true) && !is_dir($this->dir)) {
            return true;
        }

        $now = time();
        $cutoff = $now - max(1, $windowSeconds);
        $path = rtrim($this->dir, '/') . '/' . hash('sha256', $bucket . '|' . $subject) . '.rl.json';

        $hits = [];
        if (is_file($path)) {
            $raw = @file_get_contents($path);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded)) {
                foreach ($decoded as $ts) {
                    if (is_int($ts) && $ts >= $cutoff) {
                        $hits[] = $ts;
                    }
                }
            }
        }

        if (count($hits) >= max(1, $maxAttempts)) {
            return false;
        }

        $hits[] = $now;
        @file_put_contents($path, json_encode($hits), LOCK_EX);
        return true;
    }

    public static function clientIp(): string
    {
        $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1');
        return substr(trim($ip), 0, 64);
    }
}
