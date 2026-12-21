#!/usr/bin/env python3
"""Validate the Madokmukto automation workflow register."""
import json
import pathlib
import sys

path = pathlib.Path("automation/workflows.json")
try:
    data = json.loads(path.read_text(encoding="utf-8"))
except (OSError, json.JSONDecodeError) as exc:
    print("ERROR: cannot read valid automation/workflows.json:", exc)
    sys.exit(1)

errors = []
def require(condition, message):
    if not condition:
        errors.append(message)

require(data.get("schema_version") == "1.0", "schema_version must be 1.0")
require(data.get("repository") == "mssuf/madokmukto", "repository must match target repository")
statuses = data.get("statuses", [])
require(bool(statuses) and len(statuses) == len(set(statuses)), "statuses must be non-empty and unique")
gates = data.get("approval_gates", [])
gate_ids = [g.get("id") for g in gates]
require(len(gate_ids) == len(set(gate_ids)), "approval gate IDs must be unique")
departments = data.get("departments", [])
dept_ids = [d.get("id") for d in departments]
require(len(dept_ids) == len(set(dept_ids)), "department IDs must be unique")
for dept in departments:
    require(dept.get("gate") in gate_ids, "department %s references unknown gate" % dept.get("id"))
    for dep in dept.get("dependencies", []):
        require(dep in dept_ids, "department %s references unknown dependency %s" % (dept.get("id"), dep))
    require(bool(dept.get("owner_role")), "department %s has no owner_role" % dept.get("id"))
    require(bool(dept.get("tasks")), "department %s has no tasks" % dept.get("id"))
flows = data.get("automation_flows", [])
flow_ids = [f.get("id") for f in flows]
require(len(flow_ids) == len(set(flow_ids)), "automation flow IDs must be unique")
for flow in flows:
    require(bool(flow.get("trigger")), "flow %s has no trigger" % flow.get("id"))
    require(bool(flow.get("steps")), "flow %s has no steps" % flow.get("id"))
required_rules = [
    "Never commit credentials, API keys, database passwords, private keys or production data.",
    "Never deploy production from a feature branch or pull request.",
    "Never run production database migrations, imports, restores or destructive operations automatically."
]
for rule in required_rules:
    require(rule in data.get("safety_rules", []), "missing mandatory safety rule: " + rule)

if errors:
    for error in errors:
        print("ERROR:", error)
    sys.exit(1)
print("PASS: %d departments, %d automation flows, %d approval gates, %d statuses" %
      (len(departments), len(flows), len(gates), len(statuses)))
