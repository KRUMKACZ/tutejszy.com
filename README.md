# Tutejszy.com

PHP 8.4 / Apache / SQLite. Development: develop; production: master.
Public document root MUST be `public/` (never the repository root). Existing images and video moved without modification.

[Historia zmian](CHANGELOG.md) · 1.3.0

## Navigation and inquiries (1.3.0)
The workshop searches all inquiries, 25 per page. Use the inquiry number, original ID, customer, email, phone or model slug and optionally a status. Search terms are posted and retained for the last 12 filters in the admin session. URLs contain an opaque filter key. Reset with Wyczyść. Overview counters link directly to the corresponding status.

Mobile navigation remains visible without JavaScript. Escape closes the enhanced menu. Model and journal previews fit the available width by default and open links separately. The sitemap omits sections with only demo or noindex items. Configurator and model text limits follow HTML maxlength, including Polish letters. No migration or Apache change is required.

## Workshop editing (1.2.0)
Use Ctrl/Cmd + S in a model or journal editor. Model updates must include the rendered model_version token. If another tab changed a model, copy your edits to the current version. Re-select files after validation errors. Deleting an inquiry requires its number.

Journal recovery copies use sessionStorage in the current tab. Save a draft on the server before closing the tab. Existing articles also retain server autosave. Sign in again in a separate tab after session expiry and retry in the original editor. Local drafts can be removed individually. Publication times use Europe/Warsaw. Date controls accept typing, arrows, Page Up/Down and Escape. Native fields remain available without the enhanced calendar. No database migration is required.

## Configurator
New inquiries store the selected hardware separately from model specifications, the base price, applicable surcharges and the priced total when surcharges apply. Individual quotes remain unpriced. After editing options, refresh the preview before using the email link. Belts without a fixed length list accept a custom 30–250 cm length. No database migration or server configuration change is needed.

## Local review
```sh
php -v
php -m
find app public resources tests -name '*.php' -exec php -l {} \;
sh tests/run.sh
php -S 127.0.0.1:8080 -t public public/router.php
```
Open http://127.0.0.1:8080/. SQLite (pdo_sqlite) required for requests/admin. PHP built-in server is for local review only.
Catalog uses storage/data/products.json. Twelve illustrative demo models, three per category, with no confirmed prices. Catalog demo routes noindex; sitemap is generated at request time. JSON is the versioned seed. Admin changes and hidden models are stored as SQLite overrides; uploaded images are re-encoded to WebP in private storage and served through a constrained image route. Seed models are demonstrations. Review before publishing.

## Apache / aaPanel
Set site root (DocumentRoot) to <repository>/public. Enable mod_rewrite and AllowOverride FileInfo Options Indexes (or equivalent virtual-host rules). Enable PHP 8.4 and pdo_sqlite. Ensure PHP worker has write access only to persistent private storage. Do not copy private storage into public or enable directory indexes. Keep database/backups outside public and outside deploy checkout using TUTEJSZY_STORAGE. Configure HTTPS and secure sessions. Check error documents, existing asset links and routes. Old index.html removed; no static fallback. Update deployment script before merge to master. Do not deploy on static GitHub Pages.

## Requests and admin (disabled by default)
Set environment variables via PHP-FPM pool / Apache configuration (not a public file). .env.example is documentation, not automatically loaded. For local testing, use shell environment variables and fake data only.
Generate admin hash interactively using PHP password_hash (avoid storing plaintext in history or repo); set TUTEJSZY_ADMIN_PASSWORD_HASH to hash. /admin/ disabled until hash configured. In /admin/ → Formularz zapytań, enable/disable online intake independently of maintenance mode and set the verified controller identity/contact and retention policy. The SQLite settings override the environment defaults TUTEJSZY_REQUESTS_ENABLED, TUTEJSZY_CONTROLLER and TUTEJSZY_RETENTION. An admin hash, PDO SQLite and nonempty controller/retention values are required to enable intake. Disabling intake keeps the catalog, configurator preview, email fallback and stored requests available. Review privacy notice, processors/transfers, server logs, external fonts/CDN, legal information and data retention with appropriate expertise BEFORE enabling real requests. No online payment or binding purchase. Optional email notification TUTEJSZY_NOTIFY_EMAIL=1 requires configured/tested server mail transport. Notifications contain reference only. Admin lists latest 200 requests, changes status, deletes individual records; includes model add/edit/hide, indicative prices and image uploads (GD with WebP required; 5 MB/10 MP maximum). Hidden model records and old uploads are retained; review the media library before production. A global limit of 30 requests per 5 minutes and session throttling are included. Configure additional request rate limiting at server level, backup/restore and retention deletion schedule. Admin should be restricted to trusted IP/VPN where practical. Do not expose demo data as actual offers.

