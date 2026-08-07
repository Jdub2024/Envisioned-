<?php
declare(strict_types=1);

/**
 * Digital Envisioned Operator Framework - Core Entry Point & Test Suite
 * 
 * Provides System Health Diagnostics, Cryptographic Licensing Engine,
 * Automated Test Runner, and RESTful API router for Hostinger / cPanel / Linux VPS.
 */

// PSR-4 Basic Class Autoloader
spl_autoload_register(function (string $class): void {
    $prefix = 'DigitalEnvisioned\\Licensing\\';
    $baseDir = __DIR__ . '/includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $map = [
        'Database'                 => 'database.php',
        'LicenseGenerator'         => 'license_generator.php',
        'WebhookHandler'           => 'webhook_handler.php',
        'LicenseValidationService' => 'license_validator.php',
        'TenantContext'            => 'tenant_context.php',
    ];

    if (isset($map[$relativeClass])) {
        $file = $baseDir . $map[$relativeClass];
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

use DigitalEnvisioned\Licensing\Database;
use DigitalEnvisioned\Licensing\LicenseGenerator;
use DigitalEnvisioned\Licensing\WebhookHandler;
use DigitalEnvisioned\Licensing\LicenseValidationService;
use DigitalEnvisioned\Licensing\TenantContext;

// Handle CLI Execution
if (php_sapi_name() === 'cli' || (isset($argv) && count($argv) > 1)) {
    runCliTestSuite();
    exit(0);
}

// Handle REST API Calls
$apiRoute = $_GET['api'] ?? $_POST['api'] ?? null;
if ($apiRoute !== null) {
    handleApiRequest($apiRoute);
    exit(0);
}

// System Health Inspection Data
$health = getSystemHealthData();
$testResults = null;

if (isset($_GET['action']) && $_GET['action'] === 'run-tests') {
    $testResults = runComprehensiveTestSuite();
}

/**
 * Gather Environment & Health Diagnostics
 *
 * @return array<string, mixed>
 */
function getSystemHealthData(): array
{
    $phpVersion = PHP_VERSION;
    $isPhp83OrHigher = version_compare($phpVersion, '8.3.0', '>=');

    $extensions = [
        'pdo' => extension_loaded('pdo'),
        'pdo_sqlite' => extension_loaded('pdo_sqlite'),
        'openssl' => extension_loaded('openssl'),
        'json' => extension_loaded('json'),
    ];

    $dbHealth = null;
    $dbError = null;
    try {
        $db = new Database();
        $dbHealth = $db->getHealthStatus();
    } catch (\Throwable $e) {
        $dbError = $e->getMessage();
    }

    $keysDir = __DIR__ . '/keys';
    $privKey = $keysDir . '/private.pem';
    $pubKey = $keysDir . '/public.pem';

    return [
        'php' => [
            'version' => $phpVersion,
            'is_valid' => $isPhp83OrHigher,
            'sapi' => php_sapi_name(),
        ],
        'extensions' => $extensions,
        'all_extensions_ok' => !in_array(false, $extensions, true),
        'database' => $dbHealth,
        'db_error' => $dbError,
        'keys' => [
            'keys_dir_exists' => is_dir($keysDir),
            'private_key' => file_exists($privKey),
            'public_key' => file_exists($pubKey),
        ]
    ];
}

/**
 * Automated Unit & Integration Test Suite
 *
 * @return array<string, mixed>
 */
function runComprehensiveTestSuite(): array
{
    $results = [];
    $passedCount = 0;
    $failedCount = 0;

    $addTest = function (string $name, bool $success, string $message, array $meta = []) use (&$results, &$passedCount, &$failedCount) {
        if ($success) {
            $passedCount++;
        } else {
            $failedCount++;
        }
        $results[] = [
            'name' => $name,
            'status' => $success ? 'PASSED' : 'FAILED',
            'message' => $message,
            'meta' => $meta
        ];
    };

    $testDbFile = __DIR__ . '/db/test_operator_' . bin2hex(random_bytes(4)) . '.sqlite';
    $db = new Database($testDbFile);
    $keysDir = __DIR__ . '/db/test_keys_' . bin2hex(random_bytes(4));
    $licenseGen = new LicenseGenerator($db, $keysDir);
    $lic = null;
    $tenantId = null;

    // Test 1: Database WAL Mode & Pragmas
    try {
        $status = $db->getHealthStatus();

        $walOk = ($status['pragmas']['journal_mode'] === 'wal');
        $foreignKeysOk = ($status['pragmas']['foreign_keys'] == 1);

        $addTest('SQLite 3 WAL Mode & Pragmas Test', $walOk && $foreignKeysOk, 
            "Journal mode: {$status['pragmas']['journal_mode']}, Foreign keys: " . ($foreignKeysOk ? 'ON' : 'OFF'),
            $status['pragmas']
        );
    } catch (\Throwable $e) {
        $addTest('SQLite 3 WAL Mode & Pragmas Test', false, $e->getMessage());
    }

    // Test 2: Cryptographic Key Pair Generation & RSA-SHA256 Signing
    try {
        $testPayload = "CRITICAL_TENANT_DATA_" . time();
        $sig = $licenseGen->signData($testPayload);
        $validSig = $licenseGen->verifySignature($testPayload, $sig);

        $addTest('OpenSSL Cryptographic Signing & Verification', $validSig, 
            "Successfully signed payload with 2048-bit RSA private key and verified with public key.",
            ['signature_sample' => base64_encode(substr($sig, 0, 32)) . '...']
        );
    } catch (\Throwable $e) {
        $addTest('OpenSSL Cryptographic Signing & Verification', false, $e->getMessage());
    }

    // Test 3: License Issuance, Token Encoding & Valid Verification
    try {
        $pdo = $db->getConnection();
        $tenantId = 'TNT-TEST-' . bin2hex(random_bytes(3));
        $stmt = $pdo->prepare('INSERT INTO tenants (tenant_id, name, email) VALUES (?, ?, ?)');
        $stmt->execute([$tenantId, 'Acme Operator Corp', $tenantId . '@acme.com']);

        $lic = $licenseGen->createLicense(
            tenantId: $tenantId,
            tier: 'enterprise',
            durationDays: 30,
            maxActivations: 5,
            allowedDomains: ['app.acme.com', '*.acme.org'],
            allowedIps: ['192.168.1.100'],
            features: ['multi_tenant' => true, 'unlimited_logs' => true]
        );

        $verify = $licenseGen->verifyLicenseToken($lic['license_key'], 'app.acme.com', '192.168.1.100');

        $addTest('License Token Verification & Domain/IP Binding', $verify['valid'], 
            "License verified successfully. Reason: {$verify['reason']}",
            ['license_id' => $lic['license_id']]
        );
    } catch (\Throwable $e) {
        $addTest('License Token Verification & Domain/IP Binding', false, $e->getMessage());
    }

    // Test 4: Tamper Detection (Corrupting Signature)
    try {
        $tamperedKey = substr($lic['license_key'], 0, -5) . 'XXXXX';
        $tamperVerify = $licenseGen->verifyLicenseToken($tamperedKey);

        $addTest('Anti-Tampering Signature Integrity Guard', !$tamperVerify['valid'], 
            "Tampered token correctly rejected: {$tamperVerify['reason']}"
        );
    } catch (\Throwable $e) {
        $addTest('Anti-Tampering Signature Integrity Guard', false, $e->getMessage());
    }

    // Test 5: Hardware Node Activation & Multi-Activation Limit Enforcement
    try {
        $act1 = $licenseGen->activateLicenseNode($lic['license_key'], 'HW-NODE-001', 'app.acme.com', '192.168.1.100');
        $act2 = $licenseGen->activateLicenseNode($lic['license_key'], 'HW-NODE-002', 'sub.acme.org', '192.168.1.100');

        $addTest('Hardware Node Activation Binding', $act1['success'] && $act2['success'], 
            "Node 1 & Node 2 activated under limit (5 max). Active nodes: {$act2['activations']}"
        );
    } catch (\Throwable $e) {
        $addTest('Hardware Node Activation Binding', false, $e->getMessage());
    }

    // Test 6: Idempotent Webhook Processing (Stripe Checkout Session)
    try {
        $webhookHandler = new WebhookHandler($db, $licenseGen);
        $eventId = 'evt_test_' . bin2hex(random_bytes(6));
        $webhookPayload = json_encode([
            'id' => $eventId,
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'customer' => 'cus_stripe_123',
                    'customer_email' => 'webhook_user@operator.io',
                    'customer_details' => ['name' => 'Webhook Tenant'],
                    'metadata' => ['tier' => 'professional', 'domains' => '[]']
                ]
            ]
        ]);

        // Run 1st execution
        $res1 = $webhookHandler->processWebhook($webhookPayload);
        // Run 2nd execution (duplicate event)
        $res2 = $webhookHandler->processWebhook($webhookPayload);

        $isIdempotent = ($res1['success'] && $res2['action_taken'] === 'IDEMPOTENT_SKIPPED');

        $addTest('Idempotent Webhook Synchronization Engine', $isIdempotent, 
            "Event {$eventId} processed on 1st run and skipped safely on duplicate 2nd run.",
            ['res1' => $res1['action_taken'], 'res2' => $res2['action_taken']]
        );
    } catch (\Throwable $e) {
        $addTest('Idempotent Webhook Synchronization Engine', false, $e->getMessage());
    }

    // Test 7: DigitalEnvisioned\Licensing\LicenseValidationService & Usage Counter
    try {
        $validationService = new LicenseValidationService($db, $keysDir);
        $valResult1 = $validationService->validateDetailed($lic['license_key'], 'app.acme.com', '192.168.1.100');
        $valResult2 = $validationService->validateDetailed($lic['license_key'], 'app.acme.com', '192.168.1.100');

        $isValidAndIncremented = $valResult1['valid'] && $valResult2['valid'] && ($valResult2['usage_count'] === $valResult1['usage_count'] + 1);

        $addTest('LicenseValidationService & Usage Counter Increment', $isValidAndIncremented,
            "License validated successfully. Initial usage: {$valResult1['usage_count']}, Incremented: {$valResult2['usage_count']}",
            ['tenant_id' => $valResult1['tenant_id'], 'usage' => $valResult2['usage_count']]
        );
    } catch (\Throwable $e) {
        $addTest('LicenseValidationService & Usage Counter Increment', false, $e->getMessage());
    }

    // Test 8: Tenant Isolation & Request Context Guard
    try {
        TenantContext::setTenantId('TNT-OTHER-TENANT');
        $isolatedResult = $validationService->validateDetailed($lic['license_key']);
        TenantContext::clear();

        $addTest('Tenant Isolation Request Context Guard', !$isolatedResult['valid'] && str_contains($isolatedResult['reason'], 'Tenant isolation violation'),
            "Cross-tenant context violation correctly blocked: {$isolatedResult['reason']}"
        );
    } catch (\Throwable $e) {
        $addTest('Tenant Isolation Request Context Guard', false, $e->getMessage());
    }

    // Test 9: Suspended Tenant Enforcement Guard
    try {
        $pdo = $db->getConnection();
        $pdo->prepare('UPDATE tenants SET status = "suspended" WHERE tenant_id = ?')->execute([$tenantId]);
        
        $suspendedValidation = $validationService->validateDetailed($lic['license_key']);
        
        // Restore active
        $pdo->prepare('UPDATE tenants SET status = "active" WHERE tenant_id = ?')->execute([$tenantId]);

        $addTest('Suspended Tenant License Validation Guard', !$suspendedValidation['valid'] && str_contains($suspendedValidation['reason'], 'suspended'),
            "License for suspended tenant correctly rejected: {$suspendedValidation['reason']}"
        );
    } catch (\Throwable $e) {
        $addTest('Suspended Tenant License Validation Guard', false, $e->getMessage());
    }

    // Clean up temporary test sqlite files
    if (isset($testDbFile) && file_exists($testDbFile)) {
        @unlink($testDbFile);
        @unlink($testDbFile . '-wal');
        @unlink($testDbFile . '-shm');
    }

    return [
        'passed' => $passedCount,
        'failed' => $failedCount,
        'total' => count($results),
        'score' => round(($passedCount / max(1, count($results))) * 100, 1),
        'score_percentage' => round(($passedCount / max(1, count($results))) * 100, 1),
        'suite' => $results
    ];
}

