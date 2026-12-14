# Red Team — Platform Feature Dependency Matrix

**Project:** Madokmukto Foundation  
**Repository:** `mssuf/madokmukto`  
**Baseline branch:** `main`  
**Baseline commit:** `e3e06451c3d6dece29dfdade16674fa798d50b23`  
**Audit date:** 2026-12-14  
**Technology baseline:** Existing PHP + MySQL; Bangla + English  
**Decision:** Preserve → Audit → Plan → Implement → Test → Verify → Deploy

> This is a repository-level dependency and preservation baseline. A route or static contract does not prove authenticated runtime CRUD, production database migration state, or real-world workflow completion. Those remain explicitly marked as pending until verified in an authorized staging environment with synthetic data.

## 1. Non-negotiable preservation baseline

- Keep the current Admin Dashboard, shared Header, Sidebar/Navigation, typography, favicon, and existing page layouts unchanged unless a separate approved change explicitly requires it.
- Keep the current public homepage, public page routes, existing content, SEO endpoints, and all working public forms online and unchanged during Admin Control Center work.
- Retain the existing PHP + MySQL architecture, current tables and records, routes, bilingual content, and working modules. Extend additively; do not replace or rebuild them from scratch.
- New Admin modules must use the shared authentication, permission policy, shared layout, database connection, audit writer, and existing visual system.
- Homepage Builder release 1 is content/section control only: Draft → Preview → Approval → Publish → Live Verification → Rollback. No arbitrary PHP, JavaScript, CSS, SQL, or executable HTML from Admin content.
- Never run destructive CRUD or financial tests against live production records. Use staging and synthetic test records.
- No production deployment until tests pass, backups and rollback are verified, and the release gate is met.

## 2. Current Admin module dependency matrix

