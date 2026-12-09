# Serene Beauty: Deployment on InfinityFree (free plan, ₹0)

This guide deploys the restored site to **InfinityFree free hosting** with a **free subdomain** and the **automatic free SSL**.
Nothing here costs money. No step requires a paid plan, a domain purchase or a premium upgrade.

## 1. Compatibility with InfinityFree free hosting (verified)

| Requirement | InfinityFree free plan | Serene Beauty | Status |
|---|---|---|---|
| PHP | 8.4 on all free servers (no version choice) | Tested on **PHP 8.4.28** | ✅ |
| Database | MySQL 8.0 / MariaDB | Tested on **MySQL 8.0.46** (also MariaDB 10.11) | ✅ |
| Extensions | mysqli, curl, openssl, mbstring, json, session enabled | Uses exactly these | ✅ |
| `.htaccess` (Apache rules, mod_rewrite) | Supported | Used to block private files | ✅ |
| `.user.ini` / php.ini | Not reliable on the free plan | Not required: each page calls `ob_start()` itself | ✅ |
| Files outside `htdocs` | Not supported (deleted automatically) | `config.local.php` sits in `htdocs`, is denied by `.htaccess`, and outputs nothing even if executed | ✅ safest available option |
| Writable folders | None needed | Uploaded images are stored in the database, not on disk | ✅ |
| Outbound HTTPS (port 443) | Allowed (Discord, Telegram and similar services are blocked; Twilio is not on that list) | Contact form calls `api.twilio.com` | ✅ expected; confirm with the pre-flight check |
| Inbound API calls and webhooks | Blocked by InfinityFree's browser security system | **Not used:** the site sends no Twilio callbacks and has no webhooks | ✅ not affected |
| PHP `mail()` | Disabled | **Not used:** the site sends no email | ✅ not affected |
| SSL | Automatic and free for free subdomains | Works under HTTPS | ✅ |
| Site at the domain root | Each subdomain has its own `htdocs` | Required, because the CSS uses `/images/...` | ✅ |

Test evidence: the full feature suite and 26 before/after screenshots ran on PHP 8.4 + Apache + MySQL 8.0 with **output buffering off** and **no `.user.ini`**, the strictest InfinityFree-like setup. Every feature passed and every screenshot was pixel-identical. See `RESTORATION_REPORT.md`.

## 2. Find out what still exists (before changing anything)

Your repository references two old InfinityFree accounts:

| Account (MySQL user) | MySQL host | Used by |
|---|---|---|
| `if0_34678114` | `sql100.infinityfree.com` | almost every page (2023) |
| `if0_36221387` | `sql107.infinityfree.com` | `dbconnect.php` (changed March 2024) |

1. Log in at <https://dash.infinityfree.com> and open **Accounts**.
2. For each account above, note whether it is **Active**, **Suspended** (often for inactivity, and reactivatable from the client area) or **missing** (deleted accounts cannot be recovered).
3. For each active or reactivated account:
   1. **Back up the files.** Open the File Manager (or FTP with FileZilla) and download the whole `htdocs` folder.
   2. **Back up the database.** Open Control Panel → MySQL Databases → phpMyAdmin, select `if0_xxx_serenebeauty`, then Export → Quick → SQL. Keep the `.sql` file.
   3. **Change the account password.** These passwords are public in GitHub history. On InfinityFree, the account password is also the MySQL and FTP password. Change it in the client area under Account → Settings → Change password. Never paste it into chat or into GitHub.
4. Compare the old database with the July 2023 backup using the pre-flight check (section 4). It reports whether the live database has newer customers, bookings, services or blogs.

**Decision rule**
- **The old database exists and has newer data:** keep it and point the site at it. Do **not** import `serenebeauty.sql`.
- **The old database exists with the same data:** keep it as is.
- **No old database:** create a new one and import `serenebeauty.sql` (the July 2023 backup).

Never drop, empty or re-import over an existing database without explicit approval.

## 3. Deploy

### 3a. Choose the hosting account
- **Old account still active:** reuse it. Its free subdomain stays the same, and you'll find it under Accounts → Domains.
- **Otherwise:** Accounts → Create Account → choose a **free subdomain** (for example `serenebeauty.infinityfreeapp.com`, if available) → Free plan.

### 3b. Database
- Reusing an old database: nothing to do except note its host, name and user under Control Panel → MySQL Databases.
- New database: create `serenebeauty`, which InfinityFree names `if0_xxx_serenebeauty`. Then in phpMyAdmin choose Import → `serenebeauty.sql` → Go. The file is 1.8 MB, within the import limit.

