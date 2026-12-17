#!/usr/bin/env bash
set -euo pipefail
page="admin/development-progress.php"
layout="includes/admin_layout.php"
auth="includes/admin_auth.php"
for token in "admin_require_login()" "admin_require_permission(\$user, 'development.progress.view')" "'verified'" "'ci'" "'progress'" "'review'" "'pending'" "'blocked'" "completionPercent" "aria-valuenow" "not a live GitHub/HostNin API feed"; do
  grep -Fq "$token" "$page" || { echo "FAIL: development progress dashboard missing: $token"; exit 1; }
done
grep -Fq "ওয়েবসাইট উন্নয়ন অগ্রগতি" "$layout"
grep -Fq "'development.progress.view' => ['super_admin', 'admin']" "$auth"
grep -Fq "Production smoke evidence" "$page"
grep -Fq "CI পরীক্ষিত" "$page"
echo "PASS: evidence-based development progress dashboard, status categories and permission contracts"