| Admin route / capability | Existing state from repository inspection | Database dependency | Access boundary | Public / platform dependency | Required verification |
|---|---|---|---|---|---|
| `index.php` Login | Existing login, CSRF, rate limiting, session ID rotation, audit | `admin_users`, `admin_login_limits`, `audit_logs` | Public login endpoint; authenticated session after success | Admin entry point | Valid/invalid login, rate limits, fixation, audit, logout/session invalidation |
| `logout.php` | POST + CSRF logout | Admin session and audit log | Authenticated session | Ends Admin access | POST-only, CSRF, session invalidation |
| `dashboard.php` | Dashboard summaries, charts, period filters, permission-aware links | Members, volunteers, CMS, donations, finance, audit, notices, notifications | Per-summary permission checks | Admin control overview | Real DB counts, all role views, missing-table behavior, mobile rendering |
| `account.php` | Own password change and logout entry | `admin_users`, `audit_logs` | Own authenticated account | Account security | Password policy, current-password check, session fingerprint refresh, audit |
| `users.php` | Create Admin, role/status changes, protect active Super Admin | `admin_users`, audit | `admin_users.manage` (Super Admin) | Admin identity and RBAC | Role escalation denial, last Super Admin protection, disabled-session revocation |
| `members.php` | Create/edit/status/search/list | `members`, audit | `content.manage` | Member directory and organizational workflows | CRUD, validation, duplicate handling, privacy, role matrix |
| `volunteers.php` | Create/edit/status/search/list | `volunteers`, audit | `content.manage` | Volunteer intake and engagement | CRUD, validation, consent/privacy, role matrix |
| `organization.php` | Departments and committee members | Migrations 022: `departments`, `committee_members` | `content.manage` | Public leadership/organization content (public binding not yet proven) | CRUD, term/status/order, public rendering, migration readiness |
| `community-data.php` | Locality registry, household support cases, verification, support status/history, development issue workflow, progress/inspection/evidence | Migrations 007–018; locality, household, issue, history, evidence tables | Central `community.view` route gate plus `community.manage` and `community.verify` action gates; full negative runtime QA pending | Public community submissions and consent-based aggregate impact display | Role/action matrix, consent, locality validation, evidence privacy, history integrity, synthetic end-to-end |
| `evidence-download.php` | Private evidence download with integrity metadata and audit | `development_issue_evidence`, private file storage | `evidence.view` | Private case evidence only; not public media | Path traversal, authorization, MIME, hash, no-store, audit |
| `news.php` | Bilingual news CRUD, draft/published/archive | `news_posts`, audit | `content.manage` | Public news list/detail and sitemap | CRUD, slug collision, scheduled/published visibility, XSS, public cache/SEO |
| `notices.php` | Bilingual notice CRUD and filters | Migration 021: `notices` | `content.manage` | Public notice listing/detail (public integration needs runtime check) | CRUD, publication dates, route, migration, role checks |
| `activities.php` | Bilingual activity CRUD and status | `activities`, audit | `content.manage` | Homepage activity section | CRUD, status/date handling, public rendering |
| `campaigns.php` | Project/fund campaign CRUD, dates, target, status, featured/order | Migration 006: `campaigns` | `content.manage` | Public campaign cards and donation CTA | CRUD, active date window, public visibility, financial wording/data integrity |
| `pages.php` | Bilingual page CRUD, slug/status | `pages`, audit | `content.manage` | Public page routes | CRUD, slug collision, safe content rendering, route and sitemap |
| `gallery.php` | Existing upload/status retained; upload validation hardened; Migration 027 adds usage registry, reference-aware reversible trash and restore-to-draft | Migration 002 `media_gallery`; Migration 027 `media_gallery_usage` + `media_gallery_trash`; existing `uploads/gallery/` storage retained | Existing `content.manage` roles preserved; server-side CSRF, audit and transactional lifecycle | Public Homepage excludes trashed media when Migration 027 is installed; pre-migration fallback preserves existing published Gallery | Isolated HTTP acceptance covers multipart upload, usage registration, blocked trash while referenced, archive/release, trash/file preservation, public exclusion, restore and audit. Physical purge/recycle retention policy, broader usage integrations and HostNin storage verification remain pending |
| `contact-messages.php` | Read/filter/status update | `contact_messages`, audit | `contact.manage` | Public contact form | CSRF, access, status transition, PII handling, spam/rate-limit |
| `notifications.php` | Recipient inbox, read/unread, send to Admin(s), priority | Migration 023: `admin_notifications` | Own inbox; send requires `notification.manage` | Internal Admin communications | Recipient isolation, role matrix, unread count, delivery and audit |
| `analytics.php` / `analytics-live.php` | Visitor totals, page reports, CSV, live count | Migration 024: `visitor_events`, `visitor_sessions` | `analytics.view` | Public tracking and privacy page | Consent/privacy, retention, heartbeat, time-window consistency, CSV, authenticated report |
| `finance.php` | Donations, receipts, income/expense ledger and filters | `donations`, `finance_transactions` | `finance.view` | Public donations and receipt data | Synthetic transactions, duplicates, atomicity, audit, privacy; concurrent payment approval yields exactly one donation, income row and audit event |
| `donation-payments.php` | Manual bKash/Nagad channel settings and submission review | Migration 005: `donation_payment_channels`, `donation_payment_submissions`, donations and ledger | Separate channel-manage and donation-review permissions | Public manual payment instructions/form | Explicitly not a live payment gateway; review evidence, duplicate txid, atomic ledger and audit |
| `finance-adjustments.php` | Maker/reviewer correction request, reversal and replacement | Migration 004: `finance_adjustment_requests`, finance ledger | `finance.adjustment.request` / `finance.adjustment.review` | Internal financial control | Maker-checker, locking, duplicate approval, immutable original, rollback |
| `finance-reconciliation.php` | Read-only donation-to-ledger reconciliation | Donations and finance ledger | `finance.view` | Financial transparency | Missing/duplicate/orphan records, date range, read-only guarantee |
| `finance-report.php` | Date-filtered report, CSV, print | Finance ledger | `finance.view` | Aggregate transparency reports | Date validation, CSV injection, aggregate-only export |
| `accounts.php` | Chart of accounts | Migration 020: `chart_of_accounts` | `finance.account.manage` | Accounting foundation | Unique codes, hierarchy, group posting restrictions |
| `vouchers.php` | Journal voucher create/review, debit-credit balance, maker-checker | Migration 020: `journal_entries`, `journal_lines`, chart | Create/review permissions | Accounting ledger | Unbalanced/invalid references, own-review denial, row locks, atomic post |
| `trial-balance.php` | Posted-only trial balance | Migration 020 accounting tables | `finance.trial_balance` | Financial statements | Debit-credit equality, date scope, posted-only, reconciliation |
| `audit-logs.php` | Audit event listing | `audit_logs`, Admin users | `audit.view` | Accountability | Read-only, role denial, pagination, private cache |
| `audit-integrity.php` | Hash-chain integrity verification | Migration 019: `audit_log_chain`, `audit_chain_state` | `audit.view` | Tamper-evidence | Backfill, concurrency, tamper detection, consistency |
| `database-update.php` | Base-table check, migration registry, required-object checks | Base schema + migrations 002–024 + `schema_migrations` | `database.manage` (Super Admin) | All Admin/public modules | Staging clone, partial failure, rerun, drift, backup and rollback |
| `backup-operations.php` | Backup inventory, scope/security evidence, retention dates and isolated staging restore-test register; no archive execution or deletion | Migration 028: `backup_operations`, `backup_restore_tests` | `backup.manage` (Super Admin only) | HostNin control-panel backup and external offsite storage; operational evidence only | Isolated MySQL replay, authenticated HTTP record/verify/restore evidence, role denial and audit; actual HostNin archive/restore remains operator-verified |\n| `system-health.php` | Read-only PHP/runtime, MySQL `SELECT 1`, required-table, Gallery storage and disk-capacity diagnostics; no repair/write actions | Existing MySQL metadata and filesystem APIs; no migration | `system.health.view` (Super Admin only) | Operational visibility; does not replace HostNin logs, backup restore or end-to-end QA | Source/role contracts added; isolated HTTP and responsive staging acceptance pending |

