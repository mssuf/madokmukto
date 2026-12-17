#!/usr/bin/env python3
"""Fill missing Bangla locality names from a pinned, licensed reference gazetteer.

Offline-only and conservative: exact English name + complete ancestor path,
same entity kind, unique source and target match. Never overwrites an existing
Bangla name and never adds or deletes locality entities.
"""
import argparse
import collections
import csv
import hashlib
import json
import os
import re
import sys
import unicodedata
from pathlib import Path

MAX_BYTES = 256 * 1024 * 1024
MAX_SOURCE_BYTES = 32 * 1024 * 1024
MAX_RECORDS = 1_000_000
MAX_LINE_BYTES = 2 * 1024 * 1024
SOURCE_REPO = "oritromax/bangladesh-map"
SOURCE_URL = "https://github.com/oritromax/bangladesh-map"
SOURCE_KINDS = {"division", "district", "upazila", "city_corporation", "union", "paurashava", "ward"}


def digest(path):
    value = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            value.update(chunk)
    return value.hexdigest()


def normalize_name(value):
    if not isinstance(value, str):
        return ""
    normalized = unicodedata.normalize("NFKC", value).casefold()
    return "".join(character for character in normalized if character.isalnum())


def read_candidates(path):
    if path.is_symlink() or not path.is_file():
        raise ValueError("Candidate input must be a regular file, not a symlink")
    if path.stat().st_size <= 0 or path.stat().st_size > MAX_BYTES:
        raise ValueError("Candidate input is empty or exceeds the 256 MiB limit")
    records = []
    by_key = {}
    with path.open("rb") as handle:
        for line_number, raw in enumerate(handle, 1):
            if not raw.strip():
                continue
            if len(raw) > MAX_LINE_BYTES:
                raise ValueError("Candidate JSONL line exceeds the 2 MiB limit")
            try:
                record = json.loads(raw.decode("utf-8-sig"))
            except (UnicodeDecodeError, json.JSONDecodeError) as error:
                raise ValueError("Malformed candidate JSONL at line " + str(line_number)) from error
            if not isinstance(record, dict):
                raise ValueError("Candidate JSONL records must be objects")
            key = record.get("key")
            if not isinstance(key, str) or not key.strip() or key in by_key:
                raise ValueError("Candidate keys must be non-empty and unique")
            by_key[key] = record
            records.append(record)
            if len(records) > MAX_RECORDS:
                raise ValueError("Candidate record count exceeds one million")
    return records, by_key


def candidate_signature(record, by_key):
    name = record.get("name") if isinstance(record.get("name"), dict) else {}
    own_name = normalize_name(name.get("en"))
    kind = record.get("kind")
    if not own_name or kind not in SOURCE_KINDS:
        return None
    ancestors = []
    parent = record.get("parentKey")
    seen = {record.get("key")}
    while parent:
        if parent in seen:
            return None
        seen.add(parent)
        parent_record = by_key.get(parent)
        if not isinstance(parent_record, dict):
            return None
        parent_name = parent_record.get("name") if isinstance(parent_record.get("name"), dict) else {}
        normalized_parent = normalize_name(parent_name.get("en"))
        if not normalized_parent:
            return None
        ancestors.append(normalized_parent)
        parent = parent_record.get("parentKey")
    ancestors.reverse()
    return (kind, tuple(ancestors), own_name)


def read_reference(path):
    if path.is_symlink() or not path.is_file():
        raise ValueError("Reference gazetteer must be a regular file, not a symlink")
    if path.stat().st_size <= 0 or path.stat().st_size > MAX_SOURCE_BYTES:
        raise ValueError("Reference CSV is empty or exceeds the 32 MiB limit")
    with path.open("r", encoding="utf-8-sig", newline="") as handle:
        reader = csv.DictReader(handle)
        required = {"pcode", "kind", "name_en", "name_bn", "parent_pcode"}
        if not required.issubset(set(reader.fieldnames or [])):
            raise ValueError("Reference CSV is missing required gazetteer columns")
        rows = {}
        for row in reader:
            pcode = (row.get("pcode") or "").strip()
            if not pcode or pcode in rows:
                raise ValueError("Reference pcodes must be non-empty and unique")
            rows[pcode] = row
            if len(rows) > 100_000:
                raise ValueError("Reference gazetteer exceeds 100,000 rows")
    return rows


def reference_signature(row, by_pcode):
    kind = (row.get("kind") or "").strip()
    own_name = normalize_name(row.get("name_en"))
    if kind not in SOURCE_KINDS or not own_name:
        return None
    ancestors = []
    parent = (row.get("parent_pcode") or "").strip()
    seen = {row.get("pcode")}
    while parent:
        if parent in seen:
            return None
        seen.add(parent)
        parent_row = by_pcode.get(parent)
        if not parent_row:
            return None
        parent_name = normalize_name(parent_row.get("name_en"))
        if not parent_name:
            return None
        ancestors.append(parent_name)
        parent = (parent_row.get("parent_pcode") or "").strip()
    ancestors.reverse()
    return (kind, tuple(ancestors), own_name)


