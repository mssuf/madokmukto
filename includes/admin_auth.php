<?php
declare(strict_types=1);

// Apply crawler and cache protections to every Admin response, including login, modules and print views.
if (!headers_sent()) {
    header('Link: </favicon.svg?v=20261214-brand2>; rel="icon"; type="image/svg+xml"');
    header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');
}

/** Shared authentication and security helpers for the administration area. */
/** Central Admin runtime diagnostics: log detail privately, show only a reference. */
if (!defined('MADOKMUKTO_ADMIN_ERROR_REFERENCE')) {
    define('MADOKMUKTO_ADMIN_ERROR_REFERENCE', substr(hash('sha256', uniqid('', true)), 0, 12));
    $adminErrorReference = MADOKMUKTO_ADMIN_ERROR_REFERENCE;
    $adminRequestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin/'), PHP_URL_PATH) ?: '/admin/');
    $adminRequestMethod = (string) ($_SERVER['REQUEST_METHOD'] ?? 'CLI');

    // Keep PHP details in the hosting error log; never expose them in the response.
    @ini_set('log_errors', '1');
    @ini_set('display_errors', '0');
    @ini_set('display_startup_errors', '0');

    $adminLogThrowable = static function (Throwable $error, string $kind) use ($adminErrorReference, $adminRequestPath, $adminRequestMethod) {
        $entry = 'Madokmukto Admin ' . $kind . ' ref=' . $adminErrorReference
            . ' path=' . $adminRequestPath . ' method=' . $adminRequestMethod
            . ' php=' . PHP_VERSION . ' sapi=' . PHP_SAPI
            . ' type=' . get_class($error) . ' message=' . str_replace(["\r", "\n"], ' ', $error->getMessage())
            . ' file=' . $error->getFile() . ' line=' . $error->getLine();
        $previous = $error->getPrevious();
        $depth = 0;
        while ($previous instanceof Throwable && $depth < 5) {
            $entry .= ' previous[' . $depth . ']=' . get_class($previous)
                . ':' . str_replace(["\r", "\n"], ' ', $previous->getMessage())
                . '@' . $previous->getFile() . ':' . $previous->getLine();
            $previous = $previous->getPrevious();
            $depth++;
        }
        // Trace strings omit argument values, avoiding accidental password/token logging.
        $entry .= ' trace=' . $error->getTraceAsString();
        error_log($entry);
    };

    set_exception_handler(static function (Throwable $error) use ($adminErrorReference, $adminRequestPath, $adminLogThrowable) {
        $adminLogThrowable($error, 'uncaught exception');
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header('X-Admin-Error-Reference: ' . $adminErrorReference);
        }
        echo 'প্রশাসনিক পৃষ্ঠা লোড করা যায়নি। সার্ভার লগে এই রেফারেন্সটি খুঁজুন: ' . $adminErrorReference;
    });

    register_shutdown_function(static function () use ($adminErrorReference, $adminRequestPath) {
        $lastError = error_get_last();
        if (!is_array($lastError) || !in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }
        error_log('Madokmukto Admin fatal error ref=' . $adminErrorReference
            . ' path=' . $adminRequestPath . ' php=' . PHP_VERSION . ' sapi=' . PHP_SAPI
            . ' type=' . (int) $lastError['type']
            . ' message=' . str_replace(["\r", "\n"], ' ', (string) $lastError['message'])
            . ' file=' . (string) $lastError['file'] . ' line=' . (int) $lastError['line']);
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header('X-Admin-Error-Reference: ' . $adminErrorReference);
            echo 'প্রশাসনিক পৃষ্ঠা লোড করা যায়নি। সার্ভার লগে এই রেফারেন্সটি খুঁজুন: ' . $adminErrorReference;
        }
    });
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Reject attacker-supplied uninitialized session IDs and prevent URL-based
    // session propagation. These directives are available on PHP 7.0.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name('madokmukto_admin');
    $secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    // The options-array signature requires PHP 7.3+. Keep the login page
    // compatible with older shared-hosting PHP runtimes as well.
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secureCookie,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/', '', $secureCookie, true);
    }
    session_start();
}

