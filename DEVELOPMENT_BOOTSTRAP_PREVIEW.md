# onik Development Tenant — Bootstrap Preview

**Generated from source configuration:** 2026-12-18  
**Overall:** BLOCKED — preview only; no resources created.

| Field | Preview |
|---|---|
| Website code | `onik` |
| Environment | `development` |
| Primary flag | `0` |
| Domain | `onik.madokmuktofoundation.com` |
| Expected root | `/home/sites/14a/3/3f2bbf175b/onik` (USER-SUPPLIED) |
| Central Admin | `https://madokmuktofoundation.com/admin/` |
| Database profile key | `onik_development` (template only) |
| Separate Development database | NOT VERIFIED |
| Identity marker | PREVIEW ONLY — NOT INSERTED |
| Deployment guard | SOURCE-VERIFIED; no HostNin write test |
| Backup/restore | BLOCKED |
| DNS / SSL / FTP / Document Root | NOT VERIFIED |

## Approval gates

1. HostNin confirms the exact onik domain mapping and separate Document Root.
2. HostNin confirms a separate Development database is available and identifies its MySQL version/quota.
3. An actual Production backup archive passes checksum and isolated restore validation.
4. Phase 1D report is reviewed.
5. User explicitly approves Phase 1E provisioning.

This preview does not create a database, insert a marker, run migrations, deploy files, or activate a tenant.
