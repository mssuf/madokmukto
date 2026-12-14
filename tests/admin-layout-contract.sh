#!/usr/bin/env bash
set -euo pipefail
pages=(
  admin/dashboard.php admin/notices.php admin/notifications.php admin/organization.php admin/members.php admin/volunteers.php admin/news.php
  admin/activities.php admin/campaigns.php admin/finance.php admin/finance-report.php
  admin/donation-payments.php admin/community-data.php admin/contact-messages.php
  admin/pages.php admin/gallery.php admin/users.php admin/audit-logs.php
  admin/account.php admin/finance-adjustments.php admin/finance-reconciliation.php
  admin/audit-integrity.php admin/database-update.php admin/database-preflight.php admin/analytics.php admin/accounts.php admin/vouchers.php admin/trial-balance.php admin/site-settings.php admin/site-menu.php admin/seo-settings.php admin/system-health.php
)
for file in "${pages[@]}"; do
  grep -Fq "admin_layout.php" "$file" || { echo "FAIL: shared layout include missing: $file"; exit 1; }
  grep -Fq "admin_render_header(" "$file" || { echo "FAIL: shared header render missing: $file"; exit 1; }
  if [[ "$file" == "admin/dashboard.php" ]]; then
    grep -Fq "admin_render_header(\$user, 'প্রশাসনিক ড্যাশবোর্ড', 'dashboard')" "$file" || { echo "FAIL: dashboard does not use shared master header"; exit 1; }
  fi
  grep -Fq "admin-ui.css?v=20261213-admin-shell1" "$file" || { echo "FAIL: shared admin CSS cache version missing: $file"; exit 1; }
  echo "PASS: shared admin shell: $file"
done
grep -Fq 'function admin_render_header' includes/admin_layout.php
grep -Fq 'admin-menu-toggle' includes/admin_layout.php
grep -Fq 'admin-header-actions' includes/admin_layout.php
! grep -Fq "echo '<button class=\"admin-menu-toggle\"" includes/admin_layout.php
grep -Fq 'admin-design-system.css?v=20261214-brand2' includes/admin_layout.php
grep -Fq 'function initNavigation' assets/js/admin-ui.js
grep -Fq 'aria-expanded' assets/js/admin-ui.js
grep -Fq '.admin-menu-toggle' assets/css/admin-design-system.css
grep -Fq '@media(max-width:640px)' assets/css/admin-design-system.css
grep -Fq 'admin_role_can($role, $permission)' includes/admin_layout.php
grep -Fq 'admin_csrf_token()' admin/account.php
grep -Fq 'action="logout.php"' admin/account.php
grep -Fq 'নিরাপদে লগআউট' admin/account.php
grep -Fq 'finance.adjustment.request|finance.adjustment.review' includes/admin_layout.php
grep -Fq 'admin_users.manage' includes/admin_layout.php
grep -Fq 'audit.view' includes/admin_layout.php
grep -Fq 'database.manage' includes/admin_layout.php
grep -Fq 'finance.account.manage' includes/admin_layout.php
grep -Fq 'finance.journal.create|finance.journal.review' includes/admin_layout.php
grep -Fq 'finance.trial_balance' includes/admin_layout.php
! grep -Fq ': void' includes/admin_layout.php
grep -Fq "\$canContact = admin_role_can(\$role, 'contact.manage');" admin/dashboard.php
grep -Fq '<?php if ($canContact): ?>' admin/dashboard.php
echo "PASS: dashboard contact-message visibility follows contact.manage permission"

echo "PASS: shared navigation permission, CSRF logout and PHP 7.0 contracts"

test -f assets/js/admin-ui.js
grep -Fq 'assets/js/admin-ui.js?v=20261213-admin-rebuild3' includes/admin_layout.php
grep -Fq 'admin-table-toolbar' assets/js/admin-ui.js
grep -Fq 'pageSize = 20' assets/js/admin-ui.js
grep -Fq 'admin-table-pagination' assets/css/admin-ui.css
echo "PASS: progressive Admin table search and pagination assets"