## 3. Public Website and Admin dependency map

| Public route / surface | Current public dependency | Admin source | Database source | Status / next QA |
|---|---|---|---|---|
| `/` homepage | Existing bilingual PHP homepage and section template | Existing content modules; no Homepage Builder confirmed | `site_settings`, news, activities, campaigns, gallery, pages, community aggregates | Preserve current layout; record visual baseline; later controlled section management |
| News listing/detail | `news.php` | `admin/news.php` | `news_posts` | Verify published-only and slug behavior |
| Public pages | `page.php` | `admin/pages.php` | `pages` | Verify safe rendering and route resolution |
| Notices | Public notice rendering must be confirmed against current routes | `admin/notices.php` | `notices` | Verify actual public binding before enabling publication |
| Activities | Homepage activity section | `admin/activities.php` | `activities` | Verify statuses and dates |
| Campaigns/donations | Existing public donation route and campaign sections | `admin/campaigns.php`, `finance.php`, `donation-payments.php` | `campaigns`, donations, payment submissions, finance ledger | Manual payment review only; no gateway claim |
| Gallery | Homepage gallery section | `admin/gallery.php` | `media_gallery` | Verify published media and safe file paths |
| Member/volunteer forms | `join.php` | `members.php`, `volunteers.php` | `members`, `volunteers` | Verify public intake to Admin review |
| Contact form | `contact.php` | `contact-messages.php` | `contact_messages` | Verify intake, rate limiting and Admin handling |
| Community submissions | Existing public community issue/household intake components | `community-data.php` | Localities, household cases, issues, support/history/evidence | Verify consent, privacy and verified aggregate-only public output |
| Privacy / terms / SEO | `privacy.php`, `terms.php`, `robots.txt`, `sitemap.php` | `site_settings` allowlisted SEO keys | `website.seo.manage` (Super Admin/Admin) | SEO Settings controls bilingual homepage title/description; existing canonical, robots, hreflang and sitemap behavior retained | Validate bilingual metadata output, safe fallback, RBAC, audit, sitemap regression and live indexing separately |

## 4. Central RBAC baseline

Existing role names:
- `super_admin`
- `admin`
- `editor`
- `accounts`
- `reviewer`

