# Installing OpenFrame HL 2.2

**OpenFrame HL (High Level)** is the full-featured edition of OpenFrame: a module-driven PHP
framework for building complete business applications with the visual **Module Builder**,
the **Business Engine** and the **Workflow Engine** (approvals, tasks, triggers) — in
English and Arabic (RTL/LTR).

## Requirements

| Component | Minimum |
|---|---|
| PHP | 8.0 (8.3 recommended) with `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `session` |
| Database | MySQL 5.7+ / MariaDB 10.3+ |
| Web server | Apache 2.4 / Nginx / PHP built-in server |

Everything the interface needs (Bootstrap, Bootstrap Icons, Select2, jQuery, fonts) ships
inside `assets/` - **no internet connection is required**.

## Quick install (web installer)

1. Copy the `openframe-hl-2.2.0` folder into your web root, e.g.
   `D:\wamp64\www\openframe-hl` (WAMP) or `/var/www/html/openframe-hl` (Linux).
2. Open `http://localhost/openframe-hl/installer/` in your browser.
3. Press **Start Installation** (nothing happens automatically).
4. Review the **requirements** page and continue.
5. Enter your **database** credentials and press **Test connection**, then continue.
   *(If the database already has tables you must confirm that they will be replaced.)*
6. Create the **administrator** account and press **Install now**.
7. Watch the progress bar, then open the application and log in with your new account.
8. **Delete the `installer` folder** when you are done.

The installer writes `includes/config.local.php` (database credentials and encryption key).
`includes/config.php` never needs to be edited.

## Manual install (no installer)

1. Create a MySQL database (utf8mb4) and import `schema.sql`.
2. Copy `includes/config.local.php.example` to `includes/config.local.php` and set your
   database credentials plus a random 32-character `ENCRYPTION_KEY`.
3. Create your first user (superadmin) - easiest with the installer's admin step, or insert
   one with `encrypt_password()` from a small PHP script.
4. Log in at `index.php`.

## Upgrading

Copy the new files over the old installation but **keep** `includes/config.local.php` and
your `modules/` content. Engine tables are created/upgraded automatically on first use.

## Notes

- Cron: run `php cron.php` every minute (workflow events, waits, overdue tasks, notifications).
- The application is bilingual: English (LTR) and Arabic (RTL).