node --check assets/js/admin-ui.js
grep -Fq 'path.replace(/\.php$/i' assets/js/admin-ui.js
echo "PASS: Admin page identity strips the PHP extension correctly"
grep -Fq 'mobile-dashboard-dock' admin/dashboard.php
grep -Fq 'ড্যাশবোর্ড</small>' admin/dashboard.php
grep -Fq 'বিভাগ</small>' admin/dashboard.php
grep -Fq 'অনুসন্ধান</small>' admin/dashboard.php
grep -Fq 'প্রোফাইল</small>' admin/dashboard.php
grep -Fq 'data-dock-action="search"' admin/dashboard.php
grep -Fq 'admin-dashboard.css?v=20261214-dashboard15' admin/dashboard.php
grep -Fq '@media(max-width:640px)' assets/css/admin-dashboard.css
grep -Fq 'env(safe-area-inset-bottom)' assets/css/admin-dashboard.css
echo "PASS: four-item mobile dashboard navigation, responsive layout and safe-area contracts"

echo "PASS: Admin UI JavaScript syntax"

grep -Fq '@media(max-width:380px){.dashboard-page .dashboard-stats{grid-template-columns:repeat(2,minmax(0,1fr))!important}' assets/css/admin-dashboard.css
echo "PASS: compact mobile widths retain two-column KPI layout"

grep -Fq 'admin-skip-link' includes/admin_layout.php
grep -Fq 'aria-label="প্রশাসনিক মেনু খুলুন"' includes/admin_layout.php
grep -Fq 'প্রশাসনিক মেনু বন্ধ করুন' assets/js/admin-ui.js
grep -Fq 'admin-design-system.css?v=20261214-brand2' includes/admin_layout.php
grep -Fq 'admin-header-context' assets/css/admin-design-system.css
grep -Fq 'admin-shell-header.is-menu-open .admin-module-nav' assets/css/admin-design-system.css
echo "PASS: responsive header identity, mobile page context, keyboard skip link and menu state contracts"

grep -Fq 'admin-site-link' includes/admin_layout.php
grep -Fq 'সুপার অ্যাডমিন' includes/admin_layout.php
grep -Fq 'admin-header-context' includes/admin_layout.php
grep -Fq 'admin-notification-link' includes/admin_layout.php
grep -Fq 'notificationCountStmt' includes/admin_layout.php
grep -Fq 'admin-design-system.css?v=20261214-brand2' includes/admin_layout.php
grep -Fq '.admin-site-link:focus-visible' assets/css/admin-design-system.css
echo "PASS: Header v7 role labels, page context, public-site shortcut and responsive focus states"

grep -Fq 'RED TEAM HEADER v8' assets/css/admin-design-system.css
grep -Fq 'grid-template-rows:auto auto!important' assets/css/admin-design-system.css
grep -Fq 'grid-column:1/-1!important' assets/css/admin-design-system.css
grep -Fq 'admin-shell-header.is-menu-open .admin-module-nav' assets/css/admin-design-system.css
grep -Fq '@media(max-width:760px)' assets/css/admin-design-system.css
grep -Fq 'admin-header-context' includes/admin_layout.php
echo "PASS: Header v8 workspace hierarchy, desktop actions and responsive mobile navigation"

# Red Team v9 visual hierarchy contracts
grep -Fq 'RED TEAM ADMIN VISUAL REFRESH v9' assets/css/admin-design-system.css
grep -Fq 'grid-template-columns:minmax(220px,1fr) minmax(170px,.8fr) auto!important' assets/css/admin-design-system.css
grep -Fq 'RED TEAM DASHBOARD VISUAL REFRESH v9' assets/css/admin-dashboard.css
grep -Fq 'dashboard-hero:before' assets/css/admin-dashboard.css
grep -Fq 'grid-template-columns:repeat(2,minmax(0,1fr))!important' assets/css/admin-dashboard.css
grep -Fq '.admin-module-page .admin-header-context{' assets/css/admin-design-system.css
grep -Fq 'display:flex!important' assets/css/admin-design-system.css
echo "PASS: Admin Header v9 and Dashboard v9 responsive visual contracts"

# Red Team Header v10 responsive hierarchy and compact mobile action contracts
grep -Fq 'RED TEAM ADMIN HEADER v10' assets/css/admin-design-system.css
grep -Fq 'grid-template-columns:auto minmax(0,1fr)!important' assets/css/admin-design-system.css
grep -Fq 'admin-header-context strong' assets/css/admin-design-system.css
grep -Fq 'max-width:380px' assets/css/admin-design-system.css
grep -Fq 'admin-shell-header.is-menu-open .admin-module-nav' assets/css/admin-design-system.css
echo "PASS: Admin Header v10 desktop hierarchy, mobile breadcrumb, compact actions and expandable navigation"

