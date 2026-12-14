# RED TEAM — Continuous Public Design Preview Audit

**Project:** Madokmukto Foundation  
**Branch:** `red-team/phase-0-dependency-matrix`  
**Audit date:** 2026-12-14  
**Mode:** Source inspection only. No deployment or live-site modification.

## 1. Owner requirement

The owner wants to review the actual Public Website design as development progresses, request revisions before final release, and see the result on mobile, tablet and desktop. Design review must run alongside Public Website and Admin System development, without pausing core work or adding a subdomain.

## 2. Existing preview capability found

The current branch already contains a protected Homepage Builder preview flow:

- `admin/homepage-builder.php` lists revisions and provides a Preview action.
- The Builder embeds the actual public homepage in an iframe and links to Bengali and English preview views.
- `index.php?homepage_preview=<revision-id>` requires an authenticated Admin session and the `homepage.content.manage` permission.
- The preview loads a selected draft/approved/published revision into the existing homepage template; it does not change the live publication pointer.
- The Builder follows Draft → Preview → Approval → Publish → Live Verification → Rollback.
- Approval and publishing use separate permissions and maker-checker restrictions.

This is a real template-based preview mechanism in source, not merely a concept image. However, it is on the unmerged development branch and is not evidence that the feature is available on the live HostNin installation.

## 3. Important limitation

The current Homepage Builder is intentionally content/section-control only:

- It can toggle allowlisted homepage sections.
- It can edit allowlisted Bengali/English plain-text fields.
- The code-owned template, CSS, layout, order, icons, images and behavior are not editable through this Builder.

Therefore, a request to revise the visual design itself (layout, spacing, colors, typography, responsive composition, imagery or navigation) remains a Red Team code change, followed by a fresh actual-template preview and regression tests. The owner must not be told that the current Builder can perform unrestricted visual redesign.

## 4. Required continuous preview workflow

At each meaningful Public Website design milestone:

1. Preserve the current working design and record the baseline.
2. Implement the next bounded UI milestone on the development branch.
3. Run PHP syntax, existing automated tests and responsive/static checks.
4. Prepare a revision-based actual homepage preview using the protected Builder flow where the preview infrastructure is available.
5. Provide Bengali and English preview links and mobile/tablet/desktop captures or a browser preview from an approved isolated environment.
6. Clearly label what is implemented, what remains placeholder, and what is not yet tested.
7. Collect owner feedback and convert each accepted request into a bounded change.
8. Implement the requested change, rerun regression/responsive checks, and show the revised preview.
9. Do not publish a revision or deploy to production without the separate release authorization.

## 5. Current blockers and boundaries

- No approved staging URL is recorded for responsive Playwright/browser QA.
- The current PR is Draft and unmerged; do not assume its preview route is live.
- No new subdomain or hosting environment is authorized or required.
- Do not expose a draft preview publicly. It must remain authenticated and permission-gated.
- Do not use a screenshot mockup as proof of a working preview.
- If a browser preview/capture cannot be run in the current environment, state that limitation and provide source-grounded status rather than inventing a screenshot or URL.

## 6. Acceptance criteria

- [ ] Existing Homepage Builder preview route remains authenticated and permission-gated.
- [ ] Draft preview does not modify the live publication pointer.
- [ ] Bengali and English views render the selected revision.
- [ ] Preview is checked at mobile, tablet and desktop widths in an approved isolated browser environment.
- [ ] Owner can request a design revision before release.
- [ ] Every revision is regression-tested and re-previewed.
- [ ] Publish/production release remains a separately authorized action.

## 7. Audit result

**Source finding:** A genuine authenticated, revision-based public homepage preview already exists in the development branch. It supports review of the actual template and current responsive CSS for a selected homepage content revision. The Builder does not yet provide unrestricted visual layout editing; visual design changes require code changes by Red Team.

No production deployment, public preview exposure, database write, merge or release was performed.
