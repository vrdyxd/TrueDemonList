<?php
declare(strict_types=1);
$selectedDate = (string) ($selectedDate ?? date('Y-m-d'));
$snapshot = (array) ($snapshot ?? []);
$activeDates = (array) ($activeDates ?? []);
$isDemo = !empty($isDemo);
$activeDatesJson = json_encode(
    array_values(array_unique($activeDates)),
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
);
?>
<style>
.dll-tm-cal {
    max-width: 420px;
    background: var(--input-bg);
    border: 1px solid var(--card-border);
    border-radius: var(--radius-md);
    padding: 14px;
}
.dll-tm-cal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.dll-tm-cal-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 5px;
    text-align: center;
}
.dll-tm-dow {
    font-size: 0.72rem;
    font-weight: 800;
    color: var(--text-muted);
    padding: 4px 0;
}
.dll-tm-day {
    aspect-ratio: 1;
    display: grid;
    place-items: center;
    border-radius: 8px;
    font-size: 0.84rem;
    font-weight: 700;
    border: 1px solid transparent;
    text-decoration: none;
    transition: transform 120ms ease, background 120ms ease;
}
.dll-tm-day.is-inactive {
    color: var(--text-subtle);
    opacity: 0.36;
    cursor: default;
    pointer-events: none;
}
.dll-tm-day.is-active {
    background: var(--accent-soft);
    border-color: var(--card-hover-border);
    color: var(--text);
    cursor: pointer;
}
.dll-tm-day.is-active:hover {
    background: var(--accent);
    color: var(--accent-contrast);
    transform: scale(1.06);
    text-decoration: none;
}
.dll-tm-day.is-selected {
    background: var(--accent);
    color: var(--accent-contrast);
    border-color: var(--accent);
    box-shadow: 0 0 0 2px var(--accent-glow);
}
</style>

