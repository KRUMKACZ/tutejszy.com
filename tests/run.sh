#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
export TUTEJSZY_STORAGE="$(mktemp -d)"
trap 'if [ -n "${server_pid:-}" ]; then kill "$server_pid" 2>/dev/null || true; fi; rm -rf "$TUTEJSZY_STORAGE"' EXIT
find app public resources tests scripts -name '*.php' -exec php -l {} \;
TUTEJSZY_ENV=production TUTEJSZY_STORAGE="" php -r 'require "app/bootstrap.php"; if (!storageMisconfigured()) exit(1); try { storageDir(); exit(1); } catch (RuntimeException $e) {}'
php tests/smoke.php
php -r 'if (!in_array("sqlite", PDO::getAvailableDrivers(), true)) exit(1);'
php tests/studio.php
TUTEJSZY_STORAGE="$TUTEJSZY_STORAGE/order-tests" php tests/orders.php
export TUTEJSZY_REQUESTS_ENABLED=1
export TUTEJSZY_CONTROLLER='Test only'
export TUTEJSZY_RETENTION='Test only'
export TUTEJSZY_NOTIFY_EMAIL=0
export TUTEJSZY_ADMIN_PASSWORD_HASH="$(php -r 'echo password_hash("local-test-only", PASSWORD_DEFAULT);')"
php -S 127.0.0.1:8080 -t public public/router.php > "$TUTEJSZY_STORAGE/server.log" 2>&1 &
server_pid=$!
sleep 1
if ! php tests/http.php; then cat "$TUTEJSZY_STORAGE/server.log"; exit 1; fi

mkdir -p "$TUTEJSZY_STORAGE/images"
printf 'sample' > "$TUTEJSZY_STORAGE/images/test.webp"
php scripts/backup.php
php -r '$dirs=glob(getenv("TUTEJSZY_STORAGE")."/backups/db-*.sqlite.media"); if(count($dirs)!==1 || file_get_contents($dirs[0]."/images/test.webp")!=="sample" || !is_file($dirs[0]."/manifest.json")) exit(1);'
php -r '$files=glob(getenv("TUTEJSZY_STORAGE")."/backups/db-*.sqlite"); if (count($files)!==1) exit(1); $pdo=new PDO("sqlite:".$files[0]); if ($pdo->query("PRAGMA integrity_check")->fetchColumn()!=="ok" || $pdo->query("SELECT COUNT(*) FROM site_settings")->fetchColumn()<4 || $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn()<1) exit(1); echo "Backup test passed\n";'
