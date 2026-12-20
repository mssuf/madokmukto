# Master Development Roadmap — মাদকমুক্ত ফাউন্ডেশন

**Repository:** https://github.com/mssuf/madokmukto  
**Production:** https://madokmuktofoundation.com/  
**Baseline:** `main` @ `52ba1a38e61cf1c557bd8306fdca14e74f315044`  
**Updated:** 2026-12-19

## 1. Mission

বর্তমান Public Website, Admin Management, Finance, Founder Knowledge Hub ও Community Data ভিত্তিকে নিরাপদ, পরীক্ষাযোগ্য এবং ধাপে ধাপে Production-ready সামাজিক প্রতিষ্ঠান ব্যবস্থাপনা প্ল্যাটফর্মে উন্নীত করা।

## 2. Delivery rules

1. Roadmap-এর কাজ CI/review চলার সময়ও স্বাধীনভাবে এগোবে; শুধু অপেক্ষা করে উন্নয়ন বন্ধ থাকবে না।
2. প্রতিটি পরিবর্তন ছোট, নির্দিষ্ট scope-এর PR-এ হবে।
3. PHP 7.0 syntax compatibility বজায় থাকবে যতক্ষণ না runtime upgrade আলাদাভাবে অনুমোদিত।
4. CI-তে queued/in-progress মানে pass নয়; exact HEAD-এর সব প্রযোজ্য job সফল হতে হবে।
5. Code Review এবং Security Review আলাদা gate; পুরোনো HEAD-এর review নতুন HEAD-এর জন্য প্রযোজ্য নয়।
6. Production release-এর আগে required checks, review, merge, HostNin deployment এবং post-deploy smoke evidence থাকতে হবে।
7. Production DB migration/import/update/destructive action আলাদা explicit approval, verified backup এবং restore evidence ছাড়া করা যাবে না।
8. Secrets, credentials, personal data বা raw production exports Git-এ commit করা যাবে না।
9. External datasets-এর publisher, version, license, retrieval date, checksum ও provenance নথিভুক্ত না হলে canonical data হিসেবে গ্রহণ করা যাবে না।
10. কোনো feature-কে Production-ready বলা যাবে না যতক্ষণ না তার সংশ্লিষ্ট authenticated/real-world acceptance evidence রয়েছে।

## 3. Priority roadmap

### P0 — Release safety, database diagnostics and recovery

**Goal:** Production পরিবর্তনের আগে নির্ভরযোগ্য diagnostics, backup ও recovery evidence নিশ্চিত করা।

- [ ] PR #108-এর exact-HEAD CI, code review ও security review gate সম্পন্ন করা।
- [ ] Fresh authenticated Production Database Preflight result সংগ্রহ ও failure stage/reference নথিভুক্ত করা (read-only)।
- [ ] Backup archive format, complete coverage, encryption/key custody, checksum manifest, retention এবং access policy চূড়ান্ত করা।
- [ ] Disposable/isolated environment-এ full backup creation, checksum verification, restore এবং post-restore validation প্রমাণ করা।
- [ ] Partial DB-only/files-only backup-কে complete recovery evidence হিসেবে গণ্য না করা।
- [ ] Restore eligibility policy ও implementation tests একীভূতভাবে যাচাই করা।
- [ ] Recovery evidence, operator, timestamp, artifact identity ও decision trail সংরক্ষণ করা।
- [ ] Production migration/restore চালানোর আগে পৃথক অনুমোদন ও verified recovery evidence নিশ্চিত করা।

**Exit criteria:** Exact HEAD CI + code/security review; authenticated read-only preflight evidence; isolated full restore proof; no unresolved critical/high findings.

### P1 — Admin security and operational acceptance

**Goal:** Admin modules-এর permission boundaries এবং sensitive workflows যাচাইযোগ্য করা।

- [ ] PR #112–#115 এবং সংশ্লিষ্ট Admin security/test PR-এর exact-head CI/review status নিষ্পত্তি।
- [ ] Role × route × action permission matrix প্রকাশ করা।
- [ ] Admin CRUD-এর authenticated HTTP tests disposable DB/users দিয়ে বাড়ানো।
- [ ] CSRF, session expiry/rotation, login/logout, privilege escalation এবং direct-route access পরীক্ষা।
- [ ] Upload validation, media lifecycle, evidence download authorization পরীক্ষা।
- [ ] Audit log completeness, immutability/integrity এবং finance-related audit trail পরীক্ষা।
- [ ] Household verification, support/evidence management ও payment reconciliation-এর পৃথক acceptance suites যোগ করা।
- [ ] Public smoke এবং authenticated Admin acceptance-কে আলাদা রিপোর্ট করা।
- [ ] Admin QA report-এ verified, blocked, skipped এবং not tested স্পষ্ট করা।

