"""
True DemonList — Standalone Telegram Bot (Python 3.10+, zero external dependencies)

Features:
  - Website Auth & Account Linking: /login (1-time link + 6-digit code), /register, /link, /start tg_<token>
  - Profiles & Leaderboards: /me, /profile, /player <query>, /top [players|countries|clans|creators]
  - Level Browser & Lookup: /level <rank|name|id>, /list [tier] [page] (interactive pagination), /random [tier]
  - List Feeds: /pending, /upcoming, /changelog
  - Records & Moderation: /submit <level> | <percent> | <video_url>, /review <id> (staff inline buttons)

Environment variables (can also be placed in a `.env` file next to bot.py):
  TELEGRAM_BOT_TOKEN  Bot token from @BotFather (required)
  API_BASE_URL        e.g. https://your-list.example.com/api/v1 (required)
  BOT_API_TOKEN       Token generated in /admin?section=platform (required for /login, /link, /submit, /review)
  SITE_URL            Optional public site root (inferred from API_BASE_URL if omitted)
  STAFF_TG_IDS        Optional comma-separated Telegram user IDs allowed to use /review
"""

from __future__ import annotations

import html
import json
import os
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path
from typing import Any


def load_dotenv(env_path: Path) -> None:
    if not env_path.is_file():
        return
    for raw_line in env_path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, val = line.split("=", 1)
        key = key.strip()
        val = val.strip().strip('"').strip("'")
        if key and key not in os.environ:
            os.environ[key] = val


load_dotenv(Path(__file__).resolve().parent / ".env")

TG_TOKEN = os.environ.get("TELEGRAM_BOT_TOKEN", "").strip()
API_BASE = os.environ.get("API_BASE_URL", "http://127.0.0.1:8000/api/v1").rstrip("/")
BOT_API_TOKEN = os.environ.get("BOT_API_TOKEN", "").strip()
SITE_URL = os.environ.get("SITE_URL", "").strip().rstrip("/") or API_BASE.removesuffix("/api/v1")
STAFF_TG_IDS = {
    x.strip() for x in os.environ.get("STAFF_TG_IDS", "").split(",") if x.strip()
}

TIER_LABELS = {
    "all": "All",
    "main": "Main (#1–75)",
    "extended": "Extended (#76–150)",
    "advanced": "Advanced (#151–300)",
    "unbounded": "Unbounded (#301+)",
}


def esc(val: Any) -> str:
    return html.escape(str(val if val is not None else ""), quote=True)


def http_json(
    url: str,
    headers: dict[str, str] | None = None,
    payload: dict[str, Any] | None = None,
    timeout: int = 20,
) -> dict[str, Any]:
    data = json.dumps(payload).encode("utf-8") if payload is not None else None
    req_headers = {"Accept": "application/json", "User-Agent": "TrueDemonList-TGBot/3.0"}
    if data is not None:
        req_headers["Content-Type"] = "application/json"
    if headers:
        req_headers.update(headers)
    req = urllib.request.Request(url, data=data, headers=req_headers)
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            return json.loads(resp.read().decode("utf-8"))
    except urllib.error.HTTPError as exc:
        try:
            body = exc.read().decode("utf-8")
            parsed = json.loads(body)
            if isinstance(parsed, dict):
                return parsed
        except Exception:
            pass
        return {"ok": False, "error": f"HTTP {exc.code}"}
    except Exception as exc:
        return {"ok": False, "error": str(exc)}


def api_headers() -> dict[str, str]:
    return {"Authorization": f"Bearer {BOT_API_TOKEN}"} if BOT_API_TOKEN else {}


def api_get(path: str) -> dict[str, Any]:
    return http_json(f"{API_BASE}{path}", headers=api_headers(), timeout=15)


def api_post(path: str, payload: dict[str, Any]) -> dict[str, Any]:
    return http_json(f"{API_BASE}{path}", headers=api_headers(), payload=payload, timeout=15)


