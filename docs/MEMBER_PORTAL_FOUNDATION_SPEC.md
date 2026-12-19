# Member Portal Foundation — Architecture and Safety Specification

**Status:** Proposal only; no authentication or database changes are included.
**Baseline:** `52ba1a38e61cf1c557bd8306fdca14e74f315044`

## 1. Verified current state

- Public membership applications are submitted through `join.php`.
- New member applications are stored in `members` with status `pending`.
- The Admin Members module manages member records and approval status.
- The existing Admin session and RBAC implementation is for staff administration; it is not a member authentication system.
- The current member record fields include member code, name, phone, email, area, status and timestamps. These fields alone do not prove that an applicant controls the supplied email address or phone number.

## 2. Phase 1 objective

Establish a read-only Member Portal for approved members only, with strict account-to-member binding and no access to other members' records.

Proposed initial capabilities:
1. Secure sign-in and sign-out.
2. View own membership status and approved profile fields.
3. View own membership code and application/approval dates.
4. Request a profile correction for Admin review; no direct write to canonical member data.
5. View account security and sign-in guidance.

Out of scope for Phase 1: payments, donations, financial statements, volunteer administration, member-to-member search, public member directory, and self-service changes to approval status.

## 3. Identity and account-linking requirements

Do not treat a matching name, phone number, email address or member code as sufficient proof of identity.

Before implementation, choose and verify one organization-approved account enrollment method:
- Admin-issued one-time activation invitation delivered through a verified channel; or
- A documented, rate-limited verification flow using an authorized email/SMS provider.

The enrollment flow must:
- Bind exactly one portal account to exactly one approved member record.
- Require the member record to be approved before activation.
- Prevent duplicate account binding and account enumeration.
- Use expiring, single-use activation tokens stored only as secure hashes.
- Rate-limit requests and verification attempts.
- Avoid exposing whether a particular email, phone number or member code exists.
- Provide a safe recovery process that does not rely only on public member data.

No provider, delivery credentials, or verified contact channel is assumed to exist.

## 4. Proposed data model (design only)

A future additive migration may introduce a dedicated `member_accounts` table with:
- Primary key and unique member foreign key.
- Password hash using PHP's supported password API.
- Account status (pending activation, active, locked, disabled).
- Email/phone verification timestamps only where the corresponding channel is verified.
- Password-change and last-login timestamps.
- Created/updated timestamps.

A separate table should hold hashed, expiring activation/recovery tokens with single-use state and attempt limits. Raw tokens must never be stored or logged.

Do not add login credentials directly to the existing `members` table. Do not create or apply a migration as part of this proposal.

## 5. Authorization and privacy

- Use a dedicated member session name and session namespace, separate from Admin.
- Enable strict session mode, cookie-only sessions, HttpOnly, Secure on HTTPS, and SameSite protection.
- Regenerate the session ID after successful authentication and privilege changes.
- Enforce ownership in every query (member ID from the authenticated server-side session, never a submitted member ID).
- Deny by default; reject disabled, unapproved, unlinked or stale accounts.
- Protect every state-changing request with CSRF validation.
- Apply no-store/private cache headers to authenticated pages.
- Escape all displayed member-supplied text.
- Keep private contact information out of URLs, logs, analytics and error messages.
- Audit sign-in, sign-out, activation, recovery and profile-correction requests without recording passwords, tokens or unnecessary personal data.

## 6. Required tests before implementation approval

1. Unauthenticated requests cannot access portal pages.
2. Pending, rejected, inactive and disabled members cannot sign in.
3. One account cannot bind to multiple member records.
4. Two accounts cannot bind to the same member record.
5. A member cannot read another member's data by changing URL, query, form or JSON identifiers.
6. Unknown account and wrong password responses do not reveal account existence.
7. Expired, replayed and malformed activation/recovery tokens are rejected.
8. Rate limits apply to sign-in, activation and recovery.
9. Missing and incorrect CSRF tokens reject state-changing requests.
10. Session fixation, logout and disabled-account invalidation are covered.
11. Passwords and tokens never appear in logs or responses.
12. All runtime tests use synthetic accounts and a disposable CI database.

## 7. Release gates

- Organization approves the identity verification and account recovery method.
- Data protection and retention rules are documented.
- Implementation and migration are tested in isolated CI.
- Dedicated member-route authorization and HTTP runtime contracts pass.
- Security review passes on the exact final commit.
- Backup/restore evidence is independently verified before any production schema change.
- Production migration requires separate explicit approval. This specification grants no such approval.

## 8. Immediate next implementation slice

After the identity method is approved, implement the isolated member authentication helper and route contract first. Keep the portal read-only until ownership, lifecycle and audit tests pass. Do not expose a login form that cannot securely verify identity.