**Exit criteria:** প্রতিটি sensitive role/action-এর automated denial/allow evidence; disposable environment-এর runtime tests; unresolved critical/high security issue নেই; Production acceptance-এর সীমা স্পষ্ট।

### P1 — Bangladesh Locality Registry and Data Comparison

**Goal:** উৎসভিত্তিক, মানব-পর্যালোচিত ও traceable জাতীয় locality data foundation তৈরি।

- [ ] BGISP/BBS এবং অন্যান্য candidate source-এর publisher/version/license/coverage matrix সম্পূর্ণ করা।
- [ ] Retrieval date, checksum, provenance ও source-native code namespace সংরক্ষণ।
- [ ] PR #116 source register এবং PR #117 comparison engine-এর CI/review findings নিষ্পত্তি।
- [ ] Cross-source matching-এ code namespace আলাদা হলে match না করা; explicit shared namespace ছাড়া source-native code-কে global identifier না ধরা।
- [ ] Duplicate, ambiguous, missing, name mismatch ও parent mismatch আলাদা করে report করা।
- [ ] Special area, city corporation, municipality/ward, mauza/village coverage gap আলাদা নথিভুক্ত করা।
- [ ] Candidate snapshots শুধু read-only compare এবং isolated staging/preview-তে validate করা।
- [ ] Human review, provenance retention ও approval workflow তৈরি করা।
- [ ] Canonical locality writes-এর আগে পৃথক change plan, backup/restore evidence এবং explicit approval আবশ্যক।

**Exit criteria:** Reproducible comparison report; known namespace/coverage limitations documented; ambiguous rows quarantined; no automatic canonical merge/import.

### P1 — Founder Knowledge Hub completion

**Goal:** Founder sources ও editorial lifecycle নিরাপদে সম্পন্ন করা।

- [ ] Migration 034-এর isolated MySQL apply/replay/rollback এবং uniqueness tests সফল করা।
- [ ] Founder source lifecycle-এর authenticated HTTP role, CSRF, audit persistence ও RBAC tests সফল করা।
- [ ] Source ownership/authorization এবং exact official URLs যাচাই করা।
- [ ] API/RSS adapter কেবল অনুমোদিত ও platform-compliant access থাকলে তৈরি করা।
- [ ] Source provenance, deduplication, correction/takedown history ও retention policy যাচাই করা।
- [ ] Editorial review এবং public publication আলাদা ধাপ হিসেবে রাখা।
- [ ] Public publication-এর আগে explicit editorial policy ও approval।
- [ ] Backup/restore proof এবং পৃথক approval ছাড়া Migration 034 Production-এ প্রয়োগ নয়।

**Exit criteria:** Isolated DB + authenticated runtime pass; approved source access; security review; publication remains opt-in and auditable.

### P2 — Public Website, accessibility and content operations

**Goal:** Public user journeys সহজ, দ্রুত, দ্বিভাষিক ও accessible করা।

- [ ] Homepage, organization, news, notices, join, donate, contact ও founder journey mobile/desktop review।
- [ ] বাংলা/ইংরেজি content parity এবং language-switch consistency যাচাই।
- [ ] Keyboard navigation, focus, semantic headings, form labels, validation feedback ও contrast audit।
- [ ] Image sizing, caching, asset loading এবং Core Web Vitals baseline সংগ্রহ।
- [ ] SEO title/description/canonical/structured data/sitemap consistency যাচাই।
- [ ] Public form spam/rate limit, privacy notice, consent এবং retention policy পর্যালোচনা।
- [ ] Homepage Builder এবং page/menu management-এর preview/publish workflow যাচাই।
- [ ] Meaningful UI redesign-এর আগে ছোট preview milestone ও acceptance criteria।

**Exit criteria:** Real-browser mobile/desktop evidence; accessibility findings triaged; key public journeys end-to-end pass.

### P2 — User Panel and Membership Services (new product phase)

**Goal:** Member, volunteer ও applicant-দের জন্য self-service capability ডিজাইন ও বাস্তবায়ন।

- [ ] User stories, data minimization, threat model এবং role model লিখুন।
- [ ] Account registration/activation/recovery policy নির্ধারণ।
- [ ] Member/volunteer profile ও consent controls।
- [ ] Application submission, status tracking এবং notification preferences।
- [ ] Admin approval, rejection, correction এবং audit lifecycle।
- [ ] Digital membership card-এর verification, expiry/revocation ও privacy model।
- [ ] Authentication, authorization, CSRF, rate limit ও account recovery tests।
- [ ] Existing Admin identity/role model-এর সঙ্গে safe integration।
- [ ] Production release-এর আগে privacy/security review।

**Exit criteria:** Approved requirements; secure account lifecycle; role-aware end-to-end tests; no sensitive personal data exposed publicly.

### P2 — Project Management and Transparency

**Goal:** প্রকল্প ও জনকল্যাণমূলক কাজের অগ্রগতি প্রমাণসহ প্রকাশযোগ্য করা।

