#!/usr/bin/env python3
import importlib.util
import json
from pathlib import Path
import tempfile

ROOT = Path(__file__).resolve().parents[1]
SPEC = importlib.util.spec_from_file_location(
    "special_area_quarantine", ROOT / "scripts" / "quarantine-locality-special-area-records.py"
)
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)

with tempfile.TemporaryDirectory() as directory:
    root = Path(directory)
    source = root / "source.jsonl"
    canonical = root / "canonical.jsonl"
    special = root / "special-review.jsonl"
    conflicts = root / "code-conflicts.jsonl"
    report_path = root / "report.json"
    records = [
        {"key": "division:30", "kind": "division", "name": {"en": "Dhaka", "bn": "ঢাকা"}},
        {"key": "union:45393677", "kind": "union", "name": {"en": "Shahbajpur", "bn": "শাহাবাজপুর"},
         "parentKey": "upazila:453936", "nationalPortalBbsCode": "45393677"},
        {"key": "union:453936722", "kind": "union", "name": {"en": "Sharifpur", "bn": "শরিফপুর"},
         "parentKey": "upazila:453936", "nationalPortalBbsCode": "45393677"},
        {"key": "village:1", "kind": "village", "name": {"en": "Test Village"},
         "parentKey": "cantonment:10-85-998"},
        {"key": "village:2", "kind": "village", "name": {"en": "Forest Village"},
         "parentKey": "forest-range:01-58-997"},
    ]
    source.write_text("".join(json.dumps(row, ensure_ascii=False) + "\n" for row in records), encoding="utf-8")
    result = MODULE.run(source, canonical, special, conflicts, report_path)
    canonical_rows = [json.loads(line) for line in canonical.read_text(encoding="utf-8").splitlines()]
    special_rows = [json.loads(line) for line in special.read_text(encoding="utf-8").splitlines()]
    conflict_rows = [json.loads(line) for line in conflicts.read_text(encoding="utf-8").splitlines()]
    assert len(canonical_rows) == 3
    assert len(special_rows) == 2
    assert len(conflict_rows) == 1
    assert set(conflict_rows[0]["record_keys"]) == {"union:45393677", "union:453936722"}
    assert {row["key"] for row in special_rows} == {"village:1", "village:2"}
    assert result["records_lost"] == 0
    assert result["records_reparented"] == 0
    assert result["source_values_modified"] == 0
    assert result["database_access"] is False
    assert result["production_import"] is False
    assert result["promotion_ready"] is False

print("PASS: special-area records preserved for review; duplicate source-code owners reported without mutation")
