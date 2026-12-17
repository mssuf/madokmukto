#!/usr/bin/env python3
"""Read-only guard for the onik deployment destination.

This validates a proposed path; it never creates directories, uploads files,
changes permissions, or contacts the hosting provider.
"""
import argparse
import json
import os
import sys

PRIMARY_DOMAIN = "madokmuktofoundation.com"
DEVELOPMENT_DOMAIN = "onik.madokmuktofoundation.com"
PRIMARY_ROOT = "/home/sites/14a/3/3f2bbf175b/madokmukto"
DEVELOPMENT_ROOT = "/home/sites/14a/3/3f2bbf175b/onik"


def resolved(path):
    return os.path.realpath(os.path.abspath(path))


def overlaps(left, right):
    left = resolved(left)
    right = resolved(right)
    try:
        return os.path.commonpath([left, right]) in (left, right)
    except ValueError:
        return False


def validate(domain, target, primary_root=PRIMARY_ROOT,
             development_root=DEVELOPMENT_ROOT):
    reasons = []
    if domain != DEVELOPMENT_DOMAIN:
        reasons.append("domain is not the exact onik development hostname")
    expected = resolved(development_root)
    actual = resolved(target)
    protected = resolved(primary_root)
    if actual != expected:
        reasons.append("target does not equal the configured onik document root")
    if overlaps(actual, protected):
        reasons.append("target equals, contains, or is contained by the Primary root")
    if overlaps(actual, expected) and actual != expected:
        reasons.append("target overlaps the expected Development root")
    return {
        "allowed": not reasons,
        "classification": "SOURCE-VERIFIED",
        "domain": domain,
        "target": actual,
        "primary_root": protected,
        "expected_development_root": expected,
        "reasons": reasons,
        "side_effects": "none"
    }


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--domain", required=True)
    parser.add_argument("--target", required=True)
    args = parser.parse_args()
    result = validate(args.domain, args.target)
    print(json.dumps(result, ensure_ascii=False, indent=2))
    return 0 if result["allowed"] else 2


if __name__ == "__main__":
    sys.exit(main())
