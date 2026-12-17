#!/usr/bin/env python3
"""Print a non-mutating onik tenant bootstrap preview; create no resources."""
import json
from datetime import datetime, timezone

REPORT = {
    "generated_at_utc": None,
    "website": {
        "website_code": "onik",
        "environment": "development",
        "is_primary": 0,
        "domain": "onik.madokmuktofoundation.com",
        "expected_document_root": "/home/sites/14a/3/3f2bbf175b/onik",
        "document_root_evidence": "USER-SUPPLIED"
    },
    "central_admin": {
        "canonical_url": "https://madokmuktofoundation.com/admin/",
        "integration_status": "SOURCE-VERIFIED",
        "activation_status": "REQUIRES APPROVAL"
    },
    "database": {
        "profile_key": "onik_development",
        "separate_database": "NOT VERIFIED",
        "identity_marker": "PREVIEW ONLY - NOT INSERTED",
        "credentials_in_report": False
    },
    "deployment": {
        "guard": "SOURCE-VERIFIED",
        "live_host_write_test": "NOT VERIFIED",
        "deployment_executed": False
    },
    "backup_restore": "BLOCKED - no independently verified archive and isolated restore evidence supplied",
    "hosting": {
        "dns": "NOT VERIFIED",
        "ssl": "NOT VERIFIED",
        "ftp_root": "NOT VERIFIED",
        "mysql_version_and_capacity": "BLOCKED - HostNin evidence unavailable"
    },
    "actions_performed": [],
    "overall_status": "BLOCKED",
    "required_approvals": [
        "HostNin domain and Document Root evidence review",
        "Development database capacity and ownership confirmation",
        "Verified backup archive and isolated restore proof",
        "Explicit Phase 1E provisioning approval"
    ]
}


def build_preview(now=None):
    report = json.loads(json.dumps(REPORT))
    report["generated_at_utc"] = (now or datetime.now(timezone.utc)).isoformat()
    return report


if __name__ == "__main__":
    print(json.dumps(build_preview(), ensure_ascii=False, indent=2))
