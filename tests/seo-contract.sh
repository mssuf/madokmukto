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

grep -Fq 'Sitemap: https://madokmuktofoundation.com/sitemap.php' robots.txt
grep -Fq 'Disallow: /admin/' robots.txt
grep -Fq 'header(\'Content-Type: application/xml; charset=UTF-8\')' sitemap.php
grep -Fq 'https://madokmuktofoundation.com' sitemap.php
grep -Fq 'rel="canonical"' index.php
grep -Fq '"@type":"NGO"' index.php

echo "SEO static contracts verified. This does not prove Google Search Console verification or indexing.";
