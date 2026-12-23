#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="$(mktemp -d)"
trap 'rm -rf "$OUT"' EXIT
bash "$ROOT/scripts/build-personal-account-package.sh" "$OUT/site"
SITE="$OUT/site"
for path in index.php account/login.php account/register.php includes/personal_auth.php includes/personal_db.php includes/personal_finance.php config/personal-account.example.php assets/css/personal-account.css .htaccess config/.htaccess includes/.htaccess database/.htaccess DEPLOYMENT-README.txt database/migrations/035_personal_accounts.sql database/migrations/036_personal_account_services.sql database/migrations/037_personal_finance_accounting.sql database/migrations/038_personal_finance_reconciliation.sql database/migrations/039_personal_rate_limits.sql; do
  test -f "$SITE/$path" || { echo "FAIL: missing package path $path" >&2; exit 1; }
done
test ! -f "$SITE/config/personal-account.php"
grep -Fq 'personal-account' "$SITE/.htaccess"
grep -q 'dedicated Document Root' "$SITE/DEPLOYMENT-README.txt"
grep -q 'validate that it' "$SITE/DEPLOYMENT-README.txt"
grep -q 'Never import these migrations into the' "$SITE/DEPLOYMENT-README.txt"
grep -Fq 'RewriteRule ^(includes|config|database|tests|docs)' "$SITE/.htaccess"
for protected_dir in config includes database; do
  grep -Fq 'Require all denied' "$SITE/$protected_dir/.htaccess"
done
if grep -R -nE 'includes/db\.php|config/config\.php|admin-ui\.css' "$SITE/account" "$SITE/includes"; then
  echo "FAIL: package contains a Foundation runtime or asset dependency" >&2
  exit 1
fi
# Ensure the package contains exactly the five Personal Account migrations.
test "$(find "$SITE/database/migrations" -maxdepth 1 -type f -name '*.sql' | wc -l | tr -d ' ')" = "5"
for migration in 035_personal_accounts.sql 036_personal_account_services.sql 037_personal_finance_accounting.sql 038_personal_finance_reconciliation.sql 039_personal_rate_limits.sql; do
  cmp "$ROOT/database/migrations/$migration" "$SITE/database/migrations/$migration"
done
for file in "$SITE"/account/*.php "$SITE"/includes/personal_*.php "$SITE"/index.php; do php -l "$file" >/dev/null; done
echo "PASS: standalone package, five isolated migrations, deployment safety, isolation and PHP syntax."
