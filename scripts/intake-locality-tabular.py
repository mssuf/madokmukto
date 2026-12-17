#!/usr/bin/env python3
"""Convert an explicitly mapped CSV/XLSX locality sheet into review-only JSONL.

No column guessing, network, database access, migration, or Production writes.
The caller must provide exact source metadata and a header-to-field mapping.
"""
import argparse
import csv
import datetime
import hashlib
import json
import re
import sys
from pathlib import Path

MAX_BYTES = 64 * 1024 * 1024
MAX_ROWS = 250_000
ALLOWED_KINDS = {
    "division", "district", "upazila", "metropolitan_thana",
    "city_corporation", "municipality", "paurashava", "union",
    "ward", "mouza", "mauza", "village", "mahalla",
}
CODE_FIELDS = {"bbsCode", "bbsGeocode", "bgispCode", "bgispGeocode", "sourceCode"}
TARGETS = {"kind", "key", "name.en", "name.bn", "parentKey", *CODE_FIELDS}


def sha256(path):
    digest = hashlib.sha256()
    with path.open("rb") as handle:
        for chunk in iter(lambda: handle.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def load_mapping(path):
    if path.is_symlink() or not path.is_file() or path.stat().st_size > 64 * 1024:
        raise ValueError("Mapping must be a regular JSON file under 64 KiB")
    mapping = json.loads(path.read_text(encoding="utf-8-sig"))
    if not isinstance(mapping, dict) or not {"kind", "key", "name.en"}.issubset(mapping):
        raise ValueError("Mapping must explicitly define kind, key and name.en")
    if set(mapping) - TARGETS:
        raise ValueError("Mapping contains unsupported target fields")
    headers = list(mapping.values())
    if any(not isinstance(value, str) or not value.strip() for value in headers):
        raise ValueError("Every mapped source column must be a non-empty exact header name")
    if len(headers) != len(set(headers)):
        raise ValueError("One source column cannot map to multiple target fields")
    return mapping


def validate_mapped_headers(headers, mapping):
    missing = sorted(set(mapping.values()) - set(headers))
    if missing:
        raise ValueError("One or more explicitly mapped headers are absent from the source")


def rows_from_csv(path, mapping):
    with path.open("r", encoding="utf-8-sig", newline="") as handle:
        reader = csv.DictReader(handle)
        if not reader.fieldnames or len(reader.fieldnames) != len(set(reader.fieldnames)):
            raise ValueError("CSV must have a unique header row")
        validate_mapped_headers(reader.fieldnames, mapping)
        for row in reader:
            yield row, reader.fieldnames


def rows_from_xlsx(path, sheet, mapping):
    try:
        from openpyxl import load_workbook
    except ImportError as error:
        raise ValueError("XLSX support requires openpyxl==3.1.5") from error
    workbook = load_workbook(path, read_only=True, data_only=False, keep_links=False)
    try:
        if sheet not in workbook.sheetnames:
            raise ValueError("Requested worksheet name does not exist")
        worksheet = workbook[sheet]
        iterator = worksheet.iter_rows(values_only=False)
        header_cells = next(iterator, None)
        if not header_cells:
            raise ValueError("Worksheet is empty")
        headers = [str(cell.value).strip() if cell.value is not None else "" for cell in header_cells]
        if not any(headers) or len(headers) != len(set(headers)):
            raise ValueError("Worksheet must have a unique, non-empty header row")
        validate_mapped_headers(headers, mapping)
        for cells in iterator:
            row = {}
            for index, cell in enumerate(cells):
                if cell.data_type == "f":
                    raise ValueError("Formula cells are not accepted; provide source values")
                if index < len(headers) and headers[index]:
                    value = cell.value
                    if isinstance(value, (datetime.date, datetime.datetime)):
                        value = value.isoformat()
                    row[headers[index]] = "" if value is None else str(value).strip()
            yield row, headers
    finally:
        workbook.close()


def convert(input_path, output_path, mapping_path, publisher, dataset, version,
            source_url, retrieved_on, license_status, sheet=None):
    if input_path.is_symlink() or not input_path.is_file():
        raise ValueError("Input must be a regular file, not a symlink")
    if input_path.stat().st_size <= 0 or input_path.stat().st_size > MAX_BYTES:
        raise ValueError("Input must be between 1 byte and 64 MiB")
    if input_path.suffix.lower() not in {".csv", ".xlsx"}:
        raise ValueError("Only .csv and .xlsx are supported; macro-enabled workbooks are rejected")
    if input_path.suffix.lower() == ".xlsx" and not sheet:
        raise ValueError("XLSX requires an exact --sheet name")
    if input_path.suffix.lower() == ".csv" and sheet:
        raise ValueError("--sheet is only valid for XLSX")
    if output_path.exists() or output_path.is_symlink() or not output_path.parent.resolve().is_dir():
        raise ValueError("Output must be a new file in an existing directory")
    if output_path.resolve() == input_path.resolve() or output_path.resolve() == mapping_path.resolve():
        raise ValueError("Output must not overwrite input or mapping")
    if not re.fullmatch(r"\d{4}-\d{2}-\d{2}", retrieved_on):
        raise ValueError("Retrieved date must use YYYY-MM-DD")
    datetime.date.fromisoformat(retrieved_on)
    if not source_url.startswith("https://") or len(source_url) > 2048:
        raise ValueError("Source URL must be an exact HTTPS URL")
    if license_status not in {"unknown", "review_required", "internal_preview_only", "redistribution_approved", "restricted"}:
        raise ValueError("Unsupported source terms status")

    if not all(value.strip() for value in (publisher, dataset, version)):
        raise ValueError("Publisher, dataset and version must be non-empty")
    if len(publisher) > 200 or len(dataset) > 200 or len(version) > 100:
        raise ValueError("Publisher, dataset or version exceeds its length limit")
    mapping = load_mapping(mapping_path)
    iterator = rows_from_csv(input_path, mapping) if input_path.suffix.lower() == ".csv" else rows_from_xlsx(input_path, sheet, mapping)
    temporary = output_path.with_name(output_path.name + ".partial")
    seen = set()
    counts = {}
    missing_bn = 0
    missing_parent = 0
    record_count = 0
    try:
        with temporary.open("x", encoding="utf-8", newline="\n") as target:
            for row, headers in iterator:
                if not any(str(value or "").strip() for value in row.values()):
                    continue
                record_count += 1
                if record_count > MAX_ROWS:
                    raise ValueError("Row count exceeds 250,000")
                get = lambda field: str(row.get(mapping.get(field, ""), "") or "").strip()
                kind, key, english = get("kind"), get("key"), get("name.en")
                if kind not in ALLOWED_KINDS or not key or not english:
                    raise ValueError("Each row needs an allowed exact kind, unique key and English name")
                if key in seen:
                    raise ValueError("Duplicate locality key found; no output promoted")
                seen.add(key)
                bn = get("name.bn") or None
                parent = get("parentKey")
                if kind != "division" and not parent:
                    missing_parent += 1
                if not bn:
                    missing_bn += 1
                record = {
                    "key": key,
                    "kind": kind,
                    "name": {"bn": bn, "en": english},
                    "parentKey": parent,
                    "relations": {"parent": {"key": parent}} if parent else {},
                    "sourceRefs": [{
                        "publisher": publisher,
                        "dataset": dataset,
                        "version": version,
                        "url": source_url,
                        "retrievedOn": retrieved_on,
                        "license": license_status,
                    }],
                    "datasetVersion": version,
                    "sourceTermsStatus": license_status,
                    "qualityFlags": sorted((["missing_bengali_name"] if not bn else []) +
                                           (["missing_immediate_parent"] if kind != "division" and not parent else []) +
                                           (["source_terms_review_required"] if license_status != "redistribution_approved" else [])),
                }
                for field in CODE_FIELDS:
                    value = get(field)
                    if value:
                        record[field] = value
                counts[kind] = counts.get(kind, 0) + 1
                target.write(json.dumps(record, ensure_ascii=False, separators=(",", ":")) + "\n")
            target.flush()
        if record_count == 0:
            raise ValueError("No data rows found")
        temporary.replace(output_path)
    except Exception:
        temporary.unlink(missing_ok=True)
        raise
    return {
        "input_file": input_path.name,
        "input_sha256": sha256(input_path),
        "mapping_sha256": sha256(mapping_path),
        "output_sha256": sha256(output_path),
        "record_count": record_count,
        "type_counts": dict(sorted(counts.items())),
        "missing_bengali_name_count": missing_bn,
        "missing_parent_count": missing_parent,
        "source_publisher": publisher,
        "source_dataset": dataset,
        "source_version": version,
        "source_url": source_url,
        "retrieved_on": retrieved_on,
        "source_terms_status": license_status,
        "database_access": False,
        "migration": False,
        "production_import": False,
        "promotion_ready": False,
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--file", required=True, type=Path)
    parser.add_argument("--mapping", required=True, type=Path, help="JSON mapping target field -> exact source header")
    parser.add_argument("--output", required=True, type=Path)
    parser.add_argument("--publisher", required=True)
    parser.add_argument("--dataset", required=True)
    parser.add_argument("--version", required=True)
    parser.add_argument("--source-url", required=True)
    parser.add_argument("--retrieved-on", required=True)
    parser.add_argument("--license-status", choices=("unknown", "review_required", "internal_preview_only", "redistribution_approved", "restricted"), default="review_required")
    parser.add_argument("--sheet", help="Exact worksheet name for XLSX")
    args = parser.parse_args()
    try:
        report = convert(args.file, args.output, args.mapping, args.publisher, args.dataset,
                         args.version, args.source_url, args.retrieved_on,
                         args.license_status, args.sheet)
        print(json.dumps(report, ensure_ascii=False, indent=2))
        return 0
    except (OSError, ValueError, json.JSONDecodeError) as error:
        print(json.dumps({"ok": False, "error": str(error), "database_access": False}, ensure_ascii=False), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
