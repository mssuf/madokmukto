# National locality dataset validation report — 2026-12-15

## Dataset inspected

The Library file `bangladesh-geocode-preview.jsonl` was inspected read-only. It is a derived normalized preview, not a direct BGISP export and not a current official BBS geocode dump.

- File size: 4,036,160 bytes
- SHA-256: `1f1feea98fea7f58fdb49acfec5bebec8104ad4adc2bcd32660e65e1731cb6b2`
- Records: 5,119
- Types: 8 divisions, 64 districts, 495 upazilas, 12 city corporations, 4,540 unions.
- No ward, village, mauza, metropolitan-thana or paurashava rows are present.
- All 5,119 records have a stable key, Bengali and English names, and source references.
- All immediate parent references resolve and match the allowed parent type in this snapshot.
- No duplicate record keys, duplicate BBS code values, or missing parent links were found in this offline pass.
- 315 records carry `low_confidence_name_match` (298 unions, 17 upazilas).
- 150 union records carry `legacy_without_bbs_code`.
- 4,390 union records have a `bbsCode`; 150 do not.

## Provenance interpretation

The record-level references identify the Bangladesh GeoCode package maintainers as the immediate derived publisher, with BBS administrative-boundary observations distributed through UN OCHA HDX as a separate source reference. The data's MIT and CC BY-IGO references must be evaluated per source and per record. Do not interpret the derived package's code license as blanket permission to redistribute all embedded data.

The `bbsCode` values in this file are source codes as supplied by this derived package. They must not be silently relabelled as the numeric BBS Geocode segments or merged with BGISP/native code systems.

## Production decision

**Not ready for a complete nationwide Production import.** This file covers administrative levels only through Union and is missing Ward and Village (as well as other urban/rural sublevels). It also contains 465 quality-flagged records that require source reconciliation or explicit review. A complete national public picker cannot be declared complete from this snapshot.

This snapshot may be considered for a separately scoped administrative-level preview after source terms, currentness, parent relationships and legacy Gauripur reconciliation are reviewed. It must not replace the canonical locality registry or be promoted to verified records automatically.

## Automated validator

`scripts/validate-locality-jsonl.py` performs offline JSONL integrity checks for keys, type hierarchy, parent references/cycles, source-reference completeness, duplicate code/name groups and required type coverage. It emits summary counts only and never prints record values, connects to a database or modifies the input.

Example:

```sh
python3 scripts/validate-locality-jsonl.py --file=/secure/path/bangladesh-geocode-preview.jsonl
```

The default required coverage includes division, district, upazila, union, ward and village. A report can pass record-integrity checks while still setting `promotion_ready=false` because required levels, source-term approval or quality review remain incomplete. This is a readiness report only, not authorization to import into Production.


## Broader independent candidate identified — release 2026.08.04

A separate independent project, [Bangladesh Location Registry](https://github.com/montasim/bangladesh-location-registry), publishes a broader government-source-derived snapshot. Its release metadata and manifests were inspected through the public GitHub repository API on 2026-12-15. These are publisher-reported claims, not an independent validation of the binary release asset.

- Release: `data-2026.08.04`, published 2026-08-04.
- JSONL archive: `address-bd-data-2026.08.04-jsonl.tar.zst`, 8,825,445 bytes.
- Publisher-declared SHA-256: `a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f`.
- Release manifest reports 23 collections and 346,880 records.
- Coverage manifest reports 8 divisions, 64 zillas, 495 upazilas, 105 metropolitan thanas, 4,762 unions, 12 local special areas and 90,049 villages; it also reports 41,553 rural wards, 3,142 urban wards and 329 paurashavas as facts/collections.
- Publisher verification manifest reports 95,495 entity keys, `valid=true`, zero errors, and warnings about incomplete/unstructured National Portal village pages and unreconciled police observations.
- Coverage manifest reports 14 unresolved union rows and 14,493 National Portal village observations that are not all linked to BBS village records.

**This is not a Government of Bangladesh publication or endorsement.** The project states that it is an independent derived dataset. Its code is MIT-licensed, but the underlying government records remain governed by each source publisher's terms; several sources do not state a standalone redistribution licence. Keep source status as `review_required` and do not publish this candidate to Production until source-specific terms and intended reuse are cleared.

The release asset itself has not been downloaded or checksum-verified in this environment. The advertised checksum is recorded as a retrieval target only. The current source inspector does not accept `.tar.zst`; do not feed a compressed archive to it or assume the archive is valid based only on the manifest. A future source-specific archive intake must verify the SHA-256 first, safely inspect archive members without path traversal or extraction into the public document root, then validate the actual JSONL payload.

### Candidate decision

This independent release is the best broader candidate for a controlled **source-evaluation / isolated preview** because it advertises village and ward coverage missing from the 5,119-row administrative preview. It is not yet eligible for Production import: the release asset has not been obtained and independently verified, 14 union records remain unresolved, 14,493 portal village observations are not all linked to BBS villages, and source-specific reuse terms remain open. It must not be described as an official BBS/BGISP dataset.
