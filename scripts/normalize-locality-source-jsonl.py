#!/usr/bin/env python3
"""Normalize a mixed source-registry JSONL stream into review-only locality entities.

This is an offline adapter: no network, database, migration, or canonical writes.
It deliberately excludes fact collections and unsupported special-area entities.
"""
import argparse
import collections
import hashlib
import json
import os
import sys
from pathlib import Path

MAX_BYTES = 256 * 1024 * 1024
MAX_LINE_BYTES = 2 * 1024 * 1024
MAX_RECORDS = 1_000_000
TYPE_MAP = {
    "division": "division",
    "zilla": "district",
    "district": "district",
    "upazila": "upazila",
    "union": "union",
    "metropolitan-thana": "metropolitan_thana",
    "metropolitan_thana": "metropolitan_thana",
    "village": "village",
}
PARENT_FIELDS = {
    "division": (),
    "district": ("divisionKey",),
    "upazila": ("zillaKey", "districtKey"),
    "union": ("upazilaKey",),
    "metropolitan_thana": ("zillaKey", "districtKey"),
    "village": ("wardKey", "mouzaKey", "mauzaKey", "unionKey"),
}
ALLOWED_PARENTS = {
    "division": set(),
    "district": {"division"},
    "upazila": {"district"},
    "union": {"upazila"},
    "metropolitan_thana": {"district"},
    "village": {"union", "ward", "mouza", "mauza"},
}
CODE_FIELDS = (
    "bbsCode", "bbsGeocode", "nationalPortalBbsCode",
    "communitySeriesBbsCode", "bgispGeocode", "bgispCode", "sourceCode",
)


def parent_key(record, kind):
    relations = record.get("relations")
    relations = relations if isinstance(relations, dict) else {}
    if kind == "division":
        return ""
    preferred = {
        "district": ("divisionKey",),
        "upazila": ("zillaKey", "districtKey"),
        "union": ("administrativeArea",),
        "metropolitan_thana": ("zillaKey", "districtKey"),
        "village": ("localArea",),
    }.get(kind, ())
    for field in preferred:
        value = relations.get(field)
        if isinstance(value, dict):
            value = value.get("key")
        if isinstance(value, str) and value.strip():
            return value.strip()
    for field in PARENT_FIELDS.get(kind, ()):
        for source in (relations, record):
            value = source.get(field)
            if isinstance(value, str) and value.strip():
                return value.strip()
    return ""


def normalize_refs(value, publisher, license_status):
    if not isinstance(value, list):
        return []
    refs = []
    for item in value:
        if isinstance(item, str) and item.strip():
            refs.append({
                "publisher": publisher,
                "dataset": item.strip(),
                "license": license_status,
            })
        elif isinstance(item, dict):
            ref = dict(item)
            ref.setdefault("publisher", publisher)
            ref.setdefault("dataset", str(ref.get("sourceId") or ref.get("ref") or "source-reference"))
            ref.setdefault("license", license_status)
            refs.append(ref)
    return refs


