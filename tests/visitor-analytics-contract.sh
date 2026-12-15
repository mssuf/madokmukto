#!/usr/bin/env bash
set -euo pipefail
grep -Fq 'visitor_events' database/migrations/024_visitor_analytics.sql
grep -Fq 'visitor_sessions' database/migrations/024_visitor_analytics.sql
grep -Fq 'visitor_event_sources' database/migrations/032_visitor_source_attribution.sql
grep -Fq 'source_type' database/migrations/032_visitor_source_attribution.sql
grep -Fq 'visitor_event_sources' admin/database-update.php
grep -Fq 'visitor_event_sources' admin/analytics.php
grep -Fq 'source_name' database/migrations/032_visitor_source_attribution.sql
grep -Fq 'source_medium' database/migrations/032_visitor_source_attribution.sql
grep -Fq 'HTTP_REFERER' includes/visitor_tracking.php
grep -Fq 'utm_source' includes/visitor_tracking.php
grep -Fq 'শীর্ষ ১০' admin/analytics.php
grep -Fq 'GeoIP' privacy.php
grep -Fq 'admin_require_permission' admin/analytics.php
grep -Fq 'analytics.view' admin/analytics.php
grep -Fq 'analytics.view' includes/admin_auth.php
grep -Fq 'analytics.php' includes/admin_layout.php
grep -Fq 'COUNT(DISTINCT visitor_hash)' admin/analytics.php
grep -Fq 'INTERVAL 5 MINUTE' admin/analytics.php
grep -Fq 'X-Content-Type-Options' admin/analytics.php
grep -Fq 'admin_user' includes/visitor_tracking.php
grep -Fq 'visitor_hash' includes/visitor_tracking.php
grep -Fq 'প্রথম-পক্ষের র‍্যান্ডম ব্রাউজার কুকি' privacy.php
grep -Fq "SET time_zone = '+06:00'" includes/visitor_tracking.php
grep -Fq "SET time_zone = '+06:00'" admin/analytics.php
grep -Fq 'publicSlug' includes/visitor_tracking.php
grep -Fq 'setInterval(refresh,30000)' admin/analytics.php
grep -Fq 'analytics-live.php' admin/analytics.php
grep -Fq 'admin_require_permission' admin/analytics-live.php
! grep -Eiq 'HTTP_X_FORWARDED_FOR|ip_address|INSERT[^;]*(REMOTE_ADDR|HTTP_USER_AGENT)' includes/visitor_tracking.php
grep -Fq 'REMOTE_ADDR' includes/visitor_tracking.php
grep -Fq 'madokmukto_geoip_lookup' includes/visitor_tracking.php
grep -Fq 'visitor_event_locations' includes/visitor_tracking.php
grep -Fq 'visitor_event_locations' admin/analytics.php
grep -Fq 'visitor_event_locations' admin/database-update.php
grep -Fq 'visitor_event_locations' database/migrations/033_visitor_approximate_locations.sql
grep -Fq 'db-ip.com' privacy.php
grep -Fq 'db-ip.com' admin/analytics.php
grep -Fq 'local GeoIP' includes/geoip_local.php
for file in index.php contact.php donate.php join.php news.php page.php privacy.php terms.php 404.php; do
  grep -Fq 'includes/visitor_tracking.php' "$file" || { echo "FAIL: visitor tracking missing: $file"; exit 1; }
done
echo "PASS: visitor analytics storage, privacy, permission, live-counter and public-route contracts"
