<?php
declare(strict_types=1);

/**
 * Database-backed public form throttling.
 * Only a one-way IP hash is stored; raw IP addresses are never persisted here.
 */
function public_rate_limit_allow(PDO $pdo, string $action, int $limit, int $windowSeconds): bool
{
    if (!preg_match('/^[a-z0-9_]{1,32}$/', $action) || $limit < 1 || $limit > 65535
        || $windowSeconds < 1 || $windowSeconds > 86400) {
        throw new InvalidArgumentException('Invalid public rate-limit configuration.');
    }

    $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
    $bucket = hash('sha256', $action . '|' . $ip);
    $window = (int) $windowSeconds;

    $sql = "INSERT INTO public_rate_limits (action_key, bucket_hash, window_started_at, attempts)
            VALUES (?, ?, NOW(), 1)
            ON DUPLICATE KEY UPDATE
              attempts = IF(window_started_at < DATE_SUB(NOW(), INTERVAL " . $window . " SECOND), 1, LEAST(attempts + 1, 65535)),
              window_started_at = IF(window_started_at < DATE_SUB(NOW(), INTERVAL " . $window . " SECOND), NOW(), window_started_at),
              updated_at = NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$action, $bucket]);

    $check = $pdo->prepare('SELECT attempts FROM public_rate_limits WHERE action_key = ? AND bucket_hash = ? LIMIT 1');
    $check->execute([$action, $bucket]);
    $attempts = (int) $check->fetchColumn();

    // Opportunistic cleanup keeps this small table bounded without a cron job.
    if (random_int(1, 100) === 1) {
        try {
            $pdo->exec('DELETE FROM public_rate_limits WHERE updated_at < DATE_SUB(NOW(), INTERVAL 7 DAY) LIMIT 500');
        } catch (Throwable $ignored) {
            // Cleanup is best-effort; it must not interrupt a legitimate form submission.
        }
    }

    return $attempts <= $limit;
}
