#!/usr/bin/env python3
"""Build a compact, local-only Bangladesh IP range database from DB-IP Lite City CSV."""
import argparse
import csv
import gzip
import ipaddress
import json
import os
import struct
import tempfile

MAGIC = b"MFBDGEO1"
HEADER = struct.Struct("!8sII")
RECORD = struct.Struct("!16s16sII")


def packed_address(value):
    address = ipaddress.ip_address(value.strip())
    packed = address.packed
    if len(packed) == 4:
        return b"\x00" * 10 + b"\xff\xff" + packed
    return packed


def build(source, output, version):
    rows = []
    with gzip.open(source, "rt", encoding="utf-8", newline="") as handle:
        for row in csv.reader(handle):
            if len(row) < 8 or row[3].strip().upper() != "BD":
                continue
            try:
                start = packed_address(row[0])
                end = packed_address(row[1])
                if start > end:
                    continue
                payload = json.dumps(
                    {"region": row[4].strip()[:120], "city": row[5].strip()[:120]},
                    ensure_ascii=False,
                    separators=(",", ":"),
                ).encode("utf-8")
                rows.append((start, end, payload))
            except (ValueError, UnicodeError):
                continue

    if not rows:
        raise RuntimeError("DB-IP source produced no Bangladesh records")

    rows.sort(key=lambda item: item[0])
    previous_end = None
    for start, end, _ in rows:
        if previous_end is not None and start <= previous_end:
            raise RuntimeError("Overlapping Bangladesh IP ranges in source data")
        previous_end = end

    records_end = HEADER.size + (len(rows) * RECORD.size)
    payload_offset = records_end
    encoded_records = []
    payloads = []
    for start, end, payload in rows:
        encoded_records.append(RECORD.pack(start, end, payload_offset, len(payload)))
        payloads.append(payload)
        payload_offset += len(payload)

    directory = os.path.dirname(os.path.abspath(output))
    os.makedirs(directory, exist_ok=True)
    fd, temporary = tempfile.mkstemp(prefix=".geoip-", dir=directory)
    try:
        with os.fdopen(fd, "wb") as target:
            target.write(HEADER.pack(MAGIC, len(rows), records_end))
            for record in encoded_records:
                target.write(record)
            for payload in payloads:
                target.write(payload)
            target.flush()
            os.fsync(target.fileno())
        os.replace(temporary, output)
    finally:
        if os.path.exists(temporary):
            os.unlink(temporary)

    version_path = os.path.join(directory, "dbip-bangladesh.version")
    with open(version_path, "w", encoding="ascii") as version_file:
        version_file.write(version + "\n")
    return len(rows), os.path.getsize(output)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--input", required=True, help="DB-IP Lite City CSV.GZ source")
    parser.add_argument("--output", required=True, help="Output compact binary database")
    parser.add_argument("--version", required=True, help="DB-IP release YYYY-MM")
    args = parser.parse_args()
    if len(args.version) != 7 or args.version[4] != "-" or not args.version[:4].isdigit() or not args.version[5:].isdigit() or not 1 <= int(args.version[5:]) <= 12:
        raise SystemExit("Version must use YYYY-MM")
    count, size = build(args.input, args.output, args.version)
    print("Bangladesh IP ranges: {}".format(count))
    print("Database size: {} bytes".format(size))
    print("DB-IP Lite version: {}".format(args.version))


if __name__ == "__main__":
    main()
