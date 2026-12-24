# Beginner's Guide: How to Create, Customize, and Launch Your Own Geometry Dash Demonlist

A complete step-by-step handbook for setting up your own **True DemonList** (or custom Demonlist / Challenge List / GDPS List) on shared hosting (like InfinityFree), VPS, or your own PC — zero backend experience required.

---

## Table of Contents

1. [Requirements](#1-requirements)
2. [Customize Site Name, Browser Tab Icon (Favicon), Logos & Theme (`SITE_CONFIG.php`)](#2-customize-site-name-favicon-logos--theme-site_configphp)
3. [Local Preview on Your PC (No Hosting Needed)](#3-local-preview-on-your-pc)
4. [Free Hosting Setup on InfinityFree (Step-by-Step)](#4-free-hosting-setup-on-infinityfree)
5. [VPS Setup (Ubuntu + Nginx/Apache + HTTPS)](#5-vps-setup-ubuntu--nginxapache--https)
6. [First Login, Leader (Owner) Role & Public Contacts](#6-first-login-leader-owner-role--public-contacts)
7. [Telegram & Discord Auto-Posting WITHOUT a Separate Bot Host](#7-telegram--discord-auto-posting-without-a-separate-bot-host)
8. [Managing Levels, CSV/JSON Batch Import, Widgets & Staff Activity](#8-managing-levels-csvjson-batch-import-widgets--staff-activity)
9. [Setting Up & Customizing the Geode Mod for Your Website](#9-setting-up--customizing-the-geode-mod-for-your-website)
10. [Troubleshooting Common Issues](#10-troubleshooting-common-issues)

---

## 1. Requirements

True DemonList runs on pure PHP + MySQL with zero Node.js, Docker, or build steps:
- **PHP 8.0+** (`pdo_mysql` extension; `gd` extension optional for 3-card placement PNG auto-renders)
- **MySQL 5.7+ / MariaDB 10.3+**
- **Apache** (with `.htaccess` included) or **Nginx**

---

## 2. Customize Site Name, Favicon, Logos & Theme (`SITE_CONFIG.php`)

Every single branding option lives in ONE file at the project root: **`SITE_CONFIG.php`**.
Open it in any text editor (Notepad, VS Code, etc.) and edit:

### 2.1. Site Name & Browser Tab Title
```php
'name' => 'True DemonList',      // Appears in browser tab, header, footer, guidelines & API
'short_name' => 'TDL',           // Short abbreviation
'tagline' => 'The hardest Geometry Dash levels, ranked by the community.',
```

### 2.2. Browser Tab Icon (Favicon) & Dark/Light Logos
1. Drop your images (PNG, SVG, WebP, or ICO) into `config/assets/`.
   - **Favicon** (icon displayed in the browser tab): square PNG/ICO (e.g. `64x64` or `128x128`).
   - **Dark theme logo**: light-colored logo on transparent background.
   - **Light theme logo**: dark-colored logo on transparent background.
2. Update `SITE_CONFIG.php`:
```php
'logo_mode' => 'logo',           // 'logo' (image), 'text' (title only), or 'both'
'logo_dark' => 'config/assets/my-logo-dark.png',
'logo_light' => 'config/assets/my-logo-light.png',
'favicon' => 'config/assets/my-tab-icon.png',
```

### 2.3. Default Language, Theme, Seasonal Auto-Switch & Font
```php
'locale' => 'en',                // 'en' (English default) or 'ru'
'theme' => 'dark',               // 'dark' | 'light' | 'synthwave' | 'cat' | 'winter' | 'halloween' | 'neon22'
'auto_seasonal' => false,        // true = auto-switches to Winter (Dec-Feb) & Halloween (Oct 20 - Nov 3)
'font' => 'inter',               // Built-in Google/system font preset
'background' => 'gd-grid',       // 'gd-grid' | 'particles' | 'gradient-mesh' | 'parallax-stars' | 'snow' | 'video' | 'none'
```

---

## 3. Local Preview on Your PC

1. Install PHP 8+ (on Windows: XAMPP, Laragon, or PHP ZIP from `windows.php.net`).
2. Open a terminal in the project folder and run:
   ```bash
   php -S 127.0.0.1:8000 index.php
   ```
3. Open `http://127.0.0.1:8000/?demo=1` in your browser to explore the entire site immediately even without a database!

---

## 4. Free Hosting Setup on InfinityFree

1. Sign up at [infinityfree.com](https://www.infinityfree.com/) and create a hosting account.
2. In **Control Panel → MySQL Databases**, create a database and note down:
   - Hostname (`sqlXXX.infinityfree.com`), Database Name, Username, Password.
3. Upload **all project files** into `htdocs/` using FileZilla (make sure hidden `.htaccess` is uploaded too!).
4. Create **`config/local.php`** inside `htdocs/config/`:
   ```php
   <?php
   declare(strict_types=1);

   return [
       'app' => [
           'debug' => false,
           'url' => 'https://your-domain.example',
       ],
       'db' => [
           'host' => 'sqlXXX.infinityfree.com',
           'port' => 3306,
           'database' => 'if0_XXXXXXX_demonlist',
           'username' => 'if0_XXXXXXX',
           'password' => 'YOUR_DB_PASSWORD',
           'charset' => 'utf8mb4',
       ],
       'hosting' => [
           'infinityfree_mode' => true,
       ],
   ];
   ```
5. Open `https://your-domain.example/install/migrate` once in your browser — all 10 SQL migrations (`001`..`010`) will be applied automatically!

---

## 5. VPS Setup (Ubuntu + Nginx/Apache + HTTPS)

1. Install `php8.2-fpm php8.2-mysql php8.2-mbstring php8.2-gd mariadb-server nginx`.
2. Create a MariaDB database with `utf8mb4_unicode_ci` collation.
3. Make `storage/` writable by `www-data` (`chown -R www-data:www-data storage && chmod -R 775 storage`).
4. Point Nginx `try_files $uri $uri/ /index.php?$query_string;`, block direct access to `/src`, `/db`, `/lang`, `/views`, `/storage`, `/tests`, and `/config` (except `/config/assets/`).
5. Set `'infinityfree_mode' => false` in `config/local.php` and enable HTTPS via `certbot --nginx`.

---

## 6. First Login, Leader (Owner) Role & Public Contacts

1. Register your account via `/register`.
2. Open **phpMyAdmin → `users` table**, find your user row, and set `role` to **`owner`** (`Leader`).
3. Assign staff roles (`admin` = List Admin, `moderator` = List Editor, `helper` = List Helper) inside **Admin → Users**.
4. Every player (and every staff member) can edit their public **Telegram, Discord, and VK** links in **Account Settings (`/account`)** — staff also appear automatically on `/contacts` ordered from Leader to List Helper.

---

## 7. Telegram & Discord Auto-Posting WITHOUT a Separate Bot Host

**You do NOT need a separate server or 24/7 bot hosting!** Your PHP website calls Telegram's Bot API and Discord's Webhook directly via HTTPS whenever you add or move a level in Admin:

1. Message **@BotFather** in Telegram → `/newbot` → copy the **Bot Token**.
2. Add your new bot as an **Administrator** (with *Post Messages* permission) to your Telegram channel.
3. Put the token, channel `@username` (or `-100...` chat ID), and optional Discord Webhook URL into `SITE_CONFIG.php` (under `'autopost'`) or `config/local.php`:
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
4. **How it works:**
   - **Main List (`#1–#75`) & Extended List (`#76–#150`)** changes post **instantly**: Telegram receives an auto-generated 3-card PNG screenshot (placed/moved level centered between neighbors) with a linked **`Check it out!`**, while Discord Webhook receives **text-only** posts.
   - **Advanced (`#151–#300`) & Unbounded (`#301+`)** changes are queued without images and sent together as **one clean daily text digest** — click **Publish Daily Digest Now** in **Admin → Platform**, or call `/api/v1/bot/flush-digest?key=YOUR_CRON_SECRET` once per day from any free cron service (e.g. `cron-job.org`).

---

## 8. Managing Levels, CSV/JSON Batch Import, Widgets & Staff Activity

- **CSV / JSON Batch Import:** Migrating from Google Sheets or another list? Paste a CSV or JSON array of up to 500 levels in **Admin → Levels → Batch Import**.
- **Anti-Cheat & Inline Video Preview:** Admin → Submissions automatically flags anomalous difficulty jumps (`Raw Footage required`) and lets moderators preview YouTube/Google Drive/Twitch runs in an inline popup without opening extra tabs.
- **OBS Overlay, PNG Share Cards, Wrapped & Live SVG Badge:** Player profiles include 1-click **PNG Card**, **Wrapped** (`/wrapped`), transparent **OBS Browser Source** (`/overlay/player/:id`), and an auto-updating **SVG Badge** (`/badge/player/:id.svg`, supports `?theme=dark|light` and `?style=card|compact`).
- **Staff Activity Dashboard:** **Admin → Staff Activity** tracks pending queue length, 30-day average wait time, a 14-day daily moderation chart, and per-reviewer activity across all helpers and editors.

---

## 9. Setting Up & Customizing the Geode Mod for Your Website

Full C++23 source code for **Geode Mod v2.1.0** lives in **`mods/geode-true-demonlist/`** and supports both **GD 2.2081 (Geode v5.11.2)** and **GD 2.2091 (Geode v6.0.0)**. It adds an in-game ranked browser with live level search (**All / Main / Extended / Advanced / Unbounded**), shows rank, 100% points, and List % right under Mana Orbs on `LevelInfoLayer`, and opens levels directly on your website.

### Option 1: Instant Setup WITHOUT Recompiling (White-Label)
If you already have a compiled `.geode` binary:
1. Drop the `.geode` file into your Geometry Dash `geode/mods/` folder and launch the game.
2. Open **Geode → Installed → True DemonList → Settings**.
3. Configure:
   - **List Website URL:** your root website URL without `/api/v1` (e.g. `https://your-list.example`; accidental `/api/v1` suffixes are stripped automatically).
   - **List Badge Name:** short badge text shown under orbs (e.g. `TDL`).
   - Toggle **Show 100% Points**, **Show List % Requirement**, and **Cache Lookups in Memory** as desired.
4. Save settings — the mod immediately switches to your website.

### Option 2: Hardcode Your Domain & Build a Branded `.geode` Package
To ship a custom `.geode` mod pre-pointed at your list by default:
1. Edit **`mods/geode-true-demonlist/mod.2.2081.json`** and **`mods/geode-true-demonlist/mod.2.2091.json`**:
   ```json
   "id": "yourteam.yourlist",
   "name": "My DemonList",
   "developer": "My Team",
   ```
   and under `"settings"`:
   ```json
   "api-base-url": {
       "default": "https://your-domain.example"
   },
   "list-label": {
       "default": "MDL"
   }
   ```
2. Replace **`mods/geode-true-demonlist/logo.png`** with your own square `336×336` PNG icon.
3. Build `.geode` binaries using either method:
   - **GitHub Actions (recommended, zero local SDK setup):**
     1. Copy `mods/geode-true-demonlist/github-actions-build.yml` to `.github/workflows/build-geode.yml` and push to GitHub.
     2. Open **Actions → Build True DemonList Geode Mod → Run workflow**.
     3. Download the 4 compiled `.geode` artifacts (Windows & Android64 for both GD 2.2081 and GD 2.2091).
   - **Local build via Geode CLI:**
     1. Install Geode CLI (`https://docs.geode-sdk.org/getting-started/geode-cli`).
     2. GD 2.2081: `geode sdk set-version v5.11.2 && bash mods/geode-true-demonlist/build-2.2081.sh`.
     3. GD 2.2091: `geode sdk set-version v6.0.0 && bash mods/geode-true-demonlist/build-2.2091.sh`.

### Verifying Your Website API Before Connecting
Test these two URLs in your browser or with `curl`:
- `https://your-domain.example/api/v1/levels?limit=5` → should return raw JSON `{"ok":true,"data":{"items":[...]}}`.
- `https://your-domain.example/api/v1/level/classic/get?ingame_id=<GD_LEVEL_ID>` → should return JSON containing `"placement"`.

> **Note about free hosting (InfinityFree):** InfinityFree's anti-bot JS cookie (`__test`) returns an HTML page instead of JSON to non-browser clients (including Geode mods and Discord/Telegram bots). If the mod displays `Invalid JSON (host blocked API?)`, host the site on a standard PHP host or VPS (Section 5) and ensure Cloudflare does not apply a JS Challenge to `/api/v1/*`.

---

## 10. Troubleshooting Common Issues

| Issue | Solution |
|---|---|
| Blank page / HTTP 500 | Temporarily set `'debug' => true` in `config/local.php`, read the exact error, then set back to `false`. |
| 404 on `/list`, `/stats`, `/contacts` | Ensure `.htaccess` is uploaded on Apache, or `try_files $uri $uri/ /index.php?$query_string;` is set on Nginx. |
| New v3.0 features say table/column missing | Visit `/install/migrate` or click **Run SQL Migrations** in **Admin → Platform** to apply `010_v30_updates.sql`. |
| Stale cache after edits | Click **Clear Cache** in Admin or clear `storage/cache/`. |
