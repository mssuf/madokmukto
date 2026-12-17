#!/usr/bin/env python3
import importlib.util
import json
from pathlib import Path
import tempfile

ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location("source_normalizer", ROOT / "scripts" / "normalize-locality-source-jsonl.py")
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)


def write(path, rows):
    path.write_text("".join(json.dumps(row, ensure_ascii=False) + "\n" for row in rows), encoding="utf-8")


with tempfile.TemporaryDirectory() as directory:
    root = Path(directory)
    source = root / "mixed.jsonl"
    output = root / "normalized.jsonl"
    rows = [
        {"key": "division:30", "kind": "division", "name": {"en": "Dhaka"}, "bbsCode": "30", "sourceRefs": ["bbs-phc-2022-community-series"]},
        {"key": "zilla:3026", "kind": "zilla", "name": {"en": "Dhaka"}, "bbsCode": "3026", "relations": {"divisionKey": "division:30"}, "sourceRefs": ["bbs-phc-2022-community-series"]},
        {"key": "upazila:302614", "kind": "upazila", "name": {"en": "Dhamrai"}, "bbsCode": "302614", "relations": {"divisionKey": "division:30", "zillaKey": "zilla:3026"}, "sourceRefs": ["bbs-phc-2022-community-series"]},
        {"key": "union:30261410", "kind": "union", "name": {"bn": "আমতা", "en": "Amta"}, "nationalPortalBbsCode": "30261410", "relations": {"administrativeArea": {"kind": "upazila", "key": "upazila:302614"}}, "sourceRefs": ["national-portal-union-directory"]},
        {"key": "village:1", "kind": "village", "name": {"en": "Sample"}, "relations": {"localArea": {"kind": "union", "key": "union:30261410"}}, "sourceRefs": ["bbs-phc-2022-community-series"]},
        {"key": "facts:1", "kind": "urban", "name": "Ward 1"},
        {"key": "cantonment:1", "kind": "cantonment", "name": {"en": "Example Cantonment"}, "sourceRefs": ["bbs-phc-2022-community-series"]},
    ]
    write(source, rows)
    report = MODULE.normalize(source, output, "Bangladesh Location Registry", "data-test", "review_required")
    normalized = [json.loads(line) for line in output.read_text(encoding="utf-8").splitlines()]
    assert report["input_records"] == 7
    assert report["candidate_records"] == 5
    assert report["candidate_type_counts"] == {"district": 1, "division": 1, "union": 1, "upazila": 1, "village": 1}
    assert report["excluded_record_counts"] == {"cantonment": 1, "urban": 1}
    assert report["unresolved_parent_count"] == 0
    assert normalized[2]["parentKey"] == "zilla:3026"
    assert normalized[3]["parentKey"] == "upazila:302614"
    assert normalized[4]["parentKey"] == "union:30261410"
    assert normalized[0]["sourceRefs"][0]["license"] == "review_required"
    assert normalized[4]["name"]["bn"] is None
    assert "missing_bengali_name" in normalized[4]["qualityFlags"]
    assert report["promotion_ready"] is False
    assert report["database_access"] is False

print("PASS: source archive normalization, immediate parent mapping, provenance and review-only gates")
