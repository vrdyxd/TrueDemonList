<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Security;
use Throwable;

/**
 * Platform Expansion Service:
 *  - 1.3 Public Changelog & RSS Feed
 *  - 1.4 Head-to-Head Player Comparison (/compare)
 *  - 1.6 Roulette High Scores Leaderboard
 *  - 1.7 Upcoming / Unverified Demons (/upcoming)
 *  - 5.2 Global Ctrl+K Command Palette Search (/api/search)
 *  - 6.3 Dynamic SEO Sitemap & Robots.txt
 */
final class ExpansionService
{
    /**
     * 1.3 Public Changelog grouped by date.
     *
     * @return array{db_connected: bool, groups: array<string, list<array<string, mixed>>>}
     */
    public function changelog(bool $isDemo = false): array
    {
        if ($isDemo) {
            $today = date('Y-m-d');
            $prev = date('Y-m-d', strtotime('-5 days'));
            $older = date('Y-m-d', strtotime('-12 days'));
            return [
                'db_connected' => false,
                'groups' => [
                    $today => [
                        ['demon_name' => 'Tidal Wave', 'old_position' => 2, 'new_position' => 1, 'action' => 'swapped', 'note' => 'Swapped with Acheron (#1 / #2)', 'created_at' => $today . ' 16:00:00', 'url' => nav_url('demons/1')],
                        ['demon_name' => 'Nullscapes', 'old_position' => null, 'new_position' => 3, 'action' => 'added', 'note' => 'Placed at #3 after verification', 'created_at' => $today . ' 12:30:00', 'url' => nav_url('demons/3')],
                    ],
                    $prev => [
                        ['demon_name' => 'Avernus', 'old_position' => 6, 'new_position' => 3, 'action' => 'raised', 'note' => 'Raised above Silent Clubstep', 'created_at' => $prev . ' 18:10:00', 'url' => nav_url('demons/3')],
                        ['demon_name' => 'Bloodlust', 'old_position' => 145, 'new_position' => 152, 'action' => 'lowered', 'note' => 'Lowered to #152', 'created_at' => $prev . ' 15:00:00', 'url' => nav_url('demons/152')],
                    ],
                    $older => [
                        ['demon_name' => 'Tartarus', 'old_position' => 98, 'new_position' => 104, 'action' => 'lowered', 'note' => 'Moved down', 'created_at' => $older . ' 11:00:00', 'url' => nav_url('demons/104')],
                    ],
                ],
            ];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'groups' => []];
        }

