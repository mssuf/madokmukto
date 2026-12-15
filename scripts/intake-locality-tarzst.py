#!/usr/bin/env python3
"""Safely verify and stage JSONL members from a publisher-supplied .tar.zst archive.

This tool never accesses a database, network, or public web root. It verifies the
whole archive digest before decompression and writes a single JSONL preview file.
Requires the 'zstd' command-line executable.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import shutil
import subprocess
import sys
import tarfile

MAX_ARCHIVE_BYTES = 32 * 1024 * 1024
MAX_EXPANDED_BYTES = 256 * 1024 * 1024
MAX_MEMBERS = 256
MAX_MEMBER_BYTES = 128 * 1024 * 1024
MAX_LINE_BYTES = 2 * 1024 * 1024
MAX_RECORDS = 1_000_000


def sha256_file(path: Path) -> str:
    digest = hashlib.sha256()
    with path.open("rb") as stream:
        for chunk in iter(lambda: stream.read(1024 * 1024), b""):
            digest.update(chunk)
    return digest.hexdigest()


def safe_member_name(name: str) -> bool:
    """Reject absolute paths, traversal, backslashes and platform ambiguity."""
    if not name or chr(92) in name:
        return False
    path = PurePosixPath(name)
    return not path.is_absolute() and all(part not in ("", ".", "..") for part in path.parts)


def intake(archive: Path, expected_sha256: str, output: Path) -> dict:
    if archive.is_symlink() or not archive.is_file():
        raise ValueError("Archive must be a regular file, not a symlink")
    if archive.stat().st_size <= 0 or archive.stat().st_size > MAX_ARCHIVE_BYTES:
        raise ValueError("Archive is empty or exceeds the 32 MiB limit")
    expected = expected_sha256.strip().lower()
    if len(expected) != 64 or any(ch not in "0123456789abcdef" for ch in expected):
        raise ValueError("A valid 64-character SHA-256 digest is required")

    actual = sha256_file(archive)
    if actual != expected:
        raise ValueError("SHA-256 mismatch; archive was not decompressed")

    zstd = shutil.which("zstd")
    if not zstd:
        raise RuntimeError("The zstd executable is required; no archive was extracted")

    output = output.expanduser()
    parent = output.parent.resolve()
    if output.exists() or output.is_symlink():
        raise ValueError("Output must not already exist")
    if not parent.is_dir():
        raise ValueError("Output parent directory must already exist")

    process = subprocess.Popen(
        [zstd, "-q", "-d", "-c", "--", str(archive.resolve())],
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
    )
    if process.stdout is None:
        process.kill()
        raise RuntimeError("Could not open decompression stream")

    total_expanded = 0
    total_member_bytes = 0
    total_records = 0
    jsonl_members = 0
    member_count = 0
    temporary = output.with_name(output.name + ".partial")
    try:
        with temporary.open("xb") as destination:
            with tarfile.open(fileobj=process.stdout, mode="r|") as tar:
                for member in tar:
                    member_count += 1
                    if member_count > MAX_MEMBERS:
                        raise ValueError("Archive contains too many members")
                    if not safe_member_name(member.name):
                        raise ValueError("Archive contains an unsafe member path")
                    if member.issym() or member.islnk() or member.isdev():
                        raise ValueError("Archive contains a link or device entry")
                    if member.isdir():
                        continue
                    if not member.isfile():
                        raise ValueError("Archive contains an unsupported member type")
                    if member.size < 0 or member.size > MAX_MEMBER_BYTES:
                        raise ValueError("Archive member exceeds the size limit")
                    total_member_bytes += member.size
                    if total_member_bytes > MAX_EXPANDED_BYTES:
                        raise ValueError("Total expanded archive members exceed the 256 MiB limit")
                    suffix = PurePosixPath(member.name).suffix.lower()
                    if suffix not in (".jsonl", ".ndjson"):
                        continue
                    source = tar.extractfile(member)
                    if source is None:
                        raise ValueError("Could not read JSONL archive member")
                    jsonl_members += 1
                    line_buffer = b""
                    member_records = 0
                    while True:
                        chunk = source.read(64 * 1024)
                        if not chunk:
                            break
                        total_expanded += len(chunk)
                        if total_expanded > MAX_EXPANDED_BYTES:
                            raise ValueError("Expanded JSONL data exceeds the 256 MiB limit")
                        destination.write(chunk)
                        line_buffer += chunk
                        while bytes([10]) in line_buffer:
                            line, line_buffer = line_buffer.split(bytes([10]), 1)
                            if not line.strip():
                                continue
                            if len(line) > MAX_LINE_BYTES:
                                raise ValueError("JSONL record exceeds the 2 MiB line limit")
                            record = json.loads(line.decode("utf-8-sig"))
                            if not isinstance(record, dict):
                                raise ValueError("JSONL entries must be JSON objects")
                            member_records += 1
                            total_records += 1
                            if total_records > MAX_RECORDS:
                                raise ValueError("JSONL record count exceeds one million")
                        if len(line_buffer) > MAX_LINE_BYTES:
                            raise ValueError("JSONL record exceeds the 2 MiB line limit")
                    if line_buffer.strip():
                        if len(line_buffer) > MAX_LINE_BYTES:
                            raise ValueError("JSONL record exceeds the 2 MiB line limit")
                        record = json.loads(line_buffer.decode("utf-8-sig"))
                        if not isinstance(record, dict):
                            raise ValueError("JSONL entries must be JSON objects")
                        member_records += 1
                        total_records += 1
                        if total_records > MAX_RECORDS:
                            raise ValueError("JSONL record count exceeds one million")
                    if line_buffer.strip():
                        destination.write(bytes([10]))
                    if member_records == 0:
                        raise ValueError("JSONL archive member contains no records")
            process.stdout.close()
            stderr = process.stderr.read() if process.stderr else b""
            exit_code = process.wait()
            if exit_code != 0:
                raise RuntimeError("zstd decompression failed: " + stderr[:300].decode("utf-8", "replace"))
            destination.flush()
            os.fsync(destination.fileno())
        if jsonl_members == 0 or total_records == 0:
            raise ValueError("No non-empty JSONL/NDJSON members were found")
        os.replace(temporary, output)
    except Exception:
        if process.poll() is None:
            process.kill()
        process.wait()
        temporary.unlink(missing_ok=True)
        raise

    return {
        "archive_sha256": actual,
        "archive_bytes": archive.stat().st_size,
        "jsonl_members": jsonl_members,
        "record_count": total_records,
        "expanded_bytes": total_expanded,
        "output_file": str(output),
        "database_access": False,
        "production_import": False,
        "source_terms_approved": False,
        "status": "extracted_for_offline_validation_only",
    }


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--archive", required=True, type=Path)
    parser.add_argument("--expected-sha256", required=True)
    parser.add_argument("--output", required=True, type=Path)
    args = parser.parse_args()
    try:
        result = intake(args.archive, args.expected_sha256, args.output)
        print(json.dumps(result, ensure_ascii=False, sort_keys=True))
        return 0
    except Exception as error:
        print(json.dumps({"ok": False, "error": str(error), "database_access": False}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    raise SystemExit(main())
