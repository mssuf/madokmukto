# Nationwide locality import preview runbook

## Purpose and safety boundary

The nationwide source pipeline is a review-first workflow. It stores source records in `locality_import_candidates`; it does not insert, update, deactivate, or delete rows in `community_localities`. There is deliberately no one-click publish action in this phase.

The canonical locality registry remains the only source used by public forms. A preview batch is not visible as a verified address and must not be treated as one.

## Source priority and provenance

1. Prefer current Bangladesh Government publisher exports, especially the Bangladesh GIS Platform geocode download and BBS geocode/census publications.
2. Keep each source publisher, dataset title, retrieval/version date, source URL, file SHA-256 and license decision with its batch.
3. A derived dataset's publisher must be recorded as the actual immediate publisher. Preserve underlying government evidence in each record's `sourceRefs`; do not relabel a derived snapshot as a direct BBS export.
4. The independent `address-bd-data` / Bangladesh Location Registry snapshot dated 2026-08-04 reports 90,049 villages and 14,493 National Portal village observations. It is not a Government of Bangladesh publication. Its own license notice says source-specific terms apply and that public availability does not itself grant universal redistribution rights.
5. Do not assume village observations are reconciled to BBS village records. Do not infer a separate mouza row from a village record's nested `mauza` name/code attribute. A mouza must have its own source record and evidence before it is represented as a separate locality.
6. Never invent Bengali names, parent links, BBS codes, wards, coordinates or missing records. Unsupported entity kinds remain invalid in preview until a deliberate schema/source adapter is written.

## Supplied Bangladesh GeoCode package: source-specific review

The supplied `bangladesh-geocode-master.zip` contains the reproducible Bangladesh GeoCode package. Its package code is MIT-licensed (copyright notice must be retained), but the underlying datasets retain their own source licenses and attribution. Its own README identifies BBS geocodes distributed through UN OCHA HDX under CC BY-IGO for divisions, districts, upazilas, city corporations and matched union reference data; the legacy union list is described as collected from the national portal, Wikipedia and map sources. Do not treat the package's MIT code license as a blanket license for every embedded source record.

The supplied build report records:
- 8 divisions, 64 districts, 495 upazilas, 12 city corporations and 4,540 unions.
- 4,390 union rows matched to BBS codes; 150 legacy union rows retained without BBS codes.
- 315 low-confidence name matches across both unions and upazilas; these must remain warning candidates, not silently become verified records.
- 172 BBS-only union points intentionally excluded by the package maintainers because the BBS union layer is 2011-census vintage and may contain merged/abolished units.

The prepared JSONL adapter preserves per-record `sourceRefs`, and adds `qualityFlags` / `matchQuality` for the 315 low-confidence matches and 150 unions without BBS codes. The preview importer turns these into `warning` candidates. These records must not be promoted solely because a BBS code exists or a name appears similar.

For this package, record the immediate publisher as `Bangladesh GeoCode package maintainers`, dataset as `Bangladesh GeoCode derived administrative geocode`, version/retrieval label as `2026-11-11`, and source URL as `https://github.com/nuhil/bangladesh-geocode` (the source archive URL, when available, should also be recorded in the batch evidence). Keep `license_status=review_required` until the organization records approval of the applicable source terms and required attribution.

## Normalized JSONL adapter contract

The CLI accepts UTF-8 JSONL: one entity object per line, not a collection envelope. Each line should contain:

- `key`: stable publisher/source record key.
- `kind`: supported locality kind (`division`, `zilla`, `district`, `upazila`, `city-corporation`, `municipality`, `paurashava`, `union`, `ward`, `mouza`, `mauza`, `village`, `mahalla`, `neighbourhood`).
- `name.en` and/or `name.bn`.
- `relations.parent.key`, `relations.administrativeArea.key`, `relations.localArea.key`, or the appropriate source relation key such as `divisionKey`, `zillaKey`, `upazilaKey`, `unionKey`, `municipalityKey`, `cityCorporationKey`, `wardKey`, or `mouzaKey`.
- Optional source code fields such as `bbsCode`, `nationalPortalBbsCode`, or `communitySeriesBbsCode`.
- `sourceRefs` identifying the evidence records.

Do not merge unlike code systems. Preserve the complete original record in the preview candidate payload for later review.

## Independent Address BD release adapter notes

The inspected `data-2026.08.04` release manifest reports 23 collections and 346,880 total records across its assets. The JSONL builder creates a separate path for each source collection under `jsonl/`, mirroring the `entities/`, `facts/`, `national-portal/`, `official-source/`, `reports/`, and `review/` directories. It is not one flat locality-only file.

