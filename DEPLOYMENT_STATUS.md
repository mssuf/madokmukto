

## 2026-12-18 — Current deployment gate (BLOCKED)

- Current main: `cdb398338d4bb82a0bf3fb042f4d6704b6133ef2`.
- PR #91 latest HEAD: `c041a5581b36d1a10a123ff6ee597aeabc6fead8`; PR remains open and has not been deployed.
- Previous HostNin deployment [50235946194](https://github.com/mssuf/madokmukto/actions/runs/50235946194): FTP upload and FTPS read-back checks passed, but live homepage footer/Facebook markup check failed. This is not a successful production release.
- PR CI [50236391464](https://github.com/mssuf/madokmukto/actions/runs/50236391464) failed in the deployment smoke shell contract; fixed in commit `c041a5581b36d1a10a123ff6ee597aeabc6fead8`. Replacement CI [50236605955](https://github.com/mssuf/madokmukto/actions/runs/50236605955) was queued/in progress at report time.
- No post-PR-91 HostNin deployment exists yet. FTP/FTPS read-back, OPcache state and live homepage markup for the corrected HEAD are NOT VERIFIED.
- Homepage, index.php, Founder, Contact, Join, Donate, Sitemap, Admin index and Admin Analytics could not be fetched by the current live-check client; all are NOT VERIFIED.
- Do not mark deployment or Production Release Complete until the post-merge workflow and live checks pass.
