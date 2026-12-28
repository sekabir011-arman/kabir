<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

function installationHealthResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    exit;
}

$directoryUser = trim((string) (
    $_SERVER['REMOTE_USER']
    ?? $_SERVER['REDIRECT_REMOTE_USER']
    ?? ''
));
if ($directoryUser === '') {
    installationHealthResponse(['success' => false, 'message' => 'Protected installation access is required.'], 403);
}

$publicRoot = dirname(__DIR__, 2);
require_once $publicRoot . '/api/config_loader.php';
require_once $publicRoot . '/api/auth/middleware.php';
require_once $publicRoot . '/api/auth/super_admin_bootstrap_service.php';

if (!isSecureCookieRequest()) {
    installationHealthResponse(['success' => false, 'message' => 'HTTPS is required.'], 400);
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    installationHealthResponse(['success' => false, 'message' => 'This request method is not supported.'], 405);
}

if (startAuthSession() === '') {
    installationHealthResponse(['success' => false, 'message' => 'A secure installation session could not be started.'], 500);
}

try {
    $db = Database::getInstance();
    $coreSetupStatus = inspectInitialSuperAdminSetup($db);
    if ($coreSetupStatus['installed']) {
        installationHealthResponse(['success' => false, 'message' => 'Installation diagnostics are disabled after setup.'], 410);
    }
    $report = initialSuperAdminHealthCheck($db, $publicRoot, $coreSetupStatus);
    $sessionCheck = verifyInitialSuperAdminSessionStorage();
    $report['checks'][] = [
        'id' => 'session-storage',
        'name' => 'PHP session functionality',
        'description' => 'Round-trips temporary session data used for CSRF and installation verification.',
        'status' => $sessionCheck['status'],
        'result' => $sessionCheck['result'],
        'affected_file' => 'public_html/api/helpers.php',
        'suggested_repair' => 'Enable a writable PHP session save handler and use HTTPS.',
        'blocks_install' => true,
    ];
    if ($sessionCheck['status'] !== 'passed') {
        $report['ready'] = false;
    }
} catch (Throwable $e) {
    error_log('[install:super_admin] Protected health check failed: ' . $e->getMessage());
    installationHealthResponse(['success' => false, 'message' => 'The protected installation health check failed. Review the server error log.'], 503);
}

if ($method === 'GET') {
    $csrfToken = generateCsrfToken();
    if ($csrfToken === '') {
        installationHealthResponse(['success' => false, 'message' => 'A CSRF-protected session could not be initialized.'], 500);
    }
    installationHealthResponse([
        'success' => true,
        'ready' => $report['ready'],
        'api_url' => $report['api_url'],
        'csrf_token' => $csrfToken,
        'checks' => $report['checks'],
        'modules' => $report['modules'],
        'asset_paths' => $report['asset_paths'],
    ]);
}

$requestOrigin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$requestOriginParts = parse_url($requestOrigin);
$configuredOrigin = parse_url(APP_URL);
$requestOriginPort = (int) ($requestOriginParts['port'] ?? 443);
$configuredOriginPort = (int) ($configuredOrigin['port'] ?? 443);
if (($requestOriginParts['scheme'] ?? '') !== 'https'
    || strtolower((string) ($requestOriginParts['host'] ?? '')) !== strtolower((string) ($configuredOrigin['host'] ?? ''))
    || $requestOriginPort !== $configuredOriginPort) {
    installationHealthResponse(['success' => false, 'message' => 'The health-check origin did not match the configured application origin.'], 403);
}

$csrfToken = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!validateCsrfToken($csrfToken)) {
    installationHealthResponse(['success' => false, 'message' => 'The health-check request expired. Reload the installer and try again.'], 403);
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    installationHealthResponse(['success' => false, 'message' => 'The health-check request is too large.'], 413);
}
if (!$report['ready']) {
    installationHealthResponse(['success' => false, 'message' => 'Blocking server health checks have not passed.'], 503);
}
if (!checkRateLimit(
    'super_admin_health:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
    20,
    900,
    false
)) {
    header('Retry-After: 900');
    installationHealthResponse(['success' => false, 'message' => 'The health-check request limit was reached.'], 429);
}

