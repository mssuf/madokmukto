#!/usr/bin/env python3
import csv
import gzip
import json
import os
import struct
import subprocess
import sys
import tempfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
BUILDER = os.path.join(ROOT, "scripts", "build-bangladesh-geoip.py")


def main():
    with tempfile.TemporaryDirectory() as directory:
        source = os.path.join(directory, "fixture.csv.gz")
        output = os.path.join(directory, "dbip-bangladesh.bin")
        rows = [
            ["1.1.1.0", "1.1.1.255", "AS", "BD", "Dhaka", "Dhaka", "23.7", "90.4"],
            ["8.8.8.0", "8.8.8.255", "NA", "US", "California", "Mountain View", "37.4", "-122.0"],
            ["2404:6800::", "2404:6800::ffff", "AS", "BD", "Chattogram", "Chattogram", "22.3", "91.8"],
        ]
        with gzip.open(source, "wt", encoding="utf-8", newline="") as handle:
            csv.writer(handle).writerows(rows)
        subprocess.check_call([
            sys.executable, BUILDER, "--input", source, "--output", output, "--version", "2026-12"
        ])
        with open(output, "rb") as handle:
            magic, count, records_end = struct.unpack("!8sII", handle.read(16))
            assert magic == b"MFBDGEO1"
            assert count == 2, count
            assert records_end == 16 + count * 40
            handle.seek(16)
            first = struct.unpack("!16s16sII", handle.read(40))
            handle.seek(first[2])
            labels = json.loads(handle.read(first[3]).decode("utf-8"))
            assert labels["region"] == "Dhaka"
            assert labels["city"] == "Dhaka"
        with open(os.path.join(directory, "dbip-bangladesh.version"), encoding="ascii") as handle:
            assert handle.read().strip() == "2026-12"
    print("PASS: DB-IP Lite builder filters Bangladesh and writes a valid indexed binary database")


if __name__ == "__main__":
    main()
