#!/usr/bin/env python3
"""Offline integrity and national-coverage validator for normalized locality JSONL.

Read-only: no network, database access, source mutation, or record-value output.
"""
import argparse
import collections
import hashlib
import json
import sys
from pathlib import Path

MAX_BYTES = 256 * 1024 * 1024
MAX_LINE_BYTES = 2 * 1024 * 1024
MAX_RECORDS = 1_000_000
ALLOWED_PARENTS = {
    "division": set(),
    "district": {"division"},
    "upazila": {"district"},
    "thana": {"district"},
    "metropolitan_thana": {"district"},
    "city-corporation": {"district"},
    "city_corporation": {"district"},
    "municipality": {"upazila", "district"},
    "paurashava": {"upazila", "district"},
    "union": {"upazila"},
    "ward": {"union", "municipality", "city-corporation", "city_corporation", "thana", "metropolitan_thana"},
    "mouza": {"union", "ward"},
    "mauza": {"union", "ward"},
    "village": {"union", "ward", "mouza", "mauza"},
    "mahalla": {"municipality", "city-corporation", "city_corporation", "thana", "metropolitan_thana", "ward", "mouza", "mauza"},
    "neighbourhood": {"municipality", "city-corporation", "city_corporation", "thana", "metropolitan_thana", "ward", "mouza", "mauza"},
}
DEFAULT_REQUIRED = ["division", "district", "upazila", "union", "ward", "village"]
KIND_ALIASES = {"zilla": "district"}
CODE_FIELDS = {"bbsCode": "BBS_CODE", "bbsGeocode": "BBS_GEOCODE", "nationalPortalBbsCode": "NATIONAL_PORTAL_BBS", "communitySeriesBbsCode": "BBS_COMMUNITY_SERIES", "bgispGeocode": "BGISP_GEOCODE", "bgispCode": "BGISP_CODE", "sourceCode": "SOURCE_NATIVE"}
PARENT_RELATION_KEYS = ("parentKey", "divisionKey", "districtKey", "zillaKey", "upazilaKey", "thanaKey", "metropolitanThanaKey", "cityCorporationKey", "municipalityKey", "paurashavaKey", "unionKey", "wardKey", "mouzaKey", "mauzaKey", "villageKey", "mahallaKey")


def digest(path):
    h = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()


def normalize_kind(value):
    return KIND_ALIASES.get(value, value)


def parent_key(record):
    relations = record.get("relations")
    if isinstance(relations, dict):
        for relation_name in ("parent", "localArea", "administrativeArea"):
            relation = relations.get(relation_name)
            if isinstance(relation, dict) and isinstance(relation.get("key"), str) and relation["key"].strip():
                return relation["key"].strip()
        for field in PARENT_RELATION_KEYS:
            value = relations.get(field)
            if isinstance(value, str) and value.strip():
                return value.strip()
            if isinstance(value, dict) and isinstance(value.get("key"), str) and value["key"].strip():
                return value["key"].strip()
    value = record.get("parentKey")
    return value.strip() if isinstance(value, str) else ""


