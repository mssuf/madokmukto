# Bangladesh Locality Data — Source Register

**Status:** Research baseline only; not an approved import source  
**Reviewed:** 2026-12-19  
**Repository baseline:** `52ba1a38e61cf1c557bd8306fdca14e74f315044`  
**Production impact:** None. No dataset was downloaded, staged, imported, or written to a database during this work.

## Purpose

Record candidate sources for Bangladesh administrative/locality reference data before any staging or canonical import. A source being publicly visible does **not** establish its reuse license, completeness, currentness, or suitability for the Foundation's locality hierarchy.

## Candidate source register

| ID | Publisher / provider | Candidate material | Observed coverage / hierarchy | Version and dates observed | License / reuse status | Current decision |
|---|---|---|---|---|---|---|
| BGISP-01 | Bangladesh GIS Platform (BGISP), Government of Bangladesh | Administrative Boundary Data / Geocode portal; portal describes Division-to-Village filtering and Excel geocode download | Portal advertises administrative hierarchy and village-name verification; exact downloadable levels/counts have not been independently inspected | Live portal observed 2026-12-19; export version not captured | **Unverified.** Obtain dataset-specific terms/permission and metadata before reuse | Preferred official discovery point; do not import yet |
| BBS-01 | Bangladesh Bureau of Statistics (BBS) | Small Area Atlas and its User Guide | Guide describes Zila → Upazila → Union → Mauza/Mahallah, plus Paurashava/Ward maps; village-level coverage is not established by the inspected guide. It states spatial boundaries were obtained from Survey of Bangladesh (SoB) and DLRS | The accessible guide is an atlas publication; exact edition/publication date and data vintage must be recorded from the downloaded artifact | **Unverified.** No dataset-specific reuse license confirmed in the inspected guide | Reference for hierarchy and provenance; not a current canonical code list without further validation |
| OCHA-COD-AB-BGD-03 | OCHA Regional Office for Asia and the Pacific / OCHA Field Information Services; metadata identifies BBS as publisher; HDX as provider | Bangladesh Subnational Administrative Boundaries (COD-AB) | Catalog record describes ADM1: 8 divisions; ADM2: 64 districts; ADM3: 507 features comprising 495 upazilas and 12 city corporations. ADM4 coverage is not established by this record | Version 03; catalog metadata says reviewed 2025-06-01 and last edited before publication 2025-06-01; temporal coverage 2023–2025 | **Unresolved.** An indexed RIMES mirror reports “No License Provided”; verify license on the authoritative HDX resource page and with provider before reuse | Comparison candidate only; do not treat as official/current or import until license and source artifact are verified |

## Source links and evidence

1. **BGISP portal:** https://gis.gov.bd/  
   The portal describes itself as Bangladesh's centralized national GIS platform and advertises administrative geocode downloads and village-name verification. The portal landing page alone does not prove a particular export's version, license, checksum, or completeness.

2. **BBS Small Area Atlas User Guide:** https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/ffc348ca-0f64-4883-a727-c8a739fe1842.pdf  
   The guide describes the administrative map hierarchy and attributes spatial boundary sourcing to Survey of Bangladesh and the Department of Land Records and Surveys. The inspected guide documents Mauza/Mahallah, not a separate Village level. Confirm the exact atlas edition and its terms from the artifact before relying on it.

3. **OCHA / HDX COD-AB Bangladesh:** https://data.humdata.org/dataset/cod-ab-bgd  
   Search-indexed catalog metadata describes the version 03 administrative boundary dataset and its ADM1–ADM3 counts. The HDX page could not be independently opened during this review; the license and downloadable artifact therefore remain unverified.

4. **RIMES CKAN catalog mirror:** https://ckan.rimes.int/dataset/bangladesh-subnational-boundaries  
   This mirror lists tabular gazetteer and geodatabase resources and reports “No License Provided.” It is corroborating catalog evidence, not a substitute for the authoritative provider's license statement.

## Required evidence before a source can be approved

For every exact downloaded file or API export, record:

- Stable source ID and exact source/resource URL.
- Publisher, data custodian, distributor, and contact/attribution requirements.
- Dataset title, version/release identifier, publication date, effective date, and retrieval timestamp (UTC).
- Exact artifact filename, media type, byte size, and SHA-256 checksum calculated from the received bytes.
- License name, license URL, attribution text, redistribution/modification permissions, and evidence that the license applies to this exact resource. If unclear, mark **BLOCKED — license clarification required**.
- Geographic levels, feature counts, code fields, language/script, coordinate reference system (if spatial), and known omissions.
- Parent-code relationships and the source's rules for renamed, split, merged, or retired areas.
- Provenance for each transformed field and a reproducible transformation/import script revision.

Do not fill version, checksum, counts, or license fields from estimates or from a different mirror/file.

## Comparison and validation plan

1. Acquire only exact artifacts whose terms permit the intended review; preserve the original bytes read-only.
2. Compute SHA-256 locally from each artifact and retain the checksum with retrieval metadata.
3. Normalize names for comparison without overwriting original Bangla/English labels or source codes.
4. Compare Division, District, Upazila/City Corporation, Union, Ward, Mauza/Mahallah, and Village levels only where the source actually supplies them. Treat Village coverage as unverified for BBS-01 unless the exact atlas artifact supplies separate evidence. Do not infer missing levels.
5. Check duplicate codes, duplicate names within a parent, orphan parent codes, invalid parent-child transitions, and name/code changes between versions.
6. Separate city corporations, paurashavas, metropolitan thanas, rural unions, wards, mauzas, and villages according to verified source definitions; do not collapse unlike administrative types.
7. Produce a discrepancy report with source IDs and row-level provenance. Human review is required for ambiguous matches.
8. Stage approved candidates only in isolated preview/staging storage. No canonical Production writes are permitted by this document.

## Release and safety gates

- This register is documentation, not a dataset approval, license grant, backup attestation, or migration authorization.
- Do not import a candidate into canonical locality tables until source/license review, coverage comparison, hierarchy validation, staging QA, and a separate explicit Production-change approval are complete.
- Any Production database change additionally requires independently verified backup and isolated restore evidence under the repository's backup/restore policy.
- Never place credentials, private contact details, production-derived personal data, or unredacted operational evidence in this register.

## Open evidence tasks

- [ ] Capture the exact BGISP downloadable resource URL, file/version metadata, terms, and checksum.
- [ ] Confirm the exact BBS atlas edition and its data vintage; locate the corresponding current official code list and applicable reuse terms.
- [ ] Inspect the authoritative HDX COD-AB page/resource metadata and obtain the exact license text applicable to each artifact.
- [ ] Download only after reuse terms are confirmed; calculate and record file-specific checksums and feature counts.
- [ ] Build a versioned source-to-canonical comparison report; keep all findings in staging/preview.
