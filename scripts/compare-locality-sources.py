#!/usr/bin/env python3
"""Conservative read-only comparison of two normalized locality JSONL snapshots."""
import argparse
import collections
import json
import os
import re
import stat
import sys
from pathlib import Path

MAX_BYTES = 256 * 1024 * 1024
MAX_LINE_BYTES = 2 * 1024 * 1024
MAX_RECORDS = 1000000
CODE_FIELDS = ("bbsCode", "bbsGeocode", "nationalPortalBbsCode",
               "communitySeriesBbsCode", "bgispGeocode", "bgispCode")
ALIASES = {"zilla": "district", "mauza": "mouza"}


def norm(value):
    return re.sub(r"\s+", " ", value.strip()).casefold() if isinstance(value, str) else ""


def kind_of(record):
    value = record.get("kind") or record.get("entityType") or ""
    return ALIASES.get(value, value)


def parent_of(record):
    relations = record.get("relations")
    if isinstance(relations, dict):
        parent = relations.get("parent")
        if isinstance(parent, dict) and isinstance(parent.get("key"), str):
            return parent["key"].strip()
        for field in ("parentKey", "localArea", "administrativeArea"):
            value = relations.get(field)
            if isinstance(value, str) and value.strip():
                return value.strip()
            if isinstance(value, dict) and isinstance(value.get("key"), str) and value["key"].strip():
                return value["key"].strip()
    value = record.get("parentKey")
    return value.strip() if isinstance(value, str) else ""


def name_of(record):
    name = record.get("name") if isinstance(record.get("name"), dict) else {}
    return norm(name.get("bn")), norm(name.get("en"))


def code_tokens(record):
    tokens = set()
    for field in CODE_FIELDS:
        value = record.get(field)
        if isinstance(value, str) and value.strip():
            tokens.add((kind_of(record), field, value.strip()))
    return tokens


def load(path):
    # Bind all checks to the descriptor actually read. O_NOFOLLOW rejects a
    # final-component symlink; O_NONBLOCK prevents a substituted FIFO hanging
    # the process before fstat can reject its non-regular file type.
    if not hasattr(os, "O_NOFOLLOW") or not hasattr(os, "O_NONBLOCK"):
        raise ValueError("Platform lacks safe no-follow, non-blocking file open")
    flags = os.O_RDONLY | os.O_NOFOLLOW | os.O_NONBLOCK
    fd = os.open(str(path), flags)
    try:
        metadata = os.fstat(fd)
        if not stat.S_ISREG(metadata.st_mode):
            raise ValueError("Input must be a regular non-symlink file")
        if metadata.st_size <= 0 or metadata.st_size > MAX_BYTES:
            raise ValueError("Input empty or exceeds 256 MiB")
        rows = {}
        total_bytes = 0
        with os.fdopen(fd, "rb") as handle:
            fd = None
            number = 0
            while True:
                raw = handle.readline(MAX_LINE_BYTES + 1)
                if not raw:
                    break
                number += 1
                total_bytes += len(raw)
                if total_bytes > MAX_BYTES:
                    raise ValueError("Input exceeds 256 MiB while reading")
                if len(raw) > MAX_LINE_BYTES:
                    raise ValueError("Line exceeds 2 MiB at line " + str(number))
                if not raw.strip():
                    continue
                if len(rows) >= MAX_RECORDS:
                    raise ValueError("Input exceeds 1,000,000 records")
                record = json.loads(raw.decode("utf-8-sig"))
                if not isinstance(record, dict):
                    raise ValueError("Every row must be an object")
                key = record.get("key")
                if not isinstance(key, str) or not key.strip() or not kind_of(record):
                    raise ValueError("Every row requires key and kind")
                if key in rows:
                    raise ValueError("Duplicate source key")
                rows[key] = record
        if not rows:
            raise ValueError("Input contains no locality records")
        return rows
    finally:
        if fd is not None:
            os.close(fd)


def code_index(rows):
    index = collections.defaultdict(set)
    for key, record in rows.items():
        for token in code_tokens(record):
            index[token].add(key)
    return index


