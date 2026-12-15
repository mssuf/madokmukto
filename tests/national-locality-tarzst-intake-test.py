#!/usr/bin/env python3
"""Contract tests for the checksum-gated .tar.zst locality intake."""
import hashlib
import importlib.util
from pathlib import Path
import tempfile
import unittest

SCRIPT = Path(__file__).resolve().parents[1] / "scripts" / "intake-locality-tarzst.py"
SPEC = importlib.util.spec_from_file_location("locality_tarzst_intake", SCRIPT)
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)


class LocalityTarZstIntakeTests(unittest.TestCase):
    def test_safe_member_paths(self):
        for name in ("records/data.jsonl", "nested/collection.ndjson", "manifest.json"):
            self.assertTrue(MODULE.safe_member_name(name), name)
        for name in ("../escape.jsonl", "/absolute.jsonl", "a/../../escape", "a" + chr(92) + "b.jsonl", ""):
            self.assertFalse(MODULE.safe_member_name(name), name)

    def test_digest_mismatch_stops_before_decompression(self):
        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / "candidate.tar.zst"
            output = Path(directory) / "preview.jsonl"
            archive.write_bytes(b"not-a-real-archive")
            wrong_digest = hashlib.sha256(b"different").hexdigest()
            with self.assertRaisesRegex(ValueError, "SHA-256 mismatch"):
                MODULE.intake(archive, wrong_digest, output)
            self.assertFalse(output.exists())
            self.assertFalse(output.with_name(output.name + ".partial").exists())

    def test_invalid_digest_is_rejected(self):
        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / "candidate.tar.zst"
            archive.write_bytes(b"archive")
            with self.assertRaisesRegex(ValueError, "64-character"):
                MODULE.intake(archive, "not-a-digest", Path(directory) / "preview.jsonl")


if __name__ == "__main__":
    unittest.main()
