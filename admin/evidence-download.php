<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/private_evidence.php';
$user = admin_require_login();
if (!in_array((string) $user['role'], ['super_admin', 'admin', 'reviewer'], true)) {
    http_response_code(403);
    exit('এই ফাইল দেখার অনুমতি নেই।');
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) { http_response_code(404); exit('ফাইল পাওয়া যায়নি।'); }
try {
    $pdo = admin_pdo();
    $stmt = $pdo->prepare('SELECT id, development_issue_id, original_name, storage_name, mime_type, file_size, sha256 FROM development_issue_evidence WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || !preg_match('/^[a-f0-9]{64}\\.(jpg|png|webp|pdf)$/', (string) $row['storage_name'])) {
        http_response_code(404); exit('ফাইল পাওয়া যায়নি।');
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
    if (!in_array((string) $row['mime_type'], $allowed, true)) { http_response_code(404); exit('ফাইল পাওয়া যায়নি।'); }
    $directory = evidence_storage_directory();
    $path = $directory . DIRECTORY_SEPARATOR . $row['storage_name'];
    // Reject symlinks and any path that resolves outside the private evidence directory.
    $realPath = realpath($path);
    if ($realPath === false || is_link($path) || dirname($realPath) !== $directory) {
        http_response_code(404); exit('ফাইল পাওয়া যায়নি।');
    }
    $path = $realPath;
    $actualSize = is_file($path) ? filesize($path) : false;
    if ($actualSize === false || $actualSize !== (int) $row['file_size']) {
        http_response_code(404); exit('ফাইল পাওয়া যায়নি।');
    }
    $actualHash = hash_file('sha256', $path);
    if (!is_string($actualHash) || !preg_match('/^[a-f0-9]{64}$/', (string) $row['sha256']) || !hash_equals((string) $row['sha256'], $actualHash)) {
        error_log('Private evidence integrity check failed for evidence ID ' . (int) $row['id']);
        http_response_code(404); exit('ফাইলের অখণ্ডতা যাচাই করা যায়নি।');
    }
    admin_audit_required($pdo, (int) $user['id'], 'development_issue_evidence_downloaded', 'development_issue_evidence', (int) $row['id']);
    $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) $row['original_name']);
    header('Content-Type: ' . $row['mime_type']);
    header('Content-Length: ' . (string) $actualSize);
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', (string) $name) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    readfile($path);
    exit;
} catch (Throwable $error) {
    error_log('Private evidence download failed: ' . $error->getMessage());
    http_response_code(404);
    exit('ফাইল পাওয়া যায়নি অথবা ব্যক্তিগত সংরক্ষণাগার প্রস্তুত নয়।');
}
