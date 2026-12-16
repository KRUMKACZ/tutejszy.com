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
Generate admin hash interactively using PHP password_hash (avoid storing plaintext in history or repo); set TUTEJSZY_ADMIN_PASSWORD_HASH to hash. /admin/ disabled until hash configured. In /admin/ → Formularz zapytań, enable/disable online intake independently of maintenance mode and set the verified controller identity/contact and retention policy. The SQLite settings override the environment defaults TUTEJSZY_REQUESTS_ENABLED, TUTEJSZY_CONTROLLER and TUTEJSZY_RETENTION. An admin hash, PDO SQLite and nonempty controller/retention values are required to enable intake. Disabling intake keeps the catalog, configurator preview, email fallback and stored requests available. Review privacy notice, processors/transfers, server logs, external fonts/CDN, legal information and data retention with appropriate expertise BEFORE enabling real requests. No online payment or binding purchase. Optional email notification TUTEJSZY_NOTIFY_EMAIL=1 requires configured/tested server mail transport. Notifications contain reference only. Admin lists latest 200 requests, changes status, deletes individual records; includes model add/edit/hide, indicative prices and image uploads (GD with WebP required; 5 MB/10 MP maximum). Hidden model records and old uploads are retained; add a media cleanup procedure before production. A global limit of 30 requests per 5 minutes and session throttling are included. Configure additional request rate limiting at server level, backup/restore and retention deletion schedule. Admin should be restricted to trusted IP/VPN where practical. Do not expose demo data as actual offers.

## Login history and leather palettes
The admin-only Historia logowania records successful and failed logins, CSRF rejections, rate-limited attempts and logout. It stores server time, REMOTE_ADDR (not untrusted forwarded headers), bounded User-Agent and approximate OS/browser/device; no password or session ID. Times are displayed in Europe/Warsaw. The latest 200 events are displayed; records older than 90 days are cleaned on log events and admin views, with a maximum of 5000 records. Review the privacy notice and retention policy for this log as well.

For each model, select available standard colors and optionally enter custom colors as `Name | #RRGGBB`, one per line (maximum 20 colors total). An empty selection uses the full standard palette, including for existing models without an override. The product card, catalog and configurator use the same palette; unavailable options are rejected on the server. No separate database migration is needed; the palette is stored in the existing model JSON override.

## Review checklist
- Home, navigation, mobile menu, archive gallery and video.
- Category filters, two products, invalid slug returns 404.
- Configuration summary with and without JS; invalid option rejected.
- Disabled request form; with test settings and pdo_sqlite, submit fake data, check persistence, status and deletion, CSRF and duplicate submission.
- Admin disabled without hash; login/logout, throttle, timeout, no access to private files.
- Test mobile 320/390/768px and desktop; Apache rewrites, SEO metadata, sitemap, HTTPS; no deployment until review.

## Maintenance mode
In /admin/ → Tryb serwisowy, enable/disable public maintenance, preview the message or open the live site as an authenticated administrator. The setting is stored in the automatically created site_settings table of the existing private SQLite database (default off). Public dynamic routes return HTTP 503 and Retry-After: 3600 with no-store while maintenance is active. The admin login remains available; bypass requires a valid admin session and expires with it. Static assets remain accessible so the message and login work. If the setting cannot be read, public dynamic requests fail closed with the maintenance page; check PHP logs and private storage. This application-level switch does not replace server-level maintenance during Apache/PHP downtime.
