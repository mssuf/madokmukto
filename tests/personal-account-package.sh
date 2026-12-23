#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$(mktemp -d)"
trap 'rm -rf "$OUT"' EXIT
bash "$ROOT/scripts/build-personal-account-package.sh" "$OUT/site"
SITE="$OUT/site"
test -f "$SITE/index.php"
test -f "$SITE/account/login.php"
test -f "$SITE/account/register.php"
test -f "$SITE/includes/personal_auth.php"
test -f "$SITE/includes/personal_db.php"
test -f "$SITE/includes/personal_finance.php"
test -f "$SITE/config/personal-account.example.php"
test -f "$SITE/assets/css/personal-account.css"
test -f "$SITE/.htaccess"
test ! -f "$SITE/config/personal-account.php"
if grep -R -nE 'includes/db\.php|config/config\.php|admin-ui\.css' "$SITE/account" "$SITE/includes"; then
  echo "FAIL: package contains a Foundation runtime or asset dependency" >&2
  exit 1
fi
for file in "$SITE"/account/*.php "$SITE"/includes/personal_*.php "$SITE/index.php"; do php -l "$file" >/dev/null; done
echo "PASS: standalone Personal Account package structure, isolation and PHP syntax."