## Inquiry numbers
The first admin read or submission assigns existing inquiries numbers in chronological order, using the current category of each model (including hidden models). Each category has a separate sequence starting at 0001. Bags use TORB, belts PASK, wallets PORTF and accessories AKCES. Missing models use INNE. Numbers are stored in SQLite and stay fixed when the catalog changes. Deletion does not rewind a counter. The original IDs still work for admin links and search. Confirmations and email notifications for new inquiries use the short number. The panel displays receipt times in Europe/Warsaw.

## Customer follow-up
The contact form accepts an optional phone number. Administrators can add, correct or remove it in the inquiry. Saving a status never sends an email. In Uzgodnienia, edit the inquiry's saved parameters, check any prices manually, and optionally explain the change. The original configuration and the catalog are preserved. Save before opening Powiadom klienta. Review the recipient and content, add an optional message, and choose Wyślij e-mail. Replies go to the workshop address. Move the status forward manually after the customer agrees.

The panel records the latest accepted submission and marks a changed status or revised proposal as pending. The same saved version cannot be sent twice. A successful PHP mail() call means the mail transport accepted the message. Delivery is not tracked. Set a valid workshop address authorized by your provider and configure outbound mail on the server. TUTEJSZY_NOTIFY_EMAIL only controls automatic alerts to the workshop. Customer emails exclude private deadlines, phone numbers, customer notes and internal notes. The review comment appears only during Uzgodnienia. Deleting an inquiry removes its follow-up data.

## Login history and leather palettes
The admin-only Historia logowania records successful and failed logins, CSRF rejections, rate-limited attempts and logout. It stores server time, REMOTE_ADDR (not untrusted forwarded headers), bounded User-Agent and approximate OS/browser/device; no password or session ID. Times are displayed in Europe/Warsaw. The latest 200 events are displayed; records older than 90 days are cleaned on log events and admin views, with a maximum of 5000 records. Review the privacy notice and retention policy for this log as well.

For each model, select available standard colors and optionally enter custom colors as `Name | #RRGGBB`, one per line (maximum 20 colors total). An empty selection uses the full standard palette, including for existing models without an override. The product card, catalog and configurator use the same palette; unavailable options are rejected on the server. No separate database migration is needed; the palette is stored in the existing model JSON override.

## Review checklist
- Home, navigation, mobile menu, archive gallery and video.
- Category filters, all four categories, invalid slug returns 404.
- Configuration summary with and without JS; invalid option rejected.
- Disabled request form; with test settings and pdo_sqlite, submit fake data, check persistence, status and deletion, CSRF and duplicate submission.
- Admin disabled without hash; login/logout, throttle, timeout, no access to private files.
- Test mobile 320/390/768px and desktop; Apache rewrites, SEO metadata, sitemap, HTTPS; no deployment until review.

## Maintenance mode
In /admin/ → Tryb serwisowy, enable/disable public maintenance, preview the message or open the live site as an authenticated administrator. The setting is stored in the automatically created site_settings table of the existing private SQLite database (default off). Public dynamic routes return HTTP 503 and Retry-After: 3600 with no-store while maintenance is active. The admin login remains available; bypass requires a valid admin session and expires with it. Static assets remain accessible so the message and login work. If the setting cannot be read, public dynamic requests fail closed with the maintenance page; check PHP logs and private storage. This application-level switch does not replace server-level maintenance during Apache/PHP downtime.

## Catalog management and workshop settings
The admin catalog includes hidden models. Restore or hide them without deleting photos or specifications, and duplicate a model as a hidden draft with a new slug. Preview saved models (including hidden ones) from the panel; the preview requires authentication. Public product pages show an edit link only to signed-in administrators. Lower sort priorities come first; equal priorities keep existing order. Set whether a model is available, made to order or temporarily unavailable (the latter cannot be configured/ordered), optionally mark it as new, and retain the demonstration label until ready for publication. Only public non-demo models are eligible for indexing. Up to eight images (one main and seven additional) are supported; uploads use the existing WebP conversion and limits per file. Configure PHP post_max_size, upload_max_filesize and Apache request limits accordingly, or upload images in smaller batches. Removing an image from a model does not delete the underlying media file.