<section class="dll-card dll-hero">
    <h1 style="margin: 0 0 6px;"><?= icon('calendar', 24) ?> <?= e(__('time_machine.title')) ?></h1>
    <p class="dll-muted" style="margin: 0 0 18px; max-width: 68ch;"><?= e(__('time_machine.subtitle')) ?></p>

    <div style="display: flex; flex-wrap: wrap; gap: 18px; align-items: flex-start;">
        <!-- In-site Interactive Calendar (active changelog days clickable, no-change days grayed out) -->
        <div class="dll-tm-cal" id="dll-tm-calendar" data-selected="<?= e($selectedDate) ?>" data-demo="<?= $isDemo ? '1' : '0' ?>">
            <div class="dll-tm-cal-head">
                <button type="button" class="dll-btn dll-btn-sm" id="dll-tm-prev" aria-label="Previous month"><?= icon('chevron-left', 14) ?></button>
                <strong id="dll-tm-month-label" style="font-size: 0.95rem;"></strong>
                <button type="button" class="dll-btn dll-btn-sm" id="dll-tm-next" aria-label="Next month"><?= icon('chevron-right', 14) ?></button>
            </div>
            <div class="dll-tm-cal-grid" id="dll-tm-cal-grid"></div>
            <div style="display: flex; gap: 12px; margin-top: 10px; font-size: 0.76rem; color: var(--text-muted);">
                <span style="display: inline-flex; align-items: center; gap: 5px;">
                    <span style="width: 10px; height: 10px; border-radius: 3px; background: var(--accent-soft); border: 1px solid var(--accent);"></span>
                    <?= e(__('time_machine.legend_active')) ?>
                </span>
                <span style="display: inline-flex; align-items: center; gap: 5px;">
                    <span style="width: 10px; height: 10px; border-radius: 3px; background: var(--text-subtle); opacity: 0.36;"></span>
                    <?= e(__('time_machine.legend_inactive')) ?>
                </span>
            </div>
        </div>

        <div style="flex: 1 1 240px;">
            <span class="dll-section-label"><?= e(__('time_machine.recent_updates')) ?></span>
            <?php if ($activeDates === []): ?>
                <p class="dll-muted" style="font-size: 0.86rem;"><?= e(__('time_machine.empty')) ?></p>
            <?php else: ?>
                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                    <?php foreach (array_slice($activeDates, 0, 18) as $ad): ?>
                        <a
                            class="dll-btn dll-btn-sm <?= $ad === $selectedDate ? 'dll-btn-primary' : '' ?>"
                            href="<?= e(url('time-machine?date=' . rawurlencode($ad) . ($isDemo ? '&demo=1' : ''))) ?>"
                        >
                            <?= icon('calendar', 12) ?> <span><?= e($ad) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="dll-card">
    <h2 style="margin-top: 0;"><?= e(__('time_machine.showing_date', ['date' => $selectedDate])) ?></h2>
    <?php if ($snapshot === []): ?>
        <p class="dll-muted"><?= e(__('time_machine.empty')) ?></p>
    <?php else: ?>
        <div class="dll-table-wrap">
            <table class="dll-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Level</th>
                        <th><?= e(__('level.publisher')) ?></th>
                        <th><?= e(__('level.verifier')) ?></th>
                        <th><?= e(__('level.total_score')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($snapshot as $row): ?>
                        <tr>
                            <td><strong>#<?= (int) $row['rank'] ?></strong></td>
                            <td>
                                <a href="<?= e(url('demons/' . (int) $row['current_rank'] . ($isDemo ? '?demo=1' : ''))) ?>" style="font-weight: 700;">
                                    <?= e((string) $row['name']) ?>
                                </a>
                            </td>
                            <td class="dll-muted"><?= e((string) $row['publisher']) ?></td>
                            <td class="dll-muted"><?= e((string) $row['verifier']) ?></td>
                            <td style="font-weight: 700;"><?= e(number_format((float) $row['score_full'], 2)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
(() => {
    const cal = document.getElementById('dll-tm-calendar');
    const grid = document.getElementById('dll-tm-cal-grid');
    const label = document.getElementById('dll-tm-month-label');
    const prevBtn = document.getElementById('dll-tm-prev');
    const nextBtn = document.getElementById('dll-tm-next');
    if (!cal || !grid || !label) return;

    const activeSet = new Set(<?= $activeDatesJson ?: '[]' ?>);
    const selectedDate = cal.dataset.selected || '';
    const isDemo = cal.dataset.demo === '1';
    const baseUrl = <?= json_encode(url('time-machine'), JSON_UNESCAPED_SLASHES) ?>;

    const parts = selectedDate.split('-').map(Number);
    let viewYear = parts[0] || new Date().getFullYear();
    let viewMonth = (parts[1] ? parts[1] - 1 : new Date().getMonth());

    const locale = document.documentElement.lang || 'en';
    const dows = locale === 'ru' ? ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'] : ['Mo','Tu','We','Th','Fr','Sa','Su'];

    function pad(n) { return String(n).padStart(2, '0'); }

    function render() {
        const dt = new Date(viewYear, viewMonth, 1);
        label.textContent = dt.toLocaleDateString(locale === 'ru' ? 'ru-RU' : 'en-US', { month: 'long', year: 'numeric' });
        grid.innerHTML = '';

        dows.forEach((d) => {
            const el = document.createElement('div');
            el.className = 'dll-tm-dow';
            el.textContent = d;
            grid.appendChild(el);
        });

        const firstDow = (dt.getDay() + 6) % 7; // Monday = 0
        for (let i = 0; i < firstDow; i++) {
            grid.appendChild(document.createElement('div'));
        }

        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        for (let day = 1; day <= daysInMonth; day++) {
            const iso = `${viewYear}-${pad(viewMonth + 1)}-${pad(day)}`;
            const isAct = activeSet.has(iso);
            const isSel = iso === selectedDate;
            if (isAct || isSel) {
                const a = document.createElement('a');
                a.href = `${baseUrl}?date=${encodeURIComponent(iso)}${isDemo ? '&demo=1' : ''}`;
                a.className = 'dll-tm-day ' + (isSel ? 'is-selected' : 'is-active');
                a.textContent = String(day);
                grid.appendChild(a);
            } else {
                const s = document.createElement('span');
                s.className = 'dll-tm-day is-inactive';
                s.textContent = String(day);
                grid.appendChild(s);
            }
        }
    }

    if (prevBtn) prevBtn.addEventListener('click', () => {
        viewMonth--;
        if (viewMonth < 0) { viewMonth = 11; viewYear--; }
        render();
    });
    if (nextBtn) nextBtn.addEventListener('click', () => {
        viewMonth++;
        if (viewMonth > 11) { viewMonth = 0; viewYear++; }
        render();
    });
    render();
})();
</script>
