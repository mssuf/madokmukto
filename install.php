<?php
declare(strict_types=1);

/**
 * One-time installer protected by the hosting panel's HTTP Basic Authentication.
 * Remove this file after successful setup for the smallest attack surface.
 */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$configFile = __DIR__ . '/config/config.php';
$lockFile = __DIR__ . '/config/installer.lock';
$schemaFile = __DIR__ . '/database/schema.sql';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderPage(string $message = '', string $type = 'error')
{
    http_response_code($type === 'error' ? 400 : 200);
    $safeMessage = $message !== '' ? '<div class="notice ' . e($type) . '">' . e($message) . '</div>' : '';
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database Setup | Madokmukto Foundation</title><style>
    *{box-sizing:border-box}body{margin:0;background:#f2f6f1;color:#173c2d;font-family:system-ui,-apple-system,"Noto Sans Bengali",sans-serif;min-height:100vh;display:grid;place-items:center;padding:22px}
    main{width:min(100%,560px);background:#fff;border:1px solid #dce8dd;border-radius:20px;padding:30px;box-shadow:0 18px 55px #173c2d12}h1{font-size:25px;margin:0 0 8px}p{color:#53675b;line-height:1.65}.notice{padding:12px 14px;border-radius:10px;margin:16px 0;background:#fff1e9;color:#8b3d17}.notice.success{background:#eaf7ed;color:#205b32}label{display:block;font-weight:650;margin:15px 0 7px}input{width:100%;padding:13px;border:1px solid #cbd9ce;border-radius:10px;font:inherit}button{width:100%;padding:14px;border:0;border-radius:10px;background:#176b43;color:#fff;font:inherit;font-weight:700;margin-top:20px;cursor:pointer}small{display:block;color:#718078;margin-top:16px;line-height:1.5}
    </style></head><body><main><h1>মাদকমুক্ত ফাউন্ডেশন</h1><p>নিরাপদ ডেটাবেজ ইনস্টলেশন</p>' . $safeMessage . '<form method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="' . e($_SESSION['csrf'] ?? '') . '">
    <label for="admin_name">প্রথম অ্যাডমিনের নাম</label><input id="admin_name" name="admin_name" maxlength="150" required>
    <label for="admin_email">অ্যাডমিন ইমেইল</label><input id="admin_email" name="admin_email" type="email" maxlength="190" required>
    <label for="admin_password">শক্তিশালী পাসওয়ার্ড (কমপক্ষে ১২ অক্ষর)</label><input id="admin_password" name="admin_password" type="password" minlength="12" required autocomplete="new-password">
    <label for="admin_password_confirm">পাসওয়ার্ড নিশ্চিত করুন</label><input id="admin_password_confirm" name="admin_password_confirm" type="password" minlength="12" required autocomplete="new-password">
    <button type="submit">ডেটাবেজ ইনস্টল ও অ্যাডমিন তৈরি করুন</button></form>
    <small>এই পেজটি cPanel Directory Privacy দিয়ে সুরক্ষিত। কাজ শেষ হলে install.php ফাইলটি সার্ভার থেকে মুছে ফেলুন।</small></main></body></html>';
}

if (is_file($lockFile)) {
    http_response_code(410);
    exit('এই ইনস্টলারটি ইতোমধ্যে ব্যবহার করা হয়েছে। নিরাপত্তার জন্য install.php মুছে ফেলুন।');
}
if (!is_file($configFile)) {
    http_response_code(503);
    exit('Private config/config.php তৈরি করা হয়নি। INSTALL.md অনুসরণ করুন।');
}

$config = require $configFile;

// cPanel Directory Privacy must protect this installer with HTTP Basic Authentication.
// Fail closed if the hosting-level protection is missing or has not authenticated a user.
$setupUser = (string)($_SERVER['PHP_AUTH_USER'] ?? $_SERVER['REMOTE_USER'] ?? '');
if ($setupUser === '') {
    http_response_code(403);
    header('WWW-Authenticate: Basic realm="Madokmukto First Admin Setup"');
    exit('ইনস্টলারটি cPanel Directory Privacy দিয়ে সুরক্ষিত করুন, তারপর আবার খুলুন।');
}
if (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') {
    http_response_code(400);
    exit('নিরাপত্তার জন্য HTTPS দিয়ে ইনস্টলার খুলুন।');
}

session_name('madokmukto_setup');
$secureSetupCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
// The options-array signature requires PHP 7.3+; retain PHP 7.0 shared-hosting support.
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secureSetupCookie,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
} else {
    session_set_cookie_params(0, '/', '', $secureSetupCookie, true);
}
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    renderPage();
    exit;
}

