# True DemonList — Telegram Bot

Отдельный Telegram-бот на чистом Python 3.10+ (без внешних библиотек).

## Возможности
- **Авторизация на сайте**: `/login` (одноразовая кнопка входа + 6-значный код), `/register [ник]` (регистрация и привязка из Telegram), `/link tg_...` и `/start tg_...`
- **Просмотр листа и топа**: `/level`, `/list` (с пагинацией и переключением Main/Extended/Advanced/Unbounded), `/top` (игроки, страны, кланы, креаторы), `/player`, `/me`, `/random`, `/pending`, `/upcoming`, `/changelog`
- **Рекорды и модерация**: `/submit Уровень | 100 | https://youtu.be/...`, `/review <id>` (для стаффа)

## Запуск
1. Скопируйте `.env.example` в `.env` и заполните `TELEGRAM_BOT_TOKEN`, `API_BASE_URL` и `BOT_API_TOKEN` (токен создаётся в *Админка → Платформа → API Tokens* с правами `read,notify,admin`).
2. Запустите:
   ```bash
   python3 bot.py
   ```
