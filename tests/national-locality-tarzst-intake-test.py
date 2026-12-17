#!/usr/bin/env python3
"""Contract tests for the checksum-gated .tar.zst locality intake."""
import hashlib
import importlib.util
import io
from pathlib import Path
import tarfile
import tempfile
import unittest
from unittest.mock import patch

SCRIPT = Path(__file__).resolve().parents[1] / "scripts" / "intake-locality-tarzst.py"
SPEC = importlib.util.spec_from_file_location("locality_tarzst_intake", SCRIPT)
MODULE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(MODULE)


class FakeProcess:
    def __init__(self, payload):
        self.stdout = io.BytesIO(payload)
        self.stderr = io.BytesIO()
        self._returncode = 0

    def wait(self):
        return self._returncode

    def poll(self):
        return self._returncode

    def kill(self):
        self._returncode = -9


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

    def test_multirecord_jsonl_members_are_parsed_and_joined(self):
        tar_buffer = io.BytesIO()
        members = {
            "first.jsonl": b'{"id":1}\n{"id":2}\n',
            "nested/second.ndjson": b'{"id":3}',
        }
        with tarfile.open(fileobj=tar_buffer, mode="w") as archive_tar:
            for name, payload in members.items():
                info = tarfile.TarInfo(name)
                info.size = len(payload)
                archive_tar.addfile(info, io.BytesIO(payload))
        tar_payload = tar_buffer.getvalue()

        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / "candidate.tar.zst"
            output = Path(directory) / "preview.jsonl"
            archive.write_bytes(b"verified-test-fixture")
            digest = hashlib.sha256(archive.read_bytes()).hexdigest()
            fake_process = FakeProcess(tar_payload)
            with patch.object(MODULE.shutil, "which", return_value="/fake/zstd"), patch.object(
                MODULE.subprocess, "Popen", return_value=fake_process
            ):
                result = MODULE.intake(archive, digest, output)

            self.assertEqual(result["record_count"], 3)
            self.assertEqual(result["jsonl_members"], 2)
            self.assertEqual(output.read_bytes(), b'{"id":1}\n{"id":2}\n{"id":3}\n')
            self.assertFalse(output.with_name(output.name + ".partial").exists())



    def test_empty_jsonl_member_is_skipped_when_other_members_have_records(self):
        tar_buffer = io.BytesIO()
        members = {
            "review/empty.jsonl": b"\\n",
            "entities/first.jsonl": b'{\"id\":1}\\n',
            "entities/second.ndjson": b'{\"id\":2}',
        }
        with tarfile.open(fileobj=tar_buffer, mode="w") as archive_tar:
            for name, payload in members.items():
                info = tarfile.TarInfo(name)
                info.size = len(payload)
                archive_tar.addfile(info, io.BytesIO(payload))
        with tempfile.TemporaryDirectory() as directory:
            archive = Path(directory) / "candidate.tar.zst"
            output = Path(directory) / "preview.jsonl"
            archive.write_bytes(b"verified-test-fixture")
            digest = hashlib.sha256(archive.read_bytes()).hexdigest()
            fake_process = FakeProcess(tar_buffer.getvalue())
            with patch.object(MODULE.shutil, "which", return_value="/fake/zstd"), patch.object(
                MODULE.subprocess, "Popen", return_value=fake_process
            ):
                result = MODULE.intake(archive, digest, output)
            self.assertEqual(result["record_count"], 2)
            self.assertEqual(result["jsonl_members"], 2)
            self.assertEqual(output.read_bytes(), b'{\"id\":1}\\n{\"id\":2}\\n')

if __name__ == "__main__":
    unittest.main()
