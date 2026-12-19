# Production Backup and Restore Runbook

This runbook is for the production Madokmukto Foundation site hosted on HostNin shared hosting.

## Scope

A recoverable backup must include all of the following:

- The MySQL database used by the live site.
- The deployed application files.
- The server-only `config/config.php` file (never commit or upload it to GitHub).
- Public uploads and media files.
- Private development-issue evidence stored outside the public document root (the `madokmukto-private/evidence` directory).
- Any other server-side files that contain user-generated data.

A GitHub repository checkout or FTP deployment is **not** a complete backup.

## Before a backup

1. Sign in to the hosting control panel using the account owner's normal secure login.
2. Identify the live document root and the exact MySQL database used by the site. Do not guess database names.
3. Confirm that the private evidence directory is outside the public document root.
4. Use the hosting provider's account backup feature, if available, to create a full account backup. If full-account backups are unavailable, separately export the database and copy every file listed in the scope above.
5. Store a second copy in a separate, access-controlled location. Encrypt backup archives before moving them off the hosting account.
6. Record the backup date, covered database/site, archive size, and whether the export completed. Never place passwords, database credentials, or backup download links in Git.

## Database export

1. Open the hosting control panel's database administration tool (phpMyAdmin on the current hosting setup).
2. Select the exact live database identified from the server-side configuration.
3. Use Export and choose SQL. Prefer the tool's quick export only when it includes the complete database structure and data; otherwise use the custom export with all tables and routines supported by the host.
4. Download the SQL file to a trusted device and protect it as confidential data.
5. Confirm that the export file is non-empty and has a plausible size. This is only a basic integrity check, not proof that the backup can be restored.

## Restore procedure

**Do not restore over production as a first test.**

1. Provision an isolated staging site, a separate empty MySQL database, and staging-only storage paths. Do not expose the staging application publicly.
2. **Before copying or importing any production-derived data**, restrict the staging application and its infrastructure to authorized recovery personnel. Enforce a VPN, IP allowlist, or strong authentication at the network/application boundary. Keep these controls enabled throughout restore, validation, and cleanup; a non-public URL is not an access control.
3. Prepare the application files in the restricted staging environment. Keep private evidence outside the staging document root. If the backup contains the production server-only configuration, retain it only as protected source material and replace its database credentials, storage paths, session settings, and other environment-specific values with staging-only values before the staging application is started. Never let staging use production credentials.
4. Verify that staging has no network route or credentials that permit connections to Production, and that its application configuration points only to the staging database and staging storage.
5. Only after steps 1–4 pass, import the SQL backup into the separate staging database and restore the remaining files from the same backup reference.
6. Verify administrator login, public routes, database-backed Admin pages, uploads, private-evidence authorization/download, and a representative finance/community report. Keep private evidence access restricted during testing.
7. Check PHP and database logs for restore errors, confirm no Production data was accessed or changed, and clean up temporary copies and credentials securely while staging access restrictions remain enabled.
8. Only after a successful isolated staging restore should an authorized site operator separately plan any Production recovery window. Take a fresh pre-restore backup first; this runbook does not authorize a Production restore.

## Recovery safety checks

- Never publish SQL dumps, configuration files, private evidence, or backup archives under the public web root.
- Never send database credentials or backup archives through public chat or commit them to GitHub.
- Do not delete the existing production database or files until the restored copy has been verified.
- A backup is not considered restore-tested until an isolated restore has completed and the key checks above have passed.

## Current verification status

This document is an operational procedure, not evidence that HostNin backups are enabled or that a restore has been performed. The hosting account's backup schedule, retention, off-site copy, and restore capability must be confirmed in the hosting control panel by an authorized account operator.


## Admin Backup Operations register (Migration 028)

The Admin route `/admin/backup-operations.php` is an evidence register, not a backup engine. A Super Admin may record an externally created backup, its scope, storage class, archive size, SHA-256 value, encryption/offsite flags and retention date. A record starts as **Recorded** and may be marked **Verified** only after the operator attests to full scope, encryption, an offsite copy, archive size and a checksum value.

**Verified means the operator completed the metadata checklist.** The application does not access the archive, recompute its checksum, verify remote existence, or perform a restore. A restore rehearsal may be recorded only against a Verified **Full account** backup and only for an isolated staging environment. Database-only and files-only records are inventory/metadata attestations, not independently recoverable backup sets: neither may be used as the backup reference for a restore rehearsal or recovery-readiness sign-off. If partial archives are produced, retain their component references and manifests in the restricted evidence store; do not treat separate partial records as one complete set in Migration 028, because the register has no recovery-set grouping model. Before a rehearsal, create and verify a complete Full account recovery package with one unique backup reference and a manifest covering the database, all required application/configuration files, public media, private evidence and other server-side user data. The record captures the operator's result and summary; it does not independently prove the statement. Production restore is deliberately not exposed.

Records are append-oriented: backup rows cannot be deleted through the Admin module, restore evidence is retained, and foreign-key restrictions prevent deleting a backup with restore-test history. Retention dates are reminders only. No archive is automatically deleted or purged.

The module does not create/download/decrypt/restore archives, invoke shell commands, or store database credentials, configuration contents, archive paths, or download URLs. HostNin's actual backup schedule, archive existence, encryption and storage location must still be verified in the hosting control panel.

