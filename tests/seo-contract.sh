#!/usr/bin/env bash
set -euo pipefail

verification='google-site-verification'
verification_value='rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E'

for file in index.php news.php page.php contact.php join.php donate.php privacy.php terms.php; do
  test -f "$file" || { echo "FAIL: missing public page $file"; exit 1; }
  grep -Fq "$verification" "$file" || { echo "FAIL: Google verification meta missing in $file"; exit 1; }
  grep -Fq "$verification_value" "$file" || { echo "FAIL: wrong Google verification token in $file"; exit 1; }
  echo "PASS: Google verification token in $file"
done

for file in contact.php join.php donate.php privacy.php terms.php; do
  grep -Fq '<meta name="description"' "$file" || { echo "FAIL: missing unique meta description in $file"; exit 1; }
  grep -Fq '<link rel="canonical"' "$file" || { echo "FAIL: missing canonical URL in $file"; exit 1; }
done
grep -Fq '<meta name="description"' index.php
grep -Fq '<meta name="description"' news.php
grep -Fq '<meta name="description"' page.php


grep -Fq 'Sitemap: https://madokmuktofoundation.com/sitemap.php' robots.txt
if grep -Fq 'Disallow: /admin/' robots.txt; then
  echo 'FAIL: Admin must be crawlable so search engines can read its X-Robots-Tag noindex header'
  exit 1
fi
grep -Fq "header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet')" includes/admin_auth.php || { echo 'FAIL: shared Admin noindex header missing'; exit 1; }
grep -Fq "header('Cache-Control: private, no-store, max-age=0')" includes/admin_auth.php || { echo 'FAIL: shared Admin no-store header missing'; exit 1; }
grep -Fq "header('Content-Type: application/xml; charset=UTF-8')" sitemap.php
grep -Fq "http_response_code(503)" sitemap.php || { echo "FAIL: sitemap must fail closed when its database query fails"; exit 1; }
grep -Fq "header('Retry-After: 300')" sitemap.php || { echo "FAIL: sitemap database outage must advertise retry guidance"; exit 1; }
grep -Fq 'https://madokmuktofoundation.com' sitemap.php
grep -Fq 'rel="canonical"' index.php
grep -Fq "'@type' => 'NGO'" index.php
grep -Fq 'hreflang="bn-BD"' index.php
grep -Fq 'hreflang="en"' news.php
grep -Fq "header('Location: /#news',true,301)" news.php || { echo "FAIL: bare news.php must redirect to the homepage news section"; exit 1; }
grep -Fq 'hreflang="en"' page.php
grep -Fq "'@type'=>'NewsArticle'" news.php
grep -Fq "'@type'=>'WebPage'" page.php
grep -Fq 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' sitemap.php
grep -Fq "published_at IS NOT NULL AND published_at <= NOW()" sitemap.php

echo "SEO static contracts verified. This does not prove Google Search Console verification or indexing.";

# Admin-managed homepage SEO fields must remain allowlisted and escaped.
grep -Fq "website.seo.manage" admin/seo-settings.php
grep -Fq "admin_verify_csrf()" admin/seo-settings.php
grep -Fq "admin_audit_required(\$pdo" admin/seo-settings.php
grep -Fq "ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)" admin/seo-settings.php
grep -Fq "seo_title_bn" includes/site_settings.php
grep -Fq "seo_title_en" includes/site_settings.php
grep -Fq "seo_description_bn" includes/site_settings.php
grep -Fq "seo_description_en" includes/site_settings.php
grep -Fq "seo_title_bn" index.php
grep -Fq "seo_description_bn" index.php
grep -Fq "website.seo.manage" includes/admin_auth.php
grep -Fq "'seo-settings.php'" includes/admin_layout.php
grep -Fq "admin-seo-settings.css" admin/seo-settings.php
grep -Fq "@media(max-width:640px)" assets/css/admin-seo-settings.css
echo "PASS: bilingual homepage SEO settings, safe allowlist, RBAC, CSRF, audit and responsive UI contracts"

# Live SEO audit must preserve curl transfer status and report only safe headers.
grep -Fq 'fetch_http_200()' tests/seo-live-audit.sh
grep -Fq 'curl_exit=$?' tests/seo-live-audit.sh
grep -Fq 'curl exit: $curl_exit' tests/seo-live-audit.sh
grep -Fq 'rate_limit_backoff=(10 20 30 40)' tests/seo-live-audit.sh
grep -Fq 'status" == "429"' tests/seo-live-audit.sh
grep -Fq 'status" == "429" && "$rate_limit_attempt"' tests/seo-live-audit.sh
! grep -Fq 'status" == "429" && "$attempt"' tests/seo-live-audit.sh
grep -Fq 'status" == "000"' tests/seo-live-audit.sh
grep -Fq 'rate_limit_attempt=0' tests/seo-live-audit.sh
grep -Fq 'transient_attempt=0' tests/seo-live-audit.sh
grep -Fq 'rate_limit_backoff[$rate_limit_attempt]' tests/seo-live-audit.sh
grep -Fq '3 * (2 ** transient_attempt)' tests/seo-live-audit.sh
grep -Fq 'retry_delay=$((3 * (2 ** transient_attempt)))' tests/seo-live-audit.sh
! grep -Fq -- '--retry-delay 3' tests/seo-live-audit.sh
grep -Fq 'response-headers.txt' tests/seo-live-audit.sh

bash -n tests/seo-live-audit.sh
echo "PASS: live SEO audit Bash syntax"
