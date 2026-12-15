# National dataset intake and isolated preview — 2026-12-15

## Current verified state

- The 5,119-row bangladesh-geocode-preview.jsonl is an earlier administrative-only snapshot: 8 divisions, 64 districts, 495 upazilas, 4,540 unions and 12 city corporations. It has no national ward or village records.
- The broader independent Bangladesh Location Registry release data-2026.08.04 advertises a JSONL .tar.zst asset of 8,825,445 bytes and publisher-declared SHA-256:
  a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f.
- Publisher manifests advertise 346,880 records across 23 collections, including 90,049 villages, 41,553 rural wards and 3,142 urban wards. These are publisher claims, not independently verified counts.
- The archive itself has not yet been downloaded or digest-verified in this project environment. This document does not claim that a new preview batch exists.

## Safe archive intake

The new scripts/intake-locality-tarzst.py utility:

1. Requires an operator-supplied archive and the expected 64-character SHA-256.
2. Verifies the archive digest before starting decompression.
3. Uses the local zstd executable without a shell.
4. Streams the tar archive and accepts only regular JSONL/NDJSON members.
5. Rejects traversal/absolute paths, links, devices, unsupported entries, excessive members, oversized files, expanded data, long lines and record counts.
6. Writes combined JSONL to a caller-selected existing private directory, never extracting archive paths.
7. Emits a summary only and makes no network or database calls.

Example after obtaining the release asset through an approved source:

    python3 scripts/intake-locality-tarzst.py \
      --archive=/secure/intake/address-bd-data-2026.08.04-jsonl.tar.zst \
      --expected-sha256=a2121917f5303560add8a4d11b404f4b0b8fcb457f926637163441906695308f \
      --output=/secure/preview/national-localities.jsonl

The archive limit is 32 MiB and the expanded JSONL limit is 256 MiB. The output directory must already exist and the output file must not exist. Install the system zstd executable in the isolated runner; do not install or execute archive content.

Then run the existing offline validator:

    python3 scripts/validate-locality-jsonl.py \
      --file=/secure/preview/national-localities.jsonl

The validator's report is a data-quality gate, not a database import authorization. Review source provenance and reuse terms independently. Keep unknown or unlicensed source records at review_required.

## Preview database gate

The current production database preflight is incomplete at the canonical locality schema stage. Migrations 029–033 remain gated/unapplied, and there is no independently verified production backup plus isolated restore evidence. Therefore this phase must not run SQL migrations, insert/update/delete, or write to canonical community_localities.

A later isolated Preview Batch integration must:
- use a disposable/non-production database or explicitly isolated preview tables;
- preserve legacy Gauripur records and IDs;
- retain source publisher, source record key, dataset version, source URL, source-specific license and validation status;
- reconcile BBS, BGISP, National Portal and source-native identifiers without conflating code systems;
- report duplicate keys/codes, missing Bengali names, unresolved parents and ambiguous Gauripur matches;
- never mark uncertain or source-terms-unapproved records as verified;
- show the resulting batch and counts in Admin only after the preview transaction is complete.

## Tests

    python3 tests/national-locality-tarzst-intake-test.py
    python3 tests/national-locality-jsonl-validator-test.py

The archive-intake tests cover path traversal rejection and ensure digest mismatch is rejected before decompression. Full archive verification remains pending until the release bytes are available.