$postedCsrf = (string)($_POST['csrf'] ?? '');
if (!hash_equals((string)$_SESSION['csrf'], $postedCsrf)) {
    renderPage('সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।');
    exit;
}
$name = trim((string)($_POST['admin_name'] ?? ''));
$email = strtolower(trim((string)($_POST['admin_email'] ?? '')));
$password = (string)($_POST['admin_password'] ?? '');
$confirm = (string)($_POST['admin_password_confirm'] ?? '');

if ($name === '' || strlen($name) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
    renderPage('নাম অথবা ইমেইল সঠিকভাবে দিন।');
    exit;
}
if (strlen($password) < 12 || $password !== $confirm) {
    renderPage('পাসওয়ার্ড কমপক্ষে ১২ অক্ষরের হতে হবে এবং দুই ঘরে একই হতে হবে।');
    exit;
}
if (!is_file($schemaFile)) {
    renderPage('database/schema.sql ফাইল পাওয়া যায়নি।');
    exit;
}

// Atomically reserve the one-time installer to prevent simultaneous first-admin creation.
$lockHandle = @fopen($lockFile, 'x');
if ($lockHandle === false) {
    http_response_code(409);
    exit('ইনস্টলার ইতোমধ্যে চালু হয়েছে অথবা ব্যবহার করা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
}

$pdo = null;
try {
    // includes/db.php returns a PDO instance.
    $pdo = require __DIR__ . '/includes/db.php';

    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        throw new RuntimeException('Schema file could not be read.');
    }
    // This schema contains no stored procedures; split its simple DDL/DML statements.
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = array_filter(array_map('trim', explode(';', (string)$sql)));
    foreach ($statements as $statement) {
        $pdo->exec($statement);
    }

    // Apply every versioned, idempotent migration after the base schema so a
    // fresh installation also receives security and feature tables.
    $migrationFiles = glob(__DIR__ . '/database/migrations/*.sql') ?: [];
    sort($migrationFiles, SORT_STRING);
    foreach ($migrationFiles as $migrationFile) {
        $migrationSql = file_get_contents($migrationFile);
        if ($migrationSql === false) {
            throw new RuntimeException('A database migration could not be read.');
        }
        $migrationSql = preg_replace('/^\\s*--.*$/m', '', $migrationSql);
        $migrationStatements = array_filter(array_map('trim', explode(';', (string) $migrationSql)));
        foreach ($migrationStatements as $migrationStatement) {
            $pdo->exec($migrationStatement);
        }
    }

    $existing = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($existing > 0) {
        fclose($lockHandle);
        @unlink($lockFile);
        renderPage('অ্যাডমিন অ্যাকাউন্ট আগে থেকেই আছে। নিরাপত্তার জন্য ইনস্টলার ব্যবহার করা যাবে না। install.php মুছে ফেলুন।');
        exit;
    }

    // Keep administrator creation and its audit record atomic.
    $pdo->beginTransaction();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare("INSERT INTO admin_users (name, email, password_hash, role, status) VALUES (:name, :email, :hash, 'super_admin', 'active')");
    $insert->execute(['name' => $name, 'email' => $email, 'hash' => $hash]);
    $adminId = (int)$pdo->lastInsertId();

    $audit = $pdo->prepare("INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, details_json, ip_address) VALUES (:admin_id, 'initial_setup', 'admin_user', :entity_id, JSON_OBJECT('method', 'one_time_installer'), :ip)");
    $audit->execute([
        'admin_id' => $adminId,
        'entity_id' => $adminId,
        'ip' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    ]);

    if (fwrite($lockHandle, 'installed ' . gmdate('c') . PHP_EOL) === false) {
        throw new RuntimeException('Installer lock could not be written.');
    }
    fclose($lockHandle);
    $pdo->commit();
    session_regenerate_id(true);
    $_SESSION = [];
    session_destroy();
    http_response_code(200);
    echo '<!doctype html><html lang="bn"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup complete</title><body style="font-family:system-ui;max-width:620px;margin:10vh auto;padding:24px;color:#173c2d"><h1>ইনস্টলেশন সফল হয়েছে</h1><p>ডেটাবেজের টেবিল তৈরি হয়েছে এবং প্রথম Super Admin অ্যাকাউন্ট প্রস্তুত। এখনই সার্ভার থেকে <strong>install.php</strong> মুছে ফেলুন। এরপর /admin/ ঠিকানায় গিয়ে তৈরি করা ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করুন।</p></body></html>';
} catch (Throwable $error) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (is_resource($lockHandle)) {
        fclose($lockHandle);
    }
    @unlink($lockFile);
    error_log('Madokmukto installer failed: ' . $error->getMessage());
    renderPage('ইনস্টলেশন সম্পন্ন হয়নি। ডেটাবেজের নাম, ইউজার, পাসওয়ার্ড, PDO MySQL extension এবং schema.sql যাচাই করুন। সার্ভারের error log দেখুন।');
}
