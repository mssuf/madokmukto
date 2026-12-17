#!/usr/bin/env python3
import importlib.util
import os
import unittest

MODULE = os.path.join(os.path.dirname(__file__), "..", "scripts",
                      "development-tenant-bootstrap-preview.py")
SPEC = importlib.util.spec_from_file_location("bootstrap_preview", MODULE)
PREVIEW = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(PREVIEW)


class BootstrapPreviewTest(unittest.TestCase):
    def test_identity_and_domain(self):
        report = PREVIEW.build_preview()
        self.assertEqual(report["website"]["website_code"], "onik")
        self.assertEqual(report["website"]["environment"], "development")
        self.assertEqual(report["website"]["is_primary"], 0)
        self.assertEqual(report["website"]["domain"],
                         "onik.madokmuktofoundation.com")

    def test_no_database_or_deployment_mutation(self):
        report = PREVIEW.build_preview()
        self.assertEqual(report["database"]["identity_marker"],
                         "PREVIEW ONLY - NOT INSERTED")
        self.assertFalse(report["deployment"]["deployment_executed"])
        self.assertEqual(report["actions_performed"], [])

    def test_unverified_gates_remain_blocked(self):
        report = PREVIEW.build_preview()
        self.assertEqual(report["overall_status"], "BLOCKED")
        self.assertEqual(report["database"]["separate_database"],
                         "NOT VERIFIED")
        self.assertEqual(report["backup_restore"].split(" - ")[0], "BLOCKED")


if __name__ == "__main__":
    unittest.main()
