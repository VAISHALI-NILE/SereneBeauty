# Serene Beauty: Deployment & Maintenance

## Hosting requirements
This site runs PHP on the server, so **static hosts cannot run it**: GitHub Pages, Netlify, and Vercel (the repository's current homepage link) won't work.
You need PHP-capable hosting with:

- PHP **8.0–8.3** with `mysqli`, `curl`, `openssl`, `mbstring`, `json`
- MySQL 5.7+ / MariaDB 10.3+ with phpMyAdmin (or another way to import a `.sql` file)
- Apache with `.htaccess` (`AllowOverride All`) and mod_rewrite
- Free SSL (Let's Encrypt)
- The site must sit at the **root of the domain** (the CSS uses `/images/...` paths), not in a subfolder

Options:

| Option | Cost | Notes |
|---|---|---|
| **InfinityFree** (used originally) | Free | PHP 8.x, MySQL, free SSL, free subdomain. Ignores `.user.ini`: set *display_errors = Off* in the control panel (Alter PHP Config). Remote MySQL is not allowed (fine, the site connects from the same host). |
| Hostinger / Namecheap / any cPanel shared host | ~$2–4/month | Full `.user.ini` / PHP selector support, custom domain, more reliable |
| Small VPS (Apache + PHP-FPM + MariaDB) | ~$5/month | Most control, most maintenance. This is the stack the restoration was tested on |

## Step-by-step (cPanel/InfinityFree style)
1. **Back up first.** If the old InfinityFree database still exists, export it from phpMyAdmin. It may be newer than `serenebeauty.sql` (July 2023).
2. Create a MySQL database and user in the hosting panel.
3. In phpMyAdmin, select that database → Import → choose `serenebeauty.sql` (or your newer export).
4. Build the upload package from a checkout of this branch: `./scripts/build-deploy.sh` → `dist/serenebeauty-site.zip`.
5. Upload and extract the zip into the document root (`htdocs/` on InfinityFree, `public_html/` on cPanel).
6. In the same folder, create `config.local.php` from `config.local.php.example` with the DB host, user, password and name, plus the Twilio SID and token if you use the contact form. **Create it on the server only. Never commit it.**
7. Enable SSL for the domain. Once `https://` works, uncomment the HTTPS block in `.htaccess`.
8. If the host ignores `.user.ini`, set these in its PHP settings: `display_errors=Off`, `log_errors=On`, `output_buffering=On`.
9. Run the go-live checklist below.

## Go-live checklist
- [ ] Home, Services, Blogs, Read blog, Contact, About, Login, Sign up all load over HTTPS
- [ ] Services and blogs show items from the database
- [ ] Sign up, login, logout work, and the nav shows USER when logged in
- [ ] A booking succeeds and that slot disappears for the same date
- [ ] User panel shows the booking, and a profile edit saves
- [ ] Admin login (customer id 3) shows the ADMIN link, and add/delete service and blog work
- [ ] Contact form delivers the SMS (needs valid Twilio credentials)
- [ ] `/serenebeauty.sql`, `/config.local.php`, `/vendor/`, `/test.php` return 403
- [ ] No PHP warnings visible on any page
- [ ] No mixed-content warnings in the browser console

## Maintenance
- Secrets live only in `config.local.php` on the server (or environment variables `SB_DB_*`, `SB_TWILIO_*`).
- Back up the database regularly from phpMyAdmin (Export → SQL).
- PHP errors go to the host's error log, not to visitors.
- To update the site: change code on a branch, rebuild the zip, upload, and keep `config.local.php` in place.