# Red Team Dashboard v11 — balanced header, compact mobile KPI cards and dock-safe spacing
grep -Fq 'RED TEAM DASHBOARD v11' assets/css/admin-dashboard.css
grep -Fq '@media(max-width:760px)' assets/css/admin-dashboard.css
grep -Fq 'grid-template-columns:repeat(2,minmax(0,1fr))!important' assets/css/admin-dashboard.css
grep -Fq 'padding-bottom:calc(126px + env(safe-area-inset-bottom))' assets/css/admin-dashboard.css
echo "PASS: Dashboard v11 compact KPI grid and dock-safe content spacing; shared header navigation is tested above"

# Premium green reference-aligned Admin Dashboard and branded header v12
grep -Fq 'RED TEAM PREMIUM GREEN DASHBOARD' assets/css/admin-dashboard.css
grep -Fq 'RED TEAM PREMIUM GREEN HEADER' assets/css/admin-design-system.css
grep -Fq 'admin-dashboard.css?v=20261214-dashboard15' admin/dashboard.php
grep -Fq 'admin-design-system.css?v=20261214-brand2' includes/admin_layout.php
grep -Fq 'linear-gradient(112deg,#006638 0%,#087844 52%,#075d38 100%)' assets/css/admin-design-system.css
grep -Fq 'linear-gradient(112deg,#e1ffe5 0%,#f5fff5 54%,#d9f8e2 100%)' assets/css/admin-dashboard.css
grep -Fq 'grid-template-columns:repeat(2,minmax(0,1fr))!important' assets/css/admin-dashboard.css
echo "PASS: Premium green header and dashboard reference-aligned desktop/mobile visual contracts"

# Accessibility: shared skip link must resolve to the dashboard's main landmark
grep -Fq 'href="#admin-main-content"' includes/admin_layout.php
grep -Fq '<main id="admin-main-content" class="wrap" tabindex="-1">' admin/dashboard.php
echo "PASS: dashboard skip navigation target and keyboard-focusable main landmark"

# Shared admin shell: every module page receives a valid skip-link main landmark
grep -Fq 'function initMainLandmark()' assets/js/admin-ui.js
grep -Fq "document.getElementById('admin-main-content')" assets/js/admin-ui.js
grep -Fq 'initMainLandmark();' assets/js/admin-ui.js
node --check assets/js/admin-ui.js
echo "PASS: shared skip-link target is created on all Admin module pages"


# Red Team Header v14: scalable vector controls and organization favicon
grep -Fq 'class="admin-header-icon"' includes/admin_layout.php
grep -Fq '<svg viewBox="0 0 24 24"' includes/admin_layout.php
grep -Fq '.admin-header-icon svg' assets/css/admin-design-system.css
grep -Fq 'width:20px!important;height:20px!important' assets/css/admin-design-system.css
grep -Fq 'min-height:42px!important' assets/css/admin-design-system.css
grep -Fq 'Link: </favicon.svg?v=20261214-brand2>' includes/admin_auth.php
grep -Fq 'rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"' index.php
grep -Fq 'rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"' admin/index.php
test -s favicon.svg
grep -Fq '<svg xmlns="http://www.w3.org/2000/svg"' favicon.svg
echo "PASS: Admin header vector icon sizing, touch targets and branded SVG favicon contracts"

for file in index.php contact.php donate.php join.php news.php page.php privacy.php terms.php 404.php; do
  grep -Fq 'rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"' "$file" || { echo "FAIL: public favicon missing: $file"; exit 1; }
done
echo "PASS: public favicon links cover every public HTML entry point"

# Red Team brand v2 — shared SVG identity, scalable type and cache-busted favicon.
test -s assets/images/foundation-mark.svg
test -s favicon.svg
grep -Fq 'assets/images/foundation-mark.svg?v=20261214-brand2' includes/admin_layout.php
grep -Fq 'assets/images/foundation-mark.svg?v=20261214-brand2' index.php
grep -Fq 'font-size:clamp(18px,1.55vw,22px)!important' assets/css/admin-header-refinement.css
grep -Fq 'font-size:clamp(21px,1.7vw,25px)' assets/css/style.css
grep -Fq 'favicon.svg?v=20261214-brand2' index.php
grep -Fq 'favicon.svg?v=20261214-brand2' admin/index.php
grep -Fq 'favicon.svg?v=20261214-brand2' admin/account.php
grep -Fq 'favicon.svg?v=20261214-brand2' news.php
grep -Fq 'favicon.svg?v=20261214-brand2' page.php
grep -Fq 'favicon.svg?v=20261214-brand2' contact.php
grep -Fq 'favicon.svg?v=20261214-brand2' join.php
grep -Fq 'favicon.svg?v=20261214-brand2' donate.php
grep -Fq 'rel="icon"; type="image/svg+xml"' includes/admin_auth.php
echo "PASS: unified foundation logo, responsive brand typography and platform-wide favicon contracts"

