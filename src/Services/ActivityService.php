<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Security;
use Throwable;

/**
 * Interactive Hub Services:
 *  - Higher or Lower mini-game pool & leaderboard
 *  - Demonlist Wrapped (monthly / yearly / all-time stats + PNG export payload)
 *  - Live embeddable SVG profile badge (/badge/player/:id.svg)
 */
final class ActivityService
{
    /**
     * Load levels pool for the Higher or Lower mini-game.
     *
     * @return list<array<string, mixed>>
     */
    public function higherLowerPool(string $tier = 'all', bool $isDemo = false): array
    {
        $tier = in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded'], true) ? $tier : 'all';

        if ($isDemo) {
            $res = DemoLevelProvider::search(['tier' => $tier], 1, 200);
            $out = [];
            foreach ((array) ($res['items'] ?? []) as $lv) {
                $out[] = [
                    'id' => (int) $lv['id'],
                    'position' => (int) $lv['position'],
                    'name' => (string) $lv['name'],
                    'publisher' => (string) ($lv['publisher'] ?? ''),
                    'verifier' => (string) ($lv['verifier'] ?? ''),
                    'thumbnail_url' => (string) ($lv['thumbnail_url'] ?? ''),
                    'score_full' => round((float) ($lv['score_full'] ?? ScoringService::fullScore((int) $lv['position'])), 2),
                    'level_id' => (string) ($lv['level_id'] ?? ''),
                    'tags' => array_slice(array_map(static fn (array $t): string => (string) ($t['name'] ?? ''), (array) ($lv['tags'] ?? [])), 0, 4),
                    'url' => (string) ($lv['url'] ?? Config::url('demons/' . (int) $lv['position'] . '?demo=1')),
                ];
            }
            return $out;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }

        $where = match ($tier) {
            'main' => 'WHERE d.position BETWEEN 1 AND 75',
            'extended' => 'WHERE d.position BETWEEN 76 AND 150',
            'advanced' => 'WHERE d.position BETWEEN 151 AND 300',
            'unbounded' => 'WHERE d.position >= 301',
            default => '',
        };

        try {
            $rows = $pdo->query(
                "SELECT d.id, d.position, d.name, d.publisher, d.verifier, d.video_url, d.thumbnail_url, d.level_id
                 FROM demons d
                 {$where}
                 ORDER BY d.position ASC
                 LIMIT 350"
            )->fetchAll();

            $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $tagsMap = [];
            if ($ids !== []) {
                $in = implode(',', $ids);
                $tRows = $pdo->query(
                    "SELECT dt.demon_id, t.name FROM demon_tags dt INNER JOIN tags t ON t.id = dt.tag_id WHERE dt.demon_id IN ({$in}) ORDER BY t.name ASC"
                )->fetchAll();
                foreach ($tRows as $tr) {
                    $did = (int) $tr['demon_id'];
                    if (!isset($tagsMap[$did]) || count($tagsMap[$did]) < 4) {
                        $tagsMap[$did][] = (string) $tr['name'];
                    }
                }
            }

            $out = [];
            foreach ($rows as $r) {
                $pos = (int) $r['position'];
                $thumb = Security::sanitizeMediaUrl(isset($r['thumbnail_url']) ? (string) $r['thumbnail_url'] : null);
                if ($thumb === null) {
                    $ytId = Security::extractYouTubeId((string) ($r['video_url'] ?? ''));
                    if ($ytId !== null) {
                        $thumb = 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg';
                    }
                }
                $out[] = [
                    'id' => (int) $r['id'],
                    'position' => $pos,
                    'name' => (string) $r['name'],
                    'publisher' => (string) ($r['publisher'] ?? ''),
                    'verifier' => (string) ($r['verifier'] ?? ''),
                    'thumbnail_url' => (string) ($thumb ?? ''),
                    'score_full' => round(ScoringService::fullScore($pos), 2),
                    'level_id' => (string) ($r['level_id'] ?? ''),
                    'tags' => $tagsMap[(int) $r['id']] ?? [],
                    'url' => Config::url('demons/' . $pos),
                ];
            }
            return $out;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Higher or Lower leaderboard (stored cleanly in roulette_runs with source_mode='hl_<tier>').
     *
     * @return list<array<string, mixed>>
     */
    public function higherLowerLeaderboard(string $tier = '', bool $isDemo = false): array
    {
        if ($isDemo) {
            return [
                ['player_name' => 'Zoink', 'tier' => 'all', 'streak' => 24, 'created_at' => date('Y-m-d')],
                ['player_name' => 'Trick', 'tier' => 'main', 'streak' => 19, 'created_at' => date('Y-m-d')],
                ['player_name' => 'wPopoff', 'tier' => 'all', 'streak' => 15, 'created_at' => date('Y-m-d')],
            ];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [];
        }

        try {
            if ($tier !== '' && in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded'], true)) {
                $s = $pdo->prepare(
                    'SELECT player_name, source_mode, score_reached AS streak, created_at
                     FROM roulette_runs
                     WHERE source_mode = :m
                     ORDER BY score_reached DESC, created_at ASC
                     LIMIT 20'
                );
                $s->execute([':m' => 'hl_' . $tier]);
                $rows = $s->fetchAll();
            } else {
                $rows = $pdo->query(
                    "SELECT player_name, source_mode, score_reached AS streak, created_at
                     FROM roulette_runs
                     WHERE source_mode LIKE 'hl_%'
                     ORDER BY score_reached DESC, created_at ASC
                     LIMIT 20"
                )->fetchAll();
            }

            foreach ($rows as &$row) {
                $sm = (string) ($row['source_mode'] ?? 'hl_all');
                $row['tier'] = str_starts_with($sm, 'hl_') ? substr($sm, 3) : $sm;
                $row['streak'] = (int) ($row['streak'] ?? 0);
            }
            unset($row);
            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function saveHigherLowerScore(?int $userId, string $playerName, string $tier, int $streak): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => 'Database unavailable.'];
        }
        $cleanTier = in_array($tier, ['all', 'main', 'extended', 'advanced', 'unbounded'], true) ? $tier : 'all';
        $cleanName = trim($playerName);
        if ($cleanName === '') {
            $cleanName = 'Guest';
        }
        $streak = max(1, min(10000, $streak));
        try {
            $pdo->prepare(
                'INSERT INTO roulette_runs (user_id, player_name, source_mode, score_reached, levels_cleared, skips_used, seed_code)
                 VALUES (:u, :n, :m, :s, :l, 0, NULL)'
            )->execute([
                ':u' => $userId,
                ':n' => mb_substr($cleanName, 0, 80, 'UTF-8'),
                ':m' => 'hl_' . $cleanTier,
                ':s' => $streak,
                ':l' => $streak,
            ]);
            return ['ok' => true];
        } catch (Throwable) {
            return ['ok' => false, 'error' => 'Could not save score.'];
        }
    }

    /**
     * Build Demonlist Wrapped summary payload for a player & period ('month' | 'year' | 'all').
     *
     * @return array<string, mixed>|null
     */
    public function buildWrapped(
        string $identifier,
        string $period = 'year',
        ?int $year = null,
        ?int $month = null,
        bool $isDemo = false
    ): ?array {
        $period = in_array($period, ['month', 'year', 'all'], true) ? $period : 'year';
        $year = ($year !== null && $year >= 2015 && $year <= 2100) ? $year : (int) date('Y');
        $month = ($month !== null && $month >= 1 && $month <= 12) ? $month : (int) date('n');

        $locale = current_locale();
        $ruMonths = [1 => 'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь', 'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'];
        $enMonths = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $monthName = $locale === 'ru' ? ($ruMonths[$month] ?? '') : ($enMonths[$month] ?? '');

        $periodLabel = match ($period) {
            'month' => "{$monthName} {$year}",
            'year' => (string) $year,
            default => $locale === 'ru' ? 'За всё время' : 'All-Time',
        };

        if ($isDemo) {
            $prof = DemoStatsProvider::playerProfile($identifier !== '' ? $identifier : 'zoink');
            if ($prof === null) {
                return null;
            }
            return $this->wrappedFromDemoProfile($prof, $period, $periodLabel, $year, $month);
        }

        if (trim($identifier) === '') {
            return null;
        }
        $profile = (new PlayerProfileService())->loadProfile($identifier, null);
        if ($profile === null) {
            return null;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return null;
        }

        $uid = (int) $profile['id'];
        $whereDate = '';
        $params = [':u' => $uid];
        if ($period === 'month') {
            $start = sprintf('%04d-%02d-01 00:00:00', $year, $month);
            $nextY = $month === 12 ? $year + 1 : $year;
            $nextM = $month === 12 ? 1 : $month + 1;
            $end = sprintf('%04d-%02d-01 00:00:00', $nextY, $nextM);
            $whereDate = ' AND c.created_at >= :ds AND c.created_at < :de';
            $params[':ds'] = $start;
            $params[':de'] = $end;
        } elseif ($period === 'year') {
            $whereDate = ' AND c.created_at >= :ds AND c.created_at < :de';
            $params[':ds'] = sprintf('%04d-01-01 00:00:00', $year);
            $params[':de'] = sprintf('%04d-01-01 00:00:00', $year + 1);
        }

        $beaten = [];
        $progressRuns = 0;
        $tiers = ['main' => 0, 'extended' => 0, 'advanced' => 0, 'unbounded' => 0];
        $monthBuckets = [];
        $pointsInPeriod = 0.0;

        try {
            $stmt = $pdo->prepare(
                "SELECT c.demon_id, c.progress, c.created_at, d.position, d.name, d.requirement
                 FROM completions c
                 INNER JOIN demons d ON d.id = c.demon_id
                 WHERE c.user_id = :u{$whereDate}
                 ORDER BY d.position ASC"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $seenDemons = [];
            foreach ($rows as $r) {
                $did = (int) $r['demon_id'];
                $prog = (int) $r['progress'];
                $pos = (int) $r['position'];
                if ($prog >= 100) {
                    if (isset($seenDemons[$did])) continue;
                    $seenDemons[$did] = true;
                    $pts = ScoringService::fullScore($pos);
                    $pointsInPeriod += $pts;
                    $t = ScoringService::tierForRank($pos);
                    if (isset($tiers[$t])) {
                        $tiers[$t]++;
                    } else {
                        $tiers['unbounded']++;
                    }
                    $ym = substr((string) ($r['created_at'] ?? ''), 0, 7);
                    if (strlen($ym) === 7) {
                        $monthBuckets[$ym] = ($monthBuckets[$ym] ?? 0) + 1;
                    }
                    $beaten[] = [
                        'id' => $did,
                        'position' => $pos,
                        'name' => (string) $r['name'],
                        'score' => round($pts, 2),
                        'created_at' => (string) ($r['created_at'] ?? ''),
                        'url' => Config::url('demons/' . $pos),
                    ];
                } else {
                    $progressRuns++;
                }
            }

            // Compute favorite gameplay tag & favorite GD version from beaten levels in period
            $topTags = [];
            $favGameplay = null;
            $favVersion = null;
            $demonIds = array_keys($seenDemons);
            if ($demonIds !== []) {
                $in = implode(',', $demonIds);
                $tRows = $pdo->query(
                    "SELECT t.name, t.category, t.color, COUNT(*) AS cnt
                     FROM demon_tags dt
                     INNER JOIN tags t ON t.id = dt.tag_id
                     WHERE dt.demon_id IN ({$in})
                     GROUP BY t.id, t.name, t.category, t.color
                     ORDER BY cnt DESC, t.name ASC"
                )->fetchAll();

                foreach ($tRows as $tr) {
                    $cat = (string) ($tr['category'] ?? '');
                    if ($favVersion === null && $cat === 'version') {
                        $favVersion = (string) $tr['name'];
                    }
                    if ($favGameplay === null && ($cat === 'gameplay' || $cat === 'mode')) {
                        $favGameplay = (string) $tr['name'];
                    }
                    if (count($topTags) < 5 && $cat !== 'version') {
                        $topTags[] = [
                            'name' => (string) $tr['name'],
                            'color' => (string) ($tr['color'] ?: '#6366f1'),
                            'count' => (int) $tr['cnt'],
                        ];
                    }
                }
            }

            $bestMonth = '';
            if ($monthBuckets !== []) {
                arsort($monthBuckets);
                $bestYm = (string) array_key_first($monthBuckets);
                $bestMonth = $bestYm . ' (' . $monthBuckets[$bestYm] . ')';
            }

            $hardestPeriod = $beaten[0] ?? null;

            return [
                'player' => [
                    'id' => $uid,
                    'username' => (string) $profile['username'],
                    'display_name' => (string) $profile['display_name'],
                    'avatar_url' => (string) $profile['avatar_url'],
                    'clan' => !empty($profile['primary_clan']['tag']) ? (string) $profile['primary_clan']['tag'] : '',
                    'country_name' => (string) ($profile['country_name'] ?? ''),
                    'subdivision_name' => (string) ($profile['subdivision_name'] ?? ''),
                    'country_code' => (string) ($profile['country_code'] ?? ''),
                    'world_rank' => $profile['world_rank'],
                    'country_rank' => $profile['country_rank'],
                    'total_points' => (float) $profile['points'],
                    'total_completed' => (int) ($profile['tabs']['completed_total'] ?? 0),
                    'overall_hardest' => $profile['hardest'],
                    'profile_url' => Config::url('players/' . $uid),
                ],
                'period' => $period,
                'year' => $year,
                'month' => $month,
                'period_label' => $periodLabel,
                'beaten_count' => count($beaten),
                'progress_count' => $progressRuns,
                'points_earned' => round($pointsInPeriod, 2),
                'hardest_period' => $hardestPeriod,
                'tiers' => $tiers,
                'fav_gameplay' => $favGameplay ?? '—',
                'fav_version' => $favVersion ?? '—',
                'top_tags' => $topTags,
                'best_month' => $bestMonth,
                'top_beaten' => array_slice($beaten, 0, 6),
                'site_name' => (string) Config::get('list.name', 'True DemonList'),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Render a live embeddable SVG profile badge (/badge/player/:id.svg).
     * Supports style=card (460x124) | compact (380x36) and theme=dark | light.
     */
    public function renderPlayerBadgeSvg(
        string $identifier,
        string $style = 'card',
        string $theme = 'dark',
        bool $isDemo = false
    ): ?string {
        $cleanId = preg_replace('/\.svg$/i', '', trim($identifier)) ?? trim($identifier);
        if ($cleanId === '') {
            return null;
        }

        $profile = $isDemo
            ? DemoStatsProvider::playerProfile($cleanId)
            : (new PlayerProfileService())->loadProfile($cleanId, null);

        if ($profile === null) {
            return null;
        }

        $style = strtolower($style) === 'compact' ? 'compact' : 'card';
        $isLight = strtolower($theme) === 'light';

        $siteName = (string) Config::get('list.name', 'True DemonList');
        $accent = Security::sanitizeHexColor((string) Config::get('list.colors.accent', '#6366f1')) ?? '#6366f1';
        $accent2 = Security::sanitizeHexColor((string) Config::get('list.colors.accent_secondary', '#22d3ee')) ?? '#22d3ee';

        $bg1 = $isLight ? '#ffffff' : '#0b0f1a';
        $bg2 = $isLight ? '#f1f5f9' : '#131b2e';
        $border = $isLight ? 'rgba(15,23,42,0.14)' : 'rgba(148,163,184,0.22)';
        $tileBg = $isLight ? 'rgba(15,23,42,0.04)' : 'rgba(255,255,255,0.05)';
        $textMain = $isLight ? '#0f172a' : '#f1f5f9';
        $textMuted = $isLight ? '#475569' : '#94a3b8';

        $clanTag = !empty($profile['primary_clan']['tag']) ? '[' . (string) $profile['primary_clan']['tag'] . '] ' : '';
        $displayName = $clanTag . (string) ($profile['display_name'] ?? $profile['username'] ?? 'Player');
        $loc = implode(' / ', array_filter([
            (string) ($profile['country_name'] ?? ''),
            (string) ($profile['subdivision_name'] ?? ''),
        ]));

        $worldRank = !empty($profile['world_rank']) ? (int) $profile['world_rank'] : null;
        $rankStr = $worldRank !== null ? '#' . $worldRank : '—';
        $rankFill = match ($worldRank) {
            1 => '#f59e0b',
            2 => '#94a3b8',
            3 => '#ea580c',
            default => $accent,
        };
        $rankTextCol = ($worldRank === 1 || $worldRank === 2) ? '#0f172a' : '#ffffff';

        $pointsStr = number_format((float) ($profile['points'] ?? 0.0), 2) . ' pts';
        $completedStr = (string) ((int) ($profile['tabs']['completed_total'] ?? 0));
        $hardestStr = !empty($profile['hardest'])
            ? '#' . (int) $profile['hardest']['position'] . ' ' . (string) $profile['hardest']['name']
            : '—';

        $x = static fn (string $s, int $max = 40): string => htmlspecialchars(
            mb_strlen($s, 'UTF-8') > $max ? rtrim(mb_substr($s, 0, $max - 1, 'UTF-8')) . '…' : $s,
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );

        $uid = substr(md5($cleanId . ':' . $style . ':' . $theme), 0, 6);

        if ($style === 'compact') {
            $ariaEsc = $x($displayName, 40);
            $leftTxt = $x(strtoupper($siteName), 18);
            $rightTxt = $x("{$displayName} · {$rankStr} · {$pointsStr}", 42);
            return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="420" height="36" viewBox="0 0 420 36" role="img" aria-label="{$ariaEsc}">
  <defs>
    <linearGradient id="acc-{$uid}" x1="0" y1="0" x2="1" y2="0">
      <stop offset="0%" stop-color="{$accent}"/>
      <stop offset="100%" stop-color="{$accent2}"/>
    </linearGradient>
    <clipPath id="cp-{$uid}"><rect width="420" height="36" rx="10"/></clipPath>
  </defs>
  <g clip-path="url(#cp-{$uid})">
    <rect width="420" height="36" fill="{$bg2}"/>
    <rect width="136" height="36" fill="url(#acc-{$uid})"/>
    <text x="68" y="22.5" text-anchor="middle" fill="#ffffff" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="11" font-weight="800" letter-spacing="0.4">{$leftTxt}</text>
    <text x="150" y="22.5" fill="{$textMain}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="12.5" font-weight="700">{$rightTxt}</text>
  </g>
  <rect x="0.75" y="0.75" width="418.5" height="34.5" rx="9.5" fill="none" stroke="{$border}" stroke-width="1.5"/>
</svg>
SVG;
        }

        $siteUpper = $x(strtoupper($siteName), 30);
        $nameEsc = $x($displayName, 28);
        $locEsc = $x($loc !== '' ? $loc : '@' . (string) ($profile['username'] ?? ''), 38);
        $ptsEsc = $x($pointsStr, 20);
        $compEsc = $x($completedStr, 10);
        $hardEsc = $x($hardestStr, 22);
        $rankW = max(56, strlen($rankStr) * 10 + 26);
        $rankX = 442 - $rankW;
        $rankCenter = $rankX + (int) round($rankW / 2);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="460" height="128" viewBox="0 0 460 128" role="img" aria-label="{$nameEsc} — {$siteUpper}">
  <defs>
    <linearGradient id="bg-{$uid}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="{$bg1}"/>
      <stop offset="100%" stop-color="{$bg2}"/>
    </linearGradient>
    <radialGradient id="g1-{$uid}" cx="12%" cy="15%" r="55%">
      <stop offset="0%" stop-color="{$accent}" stop-opacity="0.22"/>
      <stop offset="100%" stop-color="{$accent}" stop-opacity="0"/>
    </radialGradient>
    <radialGradient id="g2-{$uid}" cx="92%" cy="90%" r="50%">
      <stop offset="0%" stop-color="{$accent2}" stop-opacity="0.16"/>
      <stop offset="100%" stop-color="{$accent2}" stop-opacity="0"/>
    </radialGradient>
    <clipPath id="cc-{$uid}"><rect width="460" height="128" rx="16"/></clipPath>
  </defs>
  <g clip-path="url(#cc-{$uid})">
    <rect width="460" height="128" fill="url(#bg-{$uid})"/>
    <rect width="460" height="128" fill="url(#g1-{$uid})"/>
    <rect width="460" height="128" fill="url(#g2-{$uid})"/>
    <rect x="0" y="0" width="4" height="128" fill="{$accent}"/>

    <text x="20" y="24" fill="{$accent}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="10.5" font-weight="800" letter-spacing="0.8">{$siteUpper}</text>
    <text x="20" y="48" fill="{$textMain}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="21" font-weight="900">{$nameEsc}</text>
    <text x="20" y="65" fill="{$textMuted}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="11.5" font-weight="600">{$locEsc}</text>

    <rect x="{$rankX}" y="16" width="{$rankW}" height="30" rx="15" fill="{$rankFill}"/>
    <text x="{$rankCenter}" y="36" text-anchor="middle" fill="{$rankTextCol}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="14" font-weight="900">{$rankStr}</text>

    <rect x="20" y="76" width="128" height="38" rx="9" fill="{$tileBg}" stroke="{$border}" stroke-width="1"/>
    <text x="30" y="90" fill="{$textMuted}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="8.5" font-weight="700" letter-spacing="0.5">POINTS</text>
    <text x="30" y="106" fill="{$accent}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="13.5" font-weight="800">{$ptsEsc}</text>

    <rect x="156" y="76" width="84" height="38" rx="9" fill="{$tileBg}" stroke="{$border}" stroke-width="1"/>
    <text x="166" y="90" fill="{$textMuted}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="8.5" font-weight="700" letter-spacing="0.5">BEATEN</text>
    <text x="166" y="106" fill="{$textMain}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="13.5" font-weight="800">{$compEsc}</text>

    <rect x="248" y="76" width="194" height="38" rx="9" fill="{$tileBg}" stroke="{$border}" stroke-width="1"/>
    <text x="258" y="90" fill="{$textMuted}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="8.5" font-weight="700" letter-spacing="0.5">HARDEST</text>
    <text x="258" y="106" fill="{$textMain}" font-family="Inter,system-ui,-apple-system,Segoe UI,sans-serif" font-size="12.5" font-weight="800">{$hardEsc}</text>
  </g>
  <rect x="0.75" y="0.75" width="458.5" height="126.5" rx="15.5" fill="none" stroke="{$border}" stroke-width="1.5"/>
</svg>
SVG;
    }

    /**
     * @param array<string, mixed> $prof
     * @return array<string, mixed>
     */
    private function wrappedFromDemoProfile(array $prof, string $period, string $periodLabel, int $year, int $month): array
    {
        $completed = (array) ($prof['tabs']['completed'] ?? []);
        $beaten = [];
        $tiers = ['main' => 0, 'extended' => 0, 'advanced' => 0, 'unbounded' => 0];
        $points = 0.0;

        foreach (['main', 'extended', 'advanced', 'unbounded', 'legacy'] as $tk) {
            foreach ((array) ($completed[$tk] ?? []) as $item) {
                $pos = (int) ($item['position'] ?? 0);
                $pts = ScoringService::fullScore($pos);
                $points += $pts;
                $bucket = isset($tiers[$tk]) ? $tk : 'unbounded';
                $tiers[$bucket]++;
                $beaten[] = [
                    'id' => (int) ($item['id'] ?? $pos),
                    'position' => $pos,
                    'name' => (string) ($item['name'] ?? 'Level'),
                    'score' => round($pts, 2),
                    'created_at' => date('Y-m-d'),
                    'url' => (string) ($item['url'] ?? Config::url('demons/' . $pos . '?demo=1')),
                ];
            }
        }
        usort($beaten, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        $tags = (array) ($prof['tabs']['tags'] ?? []);
        $topTags = [];
        foreach (array_slice($tags, 0, 5) as $tg) {
            $topTags[] = [
                'name' => (string) ($tg['name'] ?? 'Wave'),
                'color' => (string) ($tg['color'] ?? '#6366f1'),
                'count' => (int) ($tg['count'] ?? 1),
            ];
        }

        return [
            'player' => [
                'id' => (int) ($prof['id'] ?? 1),
                'username' => (string) ($prof['username'] ?? 'zoink'),
                'display_name' => (string) ($prof['display_name'] ?? 'Zoink'),
                'avatar_url' => (string) ($prof['avatar_url'] ?? ''),
                'clan' => !empty($prof['primary_clan']['tag']) ? (string) $prof['primary_clan']['tag'] : '',
                'country_name' => (string) ($prof['country_name'] ?? ''),
                'subdivision_name' => (string) ($prof['subdivision_name'] ?? ''),
                'country_code' => (string) ($prof['country_code'] ?? ''),
                'world_rank' => $prof['world_rank'] ?? 1,
                'country_rank' => $prof['country_rank'] ?? 1,
                'total_points' => (float) ($prof['points'] ?? $points),
                'total_completed' => (int) ($prof['tabs']['completed_total'] ?? count($beaten)),
                'overall_hardest' => $prof['hardest'] ?? null,
                'profile_url' => Config::url('players/' . (int) ($prof['id'] ?? 1) . '?demo=1'),
            ],
            'period' => $period,
            'year' => $year,
            'month' => $month,
            'period_label' => $periodLabel,
            'beaten_count' => count($beaten),
            'progress_count' => count((array) ($completed['progress'] ?? [])),
            'points_earned' => round($points, 2),
            'hardest_period' => $beaten[0] ?? null,
            'tiers' => $tiers,
            'fav_gameplay' => $topTags[0]['name'] ?? 'Wave',
            'fav_version' => '2.1',
            'top_tags' => $topTags,
            'best_month' => sprintf('%04d-%02d (%d)', $year, $month, max(1, count($beaten))),
            'top_beaten' => array_slice($beaten, 0, 6),
            'site_name' => (string) Config::get('list.name', 'True DemonList'),
        ];
    }

}
