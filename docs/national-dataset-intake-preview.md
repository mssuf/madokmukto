# National dataset intake and isolated preview — verified 2026-12-17

## Verified source archive

- Release: data-2026.08.04
- Asset: address-bd-data-2026.08.04-jsonl.tar.zst
- Archive size: 8,825,445 bytes.
- SHA-256: a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f
- GitHub Actions download, size and digest checks passed. The verified archive is preserved as a short-lived workflow artifact.
- Offline stream inspection succeeded: 22 non-empty JSONL/NDJSON members, 346,880 records and 161,232,566 expanded JSONL bytes. One 1-byte whitespace-only review JSONL member is skipped safely.
- The source is an independent derived registry using government-published source observations. It is not a Government of Bangladesh publication or endorsement.

## Entity and fact separation

The archive contains 95,495 records in its entity collections:
- 8 divisions, 64 zillas, 495 upazilas, 4,762 unions, 105 metropolitan thanas, 90,049 villages and 12 local special areas.
- The current canonical normalizer supports 95,483 records from divisions through villages and metropolitan thanas. It excludes the 12 cantonment/forest-range special-area entities because their parent/type model is not yet supported.
- There is no separate canonical city-corporation or ward entity collection in this release.

Separate fact collections include 41,553 rural wards, 3,142 urban wards and 329 paurashavas, alongside census, demographic, health, education, postal and road facts. These facts are not silently converted into canonical locality entities.

## First-pass data-quality findings

- No duplicate source keys were found in the 95,495 entity records.
- One duplicate National Portal union code exists: 45393677 is attached to two different union keys and must be reconciled.
- 576 union entities have no BBS/portal/community code field.
- 299 unions have no Bengali name.
- All 8 divisions, 64 zillas, 495 upazilas, 105 metropolitan thanas and 90,049 villages lack a Bengali name in the canonical entity collection.
- 21 village records point to cantonment/forest-range special-area parents, outside the currently supported locality hierarchy.
- 14 unresolved union observations and 14,493 National Portal village observations are separate review observations, not verified canonical locality entities. The portal observations are not automatically imported as villages.
- The source registry's sources.json maps source IDs to publishers and URLs but does not establish source-specific reuse permission. Every normalized source reference therefore remains review_required.

These findings mean the source is not promotion-ready. Missing Bangla names, missing codes, code collisions, special-area relationships, absent ward/city-corporation entities and source terms must be resolved before a complete nationwide hierarchy can be claimed.

## Offline intake and normalization

1. Verify the archive SHA-256 before decompression with scripts/intake-locality-tarzst.py.
2. Normalize only recognized locality entity records with scripts/normalize-locality-source-jsonl.py. Fact collections and unsupported special-area types are reported as excluded.
3. Run scripts/validate-locality-jsonl.py on the normalized file. The validator checks immediate-parent links, source-code namespaces, duplicate codes, bilingual names and provenance. A review_required source reference blocks promotion even if the command-line source approval flag is supplied.
4. Keep all candidate files outside the public document root and preserve source attribution.

Example:

    python3 scripts/intake-locality-tarzst.py \
      --archive=/secure/intake/address-bd-data-2026.08.04-jsonl.tar.zst \
      --expected-sha256=a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f \
      --output=/secure/preview/mixed-source.jsonl

    python3 scripts/normalize-locality-source-jsonl.py \
      --file=/secure/preview/mixed-source.jsonl \
      --output=/secure/preview/locality-entities.jsonl \
      --license-status=review_required

    python3 scripts/validate-locality-jsonl.py \
      --file=/secure/preview/locality-entities.jsonl


## Controlled government CSV/XLSX source intake

The separate tabular adapter `scripts/intake-locality-tabular.py` accepts CSV and XLSX source files only when an operator supplies an explicit JSON mapping from canonical fields to exact source column headers. It does not guess headers, translate names, infer parent links, create codes, or merge records.

- XLSX requires an exact worksheet name; formula cells are rejected. Macro-enabled workbooks are not accepted.
- The operator must record the publisher, dataset name, version, exact HTTPS source URL, retrieval date, and source-terms status.
- The output is review-only JSONL with source URL, checksum, retrieval date and licence status in provenance.
- The source's immediate parent key must be present in the mapped column; no relationship is inferred from geographic names or codes.
- Input is capped at 64 MiB and 250,000 rows. Duplicate keys, unsupported entity kinds, absent required headers, or malformed metadata stop the intake.
- XLSX CI uses the pinned `openpyxl==3.1.5` dependency. CSV parsing uses the Python standard library.
- This adapter does not fetch a government file. The exact BGISP download URL, current file, checksum and reuse terms still need independent verification before a real source file is accepted.
- Every run explicitly reports database access, migration and Production import as false, and promotion_ready as false.

Example mapping file (field names are canonical targets; values are exact source headers):

    {
      "kind": "Entity Type",
      "key": "Stable Key",
      "name.en": "English Name",
      "name.bn": "বাংলা নাম",
      "parentKey": "Parent Stable Key",
      "bgispGeocode": "BGISP Geocode"
    }

Example invocation:

    python3 scripts/intake-locality-tabular.py \\
      --file=/secure/intake/bgis-geocode.xlsx \\
      --sheet="Geocode Export" \\
      --mapping=/secure/intake/bgis-column-map.json \\
      --output=/secure/preview/bgis-candidates.jsonl \\
      --publisher="Bangladesh Government / BGISP" \\
      --dataset="BGISP Division-to-Village Geocode Export" \\
      --version="download-YYYY-MM-DD" \\
      --source-url="https://exact-official-download-url" \\
      --retrieved-on="YYYY-MM-DD" \\
      --license-status=review_required

Do not use placeholder URL/version/date values. A source-specific mapping must be reviewed against the actual workbook before running it. A successful intake is not proof of source authority, currentness, licence permission, hierarchy integrity, or Production readiness.

## Preview database and Production gate

- No new Admin Preview Batch has been created yet.
- No national locality records have been imported into Production.
- Production preflight remains incomplete at the canonical locality schema stage; migrations 029–033 are not confirmed applied.
- There is no independently verified Production backup plus isolated restore evidence.
- Therefore no Production migration, DDL, DML, import, or canonical community_localities write is authorized or performed.
- A later Admin Preview Batch must use a disposable/non-production database or explicitly isolated preview tables; preserve legacy Gauripur IDs; keep source code systems separate; report unresolved relationships and ambiguous matches; and never mark uncertain or unlicensed records as verified.

## Tests

    python3 tests/national-locality-tabular-intake-test.py\n    python3 tests/national-locality-tarzst-intake-test.py
    python3 tests/national-locality-source-normalizer-test.py
    python3 tests/national-locality-jsonl-validator-test.py

All tests are offline contract tests; they do not connect to a database.
