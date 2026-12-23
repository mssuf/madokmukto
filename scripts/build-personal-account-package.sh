#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="${1:-$ROOT/build/personal-account}"
rm -rf "$OUT"
mkdir -p "$OUT/account" "$OUT/includes" "$OUT/config" "$OUT/assets/css" "$OUT/database/migrations"
cp "$ROOT"/account/*.php "$OUT/account/"
cp "$ROOT"/includes/personal_*.php "$OUT/includes/"
cp "$ROOT/config/personal-account.example.php" "$OUT/config/personal-account.example.php"
# Ship only Personal Account migrations; never include Foundation migrations.
for migration in 035_personal_accounts.sql 036_personal_account_services.sql 037_personal_finance_accounting.sql 038_personal_finance_reconciliation.sql 039_personal_rate_limits.sql; do
  test -f "$ROOT/database/migrations/$migration"
  cp "$ROOT/database/migrations/$migration" "$OUT/database/migrations/$migration"
done
cat > "$OUT/index.php" <<'PHP'
<?php
declare(strict_types=1);
header('Cache-Control: no-store');
header('Location: /account/login.php', true, 302);
exit;
PHP
cat > "$OUT/.htaccess" <<'HT'
Options -Indexes
DirectoryIndex index.php
<IfModule mod_headers.c>
 Header always set X-Content-Type-Options "nosniff"
 Header always set Referrer-Policy "no-referrer"
 Header always set X-Frame-Options "DENY"
 Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
</IfModule>
<IfModule mod_rewrite.c>
 RewriteEngine On
 RewriteRule ^(includes|config|database|tests|docs)(/|$) - [F,NC,L]
 RewriteRule ^(?:\.git|\.github)(/|$) - [F,NC,L]
</IfModule>
<FilesMatch "(?i)(^\.env|\.sql$|\.log$|\.md$|personal-account(?:\.example)?\.php$)">
 Require all denied
</FilesMatch>
HT
# Defense in depth: protect sensitive directories even when mod_rewrite is unavailable.
for protected_dir in config includes database; do
  cat > "$OUT/$protected_dir/.htaccess" <<'DENY'
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Order allow,deny
  Deny from all
</IfModule>
DENY
done
cat > "$OUT/assets/css/personal-account.css" <<'CSS'
:root{color-scheme:light;--ink:#172033;--muted:#64748b;--line:#dbe3ee;--brand:#176b55;--surface:#fff;--page:#f4f7fb}
*{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font:16px/1.6 system-ui,-apple-system,"Noto Sans Bengali",sans-serif}main{width:min(100% - 28px,1080px);margin:32px auto!important;padding:26px!important;background:var(--surface);border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 28px #1720330b}h1,h2{line-height:1.3}h1{font-size:clamp(1.5rem,4vw,2rem)}nav{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:22px}a{color:var(--brand);text-decoration:none}a:hover{text-decoration:underline}label{display:block;margin:14px 0;font-weight:600}input,select,textarea{display:block;width:100%;margin-top:6px;padding:12px;border:1px solid #bdc9d8;border-radius:9px;font:inherit;background:#fff}button{border:0;border-radius:9px;background:var(--brand);color:white;padding:11px 18px;font:inherit;font-weight:700;cursor:pointer}table{display:block;overflow-x:auto;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid var(--line);white-space:nowrap}article{background:#fff}p[role=alert]{color:#a11}p[role=status]{color:#176b55}@media(max-width:600px){main{margin:12px auto!important;padding:16px!important}nav{gap:8px}}
CSS
sed -i 's#/assets/css/admin-ui.css#/assets/css/personal-account.css#g' "$OUT"/account/*.php
cat > "$OUT/DEPLOYMENT-README.txt" <<'TXT'
MADOKMUKTO PERSONAL ACCOUNT — HOSTING DEPLOYMENT NOTES

1. Use the dedicated Document Root for account.madokmuktofoundation.com.
   Do not point it at or deploy over the Foundation website's live document root.
2. Upload the CONTENTS of this package into that dedicated directory.
3. On the hosting account, copy config/personal-account.example.php to
   config/personal-account.php and enter the private database host/password.
   Never upload the real config file to Git or expose it through HTTP.
4. Confirm the database/user are dedicated to Personal Account. Do not use the
   Foundation database or Foundation database credentials.
5. Before any schema change, take a fresh database backup and validate that it
   can be restored. Do not proceed if restore validation has not passed.
6. Only after backup/restore validation, import these SQL files in order into
   the dedicated Personal Account database:
   - database/migrations/035_personal_accounts.sql
   - database/migrations/036_personal_account_services.sql
   - database/migrations/037_personal_finance_accounting.sql
   - database/migrations/038_personal_finance_reconciliation.sql
   - database/migrations/039_personal_rate_limits.sql
   Never import these migrations into the Foundation database.
7. Confirm HTTPS, then test /, /account/login.php, registration, password reset,
   logout, and authenticated routes using non-sensitive test data.
8. This package includes Apache .htaccess protections for config/, includes/,
   database/ and SQL files. Verify equivalent protections if the host uses a
   different web server; do not expose config files or migration SQL over HTTP.

No production secrets or database credentials are included. A successful CI
run does not prove HostNin deployment, database connectivity, or live runtime.
TXT
test ! -e "$OUT/config/personal-account.php"
echo "Personal Account package built: $OUT"
