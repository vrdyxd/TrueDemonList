"""
True DemonList — Standalone Discord Bot (discord.py 2.x Slash Commands + Interactive UI)

Features:
  - Website Auth & Account Linking: /login (ephemeral magic link + 6-digit code), /register, /link <dc_token>
  - Profiles & Leaderboards: /profile, /player [query], /top [players|countries|clans|creators]
  - Level Browser & Lookup: /level <query>, /list [tier] [page] (interactive pagination), /random [tier] (reroll button)
  - List Feeds: /pending, /upcoming, /changelog
  - Records & Staff Review: /submit, /review <submission_id> (Approve/Reject buttons)

Environment variables (can also be placed in a `.env` file next to bot.py):
  DISCORD_BOT_TOKEN   Discord bot token (required)
  API_BASE_URL        e.g. https://your-list.example.com/api/v1 (required)
  BOT_API_TOKEN       Token generated in /admin?section=platform (required for /login, /link, /submit, /review)
  SITE_URL            Optional public site root (inferred from API_BASE_URL if omitted)
  STAFF_ROLE_ID       Optional Discord role ID allowed to run /review (otherwise requires Manage Messages / Admin)
"""

from __future__ import annotations

import os
import urllib.parse
from pathlib import Path
from typing import Any

import aiohttp
import discord
from discord import app_commands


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

TOKEN = os.environ.get("DISCORD_BOT_TOKEN", "").strip()
API_BASE = os.environ.get("API_BASE_URL", "http://127.0.0.1:8000/api/v1").rstrip("/")
BOT_API_TOKEN = os.environ.get("BOT_API_TOKEN", "").strip()
SITE_URL = os.environ.get("SITE_URL", "").strip().rstrip("/") or API_BASE.removesuffix("/api/v1")
STAFF_ROLE_ID = int(os.environ["STAFF_ROLE_ID"]) if os.environ.get("STAFF_ROLE_ID", "").strip().isdigit() else 0

ACCENT_COLOR = 0x6366F1

intents = discord.Intents.default()
client = discord.Client(intents=intents)
tree = app_commands.CommandTree(client)


def auth_headers() -> dict[str, str]:
    headers = {"Accept": "application/json", "User-Agent": "TrueDemonList-DiscordBot/3.0"}
    if BOT_API_TOKEN:
        headers["Authorization"] = f"Bearer {BOT_API_TOKEN}"
    return headers


async def api_get(path: str) -> dict[str, Any]:
    try:
        async with aiohttp.ClientSession() as session:
            async with session.get(f"{API_BASE}{path}", headers=auth_headers(), timeout=aiohttp.ClientTimeout(total=15)) as resp:
                return await resp.json(content_type=None)
    except Exception as exc:
        return {"ok": False, "error": str(exc)}


async def api_post(path: str, payload: dict[str, Any]) -> dict[str, Any]:
    try:
        async with aiohttp.ClientSession() as session:
            async with session.post(f"{API_BASE}{path}", json=payload, headers=auth_headers(), timeout=aiohttp.ClientTimeout(total=15)) as resp:
                return await resp.json(content_type=None)
    except Exception as exc:
        return {"ok": False, "error": str(exc)}


