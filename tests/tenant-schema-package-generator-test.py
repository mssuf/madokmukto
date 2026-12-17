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

    for central_table in ("admin_users", "admin_login_limits"):
        pattern = r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+(?:\x60)?" + central_table + r"(?:\x60)?"
        if re.search(pattern, sql, re.I):
            raise SystemExit("Central authentication table leaked: " + central_table)

    if re.search(r"REFERENCES\s+(?:\x60)?admin_users(?:\x60)?\s*\(", sql, re.I):
        raise SystemExit("Unconverted central actor FK remains.")
    if "CREATE TABLE IF NOT EXISTS tenant_database_identity" not in sql:
        raise SystemExit("Tenant identity marker table missing.")
    if "CREATE TABLE IF NOT EXISTS tenant_admin_actors" not in sql:
        raise SystemExit("Tenant actor reference table missing.")

    for registry_table in ("websites", "website_domains", "website_admin_access",
                           "website_database_profiles", "website_deployments"):
        pattern = r"CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?\s+(?:\x60)?" + registry_table + r"(?:\x60)?"
        if re.search(pattern, sql, re.I):
            raise SystemExit("Central registry table leaked: " + registry_table)

    if manifest["actor_foreign_keys_rewritten"] < 35:
        raise SystemExit("Expected at least 35 actor FK rewrites.")
    if any(source["path"].endswith("034_website_registry.sql") for source in manifest["sources"]):
        raise SystemExit("Central registry migration must not be part of tenant package.")

    source_files = [root / "database" / "schema.sql"]
    source_files += [p for p in sorted((root / "database" / "migrations").glob("[0-9][0-9][0-9]_*.sql"))
                     if 2 <= int(p.name[:3]) <= 33]
    source_sql = "\n".join(p.read_text(encoding="utf-8") for p in source_files)
    ref_pattern = r"REFERENCES\s+(?:\x60)?([A-Za-z0-9_]+)(?:\x60)?\s*\("
    source_refs = [name.lower() for name in re.findall(ref_pattern, source_sql, re.I)
                   if name.lower() != "admin_users"]
    package_refs = [name.lower() for name in re.findall(ref_pattern, sql, re.I)
                    if name.lower() != "tenant_admin_actors"]
    if source_refs != package_refs:
        raise SystemExit("Tenant-internal FK relationships changed or were reordered.")

    print("PASS: central authentication and registry tables excluded")
    print("PASS: %d central actor FK references rewritten" % manifest["actor_foreign_keys_rewritten"])
    print("PASS: %d tenant-internal FK references preserved" % len(package_refs))
    print("PASS: %d schema/migration sources packaged" % len(manifest["sources"]))
