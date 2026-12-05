# FPCAllentown Tech Toolbox (Laravel)

A Laravel web application for the First Presbyterian Church Allentown (FPCA) Tech Team and church staff.

## Stack & Requirements

- **PHP 8.3+** with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `tokenizer`, and `session`
- **Laravel 13**
- **MySQL / MariaDB** (or SQLite for local development & testing)
- **Vite + Tailwind CSS v4** (compiled frontend assets)
- **Timezone:** `America/New_York` (configured via `APP_TIMEZONE`)
- **Web Document Root:** `public/`

---

## Available Tools & Routes

### Public Landing Page & Admin Dashboard

- **Public Landing Page (`/`):** No login required. Lists public-facing tools (Tech Team Logbook with PIN/access guidance, Recent Worship Services Gallery) and copyable quick links to permanent `/redirect/*` shortlinks (`livestream`, `arabic-livestream`, `announcements`).
- **Admin Dashboard (`/admin`):** Behind authentication (`auth` middleware). Entry point for Tech Director / admin tools (`/tools/links`, `/tools/logbook`, etc.).

### 1. Tech Team Logbook & Issue Tracker

A public-facing logbook for volunteers, pastors, and staff paired with an authenticated issue tracker for the Tech Director.

- **Public Logbook Form (`/logbook`):** No login required. Supports:
  - **Locations & Roles:**
    - **Fellowship Hall** (*Contemporary Service & Rehearsal*): `Audio`, `Lighting`, `Slides`, `Livestream`, `General / Overall Worship`
    - **Sanctuary** (*Traditional Service*): `Audio`, `Slides`, `Livestream`, `General / Overall Worship`
    - **Chapel** (*Arabic, Chin/Burmese & Small Services*): `Audio`, `Livestream`, `General / Overall Worship`
  - **Location & Role Deep Links (QR-ready):** Pre-fill the location or both location and role via clean URLs (`/logbook/{location}` or `/logbook/{location}/{role}`, e.g. `/logbook/fellowship-hall`, `/logbook/sanctuary/audio`, `/logbook/chapel/livestream`) or query parameters (`/logbook?location=sanctuary&role=audio`). All deep links support `?pin=` / `?code=` auto-unlock when `LOGBOOK_ACCESS_CODE` is configured (stripping the PIN from the URL after setting the cookie). Copy-ready links for every location and role are available in the Admin Logbook (`/tools/logbook`), with `?pin=` automatically included when PIN protection is enabled.
  - **Outcome & Issue Flagging:** Rate how the service/rehearsal went (`Went Well` / `Had Issues`), optionally flag an issue (`Low`, `Normal`, `Urgent`), and automatically send a `multipart/alternative` email alert via Laravel Mail.
  - **Sidebar Tabs:** Defaults to **Recent Entries** (last 2 weeks, up to 25) alongside **Active Issues** (`Open` and `In Progress`).
- **Public Logbook History (`/logbook/history`):** Read-only, paginated archive filterable by Location, Role, Outcome, Flagged Issues Only, and keyword search.
- **Public Single-Entry View (`/logbook/{id}`):** Streamlined read-only detail card (private admin notes stay hidden unless explicitly shared).
- **Admin Issue Tracker & Log Manager (`/tools/logbook` & `/tools/logbook/{id}`):** Behind authentication (`auth` middleware). Manage issue statuses (`Open`, `In Progress`, `Resolved`, `Dismissed`), priorities, resolution notes (with optional public visibility), promote unflagged logs to issues, delete entries, copy the volunteer link, and send test alert emails.

### 2. Link Redirect Manager & Public Redirector

Time-scheduled shortlinks for livestreams, announcements, and PDF bulletins.

- **Admin Manager (`/tools/links`):** Behind authentication. Schedule links by slug (`livestream`, `arabic-livestream`, `announcements`) and go-live timestamp (`America/New_York`) using a YouTube Video ID (auto-builds an autoplay embed URL), destination URL, or PDF upload (`public/uploads/`).
- **Public Redirect Endpoint (`/redirect/{slug}`):** Resolves the latest active entry (`active_at <= NOW()`) with `no-store` caching headers and a `302` redirect (falls back to `REDIRECT_FALLBACK_URL`, default `https://fpcallentown.org/`).

### 3. Recent Worship Services Embed Gallery

Publicly embeddable, responsive sermon video gallery (`/embed/recent-worship-services`) synced from a YouTube playlist with filters for Preacher, Worship Type, and Upcoming Services.

#### Supported YouTube Tags

```text
worshipType:Traditional
worshipType:Contemporary
worshipType:Arabic
worshipType:Special

preacher:Rev. Taylor Hall
preacher:Rev. Stephanie Anthony
preacher:Rev. Dr. Kathryn Foster
preacher:Rev. Dr. Susan Gilbert Zencka
preacher:Rev. Eliana Maxim
preacher:FPCA Children
preacher:FPCA Confirmands
preacher:Moufid Khoury
preacher:Elias Hazim
preacher:Abraham Pa Cawi
```

### 4. Realm / Mailchimp Phone Sanitizer

Standalone CSV utility (`/mailchimp/sanitize-realm-export`) that locates the phone column (`mobile number`, `primary phone`, `phone`, `phone number`, `cell phone`), strips UTF-8 BOMs, normalizes US numbers to E.164 (`+1XXXXXXXXXX`), and downloads the sanitized CSV.

### Legacy URL Compatibility

Legacy `.php` URLs (`/login.php`, `/logbook/history.php`, `/logbook/view.php?id=...`, `/tools/logbook/view.php?id=...`, `/mailchimp/sanitize-realm-export.php`) automatically redirect (`301`) to their clean Laravel equivalents so existing bookmarks, QR codes, and alert emails continue working.

---

## Setup & Installation

1. **Install dependencies:**
   ```bash
   composer install
   npm install
   npm run build
   ```

2. **Configure environment variables:**
   Copy `.env.example` to `.env`, generate an app key, and configure your database, mail, and YouTube credentials:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Run database migrations:**
   ```bash
   php artisan migrate
   ```

4. **Create an admin user:**
   ```bash
   php artisan toolbox:create-user admin --name="Tech Director" --email="tech@fpca.tech"
   ```

---

## Scheduled Tasks & Artisan Commands

Instead of separate cron scripts, configure a single Laravel scheduler cron entry on your server:

```cron
* * * * * cd /path/to/toolbox && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks defined in `routes/console.php`:
- **Sync YouTube Worship Services** (hourly, respects `CACHE_TIME` cooldown unless `--force` is passed):
  ```bash
  php artisan youtube:sync-worship-services
  php artisan youtube:sync-worship-services --force
  ```
- **Purge Expired Redirect Links & Uploaded PDFs** (daily at 3:00 AM, removes records older than 14 days while preserving each slug's active live link):
  ```bash
  php artisan links:purge-expired
  php artisan links:purge-expired --days=14 --dry-run
  ```

---

## Running Tests

```bash
php artisan test
```
