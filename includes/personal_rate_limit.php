<?php
declare(strict_types=1);

/**
 * Personal Account-only rate limiter.
 * Requires migration 039_personal_rate_limits.sql before routes use it.
 */
function personal_rate_limit_allow(PDO $pdo, string $scope, int $limit, int $windowSeconds): bool
{
    if ($limit < 1 || $windowSeconds < 1 || $scope === '') {
        throw new InvalidArgumentException('Invalid Personal Account rate-limit parameters.');
    }
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $key = hash('sha256', 'personal-account|' . $scope . '|' . $ip);
    $pdo->beginTransaction();
    try {
        $select = $pdo->prepare('SELECT window_started_at, request_count FROM personal_rate_limits WHERE key_hash=:key FOR UPDATE');
        $select->execute(['key' => $key]);
        $row = $select->fetch();
        if (!$row) {
            $insert = $pdo->prepare('INSERT INTO personal_rate_limits (key_hash,window_started_at,request_count,updated_at) VALUES (:key,NOW(),1,NOW())');
            $insert->execute(['key' => $key]);
            $pdo->commit();
            return true;
        }
        $started = strtotime((string) $row['window_started_at']);
        if ($started === false || $started <= time() - $windowSeconds) {
            $reset = $pdo->prepare('UPDATE personal_rate_limits SET window_started_at=NOW(),request_count=1,updated_at=NOW() WHERE key_hash=:key');
            $reset->execute(['key' => $key]);
            $pdo->commit();
            return true;
        }
        if ((int) $row['request_count'] >= $limit) {
            $pdo->commit();
            return false;
        }
        $increment = $pdo->prepare('UPDATE personal_rate_limits SET request_count=request_count+1,updated_at=NOW() WHERE key_hash=:key');
        $increment->execute(['key' => $key]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
