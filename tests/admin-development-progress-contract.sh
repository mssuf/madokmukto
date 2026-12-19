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
for token in "live-development-activity" "actions/runs?status=queued&per_page=100" "actions/runs?status=in_progress&per_page=100" "pulls?state=open&per_page=100" "function apiAllPages" "maxPages = 10" "partialFailure: true" "গণনা আংশিক; আরও PR থাকতে পারে" "প্রথম API পৃষ্ঠার তথ্যও লোড করা যায়নি।" "কমপক্ষে " "ওয়েবসাইটের সঙ্গে সংযুক্ত নয়" "এই পেজ নিজে কোনো স্বয়ংক্রিয় কোড পরিবর্তন" "credentials: 'omit'" "dev-live-refresh"; do
  grep -Fq "$token" "$page" || { echo "FAIL: live development activity monitor missing: $token"; exit 1; }
done
grep -Fq "if (!prs.length && !prResult.partialFailure)" "$page" || { echo "FAIL: API failure must not render an empty-PR state"; exit 1; }
echo "PASS: evidence-based development progress dashboard, live GitHub activity monitor and permission contracts"
