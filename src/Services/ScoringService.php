<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Official 4-tier piecewise Scoring Engine for True DemonList.
 *
 * Full 100% completion score P(h):
 *  - #1..#8:    1040 - 40h
 *  - #9..#10:   1200 - 60h
 *  - #11..#20:  800 - 20h
 *  - #21..#50:  480 - 4h
 *  - #51..#75:  680 - 8h
 *  - #76..#150: 155 - h
 *  - #151..#250: 5 - 0.4 * ceil((h - 150) / 10)  => 4.6, 4.2, ..., 1.0
 *  - #251+:      max(0.05, 1.00 - 0.01 * ceil((h - 250) / 15)) => 0.99 down to 0.05
 *
 * Progress score p(h, c, tau) for Top-300 (#1..listPercentMaxRank, default #300):
 *  - p(h, c, tau) = (1/3) * P(h) * (1 + (c - tau) / (100 - tau)) for tau <= c < 100
 *  - 0 for c < tau or h > listPercentMaxRank
 */
final class ScoringService
{
    public static function mainLimit(): int
    {
        return max(1, (int) Config::get('list.tiers.main_limit', 75));
    }

    public static function extendedLimit(): int
    {
        return max(self::mainLimit(), (int) Config::get('list.tiers.extended_limit', 150));
    }

    public static function listPercentMaxRank(): int
    {
        return max(1, (int) Config::get('list.scoring.list_percent_max_rank', 300));
    }

    public static function listPercentRatio(): float
    {
        $ratio = (float) Config::get('list.scoring.list_percent_ratio', 1.0 / 3.0);
        return max(0.0, min(1.0, $ratio));
    }

    public static function top1Points(): float
    {
        $pts = (float) Config::get('list.scoring.top1_points', 1000.0);
        return max(1.0, $pts);
    }

    public static function tierForRank(int $position): string
    {
        if ($position <= self::mainLimit()) {
            return 'main';
        }
        if ($position <= self::extendedLimit()) {
            return 'extended';
        }
        return 'legacy';
    }

    /**
     * 4-tier division name (Main / Extended / Advanced / Unbounded) used in API & Profile stats.
     */
    public static function globalDivisionForRank(int $position): string
    {
        if ($position <= 75) {
            return 'main';
        }
        if ($position <= 150) {
            return 'extended';
        }
        if ($position <= 250) {
            return 'advanced';
        }
        return 'unbounded';
    }

    /**
     * Full 100% completion score P(h) for a given rank.
     */
    public static function fullScore(int $position): float
    {
        if ($position <= 0) {
            return 0.0;
        }

        $scale = self::top1Points() / 1000.0;

        if ($position <= 150) {
            return round(self::globalDemonlistRaw($position) * $scale, 2);
        }

        if ($position <= 250) {
            $bucket = (int) ceil(($position - 150) / 10);
            $raw = 5.0 - (0.4 * $bucket);
            return round(max(1.0, $raw) * $scale, 2);
        }

        $bucket = (int) ceil(($position - 250) / 15);
        $raw = max(0.05, 1.00 - (0.01 * $bucket));
        return round($raw * $scale, 2);
    }

    /**
     * Minimum list-percent score (at exact requirement c = tau -> (1/3) * P(h)).
     * Returns null when rank > listPercentMaxRank (100% only).
     */
    public static function listPercentScore(int $position): ?float
    {
        if ($position <= 0 || $position > self::listPercentMaxRank()) {
            return null;
        }

        return round(self::fullScore($position) / 3.0, 2);
    }

    /**
     * Alias for fullScore() kept for API / test backwards compatibility.
     */
    public static function pointsForRank(int $position): float
    {
        return self::fullScore($position);
    }

    /**
     * Progress score alias: if called with 2 args (pos, req) returns list-percent score at req;
     * if called with 3 args (pos, progress, req) computes p(pos, progress, req).
     */
    public static function listPercentPoints(int $position, int $progressOrReq = 100, ?int $requirement = null): float
    {
        if ($requirement === null) {
            return (float) (self::listPercentScore($position) ?? 0.0);
        }
        return self::scoreForProgress($position, $requirement, $progressOrReq);
    }

    /**
     * Official List % progress score p(h, c, tau).
     *  - c >= 100 => P(h)
     *  - tau <= c < 100 and h <= listPercentMaxRank() => (1/3)*P(h)*(1 + (c - tau)/(100 - tau))
     *  - otherwise => 0.0
     */
    public static function scoreForProgress(int $position, int $requirement, int $progress): float
    {
        $progress = max(0, min(100, $progress));
        $requirement = max(1, min(100, $requirement));

        if ($position <= 0 || $progress < $requirement) {
            return 0.0;
        }

        if ($progress >= 100) {
            return self::fullScore($position);
        }

        if ($position > self::listPercentMaxRank() || $requirement >= 100) {
            return 0.0;
        }

        $full = self::fullScore($position);
        $progressFactor = 1.0 + (($progress - $requirement) / (100 - $requirement));
        return round(($full / 3.0) * $progressFactor, 2);
    }

    private static function globalDemonlistRaw(int $position): float
    {
        if ($position <= 8) {
            return 1040.0 - (40.0 * $position);
        }
        if ($position <= 10) {
            return 1200.0 - (60.0 * $position);
        }
        if ($position <= 20) {
            return 800.0 - (20.0 * $position);
        }
        if ($position <= 50) {
            return 480.0 - (4.0 * $position);
        }
        if ($position <= 75) {
            return 680.0 - (8.0 * $position);
        }
        return 155.0 - (float) $position;
    }
}
