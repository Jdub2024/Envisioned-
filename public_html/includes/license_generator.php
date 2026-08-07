<?php
declare(strict_types=1);

namespace DigitalEnvisioned\Licensing;

use PDO;
use Exception;
use RuntimeException;
use InvalidArgumentException;

/**
 * High-Security Cryptographic Licensing Engine
 * Uses OpenSSL Asymmetric RSA-SHA256 Digital Signatures for tamper-proof offline & online verification.
 */
class LicenseGenerator
{
    private Database $db;
    private string $privateKeyPath;
    private string $publicKeyPath;

    public function __construct(?Database $db = null, ?string $keysDir = null)
    {
        $this->db = $db ?? new Database();
        
        $keysDir = $keysDir ?? __DIR__ . '/../keys';
        $this->privateKeyPath = $keysDir . '/private.pem';
        $this->publicKeyPath = $keysDir . '/public.pem';

        $this->ensureKeyPairExists($keysDir);
    }

    /**
     * Auto-generate OpenSSL RSA 2048-bit Key Pair if missing
     */
    public function ensureKeyPairExists(string $keysDir): void
    {
        if (!is_dir($keysDir)) {
            if (!mkdir($keysDir, 0700, true) && !is_dir($keysDir)) {
                throw new RuntimeException("Failed to create keys directory: {$keysDir}");
            }
        }

        if (!file_exists($this->privateKeyPath) || !file_exists($this->publicKeyPath)) {
            $config = [
                "digest_alg" => "sha256",
                "private_key_bits" => 2048,
                "private_key_type" => OPENSSL_KEYTYPE_RSA,
            ];

            $res = openssl_pkey_new($config);
            if ($res === false) {
                // Fallback attempt without config if default config missing
                $res = openssl_pkey_new();
                if ($res === false) {
                    throw new RuntimeException("OpenSSL key pair generation failed: " . openssl_error_string());
                }
            }

            // Export Private Key
            openssl_pkey_export($res, $privateKeyPem);
            file_put_contents($this->privateKeyPath, $privateKeyPem);
            chmod($this->privateKeyPath, 0600);

            // Export Public Key
            $keyDetails = openssl_pkey_get_details($res);
            if (!$keyDetails || !isset($keyDetails['key'])) {
                throw new RuntimeException("Failed to extract OpenSSL public key details.");
            }
            file_put_contents($this->publicKeyPath, $keyDetails['key']);
            chmod($this->publicKeyPath, 0644);
        }
    }

