#!/usr/bin/env python3
"""Event-driven, fail-closed FTPS supervisor for deployment checks.

This process intentionally does not claim to keep a TCP/TLS session alive
between GitHub Actions jobs. It establishes a fresh verified session when run.
"""
import argparse
import ftplib
import hashlib
import json
import os
import random
import socket
import ssl
import sys
import time

MAX_ATTEMPTS = 4
BASE_DELAY = 5.0
MAX_DELAY = 60.0
TRANSIENT_TYPES = (socket.timeout, TimeoutError, ConnectionError, EOFError,
                   socket.error, ftplib.error_temp)


class SupervisorError(Exception):
    pass


class CircuitOpen(SupervisorError):
    pass


class CircuitBreaker:
    def __init__(self, threshold=3, cooldown=30.0, clock=time.monotonic):
        self.threshold = threshold
        self.cooldown = cooldown
        self.clock = clock
        self.failures = 0
        self.opened_at = None

    def permit(self):
        if self.opened_at is None:
            return True
        if self.clock() - self.opened_at >= self.cooldown:
            return True
        return False

    def success(self):
        self.failures = 0
        self.opened_at = None

    def failure(self):
        self.failures += 1
        if self.failures >= self.threshold:
            self.opened_at = self.clock()

    @property
    def state(self):
        if self.opened_at is None:
            return "CLOSED"
        if self.clock() - self.opened_at >= self.cooldown:
            return "HALF_OPEN"
        return "OPEN"


def classify_error(error):
    if isinstance(error, (ssl.SSLError, ssl.CertificateError, ftplib.error_perm)):
        return "PERMANENT"
    if isinstance(error, TRANSIENT_TYPES):
        return "TRANSIENT"
    if isinstance(error, (ftplib.error_proto, ftplib.error_reply)):
        return "PERMANENT"
    if isinstance(error, OSError):
        return "TRANSIENT"
    return "PERMANENT"


def backoff_delay(attempt, rng=random.uniform):
    exponent = max(0, attempt - 1)
    ceiling = min(MAX_DELAY, BASE_DELAY * (2 ** exponent))
    return ceiling + rng(0.0, min(1.0, ceiling * 0.2))


def tls_error_details(error):
    """Return bounded, non-secret certificate diagnostics for CI logs."""
    if not isinstance(error, ssl.SSLCertVerificationError):
        return {}
    message = str(getattr(error, "verify_message", "") or "")
    message = " ".join(message.split())[:240]
    details = {"tls_verify_message": message or "certificate verification failed"}
    code = getattr(error, "verify_code", None)
    if isinstance(code, int):
        details["tls_verify_code"] = code
    return details


def emit(event, **fields):
    record = {"component": "ftps-connection-supervisor",
              "event": event, "timestamp": int(time.time())}
    record.update(fields)
    print(json.dumps(record, sort_keys=True))


def connect_session():
    host = os.environ.get("FTP_SERVER", "").strip()
    username = os.environ.get("FTP_USERNAME", "")
    password = os.environ.get("FTP_PASSWORD", "")
    port = int(os.environ.get("FTP_PORT", "21"))
    if not host or not username or not password:
        raise SupervisorError("required FTPS environment is missing")
    if "://" in host or "/" in host or port < 1 or port > 65535:
        raise SupervisorError("invalid FTPS endpoint configuration")
    context = ssl.create_default_context()
    ftp = ftplib.FTP_TLS(context=context, timeout=30)
    try:
        ftp.connect(host, port)
        ftp.login(username, password)
        ftp.prot_p()
        ftp.voidcmd("NOOP")
        return ftp
    except Exception:
        try:
            ftp.close()
        except Exception:
            pass
        raise


def run_with_recovery(operation, breaker=None, sleep=time.sleep):
    breaker = breaker or CircuitBreaker()
    last_error = None
    if not breaker.permit():
        emit("circuit_open", state=breaker.state)
        raise CircuitOpen("FTPS circuit breaker is open")
    for attempt in range(1, MAX_ATTEMPTS + 1):
        ftp = None
        try:
            ftp = connect_session()
            result = operation(ftp)
            ftp.voidcmd("NOOP")
            breaker.success()
            emit("operation_succeeded", attempt=attempt, circuit=breaker.state)
            return result
        except Exception as error:
            last_error = error
            classification = classify_error(error)
            breaker.failure()
            emit("operation_failed", attempt=attempt, classification=classification,
                 error_type=type(error).__name__, circuit=breaker.state,
                 **tls_error_details(error))
            if classification != "TRANSIENT" or attempt >= MAX_ATTEMPTS:
                raise
            if breaker.state == "OPEN":
                emit("retry_aborted", attempt=attempt, circuit=breaker.state)
                raise CircuitOpen("FTPS circuit breaker opened during recovery") from error
            delay = backoff_delay(attempt)
            emit("retry_scheduled", attempt=attempt, delay_seconds=round(delay, 2))
            sleep(delay)
        finally:
            if ftp is not None:
                try:
                    ftp.quit()
                except Exception:
                    try:
                        ftp.close()
                    except Exception:
                        pass
    raise SupervisorError("FTPS operation failed") from last_error


def preflight(ftp):
    ftp.pwd()
    ftp.voidcmd("NOOP")
    return {"tls": "validated", "authentication": "passed",
            "control_channel": "healthy", "keepalive": "passed"}


def verify_files(ftp, paths):
    verified = []
    for path in paths:
        if not path or path.startswith("/") or ".." in path.split("/"):
            raise SupervisorError("unsafe verification path")
        if not os.path.isfile(path):
            raise SupervisorError("local verification file is missing: " + path)
        digest = hashlib.sha256()
        ftp.retrbinary("RETR " + path, digest.update)
        with open(path, "rb") as source:
            expected = hashlib.sha256(source.read()).hexdigest()
        actual = digest.hexdigest()
        if actual != expected:
            raise SupervisorError("remote file integrity mismatch: " + path)
        verified.append(path)
    return {"readback": "passed", "verified_files": verified}


def main(argv=None):
    parser = argparse.ArgumentParser()
    parser.add_argument("command", choices=("preflight", "verify"))
    parser.add_argument("--files", nargs="*", default=[
        "index.php", ".htaccess", "includes/facebook-page-embed.php"])
    args = parser.parse_args(argv)
    started = time.monotonic()
    try:
        result = run_with_recovery(
            preflight if args.command == "preflight"
            else lambda ftp: verify_files(ftp, args.files))
        emit("final_report", result="success", command=args.command,
             details=result, duration_seconds=round(time.monotonic() - started, 2))
        return 0
    except Exception as error:
        emit("final_report", result="failed", command=args.command,
             error_type=type(error).__name__,
             duration_seconds=round(time.monotonic() - started, 2))
        return 1


if __name__ == "__main__":
    sys.exit(main())
