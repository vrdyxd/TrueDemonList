<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Session;

$siteName = (string) Config::get('list.name', 'True DemonList');
$tagline = (string) Config::get('list.tagline', __('home.subtitle'));
$stats = (array) ($homeStats ?? ['users' => 0, 'records' => 0, 'levels' => 0]);
$recentChangelog = (array) ($recentChangelog ?? []);
$staffList = (array) ($staffList ?? []);
$isDemo = !empty($isDemo);
$isLoggedIn = Session::userId() !== null;
?>

<?php if (!empty($sharedTheme)): ?>
    <div class="dll-shared-banner">
        <strong><?= e(__('theme.shared_banner', ['name' => (string) $sharedTheme['name']])) ?></strong>
        <div style="display: flex; gap: 8px;">
            <button type="button" id="dll-save-shared-theme-btn" class="dll-btn dll-btn-primary dll-btn-sm">
                <?= e(__('theme.apply_shared')) ?>
            </button>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('')) ?>"><?= e(__('common.reset')) ?></a>
        </div>
    </div>
<?php endif; ?>

<?php if ($isDemo): ?>
    <div class="dll-shared-banner">
        <span><?= e(__('list.demo_banner')) ?></span>
        <a class="dll-btn dll-btn-sm" href="<?= e(url('?demo=0')) ?>"><?= e(__('list.exit_demo')) ?></a>
    </div>
<?php endif; ?>

<!-- Hero Section (Photo 4 Layout) -->
<section class="dll-landing-hero">
    <h1 class="dll-landing-title"><?= e(__('home.hero_title')) ?></h1>
    <p class="dll-landing-sub"><?= e(__('home.hero_subtitle')) ?></p>

    <div class="dll-landing-cta-row">
        <a class="dll-btn dll-btn-primary dll-landing-cta-main" href="<?= e(nav_url('list')) ?>">
            <?= icon('list', 16) ?>
            <span><?= e(__('home.check_list')) ?></span>
        </a>
        <a class="dll-btn" href="<?= e(nav_url('submit?type=record')) ?>">
            <?= icon('send', 15) ?>
            <span><?= e(__('nav.submit_record')) ?></span>
        </a>
        <a class="dll-btn" href="<?= e(nav_url('submit?type=demon')) ?>">
            <?= icon('plus', 15) ?>
            <span><?= e(__('nav.submit_level')) ?></span>
        </a>
    </div>

    <div class="dll-landing-cta-row dll-landing-cta-sub">
        <?php if ($isLoggedIn): ?>
            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('players/' . (int) Session::userId())) ?>">
                <?= icon('user', 14) ?> <span><?= e(__('nav.profile')) ?></span>
            </a>
            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('todo')) ?>">
                <?= icon('bookmark', 14) ?> <span><?= e(__('nav.todo')) ?></span>
            </a>
        <?php else: ?>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('login')) ?>">
                <?= icon('log-in', 14) ?> <span><?= e(__('nav.login')) ?></span>
            </a>
            <a class="dll-btn dll-btn-sm" href="<?= e(url('register')) ?>">
                <?= icon('user-plus', 14) ?> <span><?= e(__('nav.register')) ?></span>
            </a>
        <?php endif; ?>
    </div>

    <!-- Live Stat Pills (direct from Database) -->
    <div class="dll-landing-stats">
        <a class="dll-landing-stat-pill" href="<?= e(nav_url('stats')) ?>">
            <?= icon('users', 16) ?>
            <strong><?= number_format((int) ($stats['users'] ?? 0)) ?></strong>
            <span><?= e(__('home.stat_users')) ?></span>
        </a>
        <a class="dll-landing-stat-pill" href="<?= e(nav_url('submit?type=record')) ?>">
            <?= icon('trophy', 16) ?>
            <strong><?= number_format((int) ($stats['records'] ?? 0)) ?></strong>
            <span><?= e(__('home.stat_records')) ?></span>
        </a>
        <a class="dll-landing-stat-pill" href="<?= e(nav_url('list')) ?>">
            <?= icon('layers', 16) ?>
            <strong><?= number_format((int) ($stats['levels'] ?? 0)) ?></strong>
            <span><?= e(__('home.stat_levels')) ?></span>
        </a>
    </div>
</section>

