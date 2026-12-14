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
