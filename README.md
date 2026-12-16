# Tutejszy.com

PHP 8.4 / Apache / SQLite. Development: develop; production: master.
Public document root MUST be `public/` (never the repository root). Existing images and video moved without modification.

## Local review
```sh
php -v
php -m
find app public resources tests -name '*.php' -exec php -l {} \;
php tests/smoke.php
php -S 127.0.0.1:8080 -t public public/router.php
```
Open http://127.0.0.1:8080/. SQLite (pdo_sqlite) required for requests/admin. PHP built-in server is for local review only.
Catalog uses storage/data/products.json. Two example models, archived images and sample options; no confirmed prices. Wallets/accessories empty intentionally. Catalog demo routes noindex; update sitemap after actual models approved. JSON is the versioned seed. Admin changes and hidden models are stored as SQLite overrides; uploaded images are re-encoded to WebP in private storage and served through a constrained image route. All models remain explicitly demonstrational until a later publication review.

## Apache / aaPanel
Set site root (DocumentRoot) to <repository>/public. Enable mod_rewrite and AllowOverride FileInfo Options Indexes (or equivalent virtual-host rules). Enable PHP 8.4 and pdo_sqlite. Ensure PHP worker has write access only to persistent private storage. Do not copy private storage into public or enable directory indexes. Keep database/backups outside public and outside deploy checkout using TUTEJSZY_STORAGE. Configure HTTPS and secure sessions. Check error documents, existing asset links and routes. Old index.html removed; no static fallback. Update deployment script before merge to master. Do not deploy on static GitHub Pages.

## Requests and admin (disabled by default)
Set environment variables via PHP-FPM pool / Apache configuration (not a public file). .env.example is documentation, not automatically loaded. For local testing, use shell environment variables and fake data only.
Generate admin hash interactively using PHP password_hash (avoid storing plaintext in history or repo); set TUTEJSZY_ADMIN_PASSWORD_HASH to hash. /admin/ disabled until hash configured. Requests require TUTEJSZY_REQUESTS_ENABLED=1, TUTEJSZY_CONTROLLER (verified identity/contact of controller) and TUTEJSZY_RETENTION (verified retention policy). Review privacy notice, processors/transfers, server logs, external fonts/CDN, legal information and data retention with appropriate expertise BEFORE enabling real requests. No online payment or binding purchase. Optional email notification TUTEJSZY_NOTIFY_EMAIL=1 requires configured/tested server mail transport. Notifications contain reference only. Admin lists latest 200 requests, changes status, deletes individual records; includes model add/edit/hide, indicative prices and image uploads (GD with WebP required; 5 MB/10 MP maximum). Hidden model records and old uploads are retained; add a media cleanup procedure before production. A global limit of 30 requests per 5 minutes and session throttling are included. Configure additional request rate limiting at server level, backup/restore and retention deletion schedule. Admin should be restricted to trusted IP/VPN where practical. Do not expose demo data as actual offers.

## Review checklist
- Home, navigation, mobile menu, archive gallery and video.
- Category filters, two products, invalid slug returns 404.
- Configuration summary with and without JS; invalid option rejected.
- Disabled request form; with test settings and pdo_sqlite, submit fake data, check persistence, status and deletion, CSRF and duplicate submission.
- Admin disabled without hash; login/logout, throttle, timeout, no access to private files.
- Test mobile 320/390/768px and desktop; Apache rewrites, SEO metadata, sitemap, HTTPS; no deployment until review.

## Maintenance mode
In /admin/ → Tryb serwisowy, enable/disable public maintenance, preview the message or open the live site as an authenticated administrator. The setting is stored in the automatically created site_settings table of the existing private SQLite database (default off). Public dynamic routes return HTTP 503 and Retry-After: 3600 with no-store while maintenance is active. The admin login remains available; bypass requires a valid admin session and expires with it. Static assets remain accessible so the message and login work. If the setting cannot be read, public dynamic requests fail closed with the maintenance page; check PHP logs and private storage. This application-level switch does not replace server-level maintenance during Apache/PHP downtime.
