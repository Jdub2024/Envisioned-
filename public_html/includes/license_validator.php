<?php
declare(strict_types=1);

namespace DigitalEnvisioned\Licensing;

use PDO;
use Exception;
use RuntimeException;
use InvalidArgumentException;

/**
 * DigitalEnvisioned\Licensing\LicenseValidationService
 * Cryptographic & Tenant-Isolated License Validation Service
 */
class LicenseValidationService
{
    private Database $db;
    private string $publicKeyPath;

    public function __construct(?Database $db = null, ?string $keysDir = null)
    {
        $this->db = $db ?? new Database();
        $keysDir = $keysDir ?? __DIR__ . '/../keys';
        $this->publicKeyPath = $keysDir . '/public.pem';
        
        // Ensure keys exist via LicenseGenerator
        $gen = new LicenseGenerator($this->db, $keysDir);
    }

    /**
     * Validate a license key and return a boolean indicating its validity.
     * Checks cryptographic signature, expiration, revoked status, tenant suspension,
     * enforces tenant isolation, and increments usage counter on success.
     *
     * @param string $licenseKey
     * @param string|null $domain
     * @param string|null $ip
     * @return bool
     */
    public function validate(string $licenseKey, ?string $domain = null, ?string $ip = null): bool
    {
        $result = $this->validateDetailed($licenseKey, $domain, $ip);
        return $result['valid'];
    }