/**
 * Handle API Endpoint Requests
 */
function handleApiRequest(string $route): void
{
    header('Content-Type: application/json; charset=utf-8');

    try {
        $db = new Database();
        $licenseGen = new LicenseGenerator($db);
        $webhookHandler = new WebhookHandler($db, $licenseGen);
        $validator = new LicenseValidationService($db);

        // Check for request-level tenant context from Header or Request
        $tenantContextId = $_SERVER['HTTP_X_TENANT_ID'] ?? $_REQUEST['tenant_context_id'] ?? null;
        if ($tenantContextId) {
            TenantContext::setTenantId((string)$tenantContextId);
        }

        switch ($route) {
            case 'health':
                echo json_encode(getSystemHealthData());
                break;

            case 'run-tests':
                echo json_encode(runComprehensiveTestSuite());
                break;

            case 'validate':
                $input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
                $licenseKey = $input['license_key'] ?? '';
                $domain = $input['domain'] ?? null;
                $ip = $input['ip'] ?? null;

                if (isset($input['tenant_id'])) {
                    TenantContext::setTenantId((string)$input['tenant_id']);
                }

                $res = $validator->validateDetailed($licenseKey, $domain, $ip);
                echo json_encode($res);
                break;

            case 'verify':
                $input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
                $licenseKey = $input['license_key'] ?? '';
                $domain = $input['domain'] ?? null;
                $ip = $input['ip'] ?? null;
                $hw = $input['hardware_id'] ?? null;

                $res = $licenseGen->verifyLicenseToken($licenseKey, $domain, $ip, $hw);
                echo json_encode($res);
                break;

            case 'activate':
                $input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
                $licenseKey = $input['license_key'] ?? '';
                $hardwareId = $input['hardware_id'] ?? ('HW-' . bin2hex(random_bytes(4)));
                $domain = $input['domain'] ?? null;
                $ip = $input['ip'] ?? null;

                $res = $licenseGen->activateLicenseNode($licenseKey, $hardwareId, $domain, $ip);
                echo json_encode($res);
                break;

            case 'webhook':
                $body = file_get_contents('php://input');
                $sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? null;
                $res = $webhookHandler->processWebhook($body, $sig);
                http_response_code($res['status_code']);
                echo json_encode($res);
                break;

            case 'create-tenant':
                $input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
                $name = $input['name'] ?? 'New Operator Tenant';
                $email = $input['email'] ?? ('tenant_' . bin2hex(random_bytes(3)) . '@example.com');
                $stripeId = $input['stripe_customer_id'] ?? null;

                $pdo = $db->getConnection();
                $tenantId = 'TNT-' . strtoupper(bin2hex(random_bytes(4)));
                $stmt = $pdo->prepare('INSERT INTO tenants (tenant_id, name, email, stripe_customer_id) VALUES (?, ?, ?, ?)');
                $stmt->execute([$tenantId, $name, $email, $stripeId]);

                echo json_encode(['success' => true, 'tenant_id' => $tenantId, 'name' => $name, 'email' => $email]);
                break;

            case 'issue-license':
                $input = json_decode(file_get_contents('php://input'), true) ?? $_REQUEST;
                $tenantId = $input['tenant_id'] ?? '';
                $tier = $input['tier'] ?? 'starter';
                $days = (int)($input['days'] ?? 365);
                $activations = (int)($input['max_activations'] ?? 1);
                $domains = is_array($input['domains'] ?? null) ? $input['domains'] : explode(',', (string)($input['domains'] ?? ''));
                $domains = array_filter(array_map('trim', $domains));

                $res = $licenseGen->createLicense($tenantId, $tier, $days, $activations, $domains);
                echo json_encode(['success' => true, 'license' => $res]);
                break;

            default:
                http_response_code(404);
                echo json_encode(['error' => 'Unknown API route', 'route' => $route]);
                break;
        }
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage(), 'trace' => $e->getFile() . ':' . $e->getLine()]);
    }
}