def build_level_embed(lv: dict[str, Any]) -> discord.Embed:
    pos = lv.get("position", "?")
    name = lv.get("name", "Level")
    url = str(lv.get("url") or f"{SITE_URL}/demons/{pos}")
    if url.startswith("/"):
        url = f"{SITE_URL}{url}"

    score_full = float(lv.get("score_full", lv.get("full_score", 0.0)) or 0.0)
    score_list = lv.get("score_list_percent", lv.get("list_percent_score"))
    req = lv.get("requirement", 100)
    victors = lv.get("victor_count", lv.get("victors_count", 0))

    embed = discord.Embed(
        title=f"#{pos} — {name}",
        url=url,
        description=f"Published by **{lv.get('publisher') or '—'}** | Verified by **{lv.get('verifier') or '—'}**",
        color=ACCENT_COLOR,
    )
    embed.add_field(name="100% Points", value=f"**{score_full:.2f}** pts", inline=True)
    embed.add_field(
        name=f"List % ({req}%+)",
        value=f"**{float(score_list):.2f}** pts" if score_list is not None else "100% only",
        inline=True,
    )
    embed.add_field(name="Victors", value=str(victors), inline=True)
    if lv.get("level_id"):
        embed.add_field(name="GD Level ID", value=f"`{lv['level_id']}`", inline=True)
    if lv.get("level_length"):
        embed.add_field(name="Length", value=str(lv["level_length"]), inline=True)

    tags = [t["name"] for t in (lv.get("tags") or []) if isinstance(t, dict) and t.get("name")]
    if tags:
        embed.add_field(name="Tags", value=", ".join(tags), inline=False)

    thumb = str(lv.get("thumbnail_url") or "").strip()
    banner = str((lv.get("banner") or {}).get("still_url") or (lv.get("banner") or {}).get("static_url") or "").strip()
    if thumb.startswith("https://"):
        embed.set_image(url=thumb)
    elif banner.startswith("https://"):
        embed.set_image(url=banner)
    return embed


def build_player_embed(p: dict[str, Any]) -> discord.Embed:
    clan_prefix = f"[{p['clan_tag']}] " if p.get("clan_tag") else ""
    loc_parts = [x for x in [p.get("country_name"), p.get("subdivision_name")] if x]
    loc = " / ".join(loc_parts)
    embed = discord.Embed(
        title=f"{p.get('flag', '')} {clan_prefix}{p.get('display_name', 'Player')}".strip(),
        url=p.get("profile_url") or f"{SITE_URL}/players/{p.get('id', '')}",
        description=(f"📍 {loc}  •  `@{p.get('username', '')}`" if loc else f"`@{p.get('username', '')}`"),
        color=ACCENT_COLOR,
    )
    embed.add_field(name="Points", value=f"**{float(p.get('points') or 0.0):.2f}** pts", inline=True)
    embed.add_field(name="World Rank", value=f"#{p['world_rank']}" if p.get("world_rank") else "—", inline=True)
    embed.add_field(name="Country Rank", value=f"#{p['country_rank']}" if p.get("country_rank") else "—", inline=True)
    embed.add_field(name="Completed", value=str(p.get("completed_count", 0)), inline=True)
    embed.add_field(name="Verified", value=str(p.get("verified_count", 0)), inline=True)
    if isinstance(p.get("hardest"), dict):
        embed.add_field(
            name="Hardest Demon",
            value=f"#{p['hardest']['position']} {p['hardest']['name']}",
            inline=False,
        )
    avatar = str(p.get("avatar_url") or "").strip()
    if avatar.startswith("https://"):
        embed.set_thumbnail(url=avatar)
    return embed


def build_list_embed(tier: str, page: int, data: dict[str, Any]) -> discord.Embed:
    items = data.get("items") or []
    total = int(data.get("total") or 0)
    tier_title = tier.capitalize()
    if not items:
        return discord.Embed(title=f"Level List — {tier_title}", description="No levels found.", color=ACCENT_COLOR)
    lines = []
    for lv in items:
        pts = float(lv.get("score_full", lv.get("full_score", 0.0)) or 0.0)
        lines.append(f"**#{lv.get('position')}** {lv.get('name')} — *{lv.get('verifier') or lv.get('publisher') or '—'}* (`{pts:.2f} pts`)")
    embed = discord.Embed(
        title=f"Level List — {tier_title} (Page {page})",
        url=f"{SITE_URL}/list",
        description="\n".join(lines),
        color=ACCENT_COLOR,
    )
    embed.set_footer(text=f"Total levels in section: {total}")
    return embed


