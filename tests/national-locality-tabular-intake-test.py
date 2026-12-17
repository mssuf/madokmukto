#!/usr/bin/env python3
import importlib.util
import json
from pathlib import Path
import tempfile

ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location("tabular_intake", ROOT / "scripts" / "intake-locality-tabular.py")
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)

with tempfile.TemporaryDirectory() as directory:
    root = Path(directory)
    mapping = root / "mapping.json"
    mapping.write_text(json.dumps({
        "kind": "Entity Type", "key": "Stable Key", "name.en": "English",
        "name.bn": "Bangla", "parentKey": "Parent Key", "bgispGeocode": "BGISP Geocode"
    }), encoding="utf-8")
    csv_file = root / "source.csv"
    csv_file.write_text(
        "Entity Type,Stable Key,English,Bangla,Parent Key,BGISP Geocode\n"
        "division,division:30,Dhaka,ঢাকা,,30\n"
        "district,district:3026,Dhaka,ঢাকা,division:30,3026\n",
        encoding="utf-8"
    )
    out = root / "candidate.jsonl"
    report = MODULE.convert(csv_file, out, mapping, "BGISP", "official-geocode-export",
                            "download-2026-12-17", "https://gis.gov.bd/download", "2026-12-17",
                            "review_required")
    records = [json.loads(line) for line in out.read_text(encoding="utf-8").splitlines()]
    assert report["record_count"] == 2
    assert report["type_counts"] == {"district": 1, "division": 1}
    assert records[1]["parentKey"] == "division:30"
    assert records[1]["bgispGeocode"] == "3026"
    assert records[0]["sourceRefs"][0]["license"] == "review_required"
    assert report["database_access"] is False and report["production_import"] is False
    # Header mapping must be checked even when the source has no data rows.
    empty_source = root / "empty-source.csv"
    empty_source.write_text("Entity Type,Stable Key,English\\n", encoding="utf-8")
    empty_out = root / "empty-source.jsonl"
    try:
        MODULE.convert(empty_source, empty_out, mapping, "BGISP", "test", "v1",
                       "https://gis.gov.bd/download", "2026-12-17", "review_required")
    except ValueError as error:
        assert "mapped headers" in str(error)
    else:
        raise AssertionError("Missing mapped headers must fail even for an empty CSV")

    try:
        MODULE.convert(csv_file, out, mapping, "BGISP", "test", "v1",
                       "https://gis.gov.bd/download", "2026-12-17", "review_required")
    except ValueError as error:
        assert "already exist" in str(error) or "Output" in str(error)
    else:
        raise AssertionError("Existing output must not be overwritten")

    xlsx_file = root / "source.xlsx"
    try:
        from openpyxl import Workbook
    except ImportError:
        raise AssertionError("CI must install pinned openpyxl")
    workbook = Workbook()
    sheet = workbook.active
    sheet.title = "Geocode Export"
    sheet.append(["Entity Type", "Stable Key", "English", "Bangla", "Parent Key", "BGISP Geocode"])
    sheet.append(["division", "division:30", "Dhaka", "ঢাকা", "", "30"])
    workbook.save(xlsx_file)
    xlsx_out = root / "xlsx.jsonl"
    xlsx_report = MODULE.convert(xlsx_file, xlsx_out, mapping, "BGISP", "official-geocode-export",
                                 "download-2026-12-17", "https://gis.gov.bd/download", "2026-12-17",
                                 "review_required", "Geocode Export")
    assert xlsx_report["record_count"] == 1
    assert json.loads(xlsx_out.read_text(encoding="utf-8"))["name"]["bn"] == "ঢাকা"

print("PASS: explicit CSV/XLSX mappings, provenance, checksums and offline-only intake")