function admin_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['admin_csrf'];
}

function admin_verify_csrf(): bool
{
    $posted = (string) ($_POST['csrf'] ?? '');
    return $posted !== '' && isset($_SESSION['admin_csrf'])
        && hash_equals((string) $_SESSION['admin_csrf'], $posted);
}

function admin_current_user()
{
    return isset($_SESSION['admin_user']) && is_array($_SESSION['admin_user'])
        ? $_SESSION['admin_user'] : null;
}

function admin_require_login(): array
{
    $user = admin_current_user();
    if (!$user) {
        header('Location: index.php');
        exit;
    }

    // Re-check account status and role on every protected request so a disabled
    // account or changed permission takes effect immediately, not after logout.
    try {
        $stmt = admin_pdo()->prepare(
            'SELECT id, name, email, role, status, password_hash FROM admin_users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => (int) ($user['id'] ?? 0)]);
        $account = $stmt->fetch();
    } catch (Throwable $error) {
        error_log('Madokmukto Admin session validation failed ref=' . MADOKMUKTO_ADMIN_ERROR_REFERENCE
            . ' path=' . (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/admin/'), PHP_URL_PATH) ?: '/admin/')
            . ' php=' . PHP_VERSION . ' type=' . get_class($error)
            . ' message=' . str_replace(["\r", "\n"], ' ', $error->getMessage())
            . ' file=' . $error->getFile() . ' line=' . $error->getLine()
            . ' trace=' . $error->getTraceAsString());
        http_response_code(503);
        exit('প্রশাসনিক সেবা সাময়িকভাবে পাওয়া যাচ্ছে না।');
    }

    if (!$account || $account['status'] !== 'active'
        || empty($user['password_fingerprint'])
        || !hash_equals((string) $user['password_fingerprint'], hash('sha256', (string) $account['password_hash']))) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: index.php');
        exit;
    }

    $freshUser = [
        'id' => (int) $account['id'],
        'name' => (string) $account['name'],
        'email' => (string) $account['email'],
        'role' => (string) $account['role'],
        'password_fingerprint' => hash('sha256', (string) $account['password_hash']),
    ];
    $_SESSION['admin_user'] = $freshUser;
    return $freshUser;
}

function admin_pdo(): PDO
{
    static $pdo = null;
    if (!$pdo instanceof PDO) {
        $pdo = require __DIR__ . '/db.php';
    }
    return $pdo;
}

/**
 * Central permission policy. Grants mirror the existing route-level role
 * allowlists; unknown roles and permissions are denied by default.
 */
function admin_role_can(string $role, string $permission): bool
{
    static $grants = [
        'dashboard.view' => ['super_admin', 'admin', 'editor', 'accounts', 'reviewer'],
        'development.progress.view' => ['super_admin', 'admin'],
        'workflow.view' => ['super_admin', 'admin'],
        'system.health.view' => ['super_admin'],
        'backup.manage' => ['super_admin'],
        'backup.manage' => ['super_admin'],
        'analytics.view' => ['super_admin', 'admin'],
        'notification.manage' => ['super_admin', 'admin'],
        'content.manage' => ['super_admin', 'admin', 'editor'],
        'community.view' => ['super_admin', 'admin', 'editor', 'reviewer'],
        'community.manage' => ['super_admin', 'admin', 'editor'],
        'community.verify' => ['super_admin', 'admin', 'reviewer'],
        'community.import' => ['super_admin'],
        'finance.view' => ['super_admin', 'admin', 'accounts'],
        'finance.account.manage' => ['super_admin', 'admin'],
        'finance.journal.create' => ['super_admin', 'admin', 'accounts'],
        'finance.journal.review' => ['super_admin', 'admin'],
        'finance.trial_balance' => ['super_admin', 'admin', 'accounts'],
        'finance.adjustment.request' => ['super_admin', 'admin', 'accounts'],
        'finance.adjustment.review' => ['super_admin', 'admin'],
        'donation.review' => ['super_admin', 'admin', 'accounts'],
        'donation.channels.manage' => ['super_admin', 'admin'],
        'audit.view' => ['super_admin', 'admin'],
        'contact.manage' => ['super_admin', 'admin'],
        'evidence.view' => ['super_admin', 'admin', 'reviewer'],
        'admin_users.manage' => ['super_admin'],
        'database.manage' => ['super_admin'],
        'website.settings.manage' => ['super_admin', 'admin'],
        'website.seo.manage' => ['super_admin', 'admin'],
        'website.navigation.manage' => ['super_admin', 'admin'],
        'homepage.content.manage' => ['super_admin', 'admin', 'editor'],
        'homepage.content.approve' => ['super_admin', 'admin'],
        'homepage.content.publish' => ['super_admin', 'admin'],
        'founder.sources.manage' => ['super_admin', 'admin'],
        'founder.sources.review' => ['super_admin', 'admin', 'editor', 'reviewer'],
    ];

    return isset($grants[$permission]) && in_array($role, $grants[$permission], true);
}

/** Enforce permissions at the server boundary; hiding navigation is not security. */
function admin_require_permission(array $user, string $permission)
{
    $role = (string) ($user['role'] ?? '');
    if (!admin_role_can($role, $permission)) {
        http_response_code(403);
        exit('এই বিভাগের জন্য আপনার অনুমতি নেই।');
    }
}

/**
 * Canonical, ordered audit payload. Values are read back from MySQL so the
 * hash covers the exact persisted representation, including DB timestamps.
 */
function admin_audit_hash_payload(array $row): string
{
    $payload = [
        'id' => (string) $row['id'],
        'admin_user_id' => $row['admin_user_id'] === null ? null : (string) $row['admin_user_id'],
        'action' => (string) $row['action'],
        'entity_type' => $row['entity_type'] === null ? null : (string) $row['entity_type'],
        'entity_id' => $row['entity_id'] === null ? null : (string) $row['entity_id'],
        'details_json' => $row['details_json'] === null ? null : (string) $row['details_json'],
        'ip_address' => $row['ip_address'] === null ? null : (string) $row['ip_address'],
        'created_at' => (string) $row['created_at'],
    ];
    return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
}

/**
 * Required audit writer. Once migration 019 is installed, every entry is
 * linked to the preceding SHA-256 digest in a serialized InnoDB transaction.
 * Before migration 019, retain required legacy writes so deployment does not
 * lock administrators out while the schema update is pending.
 */
function admin_audit_required(PDO $pdo, int $adminId, string $action, $entity = null, $entityId = null)
{
    $ready = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE()
           AND table_name IN ('audit_log_chain', 'audit_chain_state')"
    )->fetchColumn();

    if ((int) $ready !== 2) {
        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, ip_address)
             VALUES (:admin_id, :action, :entity, :entity_id, :ip)'
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
        return;
    }

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $pdo->exec("INSERT IGNORE INTO audit_chain_state (id, last_audit_log_id, last_hash) VALUES (1, NULL, NULL)");
        $state = $pdo->query('SELECT last_audit_log_id, last_hash FROM audit_chain_state WHERE id = 1 FOR UPDATE')->fetch();
        if (!$state) {
            throw new RuntimeException('Audit chain state is unavailable.');
        }

        $previousHash = $state['last_hash'] !== null
            ? (string) $state['last_hash']
            : str_repeat('0', 64);

        // Backfill historical records exactly once, in primary-key order.
        if ($state['last_audit_log_id'] === null) {
            $legacyRows = $pdo->query(
                'SELECT l.* FROM audit_logs l
                 LEFT JOIN audit_log_chain c ON c.audit_log_id = l.id
                 WHERE c.audit_log_id IS NULL
                 ORDER BY l.id ASC'
            );
            while ($legacyRow = $legacyRows->fetch()) {
                $entryHash = hash('sha256', $previousHash . "\n" . admin_audit_hash_payload($legacyRow));
                $chainInsert = $pdo->prepare(
                    'INSERT INTO audit_log_chain (audit_log_id, previous_hash, entry_hash)
                     VALUES (:id, :previous_hash, :entry_hash)'
                );
                $chainInsert->execute([
                    'id' => (int) $legacyRow['id'],
                    'previous_hash' => $previousHash,
                    'entry_hash' => $entryHash,
                ]);
                $previousHash = $entryHash;
                $stateUpdate = $pdo->prepare(
                    'UPDATE audit_chain_state SET last_audit_log_id = :id, last_hash = :hash WHERE id = 1'
                );
                $stateUpdate->execute(['id' => (int) $legacyRow['id'], 'hash' => $previousHash]);
            }
        }

        $insert = $pdo->prepare(
            'INSERT INTO audit_logs (admin_user_id, action, entity_type, entity_id, ip_address)
             VALUES (:admin_id, :action, :entity, :entity_id, :ip)'
        );
        $insert->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
        $newId = (int) $pdo->lastInsertId();
        $read = $pdo->prepare('SELECT * FROM audit_logs WHERE id = :id LIMIT 1');
        $read->execute(['id' => $newId]);
        $newRow = $read->fetch();
        if (!$newRow) {
            throw new RuntimeException('New audit record could not be re-read.');
        }

        $entryHash = hash('sha256', $previousHash . "\n" . admin_audit_hash_payload($newRow));
        $chainInsert = $pdo->prepare(
            'INSERT INTO audit_log_chain (audit_log_id, previous_hash, entry_hash)
             VALUES (:id, :previous_hash, :entry_hash)'
        );
        $chainInsert->execute([
            'id' => $newId,
            'previous_hash' => $previousHash,
            'entry_hash' => $entryHash,
        ]);
        $stateUpdate = $pdo->prepare(
            'UPDATE audit_chain_state SET last_audit_log_id = :id, last_hash = :hash WHERE id = 1'
        );
        $stateUpdate->execute(['id' => $newId, 'hash' => $entryHash]);

        if ($ownsTransaction) {
            $pdo->commit();
        }
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}