**Never pass the whole JSONL archive or concatenate every collection into the locality importer.** Fact rows, source observations, demographic rows and review rows are not canonical locality entities. Only inspect candidate files under `jsonl/entities/`; preserve other collections as evidence/review material, not locality rows.

The source entity schema uses a discriminated `kind` and `relations`. For a village, `relations.administrativeArea` can point to its upazila while `relations.localArea` points to its union (or another local-area kind). The immediate parent is the local-area key when present. The Madokmukto adapter therefore resolves village/ward/mouza/neighbourhood local-area relations before administrative ancestors, and also checks type-specific direct keys such as `unionKey`. It must never attach a village directly to its upazila when a union key is available.

The release schema also describes a separate metropolitan-thana branch. A metropolitan thana is not a city corporation, union, ward, or village. Since the current Madokmukto locality enum does not provide a verified metropolitan-thana type, those records must remain unsupported/review candidates; do not map them to another type. Likewise, a nested `mauza` attribute on a village record is not a standalone mauza entity.

The JSONL builder creates one JSONL file for each JSON collection that has a `records` array. Before staging import, list the archive's actual `jsonl/entities/` filenames, confirm their `entityType`/record `kind`, then create a filtered entity-only JSONL stream in parent-reference-complete scope. Preserve source collection filenames and the original release checksum in the batch evidence. Do not invent a filename or assume every entity collection is supported.

The release's publisher-reported verification manifest says `valid=true`, 95,495 canonical entity keys, and no verification errors; it also warns that National Portal village observations are not all machine-readable/reconciled and some police rows remain observations. These are upstream claims, not a substitute for Madokmukto-side checksum, schema, hierarchy, duplicate, and source-term review.

The release manifest inspected from the repository reports:
- Version: `2026.08.04`
- JSONL archive: `address-bd-data-2026.08.04-jsonl.tar.zst`
- Size: 8,825,445 bytes
- SHA-256: `a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f`

The binary asset itself has not yet been downloaded and checksum-verified in the Madokmukto build environment. Do not claim it has been imported or validated locally.

## Importer safeguards added

- Immediate-parent resolution is now source-aware: village local-area/union relationships take precedence over upazila ancestors.
- Direct relation keys can be read from either the `relations` object or the entity record, matching the upstream documented variants.
- Explicit `parentKey` and `relations.parentKey` remain supported.
- Name limits are checked as Unicode characters against the 180-character database columns, rather than using UTF-8 byte length.
- Parent-type validation remains mandatory; missing or unsupported parents are not guessed.

## Build a preview batch

Run from the repository root on a secured server CLI after Migration 030 has been applied. Keep the source file outside the public document root and do not place credentials in command arguments.

```sh
php scripts/locality-import-preview.php \
  --file=/secure/path/bangladesh-localities.jsonl \
  --publisher="Actual source publisher or derived dataset publisher" \
  --dataset="Dataset title" \
  --version="YYYY.MM.DD" \
  --url="https://publisher.example/source-page" \
  --license=review_required \
  --actor=SUPER_ADMIN_ID
```

Use `internal_preview_only` only when the organization has documented permission for that internal processing. Use `redistribution_approved` only after source-specific reuse terms have been checked and recorded. The default is `review_required`.

The importer streams the file line by line, calculates SHA-256, checks supported locality types and parent keys, flags repeated source keys and same-name/same-parent collisions, and stores a batch summary. A malformed line is retained as an invalid candidate so the preview count does not silently omit it.

## Review

Open Admin → প্রতিষ্ঠান → জাতীয় এলাকার ডেটা যাচাই. Access is restricted to Super Admin. The page:

- lists the latest 20 batches;
- displays source, version, checksum and license status;
- paginates candidate records 50 at a time;
- filters valid, warning, invalid and duplicate candidates;
- never exposes the raw JSON payload as HTML and never writes to the canonical registry.

## Public performance

Public forms no longer embed the complete locality table in the homepage response. They request:
- the 8 division rows initially;
- district rows only after a division is selected;
- upazila/city-corporation rows only after a district is selected;
- union/municipality rows only after an upazila is selected;
- village/mouza/mahalla and ward rows only after the final administrative area is selected.

Each API response is bounded. The public picker does not fetch the national 90,000-row list at page load. The selected-area descendant query is capped at 1,000 rows; a truncated response is visibly identified and must be addressed with pagination before a source that exceeds this bound is published.

## Not yet authorized by this preview workflow

- No candidate-to-canonical import action.
- No automatic promotion to `verified`.
- No overwrite or deletion of existing locality IDs or linked household/issue records.
- No use of a third-party derived snapshot as the sole authority for legal, land, electoral or service-eligibility decisions.

A separate reviewed import migration/command, explicit approval, backup and parent-integrity report are required before canonical rows can be changed.
