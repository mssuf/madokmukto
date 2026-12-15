# BGISP and BBS geocode integration notes

## Official source roles

- BGISP: https://gis.gov.bd/ — the official portal advertises Division-to-Village hierarchical filtering, map selection, Excel geocode download, and village-name/boundary verification. The application must use a file actually exported through the portal; no undocumented API endpoint is assumed.
- BBS geographic-code page: https://bbs.gov.bd/pages/static-pages/6922dce2933eb65569e128ee — the page lists geographic codes through Union/Ward and was last updated in 2016, so it is a historical code-list reference, not proof of a current snapshot.
- BBS 2026 User Guide: https://objectstorage.ap-dcc-gazipur-1.oraclecloud15.com/n/axvjbnqprylg/b/V2Ministry/o/office-bbs/2026/4/ffc348ca-0f64-4883-a727-c8a739fe1842.pdf — documents Division(2) + Zila(2) + Upazila/Thana/Pourashava/City Corporation(2) + Union/Ward(2) + Mauza/Mahallah(3). The documented example is 11 digits through Mauza/Mahallah.

## Implementation rules

1. Treat BBS and BGISP as distinct code systems. Preserve the source system next to every code; never concatenate or overwrite codes from different publishers.
2. Store codes as strings, not integers, to preserve leading zeroes.
3. Recognize BBS administrative types at the third segment: Upazila, Thana, Pourashava/Municipality, and City Corporation. Keep metropolitan thana distinct from upazila.
4. The BBS guide's 11-digit example ends at Mauza/Mahallah. It does not define a separate Village segment in that scheme. Village IDs must therefore come from a verified BGISP/source-native identifier or another explicitly documented codebook; do not append invented digits.
5. Use the real BGISP Excel export only after recording the retrieval date, selected geographic scope, workbook name, SHA-256, sheet names, headers, and source terms.
6. Import through the existing isolated preview tables. Parent relations, code lengths, duplicate keys, coverage and source terms must be checked before any canonical publication.
7. Existing Public Website and Admin visual design remain unchanged. The public cascading selector uses the canonical locality registry only; unreviewed source candidates are never exposed.

## Current limitation

The BGISP portal advertises the export workflow, but this repository does not yet contain a retrieved BGISP workbook or a verified public API schema. The integration therefore provides official-source guidance and strict source/code validation, not a fabricated live API connection. A real BGISP workbook must be acquired through its supported UI before a source-specific workbook parser is enabled.
