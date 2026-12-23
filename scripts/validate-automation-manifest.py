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


def unique_ids(items, label):
    require(isinstance(items, list), "%s must be a list" % label)
    if not isinstance(items, list):
        return []
    ids = [item.get("id") for item in items if isinstance(item, dict)]
    require(len(ids) == len(items), "%s entries must be objects" % label)
    valid = all(isinstance(value, str) and value for value in ids)
    require(valid, "%s IDs must be non-empty strings" % label)
    if valid:
        require(len(ids) == len(set(ids)), "%s IDs must be unique" % label)
        return ids
    return [value for value in ids if isinstance(value, str) and value]


require(isinstance(data, dict), "manifest root must be an object")
if not isinstance(data, dict):
    sys.exit(1)

require(data.get("schema_version") == "1.0", "schema_version must be 1.0")
require(data.get("repository") == "mssuf/madokmukto",
        "repository must match target repository")

statuses = data.get("statuses")
require(isinstance(statuses, list) and bool(statuses),
        "statuses must be a non-empty list")
if not isinstance(statuses, list):
    statuses = []
valid_statuses = all(isinstance(value, str) and value for value in statuses)
require(valid_statuses, "statuses must contain non-empty strings")
if valid_statuses:
    require(len(statuses) == len(set(statuses)), "statuses must be unique")
else:
    statuses = [value for value in statuses if isinstance(value, str)]

gates = data.get("approval_gates", [])
gate_ids = unique_ids(gates, "approval gates")
for gate in gates if isinstance(gates, list) else []:
    if not isinstance(gate, dict):
        continue
    for field in ("name", "required_for", "approver", "evidence"):
        require(isinstance(gate.get(field), str) and bool(gate[field].strip()),
                "approval gate %s requires %s" % (gate.get("id"), field))

departments = data.get("departments", [])
dept_ids = unique_ids(departments, "departments")
dependency_map = {}
for dept in departments if isinstance(departments, list) else []:
    if not isinstance(dept, dict):
        continue
    dept_id = dept.get("id")
    dependencies = dept.get("dependencies")
    require(isinstance(dependencies, list),
            "department %s dependencies must be a list" % dept_id)
    if not isinstance(dependencies, list):
        dependencies = []
    valid_dependencies = all(isinstance(dep, str) and dep for dep in dependencies)
    require(valid_dependencies,
            "department %s dependencies must be non-empty strings" % dept_id)
    if valid_dependencies:
        require(len(dependencies) == len(set(dependencies)),
                "department %s has duplicate dependencies" % dept_id)
    for dep in dependencies:
        if not isinstance(dep, str):
            continue
        require(dep in dept_ids,
                "department %s references unknown dependency %s" % (dept_id, dep))
        require(dep != dept_id,
                "department %s cannot depend on itself" % dept_id)
    dependency_map[dept_id] = [dep for dep in dependencies
                               if isinstance(dep, str) and dep in dept_ids]
    require(dept.get("gate") in gate_ids,
            "department %s references unknown gate" % dept_id)
    require(isinstance(dept.get("owner_role"), str) and bool(dept["owner_role"].strip()),
            "department %s has no owner_role" % dept_id)
    tasks = dept.get("tasks")
    require(isinstance(tasks, list) and bool(tasks),
            "department %s has no task templates" % dept_id)
    if isinstance(tasks, list):
        require(all(isinstance(task, str) and bool(task.strip()) for task in tasks),
                "department %s task templates must be non-empty strings" % dept_id)

# Acyclic department dependencies prevent impossible workflow ordering.
visiting = set()
visited = set()


def visit(dept_id):
    if dept_id in visiting:
        require(False, "department dependency cycle detected at %s" % dept_id)
        return
    if dept_id in visited:
        return
    visiting.add(dept_id)
    for dependency in dependency_map.get(dept_id, []):
        visit(dependency)
    visiting.remove(dept_id)
    visited.add(dept_id)


for dept_id in dependency_map:
    visit(dept_id)

flows = data.get("automation_flows", [])
flow_ids = unique_ids(flows, "automation flows")
for flow in flows if isinstance(flows, list) else []:
    if not isinstance(flow, dict):
        continue
    require(isinstance(flow.get("trigger"), str) and bool(flow["trigger"].strip()),
            "flow %s has no trigger" % flow.get("id"))
    steps = flow.get("steps")
    require(isinstance(steps, list) and bool(steps),
            "flow %s has no steps" % flow.get("id"))
    if isinstance(steps, list):
        require(all(isinstance(step, str) and bool(step.strip()) for step in steps),
                "flow %s steps must be non-empty strings" % flow.get("id"))
    require(flow.get("terminal_status") in statuses,
            "flow %s references unknown terminal status" % flow.get("id"))

required_rules = [
    "Never commit credentials, API keys, database passwords, private keys or production data.",
    "Never deploy production from a feature branch or pull request.",
    "Never run production database migrations, imports, restores or destructive operations automatically."
]
safety_rules = data.get("safety_rules")
require(isinstance(safety_rules, list), "safety_rules must be a list")
if isinstance(safety_rules, list):
    for rule in required_rules:
        require(rule in safety_rules, "missing mandatory safety rule: " + rule)

# Migration numbering is coordinated with the Personal Accounts feature branch.
workflow_migration = pathlib.Path("database/migrations/039_central_workflow_tasks.sql")
conflicting_migration = pathlib.Path("database/migrations/035_central_workflow_tasks.sql")
require(workflow_migration.is_file(),
        "central workflow migration must use reserved version 039")
require(not conflicting_migration.exists(),
        "obsolete conflicting migration 035 filename must not exist")

if errors:
    for error in errors:
        print("ERROR:", error)
    sys.exit(1)

print("PASS: %d departments, %d automation flows, %d approval gates, %d statuses" %
      (len(dept_ids), len(flow_ids), len(gate_ids), len(statuses)))