**Release-enforcement prerequisite:** The Full-account-only rule is operationally enforceable only when the deployed Admin application filters restore-test choices to Verified Full account records with every required coverage flag, rechecks the same eligibility against the locked backup row on submission, and limits Database Preflight restore evidence to passed isolated-staging tests linked to those qualifying records. Until that application version is merged, deployed and verified, do not record restore-test results in Migration 028 or treat its restore evidence as recovery-readiness proof. This runbook does not imply that a pending code change is already active in Production.

## Backup-type coverage rules

The Admin verification checklist is evaluated against the selected backup type rather than requiring every backup type to contain every recovery component:

- **Full account:** database, application files, public uploads/media, private evidence, and server-only configuration.
- **Database only:** database coverage only. This is a partial archive and is not independently recoverable or eligible for restore-test/recovery-ready sign-off.
- **Files only:** application files, public uploads/media, private evidence, and server-only configuration only. This is a partial archive and is not independently recoverable or eligible for restore-test/recovery-ready sign-off.

A database-only archive and one or more files-only archives do not become a single recoverable set merely because they relate to the same site or date. Migration 028 records one backup reference per row and does not model component grouping. Keep partial component references/manifests in the restricted external evidence store. For Migration 028 restore evidence and recovery-readiness sign-off, first assemble and verify all required components as one complete Full account recovery package, give it one unique backup reference, and record that complete package as **Full account**. Never attach a restore-test result to an individual partial record.

Every type still requires the existing encryption, offsite-copy, archive-size, and SHA-256 metadata checks before an operator can mark it Verified. This is a metadata policy check only; it does not inspect or restore the archive.

## Evidence standard for a recoverable backup

Use this evidence checklist for each backup cycle. Keep the evidence package in the organization's restricted operations store; do not commit archives, SQL dumps, private evidence, credentials, encryption keys, private URLs or raw server paths to GitHub.

### 1. Archive identity and scope

Record:

- A unique operator-generated backup reference and UTC completion timestamp.
- Backup type (full account, database-only or files-only) and a component-by-component coverage manifest.
- Archive format, final encrypted archive size in bytes and SHA-256 of the final encrypted bytes.
- Encryption method/provider, encryption status and key-custody reference. Never record the key or recovery phrase in the evidence register.
- Off-site destination class, access-control owner and retention/immutability policy. Do not record a public download URL.
- Operator identity and the independent reviewer, where available.

A checkbox or operator note is an attestation, not independent proof. Preserve provider completion receipts and restricted-storage audit evidence separately.

### 2. Checksum verification

Calculate the digest only after the archive has reached its final encrypted form. Recalculate it after copying to the off-site destination and compare the two values. A matching digest establishes byte-for-byte consistency between those copies; it does not prove that the archive can be decrypted or restored.

Examples on an authorized operator workstation:

- Linux/macOS: `sha256sum backup-archive.enc`
- Windows PowerShell: `Get-FileHash .\\backup-archive.enc -Algorithm SHA256`

Keep the resulting digest with the restricted evidence record. Do not upload the archive to an online checksum service.

### 3. Encryption and key custody

- Confirm encryption is applied to the archive before off-site transfer and that the destination enforces access control.
- Store decryption material separately from the archive, with access limited to designated recovery operators.
- Confirm that an authorized recovery operator can retrieve the key through the approved key-custody process. Do not test by placing keys in source control, tickets or chat.
- Record the encryption/key-custody procedure identifier, not the secret itself.

### 4. Isolated restore rehearsal

A restore is proven only after the encrypted archive has been retrieved, decrypted through the approved process and restored in an isolated staging environment.

- Before importing any production-derived backup, restrict the staging application and its infrastructure to authorized recovery personnel. Enforce a VPN, IP allowlist or strong authentication at the network/application boundary; do not rely on non-public links or obscurity. Keep the environment private throughout restore, validation and cleanup.
- Use a separate staging database, staging storage paths and staging-only credentials. Verify that staging cannot connect to Production.
- Restore the database and all file components from the same **Full account** backup reference. Do not use a database-only or files-only record as the restore-test reference.
- Verify expected table presence and plausible row counts; administrator authentication; public routes; database-backed Admin pages; uploads/media; private-evidence access controls; and representative finance/community reports.
- Check application and database logs for restore errors. Record PHP/MySQL versions and the tested application commit.
- Confirm no Production database, files, credentials or user sessions were used or changed.
- Record pass/fail, operator, independent reviewer, timestamp, checks performed and any exceptions. A failed rehearsal must remain visible and must not be replaced by a later success without preserving the earlier result.

### 5. Recovery-readiness decision

Do not call a backup recovery-ready solely because an Admin inventory row says **Verified**. In Migration 028, that status means only that an operator supplied the required coverage, encryption, off-site, size and checksum metadata. The Admin register does not inspect archive bytes, verify remote existence, decrypt files or run a restore.

For operational sign-off, require all of the following evidence together:

1. Provider completion receipt and scope manifest.
2. Matching SHA-256 values for the retained and off-site copies.
3. Encryption and separate key-custody confirmation.
4. A successful isolated restore rehearsal for the same **Full account** backup reference (a database-only or files-only record cannot satisfy this requirement).
5. Reviewer sign-off and a documented retention/expiry date.

If any item is missing, mark recovery readiness as **unproven** and keep high-risk database migrations disabled. This runbook does not authorize Production restore or migration.

### 6. Evidence retention and privacy

Keep evidence in a restricted location with access logging and a retention period aligned to the Foundation's policy. The repository may contain this procedure and non-sensitive test fixtures only. Never store backup archives, SQL exports, configuration files, private evidence, personal data, credentials, encryption keys or unrestricted restore logs in Git.
