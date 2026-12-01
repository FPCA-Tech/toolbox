# FPCAllentown Tech Toolbox

A collection of web tools for the First Presbyterian Church Allentown (FPCA) Tech Team and church staff.

## Stack & Requirements

- **PHP 8.2+** with `pdo_mysql`, `mbstring`, `openssl`, `json`, and `session`
- **MySQL / MariaDB** (PDO with native prepared statements)
- **Composer** (`vlucas/phpdotenv`)
- **Frontend:** Tailwind CSS (CDN) and vanilla JavaScript
- **Web Document Root:** `public/` (timezone locked to `America/New_York`)

---

## Available Tools & Routes

### 1. Tech Team Logbook & Issue Tracker

A public-facing logbook for volunteers, pastors, and staff paired with an authenticated issue tracker for the Tech Director.

- **Public Logbook Form (`/logbook/`):** No login required. Supports:
  - **Locations & Roles:**
    - **Fellowship Hall** (*Contemporary Service & Rehearsal*): `Audio`, `Lighting`, `Slides`, `Livestream`, `General / Overall Worship`
    - **Sanctuary** (*Traditional Service*): `Audio`, `Slides`, `Livestream`, `General / Overall Worship`
    - **Chapel** (*Arabic, Chin/Burmese & Small Services*): `Audio`, `Livestream`, `General / Overall Worship`
  - **Outcome & Issue Flagging:** Rate how the service/rehearsal went (`Went Well` / `Had Issues`), optionally flag an issue (`Low`, `Normal`, `Urgent`), and automatically send a `multipart/alternative` email alert.
  - **Sidebar Tabs:** Defaults to **Recent Entries** (last 2 weeks, up to 25) alongside **Active Issues** (`Open` and `In Progress`).
- **Public Logbook History (`/logbook/history.php`):** Read-only, paginated archive filterable by Location, Role, Outcome, Flagged Issues Only, and keyword search.
- **Public Single-Entry View (`/logbook/view.php?id=<id>`):** Streamlined read-only detail card (private admin notes stay hidden unless explicitly shared).
- **Admin Issue Tracker & Log Manager (`/tools/logbook/` & `/tools/logbook/view.php?id=<id>`):** Behind toolbox authentication (`REQUIRE_AUTH = true`). Manage issue statuses (`Open`, `In Progress`, `Resolved`, `Dismissed`), priorities, resolution notes (with optional public visibility), promote unflagged logs to issues, delete entries, copy the volunteer link, and send test alert emails.

---

### 2. Link Redirect Manager & Public Redirector

Time-scheduled shortlinks for livestreams, announcements, and PDF bulletins.

- **Admin Manager (`/tools/links/`):** Behind toolbox authentication. Schedule links by slug (`livestream`, `arabic-livestream`, `announcements`) and go-live timestamp (`America/New_York`) using a YouTube Video ID (auto-builds an autoplay embed URL), destination URL, or PDF upload (`public/uploads/`).
- **Public Redirect Endpoint (`/redirect/<slug>`):** Resolves the latest active entry (`active_at <= NOW()`) with `no-store` caching headers and a `302` redirect (falls back to `https://fpcallentown.org/`).

---

### 3. Recent Worship Services Embed Gallery

Publicly embeddable, responsive sermon video gallery (`/embed/recent-worship-services/`) synced from a YouTube playlist with filters for Preacher, Worship Type, and Upcoming Services.

#### Supported YouTube Description/Tag Metadata

```markdown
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

---

### 4. Realm / Mailchimp Phone Sanitizer

Standalone CSV utility (`/mailchimp/sanitize-realm-export.php`) that locates the phone column (`mobile number`, `primary phone`, `phone`, `phone number`, `cell phone`), strips UTF-8 BOMs, normalizes US numbers to E.164 (`+1XXXXXXXXXX`), and downloads the sanitized CSV.

---

## Setup & Configuration

1. **Install Composer dependencies:**
   ```bash
   composer install
   ```

2. **Configure environment variables:**
   Copy `.env.example` to `.env` and fill in your values:
   - **Database:** `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - **YouTube Sync:** `YT_API_KEY`, `YT_PLAYLIST`, `CACHE_TIME` (default `3600` seconds)
   - **App URL & Logbook Email Alerts:** `APP_URL`, `LOGBOOK_NOTIFY_EMAIL` (comma-separated), `MAIL_FROM`, `MAIL_FROM_NAME`
   - **Optional SMTP:** `SMTP_HOST`, `SMTP_PORT` (`587` for `tls` or `465` for `ssl`), `SMTP_USER`, `SMTP_PASS`, `SMTP_ENCRYPTION` (leave `SMTP_HOST` blank to fall back to PHP `mail()`)

3. **Database Tables:**
   - The `tech_logs` table is auto-created on first use if the DB user has `CREATE` privileges, or can be imported manually from [database/tech_logbook.sql](database/tech_logbook.sql).
   - Existing toolbox tables: `users`, `redirect_links`, `youtube_worship_services`, `site_settings`.

---

## Scheduled Cron Jobs (CLI Only)

Both scripts enforce `PHP_SAPI === 'cli'` and should be run via cron:

- **Sync YouTube Worship Services** (respects `CACHE_TIME` guard and file lock in `storage/`):
  ```bash
  php /path/to/toolbox/cron/youtube_worship_services_sync.php
  ```
- **Purge Expired Redirect Links & Uploaded PDFs** (removes records older than 14 days while preserving each slug's active live link):
  ```bash
  php /path/to/toolbox/cron/purge_expired_links.php
  ```
