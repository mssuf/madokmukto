#!/usr/bin/env bash
set -euxo pipefail
migration="database/migrations/020_double_entry_accounting.sql"
grep -Fq 'CREATE TABLE IF NOT EXISTS chart_of_accounts' "$migration"
grep -Fq 'CREATE TABLE IF NOT EXISTS journal_entries' "$migration"
grep -Fq 'CREATE TABLE IF NOT EXISTS journal_lines' "$migration"
grep -Fq "'020' => '020_double_entry_accounting.sql'" admin/database-update.php
grep -Fq "'020' => ['chart_of_accounts', 'journal_entries', 'journal_lines']" admin/database-update.php
grep -Fq "finance.account.manage" includes/admin_auth.php
grep -Fq "finance.journal.create" includes/admin_auth.php
grep -Fq "finance.journal.review" includes/admin_auth.php
grep -Fq "finance.trial_balance" includes/admin_auth.php
grep -Fq 'totalDebit!==$totalCredit' admin/vouchers.php
grep -Fq "নিজের তৈরি ভাউচার নিজে অনুমোদন করা যাবে না" admin/vouchers.php
grep -Fq 'status="pending"' admin/vouchers.php
grep -Fq "status='posted'" admin/trial-balance.php
grep -Fq "CASE WHEN j.status='posted'" admin/trial-balance.php
grep -Fq "ON DELETE RESTRICT" "$migration"
grep -Fq "Legacy finance_transactions are preserved" "$migration"
grep -Fq "journal_voucher_submitted" admin/vouchers.php
grep -Fq "journal_voucher_'\$newStatus" admin/vouchers.php
echo "PASS: non-destructive double-entry schema, RBAC, balanced journals, maker-checker and posted-only trial balance contracts"