def normalize(input_path, output_path, publisher, version, license_status):
    if input_path.is_symlink() or not input_path.is_file():
        raise ValueError("Input must be a regular file, not a symlink")
    if input_path.stat().st_size <= 0 or input_path.stat().st_size > MAX_BYTES:
        raise ValueError("Input is empty or exceeds the 256 MiB safety limit")
    if output_path.exists() or output_path.is_symlink():
        raise ValueError("Output must not already exist")
    parent = output_path.parent.resolve()
    if not parent.is_dir():
        raise ValueError("Output parent directory must already exist")

    counts = collections.Counter()
    excluded = collections.Counter()
    missing_bn = collections.Counter()
    missing_codes = collections.Counter()
    missing_parents = collections.Counter()
    duplicate_keys = 0
    duplicate_codes = collections.Counter()
    code_owners = {}
    key_types = {}
    parent_links = []
    total_input = 0
    total_candidates = 0
    malformed = 0
    source_refs_missing = 0
    temp = output_path.with_name(output_path.name + ".partial")
    try:
        with input_path.open("rb") as source, temp.open("xb") as target:
            for line_number, raw in enumerate(source, 1):
                if not raw.strip():
                    continue
                if len(raw) > MAX_LINE_BYTES:
                    raise ValueError("Input line exceeds the 2 MiB safety limit")
                try:
                    record = json.loads(raw.decode("utf-8-sig"))
                except (UnicodeDecodeError, json.JSONDecodeError) as error:
                    malformed += 1
                    raise ValueError("Malformed JSONL at line " + str(line_number)) from error
                if not isinstance(record, dict):
                    raise ValueError("JSONL entries must be objects")
                total_input += 1
                if total_input > MAX_RECORDS:
                    raise ValueError("Input record count exceeds one million")

                raw_kind = record.get("kind") or record.get("entityType") or ""
                kind = TYPE_MAP.get(str(raw_kind).strip().lower())
                key = record.get("key")
                name = record.get("name") if isinstance(record.get("name"), dict) else {}
                if not kind or not isinstance(key, str) or not key.strip() or not (name.get("bn") or name.get("en")):
                    excluded[str(raw_kind or "non_entity")] += 1
                    continue

                candidate = dict(record)
                candidate["kind"] = kind
                candidate["name"] = {
                    "bn": name.get("bn") if isinstance(name.get("bn"), str) and name.get("bn").strip() else None,
                    "en": name.get("en") if isinstance(name.get("en"), str) and name.get("en").strip() else None,
                }
                candidate["sourceRefs"] = normalize_refs(record.get("sourceRefs"), publisher, license_status)
                if not candidate["sourceRefs"]:
                    source_refs_missing += 1
                candidate["datasetVersion"] = version
                candidate["sourceTermsStatus"] = license_status

                immediate_parent = parent_key(record, kind)
                if immediate_parent:
                    candidate["parentKey"] = immediate_parent
                    relations = candidate.get("relations")
                    relations = dict(relations) if isinstance(relations, dict) else {}
                    relations["parent"] = {"key": immediate_parent}
                    candidate["relations"] = relations

                flags = candidate.get("qualityFlags")
                flags = list(flags) if isinstance(flags, list) else []
                if not candidate["name"]["bn"]:
                    missing_bn[kind] += 1
                    flags.append("missing_bengali_name")
                if not any(candidate.get(field) for field in CODE_FIELDS):
                    missing_codes[kind] += 1
                    flags.append("missing_source_code")
                if not immediate_parent and kind != "division":
                    missing_parents[kind] += 1
                    flags.append("missing_immediate_parent")
                if license_status != "redistribution_approved":
                    flags.append("source_terms_review_required")
                candidate["qualityFlags"] = sorted(set(str(flag) for flag in flags if str(flag).strip()))

                if key in key_types:
                    duplicate_keys += 1
                else:
                    key_types[key] = kind
                parent_links.append((key, kind, immediate_parent))
                for field in CODE_FIELDS:
                    code = candidate.get(field)
                    if isinstance(code, str) and code.strip():
                        system = field.upper()
                        code_key = (system, code.strip())
                        if code_key in code_owners:
                            duplicate_codes[code_key] += 1
                        else:
                            code_owners[code_key] = key

                target.write((json.dumps(candidate, ensure_ascii=False, separators=(",", ":")) + "\n").encode("utf-8"))
                counts[kind] += 1
                total_candidates += 1
            target.flush()
            os.fsync(target.fileno())

        unresolved_parents = 0
        incompatible_parents = 0
        for key, kind, parent_key_value in parent_links:
            if not parent_key_value:
                continue
            parent_kind = key_types.get(parent_key_value)
            if parent_kind is None:
                unresolved_parents += 1
            elif parent_kind not in ALLOWED_PARENTS.get(kind, set()):
                incompatible_parents += 1
        if total_candidates == 0:
            raise ValueError("No supported locality entity records were found")
        os.replace(temp, output_path)
    except Exception:
        temp.unlink(missing_ok=True)
        raise

    return {
        "input_sha256": hashlib.sha256(input_path.read_bytes()).hexdigest(),
        "output_sha256": hashlib.sha256(output_path.read_bytes()).hexdigest(),
        "input_records": total_input,
        "candidate_records": total_candidates,
        "candidate_type_counts": dict(sorted(counts.items())),
        "excluded_record_counts": dict(sorted(excluded.items())),
        "missing_bengali_name_counts": dict(sorted(missing_bn.items())),
        "missing_source_code_counts": dict(sorted(missing_codes.items())),
        "missing_immediate_parent_counts": dict(sorted(missing_parents.items())),
        "duplicate_source_keys": duplicate_keys,
        "duplicate_source_code_groups": len(duplicate_codes),
        "unresolved_parent_count": unresolved_parents,
        "incompatible_parent_count": incompatible_parents,
        "missing_source_refs": source_refs_missing,
        "malformed_records": malformed,
        "source_terms_status": license_status,
        "promotion_ready": False,
        "database_access": False,
        "canonical_locality_writes": False,
        "production_import": False,
        "output_file": str(output_path),
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--file", required=True, type=Path, help="Mixed JSONL output from checksum-gated intake")
    parser.add_argument("--output", required=True, type=Path, help="New private normalized JSONL path")
    parser.add_argument("--publisher", default="Bangladesh Location Registry")
    parser.add_argument("--version", default="data-2026.08.04")
    parser.add_argument("--license-status", choices=("unknown", "review_required", "internal_preview_only", "redistribution_approved", "restricted"), default="review_required")
    args = parser.parse_args()
    try:
        report = normalize(args.file, args.output, args.publisher, args.version, args.license_status)
        print(json.dumps(report, ensure_ascii=False, indent=2))
        return 0
    except (OSError, ValueError) as error:
        print(json.dumps({"ok": False, "error": str(error), "database_access": False}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
