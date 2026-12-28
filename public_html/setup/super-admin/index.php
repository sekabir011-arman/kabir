<?php

$publicRoot = dirname(__DIR__, 2);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$directoryUser = trim((string) (
    $_SERVER['REMOTE_USER']
    ?? $_SERVER['REDIRECT_REMOTE_USER']
    ?? ''
));
if ($directoryUser === '') {
    http_response_code(403);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Create Super Admin</title>'
        . '<body><main><h1>Create Super Admin</h1>'
        . '<p>This installer is disabled until cPanel Directory Privacy protects this folder.</p>'
        . '</main></body></html>';
    return;
}

require_once $publicRoot . '/api/config_loader.php';
require_once $publicRoot . '/api/auth/middleware.php';
require_once $publicRoot . '/api/auth/super_admin_bootstrap_service.php';

function setupPageEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$ownerGateReady = $directoryUser !== '';
$httpsReady = isSecureCookieRequest();
$databaseReady = false;
$setupStatus = ['ready' => false, 'missing' => [], 'installed' => false];
$healthReport = ['ready' => false, 'checks' => [], 'modules' => []];
$message = '';
$messageType = 'error';
$createdUsername = null;
$csrfToken = '';

if (!$httpsReady) {
    http_response_code(400);
    $message = 'Open this installer using HTTPS.';
} else {
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['GET', 'POST'], true)) {
        http_response_code(405);
        header('Allow: GET, POST');
        $message = 'This request method is not supported.';
    } else {
        try {
            $db = Database::getInstance();
            $databaseReady = true;
            $setupStatus = inspectInitialSuperAdminSetup($db);
        } catch (Throwable $e) {
            error_log('[install:super_admin] Setup readiness check failed: ' . $e->getMessage());
            $message = 'The database is unavailable. Check the protected database configuration and try again.';
            $healthReport['checks'][] = [
                'id' => 'database-connectivity',
                'name' => 'MySQL connectivity',
                'description' => 'Connects through the application PDO singleton and runs read-only database checks.',
                'status' => 'failed',
                'result' => 'The configured database connection failed.',
                'affected_file' => 'public_html/api/database.php',
                'suggested_repair' => 'Correct protected database settings and database grants; review the private server error log.',
                'blocks_install' => true,
            ];
        }

        if (startAuthSession() === '') {
            http_response_code(500);
            $message = 'A secure installation session could not be started. Please try again.';
        } else {
            if ($databaseReady) {
                try {
                    $coreSetupStatus = inspectInitialSuperAdminSetup($db);
                    $setupStatus = $coreSetupStatus;
                    if (!$coreSetupStatus['installed']) {
                        $healthReport = initialSuperAdminHealthCheck($db, $publicRoot, $coreSetupStatus);
                        $sessionCheck = verifyInitialSuperAdminSessionStorage();
                        $healthReport['checks'][] = [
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
                            $healthReport['ready'] = false;
                        }
                        $setupStatus = $healthReport;
                    }
                } catch (Throwable $e) {
                    error_log('[install:super_admin] Health report generation failed: ' . $e->getMessage());
                    $setupStatus['ready'] = false;
                    $healthReport['checks'][] = [
                        'id' => 'health-report',
                        'name' => 'Health report generation',
                        'description' => 'Runs read-only installation readiness checks.',
                        'status' => 'failed',
                        'result' => 'The health report could not be generated.',
                        'affected_file' => 'public_html/api/auth/super_admin_bootstrap_service.php',
                        'suggested_repair' => 'Review the protected PHP error log and correct the reported server/database issue.',
                        'blocks_install' => true,
                    ];
                }
            }

            if ($method === 'POST') {
                $providedCsrf = is_string($_POST['csrf_token'] ?? null)
                    ? $_POST['csrf_token']
                    : '';
                if (!validateCsrfToken($providedCsrf)) {
                    http_response_code(403);
                    $message = 'Your installation form expired. Reload this page and try again.';
                } elseif (!$databaseReady) {
                    http_response_code(503);
                    $message = 'The database is unavailable. Check the protected database configuration and try again.';
                } elseif ($setupStatus['installed']) {
                    $message = 'Super Admin is already installed. Initial setup is disabled.';
                } elseif (!$setupStatus['ready']) {
                    http_response_code(503);
                    $message = 'The installation health gate has blocking checks. Review the report and repair those items before creating the account.';
                } elseif (!isset($_SESSION['installation_health_verified_at'])
                    || (int) $_SESSION['installation_health_verified_at'] < time() - 600
                    || ($_SESSION['installation_health_website_root_passed'] ?? false) !== true
                    || ($_SESSION['installation_health_assets_passed'] ?? false) !== true) {
                    http_response_code(503);
                    $message = 'Run the protected browser-to-API connection checks again before creating the account.';
                } elseif (!checkRateLimit(
                    'super_admin_install:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                    5,
                    900,
                    false
                )) {
                    http_response_code(429);
                    header('Retry-After: 900');
                    $message = 'The installation request limit was reached or the limiter is unavailable. Wait 15 minutes and try again.';
                } else {
                    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
                    $confirmation = is_string($_POST['password_confirmation'] ?? null)
                        ? $_POST['password_confirmation']
                        : '';
                    $passwordError = initialSuperAdminPasswordError($password, $confirmation);
                    if ($passwordError !== null) {
                        http_response_code(422);
                        $message = $passwordError;
                    } elseif (!session_regenerate_id(true)) {
                        http_response_code(500);
                        $message = 'A secure installation session could not be renewed. Please reload and try again.';
                    } else {
                        $verifiedProbes = is_array($_SESSION['installation_health_probes'] ?? null)
                            ? $_SESSION['installation_health_probes']
                            : [];
                        unset($_SESSION['csrf_token']);
                        unset($_SESSION['installation_health_verified_at']);
                        unset($_SESSION['installation_health_probes']);
                        unset($_SESSION['installation_health_website_root_passed']);
                        unset($_SESSION['installation_health_assets_passed']);
                        try {
                            $result = provisionInitialSuperAdmin($db, $password, $confirmation);
                            $createdUsername = $result['username'];
                            $finalHealthReportAvailable = true;
                            try {
                                $coreSetupStatus = inspectInitialSuperAdminSetup($db);
                                $healthReport = initialSuperAdminHealthCheck($db, $publicRoot, $coreSetupStatus);
                                $finalSessionCheck = verifyInitialSuperAdminSessionStorage();
                                $healthReport['checks'][] = [
                                    'id' => 'session-storage',
                                    'name' => 'PHP session functionality',
                                    'description' => 'Round-trips temporary session data used for CSRF and installation verification.',
                                    'status' => $finalSessionCheck['status'],
                                    'result' => $finalSessionCheck['result'],
                                    'affected_file' => 'public_html/api/helpers.php',
                                    'suggested_repair' => 'Enable a writable PHP session save handler and use HTTPS.',
                                    'blocks_install' => true,
                                ];
                            } catch (Throwable $healthError) {
                                $finalHealthReportAvailable = false;
                                error_log('[install:super_admin] Final health report failed after verified account creation: ' . $healthError->getMessage());
                            }
                            foreach ($healthReport['modules'] as &$module) {
                                $verifiedProbe = $verifiedProbes[$module['id']] ?? null;
                                if (is_array($verifiedProbe)) {
                                    $module['status'] = $verifiedProbe['status'];
                                    $module['result'] = $verifiedProbe['result'];
                                }
                            }
                            unset($module);
                            $healthReport['checks'][] = [
                                'id' => 'post-install-health-report',
                                'name' => 'Post-install health report',
                                'description' => 'Rechecks deployment readiness after the installation lock was set.',
                                'status' => $finalHealthReportAvailable ? 'passed' : 'warning',
                                'result' => $finalHealthReportAvailable
                                    ? 'The post-install server health checks completed.'
                                    : 'The Super Admin account and permanent lock were verified transactionally, but the post-install server report could not be refreshed. The pre-install results and browser probes are retained.',
                                'affected_file' => 'public_html/api/auth/super_admin_bootstrap_service.php',
                                'suggested_repair' => $finalHealthReportAvailable
                                    ? 'No repair required.'
                                    : 'Review the private server error log; then sign in with the generated username and verify the dashboard.',
                                'blocks_install' => false,
                            ];
                            $apiProbeWarnings = count(array_filter(
                                $verifiedProbes,
                                static fn(array $probe): bool => $probe['status'] === 'warning'
                            ));
                            $healthReport['checks'][] = [
                                'id' => 'website-root',
                                'name' => 'Website root',
                                'description' => 'Fetches the production root in the browser and verifies that it serves the expected frontend application shell.',
                                'status' => 'passed',
                                'result' => 'The website root returned the expected application HTML shell.',
                                'affected_file' => 'public_html/index.html',
                                'suggested_repair' => 'Restore the frontend root routing and deploy the current application index.',
                                'blocks_install' => true,
                            ];
                            $healthReport['checks'][] = [
                                'id' => 'browser-assets',
                                'name' => 'Browser asset delivery',
                                'description' => 'Performs browser HTTP HEAD requests for each deployed JavaScript and CSS asset.',
                                'status' => 'passed',
                                'result' => 'All JavaScript and CSS assets referenced by the deployed index returned successful HTTP HEAD responses.',
                                'affected_file' => 'public_html/index.html and referenced /assets files',
                                'suggested_repair' => 'Deploy the referenced build assets together with index.html.',
                                'blocks_install' => true,
                            ];
                            $healthReport['checks'][] = [
                                'id' => 'browser-api-probes',
                                'name' => 'Browser-to-API module probes',
                                'description' => 'Tests the deployed frontend assets and safe GET operations in the browser.',
                                'status' => 'passed',
                                'result' => 'Public API reads succeeded. ' . $apiProbeWarnings . ' protected operations returned expected authentication/authorization responses and remain unverified until sign-in.',
                                'affected_file' => 'public_html/setup/super-admin/health.php; public_html/api',
                                'suggested_repair' => 'After installation, sign in and verify the protected module operations shown as warnings.',
                                'blocks_install' => false,
                            ];
                            $healthReport['checks'][] = [
                                'id' => 'initial-super-admin',
                                'name' => 'Super Admin creation and authentication data',
                                'description' => 'Verifies the new account hash, active role, permission mappings, and permanent installation lock.',
                                'status' => 'passed',
                                'result' => 'The account password hash, role, required permissions, audit record, and installation lock were verified within the provisioning transaction.',
                                'affected_file' => 'public_html/api/auth/super_admin_bootstrap_service.php',
                                'suggested_repair' => 'No repair required.',
                                'blocks_install' => false,
                            ];
                            $healthReport['checks'][] = [
                                'id' => 'authenticated-dashboard',
                                'name' => 'Authenticated dashboard operation',
                                'description' => 'A protected dashboard request cannot be safely executed from this pre-login installer without creating a real login session.',
                                'status' => 'warning',
                                'result' => 'Not run. Sign in with the generated identity and confirm the Super Admin dashboard loads.',
                                'affected_file' => 'source_build/dr.armankabir-main/src/frontend/src/App.tsx; public_html/api/dashboard/summary.php',
                                'suggested_repair' => 'Complete the post-install administrator sign-in and dashboard check; do not use production patient or financial data for a write test.',
                                'blocks_install' => false,
                            ];
                            $setupStatus = $healthReport;
                            $message = 'Super Admin created and verified. Save the generated username now; the password will not be shown again.';
                            $messageType = 'success';
                        } catch (SuperAdminAlreadyInstalled $e) {
                            $setupStatus['installed'] = true;
                            $message = 'Super Admin is already installed. Initial setup is disabled.';
                        } catch (SuperAdminSchemaNotReady $e) {
                            http_response_code(503);
                            $coreSetupStatus = inspectInitialSuperAdminSetup($db);
                            $healthReport = initialSuperAdminHealthCheck($db, $publicRoot, $coreSetupStatus);
                            $setupStatus = $healthReport;
                            $message = 'The administrator database schema is incomplete. No account was created.';
                        } catch (InvalidArgumentException $e) {
                            http_response_code(422);
                            $message = $e->getMessage();
                        } catch (Throwable $e) {
                            http_response_code(500);
                            error_log('[install:super_admin] Installation request failed: ' . $e->getMessage());
                            $message = 'Installation could not be confirmed. Reload this page to check the installation status, then review the server error log if the problem continues.';
                        }
                    }
                }
            }

            if ($createdUsername === null && !$setupStatus['installed']) {
                $csrfToken = generateCsrfToken();
                if ($csrfToken === '') {
                    http_response_code(500);
                    $message = 'A secure installation form could not be created. Please try again.';
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Super Admin</title>
  <style>
    :root{font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;color:#142033;background:#f3f6fb}
    *{box-sizing:border-box}
    body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px}
    main{width:min(100%,1100px);padding:32px;background:#fff;border:1px solid #dce4ef;border-radius:16px;box-shadow:0 12px 36px #172b4d12}
    h1{margin:0 0 8px;font-size:1.75rem}
    p{line-height:1.55;color:#526174}
    label{display:block;margin:20px 0 6px;font-weight:650;color:#24354a}
    input{width:100%;height:46px;padding:10px 12px;border:1px solid #aebccd;border-radius:8px;font:inherit}
    input:focus{outline:3px solid #1769aa35;border-color:#1769aa}
    button{width:100%;height:48px;margin-top:24px;border:0;border-radius:8px;background:#145da0;color:#fff;font:inherit;font-weight:700;cursor:pointer}
    button:hover{background:#104c83}
    button:focus-visible,a:focus-visible{outline:3px solid #1769aa80;outline-offset:3px}
    .status{margin:20px 0;padding:14px;border-radius:8px;background:#f3f6fb}
    .status p{margin:5px 0}
    .report-wrap{margin:22px 0;overflow-x:auto}
    table{width:100%;border-collapse:collapse;font-size:.88rem}
    th,td{padding:10px;border:1px solid #dce4ef;text-align:left;vertical-align:top}
    th{background:#f3f6fb}
    .passed{color:#17602b;font-weight:700}.warning{color:#805500;font-weight:700}.failed{color:#9b2620;font-weight:700}.pending{color:#526174;font-weight:700}
    .report-button{max-width:360px}
    .error{padding:12px;border-radius:8px;background:#fff0ef;color:#9b2620}
    .success{padding:12px;border-radius:8px;background:#ecf8ef;color:#17602b}
    .username{display:block;margin:12px 0;padding:12px;background:#f3f6fb;border-radius:8px;font-size:1.15rem;overflow-wrap:anywhere}
    .hint{font-size:.92rem}
    a{color:#145da0}
  </style>
</head>
<body>
<main>
  <h1>Create Super Admin</h1>
  <p>Create the initial website administrator using a password. The installer generates the username and never displays or stores the plaintext password.</p>

  <?php if ($message !== ''): ?>
    <p class="<?= $messageType === 'success' ? 'success' : 'error' ?>" role="alert">
      <?= setupPageEscape($message) ?>
    </p>
  <?php endif; ?>

  <?php if ($createdUsername !== null): ?>
    <p>Your generated administrator username is:</p>
    <strong class="username"><?= setupPageEscape($createdUsername) ?></strong>
    <p>Keep this username. The password is not displayed again.</p>
    <p><a href="/login?portal=admin">Continue to administrator login</a></p>
  <?php elseif ($setupStatus['installed']): ?>
    <p>Super Admin is already installed. Initial setup is disabled.</p>
  <?php endif; ?>

  <?php if ($createdUsername !== null || !$setupStatus['installed']): ?>
    <section class="status" aria-label="Installation readiness">
      <p>Owner-only authentication: <strong><?= $ownerGateReady ? 'ready' : 'not enabled' ?></strong></p>
      <p>HTTPS: <strong><?= $httpsReady ? 'ready' : 'required' ?></strong></p>
      <p>Blocking server checks: <strong><?= $setupStatus['ready'] ? 'passed' : 'not passed' ?></strong></p>
      <p>Warnings are non-blocking but remain visible in this report. Protected module data operations are not run before administrator sign-in.</p>
    </section>

    <?php if ($healthReport['checks'] !== []): ?>
      <div class="report-wrap">
        <h2>Installation health report</h2>
        <table>
          <thead><tr><th>Check</th><th>Description</th><th>Actual result</th><th>Status</th><th>Affected file/component</th><th>Suggested repair</th><th>Blocks install</th></tr></thead>
          <tbody>
          <?php foreach ($healthReport['checks'] as $check): ?>
            <tr>
              <td><?= setupPageEscape($check['name']) ?></td>
              <td><?= setupPageEscape($check['description']) ?></td>
              <td><?= setupPageEscape($check['result']) ?></td>
              <td class="<?= setupPageEscape($check['status']) ?>" data-check-status="<?= setupPageEscape($check['id']) ?>"><?= strtoupper(setupPageEscape($check['status'])) ?></td>
              <td><?= setupPageEscape($check['affected_file']) ?></td>
              <td><?= setupPageEscape($check['suggested_repair']) ?></td>
              <td><?= $check['blocks_install'] ? 'Yes' : 'No' ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($createdUsername === null && !$setupStatus['installed']): ?>
            <tr>
              <td>Website root</td>
              <td>Fetches the production root in the browser and verifies that it serves the expected frontend application shell.</td>
              <td data-browser-check-result="website-root">Not run yet.</td>
              <td class="pending" data-check-status="website-root">PENDING</td>
              <td>public_html/index.html and root routing</td>
              <td>Restore frontend root routing and deploy the current application index.</td>
              <td>Yes</td>
            </tr>
            <tr>
              <td>Browser asset delivery</td>
              <td>Performs browser HTTP HEAD requests for each deployed JavaScript and CSS asset.</td>
              <td data-browser-check-result="browser-assets">Not run yet.</td>
              <td class="pending" data-check-status="browser-assets">PENDING</td>
              <td>public_html/index.html and referenced /assets files</td>
              <td>Deploy the referenced build assets together with index.html.</td>
              <td>Yes</td>
            </tr>
            <tr>
              <td>Browser-to-API reachability</td>
              <td>Runs safe GET probes and checks public JSON responses or expected authentication gates.</td>
              <td data-browser-check-result="browser-api-probes">Not run yet.</td>
              <td class="pending" data-check-status="browser-api-probes">PENDING</td>
              <td>public_html/api and frontend API base URL</td>
              <td>Repair API routing/runtime/schema errors; protected operations must require authentication.</td>
              <td>Yes</td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($healthReport['modules'] !== []): ?>
        <div class="report-wrap">
          <h2>Module connection map and live probes</h2>
          <table>
            <thead><tr><th>Check / route</th><th>Description</th><th>API controller</th><th>Browser probe</th><th>Database objects</th><th>Actual result</th><th>Status</th><th>Affected file/component</th><th>Suggested repair</th><th>Blocks install</th></tr></thead>
            <tbody>
            <?php foreach ($healthReport['modules'] as $module): ?>
              <tr data-module="<?= setupPageEscape($module['id']) ?>" data-probe="<?= setupPageEscape($module['probe']) ?>" data-public="<?= $module['public'] ? '1' : '0' ?>" data-response="<?= setupPageEscape((string) json_encode($module['response'] ?? [])) ?>" data-probe-query="<?= setupPageEscape((string) json_encode($module['query'] ?? [])) ?>">
                <td><?= setupPageEscape($module['name']) ?><br><code><?= setupPageEscape($module['route']) ?></code></td>
                <td><?= setupPageEscape($module['description']) ?></td>
                <td><code>/api/<?= setupPageEscape($module['endpoint']) ?></code></td>
                <td><code>/api/<?= setupPageEscape($module['probe']) ?></code></td>
                <td><?= setupPageEscape(implode(', ', $module['tables'])) ?></td>
                <td data-module-result><?= setupPageEscape($module['result']) ?></td>
                <td class="<?= setupPageEscape($module['status']) ?>" data-module-status><?= strtoupper(setupPageEscape($module['status'])) ?></td>
                <td><?= setupPageEscape($module['affected_file']) ?></td>
                <td><?= setupPageEscape($module['suggested_repair']) ?></td>
                <td data-module-block="<?= setupPageEscape($module['id']) ?>"><?= $module['blocks_install'] ? 'Yes' : 'No' ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($ownerGateReady && $httpsReady && $databaseReady && $csrfToken !== '' && !$setupStatus['installed']): ?>
          <button type="button" class="report-button" id="run-health-checks">Run browser-to-API checks</button>
          <p id="health-check-status" class="hint" role="status">Run the read-only browser checks before creating the account.</p>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($createdUsername === null && !$setupStatus['installed'] && $ownerGateReady && $httpsReady && $databaseReady && $setupStatus['ready'] && $csrfToken !== ''): ?>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= setupPageEscape($csrfToken) ?>">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>
      <label for="password-confirmation">Confirm password</label>
      <input id="password-confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>
      <p class="hint">Use at least 12 characters. Password and confirmation must match.</p>
      <button id="create-super-admin" type="submit" disabled>Create Super Admin</button>
    </form>
  <?php endif; ?>
</main>
<?php if ($healthReport['modules'] !== [] && !$setupStatus['installed']): ?>
<script>
(() => {
  const modules = Array.from(document.querySelectorAll("[data-module]"));
  const runButton = document.getElementById("run-health-checks");
  const submitButton = document.getElementById("create-super-admin");
  const statusMessage = document.getElementById("health-check-status");
  if (!modules.length || !runButton || !submitButton || !statusMessage) return;

  const setProbeResult = (row, status, result) => {
    row.querySelector("[data-module-status]").textContent = status.toUpperCase();
    row.querySelector("[data-module-status]").className = status;
    row.querySelector("[data-module-result]").textContent = result;
    row.querySelector("[data-module-block]").textContent = status === "failed" ? "Yes" : "No";
  };
  const setCheckResult = (id, status, result) => {
    const statusCell = document.querySelector(`[data-check-status="${id}"]`);
    const resultCell = document.querySelector(`[data-browser-check-result="${id}"]`);
    if (statusCell) {
      statusCell.textContent = status.toUpperCase();
      statusCell.className = status;
    }
    if (resultCell) resultCell.textContent = result;
  };
  const responseShapeMatches = (body, row) => {
    let expected;
    try {
      expected = JSON.parse(row.dataset.response || "{}");
    } catch {
      return false;
    }
    return Object.entries(expected).every(([key, type]) => {
      const value = body?.data?.[key];
      return type === "array"
        ? Array.isArray(value)
        : type === "object" && value !== null && typeof value === "object" && !Array.isArray(value);
    });
  };

  runButton.addEventListener("click", async () => {
    runButton.disabled = true;
    submitButton.disabled = true;
    statusMessage.textContent = "Checking deployed assets and read-only API connections...";
    const results = {};
    let websiteRootPassed = false;
    let assetsPassed = false;
    try {
      const healthResponse = await fetch("health.php", { credentials: "same-origin", cache: "no-store" });
      const health = await healthResponse.json();
      if (!healthResponse.ok || !health.success || !health.ready) {
        throw new Error(health.message || "The server health check is not ready.");
      }

      const websiteResponse = await fetch("/", { credentials: "same-origin", cache: "no-store" });
      const websiteHtml = await websiteResponse.text();
      websiteRootPassed = websiteResponse.ok
        && (websiteResponse.headers.get("content-type") || "").includes("text/html")
        && /<div id=["']root["']/.test(websiteHtml);
      if (!websiteRootPassed) {
        throw new Error("The production website root did not return the expected application shell.");
      }
      setCheckResult("website-root", "passed", "The website root returned the expected application HTML shell.");

      for (const assetPath of health.asset_paths || []) {
        const assetResponse = await fetch(assetPath, { method: "HEAD", credentials: "same-origin", cache: "no-store" });
        if (!assetResponse.ok) throw new Error(`Frontend asset is not reachable (HTTP ${assetResponse.status}).`);
      }
      assetsPassed = true;
      setCheckResult("browser-assets", "passed", "All referenced JavaScript and CSS assets returned successful HTTP HEAD responses.");

      const apiBase = new URL(health.api_url);
      if (apiBase.origin !== window.location.origin) {
        throw new Error("Configured API origin does not match the installer origin.");
      }
      apiBase.pathname = `${apiBase.pathname.replace(/\/+$/, "")}/`;

      for (const row of modules) {
        const id = row.dataset.module;
        const endpoint = row.dataset.probe;
        const isPublic = row.dataset.public === "1";
        try {
          const apiUrl = new URL(endpoint, apiBase);
          const probeQuery = JSON.parse(row.dataset.probeQuery || "{}");
          for (const [key, value] of Object.entries(probeQuery)) {
            apiUrl.searchParams.set(key, String(value));
          }
          const response = await fetch(apiUrl, {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store",
            headers: { Accept: "application/json" },
          });
          let body = null;
          try { body = await response.json(); } catch {}

          const result = {
            http_status: response.status,
            json_valid: body !== null && typeof body === "object",
            json_failure: body?.success === false,
            json_success: body?.success === true,
            response_shape_valid: isPublic && responseShapeMatches(body, row),
          };
          results[id] = result;
          if (isPublic && response.ok && result.json_success && result.response_shape_valid) {
            setProbeResult(row, "passed", "Public read-only API returned successful JSON with the expected response shape.");
          } else if (!isPublic && [401, 403].includes(response.status) && result.json_valid && result.json_failure) {
            setProbeResult(row, "warning", "API is reachable and requires authentication; module data operation not run.");
          } else {
            setProbeResult(row, "failed", `Unexpected API response (HTTP ${response.status}).`);
          }
        } catch {
          results[id] = { http_status: 0, json_valid: false, json_failure: false, json_success: false };
          setProbeResult(row, "failed", "Browser could not reach the configured API endpoint.");
        }
      }

      const verification = await fetch("health.php", {
        method: "POST",
        credentials: "same-origin",
        cache: "no-store",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": health.csrf_token,
        },
        body: JSON.stringify({
          results,
          website_root_passed: websiteRootPassed,
          assets_passed: assetsPassed,
        }),
      });
      const verificationBody = await verification.json();
      for (const [id, check] of Object.entries(verificationBody.browser_checks || {})) {
        setCheckResult(id, check.status, check.result);
      }
      for (const [id, probe] of Object.entries(verificationBody.probes || {})) {
        const row = modules.find((item) => item.dataset.module === id);
        if (row) setProbeResult(row, probe.status, probe.result);
      }
      if (!verification.ok || !verificationBody.success) {
        throw new Error(verificationBody.message || "A critical browser-to-API check failed.");
      }
      const warningCount = Object.values(verificationBody.probes || {}).filter((probe) => probe.status === "warning").length;
      setCheckResult(
        "browser-api-probes",
        "passed",
        `Public read operations passed; ${warningCount} protected module operations were not exercised before sign-in.`,
      );
      submitButton.disabled = false;
      statusMessage.textContent = verificationBody.message;
    } catch (error) {
      const message = error instanceof Error ? error.message : "The health check failed.";
      setCheckResult("browser-api-probes", "failed", message);
      if (document.querySelector('[data-check-status="website-root"]')?.textContent === "PENDING") {
        setCheckResult("website-root", "failed", message);
      }
      if (document.querySelector('[data-check-status="browser-assets"]')?.textContent === "PENDING") {
        setCheckResult("browser-assets", "failed", message);
      }
      statusMessage.textContent = message;
    } finally {
      runButton.disabled = false;
    }
  });
})();
</script>
<?php endif; ?>
</body>
</html>
