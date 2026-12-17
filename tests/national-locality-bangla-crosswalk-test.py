#!/usr/bin/env python3
import importlib.util
import json
from pathlib import Path
import tempfile

ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location("bangla_crosswalk", ROOT / "scripts" / "enrich-locality-bangla-crosswalk.py")
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)


def write_jsonl(path, rows):
    path.write_text("".join(json.dumps(row, ensure_ascii=False) + "\n" for row in rows), encoding="utf-8")


with tempfile.TemporaryDirectory() as directory:
    root = Path(directory)
    candidates = root / "candidates.jsonl"
    reference = root / "reference.csv"
    output = root / "enriched.jsonl"
    rows = [
        {"key": "division:30", "kind": "division", "name": {"en": "Dhaka", "bn": None}, "parentKey": None, "sourceRefs": [], "qualityFlags": ["missing_bengali_name"]},
        {"key": "district:3026", "kind": "district", "name": {"en": "Dhaka", "bn": None}, "parentKey": "division:30", "sourceRefs": [], "qualityFlags": ["missing_bengali_name"]},
        {"key": "upazila:302614", "kind": "upazila", "name": {"en": "Dhamrai", "bn": None}, "parentKey": "district:3026", "sourceRefs": [], "qualityFlags": ["missing_bengali_name"]},
        {"key": "union:1", "kind": "union", "name": {"en": "Amta", "bn": "আমতা"}, "parentKey": "upazila:302614", "sourceRefs": [], "qualityFlags": []},
        {"key": "union:2", "kind": "union", "name": {"en": "Other", "bn": None}, "parentKey": "upazila:302614", "sourceRefs": [], "qualityFlags": ["missing_bengali_name"]},
    ]
    write_jsonl(candidates, rows)
    reference.write_text(
        "pcode,kind,name_en,name_bn,parent_pcode\n"
        "BD30,division,Dhaka,ঢাকা,\n"
        "BD3026,district,Dhaka,ঢাকা,BD30\n"
        "BD302614,upazila,Dhamrai,ধামরাই,BD3026\n"
        "BD30261410,union,Amta,আমতা,BD302614\n"
        "BD30261411,union,Other,,BD302614\n",
        encoding="utf-8",
    )
    report = MODULE.enrich(candidates, reference, output, "d002753338fc81b36df801ce2178cd73073b4d2b")
    result = [json.loads(line) for line in output.read_text(encoding="utf-8").splitlines()]
    assert report["matched_bengali_names_by_kind"] == {"district": 1, "division": 1, "upazila": 1}
    assert report["already_had_bengali_name_by_kind"] == {"union": 1}
    assert report["unmatched_candidates_by_kind"] == {"union": 1}
    assert result[0]["name"]["bn"] == "ঢাকা"
    assert result[1]["name"]["bn"] == "ঢাকা"
    assert result[2]["name"]["bn"] == "ধামরাই"
    assert result[3]["name"]["bn"] == "আমতা"
    assert result[0]["externalCodes"][0]["namespace"] == "OCHA_BBS_PCODE"
    assert "missing_bengali_name" not in result[0]["qualityFlags"]
    assert result[0]["sourceRefs"][0]["license"] == "MIT"
    assert report["records_added"] == 0
    assert report["records_deleted"] == 0
    assert report["existing_bengali_names_overwritten"] == 0
    assert report["database_access"] is False
    assert report["production_import"] is False
    assert report["promotion_ready"] is False

print("PASS: unique hierarchical Bangla-name crosswalk, no overwrite, explicit attribution and offline-only gates")
