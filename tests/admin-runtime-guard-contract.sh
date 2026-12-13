#!/usr/bin/env bash
set -euo pipefail
AUTH="includes/admin_auth.php"
[[ -f "$AUTH" ]]
grep -Fq "set_exception_handler(static function (Throwable \$error)" "$AUTH"
grep -Fq "register_shutdown_function(static function ()" "$AUTH"
grep -Fq "'uncaught exception'" "$AUTH"
grep -Fq "getTraceAsString()" "$AUTH"
grep -Fq "php=" "$AUTH"
grep -Fq "display_errors" "$AUTH"
grep -Fq "Madokmukto Admin fatal error ref=" "$AUTH"
grep -Fq "X-Admin-Error-Reference:" "$AUTH"
grep -Fq "প্রশাসনিক পৃষ্ঠা লোড করা যায়নি। সার্ভার লগে এই রেফারেন্সটি খুঁজুন:" "$AUTH"
if grep -Fq 'echo $error->getMessage()' "$AUTH"; then
  echo "Admin runtime guard must not expose exception messages."
  exit 1
fi
grep -Fq "Madokmukto Admin session validation failed ref=" "$AUTH"
grep -Fq "http_response_code(503);" "$AUTH"
grep -Fq "admin_role_can" "$AUTH"
grep -Fq "function admin_require_permission(array \$user, string \$permission)" "$AUTH"
if grep -Fq "function admin_require_permission(array \$user, string \$permission): void" "$AUTH"; then
  echo "Admin permission helper must remain compatible with PHP 7.0."
  exit 1
fi
echo "Admin runtime diagnostics contract passed."
