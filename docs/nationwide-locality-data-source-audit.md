# Nationwide locality source audit — Bangladesh GeoCode

## Audited input

- Supplied archive: `bangladesh-geocode-master.zip`
- Repository snapshot inside archive: `bangladesh-geocode-master`
- Upstream source manifest retrieval timestamp: `2026-11-11T15:49:47+00:00`
- BBS/HDX metadata modified: `2026-08-14`
- BBS/HDX dataset date range recorded in the manifest: `2023-05-21` to `2025-06-01`

This audit describes the contents of the supplied archive only. It is not a claim that the archive is a complete or current official register of every locality in Bangladesh.

## Records present in the generated CSV files

| Data layer | Rows in archive |
|---|---:|
| Divisions | 8 |
| Districts | 64 |
| Upazilas | 495 |
| Unions | 4,540 |
| City corporations | 12 |
| Post offices / postcodes | 1,349 |

The CSV files are headerless. Their field order is documented in the archive README. Parent references in the generated files use source-local numeric IDs; they must be resolved into parent relationships before import. The `bbs_code` values are the preferred external identifiers when present.

## Union matching and exclusions

The archive's own build report records:

- 4,390 of the 4,540 union rows matched to a BBS code.
- 150 legacy union rows retained without a BBS code.
- 172 BBS-only union reference points excluded from automatic publication because the source layer is described as 2011-census vintage and may reintroduce merged or abolished unions.
- 315 lower-confidence matches (similarity below 0.9) listed for human review.

These groups must not be silently combined or represented as equally verified. Rows without a BBS code need a stable source-specific key and a pending/unverified status if retained as candidates. The 172 excluded BBS-only points require separate review before any import.

## Important coverage gap

The supplied archive contains no generated nationwide datasets for:

- Rural or urban wards
- Villages
- Mouzas
- Mahallas / neighbourhoods

The archive README lists only divisions, districts, upazilas, unions, city corporations and postcodes. Therefore, this archive cannot by itself populate the requested nationwide village/mouza/mahalla registry. Those layers require separate sources and reconciliation. Postal thana names must not be treated as administrative upazilas or metropolitan thanas without independent verification.

## Provenance and licensing

The archive repository includes an MIT license. Its source manifest identifies:
- BBS administrative boundary/geocode source distributed through HDX as CC BY-IGO.
- GeoNames postal-code data as CC BY 4.0.

The project must retain source attribution and source-specific license metadata. The repository's MIT license does not replace the licenses of the underlying datasets.

## Import policy

1. Import only after source IDs, parent IDs, BBS codes, names and duplicate checks have been validated.
2. Preserve the source publisher, source record key, dataset version, source URL/title and verification note for every imported row.
3. Do not overwrite existing locality IDs or household/issue references.
4. Do not promote the 150 no-BBS union candidates or low-confidence matches to verified solely because they occur in this archive.
5. Do not auto-add the 172 BBS-only union points without review.
6. Keep village, mouza and mahalla as separate locality types and load them only from sources that actually contain those records.
7. Run import preview, parent-integrity checks and duplicate reports before an authorized production import.

## Reproducibility

The archive documents a pipeline under `pipeline/` with source snapshots, a manifest, manual overrides, a stable ID registry and reports. Generated files should be regenerated through that pipeline rather than hand-edited. This audit should be revised whenever a newer upstream snapshot is evaluated.
