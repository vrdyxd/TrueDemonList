<?php
declare(strict_types=1);

use App\Core\Config;

$locale = current_locale() === 'en' ? 'en' : 'ru';
$listName = (string) Config::get('list.name', 'True DemonList');
$submitRecordUrl = url('submit?type=completion');
$submitLevelUrl = url('submit?type=demon');
$pendingUrl = nav_url('pending');
$upcomingUrl = nav_url('upcoming');
$modsSheetUrl = 'https://docs.google.com/spreadsheets/d/1bRKrQX0zppBRAYPZlg3PDPG3EyUU8w1zmQwiLOjMcHA/edit?gid=2115622528#gid=2115622528';
$braceSvg = '<svg viewBox="0 0 16 100" preserveAspectRatio="none" aria-hidden="true">'
    . '<path d="M14 2 C7 2 8 10 8 24 L8 38 C8 46 5 50 1 50 C5 50 8 54 8 62 L8 76 C8 90 7 98 14 98"'
    . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke"/>'
    . '</svg>';

$navGroups = [
    [
        'id' => 'records',
        'icon' => 'check',
        'label' => __('guidelines.nav_records'),
        'open' => true,
        'items' => [
            ['id' => 'records-overview', 'label' => __('guidelines.nav_overview')],
            ['id' => 'records-proof', 'label' => __('guidelines.nav_records_proof')],
            ['id' => 'records-tolerance', 'label' => __('guidelines.nav_records_tolerance')],
            ['id' => 'records-cheating', 'label' => __('guidelines.nav_records_cheating')],
        ],
    ],
    [
        'id' => 'placement',
        'icon' => 'list',
        'label' => __('guidelines.nav_placement'),
        'open' => false,
        'items' => [
            ['id' => 'placement-overview', 'label' => __('guidelines.nav_overview')],
            ['id' => 'placement-classic', 'label' => __('guidelines.nav_placement_classic')],
            ['id' => 'placement-upcoming', 'label' => __('guidelines.nav_placement_upcoming')],
        ],
    ],
    [
        'id' => 'profile',
        'icon' => 'user',
        'label' => __('guidelines.nav_profile'),
        'open' => false,
        'items' => [
            ['id' => 'profile-overview', 'label' => __('guidelines.nav_overview')],
            ['id' => 'profile-personalization', 'label' => __('guidelines.nav_profile_personalization')],
            ['id' => 'profile-division', 'label' => __('guidelines.nav_profile_division')],
            ['id' => 'profile-points', 'label' => __('guidelines.nav_profile_points')],
        ],
    ],
    [
        'id' => 'content-policy',
        'icon' => 'shield',
        'label' => __('guidelines.nav_content'),
        'open' => false,
        'items' => [
            ['id' => 'content-overview', 'label' => __('guidelines.nav_overview')],
            ['id' => 'content-records', 'label' => __('guidelines.nav_content_records')],
            ['id' => 'content-levels', 'label' => __('guidelines.nav_content_levels')],
        ],
    ],
    [
        'id' => 'support',
        'icon' => 'settings',
        'label' => __('guidelines.nav_support'),
        'open' => false,
        'items' => [
            ['id' => 'support-overview', 'label' => __('guidelines.nav_overview')],
            ['id' => 'support-roles', 'label' => __('guidelines.nav_support_roles')],
            ['id' => 'support-ethics', 'label' => __('guidelines.nav_support_ethics')],
        ],
    ],
];
?>

<section class="dll-card dll-hero dll-guide-hero" id="guidelines-top">
    <div>
        <span class="dll-badge"><?= icon('book', 13) ?><span><?= e(__('guidelines.nav_title')) ?></span></span>
        <h1><?= e(__('guidelines.title')) ?></h1>
        <p class="dll-muted" style="margin: 0; max-width: 72ch;"><?= e(__('guidelines.subtitle')) ?></p>
    </div>
    <div class="dll-guide-hero-actions">
        <a class="dll-btn dll-btn-primary" href="<?= e($submitRecordUrl) ?>">
            <?= icon('send', 15) ?><span><?= e(__('guidelines.quick_submit_record')) ?></span>
        </a>
        <a class="dll-btn" href="<?= e($submitLevelUrl) ?>">
            <?= icon('plus', 15) ?><span><?= e(__('guidelines.quick_submit_level')) ?></span>
        </a>
    </div>
</section>

