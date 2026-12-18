

## P0 — PR #91 release gate (2026-12-18)
- [x] Verify main SHA `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2` and PR #91 latest HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- [x] Diagnose CI failure in run [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464): literal `$state` was expanded by the shell under `set -u`.
- [x] Commit test fix `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- [ ] Finish replacement CI run [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955); resolve failures and rerun.
- [ ] Obtain Codex Code Review result for exact HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8`.
- [ ] Merge PR #91 only after all required gates pass.
- [ ] Verify resulting HostNin deployment, FTP upload, FTPS read-back, document root, OPcache state and live homepage footer/Facebook markup.
- [ ] Verify public and Admin routes; inaccessible endpoints must remain NOT VERIFIED.
- [ ] Obtain production evidence for Admin/RBAC, Migration 034, backup archive and restore; no destructive DB operation without explicit approval.
- [ ] Mark release complete only after every acceptance gate is proven.
