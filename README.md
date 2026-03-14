# ChatIO

Real-time private 1:1 messaging built with **Laravel 12**, **Vue 3**, **Inertia**, and **Laravel Reverb**. Includes attachments, replies, read receipts, and live unread counters.

---

## Content

- [Functionality & UI](#functionality--ui)
- [Tech stack & modules](#tech-stack--modules)
- [Environment](#environment)
- [Installation & run](#installation--run)
- [Deploy](#deploy)
- [Tests & coverage](#tests--coverage)
- [Code standards](#code-standards)
- [Architecture](#architecture)
- [License](#license)

---

## Functionality & UI

### Authentication

- **Register** and **Login** (Laravel Breeze).
- Email verification and password reset flows.

![Login / Register](docs/screenshots/auth.png)

---

### Dashboard (chat list)

- List of all other users with search.
- Unread count badge per conversation.
- Real-time update of unread count when a new message arrives (WebSockets).

![Dashboard – chat list](docs/screenshots/dashboard.png)

---

### Conversation view

- **Messages** in a scrollable thread with date separators and floating date.
- **Reply to message**: quote bar above composer; reply preview in bubbles.
- **Attachments**: images, audio, video, and files; drag-and-drop or attach button.
- **Audio messages**: inline player with play/pause, seek, and volume.
- **Read receipts**: messages marked read when the conversation is opened; sender sees updates via WebSockets.
- **Real-time**: new messages and read state without reload.

![Conversation](docs/screenshots/conversation.png)

---

### Profile

- Edit name, email, and avatar.
- Change password and delete account.

![Profile](docs/screenshots/profile.png)

---

## Tech stack & modules

### Backend (PHP)

| Package | Purpose |
|--------|---------|
| **laravel/framework** ^12 | App framework |
| **inertiajs/inertia-laravel** ^2 | Inertia server adapter |
| **laravel/reverb** ^1.8 | WebSocket server |
| **laravel/sanctum** ^4 | API auth (optional) |
| **tightenco/ziggy** ^2 | Route helpers in JS |

### Frontend (Node)

| Package | Purpose |
|--------|---------|
| **vue** ^3.4 | UI framework |
| **@inertiajs/vue3** ^2 | Inertia client |
| **vite** ^7 | Build & dev server |
| **laravel-vite-plugin** ^2 | Laravel + Vite |
| **tailwindcss** ^3 | Styling |
| **laravel-echo** + **pusher-js** | Reverb/WebSocket client |

### Dev & quality

| Tool | Purpose |
|------|---------|
| **laravel/breeze** ^2.4 | Auth scaffolding (Inertia + Vue) |
| **laravel/pint** ^1.24 | PHP code style (PSR / Laravel) |
| **phpunit/phpunit** ^11.5 | Tests |
| **laravel/sail** ^1.41 | Local Docker (optional) |

---

## Environment

### Required env vars

Create `.env` from `.env.example` and set at least:

```env
APP_NAME=ChatIO
APP_ENV=local
APP_KEY=base64:...          # php artisan key:generate
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=pgsql         # or mysql, sqlite
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=chatio
DB_USERNAME=...
DB_PASSWORD=...

# Reverb (WebSockets) – server bind + client URL
REVERB_APP_ID=chatio
REVERB_APP_KEY=...
REVERB_APP_SECRET=...
REVERB_SERVER_HOST=0.0.0.0
REVERB_SERVER_PORT=8080
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http
# Frontend (Vite) – must match so browser can connect
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
VITE_REVERB_SCHEME=http
```

### Optional

- **BROADCAST_CONNECTION=reverb** – use Reverb for broadcasting (default in config).
- **SESSION_DRIVER**, **CACHE_STORE**, **QUEUE_CONNECTION** – per your hosting.

---

## Installation & run

### Local (without Sail)

```bash
composer install
cp .env.example .env
php artisan key:generate
# Set DB_* and REVERB_* in .env

php artisan migrate
php artisan storage:link
npm install && npm run build

# Start app (e.g. php artisan serve)
# Start Reverb (host + port; or set REVERB_SERVER_HOST / REVERB_SERVER_PORT in .env):
php artisan reverb:start --host=0.0.0.0 --port=8080
# Optional: php artisan queue:work
```

### Local with Sail

```bash
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
# Configure .env for Sail (DB_HOST=pgsql, etc.)

./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail npm install && ./vendor/bin/sail npm run dev
```

App: `http://localhost` (or Sail URL). Reverb: typically `ws://localhost:8080`.

### Why run Reverb?

**Reverb** is the WebSocket server. The deploy scripts only build and migrate; they don’t start Reverb. For **real-time messages** (live delivery, unread badges, read receipts) you must run it:

- **Local:** `php artisan reverb:start --host=0.0.0.0 --port=8080` (or the same with `./vendor/bin/sail artisan`) in a separate terminal. Set `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` in `.env` to avoid passing them each time.
- **Production:** Run it as a long-lived process (e.g. [Supervisor](https://laravel.com/docs/reverb#running-reverb)) so it stays up after deploy.

Without Reverb, the app works but messages and read state only update on refresh.

---

## Deploy

Two scripts are provided in the project root.

**Production (no Docker):**

```bash
./deploy.sh          # deploy
./deploy.sh --pull   # git pull then deploy
```

**Local / Sail:**

```bash
./deploy-sail.sh
./deploy-sail.sh --pull
```

They run: Composer install, NPM install + build, config/route/view cache, migrate, storage link. Sail version uses `./vendor/bin/sail` for all commands.

---

## Tests & coverage

- **Target coverage:** 80%+ (aim for 89% where possible).
- **Run tests:** `php artisan test` or `./vendor/bin/sail artisan test`.
- **Coverage:** `php artisan test --coverage` (requires PCOV or Xdebug).

### Test layout

- **Feature:** Send message (validation, guest, reply, attachments), conversation page, dashboard, profile, auth flows.
- **Unit:** Domain `Message`, `AttachmentType` enum, `EloquentMessageRepository`, `GetConversationForView`, `ListChatUsers`, `StoreMessageAttachments`, `MessageSent` / `MessagesRead` events, request validation.
- **Data providers:** External PHPUnit data providers (e.g. `Tests\DataProviders\*`) used via `#[DataProviderExternal]` for validation and enum tests.

---

## Code standards

- **PHP:** [Laravel Pint](https://laravel.com/docs/pint) (Laravel preset).  
  - Fix: `composer pint`  
  - Check only: `composer pint:check`
- **Strict types:** `declare(strict_types=1);` in all app and test PHP files.
- **Architecture:** DDD-style (Domain / Application / Infrastructure) for messaging; controllers stay thin.

---

## Architecture

- **Domain:** `Message` value object, `MessageRepositoryInterface`.
- **Application:** `SendMessageAndBroadcast`, `GetConversationForView`, `StoreMessageAttachments`, `ListChatUsers`; all persistence via repository.
- **Infrastructure:** `EloquentMessageRepository`; Reverb for broadcasting.
- **HTTP:** Controllers call application services; validation in Form Requests.

---

## License

MIT.