class ListPaginationView(discord.ui.View):
    def __init__(self, tier: str, page: int, has_more: bool) -> None:
        super().__init__(timeout=180)
        self.tier = tier
        self.page = page
        self.btn_prev.disabled = page <= 1
        self.btn_next.disabled = not has_more

    async def _update(self, interaction: discord.Interaction, new_page: int) -> None:
        await interaction.response.defer()
        res = await api_get(f"/levels?tier={urllib.parse.quote(self.tier)}&page={new_page}&limit=10")
        data = res.get("data") or {}
        self.page = new_page
        self.btn_prev.disabled = self.page <= 1
        self.btn_next.disabled = not bool(data.get("has_more"))
        await interaction.edit_original_response(embed=build_list_embed(self.tier, self.page, data), view=self)

    @discord.ui.button(label="◀ Prev", style=discord.ButtonStyle.secondary)
    async def btn_prev(self, interaction: discord.Interaction, button: discord.ui.Button) -> None:
        await self._update(interaction, max(1, self.page - 1))

    @discord.ui.button(label="Next ▶", style=discord.ButtonStyle.secondary)
    async def btn_next(self, interaction: discord.Interaction, button: discord.ui.Button) -> None:
        await self._update(interaction, self.page + 1)


class RandomRerollView(discord.ui.View):
    def __init__(self, tier: str) -> None:
        super().__init__(timeout=180)
        self.tier = tier

    @discord.ui.button(label="🎲 Roll Again", style=discord.ButtonStyle.primary)
    async def btn_reroll(self, interaction: discord.Interaction, button: discord.ui.Button) -> None:
        await interaction.response.defer()
        res = await api_get(f"/random?tier={urllib.parse.quote(self.tier)}")
        lv = res.get("level")
        if res.get("ok") and lv:
            await interaction.edit_original_response(embed=build_level_embed(lv), view=self)


class ReviewButtons(discord.ui.View):
    def __init__(self, submission_id: int) -> None:
        super().__init__(timeout=300)
        self.submission_id = submission_id

    async def _send_review(self, interaction: discord.Interaction, approve: bool) -> None:
        await interaction.response.defer(ephemeral=True)
        payload = {
            "submission_id": self.submission_id,
            "approve": approve,
            "review_note": f"Reviewed via Discord by {interaction.user}",
        }
        data = await api_post("/bot/review", payload)
        if data.get("ok"):
            await interaction.followup.send(
                f"Submission **#{self.submission_id}** {'approved ✅' if approve else 'rejected ❌'}.",
                ephemeral=True,
            )
        else:
            await interaction.followup.send(f"Error: {data.get('error', 'Unauthorized')}", ephemeral=True)

    @discord.ui.button(label="✅ Approve", style=discord.ButtonStyle.success)
    async def btn_approve(self, interaction: discord.Interaction, button: discord.ui.Button) -> None:
        await self._send_review(interaction, True)

    @discord.ui.button(label="❌ Reject", style=discord.ButtonStyle.danger)
    async def btn_reject(self, interaction: discord.Interaction, button: discord.ui.Button) -> None:
        await self._send_review(interaction, False)


async def _do_auth_login(interaction: discord.Interaction, auto_register: bool, desired_username: str = "") -> None:
    await interaction.response.defer(ephemeral=True)
    if not BOT_API_TOKEN:
        await interaction.followup.send("⚠️ `BOT_API_TOKEN` is not configured on the bot.", ephemeral=True)
        return
    avatar_hash = interaction.user.avatar.key if interaction.user.avatar else ""
    res = await api_post("/bot/auth-login", {
        "provider": "discord",
        "external_id": str(interaction.user.id),
        "username": interaction.user.name,
        "display_name": interaction.user.display_name,
        "avatar_hash": avatar_hash,
        "auto_register": auto_register,
        "desired_username": desired_username,
    })
    if not res.get("ok"):
        if res.get("linked") is False:
            await interaction.followup.send(
                "🔒 Your Discord account is not linked yet.\n"
                "• Already have an account? Go to **Account Settings** on the website, click **Generate Discord Bot Link Command**, and run `/link dc_...`.\n"
                "• New here? Run `/register` to create and link an account right away.",
                ephemeral=True,
            )
            return
        await interaction.followup.send(f"❌ Auth error: {res.get('error', 'Unknown error')}", ephemeral=True)
        return

    u = res.get("user") or {}
    code = str(res.get("code") or "")
    login_url = str(res.get("login_url") or "")
    embed = discord.Embed(
        title="🎉 Account Created & Linked!" if res.get("created") else "🔐 Website Sign-In",
        description=(
            f"Account: **{u.get('display_name')}** (`@{u.get('username')}`)\n\n"
            f"🔑 One-time 6-digit login code: **`{code}`**\n"
            f"⏳ Valid for **10 minutes** (single-use). Do not share this link or code."
        ),
        color=0x22C55E if res.get("created") else ACCENT_COLOR,
    )
    view = discord.ui.View()
    if login_url:
        view.add_item(discord.ui.Button(label="🚀 Sign in (1-click)", url=login_url))
    await interaction.followup.send(embed=embed, view=view, ephemeral=True)


