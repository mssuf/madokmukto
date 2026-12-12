# Audit log integrity controls

Migration 019 adds two InnoDB tables:

- `audit_log_chain` stores one SHA-256 digest and its predecessor for each `audit_logs` row.
- `audit_chain_state` stores the latest chained audit ID and digest. Its row is locked with `SELECT ... FOR UPDATE` while required audit writes are chained, serializing concurrent writers.

## Activation

1. Deploy the application code and migration 019.
2. Sign in as Super Admin and open `admin/database-update.php`.
3. Apply the pending migration. The updater must report migration 019 as applied.
4. Open `admin/audit-logs.php` and select **অখণ্ডতা যাচাই**.
5. Confirm that the verification page reports a successful chain check.

The first required audit write after migration backfills existing audit rows in ID order before appending the new event. Until migration 019 is applied, required audit writes continue to use the legacy audit table insert so that the deployed application remains administrable; the verification page clearly reports that the chain is not yet enabled.

## What this protects against

The verifier detects missing, altered, reordered, or incompletely chained rows when the remaining chain and state have not also been rewritten. Hashes cover the persisted audit ID, actor ID, action, entity type and ID, details JSON, IP address, and database timestamp.

## Important limitation

This is tamper-evident integrity checking, not immutable storage. A database principal with permission to rewrite both audit rows and chain metadata can recompute the chain. For stronger evidence, periodically export the latest chain checkpoint (audit ID and hash) to a separately controlled, append-only location, and restrict production database privileges so application credentials cannot delete or rewrite audit history. The repository cannot verify HostNin database grants or external checkpoint storage.

## Operational notes

- Keep `audit_logs`, `audit_log_chain`, and `audit_chain_state` in InnoDB.
- Include all three tables in encrypted database backups.
- Run the integrity check after restores and before/after sensitive maintenance.
- Do not treat a successful CI run as proof that migration 019 has been applied to the live database.