Leather type and manufacturer article are optional model-level text fields; the existing color selection and fallback are unchanged. Belts may also specify thickness (mm) and available lengths (whole centimeters, measured from the buckle pin to the middle hole). Empty length settings retain legacy options including a custom length. Explicit lengths restrict configurator choices; server validation and stored request summaries use the same settings. Existing model JSON needs no manual migration. The admin may add a private note to a request; it is not shown to the customer and is removed when that request is deleted. Workshop settings control email (including optional notification recipient), phone, lead time and an optional home-page message. All are stored in the private SQLite database. Review changes in the panel before publication.

## Database backup
Run the following command as the same operating-system user as the PHP application, with the same TUTEJSZY_STORAGE value (replace paths with your actual configuration):
```sh
TUTEJSZY_STORAGE=/path/to/private/storage /www/server/php/84/bin/php /path/to/checkout/scripts/backup.php
```
The CLI-only script writes a consistent SQLite snapshot to private storage under backups/, verifies its integrity and only then finalizes the file. The diagnostics section shows the latest successful backup. Schedule the command through aaPanel Cron if desired; installation of the script does not schedule it automatically. Copy the complete pair described below to protected separate storage. Backups contain personal data; configure retention and removal to match your policy. Restore only during maintenance with the application stopped, preserving current data and testing a copy first. Do not copy backup files into public/ or the repository.

## Workshop release 2026.12.20

Deploy the whole tree including public/.htaccess. Back up the private storage before updating. SQLite adds materials, revisions and deadlines automatically. Keep the existing PHP 8.4 / GD / PDO SQLite environment. Run sh tests/run.sh in a separate checkout with port 8080 free. Never run individual test scripts against live storage.

- Strona główna edits the tagline, title and introduction. The fixed cover uses public/assets/images/header.webp. Place an MP4 in public/assets/video and select its site path or hide the video. Mark visible models in Katalog and set their rank (lowest first). Without featured models the fallback gallery links to the first eight visible models.
- Katalog supports optional bag dimensions, lining, pockets, strap, fittings and closure. Belts include width, buckle, finish and hole count. Gallery slot order defines presentation. To swap the main photo, put the former cover in another slot. Click any product photo to zoom, swipe, navigate with arrows or close with Escape.
- Choose fixed, starting or individual pricing. Clear the amount for individual quotes. Save palette changes before entering option surcharges. The server calculates the preview and inquiry summary from base price and selected leather, hardware and personalization fees. Calculator is local only, with markup on costs, no tax calculation or automatic publishing.
- Materiały stores color, type, article, thickness with units, texture, availability and private note. Linked materials override product color choices. Unavailable entries cannot be submitted. With no available linked entries configuration stops. Unlink all to return to the product palette or standard colors. Shared materials are live references, not part of revision snapshots.
- Zapytania supports an internal date, clear to remove. History stores the last 20 previous model snapshots from this upgrade, including visibility. Restoring also records the replaced version. Dates in history are UTC.
- Zdjęcia lists uploaded WebP files. Unused files can be moved to private trash. Restore by moving the file back to images/ with the same name. Models, including hidden ones, retained revisions, materials and the cover protect their files. Trash is not automatically purged.
- /sitemap.xml is routed to PHP. Demo, hidden and preview models stay out. Product metadata uses its own image and description. Check the real domain, Google preview, mobile gallery, email, lead times and privacy notice before launch.

### Full backup
Each db-*.sqlite is paired with db-*.sqlite.media/ containing images/, trash/ and manifest.json with SHA-256 checksums. Copy both plus the deployed code and any custom public video separately. During maintenance stop application writes, verify checksums, preserve current storage, restore the database as orders.sqlite and both folders with private permissions for www. Remove stale SQLite sidecars from the restore destination by using a fresh directory. Test a restore before switching. Failed partial directories lacking a matching SQLite file are not completed backups. No automatic retention or offsite upload. Monitor disk space.

For the current server review scripts/tutejszy.cron, then install once as root if no equivalent job exists:
```sh
install -m 0644 -o root -g root scripts/tutejszy.cron /etc/cron.d/tutejszy
```
Runs at 03:15 server time as www. Alternatively configure the same command in aaPanel. Verify the first completed pair in private storage and diagnostics.

