# Nationwide locality source assessment — village-level candidate

Assessment date: 2026-12-14

## Decision

Keep the current `bangladesh-geocode-master.zip` preview as a limited administrative baseline only. Do not promote it as the complete nationwide locality dataset.

A second, broader candidate has been identified: the public preview release of the independent Bangladesh Location Registry maintained at:

- Repository: https://github.com/montasim/bangladesh-location-registry
- Latest snapshot inspected: `2026.08.04`
- Release: https://github.com/montasim/bangladesh-location-registry/releases/tag/data-2026.08.04

This candidate is suitable for a controlled source-evaluation and staging-import experiment, not direct production publication.

## Reported coverage in the inspected snapshot

The candidate's own `manifests/coverage.json` reports:

| Collection | Records |
|---|---:|
| Divisions | 8 |
| Zillas / districts | 64 |
| Upazilas | 495 |
| Metropolitan thanas | 105 |
| Canonical unions | 4,762 |
| Villages | 90,049 |
| Rural wards | 41,553 |
| Urban wards | 3,142 |
| Paurashavas | 329 |

These are publisher-reported snapshot counts, not independently verified counts for Madokmukto. The current release also reports 14 unresolved union rows and 14,493 National Portal village observations that are not all linked to BBS village records.

## Important data-model distinctions

The candidate separates rural and metropolitan branches:

- Rural: division → zilla → upazila → union parishad → village.
- Metropolitan: division → zilla → metropolitan thana.

It treats mauzas as cadastral areas, not as synonyms for villages. It also keeps source observations separate from canonical entities. Madokmukto must preserve these distinctions rather than flattening all locality types into one parent chain.

The candidate's sample records may have a null Bangla name. The importer must not generate Bangla spellings from English names. Missing translations must remain missing and visible for later verification.

## Provenance and licensing gate

The candidate states that it is an independent derived dataset, not a Government of Bangladesh publication or endorsement. Its code is MIT-licensed, but the underlying government-published records do not receive a blanket MIT or database licence.

The candidate's data-licensing note says each source publisher's terms govern the underlying records, and public availability alone does not grant every redistribution right. Some source pages do not state a standalone redistribution licence.

Therefore:

- Keep the source status as `review_required`.
- Preserve per-record `sourceId`, `sourceRefs`, evidence, publisher, retrieval date, and snapshot version.
- Do not copy the candidate's entire release into a public production database until the applicable source terms are reviewed.
- Do not present the dataset as an official government publication.
- Do not use its data as the sole authority for legal identity, electoral boundaries, land records, emergency routing, or other high-impact decisions.

## Required next validation before any import

1. Obtain the release asset and verify its SHA-256 against the release's `SHA256SUMS`.
2. Inspect the release manifest and JSONL schema; confirm the exact record keys and parent-reference fields.
3. Reconcile village keys and full BBS Community Series code paths against the existing locality schema without treating similar names as identity.
4. Count unresolved parents, duplicate keys, null Bangla names, unmatched portal observations, and municipality/metropolitan edge cases.
5. Run a dry-run into the existing isolated preview tables only. No canonical writes or production publication.
6. Keep every uncertain record in warning/review status with source evidence intact.

## Inspected source documents

- Repository README and release notes (snapshot and coverage claims): https://github.com/montasim/bangladesh-location-registry
- Coverage manifest: https://github.com/montasim/bangladesh-location-registry/blob/main/manifests/coverage.json
- Source manifest: https://github.com/montasim/bangladesh-location-registry/blob/main/manifests/sources.json
- Methodology: https://github.com/montasim/bangladesh-location-registry/blob/main/docs/METHODOLOGY.md
- Limitations: https://github.com/montasim/bangladesh-location-registry/blob/main/docs/LIMITATIONS.md
- Data licensing and source terms: https://github.com/montasim/bangladesh-location-registry/blob/main/DATA_LICENSE.md

## Status

Assessment documented only. No external dataset asset has been added to the repository, no preview batch has been created, no canonical locality data has been written, and Production has not been changed.


## Additional official Bangladesh sources identified — 2026-12-14

The following official government sources have now been identified for the next source-validation pass. Their existence and published descriptions are verified; no export file has yet been downloaded or schema-validated.

### Bangladesh GIS Platform (BGISP)

- Portal: https://gis.gov.bd/
- The portal describes an administrative geocode explorer from Division to Village, hierarchical map filtering, and Excel geocode download.
- It also advertises Village Name Verification, village boundaries, boundary review, and data verification.
- This makes BGISP the first-choice official source to inspect for a nationwide village-level export. The landing page is dynamically rendered and did not expose a readable export endpoint or file in the current inspection. Do not infer an API route or claim that an export has been obtained.

### Bangladesh Bureau of Statistics (BBS)

