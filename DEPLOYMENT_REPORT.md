# Serene Beauty: Deployment Report

**Live URL:** https://serenebeauty.site.je
**Hosting:** InfinityFree free plan, free subdomain, automatic free SSL. **Cost: ₹0**
**Code:** `master` at merge commit `98e4ee4` ([PR #4](https://github.com/VAISHALI-NILE/SereneBeauty/pull/4))
**Data:** July 2023 backup (`serenebeauty.sql`). The 2023 and 2024 InfinityFree accounts no longer exist, so no newer data could be recovered.

## 1. Hosting environment (from the on-server pre-flight check)

| Item | Result |
|---|---|
| PHP | 8.4.28 (apache2handler) ✅ |
| Extensions | mysqli, session, json, curl, openssl, mbstring ✅ |
| Error display | Off ✅ |
| Sessions | Working ✅ |
| Uploads | On, 20M / 30M ✅ |
| Database | MariaDB 11.8.10, connected; connection sql_mode `NO_ENGINE_SUBSTITUTION` ✅ |
| Imported data | customer 5, bookings 4, service 12, blogs 7, matching the backup exactly ✅ |
| Outbound HTTPS to api.twilio.com | Reachable (HTTP 200) ✅ |
| Twilio credentials | Not configured (optional, see section 5) |
| Secrets | `htdocs/config.local.php` only; not in Git; returns 403 over the web ✅ |

## 2. Live verification (real Chromium browser, desktop 1366×768 and iPhone 12)

| Check | Result |
|---|---|
| `/`, Home, Services, Blogs, Read blog, Contact, About, Login, Sign up | All HTTP 200 over **HTTPS**, desktop and mobile ✅ |
| PHP warnings or errors visible on pages | None ✅ |
| CSS, logo and page images load | ✅ |
| Services and blogs load from the database | ✅ |
| Mixed content (`http://` requests) | None ✅ |
| Logged-out visit to `ad_services.php`, `ad_booking.php`, `ad_blog.php` | Redirected to `login.html` ✅ |
| Logged-out "Book Now" | Redirected to `signUp.html` (original behaviour) ✅ |
| `config.local.php`, `config.php`, `db.php`, `admin_guard.php`, `serenebeauty.sql`, `test.php`, `dt.php`, `vendor/`, `composer.json`, `.user.ini`, `images/` listing | **403 Forbidden** ✅ |
| Unknown page | 404 ✅ |
| Visual comparison with the original code (16 screenshots) | Same layout, text, colours and images. The only differences are a few levels of shading inside background photos (max 2–13 of 255), from image decoding; they can't be seen ✅ |

Screenshots: `docs/screenshots/live/` (original on the left, live on the right).

Note: the screenshots in both columns were taken without Google Fonts or Font Awesome, because the test machine cannot reach those CDNs. Real visitors get the fonts and icons.

## 3. Known issues carried over from the original (unchanged)

- **Blog 1 "SkinCare":** its 3 images were stored in an old, unusable format in the 2023 data and show as broken. That's identical on the original code. Fix (needs approval, no cost): re-upload that blog's images through the admin page, or delete and re-add the blog.
- **5 images truncated** by the 64 KB `BLOB` columns (Keratin smoothning, Bridal Makeup, Hair Spa, and blogs 15/20/23). They render partly, as before.
- SQL injection risk in most queries, and plain-text passwords (see `RESTORATION_REPORT.md`).

## 4. Not yet tested on production (they write to the live database, so they need approval)

- Sign up → login → booking → user panel → logout
- Admin login → add and delete a test service and blog

These flows passed on PHP 8.4 + MySQL 8.0 and on PHP 8.3 + MariaDB. On production they would create test records, which must be removed afterwards in phpMyAdmin.

## 5. Remaining owner actions

1. **Delete `htdocs/sb-preflight.php`.** It's still on the server. With the key removed it only returns "Not found", but it should go.
2. **Turn on the HTTPS redirect.** In File Manager, edit `htdocs/.htaccess` and remove the `# ` at the start of the 6 lines under "Force HTTPS". Then check that `http://serenebeauty.site.je` goes to `https://`.
3. **Change the admin password.** Log in as the admin (customer id 3), go to USER → Edit User Details, and set a new password (max 10 characters). The old one is in the public SQL backup.
4. **Twilio (optional):** the old SID and token are public in Git history, so rotate the token in the Twilio Console. If you want the contact form to send SMS, put the new SID and token into `config.local.php`. Trial accounts only text verified numbers, and SMS costs money once the trial credit is used. No top-up will be made without your approval.
5. **Keep the free account alive.** InfinityFree suspends and later deletes inactive free accounts. Visit the site regularly, act on InfinityFree emails, and export the database from phpMyAdmin monthly.
6. **Optional:** make the GitHub repository private (it contains customer data in `serenebeauty.sql`). Update the repository homepage from `serene-beauty.vercel.app` to the new URL, and disconnect the Vercel project, which can't run PHP.
