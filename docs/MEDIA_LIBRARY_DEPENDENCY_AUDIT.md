# Media Library Dependency Audit

**Audit date:** 2026-12-14  
**Scope:** Existing `admin/gallery.php`, migration 002, shared Admin authorization/navigation, public Homepage gallery rendering and upload-directory protections.  
**Decision:** Preserve the existing Gallery as the current Media Library foundation. Do not replace its route, table, public section, file paths or visual identity during the next hardening mission.

## 1. Existing implementation and dependencies

| Layer | Current implementation | Audit result |
|---|---|---|
| Admin route | `admin/gallery.php` | Existing upload, status change and delete interface; not a full asset library |
| Database | `database/migrations/002_media_gallery.sql` | `media_gallery` table; InnoDB; admin-user FK; title, file path, alt text, image type, status, uploader and timestamp |
| Migration runner | `admin/database-update.php` | Migration 002 is allowlisted and expects `media_gallery` |
| Runtime fallback | Gallery page attempts `CREATE TABLE IF NOT EXISTS` | Duplicates schema ownership; catches errors and continues |
| Authorization | `content.manage` | Super Admin, Admin and Editor can access current Gallery |
| Navigation | Shared Admin Content group | Gallery route already linked as “মিডিয়া” |
| File storage | `uploads/gallery/` | Created by Gallery at runtime; random 18-byte filename; JPEG/PNG/WebP only; max 5 MB |
| File validation | finfo MIME + `getimagesize()` | Basic content check; no pixel/dimension ceiling or explicit decode/re-encode |
| Upload protection | Root `.htaccess`, uploads `.htaccess`, Gallery-created subfolder `.htaccess` | Apache defense-in-depth denies executable extensions; verify actual HostNin web-server behavior on staging |
| Public integration | `includes/public_sections.php` | Reads only `published` media, newest first, maximum 6 |
| Public presentation | Homepage `#gallery` section | Existing 3-column grid; 2-column tablet and 1-column narrow mobile layout |
| Audit trail | `admin_audit_required()` | Upload, status changes and deletion emit audit events |

## 2. Verified dependencies

- Migration 002 is registered in the Admin migration allowlist and expects `media_gallery`.
- The public Homepage consumes the same `media_gallery` records created by the Admin Gallery.
- Public display filters by `status='published'`, so draft and archived assets are not shown.
- Existing file paths are stored relative to the project root as `uploads/gallery/<random-name>.<ext>`.
- Existing root upload rules deny common executable file extensions.
- Current Gallery uses the shared Admin header and the existing `content.manage` permission.
- The existing homepage section and its CSS must be preserved; no new public media route is required for the first hardening pass.

## 3. Findings and risk ranking

### P1 — Runtime compatibility: direct mbstring dependency
The upload title validation calls `mb_strlen()` directly. The Homepage Builder already has a tested UTF-8 fallback for installations without mbstring, but Gallery does not. On a PHP installation without mbstring, an upload POST can fail with an undefined-function error. Reuse a shared UTF-8-safe length helper or implement an equivalent local fallback, then test Bengali limits with `php -n`.

### P1 — Upload acceptance is not covered by runtime tests
No Gallery-specific upload/CRUD contract or isolated authenticated HTTP acceptance test exists. Existing tests cover Admin route presence and generic permissions, not multipart upload, actual file bytes, status visibility, deletion cleanup or audit records.

### P1 — Image resource limits are incomplete
The 5 MB limit and MIME/dimension probing are useful but there is no explicit maximum width, height or total pixel count. Add bounded image dimensions and safe failure behavior before expanding uploads. Assess whether re-encoding is compatible with current hosting libraries before adopting it.

### P1 — Permission is broad for destructive media actions
All Gallery operations use `content.manage`. That currently allows Editors to upload, publish/archive and permanently delete images. Before introducing richer asset management, split upload/manage/publish/delete capabilities only with a backward-compatible permission map and explicit deny tests. Do not silently revoke current role access during this audit.