def tg_call(method: str, payload: dict[str, Any], timeout: int = 30) -> dict[str, Any]:
    return http_json(f"https://api.telegram.org/bot{TG_TOKEN}/{method}", payload=payload, timeout=timeout)


def send_msg(
    chat_id: int | str,
    text: str,
    reply_markup: dict[str, Any] | None = None,
    disable_preview: bool = True,
) -> dict[str, Any]:
    payload: dict[str, Any] = {
        "chat_id": chat_id,
        "text": text[:4090],
        "parse_mode": "HTML",
        "disable_web_page_preview": disable_preview,
    }
    if reply_markup:
        payload["reply_markup"] = reply_markup
    return tg_call("sendMessage", payload)


def edit_msg(
    chat_id: int | str,
    message_id: int,
    text: str,
    reply_markup: dict[str, Any] | None = None,
) -> dict[str, Any]:
    payload: dict[str, Any] = {
        "chat_id": chat_id,
        "message_id": message_id,
        "text": text[:4090],
        "parse_mode": "HTML",
        "disable_web_page_preview": True,
    }
    if reply_markup:
        payload["reply_markup"] = reply_markup
    return tg_call("editMessageText", payload)


def send_level_card(chat_id: int | str, lv: dict[str, Any], extra_buttons: list[list[dict[str, Any]]] | None = None) -> None:
    pos = lv.get("position", "?")
    name = lv.get("name", "Level")
    pub = lv.get("publisher") or "—"
    ver = lv.get("verifier") or "—"
    score_full = float(lv.get("score_full", lv.get("full_score", 0.0)) or 0.0)
    score_list = lv.get("score_list_percent", lv.get("list_percent_score"))
    req = lv.get("requirement", 100)
    victors = lv.get("victor_count", lv.get("victors_count", 0))
    lid = lv.get("level_id") or "—"
    length = lv.get("level_length") or "—"
    tags = ", ".join(t["name"] for t in (lv.get("tags") or []) if isinstance(t, dict) and t.get("name")) or "—"
    url = lv.get("url") or f"{SITE_URL}/demons/{pos}"
    if url.startswith("/"):
        url = f"{SITE_URL}{url}"

    list_pts_line = f"{float(score_list):.2f} pts ({req}%+)" if score_list is not None else "Только 100%"
    text = (
        f"<b>#{esc(pos)} — {esc(name)}</b>\n"
        f"👤 Автор: <b>{esc(pub)}</b> | ✅ Верифер: <b>{esc(ver)}</b>\n"
        f"🏆 100%: <b>{score_full:.2f} pts</b> | 📊 List %: <b>{esc(list_pts_line)}</b>\n"
        f"🎖 Викторов: <b>{esc(victors)}</b> | ⏱ Длина: <b>{esc(length)}</b> | 🆔 ID: <code>{esc(lid)}</code>\n"
        f"🏷 Теги: <i>{esc(tags)}</i>"
    )

    rows: list[list[dict[str, Any]]] = [[{"text": "🌐 Открыть на сайте", "url": url}]]
    if extra_buttons:
        rows.extend(extra_buttons)
    kb = {"inline_keyboard": rows}

    thumb = str(lv.get("thumbnail_url") or "").strip()
    if thumb.startswith("https://"):
        res = tg_call("sendPhoto", {
            "chat_id": chat_id,
            "photo": thumb,
            "caption": text[:1020],
            "parse_mode": "HTML",
            "reply_markup": kb,
        })
        if res.get("ok"):
            return
    send_msg(chat_id, text, reply_markup=kb)


