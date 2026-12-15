#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
export TUTEJSZY_STORAGE="$(mktemp -d)"
trap 'if [ -n "${server_pid:-}" ]; then kill "$server_pid" 2>/dev/null || true; fi; rm -rf "$TUTEJSZY_STORAGE"' EXIT
find app public resources tests -name '*.php' -exec php -l {} \;
php tests/smoke.php
php -r 'if (!in_array("sqlite", PDO::getAvailableDrivers(), true)) exit(1);'
export TUTEJSZY_REQUESTS_ENABLED=1
export TUTEJSZY_CONTROLLER='Test only'
export TUTEJSZY_RETENTION='Test only'
export TUTEJSZY_NOTIFY_EMAIL=0
export TUTEJSZY_ADMIN_PASSWORD_HASH="$(php -r 'echo password_hash("local-test-only", PASSWORD_DEFAULT);')"
php -S 127.0.0.1:8080 -t public public/router.php > "$TUTEJSZY_STORAGE/server.log" 2>&1 &
server_pid=$!
sleep 1
if ! php tests/http.php; then cat "$TUTEJSZY_STORAGE/server.log"; exit 1; fi
