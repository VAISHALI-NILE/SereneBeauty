# Serene Beauty: Restoration Report

The goal was to bring the original 2023 PHP site back to life without changing how it looks or what it does.
**No HTML, CSS, images, text, layout or navigation were changed.** Before/after screenshots of all 13 pages
(desktop and mobile) are **pixel-identical** (see `docs/screenshots/`).

## 1. Audit summary

| Item | Finding |
|---|---|
| Stack | Plain PHP + HTML + CSS, MySQL/MariaDB through `mysqli`, Twilio SDK 7.7 (Composer, committed in `vendor/`) for the contact form SMS |
| Originally built for | PHP 8.0 / MariaDB 10.4 (XAMPP), hosted on InfinityFree (from the SQL dump header and Git history) |
| PHP extensions needed | `mysqli`, `session`, `json`, `curl` + `openssl` (Twilio), `mbstring` |
| Entry point | `index.php` (includes `dbconnect.php` and `index2.php`). The other pages link to `index2.php` |
| Database | Required. Tables `customer`, `service`, `blogs`, `bookings`. Full dump: `serenebeauty.sql` (July 2023) |
| Public pages | Home, Services (from the DB), Blogs (from the DB) + Read blog, Contact, About, Login, Sign up |
| Logged-in | Booking with an AJAX time-slot picker (`getAvailableTimeSlots.php`), user panel (edit profile, upcoming and previous bookings, logout) |
| Admin (customer id 3) | `ad_services.php`, `ad_blog.php`, `ad_booking.php`: add/delete services and blogs with image upload, view bookings |
| Unused dev files | `test.php`, `dt.php` (broken autoload path, references a missing `thank_you_page.php`), `vendor.zip`, `.vscode/` |
| Missing but harmless | `logic.js` (referenced, deliberately deleted in commit fe30ba2; returns a 404 with no visible effect) |

### What prevented the site from running
1. **Hard-coded credentials for two different InfinityFree databases** across 15 files (`dbconnect.php` pointed at a 2024 account, all other pages at the 2023 one). They can't be used on any new host, and they are public in this public repository.
2. **PHP 8.1+ mysqli behaviour change:** mysqli now throws exceptions instead of returning `false`, which turns the original soft failures into fatal errors.
3. **Strict SQL mode** (the default on modern MySQL/MariaDB): **bookings could not be saved** ("Field 'status' doesn't have a default value"). New services and blogs are inserted before their images are attached, which strict mode rejects in the same way.
4. **Output buffering:** pages call `session_start()` and `header()` after HTML has been output. That needs PHP output buffering, which XAMPP had on. Without it (as tested on PHP 8.4), the login isn't remembered on most pages, the user panel is empty, and logout, login and admin redirects fail.

## 2. Modified and added files

| File | Change | Why |
|---|---|---|
| `ad_blog.php`, `ad_booking.php`, `ad_services.php`, `blog.php`, `bookings.php`, `dbconnect.php`, `getAvailableTimeSlots.php`, `login_veri.php`, `readblog.php`, `services.php`, `signup.php`, `user_pannel.php`, `test.php` | Each `new mysqli("sql…infinityfree.com", "…", "<password>", "…")` was replaced by `(require __DIR__ . '/db.php')`. Nothing else in these files changed. | Remove committed passwords and make the DB configurable per host. `db.php` returns the same `mysqli` object, so all following code behaves exactly as before. |
| `contactus.php`, `dt.php` | Twilio SID and token now come from config (`SB_TWILIO_SID`, `SB_TWILIO_TOKEN`), with one `require_once` of `config.php` | Remove committed API tokens |
| `db.php` (new) | Connects with the configured credentials, sets `mysqli_report(MYSQLI_REPORT_OFF)` (PHP 8.0 behaviour) and a non-strict `sql_mode` for its own connection | Fixes problems 2 and 3 without touching page code |
| `config.php` (new) | Reads settings from `config.local.php` (server only) or environment variables | Credentials stay out of Git |
| `config.local.php.example` (new) | Template for the server-side secrets file | Documentation |
| `.gitignore` (new) | Ignores `config.local.php` and `dist/` | Keep secrets out of Git |
| Pages `index.php`, `index2.php`, `services.php`, `blog.php`, `readblog.php`, `contactus.php`, `aboutus.php`, `bookings.php`, `user_pannel.php`, `ad_services.php`, `ad_booking.php`, `ad_blog.php`, `login_veri.php`, `signup.php` | One line added at the very top: `<?php ob_start(); ?>`. It produces no output, so the HTML is byte-identical | Fixes problem 4 on any host, including InfinityFree, where `.user.ini` is not reliable |
| `.user.ini` (new) | `output_buffering=On`, `display_errors=Off`, `log_errors=On`, upload limits | Belt-and-braces on hosts that read it, and keeps errors out of public pages |
| `.htaccess` (new) | Denies the SQL dump, secrets, dev scripts, `vendor/` and Composer files. Turns off directory listing. Includes an HTTPS redirect, commented out until SSL is active | Production hardening |
| `admin_guard.php` (new) and `ad_services.php`, `ad_booking.php`, `ad_blog.php` (line 2 added: `require __DIR__ . '/admin_guard.php';`) | Admin pages require the logged-in admin (customer id 3) | **Approved by the owner.** Closes public add/delete access to services and blogs |
| `scripts/sb-preflight.php` (new, not deployed by default) | Key-protected one-time check of the real host: PHP, extensions, DB, newer-than-backup data, Twilio reachability | Verify InfinityFree account capabilities and old data before deploying |
| `scripts/build-deploy.sh` (new) | Builds `dist/serenebeauty-site.zip` with only the files the site needs | Safe upload package: the SQL dump with customer data is **not** included |
| `DEPLOYMENT.md`, `RESTORATION_REPORT.md`, `docs/screenshots/` (new) | Documentation and evidence | Deliverables |

