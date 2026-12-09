#!/usr/bin/env bash
# Builds dist/serenebeauty-site.zip containing ONLY the files the website needs.
# Excludes the database dump (customer data), dev/test scripts, secrets and tooling.
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist/site
cp -r css images vendor dist/site/
cp index.php index2.php services.php blog.php readblog.php contactus.php aboutus.php \
   bookings.php getAvailableTimeSlots.php user_pannel.php login.html signUp.html \
   login_veri.php signup.php dbconnect.php ad_services.php ad_booking.php ad_blog.php \
   config.php db.php admin_guard.php config.local.php.example .htaccess .user.ini dist/site/
(cd dist/site && zip -qr ../serenebeauty-site.zip .)
echo "Built dist/serenebeauty-site.zip ($(du -h dist/serenebeauty-site.zip | cut -f1))"
