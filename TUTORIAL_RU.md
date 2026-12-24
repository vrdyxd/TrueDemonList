# Книга для чайников: как создать, настроить и запустить свой Geometry Dash лист (True DemonList)

Пошаговое руководство для тех, кто хочет поднять свой **Demonlist / Challenge List / GDPS List** на движке **True DemonList** — даже если вы никогда раньше не настраивали хостинг или PHP. (Английская версия: `TUTORIAL_EN.md`.)

---

## Оглавление

1. [Что нужно для запуска](#1-что-нужно-для-запуска)
2. [Настройка названия, иконки во вкладке (Favicon), логотипов и темы (`SITE_CONFIG.php`)](#2-настройка-названия-иконки-во-вкладке-favicon-логотипов-и-темы-site_configphp)
3. [Локальный запуск на своём ПК (без хостинга)](#3-локальный-запуск-на-своём-пк)
4. [Установка на бесплатный хостинг InfinityFree (пошагово)](#4-установка-на-бесплатный-хостинг-infinityfree)
5. [Установка на VPS (Ubuntu + Nginx/Apache + HTTPS)](#5-установка-на-vps-ubuntu--nginxapache--https)
6. [Первый вход, права Leader (Owner) и контакты игроков/стаффа](#6-первый-вход-права-leader-owner-и-контакты)
7. [Автопостинг в Telegram-канал и Discord БЕЗ отдельного хостинга для бота](#7-автопостинг-в-telegram-канал-и-discord-без-отдельного-хостинга-для-бота)
8. [Наполнение листа: пакетный импорт CSV/JSON, античит, PNG-карточки, OBS и SVG-бейдж](#8-наполнение-листа-импорт-античит-obs-и-виджеты)
9. [Настройка и сборка Geode-мода для своего сайта](#9-настройка-и-сборка-geode-мода-для-своего-сайта)
10. [Частые ошибки и как их починить](#10-частые-ошибки-и-как-их-починить)

---

## 1. Что нужно для запуска

Движок работает на чистом PHP и MySQL без Node.js, Composer или Docker:
- **PHP 8.0+** (расширение `pdo_mysql`; расширение `gd` рекомендуется для 3-карточных PNG-скриншотов в автопостинге)
- **MySQL 5.7+ / MariaDB 10.3+**
- **Apache** (`.htaccess` уже в комплекте) или **Nginx**

---

## 2. Настройка названия, иконки во вкладке (Favicon), логотипов и темы (`SITE_CONFIG.php`)

Все настройки внешнего вида, логотипов и поведения вынесены в **один файл в корне проекта**: **`SITE_CONFIG.php`**.

### 2.1. Название сайта и заголовок во вкладке браузера
```php
'name' => 'True DemonList',      // Название сайта во вкладке браузера, шапке, правилах и API
'short_name' => 'TDL',           // Короткая аббревиатура
'tagline' => 'The hardest Geometry Dash levels, ranked by the community.',
```

### 2.2. Иконка во вкладке браузера (Favicon) и логотипы
1. Положите свои картинки (PNG, SVG, WebP или ICO) в папку `config/assets/`:
   - **Favicon** (значок во вкладке браузера): квадратная картинка, например `64×64` или `128×128 px`.
   - **Логотип для тёмной темы**: светлый логотип на прозрачном фоне.
   - **Логотип для светлой темы**: тёмный логотип на прозрачном фоне.
2. Укажите пути в `SITE_CONFIG.php`:
```php
'logo_mode' => 'logo',           // 'logo' (картинка), 'text' (только текст) или 'both' (картинка + текст)
'logo_dark' => 'config/assets/my-logo-dark.png',
'logo_light' => 'config/assets/my-logo-light.png',
'favicon' => 'config/assets/my-tab-icon.png', // Иконка, которая отображается во вкладке!
```

### 2.3. Стартовый язык, тема, сезонное автопереключение и шрифт
```php
'locale' => 'en',                // 'en' (Английский по умолчанию) или 'ru'
'theme' => 'dark',               // 'dark' | 'light' | 'synthwave' | 'cat' | 'winter' | 'halloween' | 'neon22'
'auto_seasonal' => false,        // true = автоматически включает Winter (дек-фев) и Halloween (20 окт - 3 ноя)
'font' => 'inter',               // Базовый шрифт
'background' => 'gd-grid',       // 'gd-grid' | 'particles' | 'gradient-mesh' | 'parallax-stars' | 'snow' | 'video' | 'none'
```

---

## 3. Локальный запуск на своём ПК

1. Установите PHP 8+ (на Windows проще всего поставить XAMPP / Laragon или распаковать PHP ZIP).
2. Откройте терминал в папке проекта и запустите:
   ```bash
   php -S 127.0.0.1:8000 index.php
   ```
3. Откройте `http://127.0.0.1:8000/?demo=1` — сайт заработает сразу даже без базы данных.

---

## 4. Установка на бесплатный хостинг InfinityFree

1. Зарегистрируйтесь на [infinityfree.com](https://www.infinityfree.com/) и создайте аккаунт хостинга.
2. В **Control Panel → MySQL Databases** создайте базу данных и сохраните:
   - Hostname (`sqlXXX.infinityfree.com`), DB Name, Username, Password.
3. Через FileZilla загрузите **все файлы проекта** в папку `htdocs/` (обязательно проверьте, что скрытый файл `.htaccess` тоже загрузился).
4. Создайте файл **`config/local.php`**:
   ```php
   <?php
   declare(strict_types=1);

   return [
       'app' => [
           'debug' => false,
           'url' => 'https://ваш-домен.example',
       ],
       'db' => [
           'host' => 'sqlXXX.infinityfree.com',
           'port' => 3306,
           'database' => 'if0_XXXXXXX_demonlist',
           'username' => 'if0_XXXXXXX',
           'password' => 'ВАШ_ПАРОЛЬ_ОТ_БД',
           'charset' => 'utf8mb4',
       ],
       'hosting' => [
           'infinityfree_mode' => true,
       ],
   ];
   ```
5. Один раз откройте `https://ваш-домен.example/install/migrate` — автоматически применятся все 10 SQL-миграций (`001`..`010`)!

---

## 5. Установка на VPS (Ubuntu + Nginx/Apache + HTTPS)

1. Установите `php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-gd mariadb-server nginx`.
2. Создайте БД MariaDB с кодировкой `utf8mb4_unicode_ci`.
3. Дайте права веб-серверу на папку кэша: `chown -R www-data:www-data storage && chmod -R 775 storage`.
4. В Nginx настройте `try_files $uri $uri/ /index.php?$query_string;` и закройте доступ к `/src`, `/db`, `/lang`, `/views`, `/storage`, `/tests`, `/config` (кроме `/config/assets/`).
5. В `config/local.php` поставьте `'infinityfree_mode' => false` и выпустите SSL через `certbot --nginx`.

---

## 6. Первый вход, права Leader (Owner) и контакты

1. Зарегистрируйте аккаунт через `/register`.
2. В **phpMyAdmin → таблица `users`** найдите свою строку и поменяйте `role` на **`owner`** (`Leader`).
3. Остальные роли (`admin` = List Admin, `moderator` = List Editor, `helper` = List Helper) назначаются в **Админке → Игроки и Очки**.
4. Любой игрок может указать свои **Telegram, Discord и VK** в **Настройках аккаунта (`/account`)** — они отобразятся в его профиле, а команда стаффа автоматически появится на `/contacts` от Leader до List Helper.

---

## 7. Автопостинг в Telegram-канал и Discord БЕЗ отдельного хостинга для бота

**Отдельный сервер/хостинг для Telegram-бота НЕ нужен!** Сайт на PHP сам отправляет посты и картинки напрямую в Telegram Bot API по HTTPS при каждом изменении листа в админке:

1. Напишите **@BotFather** в Telegram → `/newbot` → скопируйте **Bot Token**.
2. Добавьте созданного бота в ваш Telegram-канал как **администратора** (с правом публикации сообщений).
3. Пропишите токен, `@username` (или ID `-100...`) канала и при желании Discord Webhook URL в `SITE_CONFIG.php` (блок `'autopost'`) или `config/local.php`:
   ```php
   'autopost' => [
       'enabled' => true,
       'telegram_bot_token' => '123456:ABC-DEF...',
       'telegram_channel_id' => '@your_channel',
       'discord_webhook_url' => 'https://discord.com/api/webhooks/...',
       'image_for_main_extended' => true,
       'batch_advanced_unbounded' => true,
   ],
   ```
4. **Как это работает:**
   - Изменения в **Main List (`#1–#75`) и Extended List (`#76–#150`)** публикуются **сразу**: в Telegram с 3-карточным PNG-скриншотом в стиле сайта (где новый/перемещённый уровень по центру между соседями!) и ссылкой **`Check it out!`**, а в Discord Webhook **строго текстом без фото**.
   - Изменения в **Advanced (`#151–#300`) и Unbounded (`#301+`)** складываются в очередь и публикуются **одной текстовой пачкой без скрина за день** — кнопкой **Опубликовать дневной дайджест сейчас** в **Админке → Платформа** или по бесплатному внешнему крону (например, `cron-job.org`) на адрес `https://ваш-домен.example/api/v1/bot/flush-digest?key=СЕКРЕТ`.

---

## 8. Наполнение листа: импорт, античит, OBS и виджеты

- **Пакетный импорт CSV / JSON:** перенесите до 500 уровней за один клик в **Админке → Уровни → Пакетный импорт**.
- **Умный видео-плеер и Античит:** в **Админке → Заявки** работает встроенный превью-плеер (YouTube / Google Drive / Twitch) и автоматические предупреждения о резких скачках сложности (`Raw Footage required`).
- **PNG-карточки, Wrapped, OBS и живой SVG-бейдж:** на профиле каждого игрока есть кнопки **PNG-карточка**, **Wrapped** (`/wrapped`), **OBS** (`/overlay/player/:id`) и **SVG** (`/badge/player/:id.svg`, работает с `?theme=dark|light` и `?style=card|compact`).
- **Статистика активности стаффа:** в **Админке → Активность стаффа** отображаются текущая очередь, среднее время проверки за 30 дней, график по дням за 2 недели и таблица активности каждого хелпера и редактора.

---

## 9. Настройка и сборка Geode-мода для своего сайта

Готовые исходники Geode-мода v2.1.0 лежат в папке **`mods/geode-true-demonlist/`** (поддерживаются **GD 2.2081 / Geode v5.11.2** и **GD 2.2091 / Geode v6.0.0**). Мод добавляет кнопку браузера листа прямо в поиск GD с живым поиском уровней и фильтрами (`All / Main / Extended / Advanced / Unbounded`), показывает ранг, очки и `List %` под орбами на странице уровня и открывает страницу уровня на сайте.

### Способ 1: Быстрая настройка БЕЗ пересборки (White-Label)
Если у вас уже есть собранный `.geode` файл:
1. Положите `.geode` файл в папку `geode/mods/` вашей Geometry Dash и запустите игру.
2. Откройте в игре **Geode → Installed → True DemonList → Settings (шестерёнка)**.
3. Заполните поля:
   - **List Website URL:** адрес вашего сайта без `/api/v1` на конце (например `https://your-list.example`; если случайно укажете `/api/v1`, мод обрежет его автоматически).
   - **List Badge Name:** короткое название вашего листа, которое выводится под орбами (например `TDL`).
   - При желании переключите **Show 100% Points**, **Show List % Requirement** и **Cache Lookups in Memory**.
4. Нажмите **Apply / Save** — мод сразу начнёт тянуть уровни с вашего сайта.

### Способ 2: Зашить свой сайт по умолчанию и собрать брендированный `.geode`
Чтобы игрокам вашего листа не приходилось вручную вводить URL в настройках:
1. Откройте **`mods/geode-true-demonlist/mod.2.2081.json`** и **`mods/geode-true-demonlist/mod.2.2091.json`** и замените 5 полей:
   ```json
   "id": "yourteam.yourlist",
   "name": "My DemonList",
   "developer": "My Team",
   ```
   и внутри `"settings"`:
   ```json
   "api-base-url": {
       "default": "https://ваш-домен.example"
   },
   "list-label": {
       "default": "MDL"
   }
   ```
2. Замените иконку мода **`mods/geode-true-demonlist/logo.png`** на свою квадратную PNG-картинку (`336×336`).
3. Соберите готовые `.geode` файлы одним из двух путей:
   - **Через GitHub Actions (без установки SDK на компьютер):**
     1. Скопируйте `mods/geode-true-demonlist/github-actions-build.yml` в `.github/workflows/build-geode.yml` вашего репозитория и сделайте `git push`.
     2. На GitHub откройте вкладку **Actions → Build True DemonList Geode Mod → Run workflow**.
     3. Через 2–3 минуты в разделе **Artifacts** появятся 4 готовых `.geode` файла: Windows и Android64 под GD 2.2081 и под GD 2.2091.
   - **Локально через Geode CLI:**
     1. Установите Geode CLI (`https://docs.geode-sdk.org/getting-started/geode-cli`).
     2. Для GD 2.2081: `geode sdk set-version v5.11.2 && bash mods/geode-true-demonlist/build-2.2081.sh`.
     3. Для GD 2.2091: `geode sdk set-version v6.0.0 && bash mods/geode-true-demonlist/build-2.2091.sh`.

### Проверка API сайта перед подключением мода
Откройте в браузере (или через `curl`) два адреса на вашем домене:
- `https://ваш-домен.example/api/v1/levels?limit=5` — должен вернуть JSON `{"ok":true,"data":{"items":[...]}}`.
- `https://ваш-домен.example/api/v1/level/classic/get?ingame_id=<GD_LEVEL_ID>` — должен вернуть JSON с полем `"placement"`.

> **Важно про бесплатный хостинг (InfinityFree):** бесплатный тариф InfinityFree ставит JS-проверку (`__test` cookie), которая отдаёт HTML-заглушку вместо JSON для любых клиентов без браузера (включая Geode-мод и Telegram/Discord-ботов). Если мод пишет `Invalid JSON (host blocked API?)`, перенесите сайт на обычный PHP-хостинг или VPS (см. раздел 5), либо убедитесь, что Cloudflare не включает JS Challenge на `/api/v1/*`.

---

## 10. Частые ошибки и как их починить

| Проблема | Решение |
|---|---|
| Белый экран / HTTP 500 | Временно поставьте `'debug' => true` в `config/local.php`, посмотрите ошибку и верните `false`. |
| 404 на `/list`, `/stats`, `/contacts` | Загрузите `.htaccess` в корень `htdocs/` (Apache) или добавьте `try_files $uri $uri/ /index.php?$query_string;` (Nginx). |
| Не работают новые таблицы (To-Do, дайджест, свои уровни в Custom Lists) | Откройте `/install/migrate` или нажмите **Применить SQL-миграции** в Админке → Платформа (`010_v30_updates.sql`). |
| Не обновляются данные после правок | Нажмите **Очистить кэш** в Админке или удалите файлы из `storage/cache/`. |

Удачи с запуском вашего листа!
