# Website Feature Inventory — মাদকমুক্ত ফাউন্ডেশন

**Repository:** https://github.com/mssuf/madokmukto  
**Production URL:** https://madokmuktofoundation.com/  
**Baseline:** `main` @ `52ba1a38e61cf1c557bd8306fdca14e74f315044`  
**Inventory date:** 2026-12-19

## 1. উদ্দেশ্য ও স্ট্যাটাসের অর্থ

এই নথি Repository-তে থাকা বাস্তব route, module, test ও project documentation-এর ভিত্তিতে তৈরি। কোনো route বা source file থাকা মানেই সেটি Production-এ সম্পূর্ণভাবে গ্রহণযোগ্য—এমন দাবি করা হচ্ছে না।

- **Implemented in repository:** বর্তমান `main`-এ route/module/source বা সংশ্লিষ্ট test রয়েছে।
- **Partially verified:** কিছু automated বা public smoke evidence রয়েছে; পূর্ণ authenticated Production acceptance নেই।
- **In development:** আলাদা PR/branch-এ কাজ চলছে; `main`-এ থাকা নিশ্চিত নয়।
- **Planned / not verified:** roadmap-এ প্রস্তাবিত বা বর্তমান প্রমাণে নিশ্চিত নয়।

## 2. Public Website

### 2.1 Public routes

| Route | Purpose | Inventory status |
|---|---|---|
| `/` / `index.php` | Homepage | Implemented; public smoke evidence exists |
| `organization.php` | Organization information | Implemented |
| `news.php` | News and activities listing | Implemented |
| `notice.php`, `notices.php` | Notice access/listing | Implemented |
| `join.php` | Join/member/volunteer application entry | Implemented; form runtime tests exist |
| `donate.php` | Donation information/submission | Implemented; public donation runtime test exists |
| `contact.php` | Contact form and contact information | Implemented; runtime test exists |
| `founder.php`, `founder/founder.php` | Founder profile entry/profile | Implemented; profile contract exists |
| `page.php` | Dynamic content page | Implemented |
| `community-submit.php` | Community information submission | Implemented; inspect workflow before claiming full live acceptance |
| `locality-options.php` | Locality options endpoint | Implemented |
| `privacy.php` | Privacy policy | Implemented |
| `terms.php` | Terms and conditions | Implemented |
| `sitemap.php` | Dynamic sitemap | Implemented |
| `robots.txt` | Crawler policy and sitemap declaration | Implemented |
| `404.php` | Not-found page | Implemented |

### 2.2 Public experience and content capabilities

- Homepage sections and configurable homepage content.
- Organization information and public profile content.
- News/activity and notice publishing routes.
- Join, donation and contact journeys.
- Founder profile with bilingual profile data and structured data contract.
- Dynamic pages and legal/policy content.
- Dynamic sitemap and robots directives.
- Locality options and community submission entry points.
- Responsive presentation and public SEO checks are part of CI/QA, but a passing configured test must be distinguished from a real-browser Production acceptance run.

### 2.3 Public acceptance gaps

- Verify every public form end-to-end with approved test data and safe delivery/retention behaviour.
- Confirm bilingual completeness and language switching on all public routes.
- Run real mobile/desktop browser QA against an approved QA URL.
- Validate accessibility, keyboard use, contrast, labels, error recovery and performance.
- Confirm public-facing donation instructions, payment reconciliation and receipt lifecycle with authorized operational owners.
- Do not claim a public user account/dashboard unless implemented routes and acceptance evidence are added.

## 3. Admin Management System

The following Admin routes exist in the baseline repository. Route existence is not proof that every action is production-certified.

| Admin route/module | Responsibility |
|---|---|
| `admin/index.php`, `admin/dashboard.php` | Login entry and dashboard |
| `admin/account.php`, `admin/logout.php` | Account and session lifecycle |
| `admin/users.php` | Admin user management |
| `admin/members.php`, `admin/volunteers.php` | Member and volunteer management |
| `admin/organization.php` | Organization structure/content |
| `admin/news.php`, `admin/activities.php` | News and activity management |
| `admin/notices.php` | Notice management |
| `admin/contact-messages.php` | Contact message handling |
| `admin/notifications.php` | Admin notifications |
| `admin/gallery.php` | Media/gallery management |
| `admin/pages.php`, `admin/homepage-builder.php` | Pages and homepage content |
| `admin/site-menu.php` | Navigation/menu management |
| `admin/site-settings.php`, `admin/seo-settings.php` | Site and SEO settings |
| `admin/campaigns.php` | Campaign/fund management |
| `admin/donation-payments.php`, `admin/receipt.php` | Donation payment and receipt operations |
| `admin/finance.php`, `admin/accounts.php` | Finance/accounting operations |
| `admin/vouchers.php`, `admin/trial-balance.php` | Vouchers and trial balance |
| `admin/finance-report.php`, `admin/finance-adjustments.php`, `admin/finance-reconciliation.php` | Financial reporting, adjustments and reconciliation |
| `admin/community-data.php` | Community data |
| `admin/locality-import.php` | Locality source/import preview |
| `admin/founder-sources.php` | Founder source and editorial intake |
| `admin/analytics.php`, `admin/analytics-live.php` | Analytics |
| `admin/system-health.php` | System health |
| `admin/database-preflight.php`, `admin/database-update.php` | Readiness diagnostics and database update controls |
| `admin/backup-operations.php` | Backup operations |
| `admin/audit-logs.php`, `admin/audit-integrity.php` | Audit history and integrity |
| `admin/evidence-download.php` | Protected evidence download |
| `admin/development-progress.php` | Development progress visibility |

