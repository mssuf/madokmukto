#!/usr/bin/env bash
set -euo pipefail
page="admin/development-progress.php"
layout="includes/admin_layout.php"
auth="includes/admin_auth.php"
for token in "admin_require_login()" "admin_require_permission(\$user, 'development.progress.view')" "'verified'" "'ci'" "'progress'" "'review'" "'pending'" "'blocked'" "completionPercent" "aria-valuenow" "live GitHub/HostNin API feed নয়"; do
  grep -Fq "$token" "$page" || { echo "FAIL: development progress dashboard missing: $token"; exit 1; }
done
grep -Fq "ওয়েবসাইট উন্নয়ন অগ্রগতি" "$layout"
grep -Fq "'development.progress.view' => ['super_admin', 'admin']" "$auth"
grep -Fq "Production smoke evidence" "$page"
grep -Fq "CI পরীক্ষিত" "$page"
for token in "live-development-activity" "actions/runs?per_page=8" "সর্বশেষ ৮টি রানের মধ্যে" "pulls?state=open&per_page=50" "কমপক্ষে ৫০টি খোলা PR" "ওয়েবসাইটের সঙ্গে সংযুক্ত নয়" "এই পেজ নিজে কোনো স্বয়ংক্রিয় কোড পরিবর্তন" "credentials: 'omit'" "dev-live-refresh"; do
  grep -Fq "$token" "$page" || { echo "FAIL: live development activity monitor missing: $token"; exit 1; }
done
echo "PASS: evidence-based development progress dashboard, live GitHub activity monitor and permission contracts"
