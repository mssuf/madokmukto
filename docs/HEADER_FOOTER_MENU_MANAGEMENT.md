# Header / Footer Menu Management — RED TEAM Mission

## Scope
- Admin route: `admin/site-menu.php`
- Permission: `website.navigation.manage` (only `super_admin` and `admin`)
- Table: `site_menu_items`
- Migration: `database/migrations/025_site_menu_management.sql`
- Public reader: `includes/site_menu.php`
- Public integration: `index.php`
- Admin stylesheet: `assets/css/admin-site-menu.css`

## Preservation guarantees
- The existing Public Header/Footer markup classes, CSS, responsive menu toggle, language switch, CTA treatment, footer columns, branding and contact area remain in place.
- Migration 025 creates the new table only when absent and seeds the existing 11 header links and 7 footer quick links with per-row `NOT EXISTS` guards.
- Existing menu links are not deleted or rewritten by the migration. Unique location/link pairs prevent duplicate links within one menu.
- If the table is missing, empty, or temporarily unavailable, the public reader returns the original built-in menu definitions.
- Existing Admin shared header, navigation groups, logo, icon sizing, responsive behavior and shared CSS are reused; no Admin shell redesign.

## Controls
- Separate Header and Footer menu lists.
- Bangla and English labels, link, sort order, active state, and Header CTA style.
- New entries accept safe anchors, relative internal paths, or HTTPS URLs only. JavaScript/data schemes, protocol-relative URLs, whitespace/control characters, and path traversal are rejected.
- Save and add operations use CSRF validation, transactions, server-side permission checks and required audit events.
- Disabling a menu item is reversible; this module does not delete menu records.

## Safe activation procedure
1. Take and verify a current database backup before applying migrations.
2. Use the Admin Database Update page to apply allowlisted Migration 025 only after the database backup/restore gate is satisfied.
3. Confirm the migration status reports `site_menu_items` present.
4. Open Admin > Header / Footer Menu and verify seeded records before editing.
5. Verify Public Header/Footer in Bengali and English on mobile and desktop.
6. Do not deploy to production until isolated staging CRUD, role-deny, CSRF, migration replay, responsive QA and rollback checks pass.

## Verification boundary
GitHub CI verifies PHP syntax and source contracts. It does not execute MySQL migration replay, authenticated browser CRUD, database concurrency/rollback, or live production deployment. No production database write or deployment is part of this mission.
