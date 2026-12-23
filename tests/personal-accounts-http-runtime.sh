#!/usr/bin/env bash
set -euo pipefail
ROOT="$GITHUB_WORKSPACE"
mkdir -p "$ROOT/config"
cat > "$ROOT/config/personal-account.php" <<'PHP'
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
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci < "$ROOT/database/migrations/036_personal_account_services.sql"
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci < "$ROOT/database/migrations/039_personal_rate_limits.sql"
# Exercise the isolated limiter without creating or consulting Foundation tables.
php -r '
require $argv[1] . "/includes/personal_rate_limit.php";
$pdo = new PDO("mysql:host=127.0.0.1;dbname=personal_accounts_ci;charset=utf8mb4", "root", "personal-ci-root-password", [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$_SERVER["REMOTE_ADDR"] = "192.0.2.77";
if (!personal_rate_limit_allow($pdo, "ci_rate_test", 2, 3600)) exit(1);
if (!personal_rate_limit_allow($pdo, "ci_rate_test", 2, 3600)) exit(2);
if (personal_rate_limit_allow($pdo, "ci_rate_test", 2, 3600)) exit(3);
echo "PASS: isolated Personal Account rate-limit threshold.\\n";
' "$ROOT"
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
BANGLA_120=$(php -r 'echo str_repeat("ক",120);')
curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$CSRF" --data-urlencode "display_name=$BANGLA_120" --data-urlencode "email=$EMAIL" --data-urlencode "phone=01700000000" --data-urlencode "password=CI-only-password-123" http://127.0.0.1:8765/account/register.php > /tmp/personal-register.html
BANGLA_LENGTH=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT CHAR_LENGTH(display_name) FROM personal_users WHERE email='$EMAIL'")
test "$BANGLA_LENGTH" = "120"
EMAIL_121="pa-ci-121-$(date +%s)-$RANDOM@example.invalid"
BANGLA_121=$(php -r 'echo str_repeat("ক",121);')
PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/register.php)
CSRF=$(printf '%s' "$PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$CSRF" --data-urlencode "display_name=$BANGLA_121" --data-urlencode "email=$EMAIL_121" --data-urlencode "password=CI-only-password-123" http://127.0.0.1:8765/account/register.php > /tmp/personal-register-121.html
REJECTED_COUNT=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT COUNT(*) FROM personal_users WHERE email='$EMAIL_121'")
test "$REJECTED_COUNT" = "0"
USER_ID=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT id FROM personal_users WHERE email='$EMAIL' LIMIT 1")
test -n "$USER_ID"
PENDING=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT status FROM personal_users WHERE id=$USER_ID")
test "$PENDING" = "pending"

LOGIN_PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/login.php)
LOGIN_CSRF=$(printf '%s' "$LOGIN_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
LOGIN_RESULT=$(curl -fsS -b "$COOKIE" -c "$COOKIE" -d "csrf=$LOGIN_CSRF&email=$EMAIL&password=CI-only-password-123" http://127.0.0.1:8765/account/login.php)
printf '%s' "$LOGIN_RESULT" | grep -q "লগইন তথ্য সঠিক নয়"

# Inject a known, test-only plaintext token as a hash; production never stores plaintext tokens.
TOKEN=$(printf 'ci-verification-%s' "$USER_ID" | sha256sum | cut -d' ' -f1)
TOKEN_HASH=$(php -r 'echo hash("sha256", $argv[1]);' "$TOKEN")
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "INSERT INTO personal_email_verifications (personal_user_id,token_hash,expires_at) VALUES ($USER_ID,'$TOKEN_HASH',DATE_ADD(NOW(),INTERVAL 1 HOUR))"

VERIFY_PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" "http://127.0.0.1:8765/account/verify.php?token=$TOKEN")
printf '%s' "$VERIFY_PAGE" | grep -q "ইমেইল যাচাই নিশ্চিত করুন"
GET_STATUS=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT status FROM personal_users WHERE id=$USER_ID")
test "$GET_STATUS" = "pending"
VERIFY_CSRF=$(printf '%s' "$VERIFY_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
test -n "$VERIFY_CSRF"
VERIFY_RESULT=$(curl -fsS -b "$COOKIE" -c "$COOKIE" -d "csrf=$VERIFY_CSRF&token=$TOKEN" http://127.0.0.1:8765/account/verify.php)
printf '%s' "$VERIFY_RESULT" | grep -q "ইমেইল যাচাই সফল হয়েছে"
ACTIVE=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT status FROM personal_users WHERE id=$USER_ID")
CONSUMED=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT consumed_at IS NOT NULL FROM personal_email_verifications WHERE token_hash='$TOKEN_HASH'")
test "$ACTIVE" = "active"
test "$CONSUMED" = "1"
REPLAY=$(curl -fsS -b "$COOKIE" -c "$COOKIE" "http://127.0.0.1:8765/account/verify.php?token=$TOKEN")
printf '%s' "$REPLAY" | grep -q "মেয়াদোত্তীর্ণ অথবা ইতোমধ্যে ব্যবহার করা হয়েছে"

LOGIN_PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/login.php)
LOGIN_CSRF=$(printf '%s' "$LOGIN_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
SESSION_BEFORE_LOGIN=$(awk '$6 == "madokmukto_personal" {print $7}' "$COOKIE" | tail -n 1)
test -n "$SESSION_BEFORE_LOGIN"
curl -fsS -D /tmp/personal-login-headers -o /tmp/personal-login-body -b "$COOKIE" -c "$COOKIE" -d "csrf=$LOGIN_CSRF&email=$EMAIL&password=CI-only-password-123" http://127.0.0.1:8765/account/login.php
grep -qi '^Location: /account/' /tmp/personal-login-headers
SESSION_AFTER_LOGIN=$(awk '$6 == "madokmukto_personal" {print $7}' "$COOKIE" | tail -n 1)
test -n "$SESSION_AFTER_LOGIN"
test "$SESSION_BEFORE_LOGIN" != "$SESSION_AFTER_LOGIN"
PROFILE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/)
printf '%s' "$PROFILE" | grep -q "আমার ব্যক্তিগত অ্যাকাউন্ট"
PROFILE_CSRF=$(printf '%s' "$PROFILE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
test -n "$PROFILE_CSRF"
PROFILE_NAME_120=$(php -r 'echo str_repeat("খ",120);')
UPDATED=$(curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$PROFILE_CSRF" --data-urlencode "display_name=$PROFILE_NAME_120" --data-urlencode "phone=01711111111" http://127.0.0.1:8765/account/)
printf '%s' "$UPDATED" | grep -q "প্রোফাইল আপডেট হয়েছে"
DB_NAME_LENGTH=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT CHAR_LENGTH(display_name) FROM personal_users WHERE id=$USER_ID")
test "$DB_NAME_LENGTH" = "120"
PROFILE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/)
PROFILE_CSRF=$(printf '%s' "$PROFILE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
PROFILE_NAME_121=$(php -r 'echo str_repeat("খ",121);')
REJECTED_PROFILE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$PROFILE_CSRF" --data-urlencode "display_name=$PROFILE_NAME_121" --data-urlencode "phone=01711111111" http://127.0.0.1:8765/account/)
printf '%s' "$REJECTED_PROFILE" | grep -q "নাম অথবা ফোন নম্বর সঠিক নয়"
DB_NAME_LENGTH=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT CHAR_LENGTH(display_name) FROM personal_users WHERE id=$USER_ID")
test "$DB_NAME_LENGTH" = "120"

PROFILE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/)
LOGOUT_CSRF=$(printf '%s' "$PROFILE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
curl -fsS -D /tmp/personal-logout-headers -o /tmp/personal-logout-body -b "$COOKIE" -c "$COOKIE" -d "csrf=$LOGOUT_CSRF" http://127.0.0.1:8765/account/logout.php
grep -qi '^Location: /account/login.php' /tmp/personal-logout-headers
PROTECTED_STATUS=$(curl -sS -o /dev/null -w '%{http_code}' -b "$COOKIE" http://127.0.0.1:8765/account/)
test "$PROTECTED_STATUS" = "302"

# Password recovery always returns the same public response and stores only token hashes.
FORGOT_PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" http://127.0.0.1:8765/account/forgot-password.php)
FORGOT_CSRF=$(printf '%s' "$FORGOT_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
FORGOT_RESULT=$(curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$FORGOT_CSRF" --data-urlencode "email=$EMAIL" http://127.0.0.1:8765/account/forgot-password.php)
printf '%s' "$FORGOT_RESULT" | grep -q "যদি এই ইমেইলে সক্রিয় অ্যাকাউন্ট থাকে"
RESET_TOKEN=$(printf 'ci-reset-%s-%s' "$USER_ID" "$(date +%s)" | sha256sum | cut -d' ' -f1)
RESET_HASH=$(php -r 'echo hash("sha256", $argv[1]);' "$RESET_TOKEN")
mysql -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "INSERT INTO personal_password_resets (personal_user_id,token_hash,expires_at) VALUES ($USER_ID,'$RESET_HASH',DATE_ADD(NOW(),INTERVAL 1 HOUR))"
RESET_PAGE=$(curl -fsS -b "$COOKIE" -c "$COOKIE" "http://127.0.0.1:8765/account/reset-password.php?token=$RESET_TOKEN")
RESET_CSRF=$(printf '%s' "$RESET_PAGE" | sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p')
test -n "$RESET_CSRF"
RESET_RESULT=$(curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$RESET_CSRF" --data-urlencode "token=$RESET_TOKEN" --data-urlencode "password=CI-new-password-456" --data-urlencode "confirm_password=CI-new-password-456" http://127.0.0.1:8765/account/reset-password.php)
printf '%s' "$RESET_RESULT" | grep -q "পাসওয়ার্ড পরিবর্তন হয়েছে"
RESET_CONSUMED=$(mysql -N -h127.0.0.1 -uroot -ppersonal-ci-root-password personal_accounts_ci -e "SELECT consumed_at IS NOT NULL FROM personal_password_resets WHERE token_hash='$RESET_HASH'")
test "$RESET_CONSUMED" = "1"
REPLAY_RESET=$(curl -fsS -b "$COOKIE" -c "$COOKIE" --data-urlencode "csrf=$RESET_CSRF" --data-urlencode "token=$RESET_TOKEN" --data-urlencode "password=CI-another-password-789" --data-urlencode "confirm_password=CI-another-password-789" http://127.0.0.1:8765/account/reset-password.php)
printf '%s' "$REPLAY_RESET" | grep -q "মেয়াদোত্তীর্ণ অথবা ইতোমধ্যে ব্যবহার করা হয়েছে"

echo "PASS: Personal Account registration, Bangla name boundaries, pending-login denial, one-time email verification, session regeneration, profile validation, CSRF logout, generic password recovery response, one-time password reset and replay denial."
