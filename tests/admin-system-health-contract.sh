#!/usr/bin/env bash
set -euo pipefail
PAGE="admin/system-health.php"
AUTH="includes/admin_auth.php"
NAV="includes/admin_layout.php"
[[ -f "$PAGE" ]]
grep -Fq "admin_require_login()" "$PAGE"
grep -Fq "admin_require_permission(\$user, 'system.health.view')" "$PAGE"
grep -Fq "SELECT 1" "$PAGE"
grep -Fq "information_schema.tables" "$PAGE"
grep -Fq "is_writable(\$galleryPath)" "$PAGE"
grep -Fq "disk_free_space(" "$PAGE"
grep -Fq "'system.health.view' => ['super_admin']" "$AUTH"
grep -Fq "'system-health.php'" "$NAV"
grep -Fq "Cache-Control: private, no-store" "$PAGE"
grep -Fq "X-Content-Type-Options: nosniff" "$PAGE"
if grep -Eq "\$_SERVER\['REQUEST_METHOD'\]|\$_POST|\$_GET" "$PAGE"; then
  echo "System Health must remain a read-only diagnostics route."
  exit 1
fi
if grep -Eiq "phpinfo\(|password|secret|DB_PASSWORD|DATABASE_URL" "$PAGE"; then
  echo "System Health must not expose secrets or phpinfo output."
  exit 1
fi
if grep -Eiq "INSERT[[:space:]]|UPDATE[[:space:]]|DELETE[[:space:]]|CREATE[[:space:]]|ALTER[[:space:]]|DROP[[:space:]]" "$PAGE"; then
  echo "System Health must not mutate database schema or records."
  exit 1
fi
echo "PASS: System Health is authenticated, super-admin-only, read-only and avoids secret disclosure."
