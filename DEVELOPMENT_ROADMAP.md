

## 2026-12-18 — Immediate release-gate sequence
1. Finish CI run [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) for PR #91 HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`; resolve every failure and rerun.
2. Obtain final Codex Code Review for that exact HEAD; resolve findings and repeat review as needed.
3. Merge PR #91 only after all required checks and exact-HEAD review pass.
4. Inspect the post-merge HostNin deployment, FTP upload, FTPS read-back, document-root probe, OPcache result and live homepage footer/Facebook markup.
5. Recheck public and Admin routes. Mark inaccessible checks NOT VERIFIED.
6. Obtain authorized production evidence for Admin RBAC, Migration 034, encrypted backup and isolated restore. Do not mutate production data without explicit approval.
7. Only then mark release complete. Current status remains BLOCKED / NOT RELEASED.
