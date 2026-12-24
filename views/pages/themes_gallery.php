<?php
declare(strict_types=1);
$themes = (array) ($themes ?? []);
$sort = (string) ($sort ?? 'popular');
$isDemo = !empty($isDemo);
?>

<section class="dll-card dll-hero" style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
    <div>
        <h1 style="margin: 0 0 6px;"><?= icon('palette', 24) ?> <?= e(__('themes_gallery.title')) ?></h1>
        <p class="dll-muted" style="margin: 0;"><?= e(__('themes_gallery.subtitle')) ?></p>
    </div>
    <button type="button" class="dll-btn dll-btn-primary dll-btn-sm" data-open-theme-drawer>
        <?= icon('plus', 14) ?> <?= e(__('themes_gallery.create_yours')) ?>
    </button>
</section>

<form method="get" action="<?= e(url('themes')) ?>" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px;">
    <?php if ($isDemo): ?><input type="hidden" name="demo" value="1"><?php endif; ?>
    <input type="search" name="q" class="dll-input" style="max-width: 300px;" value="<?= e((string) ($searchQuery ?? '')) ?>" placeholder="<?= e(__('themes_gallery.search_placeholder')) ?>">
    <select name="sort" class="dll-select" style="width: auto;">
        <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>><?= e(__('themes_gallery.sort_popular')) ?></option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(__('themes_gallery.sort_newest')) ?></option>
        <option value="views" <?= $sort === 'views' ? 'selected' : '' ?>><?= e(__('themes_gallery.sort_views')) ?></option>
    </select>
    <button type="submit" class="dll-btn dll-btn-sm"><?= e(__('filters.apply_filters')) ?></button>
</form>

<?php if ($themes === []): ?>
    <section class="dll-card dll-empty-state">
        <p class="dll-muted"><?= e(__('themes_gallery.empty')) ?></p>
        <?php if (!$isDemo): ?>
            <a class="dll-btn dll-btn-primary" href="<?= e(url('themes?demo=1')) ?>"><?= icon('sparkles', 15) ?> <?= e(__('list.try_demo_btn')) ?></a>
        <?php endif; ?>
    </section>
<?php else: ?>
    <div class="dll-grid dll-grid-3">
        <?php foreach ($themes as $th): ?>
            <article class="dll-card" style="border-top: 4px solid <?= e((string) $th['accent_color']) ?>;">
                <div style="display: flex; gap: 6px; margin-bottom: 12px;">
                    <?php foreach (['bg_color', 'card_bg_color', 'accent_color', 'text_color', 'header_bg_color'] as $ck): ?>
                        <span style="width: 24px; height: 24px; border-radius: 6px; border: 1px solid var(--card-border); background: <?= e((string) ($th[$ck] ?? '#6366f1')) ?>;"></span>
                    <?php endforeach; ?>
                </div>
                <strong style="font-size: 1.05rem;"><?= e((string) $th['name']) ?></strong>
                <div class="dll-muted" style="font-size: 0.82rem; margin: 3px 0 8px;">
                    <?= e((string) ($th['author_label'] ?? 'Community')) ?> · <?= e((string) ($th['background_style'] ?? 'gd-grid')) ?> · <?= (int) ($th['views_count'] ?? 0) ?> views
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 5px; margin-bottom: 12px;">
                    <?php if (!empty($th['custom_google_font']) || !empty($th['font_family'])): ?>
                        <span class="dll-pill" style="font-size: 0.74rem;"><?= icon('type', 11) ?> <?= e((string) (!empty($th['custom_google_font']) ? $th['custom_google_font'] : $th['font_family'])) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($th['video_bg_url'])): ?>
                        <span class="dll-pill" style="font-size: 0.74rem;"><?= icon('video', 11) ?> Video BG</span>
                    <?php endif; ?>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <a class="dll-btn dll-btn-primary dll-btn-sm" href="<?= e((string) $th['share_url']) ?>"><?= e(__('theme.apply_shared')) ?></a>
                    <button
                        type="button"
                        class="dll-btn dll-btn-sm"
                        data-like-theme="<?= e((string) $th['slug']) ?>"
                    >
                        <?= icon(!empty($th['is_liked']) ? 'heart-filled' : 'heart', 14) ?>
                        <span><?= (int) ($th['likes_count'] ?? 0) ?></span>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <script>
    document.querySelectorAll('[data-like-theme]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            var slug = btn.getAttribute('data-like-theme');
            var cfg = window.DLL_CONFIG || {};
            try {
                var r = await fetch((cfg.basePath || '') + '/api/themes/' + encodeURIComponent(slug) + '/like', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': cfg.csrfToken || '', 'Accept': 'application/json' }
                });
                var d = await r.json();
                if (r.ok && d.ok) {
                    btn.querySelector('span').textContent = String(d.likes_count);
                    if (window.DLLToast) window.DLLToast(d.liked ? 'Liked!' : 'Unliked', 'success');
                } else if (d.error && window.DLLToast) {
                    window.DLLToast(d.error, 'error');
                }
            } catch (e) {}
        });
    });
    </script>
<?php endif; ?>
