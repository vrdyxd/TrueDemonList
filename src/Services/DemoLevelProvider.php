<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;

/**
 * Explicit opt-in (?demo=1) showcase dataset so the owner can immediately test
 * Phase 2 UI/UX (List, Grid 4x, Compact, Sticky Filters, Level Detail Page,
 * and Static + Hover-Animated Level Banners) even before connecting MySQL.
 */
final class DemoLevelProvider
{
    /**
     * @return list<array{id: int, category: string, slug: string, name: string, color: string}>
     */
    public static function defaultTags(): array
    {
        return [
            ['id' => 1, 'category' => 'version', 'slug' => 'v1-5', 'name' => '1.5', 'color' => '#f472b6'],
            ['id' => 2, 'category' => 'version', 'slug' => 'v1-6', 'name' => '1.6', 'color' => '#e879f9'],
            ['id' => 3, 'category' => 'version', 'slug' => 'v1-6ps', 'name' => '1.6PS', 'color' => '#d946ef'],
            ['id' => 4, 'category' => 'version', 'slug' => 'v1-7', 'name' => '1.7', 'color' => '#d8b4fe'],
            ['id' => 5, 'category' => 'version', 'slug' => 'v1-8', 'name' => '1.8', 'color' => '#c084fc'],
            ['id' => 6, 'category' => 'version', 'slug' => 'v1-9', 'name' => '1.9', 'color' => '#a78bfa'],
            ['id' => 7, 'category' => 'version', 'slug' => 'v1-9ps', 'name' => '1.9PS', 'color' => '#9333ea'],
            ['id' => 8, 'category' => 'version', 'slug' => 'v2-0', 'name' => '2.0', 'color' => '#818cf8'],
            ['id' => 9, 'category' => 'version', 'slug' => 'v2-1', 'name' => '2.1', 'color' => '#60a5fa'],
            ['id' => 10, 'category' => 'version', 'slug' => 'v2-2', 'name' => '2.2', 'color' => '#38bdf8'],
            ['id' => 11, 'category' => 'length', 'slug' => 'medium', 'name' => 'Medium', 'color' => '#34d399'],
            ['id' => 12, 'category' => 'length', 'slug' => 'long', 'name' => 'Long', 'color' => '#10b981'],
            ['id' => 13, 'category' => 'length', 'slug' => 'xl', 'name' => 'XL', 'color' => '#f59e0b'],
            ['id' => 14, 'category' => 'length', 'slug' => 'xxl', 'name' => 'XXL', 'color' => '#ef4444'],
            ['id' => 15, 'category' => 'length', 'slug' => 'xxl-plus', 'name' => 'XXL+', 'color' => '#dc2626'],
            ['id' => 16, 'category' => 'mode', 'slug' => 'ball', 'name' => 'Ball', 'color' => '#f87171'],
            ['id' => 17, 'category' => 'mode', 'slug' => 'cube', 'name' => 'Cube', 'color' => '#4ade80'],
            ['id' => 18, 'category' => 'mode', 'slug' => 'new-swing', 'name' => 'New Swing', 'color' => '#fb923c'],
            ['id' => 19, 'category' => 'mode', 'slug' => 'old-swing', 'name' => 'Old Swing', 'color' => '#f97316'],
            ['id' => 20, 'category' => 'mode', 'slug' => 'overall', 'name' => 'Overall', 'color' => '#6366f1'],
            ['id' => 21, 'category' => 'mode', 'slug' => 'robot', 'name' => 'Robot', 'color' => '#94a3b8'],
            ['id' => 22, 'category' => 'mode', 'slug' => 'ship', 'name' => 'Ship', 'color' => '#ec4899'],
            ['id' => 23, 'category' => 'mode', 'slug' => 'spider', 'name' => 'Spider', 'color' => '#c084fc'],
            ['id' => 24, 'category' => 'mode', 'slug' => 'ufo', 'name' => 'UFO', 'color' => '#facc15'],
            ['id' => 25, 'category' => 'mode', 'slug' => 'wave', 'name' => 'Wave', 'color' => '#06b6d4'],
            ['id' => 26, 'category' => 'gameplay', 'slug' => 'bossfight', 'name' => 'Bossfight', 'color' => '#f43f5e'],
            ['id' => 27, 'category' => 'gameplay', 'slug' => 'chokepoints', 'name' => 'Chokepoints', 'color' => '#ef4444'],
            ['id' => 28, 'category' => 'gameplay', 'slug' => 'clicksync', 'name' => 'Clicksync', 'color' => '#22d3ee'],
            ['id' => 29, 'category' => 'gameplay', 'slug' => 'duals', 'name' => 'Duals', 'color' => '#38bdf8'],
            ['id' => 30, 'category' => 'gameplay', 'slug' => 'fast-paced', 'name' => 'Fast-Paced', 'color' => '#0ea5e9'],
            ['id' => 31, 'category' => 'gameplay', 'slug' => 'flow', 'name' => 'Flow', 'color' => '#22c55e'],
            ['id' => 32, 'category' => 'gameplay', 'slug' => 'gimmicky', 'name' => 'Gimmicky', 'color' => '#f59e0b'],
            ['id' => 33, 'category' => 'gameplay', 'slug' => 'high-cps', 'name' => 'High CPS', 'color' => '#14b8a6'],
            ['id' => 34, 'category' => 'gameplay', 'slug' => 'learny', 'name' => 'Learny', 'color' => '#8b5cf6'],
            ['id' => 35, 'category' => 'gameplay', 'slug' => 'memory', 'name' => 'Memory', 'color' => '#a855f7'],
            ['id' => 36, 'category' => 'gameplay', 'slug' => 'mirror', 'name' => 'Mirror', 'color' => '#64748b'],
            ['id' => 37, 'category' => 'gameplay', 'slug' => 'nerve-control', 'name' => 'Nerve Control', 'color' => '#f97316'],
            ['id' => 38, 'category' => 'gameplay', 'slug' => 'slow-paced', 'name' => 'Slow-Paced', 'color' => '#10b981'],
            ['id' => 39, 'category' => 'gameplay', 'slug' => 'timings', 'name' => 'Timings', 'color' => '#eab308'],
            ['id' => 40, 'category' => 'gameplay', 'slug' => 'unbalanced', 'name' => 'Unbalanced', 'color' => '#e11d48'],
            ['id' => 41, 'category' => 'other', 'slug' => '2p', 'name' => '2P', 'color' => '#f97316'],
            ['id' => 42, 'category' => 'other', 'slug' => 'circles', 'name' => 'Circles', 'color' => '#ec4899'],
            ['id' => 43, 'category' => 'other', 'slug' => 'nong', 'name' => 'NONG', 'color' => '#a855f7'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function allLevels(): array
    {
        $tagIndex = [];
        foreach (self::defaultTags() as $t) {
            $tagIndex[$t['slug']] = $t;
        }
        $pickTags = static function (array $slugs) use ($tagIndex): array {
            $out = [];
            foreach ($slugs as $s) {
                if (isset($tagIndex[$s])) {
                    $out[] = $tagIndex[$s];
                }
            }
            return $out;
        };

        $raw = [
            [
                'id' => 101,
                'position' => 1,
                'name' => 'Tidal Wave',
                'creators' => ['OniLink'],
                'publisher' => 'OniLink',
                'verifier' => 'Zoink',
                'requirement' => 72,
                'level_id' => '86407629',
                'level_password' => 'Free Copy',
                'level_length' => 'XL (2m 58s)',
                'object_count' => 195420,
                'gd_version' => '2.1',
                'song' => 'Shiawase (VIP) — Dion Timmer',
                'song_id' => '1148421',
                'video_url' => 'https://www.youtube.com/watch?v=9fsZ014qB3s',
                'victor_count' => 4,
                'tags' => ['v2-1', 'xl', 'nong', 'wave', 'flow', 'overall'],
                'banner_static' => self::svgBanner('#0284c7', '#06b6d4', '#1e1b4b', false),
                'banner_animated' => self::svgBanner('#0284c7', '#22d3ee', '#0f172a', true),
                'description' => 'Beach-themed wave-heavy extreme demon with relentless high-speed transitions.',
            ],
            [
                'id' => 102,
                'position' => 2,
                'name' => 'Acheron',
                'creators' => ['ryamu', 'Riot', 'GrenadeOfTacos', 'Cersia'],
                'publisher' => 'ryamu',
                'verifier' => 'Zoink',
                'requirement' => 66,
                'level_id' => '73667628',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 13s)',
                'object_count' => 92400,
                'gd_version' => '2.1',
                'song' => 'Thermodynamix — dj-Nate',
                'song_id' => '541164',
                'video_url' => 'https://www.youtube.com/watch?v=sBKR6aUorzA',
                'victor_count' => 38,
                'tags' => ['v2-1', 'long', 'timings', 'ship', 'chokepoints', 'cube'],
                'banner_static' => self::svgBanner('#dc2626', '#7f1d1d', '#18181b', false),
                'banner_animated' => self::svgBanner('#ef4444', '#f97316', '#09090b', true),
                'description' => 'Tartarus sequel packed with tight ship corridors and fixed-hitbox timings.',
            ],
            [
                'id' => 103,
                'position' => 3,
                'name' => 'Avernus',
                'creators' => ['PockeWindfish', 'Bo', 'GiggsRH'],
                'publisher' => 'PockeWindfish',
                'verifier' => 'Zoink',
                'requirement' => 68,
                'level_id' => '89496627',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 25s)',
                'object_count' => 164800,
                'gd_version' => '2.1',
                'song' => 'Bury The Light (Remix)',
                'song_id' => '986320',
                'video_url' => 'https://www.youtube.com/watch?v=16Zh8hW0kI0',
                'victor_count' => 14,
                'tags' => ['v2-1', 'long', 'nong', 'wave', 'timings', 'chokepoints'],
                'banner_static' => self::svgBanner('#ea580c', '#991b1b', '#1c1917', false),
                'banner_animated' => null, // Static-only banner example
                'description' => 'Volcanic remake of The Golden featuring unforgiving fixed hitboxes.',
            ],
            [
                'id' => 107,
                'position' => 4,
                'name' => 'Silent Clubstep',
                'creators' => ['TheRealSailent', 'Paqoe'],
                'publisher' => 'TheRealSailent',
                'verifier' => 'Paqoe',
                'requirement' => 64,
                'level_id' => '4125776',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 28s)',
                'object_count' => 34800,
                'gd_version' => '1.9',
                'song' => 'Clubstep — DJ-Nate',
                'song_id' => '396093',
                'video_url' => 'https://www.youtube.com/watch?v=GR4G2q5q8nY',
                'victor_count' => 26,
                'tags' => ['v1-9', 'long', 'memory', 'ship', 'chokepoints', 'timings'],
                'banner_static' => self::svgBanner('#334155', '#0f172a', '#020617', false),
                'banner_animated' => null,
                'description' => 'Legendary formerly-impossible 1.9 demon with infamous duals and maze finale.',
            ],
            [
                'id' => 108,
                'position' => 6,
                'name' => 'Slaughterhouse',
                'creators' => ['icedcave', 'River', 'Iris'],
                'publisher' => 'icedcave',
                'verifier' => 'Doggie',
                'requirement' => 62,
                'level_id' => '27690100',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 08s)',
                'object_count' => 89500,
                'gd_version' => '2.1',
                'song' => 'Lost — Crim3s (NONG)',
                'song_id' => '832541',
                'video_url' => 'https://www.youtube.com/watch?v=kpcF1-d919g',
                'victor_count' => 68,
                'tags' => ['v2-1', 'long', 'nong', 'wave', 'chokepoints', 'fast-paced'],
                'banner_static' => self::svgBanner('#b91c1c', '#450a0a', '#09090b', false),
                'banner_animated' => null,
                'description' => 'Hell-themed brutal wave powerhouse with tight predrop ship timings.',
            ],
            [
                'id' => 109,
                'position' => 10,
                'name' => 'Kyouki',
                'creators' => ['Demishio'],
                'publisher' => 'Demishio',
                'verifier' => 'Demishio',
                'requirement' => 58,
                'level_id' => '86018142',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 20s)',
                'object_count' => 142000,
                'gd_version' => '2.1',
                'song' => 'Crazy — Creo',
                'song_id' => '856862',
                'video_url' => 'https://www.youtube.com/watch?v=K4z9Y5p8J1s',
                'victor_count' => 45,
                'tags' => ['v2-1', 'long', 'flow', 'fast-paced', 'wave', 'overall'],
                'banner_static' => self::svgBanner('#1d4ed8', '#6366f1', '#0f172a', false),
                'banner_animated' => null,
                'description' => 'Solo-built and solo-verified neon masterpiece packed with fast flow.',
            ],
            [
                'id' => 110,
                'position' => 24,
                'name' => 'Firework',
                'creators' => ['Trick', 'Vernam', 'CherryTeam'],
                'publisher' => 'Trick',
                'verifier' => 'Trick',
                'requirement' => 55,
                'level_id' => '75355586',
                'level_password' => 'Free Copy',
                'level_length' => 'XL (2m 11s)',
                'object_count' => 198400,
                'gd_version' => '2.1',
                'song' => 'Classical VIP — Nightkilla',
                'song_id' => '641172',
                'video_url' => 'https://www.youtube.com/watch?v=f3wP2y5r1xM',
                'victor_count' => 94,
                'tags' => ['v2-1', 'xl', 'timings', 'nerve-control', 'overall'],
                'banner_static' => self::svgBanner('#475569', '#6366f1', '#09090b', false),
                'banner_animated' => null,
                'description' => 'Monochrome endurance extreme testing precision timings and nerve control.',
            ],
            [
                'id' => 111,
                'position' => 50,
                'name' => 'Zodiac',
                'creators' => ['Bianox', 'Enlex', 'RicoLP', 'More'],
                'publisher' => 'Bianox',
                'verifier' => 'Technical',
                'requirement' => 52,
                'level_id' => '52374843',
                'level_password' => 'Free Copy',
                'level_length' => 'XXL (3m 08s)',
                'object_count' => 151000,
                'gd_version' => '2.1',
                'song' => 'Sphere — Creo',
                'song_id' => '753564',
                'video_url' => 'https://www.youtube.com/watch?v=8w2gT5b6x1E',
                'victor_count' => 185,
                'tags' => ['v2-1', 'xxl', 'nerve-control', 'overall', 'ship'],
                'banner_static' => self::svgBanner('#0d9488', '#2563eb', '#0f172a', false),
                'banner_animated' => null,
                'description' => 'Iconic 3-minute megacollab endurance test with iconic soundtrack.',
            ],
            [
                'id' => 104,
                'position' => 76,
                'name' => 'Limbo',
                'creators' => ['MindCap', 'More'],
                'publisher' => 'MindCap',
                'verifier' => 'BGram',
                'requirement' => 59,
                'level_id' => '86084399',
                'level_password' => 'Free Copy',
                'level_length' => 'XL (3m 04s)',
                'object_count' => 235000,
                'gd_version' => '2.1',
                'song' => 'Isolation — Nighthawk22',
                'song_id' => '459195',
                'video_url' => 'https://www.youtube.com/watch?v=ryBbuH_SPCs',
                'victor_count' => 87,
                'tags' => ['v2-1', 'xl', 'memory', 'duals', 'flow', 'overall'],
                'banner_static' => self::svgBanner('#7c3aed', '#ec4899', '#1e1b4b', false),
                'banner_animated' => self::svgBanner('#9333ea', '#f43f5e', '#0f0720', true),
                'description' => 'Iconic memory megacollab culminating in the rotating eight-key finale.',
            ],
            [
                'id' => 105,
                'position' => 152,
                'name' => 'Bloodlust',
                'creators' => ['Knobbelboy', 'More'],
                'publisher' => 'Knobbelboy',
                'verifier' => 'Knobbelboy',
                'requirement' => 100,
                'level_id' => '42584142',
                'level_password' => 'Free Copy',
                'level_length' => 'XL (2m 54s)',
                'object_count' => 126500,
                'gd_version' => '2.1',
                'song' => 'At the Speed of Light — Dimrain47',
                'song_id' => '467339',
                'video_url' => 'https://www.youtube.com/watch?v=52110796',
                'victor_count' => 290,
                'tags' => ['v2-1', 'xl', 'ship', 'wave', 'overall'],
                'banner_static' => self::svgBanner('#991b1b', '#be123c', '#14080e', false),
                'banner_animated' => null,
                'description' => 'Extended remake of Bloodbath — Legacy tier (#151+, 100% only points).',
            ],
            [
                'id' => 106,
                'position' => 255,
                'name' => 'Sonic Wave',
                'creators' => ['Cyclic', 'Sunix'],
                'publisher' => 'Sunix',
                'verifier' => 'Sunix',
                'requirement' => 100,
                'level_id' => '26681070',
                'level_password' => 'Free Copy',
                'level_length' => 'Long (1m 39s)',
                'object_count' => 41200,
                'gd_version' => '1.9',
                'song' => 'Sonic Blaster — F-777',
                'song_id' => '574484',
                'video_url' => 'https://www.youtube.com/watch?v=9x911991199',
                'victor_count' => 612,
                'tags' => ['v1-9', 'long', 'wave', 'chokepoints'],
                'banner_static' => self::svgBanner('#2563eb', '#38bdf8', '#0a192f', false),
                'banner_animated' => self::svgBanner('#3b82f6', '#22d3ee', '#020617', true),
                'description' => 'Classic Nine Circles wave gauntlet in the 251+ grouped decay tier.',
            ],
        ];

        $out = [];
        foreach ($raw as $item) {
            $pos = (int) $item['position'];
            $banner = LevelRepository::resolveBanner([
                'banner_url' => $item['banner_static'],
                'banner_animated_url' => $item['banner_animated'],
                'banner_position' => 'center',
            ]);
            $out[] = [
                'id' => $item['id'],
                'position' => $pos,
                'name' => $item['name'],
                'slug' => strtolower(str_replace(' ', '-', $item['name'])),
                'tier' => ScoringService::tierForRank($pos),
                'difficulty' => 'Extreme Demon',
                'requirement' => $item['requirement'],
                'creators' => $item['creators'],
                'publisher' => $item['publisher'],
                'publisher_user_id' => null,
                'verifier' => $item['verifier'],
                'verifier_user_id' => null,
                'video_url' => $item['video_url'],
                'thumbnail_url' => $item['banner_static'],
                'banner' => $banner,
                'level_id' => $item['level_id'],
                'level_password' => $item['level_password'],
                'level_length' => $item['level_length'],
                'object_count' => $item['object_count'],
                'gd_version' => $item['gd_version'],
                'song' => $item['song'],
            'song_id' => (string) ($item['song_id'] ?? ''),
                'description' => $item['description'],
                'victor_count' => $item['victor_count'],
                'enjoyment_avg' => round(7.2 + (($item['id'] * 13) % 24) / 10, 1),
                'score_full' => ScoringService::fullScore($pos),
                'score_list_percent' => ScoringService::listPercentScore($pos),
                'is_favorite' => false,
                'tags' => $pickTags($item['tags']),
                'url' => Config::url('demons/' . $pos) . '?demo=1',
            ];
        }

        return $out;
    }

    /**
     * Filter demo levels with the exact same query semantics as LevelRepository::search().
     *
     * @param array<string, mixed> $filters
     * @return array{db_connected: bool, demo: bool, items: list<array<string, mixed>>, total: int, page: int, per_page: int, has_more: bool}
     */
    public static function search(array $filters, int $page = 1, ?int $perPage = null): array
    {
        $items = self::allLevels();
        $tier = strtolower(trim((string) ($filters['tier'] ?? 'all')));
        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
        $creator = mb_strtolower(trim((string) ($filters['creator'] ?? '')), 'UTF-8');
        $verifier = mb_strtolower(trim((string) ($filters['verifier'] ?? '')), 'UTF-8');
        $rankMin = isset($filters['rank_min']) && is_numeric($filters['rank_min']) ? (int) $filters['rank_min'] : null;
        $rankMax = isset($filters['rank_max']) && is_numeric($filters['rank_max']) ? (int) $filters['rank_max'] : null;
        $vMin = isset($filters['victors_min']) && is_numeric($filters['victors_min']) ? (int) $filters['victors_min'] : null;
        $vMax = isset($filters['victors_max']) && is_numeric($filters['victors_max']) ? (int) $filters['victors_max'] : null;
        $tagSlugs = array_values(array_filter(explode(',', strtolower(trim((string) ($filters['tags'] ?? ''))))));
        $favOnly = !empty($filters['favorites']) && (string) $filters['favorites'] !== '0';
        $favIds = isset($filters['favorite_ids']) && is_array($filters['favorite_ids'])
            ? array_map('intval', $filters['favorite_ids'])
            : [];
        $compFilter = strtolower(trim((string) ($filters['completion_filter'] ?? 'all')));
        $demoUserCompleted = [1, 2, 3, 152]; // Sample completions for demo preview
        $demoClanCompleted = [1, 2, 3, 76, 152];

        $filtered = array_values(array_filter($items, static function (array $lv) use (
            $tier, $q, $creator, $verifier, $rankMin, $rankMax, $vMin, $vMax, $tagSlugs, $favOnly, $favIds,
            $compFilter, $demoUserCompleted, $demoClanCompleted
        ): bool {
            if ($tier !== 'all') {
                $pos = (int) $lv['position'];
                $inTier = match ($tier) {
                    'main' => $pos <= 75,
                    'extended' => $pos > 75 && $pos <= 150,
                    'advanced' => $pos > 150 && $pos <= 300,
                    'unbounded', 'legacy' => $pos > 300,
                    default => true,
                };
                if (!$inTier) {
                    return false;
                }
            }
            if ($q !== '') {
                $haystack = mb_strtolower(
                    $lv['name'] . ' ' . implode(' ', $lv['creators']) . ' ' . $lv['publisher'] . ' ' . $lv['verifier'] . ' ' . $lv['level_id'],
                    'UTF-8'
                );
                if (!str_contains($haystack, $q)) {
                    return false;
                }
            }
            if ($creator !== '') {
                $cHay = mb_strtolower(implode(' ', $lv['creators']) . ' ' . $lv['publisher'], 'UTF-8');
                if (!str_contains($cHay, $creator)) {
                    return false;
                }
            }
            if ($verifier !== '' && !str_contains(mb_strtolower($lv['verifier'], 'UTF-8'), $verifier)) {
                return false;
            }
            if ($rankMin !== null && $rankMin > 0 && $lv['position'] < $rankMin) {
                return false;
            }
            if ($rankMax !== null && $rankMax > 0 && $lv['position'] > $rankMax) {
                return false;
            }
            if ($vMin !== null && $lv['victor_count'] < $vMin) {
                return false;
            }
            if ($vMax !== null && $lv['victor_count'] > $vMax) {
                return false;
            }
            if ($tagSlugs !== []) {
                $lvTags = array_map(static fn (array $t): string => $t['slug'], $lv['tags']);
                foreach ($tagSlugs as $slug) {
                    if (!in_array($slug, $lvTags, true)) {
                        return false;
                    }
                }
            }
            if ($favOnly && !in_array((int) $lv['id'], $favIds, true)) {
                return false;
            }
            if ($compFilter === 'user_completed' && !in_array((int) $lv['position'], $demoUserCompleted, true)) {
                return false;
            }
            if ($compFilter === 'user_not_completed' && in_array((int) $lv['position'], $demoUserCompleted, true)) {
                return false;
            }
            if ($compFilter === 'clan_completed' && !in_array((int) $lv['position'], $demoClanCompleted, true)) {
                return false;
            }
            if ($compFilter === 'clan_not_completed' && in_array((int) $lv['position'], $demoClanCompleted, true)) {
                return false;
            }
            return true;
        }));

        $sort = strtolower(trim((string) ($filters['sort'] ?? 'rank_asc')));
        usort($filtered, static fn (array $a, array $b): int => match ($sort) {
            'rank_desc' => $b['position'] <=> $a['position'],
            'enjoyment_desc' => ((float) ($b['enjoyment_avg'] ?? 0)) <=> ((float) ($a['enjoyment_avg'] ?? 0)) ?: $a['position'] <=> $b['position'],
            'victors_desc' => $b['victor_count'] <=> $a['victor_count'] ?: $a['position'] <=> $b['position'],
            'name_asc' => strcasecmp($a['name'], $b['name']),
            default => $a['position'] <=> $b['position'],
        });

        $limit = max(1, $perPage ?? (int) Config::hostingLimit('ajax_page_size', 25));
        $page = max(1, $page);
        $offset = ($page - 1) * $limit;
        $slice = array_slice($filtered, $offset, $limit);

        return [
            'db_connected' => false,
            'demo' => true,
            'items' => $slice,
            'total' => count($filtered),
            'page' => $page,
            'per_page' => $limit,
            'has_more' => ($offset + count($slice)) < count($filtered),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByRank(int $rank): ?array
    {
        $all = self::allLevels();
        $foundIndex = null;
        foreach ($all as $idx => $lv) {
            if ((int) $lv['position'] === $rank) {
                $foundIndex = $idx;
                break;
            }
        }
        if ($foundIndex === null) {
            return null;
        }

        $level = $all[$foundIndex];
        $level['demo'] = true;
        $level['youtube_id'] = \App\Core\Security::extractYouTubeId($level['video_url']);
        $level['prev_rank'] = $foundIndex > 0 ? (int) $all[$foundIndex - 1]['position'] : null;
        $level['next_rank'] = isset($all[$foundIndex + 1]) ? (int) $all[$foundIndex + 1]['position'] : null;

        $level['position_history'] = [
            ['old_position' => null, 'new_position' => max(1, $rank), 'action' => 'added', 'note' => 'Placed on list', 'created_at' => '2024-02-18 12:00:00'],
            ['old_position' => max(1, $rank), 'new_position' => $rank + 1, 'action' => 'moved', 'note' => 'New top level placed above', 'created_at' => '2024-08-05 16:30:00'],
            ['old_position' => $rank + 1, 'new_position' => $rank, 'action' => 'moved', 'note' => 'Community re-evaluation', 'created_at' => '2025-01-12 09:15:00'],
        ];

        $level['community_rating'] = [
            'votes_count' => 12,
            'avg_gameplay' => 8.4,
            'avg_decoration' => 9.1,
            'avg_fun' => 7.8,
            'avg_overall' => 8.43,
            'can_vote' => false,
            'user_vote' => null,
        ];

        $myTagSlugs = array_map(static fn (array $t): string => $t['slug'], $level['tags']);
        $similar = [];
        foreach ($all as $other) {
            if ($other['id'] === $level['id']) {
                continue;
            }
            $otherSlugs = array_map(static fn (array $t): string => $t['slug'], $other['tags']);
            $shared = count(array_intersect($myTagSlugs, $otherSlugs));
            if ($shared > 0) {
                $similar[] = [
                    'id' => $other['id'],
                    'position' => $other['position'],
                    'name' => $other['name'],
                    'publisher' => $other['publisher'],
                    'shared_tags' => $shared,
                    'banner' => $other['banner'],
                    'url' => $other['url'],
                ];
            }
        }
        usort($similar, static fn (array $a, array $b): int => $b['shared_tags'] <=> $a['shared_tags'] ?: $a['position'] <=> $b['position']);
        $level['similar_levels'] = array_slice($similar, 0, 4);

        $level['records'] = [
            [
                'id' => 1,
                'user_id' => 1,
                'username' => 'zoink',
                'player_name' => $level['verifier'],
                'display_name' => $level['verifier'],
                'country_code' => 'US',
                'clan_tag' => 'TOP',
                'clan_slug' => 'top-players',
                'progress' => 100,
                'video_url' => $level['video_url'],
                'is_verifier_record' => 1,
                'created_at' => '2024-02-18 12:00:00',
            ],
            [
                'id' => 2,
                'user_id' => 2,
                'username' => 'trick',
                'player_name' => 'Trick',
                'display_name' => 'Trick',
                'country_code' => 'US',
                'clan_tag' => 'DLL',
                'clan_slug' => 'tdl-team',
                'progress' => 100,
                'video_url' => $level['video_url'],
                'is_verifier_record' => 0,
                'created_at' => '2024-05-03 19:40:00',
            ],
            [
                'id' => 3,
                'user_id' => 3,
                'username' => 'wpopoff',
                'player_name' => 'wPopoff',
                'display_name' => 'wPopoff',
                'country_code' => 'RU',
                'clan_tag' => 'TOP',
                'clan_slug' => 'top-players',
                'progress' => max($level['requirement'], 79),
                'video_url' => $level['video_url'],
                'is_verifier_record' => 0,
                'created_at' => '2025-01-20 14:10:00',
            ],
        ];

        return $level;
    }

    /**
     * Generate a crisp GD-inspired geometric banner (static or SMIL-animated for hover showcase).
     */
    private static function svgBanner(string $c1, string $c2, string $dark, bool $animated): string
    {
        $animWave = $animated
            ? '<animateTransform attributeName="transform" type="translate" values="0 0;-120 0;0 0" dur="3.4s" repeatCount="indefinite"/>'
            : '';
        $animPulse = $animated
            ? '<animate attributeName="r" values="42;78;42" dur="2.6s" repeatCount="indefinite"/>'
            : '';
        $animBar = $animated
            ? '<animate attributeName="x" values="-160;860" dur="2.2s" repeatCount="indefinite"/>'
            : '';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 180" preserveAspectRatio="xMidYMid slice">'
            . '<defs>'
            . '<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="' . $dark . '"/>'
            . '<stop offset="55%" stop-color="' . $c1 . '"/>'
            . '<stop offset="100%" stop-color="' . $c2 . '"/>'
            . '</linearGradient>'
            . '</defs>'
            . '<rect width="800" height="180" fill="url(#bg)"/>'
            . '<g opacity="0.26" stroke="#ffffff" stroke-width="2" fill="none">'
            . '<path d="M-80 145 L40 60 L160 145 L280 45 L400 145 L520 55 L640 145 L760 40 L880 145 L1000 55">' . $animWave . '</path>'
            . '<path d="M-40 165 L80 85 L200 165 L320 75 L440 165 L560 80 L680 165 L800 70 L920 165">' . $animWave . '</path>'
            . '</g>'
            . '<circle cx="620" cy="88" r="56" fill="#ffffff" opacity="0.16">' . $animPulse . '</circle>'
            . '<rect x="-160" y="0" width="120" height="180" fill="#ffffff" opacity="0.12" transform="skewX(-24)">' . $animBar . '</rect>'
            . '</svg>';

        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
}