        try {
            $rows = $pdo->query(
                'SELECT ph.id, ph.demon_id, ph.old_position, ph.new_position, ph.action, ph.note, ph.created_at,
                        d.name AS demon_name, d.position AS current_position,
                        u.username AS actor_username
                 FROM position_history ph
                 LEFT JOIN demons d ON d.id = ph.demon_id
                 LEFT JOIN users u ON u.id = ph.changed_by_user_id
                 ORDER BY ph.created_at DESC, ph.id DESC
                 LIMIT 160'
            )->fetchAll();

            $groups = [];
            foreach ($rows as $r) {
                $rawAct = strtolower(trim((string) ($r['action'] ?? '')));
                $oldP = $r['old_position'] !== null ? (int) $r['old_position'] : null;
                $newP = $r['new_position'] !== null ? (int) $r['new_position'] : null;

                // Strictly normalize to the 5 allowed actions: added, lowered, raised, swapped, removed
                if ($rawAct === 'removed' || $rawAct === 'deleted' || ($newP === null && $oldP !== null)) {
                    $act = 'removed';
                } elseif ($rawAct === 'added' || $rawAct === 'placed' || $oldP === null) {
                    $act = 'added';
                } elseif ($rawAct === 'swapped' || ($oldP !== null && $newP !== null && abs($newP - $oldP) === 1)) {
                    $act = 'swapped';
                } elseif ($oldP !== null && $newP !== null && $newP < $oldP) {
                    $act = 'raised';
                } elseif ($oldP !== null && $newP !== null && $newP > $oldP) {
                    $act = 'lowered';
                } else {
                    continue;
                }

                $r['action'] = $act;
                $r['demon_name'] = (string) ($r['demon_name'] ?: ('Level #' . ($newP ?? $oldP ?? 0)));
                $day = substr((string) $r['created_at'], 0, 10);
                $r['url'] = !empty($r['current_position'])
                    ? Config::url('demons/' . (int) $r['current_position'])
                    : Config::url('list');
                $groups[$day][] = $r;
            }
            return ['db_connected' => true, 'groups' => $groups];
        } catch (Throwable) {
            return ['db_connected' => false, 'groups' => []];
        }
    }

    public function changelogRss(bool $isDemo = false): string
    {
        $data = $this->changelog($isDemo);
        $siteTitle = (string) Config::get('list.name', 'True DemonList');
        $siteUrl = Config::publicUrl('');
        $itemsXml = '';

        foreach ($data['groups'] as $day => $entries) {
            foreach ($entries as $e) {
                $title = sprintf(
                    '%s (%s -> #%d)',
                    (string) $e['demon_name'],
                    $e['old_position'] !== null ? '#' . (int) $e['old_position'] : 'NEW',
                    (int) $e['new_position']
                );
                $link = Config::publicUrl(ltrim((string) ($e['url'] ?? ''), '/'));
                $desc = (string) ($e['note'] ?: strtoupper((string) $e['action']));
                $pubDate = gmdate(DATE_RSS, strtotime((string) $e['created_at']) ?: time());
                $itemsXml .= "    <item>\n"
                    . '      <title>' . htmlspecialchars($title, ENT_XML1, 'UTF-8') . "</title>\n"
                    . '      <link>' . htmlspecialchars($link, ENT_XML1, 'UTF-8') . "</link>\n"
                    . '      <description>' . htmlspecialchars($desc, ENT_XML1, 'UTF-8') . "</description>\n"
                    . '      <pubDate>' . $pubDate . "</pubDate>\n"
                    . "    </item>\n";
            }
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<rss version=\"2.0\">\n  <channel>\n"
            . '    <title>' . htmlspecialchars($siteTitle . ' Changelog', ENT_XML1, 'UTF-8') . "</title>\n"
            . '    <link>' . htmlspecialchars($siteUrl, ENT_XML1, 'UTF-8') . "</link>\n"
            . '    <description>Position updates and new placements on ' . htmlspecialchars($siteTitle, ENT_XML1, 'UTF-8') . "</description>\n"
            . $itemsXml
            . "  </channel>\n</rss>\n";
    }

    /**
     * 1.4 Head-to-Head Player Comparison (/compare?p1=...&p2=...).
     *
     * @return array<string, mixed>
     */
    public function comparePlayers(string $p1Query, string $p2Query, bool $isDemo = false): array
    {
        $p1 = null;
        $p2 = null;

        if ($isDemo) {
            $p1 = DemoStatsProvider::playerProfile($p1Query !== '' ? $p1Query : '1');
            $p2 = DemoStatsProvider::playerProfile($p2Query !== '' ? $p2Query : '2');
        } else {
            $svc = new PlayerProfileService();
            if ($p1Query !== '') $p1 = $svc->loadProfile($p1Query, null);
            if ($p2Query !== '') $p2 = $svc->loadProfile($p2Query, null);
        }

        if ($p1 === null || $p2 === null) {
            return ['ready' => false, 'p1' => $p1, 'p2' => $p2];
        }

        $extractBeaten = static function (array $prof): array {
            $map = [];
            $collect = static function (array $items) use (&$map): void {
                foreach ($items as $c) {
                    if (!is_array($c)) {
                        continue;
                    }
                    // Handle tier-grouped arrays like ['main' => [...], 'extended' => [...]]
                    if (!isset($c['position']) && !isset($c['name'])) {
                        foreach ($c as $sub) {
                            if (!is_array($sub) || !isset($sub['position'])) {
                                continue;
                            }
                            if ((int) ($sub['progress'] ?? 100) < 100) {
                                continue;
                            }
                            $key = (int) ($sub['demon_id'] ?? $sub['id'] ?? $sub['position']);
                            $map[$key] = [
                                'demon_id' => $key,
                                'position' => (int) $sub['position'],
                                'name' => (string) ($sub['name'] ?? ''),
                                'url' => (string) ($sub['url'] ?? nav_url('demons/' . (int) $sub['position'])),
                            ];
                        }
                        continue;
                    }
                    if ((int) ($c['progress'] ?? 100) < 100) {
                        continue;
                    }
                    $key = (int) ($c['demon_id'] ?? $c['id'] ?? $c['position']);
                    $map[$key] = [
                        'demon_id' => $key,
                        'position' => (int) $c['position'],
                        'name' => (string) ($c['name'] ?? ''),
                        'url' => (string) ($c['url'] ?? nav_url('demons/' . (int) $c['position'])),
                    ];
                }
            };
            $collect((array) ($prof['tabs']['completed'] ?? []));
            $collect((array) ($prof['tabs']['verified'] ?? []));
            uasort($map, static fn (array $a, array $b): int => (int) $a['position'] <=> (int) $b['position']);
            return $map;
        };

        $m1 = $extractBeaten($p1);
        $m2 = $extractBeaten($p2);

        $shared = array_values(array_intersect_key($m1, $m2));
        $only1 = array_values(array_diff_key($m1, $m2));
        $only2 = array_values(array_diff_key($m2, $m1));

        return [
            'ready' => true,
            'p1' => $p1,
            'p2' => $p2,
            'points_diff' => round((float) $p1['points'] - (float) $p2['points'], 2),
            'count1' => count($m1),
            'count2' => count($m2),
            'shared' => $shared,
            'only1' => $only1,
            'only2' => $only2,
        ];
    }

    /**
     * 1.6 Roulette Leaderboard + Score Saving.
     *
     * @return list<array<string, mixed>>
     */
    public function rouletteLeaderboard(string $sourceMode = '', bool $isDemo = false): array
    {
        if ($isDemo) {
            return [
                ['player_name' => 'Zoink', 'source_mode' => 'main', 'score_reached' => 100, 'levels_cleared' => 14, 'skips_used' => 0, 'created_at' => date('Y-m-d')],
                ['player_name' => 'wPopoff', 'source_mode' => 'main', 'score_reached' => 86, 'levels_cleared' => 11, 'skips_used' => 1, 'created_at' => date('Y-m-d')],
                ['player_name' => 'Trick', 'source_mode' => 'all', 'score_reached' => 72, 'levels_cleared' => 9, 'skips_used' => 0, 'created_at' => date('Y-m-d')],
            ];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return [];
        try {
            if ($sourceMode !== '') {
                $s = $pdo->prepare("SELECT * FROM roulette_runs WHERE source_mode = :m AND source_mode NOT LIKE 'hl_%' ORDER BY score_reached DESC, levels_cleared DESC, skips_used ASC LIMIT 25");
                $s->execute([':m' => $sourceMode]);
                return $s->fetchAll();
            }
            return $pdo->query("SELECT * FROM roulette_runs WHERE source_mode NOT LIKE 'hl_%' ORDER BY score_reached DESC, levels_cleared DESC, skips_used ASC LIMIT 25")->fetchAll();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function saveRouletteRun(?int $userId, string $playerName, string $sourceMode, int $scoreReached, int $levelsCleared, int $skipsUsed, ?string $seedCode = null): array
    {
        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['ok' => false, 'error' => 'Database unavailable.'];
        }
        $cleanName = trim($playerName);
        if ($cleanName === '') $cleanName = 'Guest';
        try {
            $pdo->prepare(
                'INSERT INTO roulette_runs (user_id, player_name, source_mode, score_reached, levels_cleared, skips_used, seed_code)
                 VALUES (:u, :p, :m, :sc, :lv, :sk, :sd)'
            )->execute([
                ':u' => $userId,
                ':p' => mb_substr($cleanName, 0, 64, 'UTF-8'),
                ':m' => mb_substr(trim($sourceMode) ?: 'main', 0, 64, 'UTF-8'),
                ':sc' => max(1, min(100, $scoreReached)),
                ':lv' => max(0, min(500, $levelsCleared)),
                ':sk' => max(0, min(100, $skipsUsed)),
                ':sd' => $seedCode ? mb_substr($seedCode, 0, 32, 'UTF-8') : null,
            ]);
            return ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Pending List: verified levels queued for imminent placement on the list.
     *
     * @return array{db_connected: bool, items: list<array<string, mixed>>, submissions: list<array<string, mixed>>}
     */
    public function pendingLevels(bool $isDemo = false): array
    {
        if ($isDemo) {
            $items = [
                [
                    'id' => 1,
                    'name' => 'Amethyst',
                    'creators' => 'iMist, Mist & more',
                    'publisher' => 'iMist',
                    'verifier' => 'wPopoff',
                    'level_id' => '119550490',
                    'level_password' => 'Free Copy',
                    'level_length' => 'Long (1m 32s)',
                    'object_count' => 182400,
                    'gd_version' => '2.2',
                    'song' => 'Amethyst Theme (NONG)',
                    'song_id' => '1248520',
                    'description' => 'Crystal-themed extreme demon verified by wPopoff, currently awaiting final placement vote.',
                    'expected_rank' => '#1–#2',
                    'expected_position' => 1,
                    'status' => 'placing_soon',
                    'video_url' => 'https://www.youtube.com/watch?v=9fsZ014qB3s',
                    'banner_url' => null,
                    'eta_label' => 'Next list update',
                    'notes' => 'Verified and waiting for final staff placement vote.',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                [
                    'id' => 2,
                    'name' => 'Thinking Space II',
                    'creators' => 'CairoX, Atomic & more',
                    'publisher' => 'CairoX',
                    'verifier' => 'Zoink',
                    'level_id' => '119544028',
                    'level_password' => 'Free Copy',
                    'level_length' => 'Long (1m 18s)',
                    'object_count' => 146000,
                    'gd_version' => '2.2',
                    'song' => 'At the Speed of Light (Remix)',
                    'song_id' => '467339',
                    'description' => 'Direct sequel to Thinking Space featuring brutal tight timings and high-speed wave corridors.',
                    'expected_rank' => '#1–#3',
                    'expected_position' => 2,
                    'status' => 'voting',
                    'video_url' => 'https://www.youtube.com/watch?v=sBKR6aUorzA',
                    'banner_url' => null,
                    'eta_label' => 'In staff voting',
                    'notes' => 'Top contender under opinion poll with top players.',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                [
                    'id' => 3,
                    'name' => 'Flamewall',
                    'creators' => 'Narwall',
                    'publisher' => 'Narwall',
                    'verifier' => 'Cuatrocientos',
                    'level_id' => '112004501',
                    'level_password' => 'Free Copy',
                    'level_length' => 'XXL+ (7m 05s)',
                    'object_count' => 245000,
                    'gd_version' => '2.2',
                    'song' => 'Flamewall — Camellia',
                    'song_id' => '1086242',
                    'description' => 'Seven-minute endurance extreme demon requiring immense nerve control from start to finish.',
                    'expected_rank' => '#4–#8',
                    'expected_position' => 5,
                    'status' => 'queued',
                    'video_url' => 'https://www.youtube.com/watch?v=16Zh8hW0kI0',
                    'banner_url' => null,
                    'eta_label' => 'Soon',
                    'notes' => 'XXL endurance extreme demon queued for placement.',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
            ];
            return ['db_connected' => false, 'items' => array_map([$this, 'hydrateExtraLevel'], $items), 'submissions' => []];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return ['db_connected' => false, 'items' => [], 'submissions' => []];
        }

        $items = [];
        try {
            $rows = $pdo->query(
                "SELECT * FROM pending_levels
                 WHERE status <> 'placed'
                 ORDER BY FIELD(status, 'placing_soon', 'voting', 'queued'), sort_order ASC, expected_position ASC, id DESC"
            )->fetchAll();
            $items = array_map([$this, 'hydrateExtraLevel'], $rows);
        } catch (Throwable) {
            $items = [];
        }

        $submissions = [];
        try {
            $submissions = $pdo->query(
                "SELECT id, demon_name, publisher, difficulty, video_url, notes, created_at
                 FROM submissions
                 WHERE type = 'demon' AND status = 'pending'
                 ORDER BY created_at DESC
                 LIMIT 25"
            )->fetchAll();
        } catch (Throwable) {
            $submissions = [];
        }

        return ['db_connected' => true, 'items' => $items, 'submissions' => $submissions];
    }

    /**
     * Load a single Pending Level detail payload (/pending/:id).
     *
     * @return array<string, mixed>|null
     */
    public function findPendingById(int $id, bool $isDemo = false): ?array
    {
        $items = $this->pendingLevels($isDemo)['items'];
        foreach ($items as $idx => $item) {
            if ((int) $item['id'] === $id) {
                $item['prev_id'] = isset($items[$idx - 1]) ? (int) $items[$idx - 1]['id'] : null;
                $item['next_id'] = isset($items[$idx + 1]) ? (int) $items[$idx + 1]['id'] : null;
                $item['list_index'] = $idx + 1;
                return $item;
            }
        }
        return null;
    }

    /**
     * 1.7 Upcoming / Unverified Demons.
     *
     * @return array{db_connected: bool, items: list<array<string, mixed>>}
     */
    public function upcomingDemons(bool $isDemo = false): array
    {
        if ($isDemo) {
            $items = [
                [
                    'id' => 1,
                    'name' => 'Grief',
                    'creators' => 'icedcave, Cersia & more',
                    'publisher' => 'icedcave',
                    'verifier' => 'Doggie',
                    'wr_percent' => 83,
                    'wr_holder' => 'Doggie',
                    'expected_rank' => 'Top 1',
                    'level_id' => '98765432',
                    'level_password' => 'N/A',
                    'level_length' => 'XL (2m 44s)',
                    'object_count' => 210000,
                    'gd_version' => '2.2',
                    'song' => 'Stalemate — KzX (Remix)',
                    'song_id' => '641172',
                    'description' => 'Remake of the historic impossible level Slaughterhouse, currently undergoing verification by Doggie.',
                    'status' => 'verifying',
                    'video_url' => 'https://www.youtube.com/watch?v=9fsZ014qB3s',
                    'banner_url' => null,
                    'notes' => 'Historic Top 1 verifier grind.',
                ],
                [
                    'id' => 2,
                    'name' => 'Vehemence',
                    'creators' => 'Wargack & more',
                    'publisher' => 'Wargack',
                    'verifier' => 'wPopoff',
                    'wr_percent' => 76,
                    'wr_holder' => 'wPopoff',
                    'expected_rank' => 'Top 1–2',
                    'level_id' => '',
                    'level_password' => 'N/A',
                    'level_length' => 'XL (2m 12s)',
                    'object_count' => 178500,
                    'gd_version' => '2.2',
                    'song' => 'Vehemence OST',
                    'song_id' => '1175420',
                    'description' => 'Intense dark-crimson megacollab centered around extreme wave precision and nerve-wracking chokepoints.',
                    'status' => 'verifying',
                    'video_url' => 'https://www.youtube.com/watch?v=sBKR6aUorzA',
                    'banner_url' => null,
                    'notes' => 'Extreme wave & timings.',
                ],
                [
                    'id' => 3,
                    'name' => 'Heliopolis',
                    'creators' => 'MindCap & more',
                    'publisher' => 'MindCap',
                    'verifier' => 'TBA',
                    'wr_percent' => 54,
                    'wr_holder' => 'Open',
                    'expected_rank' => 'Top 5',
                    'level_id' => '',
                    'level_password' => 'N/A',
                    'level_length' => 'XL (2m 50s)',
                    'object_count' => 260000,
                    'gd_version' => '2.2',
                    'song' => 'Heliopolis Theme',
                    'song_id' => '1209815',
                    'description' => '2.2 visual spectacle with layered effects and high-difficulty memory transitions.',
                    'status' => 'decorating',
                    'video_url' => 'https://www.youtube.com/watch?v=ryBbuH_SPCs',
                    'banner_url' => null,
                    'notes' => '2.2 visual showcase.',
                ],
            ];
            return ['db_connected' => false, 'items' => array_map([$this, 'hydrateExtraLevel'], $items)];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return ['db_connected' => false, 'items' => []];
        try {
            $rows = $pdo->query('SELECT * FROM upcoming_demons ORDER BY sort_order ASC, wr_percent DESC, id DESC')->fetchAll();
            return ['db_connected' => true, 'items' => array_map([$this, 'hydrateExtraLevel'], $rows)];
        } catch (Throwable) {
            return ['db_connected' => false, 'items' => []];
        }
    }

    /**
     * Load a single Upcoming Level detail payload (/upcoming/:id).
     *
     * @return array<string, mixed>|null
     */
    public function findUpcomingById(int $id, bool $isDemo = false): ?array
    {
        $items = $this->upcomingDemons($isDemo)['items'];
        foreach ($items as $idx => $item) {
            if ((int) $item['id'] === $id) {
                $item['prev_id'] = isset($items[$idx - 1]) ? (int) $items[$idx - 1]['id'] : null;
                $item['next_id'] = isset($items[$idx + 1]) ? (int) $items[$idx + 1]['id'] : null;
                $item['list_index'] = $idx + 1;
                return $item;
            }
        }
        return null;
    }

    /**
     * Hydrate an Upcoming or Pending row with YouTube ID, thumbnail, banner, and parsed creators list.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrateExtraLevel(array $row): array
    {
        $vid = (string) ($row['video_url'] ?? '');
        $ytId = null;
        if ($vid !== '' && preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/', $vid, $m) === 1) {
            $ytId = $m[1];
        }
        $row['youtube_id'] = $ytId;
        $row['thumbnail_url'] = !empty($row['banner_url'])
            ? (string) $row['banner_url']
            : ($ytId !== null ? 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg' : null);
        $row['banner'] = LevelRepository::resolveBanner([
            'banner_url' => $row['banner_url'] ?? null,
            'banner_animated_url' => $row['banner_animated_url'] ?? null,
            'banner_position' => $row['banner_position'] ?? 'center',
        ]);
        $rawCreators = trim((string) ($row['creators'] ?? ''));
        $creatorsList = $rawCreators !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/[,&]+/', $rawCreators) ?: []), static fn (string $s): bool => $s !== '' && strcasecmp($s, 'more') !== 0))
            : [];
        $row['creators_list'] = $creatorsList;
        return $row;
    }

    /**
     * Public Staff Contacts list ordered top-to-bottom: Leader -> List Admin -> List Editor -> List Helper.
     * Strictly excludes Exposers.
     *
     * @return list<array<string, mixed>>
     */
    public function staffContacts(bool $isDemo = false): array
    {
        $contactCfg = (array) Config::get('list.contact', []);
        $fallbackLeader = [
            'id' => null,
            'username' => strtolower(preg_replace('/[^a-z0-9_]/i', '', (string) ($contactCfg['creator_name'] ?? 'owner')) ?: 'owner'),
            'display_name' => (string) ($contactCfg['creator_name'] ?? 'List Owner'),
            'role' => 'owner',
            'role_label' => 'Leader',
            'country_code' => 'RU',
            'avatar_url' => null,
            'telegram_url' => (string) ($contactCfg['telegram_url'] ?? ''),
            'vk_url' => (string) ($contactCfg['vk_url'] ?? ''),
            'discord_handle' => (string) ($contactCfg['discord_handle'] ?? ''),
            'discord_url' => (string) ($contactCfg['discord_url'] ?? ''),
        ];

        if ($isDemo) {
            return [
                $fallbackLeader,
                [
                    'id' => 1,
                    'username' => 'zoink',
                    'display_name' => 'Zoink',
                    'role' => 'admin',
                    'role_label' => 'List Admin',
                    'country_code' => 'US',
                    'avatar_url' => null,
                    'telegram_url' => 'https://t.me/zoinkgd',
                    'vk_url' => '',
                    'discord_handle' => 'zoink',
                    'discord_url' => '',
                ],
                [
                    'id' => 2,
                    'username' => 'trick',
                    'display_name' => 'Trick',
                    'role' => 'moderator',
                    'role_label' => 'List Editor',
                    'country_code' => 'US',
                    'avatar_url' => null,
                    'telegram_url' => 'https://t.me/trickgd',
                    'vk_url' => '',
                    'discord_handle' => 'trickgd',
                    'discord_url' => '',
                ],
                [
                    'id' => 4,
                    'username' => 'cinci',
                    'display_name' => 'Cinci',
                    'role' => 'helper',
                    'role_label' => 'List Helper',
                    'country_code' => 'RU',
                    'avatar_url' => null,
                    'telegram_url' => 'https://t.me/cincigd',
                    'vk_url' => 'https://vk.com/cincigd',
                    'discord_handle' => 'cinci',
                    'discord_url' => '',
                ],
            ];
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) {
            return [$fallbackLeader];
        }

        $roleDefaults = [
            'owner' => 'Leader',
            'admin' => 'List Admin',
            'list_editor' => 'List Editor',
            'moderator' => 'List Editor',
            'list_helper' => 'List Helper',
            'helper' => 'List Helper',
        ];

        try {
            $rows = $pdo->query(
                "SELECT id, username, display_name, role, country_code, avatar_url, discord_user_id, discord_avatar,
                        discord_username, telegram_username,
                        contact_telegram, contact_discord, contact_vk, contact_role_label, show_in_contacts
                 FROM users
                 WHERE is_banned = 0
                   AND role IN ('owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper')
                   AND COALESCE(show_in_contacts, 1) = 1
                 ORDER BY FIELD(role, 'owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper'), points DESC, id ASC"
            )->fetchAll();
        } catch (Throwable) {
            // Fallback when migration 009 has not run yet
            try {
                $rows = $pdo->query(
                    "SELECT id, username, display_name, role, country_code, avatar_url, discord_user_id, discord_avatar,
                            discord_username, telegram_username
                     FROM users
                     WHERE is_banned = 0
                       AND role IN ('owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper')
                     ORDER BY FIELD(role, 'owner', 'admin', 'list_editor', 'moderator', 'list_helper', 'helper'), points DESC, id ASC"
                )->fetchAll();
            } catch (Throwable) {
                return [$fallbackLeader];
            }
        }

        if ($rows === []) {
            return [$fallbackLeader];
        }

        $out = [];
        foreach ($rows as $r) {
            $role = (string) ($r['role'] ?? 'helper');
            $customLabel = trim((string) ($r['contact_role_label'] ?? ''));
            if (stripos($customLabel, 'exposer') !== false) {
                continue;
            }
            $tg = trim((string) ($r['contact_telegram'] ?? ''));
            if ($tg === '' && !empty($r['telegram_username'])) {
                $tg = 'https://t.me/' . ltrim((string) $r['telegram_username'], '@');
            }
            $dcRaw = trim((string) ($r['contact_discord'] ?? ''));
            if ($dcRaw === '' && !empty($r['discord_username'])) {
                $dcRaw = (string) $r['discord_username'];
            }
            $dcUrl = str_starts_with($dcRaw, 'https://') ? $dcRaw : '';
            $dcHandle = $dcUrl !== '' ? 'Discord' : $dcRaw;

            $out[] = [
                'id' => (int) $r['id'],
                'username' => (string) $r['username'],
                'display_name' => AuthService::displayName($r),
                'role' => $role,
                'role_label' => $roleDefaults[$role] ?? 'List Helper',
                'country_code' => $r['country_code'] ?? null,
                'avatar_url' => Security::resolveAvatarUrl($r),
                'telegram_url' => $tg,
                'vk_url' => trim((string) ($r['contact_vk'] ?? '')),
                'discord_handle' => $dcHandle,
                'discord_url' => $dcUrl,
            ];
        }

        return $out !== [] ? $out : [$fallbackLeader];
    }

    /**
     * Level vs Level Comparison (/compare-levels).
     *
     * @return array<string, mixed>
     */
    public function compareLevels(int $rank1, int $rank2, bool $isDemo = false): array
    {
        if ($rank1 <= 0 || $rank2 <= 0) {
            return ['ready' => false];
        }
        $repo = new LevelRepository();
        $l1 = $isDemo ? DemoLevelProvider::findByRank($rank1) : $repo->findByRank($rank1);
        $l2 = $isDemo ? DemoLevelProvider::findByRank($rank2) : $repo->findByRank($rank2);
        if ($l1 === null || $l2 === null) {
            return ['ready' => false];
        }

        $both = [];
        if ($isDemo) {
            $both = [
                ['id' => 1, 'display_name' => 'Zoink', 'country_code' => 'US', 'points' => 4250.5],
                ['id' => 2, 'display_name' => 'Trick', 'country_code' => 'US', 'points' => 3890.0],
            ];
        } else {
            $pdo = Database::tryConnection();
            if ($pdo !== null) {
                try {
                    $q = $pdo->prepare(
                        'SELECT u.id, u.username, u.display_name, u.country_code, u.points
                         FROM users u
                         WHERE u.is_banned = 0
                           AND (EXISTS(SELECT 1 FROM completions c1 WHERE c1.user_id = u.id AND c1.demon_id = :d1 AND c1.progress >= 100) OR :v1 = u.id)
                           AND (EXISTS(SELECT 1 FROM completions c2 WHERE c2.user_id = u.id AND c2.demon_id = :d2 AND c2.progress >= 100) OR :v2 = u.id)
                         ORDER BY u.points DESC
                         LIMIT 50'
                    );
                    $q->execute([
                        ':d1' => (int) $l1['id'],
                        ':v1' => (int) ($l1['verifier_user_id'] ?? 0),
                        ':d2' => (int) $l2['id'],
                        ':v2' => (int) ($l2['verifier_user_id'] ?? 0),
                    ]);
                    foreach ($q->fetchAll() as $r) {
                        $both[] = [
                            'id' => (int) $r['id'],
                            'display_name' => AuthService::displayName($r),
                            'country_code' => $r['country_code'] ?? null,
                            'points' => (float) ($r['points'] ?? 0),
                        ];
                    }
                } catch (Throwable) {
                }
            }
        }

        return ['ready' => true, 'l1' => $l1, 'l2' => $l2, 'both_victors' => $both];
    }

    /**
     * 5.2 Global Command Palette Search (/api/search?q=...).
     *
     * @return list<array{label: string, items: list<array{title: string, meta?: string, url: string}>}>
     */
    public function globalSearch(string $query, bool $isDemo = false): array
    {
        $q = trim($query);
        $groups = [];

        // Quick navigation pages always appear when query is empty or matches
        $quickPages = [
            ['title' => __('nav.main_list'), 'meta' => 'Page', 'url' => nav_url('list')],
            ['title' => __('nav.pending_list'), 'meta' => 'Page', 'url' => nav_url('pending')],
            ['title' => __('nav.stats_viewer'), 'meta' => 'Page', 'url' => nav_url('stats')],
            ['title' => __('nav.compare'), 'meta' => 'Page', 'url' => nav_url('compare')],
            ['title' => __('nav.clans'), 'meta' => 'Page', 'url' => nav_url('clans')],
            ['title' => __('nav.custom_lists'), 'meta' => 'Page', 'url' => nav_url('lists')],
            ['title' => __('nav.upcoming'), 'meta' => 'Page', 'url' => nav_url('upcoming')],
            ['title' => __('nav.changelog'), 'meta' => 'Page', 'url' => nav_url('changelog')],
            ['title' => __('nav.roulette'), 'meta' => 'Page', 'url' => nav_url('roulette')],
            ['title' => __('nav.themes_gallery'), 'meta' => 'Page', 'url' => nav_url('themes')],
            ['title' => __('nav.submit_record'), 'meta' => 'Page', 'url' => Config::url('submit')],
        ];

        if ($q === '') {
            return [['label' => __('nav.explore'), 'items' => $quickPages]];
        }

        $qLower = mb_strtolower($q, 'UTF-8');
        $matchedPages = array_values(array_filter($quickPages, static fn (array $p): bool => str_contains(mb_strtolower($p['title'], 'UTF-8'), $qLower)));
        if ($matchedPages !== []) {
            $groups[] = ['label' => __('nav.explore'), 'items' => $matchedPages];
        }

        if ($isDemo) {
            $lvMatches = [];
            foreach (DemoLevelProvider::allLevels() as $lv) {
                if (str_contains(mb_strtolower($lv['name'], 'UTF-8'), $qLower) || str_contains((string) $lv['position'], $qLower)) {
                    $lvMatches[] = ['title' => '#' . $lv['position'] . ' ' . $lv['name'], 'meta' => $lv['publisher'], 'url' => $lv['url']];
                }
            }
            if ($lvMatches !== []) $groups[] = ['label' => __('nav.main_list'), 'items' => array_slice($lvMatches, 0, 6)];

            $plMatches = [];
            foreach (DemoStatsProvider::players() as $pl) {
                if (str_contains(mb_strtolower($pl['display_name'], 'UTF-8'), $qLower)) {
                    $plMatches[] = ['title' => $pl['display_name'], 'meta' => number_format((float) $pl['points'], 1) . ' pts', 'url' => $pl['url']];
                }
            }
            if ($plMatches !== []) $groups[] = ['label' => __('stats.tab_players'), 'items' => array_slice($plMatches, 0, 5)];
            return $groups;
        }

        $pdo = Database::tryConnection();
        if ($pdo === null) return $groups;

        try {
            $like = '%' . $q . '%';
            $ls = $pdo->prepare('SELECT position, name, publisher FROM demons WHERE name LIKE :q1 OR publisher LIKE :q2 OR level_id LIKE :q3 ORDER BY position ASC LIMIT 6');
            $ls->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
            $lItems = [];
            foreach ($ls->fetchAll() as $r) {
                $lItems[] = ['title' => '#' . (int) $r['position'] . ' ' . (string) $r['name'], 'meta' => (string) $r['publisher'], 'url' => Config::url('demons/' . (int) $r['position'])];
            }
            if ($lItems !== []) $groups[] = ['label' => __('nav.main_list'), 'items' => $lItems];

            $ps = $pdo->prepare('SELECT id, username, display_name, points FROM users WHERE is_banned = 0 AND (username LIKE :q1 OR display_name LIKE :q2) ORDER BY points DESC LIMIT 5');
            $ps->execute([':q1' => $like, ':q2' => $like]);
            $pItems = [];
            foreach ($ps->fetchAll() as $r) {
                $pItems[] = ['title' => AuthService::displayName($r), 'meta' => number_format((float) $r['points'], 2) . ' pts', 'url' => Config::url('players/' . (int) $r['id'])];
            }
            if ($pItems !== []) $groups[] = ['label' => __('stats.tab_players'), 'items' => $pItems];

            $cs = $pdo->prepare('SELECT slug, tag, name FROM clans WHERE name LIKE :q1 OR tag LIKE :q2 LIMIT 5');
            $cs->execute([':q1' => $like, ':q2' => $like]);
            $cItems = [];
            foreach ($cs->fetchAll() as $r) {
                $cItems[] = ['title' => '[' . (string) $r['tag'] . '] ' . (string) $r['name'], 'meta' => 'Clan', 'url' => Config::url('clans/' . (string) $r['slug'])];
            }
            if ($cItems !== []) $groups[] = ['label' => __('nav.clans'), 'items' => $cItems];
        } catch (Throwable) {
        }

        return $groups;
    }

    /**
     * 6.3 Dynamic SEO Sitemap XML (cached in FileCache).
     */
    public function sitemapXml(): string
    {
        $cache = new FileCache();
        $cached = $cache->get('seo_sitemap_xml');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $urls = [
            Config::publicUrl(''),
            Config::publicUrl('extended'),
            Config::publicUrl('legacy'),
            Config::publicUrl('stats'),
            Config::publicUrl('packs'),
            Config::publicUrl('clans'),
            Config::publicUrl('lists'),
            Config::publicUrl('achievements'),
            Config::publicUrl('upcoming'),
            Config::publicUrl('changelog'),
            Config::publicUrl('compare'),
            Config::publicUrl('themes'),
            Config::publicUrl('guidelines'),
        ];

        $pdo = Database::tryConnection();
        if ($pdo !== null) {
            try {
                foreach ($pdo->query('SELECT position FROM demons ORDER BY position ASC LIMIT 500')->fetchAll() as $d) {
                    $urls[] = Config::publicUrl('demons/' . (int) $d['position']);
                }
                foreach ($pdo->query('SELECT id FROM users WHERE is_banned = 0 AND points > 0 ORDER BY points DESC LIMIT 300')->fetchAll() as $u) {
                    $urls[] = Config::publicUrl('players/' . (int) $u['id']);
                }
                foreach ($pdo->query('SELECT slug FROM clans ORDER BY created_at DESC LIMIT 150')->fetchAll() as $c) {
                    $urls[] = Config::publicUrl('clans/' . (string) $c['slug']);
                }
            } catch (Throwable) {
            }
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . htmlspecialchars($u, ENT_XML1, 'UTF-8') . "</loc></url>\n";
        }
        $xml .= "</urlset>\n";
        $cache->set('seo_sitemap_xml', $xml, 600);
        return $xml;
    }

    public function robotsTxt(): string
    {
        return "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\nDisallow: /install/\nSitemap: "
            . Config::publicUrl('sitemap.xml') . "\n";
    }
}
