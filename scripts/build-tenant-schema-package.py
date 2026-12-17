#!/usr/bin/env python3
"""Build a tenant-only schema package from the existing Primary schema and migrations.

This is an offline source transformer. It never connects to a database and never
executes SQL. It excludes central authentication tables and rewrites actor FKs.
"""
import argparse
import hashlib
import json
import re
from pathlib import Path

CENTRAL_TABLES = {"admin_users", "admin_login_limits"}
TENANT_DATABASE_IDENTITY_DDL = """-- Must be seeded with the intended non-Primary tenant code before tenant-only operations.
CREATE TABLE IF NOT EXISTS tenant_database_identity (
    singleton_id TINYINT UNSIGNED NOT NULL,
    website_code VARCHAR(64) NOT NULL,
    environment ENUM('development','staging','production') NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (singleton_id),
    UNIQUE KEY uq_tenant_database_identity_code (website_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

ACTOR_REFERENCE_DDL = """-- Tenant-local actor attribution only; no credentials or permissions.
CREATE TABLE IF NOT EXISTS tenant_admin_actors (
    id BIGINT UNSIGNED NOT NULL,
    display_name VARCHAR(150) NOT NULL DEFAULT 'Unavailable Admin',
    status ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
    synced_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tenant_admin_actors_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

def split_sql(source):
    statements, buf = [], []
    quote = None
    line_comment = False
    block_comment = False
    i = 0
    while i < len(source):
        ch = source[i]
        nxt = source[i + 1] if i + 1 < len(source) else ""
        if line_comment:
            buf.append(ch)
            if ch == "\n":
                line_comment = False
            i += 1
            continue
        if block_comment:
            buf.append(ch)
            if ch == "*" and nxt == "/":
                buf.append(nxt)
                i += 2
                block_comment = False
            else:
                i += 1
            continue
        if quote:
            buf.append(ch)
            if ch == "\\" and quote != "`" and i + 1 < len(source):
                buf.append(source[i + 1])
                i += 2
                continue
            if ch == quote:
                if nxt == quote:
                    buf.append(nxt)
                    i += 2
                    continue
                quote = None
            i += 1
            continue
        if ch in ("'", '"', "`"):
            quote = ch
            buf.append(ch)
            i += 1
            continue
        if ch == "#" or (ch == "-" and nxt == "-" and (i + 2 == len(source) or source[i + 2].isspace())):
            line_comment = True
            buf.append(ch)
            i += 1
            continue
        if ch == "/" and nxt == "*":
            block_comment = True
            buf.extend([ch, nxt])
            i += 2
            continue
        if ch == ";":
            statement = "".join(buf).strip()
            if statement:
                statements.append(statement + ";")
            buf = []
        else:
            buf.append(ch)
        i += 1
    tail = "".join(buf).strip()
    if tail:
        statements.append(tail)
    return statements

def table_name(statement):
    # Strip leading SQL comments so table statements remain identifiable.
    clean = statement.lstrip()
    while True:
        if clean.startswith("--") or clean.startswith("#"):
            newline = clean.find("\n")
            clean = "" if newline < 0 else clean[newline + 1:].lstrip()
            continue
        if clean.startswith("/*"):
            end = clean.find("*/", 2)
            if end < 0:
                raise ValueError("Unterminated leading SQL comment.")
            clean = clean[end + 2:].lstrip()
            continue
        break
    match = re.match(
        r"\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`([^ `]+)`|([A-Za-z0-9_]+))",
        clean, re.I
    )
    if not match:
        return None
    return (match.group(1) or match.group(2)).lower()

def transform(statement):
    name = table_name(statement)
    if name in CENTRAL_TABLES:
        return None
    # A central authentication table must never be recreated or altered in a tenant.
    if re.search(r"\b(?:ALTER|DROP|TRUNCATE)\s+TABLE\s+`?admin_users`?\b", statement, re.I):
        raise ValueError("A source migration attempts to mutate central admin_users.")
    rewritten = re.sub(
        r"(REFERENCES\s+)`?admin_users`?\s*\(\s*`?id`?\s*\)",
        r"\1tenant_admin_actors(id)",
        statement,
        flags=re.I
    )
    if re.search(r"\bREFERENCES\s+`?admin_users`?\b", rewritten, re.I):
        raise ValueError("Unsupported admin_users FK syntax; refusing partial conversion.")
    if re.search(r"\b(?:CREATE|ALTER)\s+TABLE\s+`?admin_users`?\b", rewritten, re.I):
        raise ValueError("Central admin_users table leaked into tenant package.")
    return rewritten

def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--source-root", default=".")
    parser.add_argument("--output", required=True)
    args = parser.parse_args()
    root = Path(args.source_root).resolve()
    output = Path(args.output).resolve()
    schema = root / "database" / "schema.sql"
    if not schema.is_file():
        raise SystemExit("Missing database/schema.sql")

    sources = [schema]
    for path in sorted((root / "database" / "migrations").glob("[0-9][0-9][0-9]_*.sql")):
        number = int(path.name[:3])
        if 2 <= number <= 33:
            sources.append(path)

    output.mkdir(parents=True, exist_ok=True)
    combined = [TENANT_DATABASE_IDENTITY_DDL, ACTOR_REFERENCE_DDL]
    manifest = {"format_version": 1, "central_tables_excluded": sorted(CENTRAL_TABLES),
                "actor_reference_table": "tenant_admin_actors", "sources": [],
                "excluded_registry_migration": "034_website_registry.sql"}
    converted_fk_count = 0

    for source in sources:
        raw = source.read_text(encoding="utf-8")
        transformed = []
        for statement in split_sql(raw):
            result = transform(statement)
            if result is None:
                continue
            converted_fk_count += len(re.findall(r"REFERENCES\s+tenant_admin_actors\s*\(", result, re.I))
            transformed.append(result)
        rel = source.relative_to(root).as_posix()
        manifest["sources"].append({"path": rel, "sha256": hashlib.sha256(raw.encode("utf-8")).hexdigest(),
                                    "statements": len(transformed)})
        combined.append("-- Source: " + rel)
        combined.extend(transformed)

    if converted_fk_count < 35:
        raise SystemExit("Refusing incomplete actor-FK conversion: found only %d references" % converted_fk_count)
    package_sql = "\n\n".join(combined) + "\n"
    if re.search(r"REFERENCES\s+`?admin_users`?\s*\(", package_sql, re.I):
        raise SystemExit("Unconverted central actor FK remains.")
    manifest["actor_foreign_keys_rewritten"] = converted_fk_count
    manifest["central_auth_tables_excluded"] = True
    manifest["production_database_accessed"] = False
    manifest["sql_executed"] = False
    (output / "tenant-schema.sql").write_text(package_sql, encoding="utf-8")
    (output / "manifest.json").write_text(json.dumps(manifest, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print("PASS: generated offline tenant schema package")
    print("Sources: %d | actor FK references rewritten: %d" % (len(sources), converted_fk_count))
    print("Central auth tables excluded: %s" % ", ".join(sorted(CENTRAL_TABLES)))
    print("Output: %s" % output)

if __name__ == "__main__":
    main()
