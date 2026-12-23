#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$(mktemp -d)"
trap 'rm -rf "$OUT"' EXIT
bash "$ROOT/scripts/build-personal-account-package.sh" "$OUT/site"
SITE="$OUT/site"
for path in index.php account/login.php account/register.php includes/personal_auth.php includes/personal_db.php includes/personal_finance.php config/personal-account.example.php assets/css/personal-account.css .htaccess DEPLOYMENT-README.txt; do
  test -f "$SITE/$path" || { echo "FAIL: missing package path $path" >&2; exit 1; }
done
test ! -f "$SITE/config/personal-account.php"
grep -q 'personal-account(?:\\.example)?\\.php' "$SITE/.htaccess"
grep -q 'dedicated empty directory' "$SITE/DEPLOYMENT-README.txt"
grep -q 'Do not deploy this package over the Foundation website' "$SITE/DEPLOYMENT-README.txt"
if grep -R -nE 'includes/db\.php|config/config\.php|admin-ui\.css' "$SITE/account" "$SITE/includes"; then
  echo "FAIL: package contains a Foundation runtime or asset dependency" >&2
  exit 1
fi
for file in "$SITE"/account/*.php "$SITE"/includes/personal_*.php "$SITE/index.php"; do php -l "$file" >/dev/null; done
echo "PASS: standalone package structure, deployment safety notes, isolation and PHP syntax."
