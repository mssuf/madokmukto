<?php
declare(strict_types=1);

/**
 * Render liveness/health endpoint.
 * Deliberately does not connect to or expose database state.
 */
http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo "ok\n";
