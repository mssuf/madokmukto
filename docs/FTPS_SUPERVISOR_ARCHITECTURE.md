# FTPS Supervisor Architecture

## Deployment sequence

```text
GitHub Actions deployment lock
        |
Existing PHP/security/contract gates
        |
Supervisor preflight (new TLS session)
        |  transient failure -> bounded retry with jitter
        v
Existing FTP-Deploy-Action upload (separate FTPS implementation/session)
        |
Supervisor read-back (new TLS session, SHA-256 comparison)
        |
Existing live-root, OPcache and HTTP smoke verification
```

## State model

The command emits structured events for connection attempts, retry scheduling,
operation success/failure, circuit state, and final outcome. TLS and
authentication failures are permanent. Network timeouts, connection resets,
EOF and temporary FTP replies are retryable.

## Session boundaries

The current deployment uploader is retained unchanged to avoid changing its
sync-state, exclude, and deletion semantics. Therefore the upload action and
the supervisor's preflight/read-back do not share a single control connection.
A GitHub-hosted runner is short-lived; this implementation is event-driven and
does not provide a cross-run lifetime socket or daemon.

## Circuit breaker boundary

The circuit breaker is process-local. It prevents an invocation from starting
when its breaker is already open and exposes CLOSED/OPEN/HALF_OPEN state for
future supervisor orchestration. It is not durable across separate Actions
jobs. Durable cross-run circuit state requires a separately designed,
authenticated state store and is intentionally not inferred from an ephemeral
runner filesystem.