def format_player_text(p: dict[str, Any]) -> tuple[str, dict[str, Any]]:
    tag = f"[{p['clan_tag']}] " if p.get("clan_tag") else ""
    flag = p.get("flag") or ""
    loc_parts = [x for x in [p.get("country_name"), p.get("subdivision_name")] if x]
    loc = " / ".join(loc_parts)
    hardest = f"#{p['hardest']['position']} {p['hardest']['name']}" if isinstance(p.get("hardest"), dict) else "—"
    points = float(p.get("points") or 0.0)
    w_rank = f"#{p['world_rank']}" if p.get("world_rank") else "—"
    c_rank = f"#{p['country_rank']}" if p.get("country_rank") else "—"
    text = (
        f"<b>{esc(flag)} {esc(tag)}{esc(p.get('display_name', 'Player'))}</b> (<code>@{esc(p.get('username', ''))}</code>)\n"
        + (f"📍 {esc(loc)}\n" if loc else "")
        + f"🌍 Мир: <b>{esc(w_rank)}</b> | 🏳 Страна: <b>{esc(c_rank)}</b>\n"
        f"⭐ Очки: <b>{points:.2f} pts</b>\n"
        f"✅ Пройдено: <b>{esc(p.get('completed_count', 0))}</b> | 🛡 Верифицировано: <b>{esc(p.get('verified_count', 0))}</b>\n"
        f"🔥 Hardest: <b>{esc(hardest)}</b>"
    )
    prof_url = str(p.get("profile_url") or f"{SITE_URL}/players/{p.get('id', '')}")
    kb = {"inline_keyboard": [[{"text": "👤 Профиль на сайте", "url": prof_url}]]}
    return text, kb


def render_list_page(tier: str, page: int) -> tuple[str, dict[str, Any]]:
    tier = tier if tier in TIER_LABELS else "all"
    page = max(1, page)
    res = api_get(f"/levels?tier={urllib.parse.quote(tier)}&page={page}&limit=10")
    data = res.get("data") or {}
    items = data.get("items") or []
    total = int(data.get("total") or 0)
    has_more = bool(data.get("has_more"))

    if not items:
        text = f"<b>📋 Лист — {esc(TIER_LABELS[tier])}</b>\nУровни не найдены."
    else:
        lines = [f"<b>📋 Лист — {esc(TIER_LABELS[tier])}</b> (стр. {page}, всего {total}):\n"]
        for lv in items:
            pts = float(lv.get("score_full", lv.get("full_score", 0.0)) or 0.0)
            lines.append(
                f"<b>#{esc(lv.get('position'))}</b> {esc(lv.get('name'))} "
                f"— <i>{esc(lv.get('verifier') or lv.get('publisher') or '—')}</i> ({pts:.2f} pts)"
            )
        text = "\n".join(lines)

    nav_row: list[dict[str, Any]] = []
    if page > 1:
        nav_row.append({"text": "◀️ Назад", "callback_data": f"list:{tier}:{page - 1}"})
    if has_more:
        nav_row.append({"text": "Вперёд ▶️", "callback_data": f"list:{tier}:{page + 1}"})

    tier_row_1 = [
        {"text": ("• " if tier == "main" else "") + "Main", "callback_data": "list:main:1"},
        {"text": ("• " if tier == "extended" else "") + "Extended", "callback_data": "list:extended:1"},
    ]
    tier_row_2 = [
        {"text": ("• " if tier == "advanced" else "") + "Advanced", "callback_data": "list:advanced:1"},
        {"text": ("• " if tier == "unbounded" else "") + "Unbounded", "callback_data": "list:unbounded:1"},
    ]
    rows = ([nav_row] if nav_row else []) + [tier_row_1, tier_row_2]
    return text, {"inline_keyboard": rows}


