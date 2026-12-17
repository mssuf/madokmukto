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
