#!/usr/bin/env bash
set -euo pipefail

BASE_URL="https://madokmuktofoundation.com"
VERIFY_TOKEN="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

fetch_http_200() {
  local url="$1"
  local output="$2"
  local label="$3"
  local headers="$TMP_DIR/response-headers.txt"
  local status=""
  local curl_exit=0
  local rate_limit_attempt=0
  local transient_attempt=0
  local retry_delay=3
  local rate_limit_delay
  local -a rate_limit_backoff=(10 20 30 40)

  while :; do
    : > "$headers"
    set +e
    status="$(curl --fail --silent --show-error --location --max-time 30 \
      --dump-header "$headers" --output "$output" --write-out '%{http_code}' \
      "$url" 2>"$TMP_DIR/curl-error")"
    curl_exit=$?
    set -e

    if [[ "$curl_exit" -eq 0 && "$status" == "200" ]]; then
      return 0
    fi

    # Respect rate limiting with a slower backoff instead of repeatedly
    # retrying HTTP 429 at a fixed three-second interval.
    if [[ "$status" == "429" && "$rate_limit_attempt" -lt "${#rate_limit_backoff[@]}" ]]; then
      rate_limit_delay="${rate_limit_backoff[$rate_limit_attempt]}"
      echo "WARN: $label was rate-limited (HTTP 429); retrying after ${rate_limit_delay}s."
      sleep "$rate_limit_delay"
      rate_limit_attempt=$((rate_limit_attempt + 1))
      continue
    fi

    # Retry transient transport failures and server errors with bounded
    # exponential backoff. Do not retry authentication/client errors.
    if { [[ "$curl_exit" -ne 0 && ( -z "$status" || "$status" == "000" ) ]] || [[ "$status" =~ ^5[0-9][0-9]$ ]]; } && [[ "$transient_attempt" -lt 4 ]]; then
      retry_delay=$((3 * (2 ** transient_attempt)))
      if [[ "$retry_delay" -gt 30 ]]; then retry_delay=30; fi
      echo "WARN: $label had a transient failure (curl exit: $curl_exit; HTTP: ${status:-unavailable}); retrying after ${retry_delay}s."
      sleep "$retry_delay"
      transient_attempt=$((transient_attempt + 1))
      continue
    fi

    echo "FAIL: $label failed (curl exit: $curl_exit; final HTTP status: ${status:-unavailable})"
    # Emit only allowlisted transport headers; never print bodies or raw curl diagnostics.
    grep -iE '^(HTTP/|server:|via:|cf-ray:|x-cache:|x-served-by:)' "$headers" | tail -12 || true
    return 1
  done
}

fetch_http_200 "$BASE_URL/" "$TMP_DIR/home.html" "homepage"
grep -Fq "name=\"google-site-verification\" content=\"$VERIFY_TOKEN\"" "$TMP_DIR/home.html"
grep -Fq 'rel="canonical"' "$TMP_DIR/home.html"
grep -Fq 'hreflang="bn-BD"' "$TMP_DIR/home.html"
grep -Fq 'hreflang="en"' "$TMP_DIR/home.html"
echo "PASS: live homepage verification, canonical and hreflang metadata"

python3 - "$TMP_DIR/home.html" <<'PY'
import json, sys
from html.parser import HTMLParser

class HeadAudit(HTMLParser):
    def __init__(self):
        super().__init__()
        self.viewport = []
        self.jsonld = []
        self.in_jsonld = False
        self.current = []
    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag.lower() == "meta" and attrs.get("name", "").lower() == "viewport":
            self.viewport.append(attrs.get("content", ""))
        if tag.lower() == "script" and attrs.get("type", "").lower() == "application/ld+json":
            self.in_jsonld = True
            self.current = []
    def handle_data(self, data):
        if self.in_jsonld:
            self.current.append(data)
    def handle_endtag(self, tag):
        if tag.lower() == "script" and self.in_jsonld:
            raw = "".join(self.current).strip()
            try:
                self.jsonld.append(json.loads(raw))
            except Exception as exc:
                raise SystemExit("FAIL: invalid homepage JSON-LD: " + str(exc))
            self.in_jsonld = False
            self.current = []