def render_top_page(board_type: str) -> tuple[str, dict[str, Any]]:
    board_type = board_type if board_type in ("players", "countries", "clans", "creators") else "players"
    res = api_get(f"/leaderboard?type={board_type}&limit=10")
    items = res.get("items") or []

    titles = {
        "players": "🏆 Топ-10 игроков",
        "countries": "🌍 Топ-10 стран",
        "clans": "🛡 Топ-10 кланов",
        "creators": "✨ Топ-10 креаторов",
    }
    if not items:
        text = f"<b>{titles[board_type]}</b>\nПока пусто."
    else:
        lines = [f"<b>{titles[board_type]}</b>\n"]
        for idx, item in enumerate(items, 1):
            rank = item.get("rank") or item.get("world_rank") or idx
            if board_type == "players":
                tag = f"[{item['clan_tag']}] " if item.get("clan_tag") else ""
                pts = float(item.get("points") or 0.0)
                lines.append(f"<b>#{rank}</b> {esc(item.get('flag', ''))} {esc(tag)}{esc(item.get('display_name'))} — <b>{pts:.2f} pts</b>")
            elif board_type == "countries":
                pts = float(item.get("points") or item.get("total_points") or 0.0)
                name = item.get("country_name") or item.get("name") or item.get("country_code") or "—"
                lines.append(f"<b>#{rank}</b> {esc(item.get('flag', ''))} {esc(name)} — <b>{pts:.2f} pts</b>")
            elif board_type == "clans":
                pts = float(item.get("total_points") or 0.0)
                lines.append(f"<b>#{rank}</b> [{esc(item.get('tag'))}] {esc(item.get('name'))} ({item.get('member_count', 0)} уч.) — <b>{pts:.2f} pts</b>")
            else:
                pts = float(item.get("creator_points") or item.get("score") or item.get("points") or 0.0)
                cnt = item.get("levels_count") or item.get("level_count") or 0
                lines.append(f"<b>#{rank}</b> {esc(item.get('name'))} ({cnt} ур.) — <b>{pts:.1f}</b>")
        text = "\n".join(lines)

    kb = {
        "inline_keyboard": [
            [
                {"text": ("• " if board_type == "players" else "") + "Игроки", "callback_data": "top:players"},
                {"text": ("• " if board_type == "countries" else "") + "Страны", "callback_data": "top:countries"},
            ],
            [
                {"text": ("• " if board_type == "clans" else "") + "Кланы", "callback_data": "top:clans"},
                {"text": ("• " if board_type == "creators" else "") + "Креаторы", "callback_data": "top:creators"},
            ],
        ]
    }
    return text, kb


def main_menu_kb() -> dict[str, Any]:
    return {
        "inline_keyboard": [
            [
                {"text": "📋 Лист уровней", "callback_data": "list:main:1"},
                {"text": "🏆 Топ игроков", "callback_data": "top:players"},
            ],
            [
                {"text": "🎲 Случайный демон", "callback_data": "random:all"},
                {"text": "📰 Changelog", "callback_data": "changelog"},
            ],
            [
                {"text": "👤 Мой профиль", "callback_data": "me"},
                {"text": "🔐 Войти на сайт", "callback_data": "login"},
            ],
            [{"text": "🌐 Открыть сайт", "url": SITE_URL}],
        ]
    }


def handle_auth_login(chat_id: int | str, user_info: dict[str, Any], auto_register: bool = False, desired_username: str = "") -> None:
    if not BOT_API_TOKEN:
        send_msg(chat_id, "⚠️ Бот не настроен для авторизации (не задан <code>BOT_API_TOKEN</code>).")
        return
    res = api_post("/bot/auth-login", {
        "provider": "telegram",
        "external_id": str(chat_id),
        "username": user_info.get("username") or "",
        "display_name": " ".join(x for x in [user_info.get("first_name"), user_info.get("last_name")] if x).strip(),
        "auto_register": auto_register,
        "desired_username": desired_username,
    })
    if not res.get("ok"):
        if res.get("linked") is False:
            send_msg(
                chat_id,
                "🔒 Этот Telegram ещё не привязан к аккаунту на сайте.\n\n"
                "• <b>Уже есть аккаунт?</b> Откройте <i>Настройки аккаунта</i> на сайте → получите команду привязки и отправьте <code>/link tg_...</code>.\n"
                "• <b>Новый пользователь?</b> Создайте аккаунт прямо сейчас командой <code>/register</code> (или <code>/register ВашНик</code>).",
            )
            return
        send_msg(chat_id, f"❌ Ошибка авторизации: {esc(res.get('error', 'Unknown error'))}")
        return

    u = res.get("user") or {}
    code = str(res.get("code") or "")
    login_url = str(res.get("login_url") or "")
    header = "🎉 <b>Аккаунт создан и привязан!</b>" if res.get("created") else "🔐 <b>Вход на сайт</b>"
    text = (
        f"{header}\n"
        f"Аккаунт: <b>{esc(u.get('display_name'))}</b> (<code>@{esc(u.get('username'))}</code>)\n\n"
        f"🔑 Одноразовый 6-значный код для страницы входа: <code>{esc(code)}</code>\n"
        f"⏳ Ссылка и код действуют <b>10 минут</b> и сработают 1 раз."
    )
    kb = {"inline_keyboard": [[{"text": "🚀 Войти в 1 клик", "url": login_url}]]} if login_url else None
    send_msg(chat_id, text, reply_markup=kb)