grep -Fq 'favicon.svg?v=20261214-brand2' 404.php
grep -Fq 'favicon.svg?v=20261214-brand2' privacy.php
grep -Fq 'favicon.svg?v=20261214-brand2' terms.php
echo "PASS: branded favicon is present on public legal and error pages"

# Dashboard must not override the shared Admin header; the shared shell owns all header styling.
! grep -Eq '\.dashboard-page(>header| \.admin-shell-header)' assets/css/admin-dashboard.css
grep -Fq 'admin-header-refinement.css?v=20261214-brand2' includes/admin_layout.php
echo "PASS: Dashboard reuses the exact shared Admin header without page-specific CSS overrides"

# Dashboard header parity: page-specific CSS must not override shared Notices/Admin shell typography.
! grep -Eq '\.dashboard-page \.(brand|sub|logout)([[:space:]>{.]|$)' assets/css/admin-dashboard.css
! grep -Eq 'body\.dashboard-page\{[^}]*font-family:' assets/css/admin-dashboard.css
grep -Fq '.dashboard-page main.wrap{' assets/css/admin-dashboard.css
grep -Fq 'font-family:"Hind Siliguri","Noto Sans Bengali",system-ui,sans-serif!important' assets/css/admin-dashboard.css
grep -Fq 'admin-dashboard.css?v=20261214-dashboard15' admin/dashboard.php
echo "PASS: Dashboard inherits the exact shared Admin header typography and cache-busted CSS"


# Red Team v15 — dashboard role, date and foundation identity share one compact row.
grep -Fq '<div class="hero-meta" aria-label="প্রশাসনিক পরিচিতি">' admin/dashboard.php
grep -Fq '<span class="dashboard-brand-chip">মা.সু- ২০১৫</span>' admin/dashboard.php
! grep -Fq '<div class="welcome-mark"' admin/dashboard.php
grep -Fq 'flex-wrap:nowrap!important' assets/css/admin-dashboard.css
grep -Fq 'overflow-x:auto!important' assets/css/admin-dashboard.css
grep -Fq 'font-size:clamp(9px,.78vw + 7px,12px)!important' assets/css/admin-dashboard.css
grep -Fq '@media(max-width:380px)' assets/css/admin-dashboard.css
echo "PASS: Dashboard role, date and foundation identity render as compact responsive single-line chips"


# Red Team v16 — exactly three visible fluid cards in one row.
grep -Fq '<span class="dashboard-brand-chip">মা.সু- ২০১৫</span>' admin/dashboard.php
! grep -Fq 'মা.সু · ২০১৫ থেকে' admin/dashboard.php
grep -Fq 'grid-template-columns:minmax(0,1.15fr) minmax(0,1.7fr) minmax(0,.85fr)!important' assets/css/admin-dashboard.css
grep -Fq 'font-size:clamp(7px,2.15vw,12px)!important' assets/css/admin-dashboard.css
grep -Fq 'overflow:visible!important' assets/css/admin-dashboard.css
echo "PASS: Three identity cards remain visible in one responsive row with fluid font sizing"

# Red Team v17 — force role, date and foundation chips onto one visible mobile row.
grep -Fq 'admin-dashboard.css?v=20261214-dashboard15' admin/dashboard.php
grep -Fq 'RED TEAM v17 — hard-lock all three identity chips to the same mobile row.' assets/css/admin-dashboard.css
grep -Fq 'grid-row:1!important' assets/css/admin-dashboard.css
grep -Fq 'font-size:clamp(6px,1.9vw,9px)!important' assets/css/admin-dashboard.css
grep -Fq 'font-size:clamp(5.5px,1.75vw,7px)!important' assets/css/admin-dashboard.css
echo "PASS: all three dashboard identity chips stay on one compact row at mobile widths"

# Backup Operations must appear exactly once in the shared navigation.
backup_nav_count=$(grep -Fc "['Backup ও Restore', 'backup-operations.php', 'backup.manage', 'backup-operations']" includes/admin_layout.php)
[[ "$backup_nav_count" -eq 1 ]] || { echo "FAIL: expected one Backup Operations navigation entry, found $backup_nav_count"; exit 1; }
echo "PASS: Backup Operations appears exactly once in shared navigation"