Existing central permission identifiers include:
`dashboard.view`, `analytics.view`, `notification.manage`, `content.manage`, `community.view`, `community.manage`, `community.verify`, `finance.view`, `finance.account.manage`, `finance.journal.create`, `finance.journal.review`, `finance.trial_balance`, `finance.adjustment.request`, `finance.adjustment.review`, `donation.review`, `donation.channels.manage`, `audit.view`, `contact.manage`, `evidence.view`, `admin_users.manage`, `database.manage`, `website.settings.manage`, `website.navigation.manage`, `website.seo.manage`, `homepage.content.manage`, `homepage.content.approve`, `homepage.content.publish`.

The current role contract has 49 explicit allow/deny cases, including community verification and SEO-settings access. The community data route now delegates its route and action authorization to the central permission policy rather than maintaining duplicate hard-coded role allowlists. The navigation filters links by permission; this is not a substitute for server-side authorization. Modules with action-specific role checks (community data, notifications, finance adjustments, vouchers, payment channels) require full route-and-action negative testing. Dynamic role/permission editing is not present in the audited baseline.

## 5. Database and migration findings

- Base schema: `database/schema.sql`; versioned migration files: 002–024.
- The migration manager maintains an allowlist and checks required tables/selected columns/seeds. Production applied versions are not observable from repository files.
- Migrations 008–011 include seed data and ALTER operations; migration 020 creates accounting tables and seed accounts; migrations 021–024 add notices, organization structure, notifications and visitor analytics.
- **Priority migration risk (hardened on feature branch):** migration 010 independently guards all four `community_localities` columns; its backfill fills only missing source title/URL values, preserves existing relationship decisions and review dates, and does not infer a verified village-to-ward relationship from `parent_id` alone. CI #968 isolated MySQL integration passed fresh apply, exact replay, curated-value preservation and partial-schema recovery. A replay no-op was also changed to avoid leaving an unconsumed result set. Production migration state remains unknown; staging replay is still required. The migration manager's claim that every allowlisted migration is CREATE TABLE-only remains inaccurate.
- Migration 011 guards each `ward_id` addition with `information_schema`; 008 uses existence checks for seed rows; 009 requires explicit idempotency review.
- Never infer that a migration is installed just because its file exists or CI passes.

## 6. Confirmed engineering and QA baseline

### Repository-level controls observed
- PHP syntax and contract workflow.
- Shared Admin layout, dashboard data, route/navigation, role permission, security, members, volunteers, organization, notifications, accounting, visitor analytics and SEO contract scripts.
- HostNin FTP deployment workflow.
- Production unauthenticated public route/security-header smoke.
- One protected Admin route authentication redirect check.
- SEO endpoint/sitemap audit workflow and PageSpeed mobile workflow.

### Tests that remain unproven
- Authenticated Admin browser journeys and all CRUD operations.
- Full negative RBAC testing for every role/action.
- Production DB migration status and migration recovery.
- Finance maker-checker and transaction rollback against staging records.
- Browser-rendered visual QA at 320/360/390/430px, tablet and desktop.
- Accessibility keyboard/focus/menu behavior.
- Live PageSpeed score/metrics (workflow may skip without API key).
- Production server log review during authenticated test window.
- Backup restore rehearsal and recovery-time evidence.

## 7. Priority queue — execute in this order