/** Stable, privacy-preserving rate-limit buckets for source IP and account. */
function admin_login_buckets(string $email): array
{
    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    return [
        hash('sha256', 'ip|' . $ip),
        hash('sha256', 'account|' . strtolower(trim($email))),
    ];
}

function admin_login_is_limited(PDO $pdo, array $buckets): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM admin_login_limits
         WHERE bucket_hash = :bucket AND locked_until IS NOT NULL AND locked_until > NOW()
         LIMIT 1'
    );
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
        if ($stmt->fetchColumn()) {
            return true;
        }
    }
    return false;
}

function admin_login_record_failure(PDO $pdo, array $buckets)
{
    $stmt = $pdo->prepare(
        'INSERT INTO admin_login_limits (bucket_hash, failed_attempts, window_started_at, locked_until)
         VALUES (:bucket, 1, NOW(), NULL)
         ON DUPLICATE KEY UPDATE
           locked_until = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NULL,
                             IF(failed_attempts >= 4, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until)),
           failed_attempts = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), 1,
                                 LEAST(failed_attempts + 1, 255)),
           window_started_at = IF(window_started_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE), NOW(), window_started_at)'
    );
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
    }
}

function admin_login_clear_limits(PDO $pdo, array $buckets)
{
    $stmt = $pdo->prepare('DELETE FROM admin_login_limits WHERE bucket_hash = :bucket');
    foreach ($buckets as $bucket) {
        $stmt->execute(['bucket' => $bucket]);
    }
}
