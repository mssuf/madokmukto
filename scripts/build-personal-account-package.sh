#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="${1:-$ROOT/build/personal-account}"
rm -rf "$OUT"
mkdir -p "$OUT/account" "$OUT/includes" "$OUT/config" "$OUT/assets/css"
cp "$ROOT"/account/*.php "$OUT/account/"
cp "$ROOT"/includes/personal_*.php "$OUT/includes/"
cp "$ROOT/config/personal-account.example.php" "$OUT/config/personal-account.example.php"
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
cat > "$OUT/assets/css/personal-account.css" <<'CSS'
:root{color-scheme:light;--ink:#172033;--muted:#64748b;--line:#dbe3ee;--brand:#176b55;--surface:#fff;--page:#f4f7fb}
*{box-sizing:border-box}body{margin:0;background:var(--page);color:var(--ink);font:16px/1.6 system-ui,-apple-system,"Noto Sans Bengali",sans-serif}main{width:min(100% - 28px,1080px);margin:32px auto!important;padding:26px!important;background:var(--surface);border:1px solid var(--line);border-radius:16px;box-shadow:0 8px 28px #1720330b}h1,h2{line-height:1.3}h1{font-size:clamp(1.5rem,4vw,2rem)}nav{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:22px}a{color:var(--brand);text-decoration:none}a:hover{text-decoration:underline}label{display:block;margin:14px 0;font-weight:600}input,select,textarea{display:block;width:100%;margin-top:6px;padding:12px;border:1px solid #bdc9d8;border-radius:9px;font:inherit;background:#fff}button{border:0;border-radius:9px;background:var(--brand);color:white;padding:11px 18px;font:inherit;font-weight:700;cursor:pointer}table{display:block;overflow-x:auto;border-collapse:collapse}th,td{padding:10px;border-bottom:1px solid var(--line);white-space:nowrap}article{background:#fff}p[role=alert]{color:#a11}p[role=status]{color:#176b55}@media(max-width:600px){main{margin:12px auto!important;padding:16px!important}nav{gap:8px}}
CSS
sed -i 's#/assets/css/admin-ui.css#/assets/css/personal-account.css#g' "$OUT"/account/*.php
cat > "$OUT/DEPLOYMENT-README.txt" <<'TXT'
MADOKMUKTO PERSONAL ACCOUNT — HOSTING DEPLOYMENT NOTES

1. Create or select the account.madokmuktofoundation.com subdomain.
2. Set its Document Root to a dedicated empty directory for this application.
   Do not point it at the Foundation website's live document root.
3. Upload the CONTENTS of this package into that dedicated Document Root.
4. On the hosting account, copy config/personal-account.example.php to
   config/personal-account.php and enter the private database host/password.
   Never upload the real config file to Git or expose it through HTTP.
5. Confirm the database/user are dedicated to Personal Account and grant only
   the permissions required by the migration/runtime.
6. Apply the Personal Account migrations to that dedicated database only after
   taking a database backup and reviewing the migration plan.
7. Confirm HTTPS, then test /, /account/login.php, registration, password reset,
   logout, and authenticated routes.
8. Keep config/ and includes/ inaccessible over HTTP. This package includes
   Apache .htaccess protections; verify equivalent protections if the host uses
   a different web server.

Do not deploy this package over the Foundation website. No production secrets
or database credentials are included. Live deployment is not verified by CI.
TXT
test ! -e "$OUT/config/personal-account.php"
echo "Personal Account package built: $OUT"