| Priority | Work item | Reason | Acceptance evidence |
|---|---|---|---|
| P0 | Preserve and freeze UI/public route baseline | Prevent regression while extending | Screenshots/route inventory and regression checks |
| P0 | Verify migration 010 partial-rerun safety; correct migration-runner assumptions | Avoid failed or partially applied DB upgrades and preserve curated provenance | CI #968 isolated MySQL integration passed; latest CI #980 and staging replay remain gates |
| P0 | Finish route/action RBAC matrix | Prevent direct URL/action privilege gaps | Positive and negative tests for all five roles |
| P0 | Complete Issue #7 authenticated staging QA | Existing release gate remains open | Redacted test evidence for login, CRUD, finance, audit |
| P1 | Build Website Settings control on existing `site_settings` | Required Admin foundation | Schema mapping, permissions, audit, validation |
| P1 | Header/Footer/Menu management | Current website content control gap | Draft/preview/publish/rollback, public regression |
| P1 | Homepage Content & Section Control Builder | Required first builder release | Allowlisted sections only; no executable content |
| P1 | Content revision/approval and rollback | Safe publishing workflow | Immutable revisions and verified restore |
| P1 | SEO settings and sitemap controls | Existing SEO routes need central control | Bilingual homepage title/description Admin module implemented on feature branch using `site_settings`; RBAC, CSRF, audit and responsive UI contracts added; CI #980 pending. Existing canonical/meta/robots/sitemap routes retained. |
| P1 | Media Library hardening from existing Gallery | Reuse current `media_gallery`, upload paths and public section; preserve current role behavior during audit | UTF-8 length fallback, isolated multipart HTTP/MySQL tests, dimension ceilings, staging storage/execution checks, then compatibility-safe permissions and reference-aware soft delete; audit documented in `docs/MEDIA_LIBRARY_DEPENDENCY_AUDIT.md` |
| P2 | System health, backup/restore and retention | Operational resilience | Read-only System Health route implemented on feature branch; backup/restore/retention workflow remains unimplemented; encrypted backup and successful isolated restore required |
| P2 | Email delivery/queue and payment gateway assessment | Integration gap | Provider-independent queue; gateway only after lawful merchant integration |
| P2 | Community/social mission workflow expansion | Specialized case management gap | Consent, verification, referral and privacy boundaries |
| P2 | Social enterprise/e-commerce | Future platform scope | Separate ledgers, inventory/order workflow, tax/legal review |

## 8. Release gates

A feature is not complete until all relevant gates pass:

1. **Preservation:** existing routes, UI, records and working behavior remain intact.
2. **Backend:** validated inputs, prepared SQL, correct transactions and failure rollback.
3. **Authorization:** every route and state-changing action denies unauthorized roles server-side.
4. **Audit:** sensitive changes produce required audit records atomically.
5. **Database:** migration is reviewed, rerunnable, reversible where possible, and verified on a staging clone.
6. **Frontend:** Bangla/English, responsive, accessible, no broken navigation or horizontal overflow.
7. **Integration:** Admin content appears publicly only through the approved publication workflow.
8. **Security:** CSRF, XSS, upload validation, session controls, privacy and cache policy pass.
9. **Live verification:** smoke tests and logs are checked after release.
10. **Rollback:** tested recovery path exists before production change.

## 9. Current decision

- Phase 0 repository inventory and initial module dependency inspection: **completed**.
- Phase 1 SEO Settings: **authenticated HTTP runtime acceptance passed CI #987**. Verified role denial, CSRF-protected save, markup rejection, MySQL persistence, Bengali/English Homepage metadata rendering and audit event. Responsive live-browser test remains blocked by the origin Security Verification challenge.
- Media Library dependency audit: **completed on feature branch**. Existing Gallery dependencies, current public integration, upload security controls, permission scope and missing runtime tests are documented in `docs/MEDIA_LIBRARY_DEPENDENCY_AUDIT.md`.
- Full authenticated/runtime and production database verification: **pending / environment-dependent**.
- Dependency matrix baseline: **this document**.
- First code-level correction: **implemented on this feature branch** — migration 010 independently guards all four provenance columns; its backfill preserves existing source metadata, verification decisions and review dates, and does not auto-verify a village-to-ward relationship from hierarchy alone. Static regression checks and a dedicated isolated MySQL integration test cover fresh apply, replay, curated-value preservation and partial-column recovery. The migration-runner comment was corrected so it no longer incorrectly describes every migration as CREATE TABLE-only. CI and staging evidence remain release gates.
- Community action authorization has also been centralized without changing the existing role sets: `community.view` (read), `community.manage` (editor/admin management), and `community.verify` (admin/reviewer verification, support, progress, evidence and inspections). RBAC contract coverage now includes allow/deny cases and verifies the route uses central gates.
- This is not yet production-verified: migration 010 passed isolated CI MySQL replay, but production/staging migration state remains unknown. SEO Admin HTTP CRUD passed isolated CI but still needs staging/live verification. Gallery multipart upload and storage behavior, responsive browser QA and backup/restore still require staging evidence before merge/deployment.
- Do not start unrestricted Homepage Builder or redesign Admin/Public interfaces.
- Continue on a feature branch and submit changes through a reviewable pull request. Do not merge or deploy until CI and required review gates pass.