No original file was deleted.

## 3. Verification

Two environments, both with `serenebeauty.sql` imported:
- **A:** PHP 8.3 + Apache 2.4 + PHP-FPM + MariaDB 10.11
- **B (InfinityFree-like):** PHP 8.4.28 + Apache + MySQL 8.0.46 (strict mode), with output buffering **off** and no `.user.ini`

Every row below passed in both A and B.

| Feature | Result |
|---|---|
| All 13 pages render, HTTP 200 | Pass |
| CSS/images (including the `css\style2.css` backslash paths) | Pass (browsers normalise the backslash) |
| Sign up → auto login → nav shows USER on every page | Pass |
| Login (valid → redirect; invalid → "User does not exist") | Pass |
| Booking: date → free slots via AJAX → submit → "Booking successful" → slot removed | Pass (**was broken before the fix**) |
| User panel: shows booking, profile update saved, logout | Pass |
| Admin: add service with image, appears on Services, delete | Pass |
| Admin: add blog with image, readable in Read blog, delete | Pass |
| Admin bookings list | Pass |
| Contact form → Twilio SMS | **Needs valid Twilio credentials.** Without them the POST returns HTTP 500 (the same as the original with revoked keys) |
| `serenebeauty.sql`, `config.local.php`, `test.php`, `vendor/`, `.user.ini`, `composer.json` over HTTP | 403 (blocked) |
| PHP warnings visible to visitors | None (logged privately) |
| Before/after screenshots, 13 pages × desktop + mobile | 26/26 pixel-identical (A and B) |
| Twilio SDK 7.7 on PHP 8.4 | Loads and builds requests. It emits only `E_DEPRECATED` notices, which are hidden with Display Errors off. A real send must be tested on InfinityFree |

Screenshot note: this build sandbox cannot reach Google Fonts or the Font Awesome CDN, so the screenshots use fallback fonts and show no icons, the same in both columns. On the live site those load normally.

## 4. Known issues in the original (unchanged, need your decision)

These are part of the original code. Fixing them would change code or behaviour, so they were left alone.

1. ~~Admin pages had no login check.~~ **Fixed with owner approval** (see section 5).
2. **Security, high:** every SQL query except one is built from raw user input (SQL injection). Passwords are stored in plain text.
3. **Data:** the image columns are `BLOB` (max 64 KB) but hold base64 text, so images over ~48 KB are cut off. In the dump, 5 images are already truncated (Keratin smoothning, Bridal Makeup, Hair Spa, and blogs 23 and 15/20). They render partly, as they did originally. The originals can't be recovered from the dump. Re-uploading them would need the column type changed to `MEDIUMBLOB`.
4. On successful send, the contact form prints the Twilio message SID at the top of the page (original behaviour).
5. `serenebeauty.sql` (5 customer accounts with plain-text passwords and phone numbers) and the old DB/Twilio credentials are **public in this repository's history**. Rotate those credentials. Consider making the repository private.

## 5. Admin login check (approved by the owner)

`admin_guard.php` runs as line 2 of `ad_services.php`, `ad_booking.php` and `ad_blog.php`, before any add or delete handling.
It allows only the logged-in customer with **id 3**, the same rule the original navigation uses to show the ADMIN link.
Admin login still goes through the original `login.html`, which redirects the admin to `ad_services.php`.

| Visitor | Result |
|---|---|
| Not logged in | Redirected to `login.html`. Add/delete POSTs are refused and nothing changes in the database |
| Logged-in customer (not id 3) | Redirected to `index2.php`. Add/delete POSTs are refused |
| Admin (id 3) | Admin pages work exactly as before: add/delete service with image, add/delete blog with image, bookings list |
| Direct `/admin_guard.php` | 403 |

Tested on PHP 8.3/MariaDB and PHP 8.4/MySQL 8.0. Admin pages viewed as the admin are pixel-identical to the original (6/6 desktop and mobile screenshots: `docs/screenshots/*-admin-*.jpg`).
The original admin pages call `session_start()` a second time; PHP logs a harmless notice for that privately, and visitors never see it.
