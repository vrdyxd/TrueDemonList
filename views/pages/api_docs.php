<?php
declare(strict_types=1);

use App\Core\I18n;

$base = rtrim((string) ($apiBaseUrl ?? url('api/v1')), '/');
$isRu = I18n::locale() === 'ru';

$sections = [
    [
        'id' => 'changelog',
        'title' => $isRu ? 'Журнал изменений' : 'Changelog',
        'endpoints' => [
            [
                'path' => '/changelog/list',
                'sample' => '/changelog/list?limit=10&offset=0',
                'desc' => $isRu
                    ? 'Возвращает историю изменений позиций и размещений уровней в листе.'
                    : 'Returns level placement and movement changelog entries.',
                'params' => [
                    ['limit', 'int', false, $isRu ? 'Максимум записей (1–100, по умолчанию 25)' : 'Max items (1–100, default 25)'],
                    ['offset', 'int', false, $isRu ? 'Смещение для пагинации (по умолчанию 0)' : 'Pagination offset (default 0)'],
                    ['search', 'string', false, $isRu ? 'Поиск по названию уровня или причине' : 'Filter by level name or note'],
                    ['level_id', 'int', false, $isRu ? 'Фильтр по внутреннему ID уровня' : 'Filter by internal level ID'],
                ],
            ],
        ],
    ],
    [
        'id' => 'contact',
        'title' => $isRu ? 'Контакты' : 'Contacts',
        'endpoints' => [
            [
                'path' => '/contact/list',
                'sample' => '/contact/list',
                'desc' => $isRu
                    ? 'Возвращает официальные контакты создателя и ссылки проекта (Telegram, Discord, почта).'
                    : 'Returns official project contacts and creator links (Telegram, Discord, email).',
                'params' => [],
            ],
        ],
    ],
    [
        'id' => 'country',
        'title' => $isRu ? 'Страны' : 'Countries',
        'endpoints' => [
            [
                'path' => '/country/list',
                'sample' => '/country/list?search=ru',
                'desc' => $isRu
                    ? 'Возвращает полный справочник стран ISO-3166-1 с флагами и числом доступных регионов.'
                    : 'Returns the full ISO-3166-1 country catalog with flags and available subdivisions count.',
                'params' => [
                    ['search', 'string', false, $isRu ? 'Поиск по ISO-коду или названию страны' : 'Search by ISO code or country name'],
                ],
            ],
        ],
    ],
    [
        'id' => 'leaderboard',
        'title' => $isRu ? 'Таблица лидеров' : 'Leaderboard',
        'endpoints' => [
            [
                'path' => '/leaderboard/user/list',
                'sample' => '/leaderboard/user/list?limit=10&offset=0',
                'desc' => $isRu
                    ? 'Глобальный рейтинг игроков, отсортированный по очкам.'
                    : 'Global player leaderboard ordered by total score.',
                'params' => [
                    ['limit', 'int', false, $isRu ? 'Максимум игроков (1–100, по умолчанию 25)' : 'Max players (1–100, default 25)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                    ['search', 'string', false, $isRu ? 'Поиск по нику или отображаемому имени' : 'Filter by username or display name'],
                    ['country_id', 'string', false, $isRu ? 'Двухбуквенный ISO-код страны (например, RU, US)' : 'Two-letter ISO country code (e.g. RU, US)'],
                ],
            ],
            [
                'path' => '/leaderboard/country/list',
                'sample' => '/leaderboard/country/list?type=main&limit=10',
                'desc' => $isRu
                    ? 'Рейтинг стран по суммарным очкам игроков.'
                    : 'Country leaderboard ranked by total player score.',
                'params' => [
                    ['limit', 'int', false, $isRu ? 'Максимум стран (1–100, по умолчанию 25)' : 'Max countries (1–100, default 25)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                    ['search', 'string', false, $isRu ? 'Поиск по коду или названию страны' : 'Search by country code or name'],
                    ['type', 'string', false, $isRu ? 'Режим рейтинга: main | advanced (по умолчанию main)' : 'Ranking mode: main | advanced (default main)'],
                ],
            ],
            [
                'path' => '/leaderboard/country/main/get',
                'sample' => '/leaderboard/country/main/get?country_id=RU',
                'desc' => $isRu
                    ? 'Подробная статистика одной страны (режим main) и её топ игроков.'
                    : 'Single-country leaderboard summary (main mode) with top players.',
                'params' => [
                    ['country_id', 'string', true, $isRu ? 'ISO-код страны (например, RU, US, DE)' : 'ISO country code (e.g. RU, US, DE)'],
                ],
            ],
            [
                'path' => '/leaderboard/country/advanced/get',
                'sample' => '/leaderboard/country/advanced/get?country_id=US',
                'desc' => $isRu
                    ? 'Подробная статистика одной страны (режим advanced) и её топ игроков.'
                    : 'Single-country leaderboard summary (advanced mode) with top players.',
                'params' => [
                    ['country_id', 'string', true, $isRu ? 'ISO-код страны (например, RU, US, DE)' : 'ISO country code (e.g. RU, US, DE)'],
                ],
            ],
        ],
    ],
    [
        'id' => 'classic',
        'title' => $isRu ? 'Классические уровни' : 'Classic Levels',
        'endpoints' => [
            [
                'path' => '/level/classic/get',
                'sample' => '/level/classic/get?placement=1',
                'desc' => $isRu
                    ? 'Получить подробную карточку одного классического уровня по id, ingame_id или placement.'
                    : 'Fetch a single classic level by id, ingame_id, or placement.',
                'params' => [
                    ['id', 'int', false, $isRu ? 'Внутренний ID уровня' : 'Internal level ID'],
                    ['ingame_id', 'string', false, $isRu ? 'Внутриигровой GD Level ID' : 'In-game Geometry Dash Level ID'],
                    ['placement', 'int', false, $isRu ? 'Позиция уровня в топе (например, 1)' : 'Current list placement (e.g. 1)'],
                ],
            ],
            [
                'path' => '/level/classic/list',
                'sample' => '/level/classic/list?list_type=main&limit=10&offset=0',
                'desc' => $isRu
                    ? 'Получить список классических уровней с фильтрацией по разделу, длительности, дате и поиску.'
                    : 'List classic levels with filtering by list_type, length, date, and search query.',
                'params' => [
                    ['limit', 'int', false, $isRu ? 'Максимум уровней (1–100, по умолчанию 25)' : 'Max items (1–100, default 25)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Pagination offset (default 0)'],
                    ['search', 'string', false, $isRu ? 'Поиск по названию, автору, вериферу или ID' : 'Search by name, creator, verifier, or ID'],
                    ['list_type', 'string', false, $isRu ? 'main | extended | advanced | unbounded (по умолчанию unbounded)' : 'main | extended | advanced | unbounded (default unbounded)'],
                    ['min_length', 'int', false, $isRu ? 'Минимальная длительность в секундах' : 'Minimum length in seconds'],
                    ['max_length', 'int', false, $isRu ? 'Максимальная длительность в секундах' : 'Maximum length in seconds'],
                    ['date_from', 'string', false, $isRu ? 'Дата добавления от (YYYY-MM-DD)' : 'Added-after date filter (YYYY-MM-DD)'],
                ],
            ],
            [
                'path' => '/level/classic/history/list',
                'sample' => '/level/classic/history/list?level_id=1',
                'desc' => $isRu
                    ? 'История перемещений конкретного классического уровня.'
                    : 'Position movement history for a specific classic level.',
                'params' => [
                    ['level_id', 'int', true, $isRu ? 'ID уровня' : 'Internal level ID'],
                ],
            ],
            [
                'path' => '/level/classic/record/list',
                'sample' => '/level/classic/record/list?level_id=1&limit=20',
                'desc' => $isRu
                    ? 'Список одобренных рекордов и прохождений по уровню.'
                    : 'Approved completions and progress records for a level.',
                'params' => [
                    ['level_id', 'int', true, $isRu ? 'ID уровня' : 'Internal level ID'],
                    ['limit', 'int', false, $isRu ? 'Максимум рекордов (1–100, по умолчанию 50)' : 'Max records (1–100, default 50)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                ],
            ],
            [
                'path' => '/level/classic/time_machine/get',
                'sample' => '/level/classic/time_machine/get?date=' . date('Y-m-d') . '&limit=10',
                'desc' => $isRu
                    ? 'Снимок топа классических уровней на заданную историческую дату.'
                    : 'Historical classic list snapshot for a specific date.',
                'params' => [
                    ['date', 'string', false, $isRu ? 'Дата в формате YYYY-MM-DD (по умолчанию сегодня)' : 'Target date YYYY-MM-DD (default today)'],
                    ['limit', 'int', false, $isRu ? 'Максимум уровней (1–150, по умолчанию 50)' : 'Max levels (1–150, default 50)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                ],
            ],
            [
                'path' => '/level/classic/time_machine/date/list',
                'sample' => '/level/classic/time_machine/date/list',
                'desc' => $isRu
                    ? 'Список доступных дат с зафиксированными изменениями для Машины времени.'
                    : 'Available recorded dates for the Time Machine.',
                'params' => [],
            ],
        ],
    ],
    [
        'id' => 'future',
        'title' => $isRu ? 'Будущие уровни' : 'Future Levels',
        'endpoints' => [
            [
                'path' => '/level/future/get',
                'sample' => '/level/future/get?id=1',
                'desc' => $isRu
                    ? 'Получить данные одного будущего (Upcoming) уровня, включая WR и верифера.'
                    : 'Fetch a single upcoming / future level including WR and verifier info.',
                'params' => [
                    ['id', 'int', true, $isRu ? 'ID будущего уровня' : 'Future level ID'],
                ],
            ],
            [
                'path' => '/level/future/list',
                'sample' => '/level/future/list?limit=10',
                'desc' => $isRu
                    ? 'Список всех будущих (Upcoming) неверифицированных демонов.'
                    : 'List of upcoming / unverified demons.',
                'params' => [
                    ['limit', 'int', false, $isRu ? 'Максимум уровней (1–100, по умолчанию 25)' : 'Max items (1–100, default 25)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                    ['search', 'string', false, $isRu ? 'Поиск по названию, креатору или вериферу' : 'Search by name, creator, or verifier'],
                ],
            ],
        ],
    ],
    [
        'id' => 'user',
        'title' => $isRu ? 'Пользователь' : 'User',
        'endpoints' => [
            [
                'path' => '/user/get',
                'sample' => '/user/get?id=1',
                'desc' => $isRu
                    ? 'Получить профиль игрока, рейтинг, страну, область, клан, соцсети и статистику.'
                    : 'Fetch a player profile with rank, score, country, subdivision, clan, and socials.',
                'params' => [
                    ['id', 'int', false, $isRu ? 'ID пользователя' : 'User ID'],
                    ['username', 'string', false, $isRu ? 'Никнейм игрока (альтернатива id)' : 'Player username (alternative to id)'],
                ],
            ],
            [
                'path' => '/user/record/list',
                'sample' => '/user/record/list?user_id=1&limit=20',
                'desc' => $isRu
                    ? 'Список всех одобренных прохождений и прогрессов игрока.'
                    : 'List all approved completions and progress records of a user.',
                'params' => [
                    ['user_id', 'int|string', true, $isRu ? 'ID или никнейм пользователя' : 'User ID or username'],
                    ['limit', 'int', false, $isRu ? 'Максимум рекордов (1–100, по умолчанию 50)' : 'Max records (1–100, default 50)'],
                    ['offset', 'int', false, $isRu ? 'Смещение (по умолчанию 0)' : 'Offset (default 0)'],
                ],
            ],
        ],
    ],
];
?>

<style>
.dll-api-layout {
    display: grid;
    grid-template-columns: 230px minmax(0, 1fr);
    gap: 20px;
    align-items: start;
}
.dll-api-sidebar {
    position: sticky;
    top: calc(var(--navbar-height) + 18px);
    padding: 14px;
}
.dll-api-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.dll-api-nav-link {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 11px;
    border-radius: 9px;
    font-size: 0.86rem;
    font-weight: 600;
    color: var(--text-muted);
    text-decoration: none;
    transition: background 140ms ease, color 140ms ease;
}
.dll-api-nav-link:hover, .dll-api-nav-link.is-active {
    background: var(--accent-soft);
    color: var(--text);
    text-decoration: none;
}
.dll-api-endpoint {
    border: 1px solid var(--card-border);
    border-radius: 12px;
    padding: 16px;
    background: var(--bg-soft);
    margin-bottom: 14px;
}
.dll-api-ep-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 8px;
}
.dll-api-ep-route {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.9rem;
    word-break: break-all;
}
.dll-api-method {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.05em;
    background: rgba(16, 185, 129, 0.16);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.35);
}
.dll-api-pre {
    margin: 10px 0 0;
    padding: 12px 14px;
    border-radius: 10px;
    background: rgba(2, 6, 23, 0.85);
    color: #e2e8f0;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.78rem;
    line-height: 1.5;
    overflow-x: auto;
    max-height: 300px;
}
@media (max-width: 900px) {
    .dll-api-layout { grid-template-columns: 1fr; }
    .dll-api-sidebar { position: static; }
}
</style>

<section class="dll-card dll-hero">
    <span class="dll-badge"><?= icon('bot', 13) ?> REST API v1</span>
    <h1 style="margin: 10px 0 6px;"><?= e(__('api.title')) ?></h1>
    <p class="dll-muted" style="margin: 0; max-width: 74ch;"><?= e(__('api.subtitle')) ?></p>
</section>

<div class="dll-api-layout">
    <aside class="dll-card dll-api-sidebar">
        <div class="dll-muted" style="font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; padding: 0 11px 8px;">
            <?= $isRu ? 'Навигация API' : 'API Reference' ?>
        </div>
        <nav>
            <a class="dll-api-nav-link is-active" href="#api-intro" data-api-tab="api-intro"><?= $isRu ? 'Введение' : 'Introduction' ?></a>
            <?php foreach ($sections as $sec): ?>
                <a class="dll-api-nav-link" href="#api-<?= e($sec['id']) ?>" data-api-tab="api-<?= e($sec['id']) ?>">
                    <span><?= e($sec['title']) ?></span>
                    <span class="dll-muted" style="font-size: 0.74rem;"><?= count($sec['endpoints']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <div class="dll-form-stack" id="dll-api-panels">
        <!-- Introduction -->
        <section class="dll-card" id="api-intro" data-api-panel="api-intro">
            <h2 style="margin-top: 0;"><?= $isRu ? 'Введение' : 'Introduction' ?></h2>
            <p class="dll-muted" style="margin-top: 0;">
                <?= $isRu
                    ? 'Публичный REST API True DemonList со структурированными маршрутами, параметрами фильтрации и JSON-ответами. Все публичные GET-методы доступны без авторизации и поддерживают CORS.'
                    : 'Public True DemonList REST API with structured endpoints, filtering parameters, and clean JSON responses. All public GET endpoints require no authentication and support CORS.' ?>
            </p>

            <div class="dll-grid dll-grid-2" style="margin-top: 12px;">
                <div class="dll-api-endpoint" style="margin: 0;">
                    <div class="dll-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">Base URL</div>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                        <code style="word-break: break-all; font-size: 0.86rem;"><?= e($base) ?></code>
                        <button type="button" class="dll-btn dll-btn-sm" data-copy-text="<?= e($base) ?>"><?= icon('copy', 13) ?></button>
                    </div>
                </div>
                <div class="dll-api-endpoint" style="margin: 0;">
                    <div class="dll-muted" style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">
                        <?= $isRu ? 'Формат ответа' : 'Response Envelope' ?>
                    </div>
                    <code style="font-size: 0.82rem;">{"message": "success", "data": { ... }}</code>
                    <div class="dll-muted" style="font-size: 0.76rem; margin-top: 4px;">
                        <?= $isRu ? 'Ошибки: {"message": "error", "error": "..."}' : 'Errors: {"message": "error", "error": "..."}' ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Endpoint Groups -->
        <?php foreach ($sections as $sec): ?>
            <section class="dll-card" id="api-<?= e($sec['id']) ?>" data-api-panel="api-<?= e($sec['id']) ?>" style="display: none;">
                <h2 style="margin-top: 0;"><?= e($sec['title']) ?></h2>

                <?php foreach ($sec['endpoints'] as $ep): ?>
                    <?php $fullSample = $base . $ep['sample']; ?>
                    <div class="dll-api-endpoint">
                        <div class="dll-api-ep-head">
                            <div class="dll-api-ep-route">
                                <span class="dll-api-method">GET</span>
                                <strong><?= e($ep['path']) ?></strong>
                            </div>
                            <div style="display: flex; gap: 6px;">
                                <button type="button" class="dll-btn dll-btn-sm" data-copy-text="<?= e($fullSample) ?>">
                                    <?= icon('copy', 13) ?> <?= e(__('common.copy')) ?>
                                </button>
                                <button type="button" class="dll-btn dll-btn-primary dll-btn-sm" data-api-try="<?= e($fullSample) ?>">
                                    <?= icon('play', 12) ?> <?= $isRu ? 'Проверить' : 'Try it' ?>
                                </button>
                            </div>
                        </div>

                        <p class="dll-muted" style="margin: 0 0 10px; font-size: 0.86rem;"><?= e($ep['desc']) ?></p>

                        <?php if ($ep['params'] !== []): ?>
                            <div class="dll-table-wrap">
                                <table class="dll-table" style="font-size: 0.82rem;">
                                    <thead>
                                        <tr>
                                            <th><?= $isRu ? 'Параметр' : 'Parameter' ?></th>
                                            <th><?= $isRu ? 'Тип' : 'Type' ?></th>
                                            <th><?= $isRu ? 'Обязательный' : 'Required' ?></th>
                                            <th><?= $isRu ? 'Описание' : 'Description' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ep['params'] as [$pName, $pType, $pReq, $pDesc]): ?>
                                            <tr>
                                                <td><code><?= e($pName) ?></code></td>
                                                <td><span class="dll-pill" style="font-size: 0.72rem;"><?= e($pType) ?></span></td>
                                                <td><?= $pReq ? '<span class="dll-pill is-warn">' . ($isRu ? 'Да' : 'Yes') . '</span>' : '<span class="dll-muted">' . ($isRu ? 'Нет' : 'No') . '</span>' ?></td>
                                                <td><?= e($pDesc) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="dll-muted" style="font-size: 0.8rem;">
                                <?= $isRu ? 'Параметры не требуются.' : 'No query parameters required.' ?>
                            </div>
                        <?php endif; ?>

                        <pre class="dll-api-pre" data-api-output style="display: none;"></pre>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>

<script>
(() => {
    document.querySelectorAll('[data-api-try]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-api-try');
            const box = btn.closest('.dll-api-endpoint')?.querySelector('[data-api-output]');
            if (!url || !box) return;
            box.style.display = 'block';
            box.textContent = 'GET ' + url + '\nLoading...';
            try {
                const resp = await fetch(url);
                const text = await resp.text();
                let pretty = text;
                try { pretty = JSON.stringify(JSON.parse(text), null, 2); } catch {}
                box.textContent = `HTTP ${resp.status} — GET ${url}\n\n${pretty}`;
            } catch (err) {
                box.textContent = 'Request failed: ' + String(err);
            }
        });
    });

    const links = Array.from(document.querySelectorAll('[data-api-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-api-panel]'));
    const tabIds = panels.map((p) => p.getAttribute('data-api-panel'));

    function showApiTab(id) {
        if (!tabIds.includes(id)) id = tabIds[0] || 'api-intro';
        panels.forEach((p) => { p.style.display = p.getAttribute('data-api-panel') === id ? '' : 'none'; });
        links.forEach((l) => l.classList.toggle('is-active', l.getAttribute('data-api-tab') === id));
    }

    links.forEach((lnk) => {
        lnk.addEventListener('click', (ev) => {
            ev.preventDefault();
            const id = lnk.getAttribute('data-api-tab');
            if (history.replaceState) history.replaceState(null, '', '#' + id);
            showApiTab(id);
        });
    });

    window.addEventListener('hashchange', () => {
        const h = (window.location.hash || '').replace(/^#/, '');
        if (h) showApiTab(h);
    });

    const initH = (window.location.hash || '').replace(/^#/, '');
    showApiTab(initH || 'api-intro');
})();
</script>
