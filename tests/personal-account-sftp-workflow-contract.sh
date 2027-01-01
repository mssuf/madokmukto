#!/usr/bin/env bash
# Source-level safety contract for the guarded Personal Account SFTP workflow.
set -euo pipefail

workflow="${1:-.github/workflows/personal-account-sftp-deploy.yml}"
if [[ ! -f "$workflow" ]]; then
  echo "FAIL: workflow file not found: $workflow" >&2
  exit 1
fi

require() {
  local needle="$1"
  if ! grep -Fq -- "$needle" "$workflow"; then
    echo "FAIL: required workflow guard missing: $needle" >&2
    exit 1
  fi
}

reject() {
  local needle="$1"
  if grep -Fq -- "$needle" "$workflow"; then
    echo "FAIL: prohibited workflow setting found: $needle" >&2
    exit 1
  fi
}

require "workflow_dispatch:"
require "github.ref == 'refs/heads/feature/personal-account-isolation'"
require "inputs.confirm_backup_restore == 'yes'"
require "inputs.confirm_sftp_root == 'yes'"
require "inputs.backup_reference != ''"
require "permissions:"
require "contents: read"
require "-oStrictHostKeyChecking=yes"
require "Read back uploaded files and verify SHA-256 integrity"
require "sha256sum"
require 'if [ "$expected" != "$actual" ]; then'
require "No database migrations were run."
reject "-oStrictHostKeyChecking=no"
reject "contents: write"

echo "PASS: Personal Account SFTP workflow safety contract."