def compare(left_path, right_path, left_source_id, right_source_id):
    left, right = load(left_path), load(right_path)
    left_index, right_index = code_index(left), code_index(right)
    ambiguous_tokens = {token for token in set(left_index) | set(right_index)
                        if len(left_index.get(token, ())) > 1 or len(right_index.get(token, ())) > 1}

    # A record may carry several identifiers. Accept a match only when every
    # shared unambiguous token points to the same pair on both sides.
    proposals = collections.defaultdict(set)
    for token in sorted(set(left_index) & set(right_index)):
        if token not in ambiguous_tokens:
            for left_key in left_index[token]:
                for right_key in right_index[token]:
                    proposals[left_key].add(right_key)
    conflicted_left = {key for key, targets in proposals.items() if len(targets) != 1}
    reverse = collections.defaultdict(set)
    for left_key, targets in proposals.items():
        if left_key not in conflicted_left:
            reverse[next(iter(targets))].add(left_key)
    conflicted_right = {key for key, sources in reverse.items() if len(sources) != 1}
    matches = {key: next(iter(targets)) for key, targets in proposals.items()
               if key not in conflicted_left and next(iter(targets)) not in conflicted_right}

    # Preserve contradictory identifier evidence for every affected record;
    # never misreport a withheld candidate as simply absent from the other source.
    conflict_left_keys = set(conflicted_left)
    conflict_right_keys = set(conflicted_right)
    for left_key in conflicted_left:
        conflict_right_keys.update(proposals[left_key])
    for left_key, targets in proposals.items():
        if any(right_key in conflicted_right for right_key in targets):
            conflict_left_keys.add(left_key)

    matched_right = set(matches.values())
    counts = collections.Counter()
    details = []
    for left_key, right_key in sorted(matches.items()):
        a, b = left[left_key], right[right_key]
        flags = []
        if name_of(a) != name_of(b):
            flags.append("NAME_MISMATCH")
        left_parent, right_parent = parent_of(a), parent_of(b)
        if left_parent or right_parent:
            if matches.get(left_parent) != right_parent:
                flags.append("PARENT_MISMATCH")
        status = "REVIEW_REQUIRED" if flags else "EXACT_CODE_MATCH"
        counts[status] += 1
        for flag in flags:
            counts[flag] += 1
        details.append({"left_key": left_key, "right_key": right_key,
                        "status": status, "classification_codes": flags})

    left_unmatched = sorted(set(left) - set(matches))
    right_unmatched = sorted(set(right) - matched_right)
    duplicate_left = {key for token in ambiguous_tokens for key in left_index.get(token, ())}
    duplicate_right = {key for token in ambiguous_tokens for key in right_index.get(token, ())}

    def classify_unmatched(key, record, duplicate_keys, conflict_keys):
        if key in duplicate_keys:
            return "DUPLICATE_CODE"
        if key in conflict_keys:
            return "CONFLICTING_IDENTIFIERS"
        if not code_tokens(record):
            return "PROVENANCE_INCOMPLETE"
        return "MISSING_IN_SOURCE"

    left_items, right_items = [], []
    for key in left_unmatched:
        code = classify_unmatched(key, left[key], duplicate_left, conflict_left_keys)
        counts["LEFT_" + code] += 1
        left_items.append({"key": key, "classification_code": code})
    for key in right_unmatched:
        code = classify_unmatched(key, right[key], duplicate_right, conflict_right_keys)
        counts["RIGHT_" + code] += 1
        right_items.append({"key": key, "classification_code": code})

    counts["left_unmatched"] = len(left_unmatched)
    counts["right_unmatched"] = len(right_unmatched)
    counts["ambiguous_code_tokens"] = len(ambiguous_tokens)
    return {
        "comparison_only": True, "inputs_modified": False,
        "canonical_database_writes": False, "automatic_merge_performed": False,
        "left_source_id": left_source_id, "right_source_id": right_source_id,
        "left_record_count": len(left), "right_record_count": len(right),
        "summary": dict(sorted(counts.items())), "matches": details,
        "left_unmatched": left_items, "right_unmatched": right_items,
        "ambiguous_code_token_count": len(ambiguous_tokens)
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--left", required=True, type=Path)
    parser.add_argument("--right", required=True, type=Path)
    parser.add_argument("--left-source-id", required=True)
    parser.add_argument("--right-source-id", required=True)
    args = parser.parse_args()
    if args.left_source_id == args.right_source_id:
        parser.error("Source IDs must differ")
    try:
        result = compare(args.left, args.right, args.left_source_id, args.right_source_id)
    except (OSError, ValueError, UnicodeDecodeError, json.JSONDecodeError) as error:
        print("Comparison blocked: " + str(error), file=sys.stderr)
        return 2
    print(json.dumps(result, ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    sys.exit(main())