def enrich(candidate_path, reference_path, output_path, source_commit):
    if not re.fullmatch(r"[0-9a-f]{40}", source_commit):
        raise ValueError("Source commit must be a full 40-character lowercase SHA")
    if output_path.exists() or output_path.is_symlink():
        raise ValueError("Output must not already exist")
    if not output_path.parent.resolve().is_dir():
        raise ValueError("Output parent directory must already exist")

    candidates, by_key = read_candidates(candidate_path)
    references = read_reference(reference_path)
    source_index = collections.defaultdict(list)
    source_without_bn = collections.Counter()
    for row in references.values():
        signature = reference_signature(row, references)
        if not signature:
            continue
        bangla = (row.get("name_bn") or "").strip()
        if not bangla:
            source_without_bn[row.get("kind", "unknown")] += 1
            continue
        source_index[signature].append(row)

    candidate_index = collections.defaultdict(list)
    for record in candidates:
        signature = candidate_signature(record, by_key)
        if signature:
            candidate_index[signature].append(record)

    matched = collections.Counter()
    existing = collections.Counter()
    unmatched = collections.Counter()
    ambiguous = collections.Counter()
    used_pc = set()
    for record in candidates:
        name = record.get("name") if isinstance(record.get("name"), dict) else {}
        kind = record.get("kind", "unknown")
        if isinstance(name.get("bn"), str) and name["bn"].strip():
            existing[kind] += 1
            continue
        signature = candidate_signature(record, by_key)
        if not signature:
            unmatched[kind] += 1
            continue
        source_rows = source_index.get(signature, [])
        target_rows = candidate_index.get(signature, [])
        if len(source_rows) != 1 or len(target_rows) != 1:
            if len(source_rows) > 1 or len(target_rows) > 1:
                ambiguous[kind] += 1
            else:
                unmatched[kind] += 1
            continue
        source = source_rows[0]
        pcode = source["pcode"].strip()
        if pcode in used_pc:
            ambiguous[kind] += 1
            continue
        bangla = (source.get("name_bn") or "").strip()
        if not bangla:
            unmatched[kind] += 1
            continue
        name = dict(name)
        name["bn"] = bangla
        record["name"] = name
        refs = record.get("sourceRefs")
        refs = list(refs) if isinstance(refs, list) else []
        refs.extend([
            {
                "publisher": "Nuhil Mehdy (Bangla names, via Bangladesh Map)",
                "dataset": "nuhil/bangladesh-geocode; pinned Bangladesh Map commit " + source_commit,
                "license": "MIT",
            },
            {
                "publisher": "OCHA / HDX; source: Bangladesh Bureau of Statistics",
                "dataset": "Bangladesh COD-AB v03; pcode crosswalk via Bangladesh Map",
                "license": "CC BY-IGO",
            },
        ])
        record["sourceRefs"] = refs
        codes = record.get("externalCodes")
        codes = list(codes) if isinstance(codes, list) else []
        codes.append({"namespace": "OCHA_BBS_PCODE", "value": pcode})
        record["externalCodes"] = codes
        flags = record.get("qualityFlags")
        if isinstance(flags, list):
            record["qualityFlags"] = [flag for flag in flags if flag != "missing_bengali_name"]
        used_pc.add(pcode)
        matched[kind] += 1

    temporary = output_path.with_name(output_path.name + ".partial")
    try:
        with temporary.open("xb") as handle:
            for record in candidates:
                handle.write((json.dumps(record, ensure_ascii=False, separators=(",", ":")) + "\n").encode("utf-8"))
            handle.flush()
            os.fsync(handle.fileno())
        os.replace(temporary, output_path)
    except Exception:
        temporary.unlink(missing_ok=True)
        raise

    return {
        "candidate_sha256": digest(candidate_path),
        "reference_csv_sha256": digest(reference_path),
        "output_sha256": digest(output_path),
        "source_repository": SOURCE_REPO,
        "source_commit": source_commit,
        "source_url": SOURCE_URL,
        "source_attribution": [
            "Bangla names: nuhil/bangladesh-geocode, MIT; distributed through Bangladesh Map.",
            "Administrative pcodes and hierarchy: BBS source via OCHA/HDX COD-AB v03, CC BY-IGO.",
        ],
        "candidate_records": len(candidates),
        "reference_records": len(references),
        "matched_bengali_names_by_kind": dict(sorted(matched.items())),
        "already_had_bengali_name_by_kind": dict(sorted(existing.items())),
        "unmatched_candidates_by_kind": dict(sorted(unmatched.items())),
        "ambiguous_candidates_by_kind": dict(sorted(ambiguous.items())),
        "reference_missing_bengali_name_by_kind": dict(sorted(source_without_bn.items())),
        "records_added": 0,
        "records_deleted": 0,
        "existing_bengali_names_overwritten": 0,
        "database_access": False,
        "production_import": False,
        "promotion_ready": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--candidates", required=True, type=Path)
    parser.add_argument("--reference-csv", required=True, type=Path)
    parser.add_argument("--output", required=True, type=Path)
    parser.add_argument("--source-commit", required=True)
    args = parser.parse_args()
    try:
        print(json.dumps(enrich(args.candidates, args.reference_csv, args.output, args.source_commit), ensure_ascii=False, indent=2))
        return 0
    except (OSError, ValueError) as error:
        print(json.dumps({"ok": False, "error": str(error), "database_access": False, "production_import": False}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