def handle_message(msg: dict[str, Any]) -> None:
    text = (msg.get("text") or "").strip()
    chat_id = (msg.get("chat") or {}).get("id")
    from_user = msg.get("from") or {}
    username = str(from_user.get("username") or "")
    if not chat_id or not text.startswith("/"):
        return

    parts = text.split(maxsplit=1)
    cmd = parts[0].split("@")[0].lower()
    arg = parts[1].strip() if len(parts) > 1 else ""

    if cmd == "/start":
        if arg.startswith("tg_"):
            res = api_post("/bot/telegram-link", {"token": arg, "chat_id": str(chat_id), "username": username})
            if res.get("ok"):
                send_msg(chat_id, "✅ <b>Telegram успешно привязан к вашему аккаунту!</b>\nТеперь работают уведомления, <code>/me</code> и быстрый вход <code>/login</code>.", reply_markup=main_menu_kb())
            else:
                send_msg(chat_id, "❌ Токен привязки недействителен или истёк. Сгенерируйте новый в настройках аккаунта на сайте.")
            return
        send_msg(
            chat_id,
            "👋 <b>Добро пожаловать в бота DemonList!</b>\n"
            "Выберите действие ниже или используйте команды (<code>/help</code>):",
            reply_markup=main_menu_kb(),
        )
        return

    if cmd == "/help":
        send_msg(
            chat_id,
            "<b>📖 Команды бота:</b>\n\n"
            "<b>Авторизация и профиль:</b>\n"
            "• <code>/login</code> — войти на сайт (ссылка + 6-значный код)\n"
            "• <code>/register [ник]</code> — создать аккаунт через Telegram\n"
            "• <code>/link tg_...</code> — привязать существующий аккаунт\n"
            "• <code>/me</code> или <code>/profile</code> — ваш профиль\n\n"
            "<b>Лист и статистика:</b>\n"
            "• <code>/level &lt;топ|название|ID&gt;</code> — карточка уровня\n"
            "• <code>/list [main|extended|advanced|unbounded] [стр]</code> — список уровней\n"
            "• <code>/player &lt;ник&gt;</code> — профиль игрока\n"
            "• <code>/top [players|countries|clans|creators]</code> — лидерборды\n"
            "• <code>/random [tier]</code> — случайный демон\n"
            "• <code>/pending</code>, <code>/upcoming</code>, <code>/changelog</code>\n\n"
            "<b>Рекорды:</b>\n"
            "• <code>/submit Уровень | 100 | https://youtu.be/...</code> — отправить рекорд",
        )
        return

    if cmd == "/link":
        if not arg.startswith("tg_"):
            send_msg(chat_id, "Укажите токен из настроек аккаунта на сайте: <code>/link tg_xxxxxxxx</code>")
            return
        res = api_post("/bot/telegram-link", {"token": arg, "chat_id": str(chat_id), "username": username})
        send_msg(chat_id, "✅ Аккаунт успешно привязан!" if res.get("ok") else "❌ Неверный или истёкший токен привязки.")
        return

    if cmd == "/login":
        handle_auth_login(chat_id, from_user, auto_register=False)
        return

    if cmd == "/register":
        handle_auth_login(chat_id, from_user, auto_register=True, desired_username=arg)
        return

    if cmd in ("/me", "/profile"):
        res = api_get("/players/" + urllib.parse.quote(str(chat_id)))
        p = res.get("player")
        if not res.get("ok") or not p:
            send_msg(chat_id, "Ваш Telegram пока не привязан к профилю. Используйте <code>/link tg_...</code> или <code>/register</code>.")
            return
        t, kb = format_player_text(p)
        send_msg(chat_id, t, reply_markup=kb)
        return

    if cmd == "/player":
        if not arg:
            send_msg(chat_id, "Использование: <code>/player &lt;ник&gt;</code> (или <code>/me</code> для своего профиля)")
            return
        res = api_get("/players/" + urllib.parse.quote(arg))
        p = res.get("player")
        if not res.get("ok") or not p:
            send_msg(chat_id, f"❌ Игрок не найден: <code>{esc(arg)}</code>")
            return
        t, kb = format_player_text(p)
        send_msg(chat_id, t, reply_markup=kb)
        return

    if cmd == "/level":
        if not arg:
            send_msg(chat_id, "Использование: <code>/level &lt;позиция|название|GD ID&gt;</code>")
            return
        res = api_get("/levels/" + urllib.parse.quote(arg))
        lv = res.get("level")
        if not res.get("ok") or not lv:
            send_msg(chat_id, f"❌ Уровень не найден: <code>{esc(arg)}</code>")
            return
        send_level_card(chat_id, lv)
        return

    if cmd == "/list":
        toks = arg.split()
        tier = toks[0].lower() if toks and toks[0].lower() in TIER_LABELS else "main"
        page = int(toks[1]) if len(toks) > 1 and toks[1].isdigit() else (int(toks[0]) if toks and toks[0].isdigit() else 1)
        t, kb = render_list_page(tier, page)
        send_msg(chat_id, t, reply_markup=kb)
        return

    if cmd == "/top":
        board_type = arg.lower() if arg else "players"
        t, kb = render_top_page(board_type)
        send_msg(chat_id, t, reply_markup=kb)
        return

    if cmd in ("/random", "/roulette"):
        tier = arg.lower() if arg.lower() in TIER_LABELS else "all"
        res = api_get(f"/random?tier={urllib.parse.quote(tier)}")
        lv = res.get("level")
        if not res.get("ok") or not lv:
            send_msg(chat_id, "❌ Не удалось выбрать случайный уровень.")
            return
        send_level_card(chat_id, lv, extra_buttons=[[{"text": "🎲 Ещё раз", "callback_data": f"random:{tier}"}]])
        return

    if cmd == "/pending":
        res = api_get("/pending")
        items = (res.get("items") or [])[:12]
        if not items:
            send_msg(chat_id, "⏳ <b>Pending List</b> сейчас пуст.")
            return
        lines = ["<b>⏳ Pending List (очередь постановки):</b>\n"]
        for it in items:
            exp = f" [{it['expected_rank']}]" if it.get("expected_rank") else ""
            lines.append(f"• <b>{esc(it.get('name'))}</b>{esc(exp)} — <i>{esc(it.get('verifier') or '—')}</i> ({esc(it.get('status') or 'queued')})")
        send_msg(chat_id, "\n".join(lines), reply_markup={"inline_keyboard": [[{"text": "⏳ Открыть Pending List", "url": f"{SITE_URL}/pending"}]]})
        return

    if cmd == "/upcoming":
        res = api_get("/upcoming")
        items = (res.get("items") or [])[:12]
        if not items:
            send_msg(chat_id, "🔥 <b>Upcoming</b> список сейчас пуст.")
            return
        lines = ["<b>🔥 Upcoming демоны:</b>\n"]
        for it in items:
            wr = f" | WR: {it['wr_percent']}%" if it.get("wr_percent") else ""
            lines.append(f"• <b>{esc(it.get('name'))}</b> — {esc(it.get('verifier') or 'TBA')}{esc(wr)}")
        send_msg(chat_id, "\n".join(lines), reply_markup={"inline_keyboard": [[{"text": "🔥 Открыть Upcoming", "url": f"{SITE_URL}/upcoming"}]]})
        return

    if cmd == "/changelog":
        res = api_get("/changelog?limit=10")
        items = res.get("items") or []
        if not items:
            send_msg(chat_id, "📰 История изменений пока пуста.")
            return
        lines = ["<b>📰 Последние изменения листа:</b>\n"]
        for e in items:
            old_p = e.get("old_position")
            new_p = e.get("new_position")
            move = f"#{old_p} → #{new_p}" if old_p and new_p else (f"#{new_p}" if new_p else "")
            lines.append(f"• [{esc(e.get('date', ''))}] <b>{esc(e.get('demon_name'))}</b> ({esc(e.get('action'))}) {esc(move)}")
        send_msg(chat_id, "\n".join(lines), reply_markup={"inline_keyboard": [[{"text": "📰 Весь Changelog", "url": f"{SITE_URL}/changelog"}]]})
        return

    if cmd == "/submit":
        chunks = [c.strip() for c in arg.split("|")]
        if len(chunks) < 3 or not chunks[1].rstrip("%").isdigit():
            send_msg(
                chat_id,
                "Использование:\n<code>/submit Название или #ранг | Процент | https://youtu.be/...</code>\n"
                "Пример: <code>/submit Tidal Wave | 100 | https://youtu.be/dQw4w9WgXcQ</code>",
            )
            return
        level_q, pct_s, video_url = chunks[0], chunks[1].rstrip("%"), chunks[2]
        notes = chunks[3] if len(chunks) > 3 else ""
        player_name = username or str(from_user.get("first_name") or f"tg_{chat_id}")
        res = api_post("/bot/submit", {
            "demon_name": level_q,
            "player_name": player_name,
            "telegram_chat_id": str(chat_id),
            "progress": max(1, min(100, int(pct_s))),
            "video_url": video_url,
            "notes": notes or "Submitted via Telegram Bot",
        })
        if res.get("ok"):
            send_msg(chat_id, f"✅ Заявка <b>#{esc(res.get('submission_id'))}</b> отправлена на проверку!")
        else:
            send_msg(chat_id, f"❌ Ошибка отправки: {esc(res.get('error', 'Failed'))}")
        return

    if cmd == "/review":
        sender_id = str(from_user.get("id") or "")
        if STAFF_TG_IDS and sender_id not in STAFF_TG_IDS:
            send_msg(chat_id, "⛔ Команда доступна только стаффу.")
            return
        if not arg.isdigit():
            send_msg(chat_id, "Использование: <code>/review &lt;submission_id&gt;</code>")
            return
        sub_id = int(arg)
        kb = {
            "inline_keyboard": [[
                {"text": "✅ Одобрить", "callback_data": f"rev:1:{sub_id}"},
                {"text": "❌ Отклонить", "callback_data": f"rev:0:{sub_id}"},
            ]]
        }
        send_msg(chat_id, f"🛡 Модерация заявки <b>#{sub_id}</b>:", reply_markup=kb)
        return

    send_msg(chat_id, "Неизвестная команда. Откройте /help для списка команд.")