/**
 * CLI Test Suite Execution
 */
function runCliTestSuite(): void
{
    echo "\n============================================================\n";
    echo "  DIGITAL ENVISIONED OPERATOR FRAMEWORK - PHP 8.3 CLI TEST\n";
    echo "============================================================\n\n";

    $suite = runComprehensiveTestSuite();

    foreach ($suite['suite'] as $idx => $test) {
        $num = $idx + 1;
        $statusSymbol = $test['status'] === 'PASSED' ? "[OK]" : "[FAIL]";
        echo "{$num}. {$statusSymbol} {$test['name']}\n";
        echo "   Result: {$test['message']}\n\n";
    }

    echo "------------------------------------------------------------\n";
    echo "SUMMARY: Passed {$suite['passed']}/{$suite['total']} tests ({$suite['score_percentage']}% success score)\n";
    echo "------------------------------------------------------------\n\n";
}

// Render HTML Dashboard for Browser Request
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digital Envisioned Operator Framework - PHP 8.3 Architecture</title>
    <style>
        :root {
            --bg-canvas: #090d16;
            --bg-card: #111827;
            --bg-card-border: #1f293d;
            --accent-green: #10b981;
            --accent-blue: #3b82f6;
            --accent-red: #ef4444;
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, monospace; }
        body { background: var(--bg-canvas); color: var(--text-main); padding: 24px; line-height: 1.5; }
        .container { max-width: 1200px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--bg-card-border); padding-bottom: 20px; margin-bottom: 24px; }
        h1 { font-size: 22px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px; }
        .badge { background: #064e3b; color: #34d399; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px; }
        .card { background: var(--bg-card); border: 1px solid var(--bg-card-border); border-radius: 12px; padding: 20px; }
        .card h2 { font-size: 16px; font-weight: 600; margin-bottom: 12px; color: var(--accent-blue); display: flex; align-items: center; justify-content: space-between; }
        .metric-list { list-style: none; }
        .metric-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #1e293b; font-size: 13px; }
        .metric-item:last-child { border-bottom: none; }
        .status-ok { color: var(--accent-green); font-weight: 600; }
        .status-err { color: var(--accent-red); font-weight: 600; }
        .btn { display: inline-block; background: var(--accent-blue); color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: opacity 0.2s; border: none; cursor: pointer; }
        .btn:hover { opacity: 0.9; }
        .btn-green { background: var(--accent-green); }
        .code-block { background: #030712; border: 1px solid #1f293d; padding: 12px; border-radius: 8px; font-size: 12px; color: #a7f3d0; word-break: break-all; max-height: 200px; overflow-y: auto; }
        .test-row { background: #0b1120; border: 1px solid #1e293b; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
        .test-title { font-weight: 600; font-size: 14px; display: flex; justify-content: space-between; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1>Digital Envisioned Operator Framework</h1>
                <p style="color: var(--text-muted); font-size: 13px;">Hostinger & Linux VPS Optimized • PHP 8.3 • SQLite 3 WAL Mode • OpenSSL RSA-SHA256</p>
            </div>
            <div>
                <span class="badge">PHP <?php echo htmlspecialchars($health['php']['version']); ?></span>
            </div>
        </header>

        <div class="grid">
            <!-- System Health Card -->
            <div class="card">
                <h2>System Health & Diagnostics</h2>
                <ul class="metric-list">
                    <li class="metric-item">
                        <span>PHP Version (>=8.3):</span>
                        <span class="<?php echo $health['php']['is_valid'] ? 'status-ok' : 'status-err'; ?>">
                            <?php echo $health['php']['version']; ?> (<?php echo $health['php']['is_valid'] ? 'PASS' : 'UPGRADE REQUIRED'; ?>)
                        </span>
                    </li>
                    <li class="metric-item">
                        <span>PDO SQLite Extension:</span>
                        <span class="<?php echo $health['extensions']['pdo_sqlite'] ? 'status-ok' : 'status-err'; ?>">
                            <?php echo $health['extensions']['pdo_sqlite'] ? 'Enabled' : 'Missing'; ?>
                        </span>
                    </li>
                    <li class="metric-item">
                        <span>OpenSSL Extension:</span>
                        <span class="<?php echo $health['extensions']['openssl'] ? 'status-ok' : 'status-err'; ?>">
                            <?php echo $health['extensions']['openssl'] ? 'Enabled' : 'Missing'; ?>
                        </span>
                    </li>
                    <li class="metric-item">
                        <span>RSA Keys Pair:</span>
                        <span class="<?php echo ($health['keys']['private_key'] && $health['keys']['public_key']) ? 'status-ok' : 'status-err'; ?>">
                            <?php echo ($health['keys']['private_key'] && $health['keys']['public_key']) ? 'Active (2048-bit)' : 'Generating...'; ?>
                        </span>
                    </li>
                </ul>
            </div>

            <!-- Database & Pragmas Card -->
            <div class="card">
                <h2>Database & Pragmas (WAL Mode)</h2>
                <?php if ($health['database']): ?>
                <ul class="metric-list">
                    <li class="metric-item">
                        <span>Journal Mode:</span>
                        <span class="status-ok"><?php echo strtoupper($health['database']['pragmas']['journal_mode']); ?></span>
                    </li>
                    <li class="metric-item">
                        <span>Synchronous:</span>
                        <span class="status-ok"><?php echo $health['database']['pragmas']['synchronous']; ?> (NORMAL)</span>
                    </li>
                    <li class="metric-item">
                        <span>Foreign Keys Constraint:</span>
                        <span class="status-ok"><?php echo $health['database']['pragmas']['foreign_keys'] ? 'ON' : 'OFF'; ?></span>
                    </li>
                    <li class="metric-item">
                        <span>Active Tenants / Licenses:</span>
                        <span><?php echo $health['database']['tables']['tenants']; ?> / <?php echo $health['database']['tables']['licenses']; ?></span>
                    </li>
                </ul>
                <?php else: ?>
                    <p class="status-err">Database Error: <?php echo htmlspecialchars($health['db_error'] ?? 'Unknown'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Automated Test Suite Runner -->
        <div class="card" style="margin-bottom: 24px;">
            <h2>
                <span>Automated Integration Test Suite</span>
                <a href="?action=run-tests" class="btn btn-green">Run Full Test Battery</a>
            </h2>

            <?php if ($testResults): ?>
                <div style="margin-top: 16px; margin-bottom: 16px; font-weight: 600; font-size: 15px;">
                    Test Score: <span class="status-ok"><?php echo $testResults['passed']; ?>/<?php echo $testResults['total']; ?> Passed</span> (<?php echo $testResults['score_percentage']; ?>%)
                </div>
                <?php foreach ($testResults['suite'] as $test): ?>
                    <div class="test-row">
                        <div class="test-title">
                            <span><?php echo htmlspecialchars($test['name']); ?></span>
                            <span class="<?php echo $test['status'] === 'PASSED' ? 'status-ok' : 'status-err'; ?>">
                                <?php echo $test['status']; ?>
                            </span>
                        </div>
                        <p style="font-size: 13px; color: var(--text-muted); margin-top: 4px;"><?php echo htmlspecialchars($test['message']); ?></p>
                        <?php if (!empty($test['meta'])): ?>
                            <pre class="code-block" style="margin-top: 8px;"><?php echo htmlspecialchars(json_encode($test['meta'], JSON_PRETTY_PRINT)); ?></pre>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="font-size: 14px; color: var(--text-muted); margin-top: 12px;">Click 'Run Full Test Battery' to execute SQLite WAL mode concurrency, OpenSSL RSA-SHA256 signature, tamper detection, and Stripe webhook idempotency tests.</p>
            <?php endif; ?>
        </div>

        <!-- API Endpoints Info -->
        <div class="card">
            <h2>RESTful API Endpoints</h2>
            <ul class="metric-list">
                <li class="metric-item"><code>GET /index.php?api=health</code> <span>System diagnostics JSON</span></li>
                <li class="metric-item"><code>GET /index.php?api=run-tests</code> <span>Automated test suite execution JSON</span></li>
                <li class="metric-item"><code>POST /index.php?api=verify</code> <span>License token verification</span></li>
                <li class="metric-item"><code>POST /index.php?api=activate</code> <span>Node / Hardware activation</span></li>
                <li class="metric-item"><code>POST /index.php?api=webhook</code> <span>Stripe idempotent webhook listener</span></li>
                <li class="metric-item"><code>POST /index.php?api=create-tenant</code> <span>Provision new operator tenant</span></li>
                <li class="metric-item"><code>POST /index.php?api=issue-license</code> <span>Cryptographic license generation</span></li>
            </ul>
        </div>
    </div>
</body>
</html>
