#!/usr/bin/env bash
set -euo pipefail
grep -Fq 'hero-secondary-actions' index.php
grep -Fq 'href="join.php"' index.php
grep -Fq 'href="contact.php"' index.php
grep -Fq 'aria-hidden="true"' index.php
grep -Fq 'hero-secondary-actions' assets/css/style.css
grep -Fq 'Skip to content' index.php
grep -Fq 'aria-expanded="false"' index.php
grep -Fq "Cache-Control: no-store, no-cache, must-revalidate, max-age=0" index.php
grep -Fq "Pragma: no-cache" index.php
grep -Fq '<FilesMatch "(?i)[.](md|yml|yaml)$">' .htaccess
grep -Fq '<FilesMatch "^(CODEOWNERS|htaccess-fixed[.]txt)$">' .htaccess
echo "PASS: homepage participation CTAs, decorative semantics and accessibility contracts"

grep -Fq 'mobile-homepage-refinement.css?v=20261218-mobile1' index.php
grep -Fq '.contact.section' assets/css/mobile-homepage-refinement.css
grep -Fq '.mf-facebook-section' assets/css/mobile-homepage-refinement.css
grep -Fq '@media (max-width: 380px)' assets/css/mobile-homepage-refinement.css
echo "PASS: mobile contact/Facebook spacing and narrow-screen layout contracts"
