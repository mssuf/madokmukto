<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
admin_require_permission($user, 'analytics.view');
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
try {
    $pdo = admin_pdo();
    $pdo->exec("SET time_zone = '+06:00'");
    $ready = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('visitor_events','visitor_sessions')")->fetchColumn() === 2;
    if (!$ready) {
        http_response_code(503);
        echo json_encode(['error' => 'analytics_not_ready']);
        exit;
    }
    $live = (int) $pdo->query("SELECT COUNT(*) FROM visitor_sessions WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)")->fetchColumn();
    $pageCounts = [];
    $pageRows = $pdo->query("SELECT last_path, COUNT(*) AS active_count FROM visitor_sessions WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE) GROUP BY last_path")->fetchAll();
    foreach ($pageRows as $pageRow) $pageCounts[(string) $pageRow['last_path']] = (int) $pageRow['active_count'];
    echo json_encode(['live_visitors' => $live, 'pages' => $pageCounts, 'updated_at' => date(DATE_ATOM)]);
} catch (Throwable $error) {
    error_log('Madokmukto live analytics endpoint failed: ' . get_class($error));
    http_response_code(503);
    echo json_encode(['error' => 'temporarily_unavailable']);
}
