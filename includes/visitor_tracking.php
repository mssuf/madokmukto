<?php
declare(strict_types=1);

/**
 * First-party, cookie-based visitor analytics.
 * Stores a pseudonymous browser token and coarse DB-IP region/city labels only.
 * The direct peer IP is processed in memory against a local database and never persisted.
 * Tracking is best-effort and must never interrupt public page delivery.
 */
require_once __DIR__ . '/geoip_local.php';

if (PHP_SAPI !== 'cli'
    && strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'GET'
    && empty($_SESSION['admin_user'])
    && empty($_COOKIE['madokmukto_admin'])) {
    $requestPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    $normalizedPath = '/' . ltrim($requestPath, '/');
    $normalizedPath = substr($normalizedPath, 0, 255);
    if ($normalizedPath === '/index.php') $normalizedPath = '/';
    // Preserve only public content slugs so individual news and CMS pages can be measured.
    if (in_array($normalizedPath, ['/news.php', '/page.php'], true)) {
        $publicSlug = (string) ($_GET['slug'] ?? '');
        if (preg_match('/^[a-z0-9-]{1,180}$/i', $publicSlug)) {
            $normalizedPath .= '?slug=' . strtolower($publicSlug);
        }
    }

    $userAgent = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $knownBot = $userAgent !== '' && preg_match('/bot|crawler|spider|slurp|preview|facebookexternalhit|whatsapp|telegrambot|pingdom|uptimerobot/i', $userAgent);
    $isAdminPath = strpos($normalizedPath, '/admin/') === 0 || $normalizedPath === '/admin';
    $isAssetPath = (bool) preg_match('/\.(?:css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|pdf|xml|txt)$/i', $normalizedPath);

    if (!$knownBot && !$isAdminPath && !$isAssetPath) {
        // Store only normalized campaign/referrer labels, never a full referring URL.
        $sourceType = 'direct';
        $sourceName = 'Direct';
        $sourceMedium = 'direct';
        $utmSource = strtolower(trim((string) ($_GET['utm_source'] ?? '')));
        $utmMedium = strtolower(trim((string) ($_GET['utm_medium'] ?? '')));
        if ($utmSource !== '' && preg_match('/^[a-z0-9._-]{1,80}$/', $utmSource)) {
            $sourceName = $utmSource;
            $sourceMedium = preg_match('/^[a-z0-9._-]{1,40}$/', $utmMedium) ? $utmMedium : 'campaign';
            $sourceType = in_array($sourceMedium, ['social', 'social-network', 'social-media'], true) ? 'social' : 'campaign';
        } else {
            $referrer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            $referrerHost = strtolower((string) parse_url($referrer, PHP_URL_HOST));
            $referrerHost = preg_replace('/^www\\./', '', $referrerHost);
            if ($referrerHost !== '' && preg_match('/^[a-z0-9.-]{1,120}$/', $referrerHost)
                && !preg_match('/(^|\\.)madokmuktofoundation\\.com$/', $referrerHost)) {
                $sourceName = $referrerHost;
                $sourceMedium = 'referral';
                $sourceType = 'referral';
                if (preg_match('/(^|\\.)(google|bing|yahoo|duckduckgo)\\./', $referrerHost)) $sourceType = $sourceMedium = 'search';
                elseif (preg_match('/(^|\\.)(facebook|fb|instagram|tiktok|youtube|linkedin|x|twitter)\\.com$/', $referrerHost)) $sourceType = $sourceMedium = 'social';
            }
        }
        try {
            $cookieName = 'mf_visitor';
            $visitorToken = (string) ($_COOKIE[$cookieName] ?? '');
            if (!preg_match('/^[a-f0-9]{64}$/', $visitorToken)) {
                $visitorToken = bin2hex(random_bytes(32));
                $secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
                setcookie($cookieName, $visitorToken, time() + 31536000, '/', '', $secureCookie, true);
            }
            $visitorHash = hash('sha256', $visitorToken);
            $pdo = require __DIR__ . '/db.php';
            $pdo->exec("SET time_zone = '+06:00'");
            // Keep first-touch attribution for later page views/direct returns. A new
            // external referrer or valid UTM campaign can replace the remembered source.
            if ($sourceType === 'direct') {
                $priorSource = $pdo->prepare(
                    'SELECT s.source_type, s.source_name, s.source_medium
                     FROM visitor_events e
                     INNER JOIN visitor_event_sources s ON s.event_id = e.id
                     WHERE e.visitor_hash = ?
                     ORDER BY e.id DESC LIMIT 1'
                );
                try {
                    $priorSource->execute([$visitorHash]);
                    $remembered = $priorSource->fetch(PDO::FETCH_ASSOC);
                    if ($remembered) {
                        $sourceType = (string) $remembered['source_type'];
                        $sourceName = (string) $remembered['source_name'];
                        $sourceMedium = (string) $remembered['source_medium'];
                    }
                } catch (PDOException $sourceSchemaError) {
                    if ($sourceSchemaError->getCode() !== '42S02') throw $sourceSchemaError;
                }
            }
            $event = $pdo->prepare('INSERT INTO visitor_events (visitor_hash, page_path, visited_at) VALUES (?, ?, NOW())');
            $event->execute([$visitorHash, $normalizedPath]);
            $eventId = (int) $pdo->lastInsertId();

            // Resolve only the direct socket peer against the local Bangladesh database.
            // No forwarded headers are trusted and the raw IP is never written to storage.
            $peerAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $approximateLocation = madokmukto_geoip_lookup($peerAddress);
            if ($approximateLocation !== null) {
                try {
                    $locationInsert = $pdo->prepare(
                        'INSERT INTO visitor_event_locations (event_id, country_code, region_name, city_name, geo_source, database_version)
                         VALUES (?, ?, ?, ?, ?, ?)'
                    );
                    $locationInsert->execute([
                        $eventId,
                        $approximateLocation['country_code'],
                        $approximateLocation['region_name'],
                        $approximateLocation['city_name'],
                        $approximateLocation['geo_source'],
                        $approximateLocation['database_version'],
                    ]);
                } catch (PDOException $locationSchemaError) {
                    // Until Migration 033 is applied, existing page-view tracking remains available.
                    if ($locationSchemaError->getCode() !== '42S02') throw $locationSchemaError;
                }
            }

            try {
                $sourceInsert = $pdo->prepare('INSERT INTO visitor_event_sources (event_id, source_type, source_name, source_medium) VALUES (?, ?, ?, ?)');
                $sourceInsert->execute([$eventId, $sourceType, substr($sourceName, 0, 120), substr($sourceMedium, 0, 40)]);
            } catch (PDOException $sourceSchemaError) {
                // Older production databases keep counting page views until Migration 032 is applied.
                if ($sourceSchemaError->getCode() !== '42S02') throw $sourceSchemaError;
            }
            $session = $pdo->prepare(
                'INSERT INTO visitor_sessions (visitor_hash, first_seen, last_seen, last_path, page_views)
                 VALUES (?, NOW(), NOW(), ?, 1)
                 ON DUPLICATE KEY UPDATE last_seen = NOW(), last_path = VALUES(last_path), page_views = page_views + 1'
            );
            $session->execute([$visitorHash, $normalizedPath]);
        } catch (Throwable $trackingError) {
            // Analytics is non-critical: log safely and keep the public page working.
            if (!($trackingError instanceof PDOException) || $trackingError->getCode() !== '42S02') {
                error_log('Madokmukto visitor tracking unavailable: ' . get_class($trackingError));
            }
        }
    }
}
