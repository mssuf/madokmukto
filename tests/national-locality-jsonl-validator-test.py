#!/usr/bin/env python3
import importlib.util, json, tempfile
from pathlib import Path
root=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location("validator",root/"scripts/validate-locality-jsonl.py")
module=importlib.util.module_from_spec(spec); spec.loader.exec_module(module)

def write(path, rows):
    path.write_text("".join(json.dumps(x,ensure_ascii=False)+"\n" for x in rows),encoding="utf-8")

with tempfile.TemporaryDirectory() as tmp:
    d=Path(tmp); p=d/"sample.jsonl"
    rows=[
      {"key":"d1","kind":"division","name":{"bn":"ঢাকা","en":"Dhaka"},"bbsCode":"BD30","relations":{},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
      {"key":"z1","kind":"district","name":{"bn":"ঢাকা","en":"Dhaka"},"bbsCode":"BD3026","relations":{"parent":{"key":"d1"}},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
      {"key":"u1","kind":"upazila","name":{"bn":"সাভার","en":"Savar"},"bbsCode":"BD302626","relations":{"parent":{"key":"z1"}},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
      {"key":"un1","kind":"union","name":{"bn":"টেস্ট","en":"Test"},"bbsCode":"BD30262601","relations":{"parent":{"key":"u1"}},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
      {"key":"w1","kind":"ward","name":{"bn":"১ নং ওয়ার্ড","en":"Ward 1"},"relations":{"parent":{"key":"un1"}},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
      {"key":"v1","kind":"village","name":{"bn":"টেস্ট গ্রাম","en":"Test Village"},"relations":{"parent":{"key":"un1"}},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]},
    ]
    write(p,rows)
    report=module.validate(p)
    assert report["record_count"]==6 and report["integrity_errors"]==0
    assert report["missing_required_types"]==[] and report["promotion_ready"] is False
    assert report["promotion_blockers"]==["source_terms_not_approved"]
    approved=module.validate(p,source_terms_approved=True)
    assert approved["promotion_ready"] is True
    broken=d/"broken.jsonl"
    rows[3]["relations"]["parent"]["key"]="missing-parent"
    write(broken,rows)
    bad=module.validate(broken)
    assert bad["parent_integrity_errors"]==1 and bad["promotion_ready"] is False
    rows[3]["relations"]["parent"]["key"]="u1"

    # Duplicate non-empty BBS codes block promotion.
    duplicate_rows=[dict(row) for row in rows]
    duplicate_rows[1]=dict(duplicate_rows[1], bbsCode="BD30")
    write(broken,duplicate_rows)
    duplicate_report=module.validate(broken,source_terms_approved=True)
    assert duplicate_report["duplicate_bbs_code_groups"]==1
    assert duplicate_report["duplicate_bbs_code_blocking_errors"]==1
    assert duplicate_report["integrity_errors"]==1
    assert duplicate_report["promotion_ready"] is False

    # Flattened relations.unionKey parent reference is supported.
    flattened=[dict(row) for row in rows]
    flattened[4]={"key":"w1","kind":"ward","name":{"bn":"১ নং ওয়ার্ড","en":"Ward 1"},"relations":{"unionKey":"un1"},"sourceRefs":[{"publisher":"BBS","dataset":"test","license":"CC BY-IGO"}]}
    write(broken,flattened)
    flat_report=module.validate(broken)
    assert flat_report["parent_integrity_errors"]==0

    # Source-native zilla is normalized to district.
    zilla_rows=[dict(row) for row in rows]
    zilla_rows[1]=dict(zilla_rows[1],kind="zilla")
    write(broken,zilla_rows)
    zilla_report=module.validate(broken)
    assert zilla_report["type_counts"]["district"]==1
    assert "zilla" not in zilla_report["type_counts"]
    assert zilla_report["parent_integrity_errors"]==0

    rows[4]["qualityFlags"]=["low_confidence_name_match"]
    write(broken,rows)
    flagged=module.validate(broken)
    assert flagged["quality_warning_count"]>0 and flagged["promotion_ready"] is False

    # Different source-code namespaces must not be conflated.
    namespace_rows = [dict(row) for row in rows]
    namespace_rows[0] = dict(namespace_rows[0], bbsCode="SAME-CODE")
    namespace_rows[1] = dict(namespace_rows[1], nationalPortalBbsCode="SAME-CODE")
    write(broken, namespace_rows)
    namespace_report = module.validate(broken, source_terms_approved=True)
    assert namespace_report["duplicate_bbs_code_groups"] == 0
    assert namespace_report["integrity_errors"] == 0

    # A publisher's unreviewed terms block promotion even with the CLI approval flag.
    review_rows = [dict(row) for row in rows]
    review_rows[0] = dict(review_rows[0], sourceRefs=[{"publisher":"Registry","dataset":"test","license":"review_required"}])
    write(broken, review_rows)
    review_report = module.validate(broken, source_terms_approved=True)
    assert review_report["source_terms_unapproved_references"] == 1
    assert review_report["promotion_ready"] is False
    assert "source_terms_not_approved" in review_report["promotion_blockers"]

print("PASS: nationwide locality JSONL hierarchy, provenance, quality and promotion-gate contracts")
