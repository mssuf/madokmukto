#!/usr/bin/env python3
import importlib.util,json,tempfile
from pathlib import Path
root=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location("comparison",root/"scripts/compare-locality-sources.py")
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
def write(p,rows): p.write_text("".join(json.dumps(x,ensure_ascii=False)+"\n" for x in rows),encoding="utf-8")
with tempfile.TemporaryDirectory() as tmp:
 d=Path(tmp); left=d/"left.jsonl";right=d/"right.jsonl"
 write(left,[{"key":"l1","kind":"division","bbsCode":"BD30","name":{"bn":"ঢাকা","en":"Dhaka"},"relations":{}},{"key":"l2","kind":"district","bbsGeocode":"3026","name":{"bn":"ঢাকা","en":"Dhaka"},"relations":{"parent":{"key":"l1"}}},{"key":"l3","kind":"union","sourceCode":"U-1","name":{"bn":"টেস্ট","en":"Test"},"relations":{"parent":{"key":"l2"}}}])
 write(right,[{"key":"r1","kind":"division","bbsCode":"BD30","name":{"bn":"ঢাকা","en":"Dhaka"},"relations":{}},{"key":"r2","kind":"district","bbsGeocode":"3026","name":{"bn":"ঢাকা সদর","en":"Dhaka Sadar"},"relations":{"parent":{"key":"different-parent-key"}}},{"key":"r4","kind":"union","sourceCode":"U-2","name":{"bn":"নতুন","en":"New"},"relations":{"parent":{"key":"r2"}}}])
 r=m.compare(left,right,"BBS-A","BBS-B")
 assert r["comparison_only"] and not r["inputs_modified"] and not r["canonical_database_writes"] and not r["automatic_merge_performed"]
 assert r["summary"]["exact_code_match"]==1 and r["summary"]["review_required"]==1
 assert r["summary"]["name_mismatch"]==1 and r["summary"]["parent_reference_mismatch"]==1
 assert r["summary"]["left_unmatched"]==1 and r["summary"]["right_unmatched"]==1
 write(right,[{"key":"x","kind":"division","bgispCode":"BD30","name":{"bn":"ঢাকা","en":"Dhaka"},"relations":{}}])
 r=m.compare(left,right,"BBS-A","BGISP-B")
 assert r["summary"].get("exact_code_match",0)==0 and r["summary"]["left_unmatched"]==3
 write(left,[{"key":"a","kind":"division","bbsCode":"1","name":{"bn":"ক","en":"A"}},{"key":"b","kind":"division","bbsCode":"1","name":{"bn":"খ","en":"B"}}])
 write(right,[{"key":"c","kind":"division","bbsCode":"1","name":{"bn":"ক","en":"A"}}])
 r=m.compare(left,right,"A","B")
 assert r["ambiguous_code_token_count"]==1 and r["summary"].get("exact_code_match",0)==0
# Equivalent parent links across different source-native keys should match.
 write(left,[{"key":"ld","kind":"division","bbsCode":"D1","name":{"bn":"Dhaka","en":"Dhaka"},"relations":{}},{"key":"lc","kind":"district","bbsCode":"Z1","name":{"bn":"Dhaka","en":"Dhaka"},"relations":{"parent":{"key":"ld"}}}])
 write(right,[{"key":"rd","kind":"division","bbsCode":"D1","name":{"bn":"Dhaka","en":"Dhaka"},"relations":{}},{"key":"rc","kind":"district","bbsCode":"Z1","name":{"bn":"Dhaka","en":"Dhaka"},"relations":{"parent":{"key":"rd"}}}])
 r=m.compare(left,right,"A","B")
 assert r["summary"]["exact_code_match"]==2
print("PASS: locality comparison, namespace isolation, ambiguity and mapped parent references")
