#!/usr/bin/env python3
import importlib.util
import os
import tempfile
import unittest

MODULE = os.path.join(os.path.dirname(__file__), "..", "scripts",
                      "development-deployment-target-guard.py")
SPEC = importlib.util.spec_from_file_location("deployment_guard", MODULE)
GUARD = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(GUARD)


class DeploymentTargetGuardTest(unittest.TestCase):
    def test_exact_development_target_allowed(self):
        result = GUARD.validate(
            GUARD.DEVELOPMENT_DOMAIN, GUARD.DEVELOPMENT_ROOT)
        self.assertTrue(result["allowed"])

    def test_primary_root_rejected(self):
        result = GUARD.validate(
            GUARD.DEVELOPMENT_DOMAIN, GUARD.PRIMARY_ROOT)
        self.assertFalse(result["allowed"])

    def test_wrong_domain_rejected(self):
        result = GUARD.validate(
            GUARD.PRIMARY_DOMAIN, GUARD.DEVELOPMENT_ROOT)
        self.assertFalse(result["allowed"])

    def test_parent_or_child_overlap_rejected(self):
        self.assertFalse(GUARD.validate(
            GUARD.DEVELOPMENT_DOMAIN,
            os.path.dirname(GUARD.PRIMARY_ROOT))["allowed"])
        self.assertFalse(GUARD.validate(
            GUARD.DEVELOPMENT_DOMAIN,
            os.path.join(GUARD.PRIMARY_ROOT, "onik"))["allowed"])

    def test_unknown_target_fails_closed(self):
        result = GUARD.validate(
            GUARD.DEVELOPMENT_DOMAIN, "/tmp/unapproved-target")
        self.assertFalse(result["allowed"])

    def test_symlink_to_primary_rejected(self):
        with tempfile.TemporaryDirectory() as temp:
            link = os.path.join(temp, "root-link")
            try:
                os.symlink(GUARD.PRIMARY_ROOT, link)
            except (OSError, NotImplementedError):
                self.skipTest("symlinks unavailable on this runner")
            result = GUARD.validate(GUARD.DEVELOPMENT_DOMAIN, link)
            self.assertFalse(result["allowed"])


if __name__ == "__main__":
    unittest.main()
