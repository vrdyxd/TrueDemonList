<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Security;

/**
 * Opt-in (?demo=1) showcase data for Phase 4 Social features:
 * Clans, Custom Lists, Achievements Showcase, and Sample Notifications.
 */
final class DemoSocialProvider
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function clans(): array
    {
        return [
            [
                'id' => 1,
                'rank' => 1,
                'name' => 'True DemonList Club',
                'tag' => 'DLL',
                'slug' => 'tdl-club',
                'description' => 'Flagship competitive community clan — open to top grinders across all timezones.',
                'accent_color' => '#6366f1',
                'join_policy' => 'application',
                'is_verified' => 1,
                'owner_username' => 'tdl_owner',
                'owner_display_name' => 'TDL Owner',
                'member_count' => 18,
                'total_points' => 14820.65,
                'avatar_resolved' => Security::monogramAvatarDataUri('DLL'),
                'url' => Config::url('clans/tdl-club?demo=1'),
            ],
            [
                'id' => 2,
                'rank' => 2,
                'name' => 'Top Verifiers',
                'tag' => 'TOP',
                'slug' => 'top-verifiers',
                'description' => 'Dedicated to verifying and conquering Main List extremes.',
                'accent_color' => '#f59e0b',
                'join_policy' => 'invite_only',
                'is_verified' => 1,
                'owner_username' => 'zoink',
                'owner_display_name' => 'Zoink',
                'member_count' => 9,
                'total_points' => 12190.50,
                'avatar_resolved' => Security::monogramAvatarDataUri('TOP'),
                'url' => Config::url('clans/top-verifiers?demo=1'),
            ],
            [
                'id' => 3,
                'rank' => 3,
                'name' => 'Nova Wave',
                'tag' => 'NOVA',
                'slug' => 'nova-wave',
                'description' => 'Open clan for Wave and Fast-Paced extreme enjoyers.',
                'accent_color' => '#06b6d4',
                'join_policy' => 'open',
                'is_verified' => 0,
                'owner_username' => 'wpopoff',
                'owner_display_name' => 'wPopoff',
                'member_count' => 24,
                'total_points' => 9840.20,
                'avatar_resolved' => Security::monogramAvatarDataUri('NOVA'),
                'url' => Config::url('clans/nova-wave?demo=1'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function clanBySlug(string $slug): ?array
    {
        $clans = self::clans();
        $found = null;
        foreach ($clans as $c) {
            if ($c['slug'] === $slug) {
                $found = $c;
                break;
            }
        }
        $found = $found ?? $clans[0];
        $found['demo'] = true;
        $found['can_manage'] = false;
        $found['is_owner'] = false;
        $found['viewer_membership'] = null;
        $found['pending_applications'] = [];
        $found['pending_invites'] = [];
        $found['members'] = array_map(static fn (array $p, int $idx): array => [
            'user_id' => $p['id'],
            'username' => $p['username'],
            'display_name' => $p['display_name'],
            'avatar_resolved' => $p['avatar_url'],
            'flag' => $p['flag'],
            'points' => $p['points'],
            'role' => $idx === 0 ? 'owner' : ($idx === 1 ? 'officer' : 'member'),
            'joined_at' => '2025-01-10',
        ], array_slice(DemoStatsProvider::players(), 0, 5), [0, 1, 2, 3, 4]);

        return $found;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function customLists(): array
    {
        return [
            [
                'id' => 1,
                'slug' => 'favorite-wave-levels',
                'title' => 'Favorite Wave Extremes',
                'description' => 'Community ranking of the cleanest high-speed wave gameplay on the list (for fun, 0 pts).',
                'visibility' => 'public',
                'is_featured' => 1,
                'views_count' => 340,
                'levels_count' => 4,
                'owner_user_id' => 1,
                'owner_name' => 'Zoink',
                'url' => Config::url('lists/favorite-wave-levels?demo=1'),
            ],
            [
                'id' => 2,
                'slug' => 'best-memory-demons',
                'title' => 'Iconic Memory & Flow Demons',
                'description' => 'A curated journey through the most memorable learny levels.',
                'visibility' => 'public',
                'is_featured' => 0,
                'views_count' => 185,
                'levels_count' => 3,
                'owner_user_id' => 5,
                'owner_name' => 'TDL Owner',
                'url' => Config::url('lists/best-memory-demons?demo=1'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function customListBySlug(string $slug): array
    {
        $lists = self::customLists();
        $found = $lists[0];
        foreach ($lists as $l) {
            if ($l['slug'] === $slug) {
                $found = $l;
                break;
            }
        }
        $demoLevels = DemoLevelProvider::allLevels();
        $found['demo'] = true;
        $found['is_owner'] = false;
        $found['available_demons'] = [];
        $found['levels'] = [];
        foreach (array_slice($demoLevels, 0, 4) as $i => $lv) {
            $found['levels'][] = [
                'entry_id' => $i + 1,
                'custom_position' => $i + 1,
                'demon_id' => $lv['id'],
                'official_rank' => $lv['position'],
                'name' => $lv['name'],
                'publisher' => $lv['publisher'],
                'verifier' => $lv['verifier'],
                'note' => $i === 0 ? 'Unmatched wave intensity' : '',
                'banner' => $lv['banner'],
                'official_url' => $lv['url'],
            ];
        }
        return $found;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function achievements(): array
    {
        return [
            ['id' => 1, 'slug' => 'first-blood', 'name' => 'First Blood', 'description' => 'Have your first record accepted on the list.', 'color' => '#22c55e', 'image_resolved' => null, 'holders_count' => 142, 'rarity_percent' => 64.5, 'is_owned' => true, 'is_active_badge' => false],
            ['id' => 2, 'slug' => 'demon-hunter', 'name' => 'Demon Hunter', 'description' => 'Complete 5 levels on the list at 100%.', 'color' => '#10b981', 'image_resolved' => null, 'holders_count' => 98, 'rarity_percent' => 44.5, 'is_owned' => true, 'is_active_badge' => false],
            ['id' => 3, 'slug' => 'extreme-grinder', 'name' => 'Extreme Grinder', 'description' => 'Complete 15 levels on the list at 100%.', 'color' => '#14b8a6', 'image_resolved' => null, 'holders_count' => 61, 'rarity_percent' => 27.7, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 4, 'slug' => 'list-veteran', 'name' => 'List Veteran', 'description' => 'Complete 30 levels on the list at 100%.', 'color' => '#0ea5e9', 'image_resolved' => null, 'holders_count' => 34, 'rarity_percent' => 15.5, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 5, 'slug' => 'centurion', 'name' => 'Centurion', 'description' => 'Complete 50 levels on the list at 100%.', 'color' => '#3b82f6', 'image_resolved' => null, 'holders_count' => 14, 'rarity_percent' => 6.4, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 6, 'slug' => 'extended-conqueror', 'name' => 'Extended Conqueror', 'description' => 'Beat a level ranked inside the Top 150.', 'color' => '#6366f1', 'image_resolved' => null, 'holders_count' => 88, 'rarity_percent' => 40.0, 'is_owned' => true, 'is_active_badge' => false],
            ['id' => 7, 'slug' => 'main-list-member', 'name' => 'Main List Member', 'description' => 'Beat a level ranked inside the Top 75.', 'color' => '#8b5cf6', 'image_resolved' => null, 'holders_count' => 52, 'rarity_percent' => 23.6, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 8, 'slug' => 'top-25-contender', 'name' => 'Top 25 Contender', 'description' => 'Beat a level ranked inside the Top 25.', 'color' => '#a855f7', 'image_resolved' => null, 'holders_count' => 29, 'rarity_percent' => 13.2, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 9, 'slug' => 'top-10-legend', 'name' => 'Top 10 Legend', 'description' => 'Beat a level ranked inside the Top 10.', 'color' => '#d946ef', 'image_resolved' => null, 'holders_count' => 16, 'rarity_percent' => 7.3, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 10, 'slug' => 'top-3-titan', 'name' => 'Top 3 Titan', 'description' => 'Beat a level ranked inside the Top 3.', 'color' => '#f43f5e', 'image_resolved' => null, 'holders_count' => 9, 'rarity_percent' => 4.1, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 11, 'slug' => 'list-legend', 'name' => 'List Legend', 'description' => 'Beat or verify the #1 demon on the list.', 'color' => '#f59e0b', 'image_resolved' => null, 'holders_count' => 4, 'rarity_percent' => 1.8, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 12, 'slug' => 'first-verification', 'name' => 'First Verification', 'description' => 'Verify an official level placed on the list.', 'color' => '#eab308', 'image_resolved' => null, 'holders_count' => 23, 'rarity_percent' => 10.5, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 13, 'slug' => 'master-verifier', 'name' => 'Master Verifier', 'description' => 'Verify 3 or more levels placed on the list.', 'color' => '#f97316', 'image_resolved' => null, 'holders_count' => 7, 'rarity_percent' => 3.2, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 14, 'slug' => 'list-creator', 'name' => 'List Creator', 'description' => 'Create or publish a level placed on the list.', 'color' => '#ec4899', 'image_resolved' => null, 'holders_count' => 31, 'rarity_percent' => 14.1, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 15, 'slug' => 'community-architect', 'name' => 'Community Architect', 'description' => 'Create or publish 3+ levels placed on the list.', 'color' => '#db2777', 'image_resolved' => null, 'holders_count' => 12, 'rarity_percent' => 5.5, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 16, 'slug' => 'wave-demon', 'name' => 'Wave Demon', 'description' => 'Complete 5 Wave-tagged extremes on the list.', 'color' => '#06b6d4', 'image_resolved' => null, 'holders_count' => 25, 'rarity_percent' => 11.4, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 17, 'slug' => 'ship-ace', 'name' => 'Ship Ace', 'description' => 'Complete 5 Ship-tagged extremes on the list.', 'color' => '#ec4899', 'image_resolved' => null, 'holders_count' => 21, 'rarity_percent' => 9.5, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 18, 'slug' => 'memory-savant', 'name' => 'Memory Savant', 'description' => 'Complete 3 Memory-tagged extremes on the list.', 'color' => '#a855f7', 'image_resolved' => null, 'holders_count' => 18, 'rarity_percent' => 8.2, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 19, 'slug' => 'endurance-runner', 'name' => 'Endurance Runner', 'description' => 'Complete 5 XL/XXL/XXL+ extremes on the list.', 'color' => '#ef4444', 'image_resolved' => null, 'holders_count' => 19, 'rarity_percent' => 8.6, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 20, 'slug' => 'timing-specialist', 'name' => 'Timing Specialist', 'description' => 'Complete 5 Timings-tagged extremes on the list.', 'color' => '#eab308', 'image_resolved' => null, 'holders_count' => 22, 'rarity_percent' => 10.0, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 21, 'slug' => 'pack-starter', 'name' => 'Pack Starter', 'description' => 'Complete your first approved level pack at 100%.', 'color' => '#38bdf8', 'image_resolved' => null, 'holders_count' => 45, 'rarity_percent' => 20.5, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 22, 'slug' => 'pack-master', 'name' => 'Pack Master', 'description' => 'Complete 5 approved level packs at 100%.', 'color' => '#6366f1', 'image_resolved' => null, 'holders_count' => 11, 'rarity_percent' => 5.0, 'is_owned' => false, 'is_active_badge' => false],
            ['id' => 23, 'slug' => 'clan-pioneer', 'name' => 'Clan Pioneer', 'description' => 'Join or found an active clan on the platform.', 'color' => '#4ade80', 'image_resolved' => null, 'holders_count' => 76, 'rarity_percent' => 34.5, 'is_owned' => true, 'is_active_badge' => false],
            ['id' => 24, 'slug' => 'roulette-champion', 'name' => 'Roulette Champion', 'description' => 'Reach 100% in a Classic Demonlist Roulette run.', 'color' => '#facc15', 'image_resolved' => null, 'holders_count' => 6, 'rarity_percent' => 2.7, 'is_owned' => false, 'is_active_badge' => false],
        ];
    }
}
