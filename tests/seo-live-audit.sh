#!/usr/bin/env bash
set -euo pipefail

BASE_URL="https://madokmuktofoundation.com"
VERIFY_TOKEN="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

curl --fail --silent --show-error --location --max-time 30 --retry 3 --retry-all-errors --retry-delay 2 \
  "$BASE_URL/" -o "$TMP_DIR/home.html"
grep -Fq "name=\"google-site-verification\" content=\"$VERIFY_TOKEN\"" "$TMP_DIR/home.html"
grep -Fq 'rel="canonical"' "$TMP_DIR/home.html"
grep -Fq 'hreflang="bn-BD"' "$TMP_DIR/home.html"
grep -Fq 'hreflang="en"' "$TMP_DIR/home.html"
echo "PASS: live homepage verification, canonical and hreflang metadata"

curl --fail --silent --show-error --location --max-time 20 --retry 3 --retry-all-errors --retry-delay 2 \
  "$BASE_URL/robots.txt" -o "$TMP_DIR/robots.txt"
grep -Fq "Sitemap: $BASE_URL/sitemap.php" "$TMP_DIR/robots.txt"
grep -Fq 'Disallow: /admin/' "$TMP_DIR/robots.txt"
echo "PASS: live robots.txt rules and sitemap declaration"

curl --fail --silent --show-error --location --max-time 30 --retry 3 --retry-all-errors --retry-delay 2 \
  "$BASE_URL/sitemap.php" -o "$TMP_DIR/sitemap.xml"

python3 - "$TMP_DIR/sitemap.xml" "$TMP_DIR/sitemap-urls.txt" <<'PY'
import sys
import xml.etree.ElementTree as ET
from urllib.parse import urlparse

source, output = sys.argv[1:3]
root = ET.parse(source).getroot()
ns = {
    "sm": "http://www.sitemaps.org/schemas/sitemap/0.9",
    "xhtml": "http://www.w3.org/1999/xhtml",
}
if root.tag != "{%s}urlset" % ns["sm"]:
    raise SystemExit("FAIL: invalid sitemap root element")
entries = root.findall("sm:url", ns)
if not entries:
    raise SystemExit("FAIL: sitemap contains no URLs")
seen = set()
urls = []
for entry in entries:
    loc = entry.findtext("sm:loc", default="", namespaces=ns).strip()
    parsed = urlparse(loc)
    if parsed.scheme != "https" or parsed.netloc != "madokmuktofoundation.com":
        raise SystemExit("FAIL: unexpected sitemap URL: " + loc)
    if loc in seen:
        raise SystemExit("FAIL: duplicate sitemap URL: " + loc)
    seen.add(loc)
    urls.append(loc)
    alternates = entry.findall("xhtml:link", ns)
    if alternates:
        languages = {a.attrib.get("hreflang") for a in alternates}
        if not {"bn-BD", "en", "x-default"}.issubset(languages):
            raise SystemExit("FAIL: incomplete language alternates for " + loc)
with open(output, "w", encoding="utf-8") as handle:
    handle.write("\n".join(urls) + "\n")
print("PASS: sitemap XML parsed; %d unique HTTPS URLs checked" % len(urls))
PY

while IFS= read -r url; do
  [[ -n "$url" ]] || continue
  curl --fail --silent --show-error --location --max-time 30 --retry 2 --retry-all-errors --retry-delay 2 \
    "$url" -o /dev/null
  echo "PASS: sitemap URL responds: $url"
done < "$TMP_DIR/sitemap-urls.txt"

echo "SEO live audit completed. This checks technical availability only; it does not prove Google indexing, ranking or Search Console ownership verification."