    /**
     * Detailed validation returning structured diagnostics breakdown
     *
     * @param string $licenseKey
     * @param string|null $domain
     * @param string|null $ip
     * @return array{valid: bool, reason: string, tenant_id: string|null, payload: array<string, mixed>|null, usage_count: int}
     */
    public function validateDetailed(string $licenseKey, ?string $domain = null, ?string $ip = null): array
    {
        $licenseKey = trim($licenseKey);
        $parts = explode('.', $licenseKey);
        if (count($parts) !== 3 || $parts[0] !== 'DEOF') {
            return [
                'valid' => false,
                'reason' => 'Invalid license token format. Expected DEOF.<Payload>.<Signature>',
                'tenant_id' => null,
                'payload' => null,
                'usage_count' => 0
            ];
        }

        $jsonString = base64_decode(strtr($parts[1], '-_', '+/'));
        $signatureBytes = base64_decode(strtr($parts[2], '-_', '+/'));

        if ($jsonString === false || $signatureBytes === false) {
            return [
                'valid' => false,
                'reason' => 'Base64 payload or signature decoding failed',
                'tenant_id' => null,
                'payload' => null,
                'usage_count' => 0
            ];
        }

        // 1. Cryptographic Signature Validation using Public Key
        if (!$this->verifySignature($jsonString, $signatureBytes)) {
            return [
                'valid' => false,
                'reason' => 'Cryptographic signature mismatch (License token tampered or forged)',
                'tenant_id' => null,
                'payload' => null,
                'usage_count' => 0
            ];
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($jsonString, true);
        if (!is_array($payload) || !isset($payload['license_id'], $payload['tenant_id'], $payload['expires_at'])) {
            return [
                'valid' => false,
                'reason' => 'Malformed license token payload',
                'tenant_id' => null,
                'payload' => null,
                'usage_count' => 0
            ];
        }

        $tenantId = (string)$payload['tenant_id'];
        $licenseId = (string)$payload['license_id'];

        // Enforce request-level Tenant Context isolation if active
        $contextTenant = TenantContext::getTenantId();
        if ($contextTenant !== null && $contextTenant !== '' && $contextTenant !== $tenantId) {
            return [
                'valid' => false,
                'reason' => "Tenant isolation violation: License belongs to tenant '{$tenantId}' but active context is '{$contextTenant}'",
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'usage_count' => 0
            ];
        }

        // 2. Expiration Date Verification
        try {
            $expiresAt = new \DateTimeImmutable($payload['expires_at'], new \DateTimeZone('UTC'));
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            if ($now > $expiresAt) {
                return [
                    'valid' => false,
                    'reason' => 'License has expired (Expiration: ' . $expiresAt->format('Y-m-d H:i:s UTC') . ')',
                    'tenant_id' => $tenantId,
                    'payload' => $payload,
                    'usage_count' => 0
                ];
            }
        } catch (\Throwable $e) {
            return [
                'valid' => false,
                'reason' => 'Invalid expiration date timestamp in license payload',
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'usage_count' => 0
            ];
        }

        // 3. Domain Constraints
        if ($domain !== null && $domain !== '' && !empty($payload['allowed_domains'])) {
            $domainMatched = false;
            foreach ($payload['allowed_domains'] as $pattern) {
                if ($pattern === '*' || $domain === $pattern || (str_starts_with($pattern, '*.') && (str_ends_with($domain, substr($pattern, 2)) || $domain === substr($pattern, 2)))) {
                    $domainMatched = true;
                    break;
                }
            }
            if (!$domainMatched) {
                return [
                    'valid' => false,
                    'reason' => "Domain '{$domain}' is not authorized for this license key",
                    'tenant_id' => $tenantId,
                    'payload' => $payload,
                    'usage_count' => 0
                ];
            }
        }

        // 4. IP Address Constraints
        if ($ip !== null && $ip !== '' && !empty($payload['allowed_ips'])) {
            if (!in_array($ip, $payload['allowed_ips'], true) && !in_array('*', $payload['allowed_ips'], true)) {
                return [
                    'valid' => false,
                    'reason' => "IP address '{$ip}' is not authorized for this license key",
                    'tenant_id' => $tenantId,
                    'payload' => $payload,
                    'usage_count' => 0
                ];
            }
        }

        // 5. Database Verification: Check license status AND tenant status (scoped to tenant)
        $pdo = $this->db->getConnection();
        
        $stmt = $pdo->prepare('
            SELECT l.status AS license_status, l.usage_count, t.status AS tenant_status
            FROM licenses l
            JOIN tenants t ON l.tenant_id = t.tenant_id
            WHERE l.license_id = ? AND l.tenant_id = ?
        ');
        $stmt->execute([$licenseId, $tenantId]);
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'valid' => false,
                'reason' => 'License or tenant record not found in database',
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'usage_count' => 0
            ];
        }

        // Check if license is revoked / suspended / expired
        if ($row['license_status'] !== 'active') {
            return [
                'valid' => false,
                'reason' => "License status is '{$row['license_status']}' in database",
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'usage_count' => (int)($row['usage_count'] ?? 0)
            ];
        }

        // Check if associated tenant is suspended / cancelled
        if (in_array($row['tenant_status'], ['suspended', 'cancelled'], true)) {
            return [
                'valid' => false,
                'reason' => "Associated tenant '{$tenantId}' is currently {$row['tenant_status']}",
                'tenant_id' => $tenantId,
                'payload' => $payload,
                'usage_count' => (int)($row['usage_count'] ?? 0)
            ];
        }

        // 6. Increment usage counter on successful validation
        $currentCount = (int)($row['usage_count'] ?? 0);
        $newUsageCount = $currentCount + 1;

        $incStmt = $pdo->prepare('
            UPDATE licenses
            SET usage_count = usage_count + 1, updated_at = CURRENT_TIMESTAMP
            WHERE license_id = ? AND tenant_id = ?
        ');
        $incStmt->execute([$licenseId, $tenantId]);

        // Audit log (Tenant Isolated)
        $this->logAudit('LICENSE_VALIDATED', 'license', $licenseId, $tenantId, [
            'domain' => $domain,
            'ip' => $ip,
            'usage_count' => $newUsageCount,
        ]);

        return [
            'valid' => true,
            'reason' => 'License is cryptographically verified, active, and tenant authorized.',
            'tenant_id' => $tenantId,
            'payload' => $payload,
            'usage_count' => $newUsageCount
        ];
    }

    /**
     * Verify raw payload data against OpenSSL RSA Public Key
     */
    public function verifySignature(string $data, string $rawSignature): bool
    {
        if (!file_exists($this->publicKeyPath)) {
            throw new RuntimeException("Public key file missing at {$this->publicKeyPath}");
        }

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

    private function logAudit(string $action, string $entityType, string $entityId, string $tenantId, array $details = []): void
    {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare('
                INSERT INTO audit_trail (action, entity_type, entity_id, tenant_id, details, ip_address)
                VALUES (?, ?, ?, ?, ?, ?)
            ');
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $stmt->execute([$action, $entityType, $entityId, $tenantId, json_encode($details), $ip]);
        } catch (Exception) {
            // Ignore audit log error in sandbox
        }
    }
}
