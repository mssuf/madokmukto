#!/usr/bin/env bash
set -euo pipefail
file="admin/dashboard.php"
css="assets/css/admin-dashboard.css"
for token in 'dashboardPeriod' 'dashboardRangeStart' 'dashboardRecentNotices' 'FROM notices' 'audit_logs' 'dashboardRecentAudit' 'news_posts' 'dashboardRecentNews' 'dashboardSeries' 'dashboard-chart-bars' 'dashboard-period-filter' 'aria-current="true"'; do
  grep -Fq "$token" "$file" || { echo "FAIL: dashboard data feature missing: $token"; exit 1; }
done
for token in '.dashboard-insights-grid' '.dashboard-announcements' '.dashboard-announcement-list' '.dashboard-timeline' '.dashboard-chart-bars' '.dashboard-period-filter' '@media(max-width:850px)' '.dashboard-publications'; do
  grep -Fq "$token" "$css" || { echo "FAIL: dashboard responsive design missing: $token"; exit 1; }
done
grep -Fq 'in_array($dashboardPeriod, ['"'"'7'"'"', '"'"'30'"'"', '"'"'90'"'"', '"'"'365'"'"'], true)' "$file"
grep -Fq "ORDER BY l.id DESC LIMIT 8" "$file"
grep -Fq "WHERE status = 'published'" "$file"
grep -Fq 'href="notices.php"' "$file"
echo "PASS: dashboard analytics period allowlist, real audit timeline, published content and responsive chart contracts"