@tree.command(name="login", description="Get a 1-time link and 6-digit code to sign in to the website")
async def cmd_login(interaction: discord.Interaction) -> None:
    await _do_auth_login(interaction, auto_register=False)


@tree.command(name="register", description="Create and link a website account directly from Discord")
@app_commands.describe(username="Optional desired website username (3-26 chars)")
async def cmd_register(interaction: discord.Interaction, username: str | None = None) -> None:
    await _do_auth_login(interaction, auto_register=True, desired_username=(username or "").strip())


@tree.command(name="link", description="Link your existing website account using a dc_ token from Account Settings")
@app_commands.describe(token="Token starting with dc_ from Account Settings")
async def cmd_link(interaction: discord.Interaction, token: str) -> None:
    await interaction.response.defer(ephemeral=True)
    avatar_hash = interaction.user.avatar.key if interaction.user.avatar else ""
    res = await api_post("/bot/discord-link", {
        "token": token.strip(),
        "discord_user_id": str(interaction.user.id),
        "username": interaction.user.name,
        "avatar_hash": avatar_hash,
    })
    if res.get("ok"):
        await interaction.followup.send(
            f"✅ Linked to website account **`@{res.get('username', '')}`**! You can now use `/profile`, `/login`, and `/submit`.",
            ephemeral=True,
        )
    else:
        await interaction.followup.send(f"❌ {res.get('error', 'Invalid or expired link token.')}", ephemeral=True)


@tree.command(name="profile", description="View your own linked player profile")
async def cmd_profile(interaction: discord.Interaction) -> None:
    await interaction.response.defer()
    data = await api_get("/players/" + urllib.parse.quote(str(interaction.user.id)))
    if not data.get("ok") or not data.get("player"):
        await interaction.followup.send("Your Discord account is not linked yet. Use `/link dc_...` or `/register`.", ephemeral=True)
        return
    await interaction.followup.send(embed=build_player_embed(data["player"]))


@tree.command(name="player", description="Lookup a player profile by username, ID, or Discord user")
@app_commands.describe(query="Username, ID, or leave blank to check your linked profile")
async def cmd_player(interaction: discord.Interaction, query: str | None = None) -> None:
    await interaction.response.defer()
    lookup = (query or str(interaction.user.id)).strip()
    data = await api_get("/players/" + urllib.parse.quote(lookup))
    if not data.get("ok") or not data.get("player"):
        await interaction.followup.send(f"Player not found: `{lookup}`")
        return
    await interaction.followup.send(embed=build_player_embed(data["player"]))


@tree.command(name="level", description="Lookup a level on the list by rank, GD ID, or name")
@app_commands.describe(query="Rank (e.g. 1), GD level ID, or level name")
async def cmd_level(interaction: discord.Interaction, query: str) -> None:
    await interaction.response.defer()
    data = await api_get("/levels/" + urllib.parse.quote(query.strip()))
    if not data.get("ok") or not data.get("level"):
        await interaction.followup.send(f"Level not found: `{query}`")
        return
    await interaction.followup.send(embed=build_level_embed(data["level"]))


@tree.command(name="list", description="Browse levels by tier with pagination")
@app_commands.choices(tier=[
    app_commands.Choice(name="Main (#1–75)", value="main"),
    app_commands.Choice(name="Extended (#76–150)", value="extended"),
    app_commands.Choice(name="Advanced (#151–300)", value="advanced"),
    app_commands.Choice(name="Unbounded (#301+)", value="unbounded"),
    app_commands.Choice(name="All Levels", value="all"),
])
@app_commands.describe(tier="List section", page="Page number (default 1)")
async def cmd_list(interaction: discord.Interaction, tier: str = "main", page: int = 1) -> None:
    await interaction.response.defer()
    page = max(1, page)
    res = await api_get(f"/levels?tier={urllib.parse.quote(tier)}&page={page}&limit=10")
    data = res.get("data") or {}
    view = ListPaginationView(tier, page, bool(data.get("has_more")))
    await interaction.followup.send(embed=build_list_embed(tier, page, data), view=view)


