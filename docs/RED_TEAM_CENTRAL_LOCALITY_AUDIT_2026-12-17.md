# Red Team Audit — Central National Locality System

**Date:** 2026-12-17  
**Reviewed base:** 763fbfb13daf26ac23fd338beff814a36725598c (main)  
**Scope:** Public locality API, Public Website locality picker, Admin locality CRUD/parent validation, migrations 029–031, existing locality contract tests.  
**Method:** Static source review of the exact GitHub main snapshot. No production credentials, database writes, migrations, imports, or deployment were used. This is not a live penetration test.

## Executive result

**Red Team status: NOT PASSED — remediation required before the central nationwide location system can be approved.**

The repository has useful building blocks (existing locality table, migrations, import-preview workflow and a public options endpoint), but the Public and Admin experiences are not yet one shared, fully verified location system. The current picker retains a legacy root-search/fallback path. The API's place traversal is broader than a well-defined administrative hierarchy, and Admin parent validation checks only immediate parent types for most records.

## Findings

### RT-LOC-001 — Place API traverses arbitrary descendants instead of enforcing typed paths
**Severity: High (integrity / correctness)**  
**Evidence:** locality-options.php, mode=places. The query accepts a root type from a list, then returns rows matching any of four ancestor joins (l.parent_id, p.parent_id, g.parent_id, h.parent_id) without validating each edge against an explicit allowed parent→child transition map.  
**Impact:** Malformed or mis-parented records can appear as a root's villages/wards. A ward or place attached at an unexpected depth can be displayed under the wrong administrative root. This can result in incorrect public submissions and unreliable locality associations.  
**Required fix:** Centralize a typed hierarchy transition map; query only supported direct/known paths, validate every ancestor edge and return each level separately. Add adversarial fixtures for wrong-parent and excessive-depth records.

### RT-LOC-002 — Admin locality creation validates immediate parent type, not complete ancestry
**Severity: High (integrity)**  
**Evidence:** admin/community-data.php, cd_validate_locality_parent(). For example, an upazila accepts any active district parent and a district accepts any active division parent, but the helper does not verify the complete ancestor chain or reject cycles. The legacy root-level union/municipality exception is also intentionally retained.  
**Impact:** The Admin UI can create structurally plausible but globally inconsistent records if existing parent data is malformed; legacy root records can coexist with the national hierarchy without an explicit legacy classification.  
**Required fix:** One shared hierarchy validator for create/update/import; validate the full ancestry, permitted type transitions, cycle prevention, and legacy exception policy. Require an explicit legacy flag or migration plan rather than silently mixing root-level and national records.

### RT-LOC-003 — Public picker is not yet the requested shared six-level dropdown
**Severity: High (feature/security assurance gap)**  
**Evidence:** includes/public_sections.php currently renders a root search field for union/municipality/city corporation, village/mouza/neighbourhood and ward selectors. The JavaScript includes a fallback to registered root-level union/municipality records when national division data is unavailable.  
**Impact:** Public forms do not consistently provide the requested Division → District/City Corporation → Upazila/Municipality/Thana → Union → Village/Mouza/Neighbourhood → Ward flow. Users may see a reduced legacy dataset and cannot distinguish an incomplete national dataset from complete coverage.  
**Required fix:** Replace duplicated/legacy flow with a reusable central picker used by both Public and Admin. Keep branches for rural, municipality and city-corporation/thana hierarchies; clearly label dataset coverage and do not imply completeness.

### RT-LOC-004 — API result cap has no pagination contract
**Severity: Medium (availability / completeness)**  
**Evidence:** locality-options.php returns at most 1,000 rows for roots, children and places, setting only truncated=true. The public picker displays a warning but has no cursor/offset or continuation control.  
**Impact:** Large administrative branches may be incomplete; records after the first 1,000 cannot be selected through this interface. Sorting wards before villages in mode=places can also consume the cap before all village/mouza rows are returned.  
**Required fix:** Stable keyset pagination (parent + type + sort key + id), explicit next_cursor, type-specific endpoints, and UI continuation/search. Add a fixture exceeding 1,000 records.

### RT-LOC-005 — API contract does not expose a single consistent level model for both clients
**Severity: Medium (architecture / regression risk)**  
**Evidence:** Public API modes are split among top, children, roots, and places; Admin locality creation has a separate PHP parent map. Public client filters child types in JavaScript.  
**Impact:** Public and Admin can drift in allowed transitions, ordering, and parent rules. The current contract does not provide a shared server-enforced schema for the six user-requested levels and urban/rural branches.  
**Required fix:** Create a central locality service with a single authoritative transition map and response schema; have Public and Admin call it. Add contract tests that compare server and client expectations.

### RT-LOC-006 — Existing contract tests are source-string checks, not hostile hierarchy/runtime tests
**Severity: Medium (assurance gap)**  
**Evidence:** tests/community-data-contract.php checks for source snippets and explicitly notes that it does not replace authenticated MySQL HTTP or browser acceptance.  
**Impact:** Tests can pass while malformed parent chains, cross-branch records, 1,000+ result truncation, race conditions, and actual role/CSRF behavior remain untested.  
**Required fix:** Add disposable-DB integration tests for every allowed and forbidden parent edge, cross-branch tampering, cycle prevention, role denial, CSRF, pagination, and public form ancestry validation. Add browser tests for reset-on-parent-change and all urban/rural paths.

## Controls observed

- Public API accepts GET only and uses prepared statements for database values.
- JSON output uses Unicode and HTML-sensitive JSON escaping flags.
- Admin locality writes are behind login, community.manage, CSRF verification, transaction and audit-event calls.
- Public submission validates ancestry to the selected administrative root.
- Migrations 029–031 preserve existing locality IDs and distinguish source code systems in schema design.
- Import candidates are designed to remain outside canonical locality rows until reviewed.

These controls do not close the findings above.

## Required Red Team exit criteria

1. Implement a central service and explicit typed parent-child transition graph.
2. Enforce full ancestry and cycle checks for Admin create/update/import and Public submission.
3. Replace the legacy-only picker with the same reusable six-level component in Public and Admin.
4. Add pagination and test branches larger than 1,000 records.
5. Add hostile hierarchy, cross-branch, role, CSRF, and browser integration tests.
6. Pass PHP compatibility/lint and all relevant CI workflows.
7. Verify Production schema and backup/restore independently before any approved migration/import. No production DB changes are authorized by this audit.

## Explicit non-claims

- This review does not prove a live exploit or unauthorized data disclosure.
- It does not confirm that migrations 029–031 are applied in Production.
- It does not confirm that the nationwide dataset is imported or complete.
- It does not approve Production deployment or database mutation.