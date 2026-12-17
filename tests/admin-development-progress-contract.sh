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
grep -Fq "Phase 1A architecture and schema reuse review" "$page"
grep -Fq "Phase 1B Website Registry foundation" "$page"
grep -Fq "Phase 1C tenant actor conversion and isolation" "$page"
grep -Fq "50127569690" "$page"
echo "PASS: evidence-based development progress dashboard, status categories and permission contracts"
grep -Fq "Phase 1D Hosting Readiness" "$page"
grep -Fq "Primary Document Root mapping" "$page"
grep -Fq "onik Document Root mapping" "$page"
grep -Fq "Phase 1D Database Readiness" "$page"
grep -Fq "Read-only schema and foreign-key inventory" "$page"
grep -Fq "Phase 1D Backup & Recovery" "$page"
grep -Fq "Phase 1D Development Provisioning" "$page"
grep -Fq "Bootstrap Preview" "$page"
echo "PASS: Phase 1D hosting, database, backup and bootstrap evidence dashboard contracts"