- [ ] Project/campaign registry, owner, geography, timeline ও status।
- [ ] Milestone, budget allocation, expense linkage ও approval boundaries।
- [ ] Evidence/media upload with access controls.
- [ ] Outcome metrics and periodic reporting.
- [ ] Public impact dashboard with reviewed aggregate data only.
- [ ] Financial figures reconciled and approved before publication.
- [ ] Privacy review: no public household/person-level sensitive records.
- [ ] Audit trail and report versioning.

**Exit criteria:** Finance reconciliation evidence; approved publication workflow; privacy-safe public aggregation.

### P3 — Automation, observability and engineering quality

- [ ] Admin Development Activity Dashboard (PR #123): exact-HEAD 28-job isolated CI pass and Code Review are recorded; obtain a distinct exact-HEAD Security Review and reviewer confirmation of remaining review threads before release-gate progression.
- [ ] Admin Role × Route × Action Permission Matrix (PR #119): keep route-level authentication/permission gates separate from action-level checks; obtain reviewer confirmation for outdated P2 threads before treating the documentation gate as closed.
- [ ] CI workflow coverage and branch path filters review।
- [ ] Scheduled workflow alerts, retry policy ও failure summaries।
- [ ] Deployment health checks and rollback runbook.
- [ ] PageSpeed/Lighthouse result only when configured credentials/runner exist; otherwise mark skipped.
- [ ] PHP 7.0 compatibility checks for supported code.
- [ ] Integration fixtures and deterministic test data.
- [ ] Dependency/security review cadence.
- [ ] Documentation freshness check for routes, permissions and feature inventory.

## 4. Delivery sequence

| Sequence | Workstream | Dependency |
|---|---|---|
| 1 | PR release gate cleanup (#108, #111–#117) | Exact HEAD CI and reviews |
| 2 | Backup/recovery evidence | Isolated environment and operator-approved procedure |
| 3 | Admin security acceptance | Disposable DB and role matrix |
| 4 | Locality source comparison | Source register, namespace and license evidence |
| 5 | Founder Hub acceptance | Backup gate, isolated migration/runtime tests |
| 6 | Public UX/accessibility | Approved QA URL and browser evidence |
| 7 | User Panel | Requirements, threat model and identity architecture |
| 8 | Project/Transparency | Finance controls and privacy review |
| 9 | Production release | All relevant gates and post-deploy verification |

Parallel development is encouraged where dependencies do not overlap. A blocked Production gate must not block independent documentation, test, UX or isolated-environment work.

## 5. Definition of Done (DoD)

A roadmap item is done only when all applicable points are satisfied:

- Scope and acceptance criteria are documented.
- Implementation is committed to a dedicated branch/PR.
- Relevant automated tests are added and run.
- All required CI jobs on exact current HEAD are completed successfully.
- Code Review and Security Review are complete for exact current HEAD, or an explicitly documented reason explains why a security review is not applicable.
- No unresolved blocking review finding remains.
- User-facing and Admin behaviour is tested in the appropriate environment.
- Documentation and feature inventory are updated.
- Production changes use the approved deployment workflow.
- Post-deploy smoke evidence is captured.
- Database operations have separate approval and verified backup/restore evidence.

## 6. Current known release and QA boundaries

- Main baseline for this roadmap: `52ba1a38e61cf1c557bd8306fdca14e74f315044`.
- PR #117 locality comparison engine is an in-progress branch, not part of this main baseline.
- Admin QA documentation marks full Production acceptance as blocked; isolated CI is not a substitute for authenticated Production acceptance.
- Founder Migration 034 is not authorized for Production execution by this roadmap.
- Automated Founder source collection/publication is not active.
- No Production database migration, canonical locality import or destructive update is authorized by this document.
- A successful public route smoke test does not certify the full application or all Admin roles.

## 7. Progress log

| Date | Change | Evidence |
|---|---|---|
| 2026-12-19 | Initial master roadmap and feature inventory authored against main baseline | Repository route tree, QA docs, roadmap, next tasks and test paths |
| 2026-12-21 | Added active PR #119/#123 state and explicit review gates to feature inventory/roadmap | PR #119 HEAD `50722abd315be900f51d83eb451b0cfd65eb8b45`; PR #123 HEAD `237129bc769be682292b1a65f2dc95c562b6168f`; PR #123 isolated CI run `50542787782` (28/28 success) |

## 8. Related documents

- [Website Feature Inventory](WEBSITE_FEATURE_INVENTORY_BN.md)
- [Existing Development Roadmap](../DEVELOPMENT_ROADMAP.md)
- [Next Tasks](../NEXT_TASKS.md)
- [Admin System QA](../ADMIN_SYSTEM_QA.md)
- [Public Website QA](../PUBLIC_WEBSITE_QA.md)
- [Project Status](../PROJECT_STATUS.md)
- [Security Audit](../SECURITY_AUDIT.md)
