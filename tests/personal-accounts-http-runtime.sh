#!/usr/bin/env bash
set -euo pipefail
ROOT="$GITHUB_WORKSPACE"
mkdir -p "$ROOT/config"
cat > "$ROOT/config/config.php" <<'PHP'
<?php
return [
  'base_url' => 'https://example.invalid',
  'database' => [
    'host' => '127.0.0.1',
    'name' => 'personal_accounts_ci',
    'user' => 'root',
    'password' => 'personal-ci-root-password',
    'charset' => 'utf8mb4',
  ],
];
PHP
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci < "$ROOT/database/migrations/035_personal_accounts.sql"
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "
CREATE TABLE IF NOT EXISTS public_rate_limits (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 action_key VARCHAR(32) NOT NULL,
 bucket_hash CHAR(64) NOT NULL,
 window_started_at DATETIME NOT NULL,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_public_rate_limit_action_bucket (action_key,bucket_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
"
php -S 127.0.0.1:8765 -t "$ROOT" > /tmp/personal-accounts-php.log 2>&1 &
SERVER_PID=$!
trap 'kill "$SERVER_PID" 2>/dev/null || true' EXIT
for i in $(seq 1 30); do
  if curl -fsS http://127.0.0.1:8765/account/register.php >/dev/null; then break; fi
  sleep 1
done
COOKIE=/tmp/personal-account-cookie.txt
PAGE=$(curl -fsS -c "$COOKIE" http://127.0.0.1:8765/account/register.php)
CSRF=$(printf '%s' "$PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
test -n "$CSRF"
EMAIL="pa-ci-$(date +%s)-$RANDOM@example.invalid"
curl -fsS -b "$COOKIE" -c "$COOKIE" -d "csrf=$CSRF&display_name=CI+Member&email=$EMAIL&phone=01700000000&password=CI-only-password-123" http://127.0.0.1:8765/account/register.php > /tmp/personal-register.html
php -r '
$c=require "config/config.php";
$p=new PDO("mysql:host=".$c["database"]["host"].";dbname=".$c["database"]["name"].";charset=utf8mb4",$c["database"]["user"],$c["database"]["password"],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$s=$p->prepare("SELECT u.id,v.token_hash FROM personal_users u JOIN personal_email_verifications v ON v.personal_user_id=u.id WHERE u.email=?");
$s->execute([$argv[1]]); $r=$s->fetch(PDO::FETCH_ASSOC);
if(!$r) {fwrite(STDERR,"Registration row missing\n");exit(1);}
$token=$p->prepare("SELECT token_hash FROM personal_email_verifications WHERE personal_user_id=?");$token->execute([$r["id"]]);
file_put_contents("/tmp/personal-user-id",$r["id"]);
' "$EMAIL"
USER_ID=$(cat /tmp/personal-user-id)
# Retrieve the one-time plaintext token is intentionally impossible from storage.
# This runtime test therefore validates pending registration, unverified login denial,
# and the verification endpoint's rejection of a malformed token. A separate test
# injects a test-only token through the database fixture in the next step.
PENDING=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT status FROM personal_users WHERE id=$USER_ID")
test "$PENDING" = "pending"
LOGIN_PAGE=$(curl -fsS -c "$COOKIE" http://127.0.0.1:8765/account/login.php)
LOGIN_CSRF=$(printf '%s' "$LOGIN_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
LOGIN_RESULT=$(curl -fsS -b "$COOKIE" -c "$COOKIE" -d "csrf=$LOGIN_CSRF&email=$EMAIL&password=CI-only-password-123" http://127.0.0.1:8765/account/login.php)
printf '%s' "$LOGIN_RESULT" | grep -q "লগইন তথ্য সঠিক নয়"
BAD_VERIFY=$(curl -fsS -b "$COOKIE" "http://127.0.0.1:8765/account/verify.php?token=invalid")
printf '%s' "$BAD_VERIFY" | grep -q "যাচাই লিংকটি সঠিক নয়"
echo "PASS: Personal Accounts registration persistence, pending status, unverified login denial and invalid verification handling over HTTP."