### 3c. Files
1. Download the upload package from this pull request branch, or build it with `./scripts/build-deploy.sh` → `dist/serenebeauty-site.zip`. It contains only the website. The SQL backup, test scripts and tooling are excluded.
2. Old account only: after the backup in section 2, move the old files out of the way. Don't delete them until the new site is verified.
3. Upload the contents of the zip into `htdocs` with FileZilla. Use the FTP host, user and password from the account's FTP Details page, typed into FileZilla only. `vendor/` has about 2,600 small files, so the upload takes a few minutes.

### 3d. Secrets file (on the server only)
In the File Manager, create `htdocs/config.local.php` based on `config.local.php.example`:

```php
<?php
return array(
    'SB_DB_HOST'       => 'sqlXXX.infinityfree.com',  // MySQL host shown in the control panel
    'SB_DB_USER'       => 'if0_XXXXXXXX',
    'SB_DB_PASS'       => '<your account password>',
    'SB_DB_NAME'       => 'if0_XXXXXXXX_serenebeauty',
    'SB_DB_PORT'       => 3306,
    'SB_TWILIO_SID'    => '<Twilio Account SID>',     // leave '' if not using the SMS contact form
    'SB_TWILIO_TOKEN'  => '<Twilio Auth Token>',
    'SB_PREFLIGHT_KEY' => '<random word>',            // only while running the pre-flight check
);
```

This file never goes into Git. `.gitignore` excludes it, and `.htaccess` makes it return 403 to browsers.

### 3e. PHP settings
Control Panel → **Alter PHP Config** → select the domain → set **Display Errors = Off**. Visitors must never see PHP messages.

## 4. Pre-flight check (actual account capabilities)
1. Upload `scripts/sb-preflight.php` into `htdocs`.
2. Open `https://<your-subdomain>/sb-preflight.php?key=<random word>`.
3. It reports the following, with no passwords or customer data shown:
   - PHP version and extensions, display_errors, uploads, sessions
   - database connection, server version, and whether the data is **newer than the July 2023 backup**
   - whether `api.twilio.com` is reachable and whether the Twilio credentials are valid. It reads account info only and **never sends an SMS**, so it costs nothing.
4. **Delete `sb-preflight.php`** and remove `SB_PREFLIGHT_KEY` from `config.local.php` afterwards.

## 5. HTTPS
Free subdomains get SSL automatically. Open `https://<subdomain>` without `www`. Once it loads with a padlock, uncomment the "Force HTTPS" block in `htdocs/.htaccess`, then confirm that `http://` redirects to `https://` without a redirect loop.

## 6. Go-live checklist
- [ ] Home, Services, Blogs, Read blog, Contact, About, Login and Sign up load over HTTPS
- [ ] Services and blogs show items from the database, and images load
- [ ] Sign up, login and logout work, and the nav shows USER on every page when logged in
- [ ] Booking: pick a date, slots appear, submit shows "Booking successful", and that slot disappears
- [ ] User panel shows the booking, and a profile edit saves
- [ ] Admin (customer id 3): add and delete a test service and a test blog (you'll be asked first, because this writes to the production database)
- [ ] Admin check: logged out, `/ad_services.php` redirects to the login page; logged in as a normal customer, it redirects to the home page
- [ ] Contact form: one real SMS delivered (needs valid Twilio credentials; see section 7)
- [ ] `/serenebeauty.sql`, `/config.local.php`, `/vendor/` and `/test.php` return 403 (the first isn't uploaded at all)
- [ ] No PHP warnings on any page
- [ ] No mixed-content warnings in the browser console (F12)
- [ ] Mobile layout matches the original
- [ ] `sb-preflight.php` deleted

## 7. Twilio SMS on the contact form: limits and costs
- **What it does:** the contact form sends one outbound HTTPS request to Twilio, which SMSes the salon number. No callbacks or webhooks are involved, so InfinityFree's inbound-request block does not matter.
- **Credentials:** the SID and token committed to GitHub must be treated as compromised. In the Twilio Console, rotate the Auth Token and put the new one only in `config.local.php`.
- **Cost:** Twilio isn't free hosting. A **trial account** can only text **verified** numbers and spends trial credit. Once that runs out, each SMS costs money. **No top-up or upgrade will be made without your approval.**
- **If Twilio is unavailable, unverified or out of credit:** sending the form shows an error page, exactly as in the original. Free alternatives exist, but each changes the original behaviour, so none is applied without your approval:
  1. Email the message through a free SMTP provider (for example the Brevo free tier) on port 587 with STARTTLS. InfinityFree allows port 587. This needs a small SMTP library.
  2. Save messages in a new database table that the admin reads. This is new functionality.

## 8. Maintenance
- Back up the database monthly: phpMyAdmin → Export.
- InfinityFree may **suspend inactive free accounts and later delete them**. Visit the site regularly, watch for InfinityFree emails, and reactivate from the client area if suspended. Keep local backups of the files and the database.
- Secrets live only in `htdocs/config.local.php`.
- To update the site, change code on a branch, rebuild the zip and upload the changed files. Don't overwrite `config.local.php`.
