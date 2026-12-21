#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
workflow="$root/.github/workflows/five-minute-uptime-monitor.yml"

fail() {
  echo "FAIL: $1" >&2
  exit 1
}

grep -Fq "cron: '*/5 * * * *'" "$workflow" || fail "Five-minute schedule is missing"
grep -Fq "workflow_dispatch:" "$workflow" || fail "Manual dispatch is missing"
grep -Fq "permissions:" "$workflow" || fail "Explicit workflow permissions are missing"
grep -Fq "contents: read" "$workflow" || fail "Workflow is not read-only"
grep -Fq "timeout-minutes: 2" "$workflow" || fail "Short job timeout is missing"
grep -Fq "https://madokmuktofoundation.com/" "$workflow" || fail "Expected public homepage target is missing"
grep -Fq -- "--connect-timeout 5 --max-time 15" "$workflow" || fail "Request timeouts are missing"
grep -Fq -- "--output /dev/null --write-out '%{http_code}'" "$workflow" || fail "Response body is not explicitly discarded"
grep -Fq '[[ "$status" != "200" ]]' "$workflow" || fail "Non-200 responses are not failed"
grep -Fq "cancel-in-progress: false" "$workflow" || fail "Monitor runs may cancel each other unexpectedly"

if grep -Eiq 'secrets\.|authorization:|token:|password|upload-artifact|database|deploy' "$workflow"; then
  fail "Uptime monitor unexpectedly references credentials, data, or deployment"
fi

echo "PASS: read-only five-minute uptime monitor contract"
