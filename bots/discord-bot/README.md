# True DemonList — Discord Bot

Отдельный Discord-бот на `discord.py 2.x` со слэш-командами и интерактивными кнопками.

## Возможности
- **Авторизация на сайте**: `/login` (одноразовая кнопка входа + 6-значный код в ephemeral-сообщении), `/register [username]`, `/link <dc_token>`
- **Просмотр листа и топа**: `/level`, `/list` (с кнопками ◀ Prev / Next ▶), `/top` (`players`, `countries`, `clans`, `creators`), `/profile`, `/player`, `/random` (с кнопкой Reroll), `/pending`, `/upcoming`, `/changelog`
- **Рекорды и модерация**: `/submit`, `/review <submission_id>` (кнопки Approve / Reject для стаффа)

## Запуск
1. Установите зависимости:
   ```bash
   pip install -r requirements.txt
   ```
2. Скопируйте `.env.example` в `.env` и укажите `DISCORD_BOT_TOKEN`, `API_BASE_URL` и `BOT_API_TOKEN` (создаётся в *Админка → Платформа → API Tokens*).
3. Запустите:
   ```bash
   python3 bot.py
   ```
