# National locality Bangla-name crosswalk

## Purpose

The national locality source archive currently provides broad English-name coverage but leaves a large number of Bangla names blank. This offline stage enriches only an existing candidate record when the entity kind, English name, and complete ancestor-name path match exactly and uniquely against a pinned reference gazetteer.

## Pinned reference

- Repository: https://github.com/oritromax/bangladesh-map
- Commit: `d002753338fc81b36df801ce2178cd73073b4d2b`
- File: `data/gazetteer/units.csv`
- Source manifest: `sources/manifest.json`
- Bangla-name upstream: `nuhil/bangladesh-geocode`, MIT licence.
- Administrative pcodes / boundaries: BBS source via OCHA/HDX COD-AB v03, CC BY-IGO.
- Attribution is retained in each enriched record's `sourceRefs`; the OCHA/BBS pcode is kept in a separate `externalCodes` namespace and is never relabelled as a BBS geocode.

## Matching and safety rules

- Match by same entity kind + exact normalized English name + complete ancestor path.
- No name-only join, fuzzy matching, transliteration, inferred Bangla spelling, or parent inference.
- Ambiguous and unmatched candidates remain unchanged and are reported.
- Existing non-empty Bangla names are never overwritten.
- The stage adds no locality entities and deletes none.
- The stage does not alter legacy Gauripur identifiers or records.
- The script is offline-only: no database access, migrations, canonical writes, or Production import.
- The final validation must remain non-promotion-ready until all source terms, codes, hierarchy, ward coverage, and quality blockers are independently cleared.

## Known limitations of this reference

The source repository documents that Bangla names are complete for divisions, districts, and upazilas; approximately 96% of unions have a Bangla name; paurashavas and wards have no Bangla names in this source. Its level-4 union/paurashava/ward boundaries are from the 2015 BBS release, and 417 unions are re-parented to current upazilas using spatial overlap. About 148 union names did not join to a Bangla name. These records must not be treated as fully authoritative current administrative relationships. The crosswalk deliberately uses the full parent path and exact name, and does not attempt to resolve those unmatched records.

## Next data work

1. Obtain authoritative current Bangla ward and paurashava names from respective local government authorities / BBS Small Area Atlas.
2. Verify current BGISP downloadable geocode coverage and source-specific reuse terms.
3. Reconcile union code collisions and 21 special-area parent references.
4. Review the crosswalk report and remaining validation blockers before creating any Admin Preview batch.

## BBS geocode and Small Area Atlas references

- BBS Small Area Atlas (Mymensingh Zila, June 2017): https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/0486cf07-23e8-4592-a28f-81f5053ccc1c.pdf
- BBS Small Area Atlas (Tangail Zila, June 2017): https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/50f69e1e-1a9f-463a-975a-a9e09b37345e.pdf
- BBS describes its standard geographic coding hierarchy as division, zila, upazila/thana/paurashava/city corporation, union/ward, and mauza/mahalla. The guide explains the 11-digit geocode composition. These 2017 atlas volumes are authoritative historical references, not proof that every boundary/name is current today.
- BGISP (https://gis.gov.bd/) advertises a Division-to-Village administrative boundary/geocode Excel download and a village-name verification function. Current download files and reuse terms must be recorded by exact URL, retrieval date, checksum, and licence before promotion.
- DGHS Location Registry documentation (https://en.info.shr.dghs.gov.bd/technical-support/location-registry/) describes a BBS code hierarchy including division, zilla, upazila/thana, union/ward, mauza/mahalla, village, and RMO. Its attached historical workbook is a reference lead, not a substitute for a current BGISP/BBS source.

## Integrity triage and quarantine

- The 21 records whose parent key is an excluded `cantonment:` or `forest-range:` entity are retained verbatim in a separate special-area review JSONL. They are not silently re-parented and are not part of the canonical candidate list until an authoritative administrative parent is confirmed.
- All source observations remain available in the unfiltered artifact; the triage report explicitly records zero lost, re-parented, or modified records.
- Duplicate source-code owners are emitted to a separate conflict report. Conflicting entities remain in the canonical candidate data and the validator continues to block promotion until an authoritative correction is reviewed.
- The currently observed National Portal code collision (45393677) between Shahbajpur and Sharifpur is therefore not hidden or auto-corrected.
