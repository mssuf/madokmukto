# National locality source intake — Bangladesh

## Target hierarchy

The primary target is a verified nationwide registry, not a Gauripur-only list:
- Division → District → Upazila / Thana / City Corporation / Paurashava.
- Rural: Upazila → Union → Ward / Mauza / Village.
- Urban: City Corporation / Metropolitan Thana / Paurashava → Ward → Mahalla.
- Village, Mauza, Ward and Mahalla remain distinct types. Preserve the source's actual immediate-parent relation.

## Source priority and provenance

1. Bangladesh GIS Platform (BGISP): https://gis.gov.bd/ — its portal advertises Division-to-Village geocode filtering, Excel download and village-name verification.
2. Bangladesh Bureau of Statistics (BBS): https://bbs.gov.bd/ — obtain the latest dated geocode/codebook and field definitions; do not assume an older page is current.
3. BBS/OCHA administrative boundaries: https://data.humdata.org/dataset/cod-ab-bgd — boundary cross-check only, not a village gazetteer.
4. Independent derived datasets are candidates only. Preserve the immediate publisher, upstream source references, release version and source-specific terms. Never label a derived dataset as a direct government export.

## Read-only source intake

Keep original source files outside the public document root and out of Git. Record publisher, dataset title, retrieval date, version, source URL and license/terms evidence. Run:

`python3 scripts/inspect-locality-source.py --file=/secure/path/source.xlsx`

The inspector supports UTF-8 CSV, JSONL/NDJSON and non-macro XLSX. It reports SHA-256, size, sheet/column metadata or JSONL kind/field counts. It does not emit record values, alter the source, access the database or import data. It rejects legacy XLS, encrypted, unsupported and oversized files.

After inspecting the exact official export headers and codebook, create a source-specific mapping into the normalized JSONL contract documented in `docs/nationwide-locality-import-runbook.md`. Then use the existing CLI preview importer with `license=review_required` until source-specific reuse permission is documented.

## Validation gates

- Treat BBS, BGISP and source-native identifiers as separate code systems; preserve leading zeroes.
- Do not invent missing Bengali names, village codes, coordinates or parent relationships.
- A BBS code documented through Mauza/Mahallah does not automatically define a Village code.
- Keep metropolitan thana, city corporation, paurashava, union, ward, mauza, village and mahalla distinct.
- Retain uncertain records as warning/review candidates; name similarity is not identity.
- Reconcile Gauripur legacy rows using stable identifiers and reviewed parent relations. Never replace IDs referenced by household or issue records.
- Preview batches remain isolated. No canonical write, production publication or legacy-row replacement is part of source intake.

This inspector is a metadata gate, not a source adapter or an assertion that any national dataset has been obtained or imported.


## Independent village-level candidate (not an official government publication)

The public release `data-2026.08.04` from https://github.com/montasim/bangladesh-location-registry advertises a broader government-source-derived registry, including villages, rural/urban wards, metropolitan thanas and paurashavas. Its JSONL archive metadata lists 8,825,445 bytes and publisher-declared SHA-256 `a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f`.

The publisher's manifests report 90,049 villages, 41,553 rural wards, 3,142 urban wards, 105 metropolitan thanas, 4,762 unions and 14 unresolved union rows. These are snapshot claims, not independently verified counts. The publisher explicitly describes the project as independent, not a Government of Bangladesh publication or endorsement. Its code MIT licence does not grant blanket rights over underlying government data; source-specific terms remain applicable.

The release archive has not been downloaded or checksum-verified here. The current inspector supports CSV, JSONL/NDJSON and XLSX, not `.tar.zst`. Treat this release as a candidate for source evaluation and isolated preview only. Do not promote it to Production until the archive digest, actual payload, source-level provenance, source terms, unresolved relationships and existing Gauripur records have been independently reconciled.
