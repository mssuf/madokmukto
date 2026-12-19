#!/usr/bin/env python3
"""Conservative read-only comparison of two normalized locality JSONL snapshots."""
import argparse, collections, json, re, sys
from pathlib import Path
MAX_BYTES=256*1024*1024
MAX_LINE_BYTES=2*1024*1024
MAX_RECORDS=1000000
CODE_FIELDS=("bbsCode","bbsGeocode","nationalPortalBbsCode","communitySeriesBbsCode","bgispGeocode","bgispCode","sourceCode")
ALIASES={"zilla":"district","mauza":"mouza"}
def norm(v): return re.sub(r"\s+"," ",v.strip()).casefold() if isinstance(v,str) else ""
def kind_of(r):
 x=r.get("kind") or r.get("entityType") or ""; return ALIASES.get(x,x)
def parent_of(r):
 rel=r.get("relations")
 if isinstance(rel,dict):
  p=rel.get("parent")
  if isinstance(p,dict) and isinstance(p.get("key"),str): return p["key"].strip()
  for f in ("parentKey","localArea","administrativeArea"):
   v=rel.get(f)
   if isinstance(v,str) and v.strip(): return v.strip()
   if isinstance(v,dict) and isinstance(v.get("key"),str) and v["key"].strip(): return v["key"].strip()
 v=r.get("parentKey"); return v.strip() if isinstance(v,str) else ""
def name_of(r):
 n=r.get("name") if isinstance(r.get("name"),dict) else {}; return norm(n.get("bn")),norm(n.get("en"))
def load(path):
 if path.is_symlink() or not path.is_file(): raise ValueError("Input must be a regular non-symlink file")
 if path.stat().st_size<=0 or path.stat().st_size>MAX_BYTES: raise ValueError("Input empty or exceeds 256 MiB")
 rows={}
 with path.open("rb") as h:
  for no,raw in enumerate(h,1):
   if not raw.strip(): continue
   if len(raw)>MAX_LINE_BYTES: raise ValueError("Line exceeds 2 MiB at line "+str(no))
   if len(rows)>=MAX_RECORDS: raise ValueError("Input exceeds 1,000,000 records")
   r=json.loads(raw.decode("utf-8-sig"))
   if not isinstance(r,dict): raise ValueError("Every row must be an object")
   k=r.get("key")
   if not isinstance(k,str) or not k.strip() or not kind_of(r): raise ValueError("Every row requires key and kind")
   if k in rows: raise ValueError("Duplicate source key")
   rows[k]=r
 return rows
def code_index(rows):
 idx={}; dup=set()
 for k,r in rows.items():
  for f in CODE_FIELDS:
   v=r.get(f)
   if isinstance(v,str) and v.strip():
    t=(kind_of(r),f,v.strip())
    if t in idx: dup.add(t)
    else: idx[t]=k
 return idx,dup
def compare(lp,rp,ls,rs):
 left,right=load(lp),load(rp); li,ld=code_index(left); ri,rd=code_index(right)
 matches={}; ambiguous=set()
 for t in set(li)&set(ri):
  if t in ld or t in rd: ambiguous.add(t)
  else: matches[li[t]]=ri[t]
 rev=collections.defaultdict(list)
 for lk,rk in matches.items(): rev[rk].append(lk)
 for rk,lks in rev.items():
  if len(lks)>1:
   for lk in lks: matches.pop(lk,None)
   ambiguous.add(("multiple-left-records",rk))
 mr=set(matches.values()); counts=collections.Counter(); details=[]
 for lk,rk in sorted(matches.items()):
  a,b=left[lk],right[rk]; flags=[]
  if name_of(a)!=name_of(b): flags.append("name_mismatch")
  if kind_of(a)!=kind_of(b): flags.append("kind_mismatch")
  left_parent=parent_of(a); right_parent=parent_of(b)
  if left_parent or right_parent:
   mapped_parent=matches.get(left_parent)
   if not mapped_parent or mapped_parent!=right_parent:
    flags.append("parent_reference_mismatch")
  status="review_required" if flags else "exact_code_match"; counts[status]+=1
  for f in flags: counts[f]+=1
  details.append({"left_key":lk,"right_key":rk,"status":status,"flags":flags})
 lu=sorted(set(left)-set(matches)); ru=sorted(set(right)-mr)
 counts["left_unmatched"]=len(lu); counts["right_unmatched"]=len(ru); counts["ambiguous_code_tokens"]=len(ambiguous)
 return {"comparison_only":True,"inputs_modified":False,"canonical_database_writes":False,"left_source_id":ls,"right_source_id":rs,"left_record_count":len(left),"right_record_count":len(right),"summary":dict(sorted(counts.items())),"matches":details,"left_unmatched_keys":lu,"right_unmatched_keys":ru,"ambiguous_code_token_count":len(ambiguous),"automatic_merge_performed":False}
def main():
 p=argparse.ArgumentParser(description=__doc__); p.add_argument("--left",required=True,type=Path); p.add_argument("--right",required=True,type=Path); p.add_argument("--left-source-id",required=True); p.add_argument("--right-source-id",required=True); a=p.parse_args()
 if a.left_source_id==a.right_source_id: p.error("Source IDs must differ")
 try: out=compare(a.left,a.right,a.left_source_id,a.right_source_id)
 except (OSError,ValueError,UnicodeDecodeError,json.JSONDecodeError) as e: print("Comparison blocked: "+str(e),file=sys.stderr); return 2
 print(json.dumps(out,ensure_ascii=False,indent=2)); return 0
if __name__=="__main__": sys.exit(main())
