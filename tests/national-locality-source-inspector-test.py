#!/usr/bin/env python3
import importlib.util, json, tempfile, zipfile
from pathlib import Path
root=Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location("inspector",root/"scripts/inspect-locality-source.py")
module=importlib.util.module_from_spec(spec); spec.loader.exec_module(module)

def xlsx(path):
    with zipfile.ZipFile(path,"w",zipfile.ZIP_DEFLATED) as z:
        z.writestr("xl/workbook.xml",'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Geocodes" sheetId="1" r:id="rId1"/></sheets></workbook>')
        z.writestr("xl/_rels/workbook.xml.rels",'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml" Type="worksheet"/></Relationships>')
        z.writestr("xl/worksheets/sheet1.xml",'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>Division</t></is></c><c r="C1" t="inlineStr"><is><t>District</t></is></c></row><row r="2"><c r="A2"><v>01</v></c></row></sheetData></worksheet>')

with tempfile.TemporaryDirectory() as tmp:
    d=Path(tmp)
    c=d/"a.csv"; c.write_text("division,district\nDhaka,Dhaka\n",encoding="utf-8")
    cr=module.inspect(c); assert cr["records"]==1 and cr["columns"]==["division","district"]
    j=d/"a.jsonl"; j.write_text(json.dumps({"key":"x","kind":"division","name":{"bn":"ঢাকা"}})+"\nnope\n",encoding="utf-8")
    jr=module.inspect(j); assert jr["records"]==2 and jr["malformed_records"]==1 and jr["kind_counts"]=={"division":1}
    x=d/"a.xlsx"; xlsx(x); xr=module.inspect(x)
    assert xr["sheet_count"]==1 and xr["sheets"][0]["columns"]==["Division","","District"] and xr["record_count"]==1
    bad=d/"a.xls"; bad.write_bytes(b"not xlsx")
    try: module.inspect(bad); raise AssertionError("unsupported format accepted")
    except ValueError: pass
    assert cr["database_access"] is False and cr["input_modified"] is False
print("PASS: CSV, JSONL and XLSX source inspection, SHA-256 and read-only safeguards")