<!-- 4 Feature Cards -->
<section class="dll-landing-features">
    <a class="dll-card dll-landing-feat" href="<?= e(nav_url('list')) ?>">
        <div class="dll-landing-feat-icon"><?= icon('layers', 20) ?></div>
        <h3><?= e(__('home.feat_1_title')) ?></h3>
        <p class="dll-muted"><?= e(__('home.feat_1_desc')) ?></p>
    </a>
    <a class="dll-card dll-landing-feat" href="<?= e(nav_url('guidelines#profile-points')) ?>">
        <div class="dll-landing-feat-icon"><?= icon('chart', 20) ?></div>
        <h3><?= e(__('home.feat_2_title')) ?></h3>
        <p class="dll-muted"><?= e(__('home.feat_2_desc')) ?></p>
    </a>
    <a class="dll-card dll-landing-feat" href="<?= e(nav_url('roulette')) ?>">
        <div class="dll-landing-feat-icon"><?= icon('shuffle', 20) ?></div>
        <h3><?= e(__('home.feat_3_title')) ?></h3>
        <p class="dll-muted"><?= e(__('home.feat_3_desc')) ?></p>
    </a>
    <a class="dll-card dll-landing-feat" href="<?= e(nav_url('submit')) ?>">
        <div class="dll-landing-feat-icon"><?= icon('shield', 20) ?></div>
        <h3><?= e(__('home.feat_4_title')) ?></h3>
        <p class="dll-muted"><?= e(__('home.feat_4_desc')) ?></p>
    </a>
</section>

<!-- Bottom 2-Column Section: Changelog (left) & Staff without contacts/flags (right) -->
<section class="dll-landing-bottom">
    <div class="dll-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px;">
            <h2 style="margin: 0; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                <?= icon('history', 18) ?> <span><?= e(__('nav.changelog')) ?></span>
            </h2>
            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('changelog')) ?>"><?= e(__('home.view_all')) ?></a>
        </div>

        <?php if ($recentChangelog === []): ?>
            <p class="dll-muted" style="margin: 0;"><?= e(__('changelog.empty')) ?></p>
        <?php else: ?>
            <div class="dll-landing-feed">
                <?php foreach ($recentChangelog as $entry): ?>
                    <?php
                    $act = (string) ($entry['action'] ?? 'added');
                    $pillCls = match ($act) {
                        'added' => 'is-success',
                        'raised' => 'is-accent',
                        'lowered' => 'is-warn',
                        'swapped' => 'is-info',
                        'removed' => 'is-danger',
                        default => '',
                    };
                    ?>
                    <div class="dll-landing-feed-row">
                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; min-width: 0;">
                            <span class="dll-pill <?= $pillCls ?>"><?= e(__('changelog.action_' . $act)) ?></span>
                            <a href="<?= e((string) ($entry['url'] ?? nav_url('list'))) ?>" style="font-weight: 700;">
                                <?= e((string) $entry['demon_name']) ?>
                            </a>
                            <?php if (!empty($entry['note'])): ?>
                                <span class="dll-muted" style="font-size: 0.84rem;"><?= e((string) $entry['note']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size: 0.82rem; font-weight: 700; white-space: nowrap; color: var(--text-muted);">
                            <?php if ($entry['old_position'] !== null && $entry['new_position'] !== null): ?>
                                #<?= (int) $entry['old_position'] ?> &rarr; #<?= (int) $entry['new_position'] ?>
                            <?php elseif ($entry['new_position'] !== null): ?>
                                #<?= (int) $entry['new_position'] ?>
                            <?php else: ?>
                                <?= e((string) ($entry['date'] ?? '')) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="dll-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px;">
            <h2 style="margin: 0; font-size: 1.15rem; display: flex; align-items: center; gap: 8px;">
                <?= icon('users', 18) ?> <span><?= e(__('home.staff_title')) ?></span>
            </h2>
            <a class="dll-btn dll-btn-sm" href="<?= e(nav_url('contacts')) ?>"><?= e(__('nav.contacts')) ?></a>
        </div>

        <?php if ($staffList === []): ?>
            <p class="dll-muted" style="margin: 0;"><?= e(__('contacts.empty')) ?></p>
        <?php else: ?>
            <div class="dll-landing-staff">
                <?php foreach ($staffList as $idx => $m): ?>
                    <div class="dll-landing-staff-row">
                        <span class="dll-muted" style="font-size: 0.82rem; font-weight: 700; width: 24px; text-align: right;"><?= $idx + 1 ?>.</span>
                        <img class="dll-avatar-sm" src="<?= e((string) ($m['avatar_url'] ?? '')) ?>" alt="" loading="lazy" style="width: 30px; height: 30px;">
                        <?php if (!empty($m['profile_url'])): ?>
                            <a href="<?= e((string) $m['profile_url']) ?>" style="font-weight: 700; color: var(--text);"><?= e((string) $m['display_name']) ?></a>
                        <?php else: ?>
                            <strong style="color: var(--text);"><?= e((string) $m['display_name']) ?></strong>
                        <?php endif; ?>
                        <span class="dll-pill" style="margin-left: auto; font-size: 0.76rem;"><?= e((string) $m['role_label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