def validate(path, required_types=None, source_terms_approved=False):
    if path.is_symlink() or not path.is_file():
        raise ValueError("Input must be a regular file, not a symlink")
    size = path.stat().st_size
    if size <= 0 or size > MAX_BYTES:
        raise ValueError("Input is empty or exceeds the 256 MiB safety limit")

    required = list(required_types or DEFAULT_REQUIRED)
    records = []
    keys = {}
    types = collections.Counter()
    quality_flags = collections.Counter()
    missing_bn = collections.Counter()
    missing_en = collections.Counter()
    missing_bbs_code = collections.Counter()
    missing_source_refs = 0
    malformed = 0
    missing_keys = 0
    duplicate_keys = 0
    invalid_types = 0
    duplicate_codes = collections.Counter()
    code_owners = {}
    duplicate_names = collections.Counter()
    name_owners = {}
    parent_errors = []
    provenance_errors = 0
    source_terms_unapproved = 0

    with path.open("rb") as handle:
        for line_number, raw in enumerate(handle, 1):
            if not raw.strip():
                continue
            if len(raw) > MAX_LINE_BYTES:
                malformed += 1
                continue
            try:
                record = json.loads(raw.decode("utf-8-sig"))
            except (UnicodeDecodeError, json.JSONDecodeError):
                malformed += 1
                continue
            if not isinstance(record, dict):
                malformed += 1
                continue
            if len(records) >= MAX_RECORDS:
                raise ValueError("Record count exceeds the 1,000,000 safety limit")

            raw_kind = record.get("kind") or record.get("entityType") or ""
            kind = normalize_kind(raw_kind)
            types[str(kind)] += 1
            if kind not in ALLOWED_PARENTS:
                invalid_types += 1
            key = record.get("key")
            if not isinstance(key, str) or not key.strip():
                missing_keys += 1
            elif key in keys:
                duplicate_keys += 1
            else:
                keys[key] = record

            name = record.get("name") if isinstance(record.get("name"), dict) else {}
            bn = name.get("bn") if isinstance(name.get("bn"), str) else ""
            en = name.get("en") if isinstance(name.get("en"), str) else ""
            if not bn.strip():
                missing_bn[str(kind)] += 1
            if not en.strip():
                missing_en[str(kind)] += 1

            has_bbs_code = False
            for code_field, code_system in CODE_FIELDS.items():
                code = record.get(code_field)
                if not isinstance(code, str) or not code.strip():
                    continue
                if code_system in {"BBS_CODE", "BBS_GEOCODE", "NATIONAL_PORTAL_BBS", "BBS_COMMUNITY_SERIES"}:
                    has_bbs_code = True
                code_key = (code_system, code.strip())
                if code_key in code_owners:
                    duplicate_codes[code_key] += 1
                else:
                    code_owners[code_key] = key
            if not has_bbs_code:
                missing_bbs_code[str(kind)] += 1

            refs = record.get("sourceRefs")
            if not isinstance(refs, list) or not refs:
                missing_source_refs += 1
            else:
                for ref in refs:
                    if not isinstance(ref, dict) or not all(
                        isinstance(ref.get(field), str) and ref[field].strip()
                        for field in ("publisher", "dataset", "license")
                    ):
                        provenance_errors += 1
                    elif ref["license"].strip().lower() in {"unknown", "review_required", "restricted", "internal_preview_only"}:
                        source_terms_unapproved += 1

            flags = record.get("qualityFlags")
            if isinstance(flags, list):
                for flag in flags:
                    if isinstance(flag, str) and flag.strip():
                        quality_flags[flag] += 1

            parent = parent_key(record)
            if kind == "division":
                if parent:
                    parent_errors.append((key, "root_has_parent"))
            elif not parent:
                parent_errors.append((key, "missing_parent"))
            normalized_name = " ".join((bn or en).split()).casefold()
            if normalized_name:
                name_key = (str(kind), parent, normalized_name)
                duplicate_names[name_key] += 1
            records.append({"key": key if isinstance(key, str) else "", "kind": str(kind), "parent": parent})

    # Resolve every immediate parent and enforce the documented type relation.
    for item in records:
        if not item["parent"]:
            continue
        parent = keys.get(item["parent"])
        if parent is None:
            parent_errors.append((item["key"], "unresolved_parent"))
            continue
        parent_kind = normalize_kind(parent.get("kind") or parent.get("entityType") or "")
        if parent_kind not in ALLOWED_PARENTS.get(item["kind"], set()):
            parent_errors.append((item["key"], "incompatible_parent_type"))

    # Detect parent cycles without recursion.
    for item in records:
        start = item["key"]
        if not start or start not in keys:
            continue
        seen = set()
        current = start
        for _ in range(64):
            if current in seen:
                parent_errors.append((start, "parent_cycle"))
                break
            seen.add(current)
            current_record = keys.get(current)
            if not current_record:
                break
            current = parent_key(current_record)
            if not current:
                break
        else:
            parent_errors.append((start, "parent_depth_over_64"))

    duplicate_name_groups = sum(1 for count in duplicate_names.values() if count > 1)
    missing_required = [kind for kind in required if types.get(kind, 0) == 0]
    integrity_errors = (
        malformed + missing_keys + duplicate_keys + invalid_types
        + len(parent_errors) + missing_source_refs + provenance_errors + len(duplicate_codes)
    )
    quality_warning_count = sum(quality_flags.values()) + sum(missing_bn.values()) + sum(missing_en.values()) + duplicate_name_groups
    promotion_ready = (
        integrity_errors == 0
        and quality_warning_count == 0
        and not missing_required
        and source_terms_approved
        and source_terms_unapproved == 0
    )
    return {
        "file_name": path.name,
        "file_size_bytes": size,
        "sha256": digest(path),
        "inspection_only": True,
        "database_access": False,
        "input_modified": False,
        "record_count": len(records),
        "type_counts": dict(sorted(types.items())),
        "required_types": required,
        "missing_required_types": missing_required,
        "missing_bengali_name_counts": dict(sorted(missing_bn.items())),
        "missing_english_name_counts": dict(sorted(missing_en.items())),
        "missing_bbs_code_counts": dict(sorted(missing_bbs_code.items())),
        "quality_flag_counts": dict(sorted(quality_flags.items())),
        "duplicate_bbs_code_groups": len(duplicate_codes),
        "duplicate_bbs_code_blocking_errors": len(duplicate_codes),
        "duplicate_name_parent_groups": duplicate_name_groups,
        "malformed_records": malformed,
        "missing_keys": missing_keys,
        "duplicate_keys": duplicate_keys,
        "unsupported_types": invalid_types,
        "parent_integrity_errors": len(parent_errors),
        "missing_source_refs": missing_source_refs,
        "invalid_source_ref_entries": provenance_errors,
        "source_terms_unapproved_references": source_terms_unapproved,
        "integrity_errors": integrity_errors,
        "quality_warning_count": quality_warning_count,
        "source_terms_approved": bool(source_terms_approved),
        "promotion_ready": promotion_ready,
        "promotion_blockers": (
            (["integrity_errors"] if integrity_errors else [])
            + (["quality_warnings"] if quality_warning_count else [])
            + (["missing_required_types"] if missing_required else [])
            + ([] if source_terms_approved and source_terms_unapproved == 0 else ["source_terms_not_approved"])
        ),
        "record_values_emitted": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--file", required=True, help="Normalized JSONL file outside the public document root")
    parser.add_argument("--required-types", default=",".join(DEFAULT_REQUIRED),
                        help="Comma-separated types required for the target public hierarchy")
    parser.add_argument("--source-terms-approved", action="store_true",
                        help="Record an operator's prior source-terms review; this does not approve a production import")
    args = parser.parse_args()
    try:
        required = [value.strip() for value in args.required_types.split(",") if value.strip()]
        report = validate(Path(args.file), required, args.source_terms_approved)
    except (OSError, ValueError) as exc:
        print(json.dumps({"ok": False, "error": str(exc)}, ensure_ascii=False), file=sys.stderr)
        return 2
    print(json.dumps({"ok": True, **report}, ensure_ascii=False, indent=2))
    return 0 if report["integrity_errors"] == 0 else 1


if __name__ == "__main__":
    raise SystemExit(main())
