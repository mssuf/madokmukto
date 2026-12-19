#!/usr/bin/env python3
import importlib.util
import json
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
spec = importlib.util.spec_from_file_location("comparison", root / "scripts/compare-locality-sources.py")
module = importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)


def write(path, rows):
    path.write_text("".join(json.dumps(row, ensure_ascii=False) + "\n" for row in rows), encoding="utf-8")


# Whitespace-only differences must normalize to the same locality name.
assert module.norm("Dhaka  Sadar") == module.norm("Dhaka Sadar")
assert module.norm("Dhaka\tSadar") == module.norm("Dhaka Sadar")

with tempfile.TemporaryDirectory() as tmp:
    directory = Path(tmp)
    left, right = directory / "left.jsonl", directory / "right.jsonl"
    write(left, [
        {"key": "l1", "kind": "division", "bbsCode": "BD30", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {}},
        {"key": "l2", "kind": "district", "bbsGeocode": "3026", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {"parent": {"key": "l1"}}},
        {"key": "l3", "kind": "union", "sourceCode": "U-1", "name": {"bn": "টেস্ট", "en": "Test"}, "relations": {"parent": {"key": "l2"}}},
        {"key": "l4", "kind": "ward", "name": {"bn": "ওয়ার্ড", "en": "Ward"}, "relations": {}}
    ])
    write(right, [
        {"key": "r1", "kind": "division", "bbsCode": "BD30", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {}},
        {"key": "r2", "kind": "district", "bbsGeocode": "3026", "name": {"bn": "ঢাকা সদর", "en": "Dhaka Sadar"}, "relations": {"parent": {"key": "different-parent-key"}}},
        {"key": "r4", "kind": "union", "sourceCode": "U-2", "name": {"bn": "নতুন", "en": "New"}, "relations": {"parent": {"key": "r2"}}}
    ])
    result = module.compare(left, right, "BBS-A", "BBS-B")
    assert result["comparison_only"] and not result["inputs_modified"]
    assert not result["canonical_database_writes"] and not result["automatic_merge_performed"]
    assert result["summary"]["EXACT_CODE_MATCH"] == 1
    assert result["summary"]["REVIEW_REQUIRED"] == 1
    assert result["matches"][1]["classification_codes"] == ["NAME_MISMATCH", "PARENT_MISMATCH"]
    assert result["summary"]["LEFT_PROVENANCE_INCOMPLETE"] == 2
    assert result["summary"]["RIGHT_PROVENANCE_INCOMPLETE"] == 1

    # Code namespaces remain isolated.
    write(right, [{"key": "x", "kind": "division", "bgispCode": "BD30", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {}}])
    result = module.compare(left, right, "BBS-A", "BGISP-B")
    assert result["summary"].get("EXACT_CODE_MATCH", 0) == 0

    # Generic source-native codes are not comparable across publishers,
    # even when the literal token happens to be identical.
    write(left, [{"key": "local-left", "kind": "union", "sourceCode": "same-local-code"}])
    write(right, [{"key": "local-right", "kind": "union", "sourceCode": "same-local-code"}])
    result = module.compare(left, right, "PUBLISHER-A", "PUBLISHER-B")
    assert result["summary"].get("EXACT_CODE_MATCH", 0) == 0
    assert result["summary"]["LEFT_PROVENANCE_INCOMPLETE"] == 1
    assert result["summary"]["RIGHT_PROVENANCE_INCOMPLETE"] == 1

    # Duplicate codes are quarantined rather than guessed.
    write(left, [
        {"key": "a", "kind": "division", "bbsCode": "1", "name": {"bn": "ক", "en": "A"}},
        {"key": "b", "kind": "division", "bbsCode": "1", "name": {"bn": "খ", "en": "B"}}
    ])
    write(right, [{"key": "c", "kind": "division", "bbsCode": "1", "name": {"bn": "ক", "en": "A"}}])
    result = module.compare(left, right, "A", "B")
    assert result["ambiguous_code_token_count"] == 1
    assert result["summary"]["LEFT_DUPLICATE_CODE"] == 2
    assert result["summary"]["RIGHT_DUPLICATE_CODE"] == 1

    # Contradictory identifiers are conflicts, not missing-source records.
    write(left, [{
        "key": "conflicted-left", "kind": "district",
        "bbsCode": "DIST-1", "bbsGeocode": "DIST-2"
    }])
    write(right, [
        {"key": "conflicted-right-1", "kind": "district", "bbsCode": "DIST-1"},
        {"key": "conflicted-right-2", "kind": "district", "bbsGeocode": "DIST-2"}
    ])
    result = module.compare(left, right, "BBS-A", "BBS-B")
    assert result["summary"]["LEFT_CONFLICTING_IDENTIFIERS"] == 1
    assert result["summary"]["RIGHT_CONFLICTING_IDENTIFIERS"] == 2
    assert result["summary"].get("LEFT_MISSING_IN_SOURCE", 0) == 0
    assert result["summary"].get("RIGHT_MISSING_IN_SOURCE", 0) == 0

    # Equivalent parent links across source-native keys should match.
    write(left, [
        {"key": "ld", "kind": "division", "bbsCode": "D1", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {}},
        {"key": "lc", "kind": "district", "bbsCode": "Z1", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {"parent": {"key": "ld"}}}
    ])
    write(right, [
        {"key": "rd", "kind": "division", "bbsCode": "D1", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {}},
        {"key": "rc", "kind": "district", "bbsCode": "Z1", "name": {"bn": "ঢাকা", "en": "Dhaka"}, "relations": {"parent": {"key": "rd"}}}
    ])
    result = module.compare(left, right, "A", "B")
    assert result["summary"]["EXACT_CODE_MATCH"] == 2

    # Empty/whitespace-only snapshots are invalid, not valid missing-source evidence.
    left.write_text("  \n\t\n", encoding="utf-8")
    try:
        module.load(left)
        raise AssertionError("empty snapshot should be rejected")
    except ValueError as error:
        assert "no locality records" in str(error)

    # Symlink inputs are rejected by the no-follow open, not a prior path check.
    symlink = directory / "left-link.jsonl"
    symlink.symlink_to(right)
    try:
        module.load(symlink)
        raise AssertionError("symlink input should be rejected")
    except OSError:
        pass

    # A FIFO must be rejected without blocking while opening or reading it.
    import os
    if hasattr(os, "mkfifo") and hasattr(os, "O_NONBLOCK") and hasattr(os, "O_NOFOLLOW"):
        fifo = directory / "snapshot.fifo"
        os.mkfifo(fifo)
        try:
            module.load(fifo)
            raise AssertionError("FIFO input should be rejected")
        except ValueError as error:
            assert "regular non-symlink" in str(error)

    # A line cap is enforced while reading, not only after allocating a full line.
    oversized_line = directory / "oversized-line.jsonl"
    oversized_line.write_bytes(b'{"key":"' + b"x" * module.MAX_LINE_BYTES + b'"}\\n')
    try:
        module.load(oversized_line)
        raise AssertionError("oversized line should be rejected")
    except ValueError as error:
        assert "Line exceeds 2 MiB" in str(error)

print("PASS: discrepancy classification, namespace isolation, duplicate quarantine and mapped parent references")
