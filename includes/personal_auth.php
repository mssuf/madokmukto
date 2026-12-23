<?php
declare(strict_types=1);

/**
 * Public Personal Account authentication.
 * Uses a dedicated cookie/session namespace and personal_users table;
 * it must never read or write the Admin session or admin_users table.
 */
require_once __DIR__ . '/personal_rate_limit.php';

if (!headers_sent()) {
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('Referrer-Policy: no-referrer');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('madokmukto_personal');
    $secure = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    if (!$secure) {
        $configPath = dirname(__DIR__) . '/config/personal-account.php';
        $sessionConfig = is_file($configPath) ? require $configPath : [];
        $configuredBaseUrl = (string) ($sessionConfig['base_url'] ?? '');
        $secure = strtolower((string) parse_url($configuredBaseUrl, PHP_URL_SCHEME)) === 'https';
    }
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    } else {
        session_set_cookie_params(0, '/', '', $secure, true);
    }
    session_start();
}
function personal_pdo(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) $pdo = require __DIR__ . '/personal_db.php';
    return $pdo;
}
function personal_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function personal_utf8_length(string $value): int
{
    if (function_exists('mb_strlen')) return mb_strlen($value, 'UTF-8');
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? PHP_INT_MAX : $count;
}
function personal_csrf_token(): string
{
    if (empty($_SESSION['personal_csrf'])) $_SESSION['personal_csrf'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['personal_csrf'];
}
function personal_verify_csrf(): bool
{
    $posted = (string) ($_POST['csrf'] ?? '');
    return $posted !== '' && isset($_SESSION['personal_csrf']) && hash_equals((string) $_SESSION['personal_csrf'], $posted);
}
function personal_current_user()
{
    return isset($_SESSION['personal_user']) && is_array($_SESSION['personal_user']) ? $_SESSION['personal_user'] : null;
}
function personal_require_login(): array
{
    $sessionUser = personal_current_user();
    if (!$sessionUser || empty($sessionUser['id'])) { header('Location: /account/login.php'); exit; }
    $stmt = personal_pdo()->prepare("SELECT id,display_name,email,phone,status,password_changed_at FROM personal_users WHERE id=:id LIMIT 1");
    $stmt->execute(['id'=>(int)$sessionUser['id']]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active' || (isset($sessionUser['password_changed_at']) && (string)$sessionUser['password_changed_at'] !== (string)($user['password_changed_at'] ?? ''))) {
        $_SESSION = []; session_regenerate_id(true); header('Location: /account/login.php'); exit;
    }
    $_SESSION['personal_user'] = ['id'=>(int)$user['id'],'display_name'=>(string)$user['display_name'],'email'=>(string)$user['email'],'phone'=>(string)($user['phone'] ?? ''),'password_changed_at'=>(string)($user['password_changed_at'] ?? '')];
    return $_SESSION['personal_user'];
}
function personal_security_event(PDO $pdo, int $userId, string $type, string $summary): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $agent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $stmt = $pdo->prepare('INSERT INTO personal_security_events (personal_user_id,event_type,event_summary,ip_hash,user_agent_hash) VALUES (:id,:type,:summary,:ip,:agent)');
    $stmt->execute(['id'=>$userId,'type'=>$type,'summary'=>$summary,'ip'=>$ip !== '' ? hash('sha256',$ip) : null,'agent'=>$agent !== '' ? hash('sha256',$agent) : null]);
}
function personal_send_account_email(string $email, string $subject, string $body): bool
{
    $configPath = dirname(__DIR__) . '/config/personal-account.php';
    $config = is_file($configPath) ? require $configPath : [];
    $baseUrl = rtrim((string)($config['base_url'] ?? ''), '/');
    if (!preg_match('#^https://[a-z0-9.-]+(?::[0-9]+)?$#i', $baseUrl)) return false;
    $host = (string)parse_url($baseUrl, PHP_URL_HOST);
    $headers = "From: no-reply@" . $host . "\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($email, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, $headers);
}
function personal_send_verification(string $email, string $displayName, string $token): bool
{
    $configPath = dirname(__DIR__) . '/config/personal-account.php';
    $config = is_file($configPath) ? require $configPath : [];
    $baseUrl = rtrim((string)($config['base_url'] ?? ''), '/');
    if (!preg_match('#^https://[a-z0-9.-]+(?::[0-9]+)?$#i', $baseUrl)) {
        error_log('Personal account verification mail skipped: HTTPS base_url is not configured.');
        return false;
    }
    $url = $baseUrl . '/account/verify.php?token=' . rawurlencode($token);
    $body = "প্রিয় ".$displayName.",\n\nআপনার Personal Account সক্রিয় করতে নিচের লিংকটি ব্যবহার করুন। লিংকটি ২৪ ঘণ্টা কার্যকর থাকবে।\n\n".$url."\n\nআপনি এই অ্যাকাউন্ট তৈরি না করলে বার্তাটি উপেক্ষা করুন।";
    return personal_send_account_email($email, 'মাদকমুক্ত ফাউন্ডেশন — ইমেইল যাচাই', $body);
}