### P2 — Schema ownership is duplicated
Migration 002 is the intended schema source, but `gallery.php` also creates the table on page load. This makes runtime schema changes implicit and hides deployment ordering. Preserve the fallback until staging confirms migration coverage, then plan a separately tested transition to migration-owned schema readiness.

### P2 — Delete is permanent and has no usage/reference check
The module deletes the database row inside a transaction and removes the corresponding file after commit. It does not have a recycle bin, restore window, usage tracking or references from other content modules. Keep the current public Homepage behavior, but introduce reference checks and reversible deletion before adding reusable media assets.

### P2 — File storage behavior needs staging confirmation
The code creates `uploads/gallery/.htaccess` at runtime. Root and uploads-level Apache rules also exist, but production web-server type/configuration and actual directory permissions have not been independently verified. Confirm directory write/read behavior, script execution denial, MIME delivery and cache headers on an isolated staging host.

### P2 — Limited asset management features
Current scope is a recent-image gallery (maximum 100 Admin rows; six published public images), not a general Media Library. Search/filter, pagination, edit metadata, folders/collections, usage tracking, variants/thumbnails, bulk operations and restore are absent. Do not add them before upload integrity and authorization tests pass.

## 4. Safe implementation sequence

1. Add Gallery-specific static contracts and a shared UTF-8 length fallback.
2. Add isolated MySQL + authenticated HTTP acceptance for role denial, upload validation, successful multipart upload, status transitions, public published-only rendering, audit events and safe deletion.
3. Add dimension/pixel ceilings and tests for invalid, oversized and malformed image inputs.
4. Verify the upload directory and executable-file denial on staging, including HostNin's actual web-server behavior.
5. Design granular media permissions with compatibility for existing Super Admin/Admin/Editor roles.
6. Add media usage/reference tracking and soft-delete/restore before introducing reusable assets.
7. Only then expand the current Gallery into a full Media Library with search, filters, pagination and metadata editing.

## 5. Release gates and non-claims

- SEO Settings authenticated HTTP acceptance passed CI run #987, including role denial, markup rejection, CSRF-protected save, MySQL persistence, bilingual Homepage metadata rendering and audit-event coverage.
- CI run #987's PHP syntax, Homepage Builder MySQL, Migration 010 MySQL and Homepage Builder/SEO HTTP jobs passed.
- CI run #987's production responsive browser job did not pass because the live origin presented a Security Verification challenge; responsive layout is therefore not verified.
- No production migration, production DB write, PR merge or deployment was performed.
- Gallery multipart runtime, real HostNin storage behavior, production Admin CRUD and backup/restore remain unverified.


## Image resource-limit verification — 2026-12-14

- The shared upload validator enforces a maximum dimension of 8,000 pixels per side and a maximum total image area of 20 megapixels before the uploaded file is moved into the Gallery storage directory.
- Added regression fixtures that mutate PNG IHDR width/height values to verify both the per-side ceiling and total-pixel ceiling. The tests run in the existing PHP security-contract step both with normal PHP configuration and with `php -n` (no ini/extension loading).
- These are source-level/CI checks only. They do not replace HostNin staging checks for actual upload directory permissions, web-server script execution denial, or image delivery behavior.

## Follow-up implementation — Media Library lifecycle

Migration 027 and the Gallery integration now provide additive `media_gallery_usage` and `media_gallery_trash` tables. Published Homepage Gallery media is tracked as a `homepage_gallery/published-feed` reference. Trash is blocked while references exist; the operator must archive the image first. Moving an unreferenced image to trash retains its database record and uploaded file. Restore removes the trash marker and returns the item as a draft. The public Homepage excludes trashed items when Migration 027 is present, while the old published-only query remains available before the migration is installed.

The implementation intentionally has no permanent purge endpoint. Future purge must have a retention policy, separate permission, backup/restore evidence, usage recheck, file-path allowlisting and post-commit cleanup. HostNin storage, `.htaccess` execution rules and production database migration state remain unverified.