## Media Library lifecycle update — 2026-12-14

- Added additive Migration 027: `media_gallery_usage` records explicit media references; `media_gallery_trash` stores reversible trash metadata without deleting the original `media_gallery` row or file.
- The Homepage Gallery published-feed reference is created for published media and removed when media is moved to draft/archive. A referenced image cannot enter trash until its usage references are released.
- Trash removes an image from the public Homepage query and active Admin list. Restore removes the trash marker and returns the image as draft; it is never silently republished.
- Permanent physical purge is intentionally not implemented. A retention period, explicit purge permission, backup verification and orphan-file cleanup policy require a separate reviewed mission.
- Runtime CI tests use synthetic records only. Migration 027 has not been applied to Production; HostNin storage and web-server execution behavior still require isolated staging verification.


## System Health module — 2026-12-14

- Added `admin/system-health.php` as a read-only diagnostics page using the existing Admin authentication, central RBAC and shared navigation shell.
- `system.health.view` is restricted to `super_admin`; other roles are denied by default. The module does not add or alter database schema, write application records, change files, expose credentials, or invoke `phpinfo()`.
- Checks cover PHP runtime/extensions, error-display/logging configuration, MySQL `SELECT 1`, a fixed allowlist of required tables, Gallery storage presence/writability and available disk capacity.
- Added `tests/admin-system-health-contract.sh`, RBAC cases, route authorization coverage and CI workflow wiring.
- CI for the latest branch head has not yet been observed. Authenticated isolated HTTP execution, real HostNin runtime behavior and responsive browser QA remain pending. This module is not deployed to Production.


## Backup Operations Management — 2026-12-14

- Added Migration 028 with append-oriented backup inventory and isolated restore-test evidence tables. Backup records cannot be deleted while restore evidence references them.
- Added Super Admin-only `admin/backup-operations.php`, using existing authentication, RBAC, CSRF, InnoDB transactions and required audit events.
- Backup records start as Recorded. The operator attestation checklist requires full database/application/uploads/private-evidence/server-config coverage, encryption, offsite copy, positive archive size and a SHA-256 value before marking the record Verified.
- **Verified is an operator-entered metadata attestation, not independent archive verification:** the application does not open the archive, recompute its checksum, confirm its remote existence, or run a restore.
- Restore-test evidence is accepted only for a Verified backup and the fixed `isolated_staging` environment. Production restore and destructive archive deletion are not available.
- Retention dates are reminders only; no archive is automatically deleted or purged. HostNin backup controls remain external and require an authorized operator.


## Authenticated Runtime Acceptance — 2026-12-14

