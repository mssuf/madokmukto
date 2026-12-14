<?php
declare(strict_types=1);

/**
 * Isolated authenticated Finance HTTP runtime acceptance.
 * Uses only a disposable CI MySQL database and synthetic Admin accounts.
 * Never targets or mutates the production database.
 */
$root = dirname(__DIR__);
$host = getenv('FINANCE_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('FINANCE_TEST_DB_PORT') ?: '3306';
$name = getenv('FINANCE_TEST_DB_NAME') ?: 'finance_http_test';
$dbUser = getenv('FINANCE_TEST_DB_USER') ?: 'root';
$dbPassword = getenv('FINANCE_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
    $dbUser,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
if (!is_dir($configDir)) mkdir($configDir, 0755, true);
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Finance HTTP CI',
    'base_url' => 'http://127.0.0.1:18766',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $dbUser, 'password' => $dbPassword, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-finance-http-' . getmypid() . '.log';
try {
    $pdo->exec("CREATE TABLE admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(32) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
        details_json JSON NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), CONSTRAINT fk_finance_audit_admin FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE donations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, receipt_no VARCHAR(50) NOT NULL,
        donor_name VARCHAR(180) NULL, amount DECIMAL(12,2) NOT NULL, currency CHAR(3) NOT NULL DEFAULT 'BDT',
        purpose VARCHAR(255) NULL, payment_method VARCHAR(60) NULL, payment_reference VARCHAR(120) NULL,
        received_at DATETIME NOT NULL, recorded_by BIGINT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_finance_receipt(receipt_no),
        CONSTRAINT fk_finance_donation_admin FOREIGN KEY(recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE finance_transactions (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, transaction_type ENUM('income','expense') NOT NULL,
        category VARCHAR(120) NOT NULL, amount DECIMAL(12,2) NOT NULL, description TEXT NULL,
        transaction_date DATE NOT NULL, reference_no VARCHAR(100) NULL, recorded_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id),
        CONSTRAINT fk_finance_transaction_admin FOREIGN KEY(recorded_by) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE site_settings (setting_key VARCHAR(120) NOT NULL, setting_value TEXT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(setting_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    foreach (['004_finance_adjustment_requests.sql', '005_semi_auto_donations.sql', '019_audit_log_hash_chain.sql', '020_double_entry_accounting.sql'] as $migrationFile) {
        $sql = file_get_contents($root . '/database/migrations/' . $migrationFile);
        if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Missing Finance migration: ' . $migrationFile);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $statement) $pdo->exec($statement);
        foreach (array_filter(array_map('trim', explode(';', (string) $sql))) as $statement) $pdo->exec($statement);
    }

    $password = 'CI-Finance-' . bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Finance Maker', 'finance-maker@example.invalid', $hash, 'admin', 'active']);
    $makerId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Finance Reviewer', 'finance-reviewer@example.invalid', $hash, 'admin', 'active']);
    $reviewerId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Finance Accounts', 'finance-accounts@example.invalid', $hash, 'accounts', 'active']);
    $accountsId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Finance Restricted', 'finance-restricted@example.invalid', $hash, 'editor', 'active']);
    $restrictedId = (int) $pdo->lastInsertId();

    // Multiple local PHP workers allow genuine overlapping review requests in this isolated CI server.
    putenv('PHP_CLI_SERVER_WORKERS=4');
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18766', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Finance HTTP server.');

    $request = static function (string $path, array $cookies = [], array $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = ['method' => $post === null ? 'GET' : 'POST', 'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 8, 'header' => implode("\r\n", $headers)];
        if ($post !== null) {
            $body = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '') . "Content-Type: application/x-www-form-urlencoded\r\nContent-Length: " . strlen($body);
            $options['content'] = $body;
        }
        $context = stream_context_create(['http' => $options]);
        $body = @file_get_contents('http://127.0.0.1:18766/' . ltrim($path, '/'), false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $nextCookies = $cookies;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                if ($match[2] === '') unset($nextCookies[$match[1]]);
                else $nextCookies[$match[1]] = $match[2];
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Finance CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $password): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login GET failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], ['csrf' => $csrf($page['body']), 'email' => $email, 'password' => $password]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Finance Admin login failed: HTTP ' . $result['status']);
        }
        if (empty($result['cookies']['madokmukto_admin'])) throw new RuntimeException('Authenticated Admin session cookie was not issued.');
        return $result['cookies'];
    };

    $startParallelPost = static function (array $cookies, array $post, string $path = '/admin/donation-payments.php'): array {
        $pairs = [];
        foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
        if (!preg_match('#^/admin/[a-z0-9-]+\.php$#', $path)) throw new InvalidArgumentException('Unsafe isolated Finance test path.');
        $command = [
            'curl', '--silent', '--show-error', '--max-time', '20',
            '--write-out', "\\n__HTTP_STATUS__:%{http_code}",
            '-H', 'Cookie: ' . implode('; ', $pairs),
            '--data', http_build_query($post),
            'http://127.0.0.1:18766' . $path,
        ];
        $pipes = [];
        $process = proc_open($command, [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Could not start parallel Finance review request.');
        fclose($pipes[0]);
        return ['process' => $process, 'pipes' => $pipes];
    };
    $finishParallelPost = static function (array $task): array {
        $output = stream_get_contents($task['pipes'][1]);
        $errorOutput = stream_get_contents($task['pipes'][2]);
        fclose($task['pipes'][1]);
        fclose($task['pipes'][2]);
        $exitCode = proc_close($task['process']);
        if ($exitCode !== 0) throw new RuntimeException('Parallel Finance review client failed: ' . trim((string)$errorOutput));
        if (!preg_match('/\\n__HTTP_STATUS__:(\\d+)$/', (string)$output, $match)) {
            throw new RuntimeException('Parallel Finance review response did not include an HTTP status.');
        }
        return ['status' => (int)$match[1], 'body' => substr((string)$output, 0, (int)strpos((string)$output, "\n__HTTP_STATUS__"))];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $probe = @file_get_contents('http://127.0.0.1:18766/admin/index.php');
        if (is_string($probe)) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Finance HTTP server did not become ready.');

    $makerCookies = $login('finance-maker@example.invalid');
    $reviewerCookies = $login('finance-reviewer@example.invalid');
    $accountsCookies = $login('finance-accounts@example.invalid');
    $restrictedCookies = $login('finance-restricted@example.invalid');

    // Permission boundaries: Editor is denied; Accounts can create/request but cannot review.
    if ($request('/admin/donation-payments.php', $restrictedCookies)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed donation review.');
    if ($request('/admin/finance-adjustments.php', $restrictedCookies)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Finance adjustments.');
    if ($request('/admin/vouchers.php', $restrictedCookies)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed vouchers.');
    if ($request('/admin/donation-payments.php')['status'] !== 302) throw new RuntimeException('Unauthenticated donation review was not redirected.');
    if ($request('/admin/finance.php', $accountsCookies)['status'] !== 200) throw new RuntimeException('Accounts role could not read Finance register.');
    if ($request('/admin/vouchers.php', $accountsCookies)['status'] !== 200) throw new RuntimeException('Accounts role could not create vouchers.');

    if ($request('/admin/finance.php', $restrictedCookies)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Finance register.');
    if ($request('/admin/receipt.php?no=CI-RECEIPT-ROLE-001', $restrictedCookies)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed private donation receipt.');
    if ($request('/admin/receipt.php?no=CI-RECEIPT-ROLE-001')['status'] !== 302) throw new RuntimeException('Unauthenticated receipt request was not redirected.');

    // Receipt access follows the existing finance.view capability; donor details stay behind that gate.
    $pdo->prepare('INSERT INTO donations(receipt_no,donor_name,amount,currency,purpose,payment_method,received_at,recorded_by) VALUES(?,?,?,?,?,?,NOW(),?)')
        ->execute(['CI-RECEIPT-ROLE-001', 'CI Private Donor Record', 42.00, 'BDT', 'CI receipt scope', 'Cash', $accountsId]);
    $receiptAllowed = $request('/admin/receipt.php?no=CI-RECEIPT-ROLE-001', $accountsCookies);
    if ($receiptAllowed['status'] !== 200 || strpos($receiptAllowed['body'], 'CI Private Donor Record') === false) {
        throw new RuntimeException('Accounts role could not view a receipt under finance.view.');
    }
    $receiptDenied = $request('/admin/receipt.php?no=CI-RECEIPT-ROLE-001', $restrictedCookies);
    if ($receiptDenied['status'] !== 403 || strpos($receiptDenied['body'], 'CI Private Donor Record') !== false) {
        throw new RuntimeException('Receipt donor details escaped the finance.view permission boundary.');
    }

    // Payment review: one approval creates exactly one donation + one legacy income row.
    $submission = $pdo->prepare("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status) VALUES('Synthetic Donor','0000000000',125.50,'CI test donation','bkash','personal','CI-TX-APPROVE-001','pending')");
    $submission->execute();
    $submissionId = (int) $pdo->lastInsertId();
    $page = $request('/admin/donation-payments.php', $accountsCookies);
    $approvalToken = $csrf($page['body']);
    $approved = $request('/admin/donation-payments.php', $accountsCookies, [
        'csrf' => $approvalToken, 'action' => 'review', 'submission_id' => (string) $submissionId,
        'decision' => 'approve', 'admin_note' => 'CI synthetic verification',
    ]);
    if ($approved['status'] !== 200 || strpos($approved['body'], 'পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে') === false) { $diagnosticHtml = preg_replace('#<style\\b[^>]*>.*?</style>#is', '', $approved['body']); throw new RuntimeException('Donation approval POST failed: HTTP ' . $approved['status'] . '; response=' . substr(trim(strip_tags((string) $diagnosticHtml)), -1200)); }
    $approvedState = $pdo->query('SELECT status,donation_id FROM donation_payment_submissions WHERE id=' . $submissionId)->fetch();
    if (!$approvedState || $approvedState['status'] !== 'approved' || (int) $approvedState['donation_id'] < 1) throw new RuntimeException('Donation approval state/provenance did not persist.');
    $donationCount = (int) $pdo->query('SELECT COUNT(*) FROM donations WHERE payment_reference="CI-TX-APPROVE-001"')->fetchColumn();
    $incomeCount = (int) $pdo->query('SELECT COUNT(*) FROM finance_transactions WHERE reference_no=(SELECT receipt_no FROM donations WHERE id=' . (int) $approvedState['donation_id'] . ') AND transaction_type="income"')->fetchColumn();
    if ($donationCount !== 1 || $incomeCount !== 1) throw new RuntimeException('Donation approval did not create exactly one donation and one income entry.');
    $duplicateApproval = $request('/admin/donation-payments.php', $accountsCookies, [
        'csrf' => $approvalToken, 'action' => 'review', 'submission_id' => (string) $submissionId,
        'decision' => 'approve', 'admin_note' => 'Duplicate CI attempt',
    ]);
    if ($duplicateApproval['status'] !== 200 || strpos($duplicateApproval['body'], 'এই আবেদনটি আর অপেক্ষমাণ নেই') === false || (int) $pdo->query('SELECT COUNT(*) FROM donations WHERE payment_reference="CI-TX-APPROVE-001"')->fetchColumn() !== 1) {
        throw new RuntimeException('Repeated payment approval created a duplicate donation or was not rejected.');
    }

    // Two distinct authenticated sessions approve the same pending submission concurrently.
    $pdo->exec("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status) VALUES('Concurrent Synthetic Donor','0000000000',90.00,'CI concurrent approval','nagad','personal','CI-TX-CONCURRENT-001','pending')");
    $concurrentSubmissionId = (int) $pdo->lastInsertId();
    $secondAccountsCookies = $login('finance-accounts@example.invalid');
    $concurrentPageA = $request('/admin/donation-payments.php', $accountsCookies);
    $concurrentPageB = $request('/admin/donation-payments.php', $secondAccountsCookies);
    $concurrentTokenA = $csrf($concurrentPageA['body']);
    $concurrentTokenB = $csrf($concurrentPageB['body']);
    $concurrentPost = static function (string $token, int $id): array {
        return [
            'csrf' => $token, 'action' => 'review', 'submission_id' => (string)$id,
            'decision' => 'approve', 'admin_note' => 'CI concurrent duplicate approval',
        ];
    };
    $parallelA = $startParallelPost($accountsCookies, $concurrentPost($concurrentTokenA, $concurrentSubmissionId));
    $parallelB = $startParallelPost($secondAccountsCookies, $concurrentPost($concurrentTokenB, $concurrentSubmissionId));
    $parallelResultA = $finishParallelPost($parallelA);
    $parallelResultB = $finishParallelPost($parallelB);
    if ($parallelResultA['status'] !== 200 || $parallelResultB['status'] !== 200) {
        throw new RuntimeException('Concurrent approval requests did not both return controlled HTTP responses.');
    }
    $concurrentSuccesses = (int)(strpos($parallelResultA['body'], 'পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে') !== false)
        + (int)(strpos($parallelResultB['body'], 'পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে') !== false);
    $concurrentRejections = (int)(strpos($parallelResultA['body'], 'এই আবেদনটি আর অপেক্ষমাণ নেই') !== false)
        + (int)(strpos($parallelResultB['body'], 'এই আবেদনটি আর অপেক্ষমাণ নেই') !== false);
    if ($concurrentSuccesses !== 1 || $concurrentRejections !== 1) {
        throw new RuntimeException(
            'Concurrent approval outcome mismatch: success=' . $concurrentSuccesses
            . ', rejected=' . $concurrentRejections
            . ', A HTTP ' . $parallelResultA['status'] . ' [' . substr(trim(strip_tags($parallelResultA['body'])), -900) . ']'
            . ', B HTTP ' . $parallelResultB['status'] . ' [' . substr(trim(strip_tags($parallelResultB['body'])), -900) . ']'
        );
    }
    $concurrentState = $pdo->query('SELECT status,donation_id FROM donation_payment_submissions WHERE id=' . $concurrentSubmissionId)->fetch();
    if (!$concurrentState || $concurrentState['status'] !== 'approved' || (int)$concurrentState['donation_id'] < 1) {
        throw new RuntimeException('Concurrent approval did not persist a single approved state.');
    }
    $concurrentDonationCount = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE payment_reference='CI-TX-CONCURRENT-001'")->fetchColumn();
    $concurrentIncomeCount = (int)$pdo->query('SELECT COUNT(*) FROM finance_transactions WHERE reference_no=(SELECT receipt_no FROM donations WHERE id=' . (int)$concurrentState['donation_id'] . ') AND transaction_type="income"')->fetchColumn();
    $concurrentAuditCount = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='donation_submission_approve' AND entity_type='donation_payment_submission' AND entity_id=" . $concurrentSubmissionId)->fetchColumn();
    if ($concurrentDonationCount !== 1 || $concurrentIncomeCount !== 1 || $concurrentAuditCount !== 1) {
        throw new RuntimeException('Concurrent approval duplicated a donation, income row or approval audit event.');
    }


    // Fault injection: required audit failure must roll back approval, donation and income ledger.
    $pdo->exec("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status) VALUES('Audit Failure Donor','0000000000',65.00,'CI audit rollback','bkash','personal','CI-TX-AUDIT-ROLLBACK-001','pending')");
    $auditFailureId = (int)$pdo->lastInsertId();
    $pdo->exec("CREATE TRIGGER finance_ci_fail_payment_audit BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.action='donation_submission_approve' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='CI forced payment audit failure'; END IF; END");
    try {
        $auditFailurePage = $request('/admin/donation-payments.php', $accountsCookies);
        $auditFailurePost = $request('/admin/donation-payments.php', $accountsCookies, [
            'csrf' => $csrf($auditFailurePage['body']), 'action' => 'review',
            'submission_id' => (string)$auditFailureId, 'decision' => 'approve',
            'admin_note' => 'CI forced audit rollback',
        ]);
        if ($auditFailurePost['status'] !== 200
            || strpos($auditFailurePost['body'], 'পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে') !== false) {
            throw new RuntimeException('Audit failure injection did not stop payment approval.');
        }
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS finance_ci_fail_payment_audit');
    }
    $auditFailureState = $pdo->query('SELECT status,donation_id FROM donation_payment_submissions WHERE id=' . $auditFailureId)->fetch();
    $auditFailureDonations = (int)$pdo->query("SELECT COUNT(*) FROM donations WHERE payment_reference='CI-TX-AUDIT-ROLLBACK-001'")->fetchColumn();
    $auditFailureIncome = (int)$pdo->query("SELECT COUNT(*) FROM finance_transactions WHERE description LIKE 'দাতা: Audit Failure Donor%'")->fetchColumn();
    $auditFailureEvents = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='donation_submission_approve' AND entity_id=" . $auditFailureId)->fetchColumn();
    if (!$auditFailureState || $auditFailureState['status'] !== 'pending' || (int)($auditFailureState['donation_id'] ?? 0) !== 0
        || $auditFailureDonations !== 0 || $auditFailureIncome !== 0 || $auditFailureEvents !== 0) {
        throw new RuntimeException('Audit failure did not atomically roll back the pending payment, donation and income ledger.');
    }

    // Journal maker-checker and audit-failure rollback acceptance.
    $cashAccount = (int)$pdo->query("SELECT id FROM chart_of_accounts WHERE account_code='1100' AND is_active=1 AND is_group=0")->fetchColumn();
    $incomeAccount = (int)$pdo->query("SELECT id FROM chart_of_accounts WHERE account_code='4100' AND is_active=1 AND is_group=0")->fetchColumn();
    if ($cashAccount < 1 || $incomeAccount < 1) throw new RuntimeException('Seeded posting accounts are unavailable for journal acceptance.');
    $pdo->prepare("INSERT INTO journal_entries(voucher_no,voucher_type,entry_date,description,status,created_by) VALUES('CI-JRN-SELF-REVIEW','journal',CURDATE(),'CI maker-checker self-review test','pending',?)")->execute([$makerId]);
    $selfReviewEntryId=(int)$pdo->lastInsertId();
    $journalLine=$pdo->prepare('INSERT INTO journal_lines(journal_entry_id,account_id,line_description,debit_amount,credit_amount,line_no) VALUES(?,?,?,?,?,?)');
    $journalLine->execute([$selfReviewEntryId,$cashAccount,'CI debit',50.00,0.00,1]);
    $journalLine->execute([$selfReviewEntryId,$incomeAccount,'CI credit',0.00,50.00,2]);
    $selfReviewPage=$request('/admin/vouchers.php',$makerCookies);
    $selfReview=$request('/admin/vouchers.php',$makerCookies,[
        'csrf'=>$csrf($selfReviewPage['body']),'action'=>'approve','entry_id'=>(string)$selfReviewEntryId,
        'review_note'=>'CI self-review must be denied',
    ]);
    if ($selfReview['status']!==200 || strpos($selfReview['body'],'নিজের তৈরি ভাউচার নিজে অনুমোদন করা যাবে না')===false
        || $pdo->query('SELECT status FROM journal_entries WHERE id='.$selfReviewEntryId)->fetchColumn()!=='pending') {
        throw new RuntimeException('Journal maker was able to approve their own voucher or state changed unexpectedly.');
    }

    $pdo->prepare("INSERT INTO journal_entries(voucher_no,voucher_type,entry_date,description,status,created_by) VALUES('CI-JRN-AUDIT-ROLLBACK','journal',CURDATE(),'CI journal audit rollback test','pending',?)")->execute([$makerId]);
    $journalRollbackId=(int)$pdo->lastInsertId();
    $journalLine->execute([$journalRollbackId,$cashAccount,'CI rollback debit',75.00,0.00,1]);
    $journalLine->execute([$journalRollbackId,$incomeAccount,'CI rollback credit',0.00,75.00,2]);
    $pdo->exec("CREATE TRIGGER finance_ci_fail_journal_audit BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.action='journal_voucher_posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='CI forced journal audit failure'; END IF; END");
    try {
        $journalReviewPage=$request('/admin/vouchers.php',$reviewerCookies);
        $journalReview=$request('/admin/vouchers.php',$reviewerCookies,[
            'csrf'=>$csrf($journalReviewPage['body']),'action'=>'approve','entry_id'=>(string)$journalRollbackId,
            'review_note'=>'CI forced journal audit rollback',
        ]);
        if ($journalReview['status']!==200 || strpos($journalReview['body'],'ভাউচার অনুমোদিত ও পোস্ট হয়েছে')!==false) {
            throw new RuntimeException('Journal audit failure injection did not stop posting.');
        }
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS finance_ci_fail_journal_audit');
    }
    $journalRollbackState=$pdo->query('SELECT status,reviewed_by,posted_at FROM journal_entries WHERE id='.$journalRollbackId)->fetch();
    $journalRollbackAudit=(int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='journal_voucher_posted' AND entity_id=".$journalRollbackId)->fetchColumn();
    if (!$journalRollbackState || $journalRollbackState['status']!=='pending'
        || $journalRollbackState['reviewed_by']!==null || $journalRollbackState['posted_at']!==null
        || $journalRollbackAudit!==0
        || (int)$pdo->query('SELECT COUNT(*) FROM journal_lines WHERE journal_entry_id='.$journalRollbackId)->fetchColumn()!==2) {
        throw new RuntimeException('Journal audit failure did not preserve the pending voucher and its immutable draft lines atomically.');
    }

    // A rejected submission must not enter either donation or income ledger.
    $pdo->exec("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status) VALUES('Synthetic Reject','0000000000',80.00,'CI rejected donation','nagad','agent','CI-TX-REJECT-001','pending')");
    $rejectedId = (int) $pdo->lastInsertId();
    $page = $request('/admin/donation-payments.php', $reviewerCookies);
    $rejected = $request('/admin/donation-payments.php', $reviewerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'review', 'submission_id' => (string) $rejectedId,
        'decision' => 'reject', 'admin_note' => 'CI synthetic rejection',
    ]);
    if ($rejected['status'] !== 200 || strpos($rejected['body'], 'জমাটি বাতিল করা হয়েছে') === false || $pdo->query('SELECT status FROM donation_payment_submissions WHERE id=' . $rejectedId)->fetchColumn() !== 'rejected') {
        throw new RuntimeException('Donation rejection workflow did not persist.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM donations WHERE payment_reference="CI-TX-REJECT-001"')->fetchColumn() !== 0) {
        throw new RuntimeException('Rejected payment unexpectedly created a donation.');
    }

    // Database-enforced provider/transaction ID deduplication.
    $duplicateBlocked = false;
    try {
        $pdo->exec("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,provider,account_type,transaction_id) VALUES('Duplicate','0000000000',10.00,'bkash','personal','CI-TX-APPROVE-001')");
    } catch (PDOException $error) {
        $duplicateBlocked = (string) $error->getCode() === '23000';
    }
    if (!$duplicateBlocked) throw new RuntimeException('Provider transaction ID uniqueness was not enforced by MySQL.');

    // Adjustment workflow: request by Accounts, approve by a different Admin, preserve source.
    $pdo->exec("INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES('expense','CI original expense',200.00,'Original synthetic record',CURDATE(),'CI-ADJ-001'," . $accountsId . ")");
    $sourceId = (int) $pdo->lastInsertId();
    $page = $request('/admin/finance-adjustments.php', $accountsCookies);
    $adjustment = $request('/admin/finance-adjustments.php', $accountsCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'request', 'transaction_id' => (string) $sourceId,
        'proposed_type' => 'expense', 'proposed_category' => 'CI corrected expense',
        'proposed_amount' => '175.25', 'proposed_date' => date('Y-m-d'),
        'proposed_description' => 'Synthetic corrected expense', 'reason' => 'CI integration correction test',
    ]);
    if ($adjustment['status'] !== 302) throw new RuntimeException('Finance adjustment request failed: HTTP ' . $adjustment['status']);
    $adjustmentId = (int) $pdo->query('SELECT id FROM finance_adjustment_requests WHERE transaction_id=' . $sourceId . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
    if ($adjustmentId < 1) throw new RuntimeException('Finance adjustment request did not persist.');
    $page = $request('/admin/finance-adjustments.php', $reviewerCookies);
    $adjusted = $request('/admin/finance-adjustments.php', $reviewerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'approve', 'request_id' => (string) $adjustmentId,
        'review_note' => 'CI synthetic approval',
    ]);
    if ($adjusted['status'] !== 302) throw new RuntimeException('Finance adjustment approval failed: HTTP ' . $adjusted['status']);
    $adjustmentRow = $pdo->query('SELECT status,reviewed_by,reversal_transaction_id,replacement_transaction_id FROM finance_adjustment_requests WHERE id=' . $adjustmentId)->fetch();
    if (!$adjustmentRow || $adjustmentRow['status'] !== 'approved' || (int) $adjustmentRow['reviewed_by'] !== $reviewerId) throw new RuntimeException('Finance adjustment reviewer/status did not persist.');
    if ($pdo->query('SELECT amount FROM finance_transactions WHERE id=' . $sourceId)->fetchColumn() !== '200.00') throw new RuntimeException('Finance adjustment modified the original source record.');
    if ((int) $adjustmentRow['reversal_transaction_id'] < 1 || (int) $adjustmentRow['replacement_transaction_id'] < 1) throw new RuntimeException('Finance adjustment reversal/replacement provenance is missing.');
    if ($pdo->query('SELECT amount FROM finance_transactions WHERE id=' . (int) $adjustmentRow['replacement_transaction_id'])->fetchColumn() !== '175.25') throw new RuntimeException('Finance adjustment replacement amount is incorrect.');

    // Adjustment maker-checker also rejects a requester's own review.
    $pdo->exec("INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES('income','CI self-review source',45.00,'Synthetic self-review record',CURDATE(),'CI-ADJ-SELF-001'," . $makerId . ")");
    $selfSourceId = (int) $pdo->lastInsertId();
    $selfPage = $request('/admin/finance-adjustments.php', $makerCookies);
    $selfRequest = $request('/admin/finance-adjustments.php', $makerCookies, [
        'csrf' => $csrf($selfPage['body']), 'action' => 'request', 'transaction_id' => (string) $selfSourceId,
        'proposed_type' => 'income', 'proposed_category' => 'CI self-review replacement',
        'proposed_amount' => '45.00', 'proposed_date' => date('Y-m-d'),
        'proposed_description' => 'Synthetic self-review replacement', 'reason' => 'CI maker-checker denial test',
    ]);
    if ($selfRequest['status'] !== 302) throw new RuntimeException('Self-review adjustment request could not be created.');
    $selfAdjustmentId = (int) $pdo->query('SELECT id FROM finance_adjustment_requests WHERE transaction_id=' . $selfSourceId . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
    $selfPage = $request('/admin/finance-adjustments.php', $makerCookies);
    $selfDecision = $request('/admin/finance-adjustments.php', $makerCookies, [
        'csrf' => $csrf($selfPage['body']), 'action' => 'approve', 'request_id' => (string) $selfAdjustmentId,
        'review_note' => 'Must be denied',
    ]);
    if ($selfDecision['status'] !== 200 || $pdo->query('SELECT status FROM finance_adjustment_requests WHERE id=' . $selfAdjustmentId)->fetchColumn() !== 'pending') {
        throw new RuntimeException('Finance adjustment requester was able to approve their own request.');
    }

    // Voucher maker-checker: balanced voucher remains pending until a different Admin posts it.
    $cashAccount = (int) $pdo->query("SELECT id FROM chart_of_accounts WHERE account_code='1100' AND is_active=1 AND is_group=0")->fetchColumn();
    $incomeAccount = (int) $pdo->query("SELECT id FROM chart_of_accounts WHERE account_code='4100' AND is_active=1 AND is_group=0")->fetchColumn();
    if ($cashAccount < 1 || $incomeAccount < 1) throw new RuntimeException('Seeded chart-of-accounts ledger accounts are unavailable.');
    $page = $request('/admin/vouchers.php', $makerCookies);
    $voucher = $request('/admin/vouchers.php', $makerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'voucher_type' => 'journal',
        'entry_date' => date('Y-m-d'), 'description' => 'CI synthetic balanced voucher',
        'reference_no' => 'CI-VOUCHER-001',
        'account_id' => [(string) $cashAccount, (string) $incomeAccount],
        'line_description' => ['CI debit', 'CI credit'],
        'debit' => ['125.50', ''], 'credit' => ['', '125.50'],
    ]);
    if ($voucher['status'] !== 200 || strpos($voucher['body'], 'অনুমোদনের জন্য জমা হয়েছে') === false) throw new RuntimeException('Balanced voucher submission failed: HTTP ' . $voucher['status']);
    $entryId = (int) $pdo->query("SELECT id FROM journal_entries WHERE reference_no='CI-VOUCHER-001' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($entryId < 1 || $pdo->query('SELECT status FROM journal_entries WHERE id=' . $entryId)->fetchColumn() !== 'pending') throw new RuntimeException('New voucher did not remain pending.');
    $page = $request('/admin/vouchers.php', $makerCookies);
    $selfApproval = $request('/admin/vouchers.php', $makerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'approve', 'entry_id' => (string) $entryId,
    ]);
    if ($selfApproval['status'] !== 200 || $pdo->query('SELECT status FROM journal_entries WHERE id=' . $entryId)->fetchColumn() !== 'pending') throw new RuntimeException('Voucher maker was able to approve their own voucher.');
    $accountsPage = $request('/admin/vouchers.php', $accountsCookies);
    $accountsReviewDenied = $request('/admin/vouchers.php', $accountsCookies, [
        'csrf' => $csrf($accountsPage['body']), 'action' => 'approve', 'entry_id' => (string) $entryId,
    ]);
    if ($accountsReviewDenied['status'] !== 200 || $pdo->query('SELECT status FROM journal_entries WHERE id=' . $entryId)->fetchColumn() !== 'pending') throw new RuntimeException('Accounts role unexpectedly reviewed a voucher.');
    $page = $request('/admin/vouchers.php', $reviewerCookies);
    $posted = $request('/admin/vouchers.php', $reviewerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'approve', 'entry_id' => (string) $entryId,
        'review_note' => 'CI independent review',
    ]);
    if ($posted['status'] !== 200 || strpos($posted['body'], 'ভাউচার অনুমোদিত ও পোস্ট হয়েছে') === false || $pdo->query('SELECT status FROM journal_entries WHERE id=' . $entryId)->fetchColumn() !== 'posted') throw new RuntimeException('Independent voucher approval did not post.');
    $trialBalance = $request('/admin/trial-balance.php', $reviewerCookies);
    if ($trialBalance['status'] !== 200 || strpos($trialBalance['body'], 'Trial Balance') === false) throw new RuntimeException('Authorized Trial Balance runtime read failed.');
    $totals = $pdo->query("SELECT COALESCE(SUM(debit_amount),0) debit_total,COALESCE(SUM(credit_amount),0) credit_total FROM journal_lines l JOIN journal_entries j ON j.id=l.journal_entry_id WHERE j.status='posted'")->fetch();
    if (number_format((float) $totals['debit_total'], 2, '.', '') !== number_format((float) $totals['credit_total'], 2, '.', '')) throw new RuntimeException('Posted Trial Balance is not balanced.');

    // Two overlapping reviewers must not post the same journal voucher twice.
    $page = $request('/admin/vouchers.php', $makerCookies);
    $concurrentVoucher = $request('/admin/vouchers.php', $makerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'voucher_type' => 'journal',
        'entry_date' => date('Y-m-d'), 'description' => 'CI synthetic concurrent journal approval',
        'reference_no' => 'CI-VOUCHER-CONCURRENT-001',
        'account_id' => [(string) $cashAccount, (string) $incomeAccount],
        'line_description' => ['CI concurrent debit', 'CI concurrent credit'],
        'debit' => ['77.75', ''], 'credit' => ['', '77.75'],
    ]);
    if ($concurrentVoucher['status'] !== 200 || strpos($concurrentVoucher['body'], 'অনুমোদনের জন্য জমা হয়েছে') === false) {
        throw new RuntimeException('Could not create pending voucher for concurrent posting test.');
    }
    $concurrentEntryId = (int) $pdo->query("SELECT id FROM journal_entries WHERE reference_no='CI-VOUCHER-CONCURRENT-001' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($concurrentEntryId < 1) throw new RuntimeException('Concurrent journal voucher was not persisted.');
    $reviewerSessionB = $login('finance-reviewer@example.invalid');
    $reviewPageA = $request('/admin/vouchers.php', $reviewerCookies);
    $reviewPageB = $request('/admin/vouchers.php', $reviewerSessionB);
    $reviewPost = static function (string $token, int $id): array {
        return ['csrf' => $token, 'action' => 'approve', 'entry_id' => (string)$id, 'review_note' => 'CI concurrent journal review'];
    };
    $journalParallelA = $startParallelPost($reviewerCookies, $reviewPost($csrf($reviewPageA['body']), $concurrentEntryId), '/admin/vouchers.php');
    $journalParallelB = $startParallelPost($reviewerSessionB, $reviewPost($csrf($reviewPageB['body']), $concurrentEntryId), '/admin/vouchers.php');
    $journalResultA = $finishParallelPost($journalParallelA);
    $journalResultB = $finishParallelPost($journalParallelB);
    if ($journalResultA['status'] !== 200 || $journalResultB['status'] !== 200) {
        throw new RuntimeException('Concurrent journal review requests did not return controlled HTTP responses.');
    }
    $journalSuccesses = (int)(strpos($journalResultA['body'], 'ভাউচার অনুমোদিত ও পোস্ট হয়েছে') !== false)
        + (int)(strpos($journalResultB['body'], 'ভাউচার অনুমোদিত ও পোস্ট হয়েছে') !== false);
    $journalRejections = (int)(strpos($journalResultA['body'], 'এই ভাউচারটি আর পর্যালোচনার জন্য অপেক্ষমাণ নয়') !== false)
        + (int)(strpos($journalResultB['body'], 'এই ভাউচারটি আর পর্যালোচনার জন্য অপেক্ষমাণ নয়') !== false);
    if ($journalSuccesses !== 1 || $journalRejections !== 1) {
        throw new RuntimeException(
            'Concurrent journal posting outcome mismatch: success=' . $journalSuccesses
            . ', rejected=' . $journalRejections
            . ', A=[' . substr(trim(strip_tags($journalResultA['body'])), -700) . ']'
            . ', B=[' . substr(trim(strip_tags($journalResultB['body'])), -700) . ']'
        );
    }
    $journalConcurrentState = $pdo->query('SELECT status,reviewed_by FROM journal_entries WHERE id=' . $concurrentEntryId)->fetch();
    $journalPostedLines = (int)$pdo->query("SELECT COUNT(*) FROM journal_lines WHERE journal_entry_id=" . $concurrentEntryId)->fetchColumn();
    $journalAuditCount = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='journal_voucher_posted' AND entity_type='journal_entry' AND entity_id=" . $concurrentEntryId)->fetchColumn();
    if (!$journalConcurrentState || $journalConcurrentState['status'] !== 'posted'
        || (int)$journalConcurrentState['reviewed_by'] !== $reviewerId
        || $journalPostedLines !== 2 || $journalAuditCount !== 1) {
        throw new RuntimeException('Concurrent journal approval created duplicate posting state, lines or audit events.');
    }

    // Read-only reconciliation: matched, missing, duplicate, mismatched and orphaned legacy rows.
    $pdo->exec("INSERT INTO donations(receipt_no,donor_name,amount,currency,received_at,recorded_by) VALUES
        ('MMF-DON-CI-MISSING-001','Synthetic Missing',21.00,'BDT',NOW()," . $accountsId . "),
        ('MMF-DON-CI-DUPLICATE-001','Synthetic Duplicate',22.00,'BDT',NOW()," . $accountsId . "),
        ('MMF-DON-CI-MISMATCH-001','Synthetic Mismatch',23.00,'BDT',NOW()," . $accountsId . ")");
    $pdo->exec("INSERT INTO finance_transactions(transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES
        ('income','CI duplicate ledger',22.00,'First matching entry',CURDATE(),'MMF-DON-CI-DUPLICATE-001'," . $accountsId . "),
        ('income','CI duplicate ledger',22.00,'Second duplicate entry',CURDATE(),'MMF-DON-CI-DUPLICATE-001'," . $accountsId . "),
        ('income','CI mismatch ledger',24.00,'Wrong amount',CURDATE(),'MMF-DON-CI-MISMATCH-001'," . $accountsId . "),
        ('income','CI orphan ledger',31.00,'No donation row',CURDATE(),'MMF-DON-CI-ORPHAN-001'," . $accountsId . ")");
    $reconciliationBefore = [
        'donations' => (int) $pdo->query("SELECT COUNT(*) FROM donations WHERE receipt_no LIKE 'MMF-DON-CI-%'")->fetchColumn(),
        'ledger' => (int) $pdo->query("SELECT COUNT(*) FROM finance_transactions WHERE reference_no LIKE 'MMF-DON-CI-%'")->fetchColumn(),
    ];
    $reconciliation = $request('/admin/finance-reconciliation.php?from=' . date('Y-m-d') . '&to=' . date('Y-m-d'), $accountsCookies);
    if ($reconciliation['status'] !== 200
        || strpos($reconciliation['body'], 'অনুদান ও আয়-খাতার মিল যাচাই') === false
        || strpos($reconciliation['body'], 'MMF-DON-CI-MISSING-001') === false
        || strpos($reconciliation['body'], 'MMF-DON-CI-DUPLICATE-001') === false
        || strpos($reconciliation['body'], 'MMF-DON-CI-MISMATCH-001') === false
        || strpos($reconciliation['body'], 'MMF-DON-CI-ORPHAN-001') === false) {
        throw new RuntimeException('Finance reconciliation report did not identify all synthetic exception classes.');
    }
    $reconciliationAfter = [
        'donations' => (int) $pdo->query("SELECT COUNT(*) FROM donations WHERE receipt_no LIKE 'MMF-DON-CI-%'")->fetchColumn(),
        'ledger' => (int) $pdo->query("SELECT COUNT(*) FROM finance_transactions WHERE reference_no LIKE 'MMF-DON-CI-%'")->fetchColumn(),
    ];
    if ($reconciliationBefore !== $reconciliationAfter) throw new RuntimeException('Read-only reconciliation report mutated Finance data.');

    // Fault injection: audit failure during payment approval must roll back every ledger write.
    $pdo->exec("INSERT INTO donation_payment_submissions(donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status) VALUES('Synthetic Rollback','0000000000',63.25,'CI rollback donation','bkash','personal','CI-TX-ROLLBACK-001','pending')");
    $rollbackSubmissionId = (int) $pdo->lastInsertId();
    $pdo->exec("CREATE TRIGGER finance_ci_fail_donation_audit BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.action = 'donation_submission_approve' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced audit failure'; END IF; END");
    try {
        $rollbackPage = $request('/admin/donation-payments.php', $accountsCookies);
        $rollbackApproval = $request('/admin/donation-payments.php', $accountsCookies, [
            'csrf' => $csrf($rollbackPage['body']), 'action' => 'review',
            'submission_id' => (string) $rollbackSubmissionId, 'decision' => 'approve',
            'admin_note' => 'CI forced rollback verification',
        ]);
        if ($rollbackApproval['status'] !== 200 || strpos($rollbackApproval['body'], 'কাজটি সম্পন্ন হয়নি') === false || strpos($rollbackApproval['body'], 'পেমেন্ট যাচাই করে অনুমোদন করা হয়েছে') !== false) {
            throw new RuntimeException('Forced payment audit failure did not show only the safe error: HTTP ' . $rollbackApproval['status'] . '; body=' . substr(trim(strip_tags((string) $rollbackApproval['body'])), -1000));
        }
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS finance_ci_fail_donation_audit');
    }
    if ($pdo->query('SELECT status FROM donation_payment_submissions WHERE id=' . $rollbackSubmissionId)->fetchColumn() !== 'pending'
        || (int) $pdo->query("SELECT COUNT(*) FROM donations WHERE payment_reference='CI-TX-ROLLBACK-001'")->fetchColumn() !== 0
        || (int) $pdo->query("SELECT COUNT(*) FROM finance_transactions WHERE reference_no LIKE 'MMF-DON-%' AND description LIKE '%CI-TX-ROLLBACK-001%'")->fetchColumn() !== 0) {
        throw new RuntimeException('Payment approval failure left partial donation or ledger writes; transaction rollback failed.');
    }

    // Fault injection: journal posting audit failure must leave the voucher pending and unposted.
    $page = $request('/admin/vouchers.php', $makerCookies);
    $rollbackVoucher = $request('/admin/vouchers.php', $makerCookies, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'voucher_type' => 'journal',
        'entry_date' => date('Y-m-d'), 'description' => 'CI synthetic posting rollback voucher',
        'reference_no' => 'CI-VOUCHER-ROLLBACK-001',
        'account_id' => [(string) $cashAccount, (string) $incomeAccount],
        'line_description' => ['CI rollback debit', 'CI rollback credit'],
        'debit' => ['63.25', ''], 'credit' => ['', '63.25'],
    ]);
    if ($rollbackVoucher['status'] !== 200 || strpos($rollbackVoucher['body'], 'অনুমোদনের জন্য জমা হয়েছে') === false) {
        throw new RuntimeException('Could not create pending voucher for posting rollback test.');
    }
    $rollbackEntryId = (int) $pdo->query("SELECT id FROM journal_entries WHERE reference_no='CI-VOUCHER-ROLLBACK-001' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($rollbackEntryId < 1) throw new RuntimeException('Rollback voucher record was not persisted.');
    $pdo->exec("CREATE TRIGGER finance_ci_fail_voucher_audit BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.action = 'journal_voucher_posted' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced voucher audit failure'; END IF; END");
    try {
        $reviewPage = $request('/admin/vouchers.php', $reviewerCookies);
        $rollbackPosting = $request('/admin/vouchers.php', $reviewerCookies, [
            'csrf' => $csrf($reviewPage['body']), 'action' => 'approve',
            'entry_id' => (string) $rollbackEntryId, 'review_note' => 'CI forced posting rollback',
        ]);
        if ($rollbackPosting['status'] !== 200 || strpos($rollbackPosting['body'], 'ভাউচার প্রক্রিয়া সম্পন্ন হয়নি') === false) {
            throw new RuntimeException('Forced voucher audit failure did not return the expected safe error: HTTP ' . $rollbackPosting['status'] . '; body=' . substr(trim(strip_tags((string) $rollbackPosting['body'])), -1000));
        }
    } finally {
        $pdo->exec('DROP TRIGGER IF EXISTS finance_ci_fail_voucher_audit');
    }
    if ($pdo->query('SELECT status FROM journal_entries WHERE id=' . $rollbackEntryId)->fetchColumn() !== 'pending') {
        throw new RuntimeException('Voucher posting failure changed pending status; transaction rollback failed.');
    }
    $postedRollbackLines = (int) $pdo->query("SELECT COUNT(*) FROM journal_lines l JOIN journal_entries j ON j.id=l.journal_entry_id WHERE j.id=" . $rollbackEntryId . " AND j.status='posted'")->fetchColumn();
    if ($postedRollbackLines !== 0) throw new RuntimeException('Failed voucher posting leaked into posted ledger lines.');

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action IN ('donation_submission_approve','donation_submission_reject','finance_adjustment_requested','finance_adjustment_approved','journal_voucher_submitted','journal_voucher_posted')")->fetchColumn();
    if ($auditCount !== 11) throw new RuntimeException('Expected Finance audit events were not persisted; found ' . $auditCount . '.');

    echo "PASS: isolated Finance HTTP login, role boundaries, payment approve/reject and deduplication, adjustment maker-checker/reversal, balanced voucher posting, Trial Balance and audit events.\n";
} finally {
    if (is_resource($server)) proc_terminate($server);
    if (is_file($configPath)) unlink($configPath);
    if (is_file($logPath)) unlink($logPath);
}