- Official code/classification page: https://bbs.gov.bd/pages/static-pages/6922dce2933eb65569e128ee
- The page labels the geographic-code dataset as extending through Union/Ward level. The page content reports a 2016 update, so it is a historical reference until a current codebook is obtained and reconciled.
- BBS e-service geocode listing: https://eservice.bbs.gov.bd/service/1?page=14
- BBS public service form: https://eservicedev.bbs.gov.bd/application/create
- The public form exposes a cascading Division → District → Upazila → Union → Mauza selection. This confirms a BBS-operated locality hierarchy interface, but it does not establish that its underlying dataset is downloadable or current.

### Source handling decision

1. Prioritize obtaining the actual BGISP Excel export and its metadata, then verify file integrity, date, field definitions, codes, and hierarchy before writing an adapter.
2. Obtain the latest BBS geocode codebook/export where available; do not treat the 2016 page as a current authoritative snapshot.
3. Compare BBS codes with BGISP and the independent registry using exact identifiers and explicit parent relations. Name similarity alone is never an identity match.
4. Keep Village, Mauza, Ward, Union, Municipality, and Metropolitan Thana as distinct entity types. In particular, a mauza must not be silently converted to a village.
5. If the official export cannot be accessed or its terms are unclear, retain it as a source lead only and keep the existing isolated Preview-only policy. No canonical writes, publication, or Production changes.


### Additional BBS geocode structure reference

A BBS-published 2026 user guide explains the standard geocode levels as Division (2 digits), Zila (2), Upazila/Thana/Pourashava/City Corporation (2), Union/Ward (2), and Mauza/Mahallah (3). Its example uses an 11-digit code through Mauza/Mahallah. This is important because the documented BBS geocode sequence does not itself establish a separate village-code segment. The platform must not manufacture a village identifier by appending digits or by treating a Mauza code as a Village code.

- BBS user guide (2026): https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/ffc348ca-0f64-4883-a727-c8a739fe1842.pdf
- BBS ECDS/BDGIS platform describes authorized shapefile and administrative-boundary downloads, but its availability and access rules must be checked per layer: https://ecds.bbs.gov.bd/Home/AboutUs
- A public BBS Geocode attachment is referenced by the DGHS Shared Health Record location-registry documentation; it is a lead for codebook retrieval, not proof that the attachment is the latest release: https://en.info.shr.dghs.gov.bd/technical-support/location-registry/

### Boundary-data cross-check (not a village-name substitute)

The HDX/OCHA Bangladesh Subnational Administrative Boundaries catalogue describes a BBS-published administrative boundary dataset with 8 divisions, 64 districts, and 507 admin-3 features (495 upazilas plus 12 city corporations), reviewed in June 2025. It is useful as a boundary-level cross-check only; it does not supply a complete village gazetteer and must not be used to fill village names or immediate parent relations.

- Dataset catalogue: https://data.humdata.org/dataset/cod-ab-bgd
- Catalogue metadata mirror: https://geodiscovery.uwm.edu/catalog/hdx-401d3fae-4262-48c9-891f-461fd776d49b

References:
- BGISP portal: https://gis.gov.bd/
- BBS geographic code page: https://bbs.gov.bd/pages/static-pages/6922dce2933eb65569e128ee
- BBS e-service geocode listing: https://eservice.bbs.gov.bd/service/1?page=14
- BBS locality selection form: https://eservicedev.bbs.gov.bd/application/create


## Official BGISP export readiness update — 2026-12-15

A fresh inspection of the official BGISP landing page confirms that the portal advertises all of the following:
- Administrative geocode exploration from Division to Village.
- Hierarchical map filtering and direct Excel geocode download.
- Village-name verification, village boundaries, boundary review, and data verification.

Source: https://gis.gov.bd/

This confirms that an official village-level export is advertised, but it does **not** confirm that a complete nationwide export is currently downloadable, that all districts are covered, or that the exported records have a stable public schema. No export file, download URL, API endpoint, or checksum has been obtained in this assessment. The adapter must not be written against guessed endpoints or fields.

A BBS-related official project progress document also reports that GIS database preparation was then underway for seven districts, with phased conversion planned for all districts, and that DLRS zone-level settlement-office Mauza lists were being reconciled with BBS Mauza records. It notes BGISP website preparation and geocode automation fine-tuning. This is a material completeness warning: portal availability must not be treated as proof of completed nationwide coverage.

Source document: https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-sid/2026/3/585b20fb-d672-441f-8695-0e5b5b2ba190.pdf

### Next execution gate

1. Obtain the actual BGISP Excel export through the portal's supported user interface; record retrieval date, selected geography/filters, file name, byte size, and SHA-256.
2. Inspect workbook sheets, headers, code formats, null rates, duplicate keys, and parent columns before mapping anything into the staging importer.
3. Establish geographic coverage by district and administrative level. Treat absent districts and absent village/ward records as unknown, not as zero or complete.
4. Compare BGISP records with BBS codebook and DLRS Mauza evidence where accessible. Keep village, Mauza, Ward, Mahallah, Union, and Municipality distinct.
5. Build a source-specific adapter only after the real workbook schema is inspected. Run it in isolated Preview tables and publish no canonical records until review and provenance checks pass.

Status remains: no official BGISP export has been acquired; no new source records have been imported; no canonical data or Production files have been changed.