@tree.command(name="top", description="Show top players, countries, clans, or creators")
@app_commands.choices(board_type=[
    app_commands.Choice(name="Players", value="players"),
    app_commands.Choice(name="Countries", value="countries"),
    app_commands.Choice(name="Clans", value="clans"),
    app_commands.Choice(name="Creators", value="creators"),
])
@app_commands.describe(board_type="Leaderboard category", limit="How many entries to show (1-20)")
async def cmd_top(interaction: discord.Interaction, board_type: str = "players", limit: int = 10) -> None:
    await interaction.response.defer()
    limit = max(1, min(20, limit))
    data = await api_get(f"/leaderboard?type={board_type}&limit={limit}")
    items = data.get("items") or []
    if not items:
        await interaction.followup.send("Leaderboard is empty.")
        return

    lines = []
    for idx, item in enumerate(items, 1):
        rank = item.get("rank") or item.get("world_rank") or idx
        if board_type == "players":
            tag = f"[{item['clan_tag']}] " if item.get("clan_tag") else ""
            lines.append(f"**#{rank}** {item.get('flag', '')} {tag}{item.get('display_name')} — `{float(item.get('points') or 0.0):.2f} pts`")
        elif board_type == "countries":
            pts = float(item.get("points") or item.get("total_points") or 0.0)
            name = item.get("country_name") or item.get("name") or item.get("country_code") or "—"
            lines.append(f"**#{rank}** {item.get('flag', '')} {name} — `{pts:.2f} pts`")
        elif board_type == "clans":
            pts = float(item.get("total_points") or 0.0)
            lines.append(f"**#{rank}** [{item.get('tag')}] {item.get('name')} ({item.get('member_count', 0)} members) — `{pts:.2f} pts`")
        else:
            pts = float(item.get("creator_points") or item.get("score") or item.get("points") or 0.0)
            cnt = item.get("levels_count") or item.get("level_count") or 0
            lines.append(f"**#{rank}** {item.get('name')} ({cnt} levels) — `{pts:.1f}`")

    embed = discord.Embed(
        title=f"Top {len(items)} {board_type.capitalize()}",
        url=f"{SITE_URL}/stats",
        description="\n".join(lines),
        color=ACCENT_COLOR,
    )
    await interaction.followup.send(embed=embed)


@tree.command(name="random", description="Roll a random demon from the list")
@app_commands.choices(tier=[
    app_commands.Choice(name="All", value="all"),
    app_commands.Choice(name="Main (#1–75)", value="main"),
    app_commands.Choice(name="Extended (#76–150)", value="extended"),
    app_commands.Choice(name="Advanced (#151–300)", value="advanced"),
    app_commands.Choice(name="Unbounded (#301+)", value="unbounded"),
])
async def cmd_random(interaction: discord.Interaction, tier: str = "all") -> None:
    await interaction.response.defer()
    res = await api_get(f"/random?tier={urllib.parse.quote(tier)}")
    lv = res.get("level")
    if not res.get("ok") or not lv:
        await interaction.followup.send("No levels found for that tier.")
        return
    await interaction.followup.send(embed=build_level_embed(lv), view=RandomRerollView(tier))


@tree.command(name="pending", description="Show levels currently on the Pending List")
async def cmd_pending(interaction: discord.Interaction) -> None:
    await interaction.response.defer()
    res = await api_get("/pending")
    items = (res.get("items") or [])[:15]
    if not items:
        await interaction.followup.send("Pending List is empty.")
        return
    lines = [
        f"• **{it.get('name')}**{(' `' + str(it['expected_rank']) + '`') if it.get('expected_rank') else ''} — *{it.get('verifier') or '—'}* ({it.get('status') or 'queued'})"
        for it in items
    ]
    embed = discord.Embed(title="⏳ Pending List", url=f"{SITE_URL}/pending", description="\n".join(lines), color=ACCENT_COLOR)
    await interaction.followup.send(embed=embed)


