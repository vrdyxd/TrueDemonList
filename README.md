# True DemonList (White-Label Geometry Dash List Engine)

Open-source pure **PHP 8+ (PDO/MySQL)**, **Vanilla JS (ES6+)**, and **CSS3** Geometry Dash Demonlist / Challenge List / GDPS List engine — ready to deploy as a white-label template on shared hosting, VPS, or Docker.

> Step-by-step setup guides: **[TUTORIAL_RU.md](TUTORIAL_RU.md)** (Русский) · **[TUTORIAL_EN.md](TUTORIAL_EN.md)** (English)

## Features

- **1-File White-Label Branding (`SITE_CONFIG.php`):** Configure list name, logos (`config/assets/true-demonlist-dark.png` & `true-demonlist-light.png`), favicon, main-menu hero text, default language (`RU` / `EN`), theme, font, seasonal auto-themes, scoring curve, socials, and Telegram/Discord auto-posting.
- **4-Tier Piecewise Scoring:** Main (`#1–#75`), Extended (`#76–#150`), Advanced (`#151–#300`), and Unbounded (`#301+`) with configurable `top1_points` and List % progress points across the Top-300.
- **List Browser & Details:** Sticky search, List / Grid / Compact views, multi-tag filtering, Pending List, Upcoming Levels, Time Machine, Changelog (with RSS `/changelog.xml`), and hover-animated level banners.
- **Interactive Hub:**
  - **Higher or Lower (`/higher-lower`)** mini-game with tier filter, keyboard controls, and leaderboard.
  - **Demonlist Wrapped (`/wrapped`)** with 1-click Story (`1080×1350`) and Wide (`1200×630`) PNG card export.
  - **Roulette**, **To-Do Queue**, **Player Comparison**, and **Level Comparison**.
- **Stats Viewer, Profiles & Embeddable Widgets:**
  - Interactive SVG world heatmap, Players / Creators / Countries / Clans leaderboards, and Approved Packs.
  - 7-tab player profiles with PNG share cards, transparent **OBS Browser Source** (`/overlay/player/:id`, `/overlay/level/:rank`), and auto-updating **Live SVG Profile Badges** (`/badge/player/:id.svg?theme=dark|light&style=card|compact`).
- **Built-In Auto-Posting & Separate Bots:**
  - Direct PHP auto-posting (no bot host needed): instant 3-card PNG screenshots to Telegram + text-only Discord webhooks for Main & Extended; batched daily text digest for Advanced & Unbounded.
  - Optional full-featured Telegram (`bots/telegram-bot/`) and Discord (`bots/discord-bot/`) bots with website login/registration, leaderboards, level browsing, and record submission.
- **Geode Mod v2.1.0 (`mods/geode-true-demonlist/`):** In-game ranked browser with live search (`All / Main / Extended / Advanced / Unbounded`) and rank/points/List % badge directly under Mana Orbs for **GD 2.2081** and **GD 2.2091**.
- **Admin Panel (`/admin`):** Role-based moderation queue with inline video previews and anti-cheat jump flags, level/user/clan/pack/achievement editors, **Staff Activity** analytics, batch CSV/JSON import, and public REST API (`/api/v1/*`, `/api/docs`).

## Quick Local Preview (No Database Needed)

```bash
php -S 127.0.0.1:8000 index.php
```

Open `http://127.0.0.1:8000/?demo=1` to preview the entire platform with built-in sample data.

## Production Setup (MySQL)

1. Create a MySQL 5.7+ / MariaDB 10.3+ database (`utf8mb4_unicode_ci`).
2. Copy `config/local.example.php` to `config/local.php` and fill in your DB credentials and `app.url`.
3. Run SQL migrations:
   ```bash
   php db/migrate.php
   ```
   *(Or open `/install/migrate?token=YOUR_MIGRATE_TOKEN` in a browser on shared hosting without SSH.)*
4. Customize branding in `SITE_CONFIG.php`.

## Automated Checks & Stress Test

```bash
php tests/run_all.php
php tests/stress_test.php
```

## License

Released under the [MIT License](LICENSE).
