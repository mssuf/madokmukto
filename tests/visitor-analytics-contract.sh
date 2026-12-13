#!/usr/bin/env bash
set -euo pipefail
grep -Fq 'visitor_events' database/migrations/024_visitor_analytics.sql
grep -Fq 'visitor_sessions' database/migrations/024_visitor_analytics.sql
grep -Fq "admin_require_permission($user, 'analytics.view')" admin/analytics.php
grep -Fq "admin_role_can($role, $permission)" includes/admin_layout.php
grep -Fq "analytics.view" includes/admin_auth.php
grep -Fq "analytics.php" includes/admin_layout.php
grep -Fq "COUNT(DISTINCT visitor_hash)" admin/analytics.php
grep -Fq "INTERVAL 5 MINUTE" admin/analytics.php
grep -Fq "X-Content-Type-Options" admin/analytics.php
grep -Fq "empty($_SESSION['admin_user'])" includes/visitor_tracking.php
grep -Fq "visitor_hash" includes/visitor_tracking.php
! grep -Eiq 'REMOTE_ADDR|HTTP_X_FORWARDED_FOR|HTTP_USER_AGENT.*INSERT|ip_address' includes/visitor_tracking.php
for file in index.php contact.php donate.php join.php news.php page.php privacy.php terms.php 404.php; do
  grep -Fq "includes/visitor_tracking.php" "$file" || { echo "FAIL: visitor tracking missing: $file"; exit 1; }
done
echo "PASS: visitor analytics storage, privacy, permission, live-counter and public-route contracts"
