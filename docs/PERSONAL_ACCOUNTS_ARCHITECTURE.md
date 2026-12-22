# Personal Accounts — Architecture and Release Isolation

## Scope
This feature provides public-member accounts. It is not an Admin account system and must not reuse the Admin identity table or session.

## Existing architecture findings
- Admin authentication lives in `includes/admin_auth.php` and uses the `admin_users` table.
- Admin session cookie is `madokmukto_admin`.
- Shared PDO configuration is provided by `includes/db.php`.
- Public request throttling is provided by `includes/public_rate_limit.php` and requires migration 012.
- Public member/volunteer applications in `join.php` are application intake records, not authenticated user accounts.

## New isolated architecture
- Identity table: `personal_users`.
- Email verification: `personal_email_verifications`; only SHA-256 token hashes are stored and links expire after 24 hours.
- Session cookie: `madokmukto_personal`; separate from the Admin cookie and session namespace.
- Routes: `/account/register.php`, `/account/verify.php`, `/account/login.php`, `/account/`, `/account/logout.php`.
- Shared database credentials are read from private hosting config; no credentials are committed.
- Registration and login use the existing privacy-preserving public rate limiter.
- Protected requests re-check account status in MySQL.

## Migration and deployment boundary
Migration 035 is additive and is not automatically applied. It must be reviewed, backed up, tested against an isolated non-production database, and explicitly approved before any database execution. Do not run it against Production as part of feature development.

## CI and merge boundary
The isolated workflow runs on this feature branch and on PRs targeting main. The feature remains in `feature/personal-accounts`; no merge, deployment, or database migration is authorized by this implementation work. A later deployment must use a separately approved release process and explicit database-migration gate.
\n## Extended account services (Migration 036)\n- Password recovery uses random 256-bit tokens, stores only SHA-256 hashes, expires in 30 minutes, consumes outstanding tokens and uses a generic response to reduce account enumeration.\n- Authenticated password change requires the current password and records a security event.\n- Security history stores event labels plus one-way hashes of IP and user-agent values; raw network identifiers are not retained.\n- Private notification inbox supports individual and bulk read acknowledgements.\n- These routes require Migration 036 and must not be exposed before that migration is applied in an approved release.\n