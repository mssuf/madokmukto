

## 2026-12-18 — Release-gate security status

- PR #91 changes the deployment OPcache probe to fail closed: only explicit `opcache.enable === '0'` is treated as disabled; otherwise invalidation or reset must succeed. This is repository-level implementation, not yet HostNin runtime evidence.
- Codex previously raised P2: do not interpret unavailable `opcache_get_status()` as disabled. The code was changed accordingly, but final Codex review for latest HEAD `c041a5581b36d1a10a123ff6ee597aeabc6fead8` is pending/not verified.
- CI run [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) failed due to a shell-test quoting defect; the test was corrected in `c041a5581b36d1a10a123ff6ee597aeabc6fead8`. Replacement run [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) was still running/queued at report time.
- Production route, authenticated Admin/RBAC, OPcache runtime and database state are NOT VERIFIED. Do not infer production safety from isolated CI integration tests.
- No production DB operations were performed. Migration 034, backup creation and restore require separate production evidence and approval.
