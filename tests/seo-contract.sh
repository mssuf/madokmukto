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
grep -Fq 'Disallow: /admin/' robots.txt
grep -Fq "header('Content-Type: application/xml; charset=UTF-8')" sitemap.php
grep -Fq "http_response_code(503)" sitemap.php || { echo "FAIL: sitemap must fail closed when its database query fails"; exit 1; }
grep -Fq "header('Retry-After: 300')" sitemap.php || { echo "FAIL: sitemap database outage must advertise retry guidance"; exit 1; }
grep -Fq 'https://madokmuktofoundation.com' sitemap.php
grep -Fq 'rel="canonical"' index.php
grep -Fq '"@type":"NGO"' index.php
grep -Fq 'hreflang="bn-BD"' index.php
grep -Fq 'hreflang="en"' news.php
grep -Fq "header('Location: /#news',true,301)" news.php || { echo "FAIL: bare news.php must redirect to the homepage news section"; exit 1; }
grep -Fq 'hreflang="en"' page.php
grep -Fq "'@type'=>'NewsArticle'" news.php
grep -Fq "'@type'=>'WebPage'" page.php
grep -Fq 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' sitemap.php
grep -Fq "published_at IS NOT NULL AND published_at <= NOW()" sitemap.php

echo "SEO static contracts verified. This does not prove Google Search Console verification or indexing.";