parser = HeadAudit()
with open(sys.argv[1], encoding="utf-8", errors="replace") as page:
    parser.feed(page.read())
if not parser.viewport or not any("width=device-width" in v for v in parser.viewport):
    raise SystemExit("FAIL: homepage viewport metadata missing")
if not parser.jsonld:
    raise SystemExit("FAIL: homepage JSON-LD missing")
types = set()
for item in parser.jsonld:
    if isinstance(item, dict):
        types.add(item.get("@type"))
if "NGO" not in types and "Organization" not in types:
    raise SystemExit("FAIL: homepage organization structured data missing")
print("PASS: mobile viewport and valid organization JSON-LD")
PY


fetch_http_200 "$BASE_URL/robots.txt" "$TMP_DIR/robots.txt" "robots.txt"
grep -Fq "Sitemap: $BASE_URL/sitemap.php" "$TMP_DIR/robots.txt"
if grep -Fq 'Disallow: /admin/' "$TMP_DIR/robots.txt"; then
  echo "FAIL: /admin/ must be crawlable so crawlers can read its noindex response header"
  exit 1
fi
set +e
admin_status="$(curl --silent --show-error --max-time 20 -D "$TMP_DIR/admin-headers.txt" \
  -o /dev/null --write-out '%{http_code}' "$BASE_URL/admin/members.php" 2>"$TMP_DIR/admin-curl-error")"
admin_curl_exit=$?
set -e
if [[ "$admin_curl_exit" -ne 0 || "$admin_status" != 3* ]]; then
  echo "FAIL: unauthenticated Admin route should complete and redirect to login (curl exit: $admin_curl_exit; HTTP: ${admin_status:-unavailable})"
  grep -iE '^(HTTP/|server:|via:|cf-ray:|x-cache:|x-served-by:)' "$TMP_DIR/admin-headers.txt" | tail -12 || true
  exit 1
fi
grep -Eiq '^X-Robots-Tag:[[:space:]]*noindex,[[:space:]]*nofollow,[[:space:]]*noarchive,[[:space:]]*nosnippet' "$TMP_DIR/admin-headers.txt" || {
  echo "FAIL: Admin response missing X-Robots-Tag noindex header"
  exit 1
}
echo "PASS: live robots rules, Admin login redirect, noindex response header and sitemap declaration"

fetch_http_200 "$BASE_URL/sitemap.php" "$TMP_DIR/sitemap.xml" "sitemap.php"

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
  page_file="$TMP_DIR/page-$(printf '%s' "$url" | sha256sum | cut -c1-16).html"
  # Avoid triggering host-side request throttling by fetching sitemap entries serially.
  sleep 12
  fetch_http_200 "$url" "$page_file" "sitemap URL $url"
  python3 - "$page_file" "$url" <<'PY'
import sys
from html.parser import HTMLParser
from html import unescape

class CanonicalParser(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.canonical = []
    def handle_starttag(self, tag, attrs):
        if tag.lower() != "link":
            return
        values = dict(attrs)
        if "canonical" in values.get("rel", "").lower().split():
            self.canonical.append(values.get("href", ""))

path, expected = sys.argv[1:3]
parser = CanonicalParser()
with open(path, encoding="utf-8", errors="replace") as page:
    parser.feed(page.read())
if len(parser.canonical) != 1:
    raise SystemExit("FAIL: expected exactly one canonical link for " + expected)
actual = unescape(parser.canonical[0]).strip()
if actual != expected:
    raise SystemExit("FAIL: canonical mismatch for %s (got %s)" % (expected, actual))
PY
  echo "PASS: sitemap URL returns HTTP 200 with matching canonical: $url"
done < "$TMP_DIR/sitemap-urls.txt"

echo "SEO live audit completed. This checks technical availability and canonical consistency only; it does not prove Google indexing, ranking or Search Console ownership verification."
