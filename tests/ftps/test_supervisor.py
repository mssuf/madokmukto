import importlib.util
import os
import pathlib
import tempfile
import unittest
from unittest.mock import patch

MODULE = pathlib.Path(__file__).parents[2] / "scripts/ftps-supervisor/supervisor.py"
SPEC = importlib.util.spec_from_file_location("ftps_supervisor", MODULE)
SUPERVISOR = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(SUPERVISOR)


class FakeFTP:
    def __init__(self, payload):
        self.payload = payload
    def retrbinary(self, command, callback):
        callback(self.payload)


class SupervisorTests(unittest.TestCase):
    def test_retryable_network_failure(self):
        self.assertEqual(SUPERVISOR.classify_error(TimeoutError("timeout")), "TRANSIENT")

    def test_certificate_failure_is_not_retryable(self):
        self.assertEqual(SUPERVISOR.classify_error(SUPERVISOR.ssl.SSLError("bad cert")), "PERMANENT")

    def test_certificate_diagnostics_are_safe_and_actionable(self):
        error = SUPERVISOR.ssl.SSLCertVerificationError(
            "certificate verification failed"
        )
        # CPython exposes these as attributes on errors raised by the TLS stack;
        # populate them explicitly in this synthetic unit-test fixture.
        error.verify_code = 20
        error.verify_message = "unable to get local issuer certificate"
        details = SUPERVISOR.tls_error_details(error)
        self.assertEqual(details["tls_verify_code"], 20)
        self.assertEqual(
            details["tls_verify_message"],
            "unable to get local issuer certificate",
        )
        self.assertNotIn("password", str(details).lower())

    def test_authentication_failure_is_not_retryable(self):
        self.assertEqual(SUPERVISOR.classify_error(SUPERVISOR.ftplib.error_perm("530 denied")), "PERMANENT")

    def test_backoff_is_bounded_and_jittered(self):
        self.assertEqual(SUPERVISOR.backoff_delay(1, lambda low, high: 0), 5)
        self.assertEqual(SUPERVISOR.backoff_delay(4, lambda low, high: 0), 40)

    def test_circuit_breaker_opens_and_recovers(self):
        now = [100.0]
        breaker = SUPERVISOR.CircuitBreaker(threshold=2, cooldown=10, clock=lambda: now[0])
        breaker.failure()
        breaker.failure()
        self.assertEqual(breaker.state, "OPEN")
        self.assertFalse(breaker.permit())
        now[0] += 10
        self.assertEqual(breaker.state, "HALF_OPEN")
        self.assertTrue(breaker.permit())
        breaker.success()
        self.assertEqual(breaker.state, "CLOSED")

    def test_recovery_stops_when_circuit_breaker_opens(self):
        breaker = SUPERVISOR.CircuitBreaker(threshold=3, cooldown=30)
        with patch.object(SUPERVISOR, "connect_session", side_effect=TimeoutError("network reset")) as connect:
            with patch.object(SUPERVISOR, "backoff_delay", return_value=0):
                with self.assertRaises(SUPERVISOR.CircuitOpen):
                    SUPERVISOR.run_with_recovery(lambda ftp: None, breaker=breaker, sleep=lambda _: None)
        self.assertEqual(connect.call_count, 3)
        self.assertEqual(breaker.state, "OPEN")

    def test_readback_hash_matches(self):
        with tempfile.TemporaryDirectory() as directory:
            path = pathlib.Path(directory) / "entry.php"
            path.write_bytes(b"safe test payload")
            previous = os.getcwd()
            try:
                os.chdir(directory)
                result = SUPERVISOR.verify_files(FakeFTP(b"safe test payload"), ["entry.php"])
            finally:
                os.chdir(previous)
            self.assertEqual(result["readback"], "passed")

    def test_path_traversal_is_rejected(self):
        with self.assertRaises(SUPERVISOR.SupervisorError):
            SUPERVISOR.verify_files(FakeFTP(b"x"), ["../secret"])

if __name__ == "__main__":
    unittest.main()