def handle_callback(cq: dict[str, Any]) -> None:
    cq_id = cq.get("id")
    data = str(cq.get("data") or "")
    msg = cq.get("message") or {}
    chat_id = (msg.get("chat") or {}).get("id")
    message_id = msg.get("message_id")
    from_user = cq.get("from") or {}

    if cq_id:
        tg_call("answerCallbackQuery", {"callback_query_id": cq_id})
    if not chat_id:
        return

    if data.startswith("list:"):
        _, tier, page_s = data.split(":", 2)
        t, kb = render_list_page(tier, int(page_s) if page_s.isdigit() else 1)
        if message_id:
            edit_msg(chat_id, message_id, t, reply_markup=kb)
        else:
            send_msg(chat_id, t, reply_markup=kb)
    elif data.startswith("top:"):
        _, board_type = data.split(":", 1)
        t, kb = render_top_page(board_type)
        if message_id:
            edit_msg(chat_id, message_id, t, reply_markup=kb)
        else:
            send_msg(chat_id, t, reply_markup=kb)
    elif data.startswith("random:"):
        _, tier = data.split(":", 1)
        res = api_get(f"/random?tier={urllib.parse.quote(tier)}")
        lv = res.get("level")
        if res.get("ok") and lv:
            send_level_card(chat_id, lv, extra_buttons=[[{"text": "🎲 Ещё раз", "callback_data": f"random:{tier}"}]])
    elif data == "changelog":
        handle_message({"chat": {"id": chat_id}, "from": from_user, "text": "/changelog"})
    elif data == "me":
        handle_message({"chat": {"id": chat_id}, "from": from_user, "text": "/me"})
    elif data == "login":
        handle_auth_login(chat_id, from_user, auto_register=False)
    elif data.startswith("rev:"):
        sender_id = str(from_user.get("id") or "")
        if STAFF_TG_IDS and sender_id not in STAFF_TG_IDS:
            send_msg(chat_id, "⛔ Только для стаффа.")
            return
        _, ok_flag, sub_s = data.split(":", 2)
        approve = ok_flag == "1"
        reviewer = from_user.get("username") or from_user.get("first_name") or sender_id
        res = api_post("/bot/review", {
            "submission_id": int(sub_s),
            "approve": approve,
            "review_note": f"Reviewed via Telegram by @{reviewer}",
        })
        if res.get("ok"):
            verdict = "одобрена ✅" if approve else "отклонена ❌"
            if message_id:
                edit_msg(chat_id, message_id, f"Заявка <b>#{esc(sub_s)}</b> {verdict}")
        else:
            send_msg(chat_id, f"❌ Ошибка: {esc(res.get('error', 'Unauthorized'))}")


