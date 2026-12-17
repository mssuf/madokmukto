# Public Website Feature Status

**Baseline:** `main` at `300cdd02720610f2c7b99a5791590b51662a6dd9` (2026-12-15)  
**Production:** https://madokmuktofoundation.com/

## Status policy

- **NOT BUILT:** no implementation evidence found.
- **IN DEVELOPMENT:** implementation is being changed.
- **BUILT:** implementation exists, but end-to-end acceptance is incomplete.
- **INTEGRATION PENDING:** frontend/backend/database/admin connection is incomplete or unverified.
- **TESTING:** automated or manual acceptance is underway.
- **ACTIVE:** feature passed the relevant Production user workflow and integration checks.
- **BLOCKED:** a known dependency prevents safe completion.

A route responding to HTTP 200, a source contract, or a CI job alone does not make a whole feature ACTIVE.

## Current evidence-based matrix

| Public feature group | Current status | Evidence / remaining work |
|---|---|---|
| Foundation homepage and public layout | TESTING | Production smoke and responsive browser QA passed for configured journeys; full visual/content review remains. |
| Foundation information / organization | BUILT | Organization route and Admin organization workflow have CI coverage; verify published content and all breakpoints. |
| News and activities | BUILT | Public route and authenticated Admin runtime CI coverage; verify complete editor-to-publication workflow in Production. |
| Notices | BUILT | Public notice route and Admin runtime CI coverage; verify attachments, archive and search end-to-end. |
| Contact and inquiry forms | BUILT | Contact/Join HTTP and MySQL CI coverage; Production submission and Admin review acceptance still required. |
| Volunteer applications | BUILT | Join route and Admin volunteer/member runtime tests exist; Production approval/status lifecycle not fully verified. |
| Membership | BUILT | Admin member workflows and public join path have CI coverage; public membership-specific lifecycle and ID/renewal require acceptance. |
| Donation information and records | BUILT | Public donation and Admin funds/finance CI coverage; payment gateway is not claimed active. |
| Projects, campaigns and activities | BUILT | Campaign/fund and activity tests exist; validate public presentation and full Admin-to-public publication. |
| Gallery / media | BUILT | Media Gallery and Media Library contracts/integration tests exist; Production storage and complete media workflow need acceptance. |
| Education / awareness resources | INTEGRATION PENDING | Content may be published through existing page/news structures; dedicated learning/resource journey requires audit. |
| Community submissions | BUILT | Community Data route and locality preview contracts exist; Production moderation and source verification remain. |
| Global search / discovery | IN DEVELOPMENT | Full-site search/filter coverage needs a dedicated implementation audit. |
| Bangladesh location directory | IN DEVELOPMENT | Locality schema/import preview code exists; nationwide source coverage and Production schema are unverified. |
| Visitor analytics | BUILT | Analytics runtime CI exists; validate consent/privacy behavior and Production reporting. |
| Newsletter / event registration / social sharing | INTEGRATION PENDING | Dedicated end-to-end activation evidence is not yet established. |

## Activation requirements

For every row to become **ACTIVE**, verify the actual public interface, backend validation, database persistence, Admin permission/workflow, public display, failure states, mobile layout and Production behavior. Keep payment gateway and sensitive personal-data features disabled until provider/compliance and privacy checks are complete.

## Next actions

1. Complete the post-PR #34 authenticated Database Preflight and resolve the exact Migration 029 diagnostic stage.
2. Audit every public route and CTA/button/form, including empty/error/loading states and internal links.
3. Capture mobile/desktop design previews and obtain review before major visual changes.
4. Add end-to-end tests for each remaining public-to-admin workflow.