$requestBody = (string) file_get_contents('php://input');
if (strlen($requestBody) > 16384) {
    installationHealthResponse(['success' => false, 'message' => 'The health-check request is too large.'], 413);
}
$input = json_decode($requestBody, true);
$results = is_array($input) && is_array($input['results'] ?? null) ? $input['results'] : [];
$websiteRootPassed = is_array($input) && ($input['website_root_passed'] ?? false) === true;
$assetsPassed = is_array($input) && ($input['assets_passed'] ?? false) === true;
$modulesById = [];
foreach (SUPER_ADMIN_HEALTH_MODULES as $module) {
    $modulesById[$module['id']] = $module;
}

$probes = [];
$blockingProbeFailure = !$websiteRootPassed || !$assetsPassed;
foreach ($modulesById as $id => $module) {
    $probe = $results[$id] ?? null;
    $httpStatus = is_array($probe) && is_numeric($probe['http_status'] ?? null)
        ? (int) $probe['http_status']
        : 0;
    $jsonSuccess = is_array($probe) && ($probe['json_success'] ?? false) === true;
    $jsonValid = is_array($probe) && ($probe['json_valid'] ?? false) === true;
    $jsonFailure = is_array($probe) && ($probe['json_failure'] ?? false) === true;
    $responseShapeValid = is_array($probe) && ($probe['response_shape_valid'] ?? false) === true;
    if ($module['public']
        && $httpStatus >= 200
        && $httpStatus < 300
        && $jsonSuccess
        && $responseShapeValid) {
        $probes[$id] = [
            'status' => 'passed',
            'result' => 'Public read-only API returned successful JSON with the expected response shape.',
        ];
    } elseif (!$module['public']
        && in_array($httpStatus, [401, 403], true)
        && $jsonValid
        && $jsonFailure
        && !$jsonSuccess) {
        $probes[$id] = [
            'status' => 'warning',
            'result' => 'API endpoint is reachable and correctly requires an authenticated, authorized account; its data operation was not run before account creation.',
        ];
    } else {
        $probes[$id] = [
            'status' => 'failed',
            'result' => $httpStatus > 0
                ? 'API probe returned an unexpected HTTP status or response shape (HTTP ' . $httpStatus . ').'
                : 'The browser could not reach the configured API endpoint.',
        ];
        $blockingProbeFailure = true;
    }
}

if ($blockingProbeFailure) {
    installationHealthResponse([
        'success' => false,
        'message' => 'One or more critical browser-to-API checks failed.',
        'probes' => $probes,
        'browser_checks' => [
            'website-root' => [
                'status' => $websiteRootPassed ? 'passed' : 'failed',
                'result' => $websiteRootPassed
                    ? 'The website root returned the expected application HTML shell.'
                    : 'The website root did not return the expected application HTML shell.',
            ],
            'browser-assets' => [
                'status' => $assetsPassed ? 'passed' : 'failed',
                'result' => $assetsPassed
                    ? 'All referenced JavaScript and CSS assets returned successful HTTP HEAD responses.'
                    : 'One or more referenced JavaScript or CSS assets could not be reached.',
            ],
        ],
    ], 503);
}

$_SESSION['installation_health_verified_at'] = time();
$_SESSION['installation_health_probes'] = $probes;
$_SESSION['installation_health_website_root_passed'] = true;
$_SESSION['installation_health_assets_passed'] = true;
installationHealthResponse([
    'success' => true,
    'ready' => true,
    'message' => 'Critical browser-to-API checks passed; protected module data operations are shown as warnings until an administrator signs in.',
    'probes' => $probes,
]);