### 3.1 Cross-cutting Admin controls

- Central login/session and route authorization.
- Role-based access and granular permission checks.
- CSRF protection and request validation.
- Audit event recording and integrity verification.
- Permission-aware navigation.
- Safe diagnostic output; credentials, database identifiers and raw exception details must not be exposed.
- Disposable integration tests for HTTP authorization and selected module workflows.

### 3.2 Admin acceptance limitations

The repository's `ADMIN_SYSTEM_QA.md` explicitly states that full Production acceptance is blocked: isolated CI evidence is positive, but no authenticated Production role-by-role CRUD verification has been performed. Household Verification, Support Management, Evidence Management/download authorization, full Media Library lifecycle, payment reconciliation and all module permissions are not certified by the cited public smoke test.

## 4. Founder Profile and Knowledge Hub

- Founder profile route and bilingual profile data.
- Founder CSS/JS assets and SEO metadata.
- Person, NGO and ProfilePage structured-data contract.
- Sitemap integration.
- Founder source registry and source policy.
- Admin source intake and editorial actions (add/edit/verify/disable/soft-remove; submit/review/approve/reject/correct/takedown) in repository implementation.
- HTTP/MySQL integration and source-management contract tests exist.

**Limitations:** Migration 034 is not approved for Production execution by this inventory. Automated source collection is not active; exact organization-authorized source URLs and feed/API permissions are prerequisites. Editorial approval is not automatic public publication. No automatic publication should be enabled without an explicit policy and review.

## 5. Finance, Donations and Accountability

Repository modules include donation payments, receipts, campaigns, finance, accounts, vouchers, trial balance, finance reports, adjustments and reconciliation. Relevant contract and HTTP runtime tests exist.

Still required: end-to-end payment reconciliation evidence, role-specific financial acceptance, audit verification and approved operational procedures. Do not infer that every payment gateway is integrated or that a live transaction was performed.

## 6. Community and Bangladesh Locality Data

- Community data Admin route and public submission endpoint.
- Locality options endpoint and Admin locality import preview.
- National locality source validation, normalization, inspection, quarantine and crosswalk test utilities.
- Bangladesh locality source register and source comparison work are documented in the development stream.
- PR #117 is an in-progress read-only source comparison engine; it is not part of this `main` baseline.

**Safety boundary:** No canonical locality import, Production database migration or data overwrite is authorized by this inventory. Candidate datasets require publisher/version/license/provenance/checksum review, staging validation, human approval and independently verified backup/restore evidence.

## 7. Platform, SEO, Deployment and Quality

- PHP application with PHP 7.0 compatibility maintained as a project constraint.
- GitHub Actions CI for syntax, contracts and selected isolated HTTP/MySQL runtime tests.
- HostNin deployment automation and post-deploy smoke workflow.
- SEO metadata, sitemap and robots support.
- Security headers/routing configuration in `.htaccess`.
- Performance and deployment/QA reports in repository documentation.
- Regression tests for public forms, Admin routes, accounting, backup, Founder Hub, locality intake and other modules.

A workflow being configured or queued is not a successful test. A public HTTP smoke test is not proof of authenticated Admin acceptance.

### 7.1 Active development branches (not included in the main baseline)

- **PR #119 — Admin Role × Route × Action Permission Matrix:** documentation branch `docs/admin-role-route-action-permission-matrix`; latest reviewed branch snapshot documents the public login entry and CSRF-protected logout exception, and distinguishes notification sending and donation-channel management as action-level gates. It is not yet part of `main`; its review threads still require reviewer confirmation even where findings are outdated.
- **PR #123 — Admin Development Activity Dashboard:** branch `feat/live-development-automation-dashboard`; adds a read-only GitHub Actions/open-PR activity panel behind the existing `development.progress.view` permission. Exact branch HEAD `237129bc769be682292b1a65f2dc95c562b6168f` has 28/28 isolated CI jobs successful and a clean Code Review receipt; a distinct Security Review receipt is still pending. The panel explicitly does not claim to expose ChatGPT Scheduled Task runtime state. This feature is not part of the current `main` baseline and is not Production acceptance evidence.


## 8. Planned capabilities — not to be represented as implemented

These are candidate roadmap items and require separate design, security review, implementation and acceptance:

- Member/volunteer self-service User Panel.
- Digital membership card and member status tracking.
- Applicant portal with application status and notifications.
- Project management with milestones, budgets, evidence and outcome reports.
- Public transparency/impact dashboard with approved, aggregated financial and project information.
- Community service request tracking and case workflow.
- Expanded multilingual content and accessibility improvements.
- Verified national locality registry and human-reviewed data stewardship.
- Additional monitoring and operational reporting.

## 9. Evidence sources in this repository

- `DEVELOPMENT_ROADMAP.md`
- `NEXT_TASKS.md`
- `ADMIN_SYSTEM_QA.md`
- `PUBLIC_WEBSITE_QA.md`
- `PROJECT_STATUS.md`
- `SECURITY_AUDIT.md` and `SECURITY_AUDIT_REPORT.md`
- `DEPLOYMENT_STATUS.md` and `DEPLOYMENT_VERIFICATION.md`
- `tests/` contract and runtime suites
- Actual public/Admin PHP route files in the repository tree

## 10. Maintenance rule

Update this inventory whenever a route/module is added, removed, materially changed or accepted. Every feature entry should link to its source route, test and acceptance evidence where practical. Keep implemented, in-development, planned and production-verified states distinct.
