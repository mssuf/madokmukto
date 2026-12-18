# FTPS Connection Supervisor

## Operating model

This is an event-driven supervisor invoked by the HostNin deployment workflow.
Each invocation establishes a fresh explicit-TLS FTPS control session, validates
the certificate using the system trust store, authenticates, enables protected
data connections (PROT P), and sends NOOP keep-alives around the operation.

It does **not** keep a TCP/TLS connection alive across GitHub Actions jobs.
A persistent daemon requires an explicitly supported always-on runtime and is
not enabled by this change.

## Commands

```sh
FTP_SERVER=... FTP_USERNAME=... FTP_PASSWORD=... \
  python3 scripts/ftps-supervisor/supervisor.py preflight

FTP_SERVER=... FTP_USERNAME=... FTP_PASSWORD=... \
  python3 scripts/ftps-supervisor/supervisor.py verify
```

The deployment workflow supplies credentials through GitHub Secrets. Never
place credentials in command-line arguments or logs.

## Certificate failure diagnosis

When the FTPS peer certificate cannot be verified, the supervisor fails closed
and records the certificate verification code and bounded verification reason
(for example, an untrusted issuer or hostname mismatch). These fields contain
no credentials. Use the reason to correct the configured FTP hostname or ask
the hosting provider to repair the certificate chain; never disable hostname
or certificate verification.

## Recovery policy

- Up to four attempts with exponential backoff and jitter for classified
  transient network/protocol failures.
- Authentication and TLS certificate failures are permanent and fail closed.
- A process-local circuit breaker prevents further attempts after repeated
  failures within one invocation.
- Every retry creates a new verified FTPS session.
- Read-back compares SHA-256 of remote bytes against local deployment files.
- No plain FTP fallback, certificate bypass, remote delete, or automatic
  production rollback is implemented.

## Scope and limitations

The existing FTP deployment action remains responsible for uploading files.
This supervisor provides a verified FTPS preflight and retried read-back
verification around that action; it does not claim that upload and verification
share one TCP session. Upload retry orchestration and persistent worker mode
require separate compatibility and hosting-capability validation.
