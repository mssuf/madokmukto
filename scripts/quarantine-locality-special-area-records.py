#!/usr/bin/env python3
"""Separate special-area child observations from canonical locality candidates.

Offline-only. Records whose immediate parent is an excluded cantonment or
forest-range entity are preserved in a review JSONL, not silently re-parented.
Conflicting source codes are reported with both owners and remain blocking.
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
SPECIAL_PARENT_PREFIXES = ("cantonment:", "forest-range:")
CODE_FIELDS = {
    "bbsCode": "BBS_CODE",
    "bbsGeocode": "BBS_GEOCODE",
    "nationalPortalBbsCode": "NATIONAL_PORTAL_BBS",
    "communitySeriesBbsCode": "BBS_COMMUNITY_SERIES",
    "bgispGeocode": "BGISP_GEOCODE",
    "bgispCode": "BGISP_CODE",
    "sourceCode": "SOURCE_NATIVE",
}


def digest(path):
    value = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            value.update(chunk)
    return value.hexdigest()


def read_records(path):
    if path.is_symlink() or not path.is_file():
        raise ValueError("Input must be a regular file, not a symlink")
    if path.stat().st_size <= 0 or path.stat().st_size > MAX_BYTES:
        raise ValueError("Input is empty or exceeds the 256 MiB limit")
    records = []
    seen = set()
    with path.open("rb") as handle:
        for line_number, raw in enumerate(handle, 1):
            if not raw.strip():
                continue
            if len(raw) > MAX_LINE_BYTES:
                raise ValueError("JSONL line exceeds the 2 MiB limit at line " + str(line_number))
            try:
                record = json.loads(raw.decode("utf-8-sig"))
            except (UnicodeDecodeError, json.JSONDecodeError) as error:
                raise ValueError("Malformed JSONL at line " + str(line_number)) from error
            if not isinstance(record, dict):
                raise ValueError("Every JSONL record must be an object")
            key = record.get("key")
            if not isinstance(key, str) or not key.strip() or key in seen:
                raise ValueError("Record keys must be non-empty and unique")
            seen.add(key)
            records.append(record)
            if len(records) > MAX_RECORDS:
                raise ValueError("Record count exceeds one million")
    return records


def write_jsonl(path, records):
    temporary = path.with_name(path.name + ".partial")
    try:
        with temporary.open("xb") as handle:
            for record in records:
                handle.write((json.dumps(record, ensure_ascii=False, separators=(",", ":")) + "\n").encode("utf-8"))
            handle.flush()
            os.fsync(handle.fileno())
        os.replace(temporary, path)
    except Exception:
        temporary.unlink(missing_ok=True)
        raise


def write_json(path, value):
    temporary = path.with_name(path.name + ".partial")
    try:
        with temporary.open("x", encoding="utf-8", newline="\n") as handle:
            json.dump(value, handle, ensure_ascii=False, indent=2, sort_keys=True)
            handle.write("\n")
            handle.flush()
            os.fsync(handle.fileno())
        os.replace(temporary, path)
    except Exception:
        temporary.unlink(missing_ok=True)
        raise


def partition(records):
    canonical = []
    special_review = []
    code_owners = collections.defaultdict(list)
    for record in records:
        parent = record.get("parentKey")
        if isinstance(parent, str) and parent.startswith(SPECIAL_PARENT_PREFIXES):
            special_review.append(record)
        else:
            canonical.append(record)
        for field, namespace in CODE_FIELDS.items():
            code = record.get(field)
            if isinstance(code, str) and code.strip():
                code_owners[(namespace, code.strip())].append(record)

    conflicts = []
    for (namespace, value), owners in sorted(code_owners.items()):
        if len(owners) < 2:
            continue
        conflicts.append({
            "issue": "duplicate_source_code",
            "namespace": namespace,
            "value": value,
            "record_keys": [item.get("key") for item in owners],
            "entity_kinds": [item.get("kind") for item in owners],
            "parent_keys": [item.get("parentKey") for item in owners],
            "names": [item.get("name") for item in owners],
            "resolution": "manual_authoritative_source_review_required",
            "blocking": True,
        })
    return canonical, special_review, conflicts


def run(input_path, canonical_path, special_path, conflicts_path, report_path):
    outputs = [canonical_path, special_path, conflicts_path, report_path]
    if len({str(path.resolve()) for path in outputs}) != len(outputs):
        raise ValueError("All output paths must be different")
    for path in outputs:
        if path.exists() or path.is_symlink():
            raise ValueError("Output must not already exist: " + path.name)
        if not path.parent.resolve().is_dir():
            raise ValueError("Output directory must already exist: " + str(path.parent))

    records = read_records(input_path)
    canonical, special_review, conflicts = partition(records)
    # Do not create a partial set of artifacts if any destination is unsafe.
    write_jsonl(canonical_path, canonical)
    write_jsonl(special_path, special_review)
    write_jsonl(conflicts_path, conflicts)
    report = {
        "input_file": input_path.name,
        "input_sha256": digest(input_path),
        "input_record_count": len(records),
        "canonical_candidate_count": len(canonical),
        "special_area_review_count": len(special_review),
        "duplicate_code_conflict_count": len(conflicts),
        "canonical_sha256": digest(canonical_path),
        "special_area_review_sha256": digest(special_path),
        "duplicate_code_review_sha256": digest(conflicts_path),
        "special_area_review_by_parent_kind": dict(sorted(collections.Counter(
            (item.get("parentKey", "").split(":", 1)[0]) for item in special_review
        ).items())),
        "conflict_namespaces": dict(sorted(collections.Counter(
            item["namespace"] for item in conflicts
        ).items())),
        "records_lost": 0,
        "records_reparented": 0,
        "source_values_modified": 0,
        "database_access": False,
        "canonical_database_writes": False,
        "production_import": False,
        "promotion_ready": False,
    }
    write_json(report_path, report)
    return report


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--input", required=True, type=Path)
    parser.add_argument("--canonical-output", required=True, type=Path)
    parser.add_argument("--special-review-output", required=True, type=Path)
    parser.add_argument("--code-conflicts-output", required=True, type=Path)
    parser.add_argument("--report-output", required=True, type=Path)
    args = parser.parse_args()
    try:
        result = run(args.input, args.canonical_output, args.special_review_output,
                     args.code_conflicts_output, args.report_output)
        print(json.dumps(result, ensure_ascii=False, indent=2))
        return 0
    except (OSError, ValueError) as error:
        print(json.dumps({"ok": False, "error": str(error), "database_access": False,
                          "production_import": False}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