**Latest CI evidence:** [GitHub Actions run #1158](https://github.com/mssuf/madokmukto/actions/runs/49227229941) — **SUCCESS, 26/26 jobs completed, zero failed jobs**. All HTTP/MySQL integration tests use isolated CI databases and synthetic records/accounts; they do not connect to production.

Runtime acceptance now covers:

| Area | Runtime coverage |
|---|---|
| Admin Core | Login CSRF, session rotation, role-aware Dashboard, password change/fingerprint refresh, POST+CSRF logout, login rate limiting |
| Admin User Management | Super Admin boundary, account create/hash, duplicate prevention, role changes, self-update denial, disabled-session revocation, audit/rollback |
| Members & Volunteers | Authenticated CRUD, validation, CSRF, role denial, search/filter, audit and transaction rollback |
| Organization Management | Migration 022 replay, department/committee CRUD, validation, foreign-key preservation, audit and rollback; public active/in-term committee directory with private phone/email exclusion |
| Website Settings | Ten-field persistence, role/CSRF checks, public allowlist, safe fallback, audit and rollback |
| Site Menu | Bilingual menu CRUD, ordering/visibility/CTA, validation, public English-locale rendering |
| Admin Notifications | Private inbox isolation, recipient ownership, manager-only send, broadcast targeting, audit and rollback |
| Visitor Analytics | First-party visitor token, bot/Admin/asset exclusion, path normalization, period reports, live JSON, CSV and privacy-schema checks |
| Contact Messages | Private PII access, HTML escaping, status/filter, idempotency, CSRF, audit and rollback |
| News & Activities | Bilingual CRUD, public News rendering, date validation, CSRF, audit and rollback |
| Public Pages | Publish/edit/archive/delete, slug uniqueness, public rendering and visibility checks |
| Notices | Bilingual CRUD, creator attribution, search/filter, CSRF, audit and rollback; public bilingual listing/detail, published-only visibility, HTML escaping, navigation and sitemap binding |
| Campaigns & Funds | Fund/project CRUD, target/date validation, featured/order fields, CSRF, audit and rollback |
| Public Contact & Join | Contact/member/volunteer intake, pending state, CSRF rotation, honeypot, cooldown and network rate limits |
| Public Donation | Enabled-channel/campaign binding, pending-only intake, duplicate transaction protection, CSRF, cooldown and network rate limits |
| Audit Logs & Integrity | Migration 019 replay, legacy backfill, pagination, read-only access, intact-chain verification and tamper detection |
| Database Update | Super Admin gate, initial-schema guard, CSRF, migrations 002–028, locality seed counts, data preservation, audit chain and idempotent replay |
| Existing integrated modules | Community Data, Finance, Homepage Builder/SEO, Media Library, Backup Operations and Migration 010 replay |

### Remaining release gates

- The responsive browser test step was **skipped**, not passed: approved `RESPONSIVE_QA_BASE_URL` is not configured. The workflow job wrapper is green, but mobile/tablet/desktop browser execution and screenshots are not available.
- Production smoke tests previously verified public routes and the Admin login/authentication gate, but the authenticated production Dashboard and production database runtime were not directly exercised.
- PR #8 remains Draft/Open. Do not merge or deploy until the approved staging browser gate and remaining production acceptance gates are satisfied.


### Public Notices and Organization Integration — 2026-12-14

- Added public `notices.php` listing and `notice.php?id=...` detail routes. Only records with `status='published'`, a non-null publication date, and `published_at <= NOW()` are public.
- Added bilingual content fallback, pagination, canonical/hreflang metadata, escaped output, and published-notice sitemap entries.
- Added Notices navigation fallback without replacing configured Admin menu items.
- Added public `organization.php` directory. It renders only active, in-term committee records and active departments; phone and email columns are deliberately excluded from the public query.
- Added public organization navigation and sitemap discovery.
- Extended disposable-MySQL HTTP runtime tests for public visibility, bilingual rendering, archived/draft exclusion, HTML escaping, sitemap/navigation, committee-term filtering and private-field exclusion.
- Latest implementation CI: run **#1169**, head `f0321d71c58af952e42bf34b1ffd97678c60d3b8`, **26/26 jobs successful**. The Notices and Organization HTTP/MySQL runtime jobs passed.
- Responsive Playwright execution remains a release gate: the browser verification step was skipped because the approved staging URL secret is not configured. A green job wrapper is not evidence of a completed responsive browser test.


### Finance Concurrent Approval Runtime Acceptance — 2026-12-14

- Extended the isolated Finance HTTP/MySQL runtime to run the PHP built-in test server with multiple workers and submit two overlapping approval requests from distinct authenticated Admin sessions.
- Verified row-lock serialization: exactly one request approves and records the payment; the second receives the already-reviewed response.
- Verified exactly one approved submission, one linked donation, one legacy income ledger row, and one `donation_submission_approve` audit event.
- Added audit-failure fault injection and verified atomic rollback: the submission remains pending, and no donation, income row, or approval audit event is persisted.
- Existing finance, adjustment and voucher assertions remain in the same runtime job.
- GitHub Actions run **#1174**, head `bdb8153d078f2d047d8e4476249c6d0b6949261a`: concurrent approval runtime passed, and all 26 jobs completed successfully.
- GitHub Actions run **#1176**, head `66dd2127872388964696a479487b343167da77d0`: concurrent approval plus audit-failure rollback runtime passed, and all 26 jobs completed successfully.
- This acceptance covers concurrent donation approval only; broader accounting reconciliation and additional finance fault-injection/review scenarios remain separate release work.
