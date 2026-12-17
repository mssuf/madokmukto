# National Location Audit — Interim

## Source/code evidence
- Migrations 029, 030 and 031 define nationwide hierarchy/provenance, isolated import preview and separate BBS/BGISP code-system fields.
- Migration 030 stages candidate rows in `locality_import_batches` and `locality_import_candidates`; runbook states preview candidates do not alter canonical `community_localities`.
- Admin preview page reads candidates in pages of 50.
- Source validator contract tests cover checksum, duplicate candidates, parent resolution, provenance, BBS code handling and no canonical-table writes.

## Confirmed gaps
- Public API responses are capped at 1,000 rows and expose `truncated`; there is no continuation cursor/page contract in the inspected endpoint.
- Public picker still has legacy root fallback behavior; a single shared Public/Admin picker contract is not yet established.
- Prior source assessment identified unresolved code/parent reconciliation and missing canonical urban ward/city coverage in the candidate dataset.
- No evidence in this audit confirms a nationwide preview batch or nationwide locality records imported into Production.

## Database boundary
No production DB was queried or changed. Migrations 029/030/031 are not confirmed applied in Production.

## Result
**FAIL against the requested complete national-system criteria** until shared picker/API pagination, authoritative dataset reconciliation and verified Production import are completed.
