#!/usr/bin/env python3
"""Read-only metadata inspection for CSV, JSONL/NDJSON and XLSX locality sources."""
import argparse, csv, hashlib, json, os, sys, zipfile
from collections import Counter
from pathlib import Path
from xml.etree import ElementTree as ET

MAX_BYTES = 512 * 1024 * 1024
MAIN = "{http://schemas.openxmlformats.org/spreadsheetml/2006/main}"
REL = "{http://schemas.openxmlformats.org/officeDocument/2006/relationships}"
PKG = "{http://schemas.openxmlformats.org/package/2006/relationships}"

def sha256(path):
    h = hashlib.sha256()
    with path.open("rb") as f:
        for chunk in iter(lambda: f.read(1024 * 1024), b""):
            h.update(chunk)
    return h.hexdigest()

def csv_report(path):
    with path.open("r", encoding="utf-8-sig", newline="") as f:
        sample = f.read(8192); f.seek(0)
        try: dialect = csv.Sniffer().sniff(sample, delimiters=",;\t|")
        except csv.Error: dialect = csv.excel
        reader = csv.reader(f, dialect)
        columns = next(reader, [])
        count = sum(1 for _ in reader)
    return {"format":"csv","records":count,"columns":columns,"column_count":len(columns),
            "delimiter":dialect.delimiter,"header_assumption":"first_row"}

def jsonl_report(path):
    count = malformed = 0
    kinds, fields = Counter(), Counter()
    with path.open("r", encoding="utf-8-sig") as f:
        for line in f:
            if not line.strip(): continue
            count += 1
            try:
                if len(line) > 2 * 1024 * 1024: raise ValueError()
                item = json.loads(line)
                if not isinstance(item, dict): raise ValueError()
            except (ValueError, json.JSONDecodeError):
                malformed += 1; continue
            kinds[str(item.get("kind") or item.get("entityType") or "unspecified")] += 1
            fields.update(item.keys())
    return {"format":"jsonl","records":count,"malformed_records":malformed,
            "kind_counts":dict(sorted(kinds.items())),"field_presence_counts":dict(sorted(fields.items())),
            "record_values_emitted":False}

def xlsx_report(path):
    with zipfile.ZipFile(path) as z:
        infos = z.infolist()
        if len(infos) > 10000 or sum(x.file_size for x in infos) > MAX_BYTES:
            raise ValueError("XLSX archive exceeds safety limits")
        if any(x.flag_bits & 1 for x in infos): raise ValueError("Encrypted XLSX is unsupported")
        names = set(z.namelist())
        if "xl/workbook.xml" not in names or "xl/_rels/workbook.xml.rels" not in names:
            raise ValueError("Invalid XLSX workbook")
        wb = ET.fromstring(z.read("xl/workbook.xml"))
        rels = ET.fromstring(z.read("xl/_rels/workbook.xml.rels"))
        targets = {x.attrib["Id"]:x.attrib["Target"] for x in rels.findall(PKG+"Relationship")}
        try:
            ssroot = ET.fromstring(z.read("xl/sharedStrings.xml"))
            shared = ["".join(t.text or "" for t in si.iter(MAIN+"t")) for si in ssroot.findall(MAIN+"si")]
        except KeyError: shared = []
        sheets = []
        for sheet in wb.findall(".//"+MAIN+"sheet"):
            target = targets.get(sheet.attrib.get(REL+"id",""),"")
            member = target.lstrip("/") if target.startswith("/") else os.path.normpath(os.path.join("xl",target)).replace("\\","/")
            if not member.startswith("xl/worksheets/") or member not in names:
                raise ValueError("Unsafe or missing worksheet target")
            headers=[]; rows=0
            for _, element in ET.iterparse(z.open(member), events=("end",)):
                if element.tag == MAIN+"row":
                    rows += 1
                    if rows == 1:
                        indexed_headers={}
                        for position, cell in enumerate(element.findall(MAIN+"c")):
                            reference=cell.attrib.get("r","")
                            letters="".join(ch for ch in reference if ch.isalpha())
                            if letters:
                                column_index=0
                                for char in letters.upper():
                                    column_index=column_index*26+ord(char)-64
                                column_index-=1
                            else:
                                column_index=position
                            typ=cell.attrib.get("t",""); node=cell.find(MAIN+"v")
                            value=node.text if node is not None else ""
                            if typ=="s" and value:
                                try: value=shared[int(value)]
                                except (ValueError,IndexError): value=""
                            elif typ=="inlineStr":
                                value="".join(t.text or "" for t in cell.iter(MAIN+"t"))
                            indexed_headers[column_index]=value or ""
                        if indexed_headers:
                            headers=[""]*(max(indexed_headers)+1)
                            for column_index, value in indexed_headers.items():
                                headers[column_index]=value
                    element.clear()
            sheets.append({"name":sheet.attrib.get("name",""),"records":max(0,rows-1),
                           "columns":headers,"column_count":len(headers),"header_assumption":"first_row"})
    return {"format":"xlsx","sheets":sheets,"sheet_count":len(sheets),
            "record_count":sum(x["records"] for x in sheets)}

def inspect(path):
    if not path.is_file() or path.is_symlink(): raise ValueError("Input must be a regular file, not a symlink")
    size=path.stat().st_size
    if size <= 0 or size > MAX_BYTES: raise ValueError("Input is empty or exceeds 512 MiB")
    ext=path.suffix.lower()
    if ext==".csv": detail=csv_report(path)
    elif ext in (".jsonl",".ndjson"): detail=jsonl_report(path)
    elif ext==".xlsx": detail=xlsx_report(path)
    else: raise ValueError("Unsupported format; use CSV, JSONL/NDJSON or non-macro XLSX")
    return {"file_name":path.name,"file_size_bytes":size,"sha256":sha256(path),
            "inspection_only":True,"database_access":False,"input_modified":False,**detail}

def main():
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--file",required=True,help="Source file stored outside public document root")
    args=parser.parse_args()
    try: report=inspect(Path(args.file))
    except (OSError,ValueError,zipfile.BadZipFile,ET.ParseError,UnicodeError) as exc:
        print(json.dumps({"ok":False,"error":str(exc)},ensure_ascii=False),file=sys.stderr); return 2
    print(json.dumps({"ok":True,**report},ensure_ascii=False,indent=2)); return 0

if __name__=="__main__": raise SystemExit(main())
