#!/usr/bin/env bash
set -euo pipefail

workflow=".github/workflows/hostnin-auto-pull.yml"
homepage="index.php"
founder="founder/founder.php"
facebook="includes/facebook-page-embed.php"
htaccess=".htaccess"

for file in "$workflow" "$homepage" "$founder" "$facebook" "$htaccess"; do
  if [[ ! -f "$file" ]]; then
    echo "FAIL: required deployment smoke contract file is missing: $file" >&2
    exit 1
  fi
done

grep -Fq "DirectoryIndex index.php" "$htaccess"
grep -Fq '<footer class="site-footer">' "$homepage"
grep -Fq '<footer class="site-footer">' "$founder"
grep -Fq "madokmukto_render_facebook_page_embed" "$homepage"
grep -Fq "madokmukto_render_facebook_page_embed" "$founder"
grep -Fq '<section class="mf-facebook-section"' "$facebook"
grep -Fq 'target="_blank" rel="noopener noreferrer"' "$facebook"

# The live smoke test must check the current iframe-free link, not the retired Page Plugin URL.
grep -Fq "'mf-facebook-page-info'" "$workflow"
grep -Fq "'href=\"https://www.facebook.com/masufoundation\"'" "$workflow"
grep -Fq "if grep -Fq 'plugins/page.php' /tmp/homepage-response.html" "$workflow"
grep -Fq "if grep -Fq 'plugins/page.php' /tmp/founder-response.html" "$workflow"

# The deploy gate must use the supervised FTPS SHA-256 read-back before live HTTP checks.
supervisor="scripts/ftps-supervisor/supervisor.py"
for file in "$supervisor" "tests/ftps/test_supervisor.py"; do
  if [[ ! -f "$file" ]]; then
    echo "FAIL: required FTPS supervisor file is missing: $file" >&2
    exit 1
  fi
done
grep -Fq 'Verify uploaded entrypoint files with supervised FTPS read-back' "$workflow"
grep -Fq 'supervisor.py verify --files index.php .htaccess includes/facebook-page-embed.php' "$workflow"
grep -Fq 'ftp.retrbinary("RETR " + path, digest.update)' "$supervisor"
grep -Fq 'hashlib.sha256()' "$supervisor"
grep -Fq 'actual != expected' "$supervisor"
grep -Fq 'FTP_TLS(context=context, timeout=30)' "$supervisor"
grep -Fq 'ftp.prot_p()' "$supervisor"
grep -Fq 'context = ssl.create_default_context()' "$supervisor"
# Invalidate stale PHP bytecode for the deployed entrypoint before live smoke checks.
grep -Fq 'opcache_invalidate($target, true)' "$workflow"
grep -Fq "opcache_reset()" "$workflow"
grep -Fq "extension_loaded('Zend OPcache')" "$workflow"
grep -Fq "ini_get('opcache.enable') === '0'" "$workflow"
grep -Fq "\$state = 'UNKNOWN'" "$workflow"
grep -Fq "OPCACHE=DISABLED" "$workflow"
grep -Fq 'clearstatcache(true, $target)' "$workflow"

echo "PASS: production footer, iframe-free Facebook link and FTP read-back smoke contracts."