### Model delivery estimates and demo assets · 2026.12.20.1

In Katalog → Prezentacja i cena set Czas realizacji (up to 80 characters), e.g. “3–5 dni roboczych” or “do 2 miesięcy”. Clear the field to inherit the current workshop default. Each new inquiry captures the estimate at submission. The private calendar deadline for an individual inquiry remains independent. No schema change is needed.

The twelve generated WebP illustrations in public/assets/images/demo are 356 × 356 previews, not photographs of actual workshop products. Replace them through the model editor, review the sample specifications, colors and estimates before removing Demo. The initial Classic and Denim URLs remain unchanged. SQLite overrides and uploaded photos take priority. Legacy demo placeholders for those two slugs are mapped to local files. Other previously saved remote images should be replaced manually. Keep header.webp in place. The former cover setting is ignored and its file retained.

## Dziennik pracowni · 2026.12.22

Open /admin/#journal. The first request creates journal_categories, journal_posts, journal_urls, journal_revisions and journal_recovery inside the private SQLite database. It imports ten Polish **drafts** once from storage/data/journal.json. No manual migrations. Check their text, illustrative generated WebP covers, product selections and alt text before changing Szkic to Opublikowany. The public listing stays empty and the home strip stays hidden until a post goes live.

- Edytuj opens the block editor (JavaScript required). Save a draft and choose Podgląd in the list. Kopiuj creates a new unsaved draft. Editing the category label preserves its URL. The article slug follows the title until edited. Former URLs redirect to the current public version and cannot be reused by another article.
- Text formatting uses **bold**, *italic* and [link](https://example.org) or root-relative paths. Raw HTML is escaped. Lists use one item per line. Photo blocks use the shared library, comparison places two photos side by side. Video requires an existing /assets/video/name.mp4 file. Uploaded images and images in recovery or history remain protected from media cleanup.
- Save explicitly to commit changes. A separate recovery copy is written every 30 seconds after edits, including one shared slot for a new unsaved entry. Use Historia i odzyskiwanie zmian to load a copy or one of the last 20 saved revisions. Review its status before saving. Avoid editing the same entry in multiple tabs. A stale version is rejected.
- Select Zaplanowany and enter a future time in Europe/Warsaw. Publication is evaluated on request, without cron. For immediate publication leave the date blank or supply a past date. Archiwum hides a post. The counter measures successful public article GET requests, not unique visitors.
- The latest featured article leads each listing. Six more entries are shown per step. Home shows three published posts, prioritizing those marked for home. Use Kategorie i strona główna to disable the strip. Linked products and related posts are stored as IDs/slugs in each JSON payload. Hidden products and unpublished articles are excluded. The sitemap and Article metadata reflect publication state.
- Run sh tests/run.sh in an isolated checkout. The HTTP suite covers publication, preview, permission checks, aliases, scheduling, recovery and section order. Backups include SQLite and uploaded photos. Keep the matching repository version with bundled covers and any custom videos.

## Panel pracowni · 2026.12.24

- No schema migration or data transfer. The production checkout at /www/wwwroot/tutejszy.com requires an existing writable TUTEJSZY_STORAGE with orders.sqlite. A missing setting or the runtime fallback returns 503 including the admin route. Restore the Apache Include and file permissions, then reload Apache. For another production location set TUTEJSZY_ENV=production independently of the vhost include. Provision storage before enabling this check. Use TUTEJSZY_ENV=local for local development.
- Dziennik → Do kosza hides posts, aliases and scheduled publications. Restore always creates a draft of the same post. Purge clears the selected posts, revisions, autosaves and aliases, leaving shared images alone. Emptying the bin requires confirmation. No automatic deletion. Catalog items restore hidden and cannot be permanently purged.
- Batch actions affect selected visible rows. Recent changes show saved model and article revisions, not a full audit log. Preview uses the saved version with same-origin framing only on authorized preview routes. Search metadata is optional. Noindex also excludes items from sitemap.
- Zdjęcia supports up to 12 images per batch, subject to PHP post_max_size, upload_max_filesize and max_file_uploads. Identical encoded files are grouped by checksum. Replacing a file changes every reference, including previous versions. The old file is preserved under private trash/. ALT text belongs to the model or article context.