<div class="dll-guide-layout">
    <aside class="dll-card dll-guide-sidebar" id="dll-guide-sidebar" aria-label="<?= e(__('guidelines.nav_title')) ?>">
        <div class="dll-guide-sidebar-head">
            <h2><?= icon('book', 17) ?><span><?= e(__('guidelines.nav_title')) ?></span></h2>
            <button type="button" class="dll-btn dll-btn-sm dll-guide-toc-toggle" id="dll-guide-toc-toggle" aria-expanded="false">
                <?= icon('menu', 15) ?><span><?= e(__('guidelines.toc_toggle')) ?></span>
            </button>
        </div>

        <nav class="dll-guide-nav">
            <a class="dll-guide-nav-btn is-active" href="#introduction" data-guide-link="introduction">
                <span class="dll-guide-nav-label"><?= icon('sparkles', 15) ?><span><?= e(__('guidelines.nav_intro')) ?></span></span>
            </a>

            <?php foreach ($navGroups as $group): ?>
                <div class="dll-guide-nav-group<?= $group['open'] ? ' is-open' : '' ?>" data-guide-group="<?= e($group['id']) ?>">
                    <button type="button" class="dll-guide-nav-btn" data-guide-group-btn="<?= e($group['id']) ?>" aria-expanded="<?= $group['open'] ? 'true' : 'false' ?>">
                        <span class="dll-guide-nav-label"><?= icon($group['icon'], 15) ?><span><?= e($group['label']) ?></span></span>
                        <span class="dll-guide-nav-caret"><?= icon('chevron-down', 14) ?></span>
                    </button>
                    <div class="dll-guide-subnav">
                        <?php foreach ($group['items'] as $item): ?>
                            <a class="dll-guide-sublink" href="#<?= e($item['id']) ?>" data-guide-link="<?= e($item['id']) ?>">
                                <?= e($item['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="dll-guide-sidebar-foot">
            <a class="dll-btn dll-btn-sm" href="#profile-points" data-guide-link="profile-points" style="justify-content: center;">
                <?= icon('chart', 14) ?><span><?= e(__('guidelines.scoring_title')) ?></span>
            </a>
        </div>
    </aside>

    <div class="dll-guide-content" id="dll-guide-content">
        <?php if (!empty($customGuidelines)): ?>
            <section class="dll-card dll-guide-section dll-guide-prose" id="custom-guidelines" data-always-visible="1">
                <div class="dll-guide-callout" style="margin: 0;">
                    <div class="dll-guide-callout-title"><?= icon('sparkles', 17) ?><span><?= e(__('guidelines.custom_addendum_title')) ?></span></div>
                    <div style="white-space: pre-wrap; line-height: 1.65;"><?= e((string) $customGuidelines) ?></div>
                </div>
            </section>
        <?php endif; ?>

        <?php require dirname(__DIR__) . '/partials/guidelines_' . $locale . '.php'; ?>
    </div>
</div>

<button type="button" class="dll-btn dll-btn-primary dll-btn-sm dll-guide-top-btn" id="dll-guide-top-btn" aria-label="<?= e(__('guidelines.back_to_top')) ?>">
    <span><?= icon('arrow-up', 14) ?> <?= e(__('guidelines.back_to_top')) ?></span>
</button>

<script>
(function () {
    var sidebar = document.getElementById('dll-guide-sidebar');
    var content = document.getElementById('dll-guide-content');
    var tocToggle = document.getElementById('dll-guide-toc-toggle');
    var topBtn = document.getElementById('dll-guide-top-btn');
    if (!sidebar || !content) return;

    var tabOrder = ['introduction', 'records', 'placement', 'profile', 'content-policy', 'support'];
    var sections = tabOrder.map(function (id) { return document.getElementById(id); }).filter(Boolean);
    var links = Array.prototype.slice.call(sidebar.querySelectorAll('[data-guide-link]'));
    var groupBtns = Array.prototype.slice.call(sidebar.querySelectorAll('[data-guide-group-btn]'));

    function resolveParentSection(targetId) {
        if (!targetId) return 'introduction';
        if (targetId === 'scoring') return 'profile';
        if (tabOrder.indexOf(targetId) !== -1) return targetId;
        var el = document.getElementById(targetId);
        if (el) {
            var sec = el.closest('section.dll-guide-section[id]');
            if (sec && tabOrder.indexOf(sec.id) !== -1) return sec.id;
        }
        return 'introduction';
    }

    function showTab(targetId, scrollToSub) {
        var resolvedTarget = targetId === 'scoring' ? 'profile-points' : (targetId || 'introduction');
        var secId = resolveParentSection(resolvedTarget);

        sections.forEach(function (sec) {
            sec.style.display = (sec.id === secId) ? '' : 'none';
        });

        groupBtns.forEach(function (b) {
            var gId = b.getAttribute('data-guide-group-btn');
            var grp = b.closest('.dll-guide-nav-group');
            var isMatch = gId === secId;
            b.classList.toggle('is-active', isMatch);
            if (grp) {
                grp.classList.toggle('is-open', isMatch);
                b.setAttribute('aria-expanded', isMatch ? 'true' : 'false');
            }
        });

        links.forEach(function (lnk) {
            var lid = lnk.getAttribute('data-guide-link');
            var match = lid === resolvedTarget || (resolvedTarget === secId && lid === secId + '-overview');
            lnk.classList.toggle('is-active', match);
        });

        if (scrollToSub && resolvedTarget !== secId) {
            var subEl = document.getElementById(resolvedTarget);
            if (subEl) {
                setTimeout(function () { subEl.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 30);
                return;
            }
        }
        window.scrollTo({ top: Math.max(0, content.getBoundingClientRect().top + window.scrollY - 90), behavior: 'smooth' });
    }

    if (tocToggle) {
        tocToggle.addEventListener('click', function () {
            var open = sidebar.classList.toggle('is-mobile-open');
            tocToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    groupBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-guide-group-btn');
            if (history.replaceState) history.replaceState(null, '', '#' + id);
            showTab(id, false);
        });
    });

    links.forEach(function (link) {
        link.addEventListener('click', function (ev) {
            ev.preventDefault();
            var id = link.getAttribute('data-guide-link');
            if (history.replaceState) history.replaceState(null, '', '#' + id);
            showTab(id, true);
            if (window.innerWidth <= 960 && sidebar.classList.contains('is-mobile-open')) {
                sidebar.classList.remove('is-mobile-open');
                if (tocToggle) tocToggle.setAttribute('aria-expanded', 'false');
            }
        });
    });

    window.addEventListener('hashchange', function () {
        var h = (window.location.hash || '').replace(/^#/, '');
        if (h) showTab(h, true);
    });

    var initHash = (window.location.hash || '').replace(/^#/, '');
    showTab(initHash || 'introduction', Boolean(initHash));

    if (topBtn) {
        window.addEventListener('scroll', function () {
            topBtn.classList.toggle('is-visible', window.scrollY > 450);
        }, { passive: true });
        topBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
})();
</script>