@tree.command(name="upcoming", description="Show upcoming unverified demons")
async def cmd_upcoming(interaction: discord.Interaction) -> None:
    await interaction.response.defer()
    res = await api_get("/upcoming")
    items = (res.get("items") or [])[:15]
    if not items:
        await interaction.followup.send("Upcoming list is empty.")
        return
    lines = []
    for it in items:
        wr = f" (WR: {it['wr_percent']}%)" if it.get("wr_percent") else ""
        lines.append(f"• **{it.get('name')}** — {it.get('verifier') or 'TBA'}{wr}")
    embed = discord.Embed(title="🔥 Upcoming Demons", url=f"{SITE_URL}/upcoming", description="\n".join(lines), color=ACCENT_COLOR)
    await interaction.followup.send(embed=embed)


@tree.command(name="changelog", description="Show latest list placements and movements")
@app_commands.describe(limit="Number of entries (1-20)")
async def cmd_changelog(interaction: discord.Interaction, limit: int = 10) -> None:
    await interaction.response.defer()
    limit = max(1, min(20, limit))
    res = await api_get(f"/changelog?limit={limit}")
    items = res.get("items") or []
    if not items:
        await interaction.followup.send("Changelog is empty.")
        return
    lines = []
    for e in items:
        old_p, new_p = e.get("old_position"), e.get("new_position")
        mv = f"`#{old_p} → #{new_p}`" if old_p and new_p else (f"`#{new_p}`" if new_p else "")
        lines.append(f"• `{e.get('date', '')}` **{e.get('demon_name')}** ({e.get('action')}) {mv}")
    embed = discord.Embed(title="📰 Latest List Changes", url=f"{SITE_URL}/changelog", description="\n".join(lines), color=ACCENT_COLOR)
    await interaction.followup.send(embed=embed)


@tree.command(name="submit", description="Submit a level completion record from Discord")
@app_commands.describe(level="Level name or rank", progress="Percent (1-100)", video_url="YouTube/video proof link", notes="Optional notes or raw footage link")
async def cmd_submit(interaction: discord.Interaction, level: str, progress: int, video_url: str, notes: str | None = None) -> None:
    await interaction.response.defer(ephemeral=True)
    payload = {
        "demon_name": level.strip(),
        "player_name": interaction.user.display_name,
        "discord_user_id": str(interaction.user.id),
        "progress": max(1, min(100, progress)),
        "video_url": video_url.strip(),
        "notes": (notes or "Submitted via Discord Bot").strip(),
    }
    data = await api_post("/bot/submit", payload)
    if data.get("ok"):
        await interaction.followup.send(
            f"✅ Submission **#{data.get('submission_id')}** received for **{level}** ({progress}%)!",
            ephemeral=True,
        )
    else:
        await interaction.followup.send(f"❌ Error: {data.get('error', 'Failed')}", ephemeral=True)


@tree.command(name="review", description="[Staff] Approve or reject a pending record submission")
@app_commands.describe(submission_id="Submission numeric ID from Admin Panel")
async def cmd_review(interaction: discord.Interaction, submission_id: int) -> None:
    is_staff = False
    if isinstance(interaction.user, discord.Member):
        if STAFF_ROLE_ID > 0:
            is_staff = any(r.id == STAFF_ROLE_ID for r in interaction.user.roles)
        else:
            perms = interaction.user.guild_permissions
            is_staff = perms.administrator or perms.manage_messages
    if not is_staff:
        await interaction.response.send_message("⛔ Staff permissions required.", ephemeral=True)
        return
    await interaction.response.send_message(
        f"🛡 Review submission **#{submission_id}**:",
        view=ReviewButtons(submission_id),
        ephemeral=True,
    )


@client.event
async def on_ready() -> None:
    await tree.sync()
    print(f"True DemonList Discord bot online as {client.user} (API: {API_BASE})")


if __name__ == "__main__":
    if not TOKEN:
        raise SystemExit("Set DISCORD_BOT_TOKEN environment variable (or .env file) first.")
    client.run(TOKEN)
