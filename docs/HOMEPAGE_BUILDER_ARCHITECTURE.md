# Homepage Content & Section Control Builder — RED TEAM Architecture Baseline

## Current source audit (branch baseline: 065c96387ea2a82fdd7b67001cc88eb64d55bd2f)

The Public Homepage is currently a PHP-rendered composition, not a builder-driven page:
- `index.php` owns the Hero, About, Work, Participate, FAQ and Contact sections plus the static impact strip, quick links and callout.
- `includes/public_sections.php` owns News, Activities, published Pages, Community Impact, Community Submission, Funds and Gallery sections.
- The current homepage has 13 identified section IDs across those two files. Several layout bands do not have IDs and must be inventoried before making them controllable.
- `admin/pages.php` is a separate generic page CRUD tool. It supports draft/published/archived page records and permanent deletion; it does not manage Homepage section content, section visibility, approval, preview, publishing or rollback.
- The existing `pages` table stores standalone pages and must not be repurposed for homepage revisions.

## Non-negotiable preservation boundary
- Keep existing public section markup, order, CSS classes, responsive breakpoints, icons, images, navigation and JavaScript behavior as the default presentation.
- No arbitrary HTML, PHP, JavaScript, CSS, SQL, template or shortcode execution from Admin content.
- Do not silently replace the existing homepage with a new template or visual builder.
- Keep the existing standalone Pages workflow and records independent.

## Proposed structured content model
1. A versioned `homepage_revisions` table stores only allowlisted structured JSON content and workflow metadata.
2. A fixed section registry defines known keys, labels, field types, limits, defaults and whether a section is safe to hide. Unknown section keys and unknown payload fields are rejected.
3. Initial editable content is limited to text fields and visibility/order metadata for existing sections. Existing icon keys, image assets, markup and layout remain code-owned until separately reviewed.
4. A published-revision pointer selects one approved revision. Public rendering reads only that published revision and escapes text output. Missing table, invalid JSON, unknown fields or DB errors fall back to current hard-coded content.
5. Preview is authenticated and read-only; it renders a selected draft revision through the existing `index.php` public template, CSS, icons and media in a same-origin Admin session. It injects the selected revision only for that request and does not alter the live published pointer. The preview includes Bengali/English switching and disables public form/button interactions.

## Required lifecycle
- Draft: author creates a new immutable revision.
- Preview: authorized editor previews that revision without publishing it.
- Approval: a separate authorized approver approves it; creator cannot approve their own revision.
- Publish: only an approved revision can become current, in one transaction with an audit event.
- Live verification: verify the published revision ID, key homepage routes and static assets.
- Rollback: select a prior known-good revision and publish it as a new revision; never overwrite/delete revision history.

## Security and QA gates
- Dedicated `homepage.content.manage`, `homepage.content.approve` and `homepage.content.publish` permissions with least privilege.
- CSRF on every state-changing POST, strict field allowlists, UTF-8/length validation, output escaping, audit logging and maker-checker separation.
- Idempotent migration and replay contract; tests for invalid payload rejection, draft isolation, preview authorization, creator self-approval denial, publish atomicity, rollback history and DB-offline fallback.
- Responsive visual regression across desktop/mobile before any live release.
- No production DB migration, authenticated CRUD claim, or production deployment until isolated staging and backup/restore gates pass.

## Next implementation sequence
1. Add a section registry and schema migration for immutable revisions.
2. Add Admin builder UI reusing the current shared Admin shell.
3. Add authenticated draft preview using current public section components.
4. Add approval/publish/rollback controls and audit contracts.
5. Bind only approved published text/visibility values to the existing homepage template.
6. Run source CI, isolated staging migration replay, authenticated role/CRUD tests, responsive QA and rollback rehearsal.


## Phase 1 implementation boundary (2026-12-14)
The first Builder delivery exposes a fixed 16-section registry and reversible visibility toggles only. Existing text, icon identifiers, images, markup, CSS, order and scripts remain code-owned. Each save creates a new revision; approval and publish are separate actions, and rollback starts a new draft from a previously published revision. The Admin Preview is a read-only section-visibility preview, not yet a full visual rendering of the public page. Allowlisted bilingual copy editing and full rendered preview are later increments after field-by-field template mapping and visual regression coverage.
