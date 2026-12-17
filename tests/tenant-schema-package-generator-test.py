#!/usr/bin/env python3
import json
import re
import subprocess
import sys
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory(prefix="tenant-schema-test-") as temp:
    out = Path(temp) / "package"
    run = subprocess.run(
        [sys.executable, str(root / "scripts/build-tenant-schema-package.py"),
         "--source-root", str(root), "--output", str(out)],
        stdout=subprocess.PIPE, stderr=subprocess.PIPE, universal_newlines=True
    )
    if run.returncode != 0:
        raise SystemExit("Generator failed: " + run.stderr + run.stdout)

    sql = (out / "tenant-schema.sql").read_text(encoding="utf-8")
    manifest = json.loads((out / "manifest.json").read_text(encoding="utf-8"))

    if re.search(r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?admin_users`?", sql, re.I):
        raise SystemExit("Central admin_users table leaked into tenant package.")
    if re.search(r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?admin_login_limits`?", sql, re.I):
        raise SystemExit("Central login-limit table leaked into tenant package.")
    if re.search(r"REFERENCES\s+`?admin_users`?\s*\(", sql, re.I):
        raise SystemExit("Unconverted central actor FK remains.")
    if "CREATE TABLE IF NOT EXISTS tenant_database_identity" not in sql:\n        raise SystemExit("Tenant identity marker table missing.")\n    if "CREATE TABLE IF NOT EXISTS tenant_admin_actors" not in sql:
        raise SystemExit("Tenant actor reference table missing.")
    if re.search(r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+`?websites`?", sql, re.I):
        raise SystemExit("Central website registry leaked into tenant schema.")
    if manifest["actor_foreign_keys_rewritten"] < 35:
        raise SystemExit("Expected at least 35 actor FK rewrites.")
    if any(source["path"].endswith("034_website_registry.sql") for source in manifest["sources"]):
        raise SystemExit("Central registry migration must not be part of tenant package.")

    print("PASS: central auth and registry tables excluded")
    print("PASS: %d central actor FK references rewritten" % manifest["actor_foreign_keys_rewritten"])
    print("PASS: %d schema/migration sources packaged" % len(manifest["sources"]))