    /**
     * Issue a cryptographically signed license for a tenant
     *
     * @param string $tenantId
     * @param string $tier ('starter'|'professional'|'enterprise'|'custom')
     * @param int $durationDays
     * @param int $maxActivations
     * @param array<string> $allowedDomains
     * @param array<string> $allowedIps
     * @param array<string, mixed> $features
     * @return array{license_id: string, license_key: string, signature: string, payload: array<string, mixed>}
     */
    public function createLicense(
        string $tenantId,
        string $tier = 'starter',
        int $durationDays = 365,
        int $maxActivations = 1,
        array $allowedDomains = [],
        array $allowedIps = [],
        array $features = []
    ): array {
        $pdo = $this->db->getConnection();

        // Ensure tenant exists
        $stmt = $pdo->prepare('SELECT id, status FROM tenants WHERE tenant_id = ?');
        $stmt->execute([$tenantId]);
        $tenant = $stmt->fetch();

        if (!$tenant) {
            throw new InvalidArgumentException("Tenant ID '{$tenantId}' does not exist.");
        }
        if ($tenant['status'] !== 'active') {
            throw new RuntimeException("Cannot issue license for inactive/suspended tenant '{$tenantId}'.");
        }

        $licenseId = 'LIC-' . strtoupper(bin2hex(random_bytes(6)));
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $expiresAt = $now->modify("+{$durationDays} days");

        $payload = [
            'license_id'      => $licenseId,
            'tenant_id'       => $tenantId,
            'tier'            => $tier,
            'max_activations' => $maxActivations,
            'allowed_domains' => array_values(array_unique($allowedDomains)),
            'allowed_ips'     => array_values(array_unique($allowedIps)),
            'features'        => $features,
            'created_at'      => $now->format(\DateTimeInterface::ATOM),
            'expires_at'      => $expiresAt->format(\DateTimeInterface::ATOM),
            'nonce'           => bin2hex(random_bytes(8)),
        ];

        // Canonical JSON string for signature
        $canonicalJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($canonicalJson === false) {
            throw new RuntimeException("Failed to encode license payload JSON.");
        }

        $signature = $this->signData($canonicalJson);

        // License Token format: DEOF.<Base64Payload>.<Base64Signature>
        $encodedPayload = rtrim(strtr(base64_encode($canonicalJson), '+/', '-_'), '=');
        $encodedSignature = rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
        $licenseKey = "DEOF.{$encodedPayload}.{$encodedSignature}";

        // Persist license to Database
        $stmt = $pdo->prepare('
            INSERT INTO licenses (
                license_id, tenant_id, tier, max_activations,
                allowed_domains, allowed_ips, features,
                license_key, signature, status, expires_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');

        $stmt->execute([
            $licenseId,
            $tenantId,
            $tier,
            $maxActivations,
            json_encode($payload['allowed_domains']),
            json_encode($payload['allowed_ips']),
            json_encode($payload['features']),
            $licenseKey,
            base64_encode($signature),
            'active',
            $expiresAt->format('Y-m-d H:i:s'),
        ]);

        // Audit Trail
        $this->logAudit('LICENSE_CREATED', 'license', $licenseId, [
            'tenant_id' => $tenantId,
            'tier' => $tier,
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ]);

        return [
            'license_id'  => $licenseId,
            'license_key' => $licenseKey,
            'signature'   => base64_encode($signature),
            'payload'     => $payload,
        ];
    }

    /**
     * Sign string payload with RSA Private Key
     */
    public function signData(string $data): string
    {
        $privateKeyPem = file_get_contents($this->privateKeyPath);
        if ($privateKeyPem === false) {
            throw new RuntimeException("Unable to read private key at {$this->privateKeyPath}");
        }

        $privateKey = openssl_pkey_get_private($privateKeyPem);
        if ($privateKey === false) {
            throw new RuntimeException("Invalid OpenSSL private key: " . openssl_error_string());
        }

        $signed = openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (!$signed) {
            throw new RuntimeException("Failed to sign license data: " . openssl_error_string());
        }

        return $signature;
    }

    /**
     * Verify license signature using RSA Public Key (Offline or Online capable)
     *
     * @param string $data Canonical JSON payload
     * @param string $rawSignature Binary signature bytes
     * @return bool
     */
    public function verifySignature(string $data, string $rawSignature): bool
    {
        $publicKeyPem = file_get_contents($this->publicKeyPath);
        if ($publicKeyPem === false) {
            throw new RuntimeException("Unable to read public key at {$this->publicKeyPath}");
        }

        $publicKey = openssl_pkey_get_public($publicKeyPem);
        if ($publicKey === false) {
            throw new RuntimeException("Invalid OpenSSL public key: " . openssl_error_string());
        }

        $result = openssl_verify($data, $rawSignature, $publicKey, OPENSSL_ALGO_SHA256);
        return $result === 1;
    }

    /**
     * Comprehensive License Verification (Cryptographic + Constraints + Database)
     *
     * @param string $licenseKey
     * @param string|null $requestDomain
     * @param string|null $requestIp
     * @param string|null $hardwareId
     * @return array{valid: bool, reason: string, payload: array<string, mixed>|null}
     */
    public function verifyLicenseToken(
        string $licenseKey,
        ?string $requestDomain = null,
        ?string $requestIp = null,
        ?string $hardwareId = null
    ): array {
        $parts = explode('.', $licenseKey);
        if (count($parts) !== 3 || $parts[0] !== 'DEOF') {
            return ['valid' => false, 'reason' => 'Invalid license token format', 'payload' => null];
        }

        $jsonString = base64_decode(strtr($parts[1], '-_', '+/'));
        $signatureBytes = base64_decode(strtr($parts[2], '-_', '+/'));

        if ($jsonString === false || $signatureBytes === false) {
            return ['valid' => false, 'reason' => 'Base64 decoding failed', 'payload' => null];
        }

        // 1. Cryptographic Signature Validation
        if (!$this->verifySignature($jsonString, $signatureBytes)) {
            return ['valid' => false, 'reason' => 'Cryptographic signature mismatch (License Tampered)', 'payload' => null];
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($jsonString, true);
        if (!is_array($payload)) {
            return ['valid' => false, 'reason' => 'Malformed JSON payload in license', 'payload' => null];
        }

        // 2. Expiration Check
        $expiresAt = new \DateTimeImmutable($payload['expires_at'] ?? '1970-01-01');
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($now > $expiresAt) {
            return ['valid' => false, 'reason' => 'License has expired', 'payload' => $payload];
        }

        // 3. Allowed Domains Constraint
        if ($requestDomain !== null && !empty($payload['allowed_domains'])) {
            $matchedDomain = false;
            foreach ($payload['allowed_domains'] as $allowed) {
                if ($this->matchDomainPattern($requestDomain, $allowed)) {
                    $matchedDomain = true;
                    break;
                }
            }
            if (!$matchedDomain) {
                return ['valid' => false, 'reason' => "Domain '{$requestDomain}' is not authorized for this license", 'payload' => $payload];
            }
        }

        // 4. Allowed IPs Constraint
        if ($requestIp !== null && !empty($payload['allowed_ips'])) {
            if (!in_array($requestIp, $payload['allowed_ips'], true) && !in_array('*', $payload['allowed_ips'], true)) {
                return ['valid' => false, 'reason' => "IP Address '{$requestIp}' is not authorized for this license", 'payload' => $payload];
            }
        }

        // 5. Database Status Check
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare('SELECT status FROM licenses WHERE license_id = ?');
        $stmt->execute([$payload['license_id']]);
        $dbStatus = $stmt->fetchColumn();

        if ($dbStatus && $dbStatus !== 'active') {
            return ['valid' => false, 'reason' => "License is {$dbStatus} in central database", 'payload' => $payload];
        }

        return ['valid' => true, 'reason' => 'License is active and valid', 'payload' => $payload];
    }

    /**
     * Activate license on a node (Hardware / Domain binding)
     */
    public function activateLicenseNode(
        string $licenseKey,
        string $hardwareId,
        ?string $domain = null,
        ?string $ipAddress = null
    ): array {
        $verification = $this->verifyLicenseToken($licenseKey, $domain, $ipAddress, $hardwareId);
        if (!$verification['valid']) {
            return ['success' => false, 'message' => $verification['reason']];
        }

        $payload = $verification['payload'];
        $licenseId = $payload['license_id'];
        $tenantId = $payload['tenant_id'];
        $maxActivations = (int)$payload['max_activations'];

        $pdo = $this->db->getConnection();

        // Check existing activation for hardware_id and tenant_id
        $stmt = $pdo->prepare('SELECT id, is_active FROM license_activations WHERE license_id = ? AND tenant_id = ? AND hardware_id = ?');
        $stmt->execute([$licenseId, $tenantId, $hardwareId]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['is_active'] == 1) {
                // Update last check-in
                $update = $pdo->prepare('UPDATE license_activations SET last_check_in = CURRENT_TIMESTAMP, domain = ?, ip_address = ? WHERE id = ? AND tenant_id = ?');
                $update->execute([$domain, $ipAddress, $existing['id'], $tenantId]);
                return ['success' => true, 'message' => 'Node re-validated successfully.', 'activation_id' => $existing['id']];
            } else {
                // Re-activate
                $update = $pdo->prepare('UPDATE license_activations SET is_active = 1, last_check_in = CURRENT_TIMESTAMP, domain = ?, ip_address = ? WHERE id = ? AND tenant_id = ?');
                $update->execute([$domain, $ipAddress, $existing['id'], $tenantId]);
                return ['success' => true, 'message' => 'Node re-activated.', 'activation_id' => $existing['id']];
            }
        }

        // Count current active nodes for this tenant license
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM license_activations WHERE license_id = ? AND tenant_id = ? AND is_active = 1');
        $countStmt->execute([$licenseId, $tenantId]);
        $activeCount = (int)$countStmt->fetchColumn();

        if ($activeCount >= $maxActivations) {
            return [
                'success' => false,
                'message' => "Maximum activations limit reached ({$activeCount}/{$maxActivations}). Deactivate an existing node first.",
            ];
        }

        // Insert new activation record with tenant_id
        $ins = $pdo->prepare('
            INSERT INTO license_activations (license_id, tenant_id, hardware_id, domain, ip_address, is_active)
            VALUES (?, ?, ?, ?, ?, 1)
        ');
        $ins->execute([$licenseId, $tenantId, $hardwareId, $domain, $ipAddress]);
        $actId = (int)$pdo->lastInsertId();

        $this->logAudit('NODE_ACTIVATED', 'activation', (string)$actId, [
            'tenant_id' => $tenantId,
            'license_id' => $licenseId,
            'hardware_id' => $hardwareId,
            'domain' => $domain,
        ]);

        return [
            'success'       => true,
            'message'       => 'Node activated successfully.',
            'activation_id' => $actId,
            'activations'   => ($activeCount + 1) . '/' . $maxActivations,
        ];
    }

    /**
     * Revoke or modify license status
     */
    public function updateLicenseStatus(string $licenseId, string $status): bool
    {
        $allowed = ['active', 'expired', 'revoked', 'suspended'];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException("Invalid status: {$status}");
        }

        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare('UPDATE licenses SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE license_id = ?');
        $stmt->execute([$status, $licenseId]);

        $this->logAudit('STATUS_UPDATED', 'license', $licenseId, ['new_status' => $status]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Wildcard domain matching helper (e.g., *.example.com matches sub.example.com)
     */
    private function matchDomainPattern(string $domain, string $pattern): bool
    {
        if ($pattern === '*' || $domain === $pattern) {
            return true;
        }

        if (str_starts_with($pattern, '*.')) {
            $suffix = substr($pattern, 2);
            return $domain === $suffix || str_ends_with($domain, '.' . $suffix);
        }

        return false;
    }

    /**
     * Log event to audit_trail table
     *
     * @param string $action
     * @param string $entityType
     * @param string $entityId
     * @param array<string, mixed> $details
     */
    private function logAudit(string $action, string $entityType, string $entityId, array $details = []): void
    {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare('
                INSERT INTO audit_trail (action, entity_type, entity_id, details, ip_address)
                VALUES (?, ?, ?, ?, ?)
            ');
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt->execute([$action, $entityType, $entityId, json_encode($details), $ip]);
        } catch (Exception) {
            // Ignore audit log failure during standalone tests
        }
    }
}