def register_commands() -> None:
    tg_call("setMyCommands", {
        "commands": [
            {"command": "start", "description": "Главное меню"},
            {"command": "login", "description": "Войти на сайт через бота"},
            {"command": "register", "description": "Создать аккаунт через Telegram"},
            {"command": "link", "description": "Привязать существующий аккаунт"},
            {"command": "me", "description": "Мой профиль"},
            {"command": "level", "description": "Поиск уровня (топ / название / ID)"},
            {"command": "list", "description": "Список уровней листа"},
            {"command": "player", "description": "Профиль игрока"},
            {"command": "top", "description": "Топ игроков / стран / кланов / креаторов"},
            {"command": "random", "description": "Случайный демон"},
            {"command": "pending", "description": "Pending List"},
            {"command": "upcoming", "description": "Upcoming демоны"},
            {"command": "changelog", "description": "Последние изменения листа"},
            {"command": "submit", "description": "Отправить рекорд"},
            {"command": "help", "description": "Список всех команд"},
        ]
    })


def main() -> None:
    if not TG_TOKEN:
        raise SystemExit("Set TELEGRAM_BOT_TOKEN environment variable (or .env file) first.")
    register_commands()
    offset = 0
    print(f"True DemonList Telegram bot started (API: {API_BASE})")
    while True:
        try:
            updates = tg_call("getUpdates", {"offset": offset, "timeout": 25}, timeout=35)
            for upd in updates.get("result", []):
                offset = upd["update_id"] + 1
                if "callback_query" in upd:
                    handle_callback(upd["callback_query"])
                elif "message" in upd:
                    handle_message(upd["message"])
        except KeyboardInterrupt:
            print("Telegram bot stopped.")
            break
        except Exception as exc:
            print(f"Poll error: {exc}")
            time.sleep(3)


if __name__ == "__main__":
    main()
