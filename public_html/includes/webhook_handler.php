<?php
declare(strict_types=1);

namespace DigitalEnvisioned\Licensing;

use PDO;
use Exception;
use RuntimeException;
use InvalidArgumentException;

/**
 * Idempotent Webhook Synchronization & Ingestion Handler
 * Integrates with Stripe / External Payment Gateways for automated lifecycle state updates.
 */
class WebhookHandler
{
    private Database $db;
    private LicenseGenerator $licenseGen;
    private ?string $webhookSecret;

    public function __construct(?Database $db = null, ?LicenseGenerator $licenseGen = null, ?string $webhookSecret = null)
    {
        $this->db = $db ?? new Database();
        $this->licenseGen = $licenseGen ?? new LicenseGenerator($this->db);
        $this->webhookSecret = $webhookSecret ?? ($_ENV['STRIPE_WEBHOOK_SECRET'] ?? 'whsec_test_secret_key_123');
    }

    /**
     * Process raw incoming webhook payload with strict idempotency check
     *
     * @param string $rawBody
     * @param string|null $signatureHeader
     * @return array{success: bool, status_code: int, message: string, event_id: string|null, action_taken: string}
     */
    public function processWebhook(string $rawBody, ?string $signatureHeader = null): array
    {
        /** @var array<string, mixed>|null $event */
        $event = json_decode($rawBody, true);
        if (!is_array($event) || !isset($event['id'], $event['type'], $event['data']['object'])) {
            return [
                'success'      => false,
                'status_code'  => 400,
                'message'      => 'Invalid JSON payload structure or missing required event fields.',
                'event_id'     => null,
                'action_taken' => 'REJECTED_MALFORMED',
            ];
        }

        $eventId = (string)$event['id'];
        $eventType = (string)$event['type'];
        $objectData = (array)$event['data']['object'];

        // Optional HMAC Signature check if header provided
        if ($signatureHeader !== null && !$this->verifyStripeSignature($rawBody, $signatureHeader, $this->webhookSecret)) {
            return [
                'success'      => false,
                'status_code'  => 401,
                'message'      => 'Webhook HMAC signature verification failed.',
                'event_id'     => $eventId,
                'action_taken' => 'REJECTED_UNAUTHORIZED',
            ];
        }

        // 1. Idempotency Check: Query webhook_logs for previous execution
        $pdo = $this->db->getConnection();
        $stmt = $pdo->prepare('SELECT id, status FROM webhook_logs WHERE event_id = ?');
        $stmt->execute([$eventId]);
        $existingLog = $stmt->fetch();

        if ($existingLog) {
            return [
                'success'      => true,
                'status_code'  => 200,
                'message'      => 'Webhook event already processed previously (Idempotent bypass).',
                'event_id'     => $eventId,
                'action_taken' => 'IDEMPOTENT_SKIPPED',
            ];
        }

        // 2. Atomic Transaction Execution
        try {
            return $this->db->transaction(function (PDO $txPdo) use ($eventId, $eventType, $objectData, $rawBody): array {
                // Pre-log event
                $logStmt = $txPdo->prepare('
                    INSERT INTO webhook_logs (event_id, event_type, payload, status)
                    VALUES (?, ?, ?, "processed")
                ');
                $logStmt->execute([$eventId, $eventType, $rawBody]);

                $actionResult = $this->routeEvent($eventType, $objectData, $txPdo);

                return [
                    'success'      => true,
                    'status_code'  => 200,
                    'message'      => 'Webhook event processed successfully.',
                    'event_id'     => $eventId,
                    'action_taken' => $actionResult,
                ];
            });
        } catch (\Throwable $e) {
            // Log failed status
            try {
                $failStmt = $pdo->prepare('
                    INSERT INTO webhook_logs (event_id, event_type, payload, status, error_message)
                    VALUES (?, ?, ?, "failed", ?)
                ');
                $failStmt->execute([$eventId, $eventType, $rawBody, $e->getMessage()]);
            } catch (\Throwable) {
                // Ignore fallback log collision
            }

            return [
                'success'      => false,
                'status_code'  => 500,
                'message'      => 'Webhook handler processing error: ' . $e->getMessage(),
                'event_id'     => $eventId,
                'action_taken' => 'FAILED_ERROR',
            ];
        }
    }

    /**
     * Dispatch event logic to specialized tenant & license handlers
     *
     * @param string $eventType
     * @param array<string, mixed> $data
     * @param PDO $pdo
     * @return string
     */
    private function routeEvent(string $eventType, array $data, PDO $pdo): string
    {
        return match ($eventType) {
            'checkout.session.completed'   => $this->handleCheckoutSessionCompleted($data, $pdo),
            'customer.subscription.created',
            'customer.subscription.updated' => $this->handleSubscriptionUpdated($data, $pdo),
            'customer.subscription.deleted' => $this->handleSubscriptionDeleted($data, $pdo),
            'invoice.payment_failed'       => $this->handlePaymentFailed($data, $pdo),
            default                        => "EVENT_IGNORED: No handler for {$eventType}",
        };
    }

    /**
     * Handle completed checkout (New Tenant Provisioning & License Issuance)
     *
     * @param array<string, mixed> $session
     * @param PDO $pdo
     * @return string
     */
    private function handleCheckoutSessionCompleted(array $session, PDO $pdo): string
    {
        $email = $session['customer_email'] ?? ($session['customer_details']['email'] ?? null);
        $name = $session['customer_details']['name'] ?? 'Operator Tenant';
        $stripeCustomerId = $session['customer'] ?? ('cus_' . bin2hex(random_bytes(6)));

        if (!$email) {
            throw new InvalidArgumentException("Missing customer email in checkout session");
        }

        // Find or create Tenant
        $stmt = $pdo->prepare('SELECT tenant_id FROM tenants WHERE email = ?');
        $stmt->execute([$email]);
        $tenantId = $stmt->fetchColumn();

        if (!$tenantId) {
            $tenantId = 'TNT-' . strtoupper(bin2hex(random_bytes(5)));
            $insTenant = $pdo->prepare('
                INSERT INTO tenants (tenant_id, name, email, status, stripe_customer_id)
                VALUES (?, ?, ?, "active", ?)
            ');
            $insTenant->execute([$tenantId, $name, $email, $stripeCustomerId]);
        } else {
            // Update Stripe customer ID
            $upd = $pdo->prepare('UPDATE tenants SET stripe_customer_id = ?, status = "active" WHERE tenant_id = ?');
            $upd->execute([$stripeCustomerId, $tenantId]);
        }

        // Determine tier from metadata or fallback
        $tier = $session['metadata']['tier'] ?? 'professional';
        $maxActivations = match ($tier) {
            'enterprise' => 10,
            'professional' => 3,
            default => 1,
        };

        // Parse domains metadata safely
        $rawDomains = $session['metadata']['domains'] ?? [];
        if (is_string($rawDomains)) {
            $decoded = json_decode($rawDomains, true);
            $rawDomains = is_array($decoded) ? $decoded : ($rawDomains !== '' ? explode(',', $rawDomains) : []);
        }

        // Issue cryptographically signed license
        $licenseData = $this->licenseGen->createLicense(
            tenantId: $tenantId,
            tier: $tier,
            durationDays: 365,
            maxActivations: $maxActivations,
            allowedDomains: is_array($rawDomains) ? $rawDomains : [],
            features: [
                'api_access' => true,
                'priority_support' => ($tier === 'enterprise'),
                'max_nodes' => $maxActivations
            ]
        );

        return "TENANT_PROVISIONED: Created tenant {$tenantId} and issued license {$licenseData['license_id']}";
    }

    /**
     * Handle Subscription Update
     *
     * @param array<string, mixed> $sub
     * @param PDO $pdo
     * @return string
     */
    private function handleSubscriptionUpdated(array $sub, PDO $pdo): string
    {
        $stripeCustId = $sub['customer'] ?? null;
        if (!$stripeCustId) {
            return "SKIPPED: No customer ID in subscription event";
        }

        $stmt = $pdo->prepare('SELECT tenant_id FROM tenants WHERE stripe_customer_id = ?');
        $stmt->execute([$stripeCustId]);
        $tenantId = $stmt->fetchColumn();

        if (!$tenantId) {
            return "SKIPPED: Tenant not found for customer {$stripeCustId}";
        }

        $status = $sub['status'] ?? 'active';
        $tenantStatus = ($status === 'active' || $status === 'trialing') ? 'active' : 'suspended';

        $updTenant = $pdo->prepare('UPDATE tenants SET status = ? WHERE tenant_id = ?');
        $updTenant->execute([$tenantStatus, $tenantId]);

        return "SUBSCRIPTION_UPDATED: Set tenant {$tenantId} status to {$tenantStatus}";
    }

    /**
     * Handle Subscription Cancellation / Deletion
     *
     * @param array<string, mixed> $sub
     * @param PDO $pdo
     * @return string
     */
    private function handleSubscriptionDeleted(array $sub, PDO $pdo): string
    {
        $stripeCustId = $sub['customer'] ?? null;
        if (!$stripeCustId) {
            return "SKIPPED: No customer ID in subscription event";
        }

        $stmt = $pdo->prepare('SELECT tenant_id FROM tenants WHERE stripe_customer_id = ?');
        $stmt->execute([$stripeCustId]);
        $tenantId = $stmt->fetchColumn();

        if (!$tenantId) {
            return "SKIPPED: Tenant not found";
        }

        // Suspend tenant and revoke licenses
        $updTenant = $pdo->prepare('UPDATE tenants SET status = "cancelled" WHERE tenant_id = ?');
        $updTenant->execute([$tenantId]);

        $updLic = $pdo->prepare('UPDATE licenses SET status = "revoked" WHERE tenant_id = ? AND status = "active"');
        $updLic->execute([$tenantId]);

        return "SUBSCRIPTION_DELETED: Revoked active licenses for tenant {$tenantId}";
    }

    /**
     * Handle Payment Failed
     *
     * @param array<string, mixed> $invoice
     * @param PDO $pdo
     * @return string
     */
    private function handlePaymentFailed(array $invoice, PDO $pdo): string
    {
        $stripeCustId = $invoice['customer'] ?? null;
        if (!$stripeCustId) {
            return "SKIPPED: No customer ID in invoice";
        }

        $stmt = $pdo->prepare('SELECT tenant_id FROM tenants WHERE stripe_customer_id = ?');
        $stmt->execute([$stripeCustId]);
        $tenantId = $stmt->fetchColumn();

        if ($tenantId) {
            $upd = $pdo->prepare('UPDATE tenants SET status = "suspended" WHERE tenant_id = ?');
            $upd->execute([$tenantId]);
            return "PAYMENT_FAILED: Suspended tenant {$tenantId}";
        }

        return "SKIPPED: Tenant not found";
    }

    /**
     * Verify Stripe HMAC SHA256 Signature (Header: t=timestamp,v1=signature)
     */
    private function verifyStripeSignature(string $payload, string $header, string $secret): bool
    {
        $items = explode(',', $header);
        $timestamp = null;
        $signature = null;

        foreach ($items as $item) {
            $parts = explode('=', trim($item), 2);
            if (count($parts) === 2) {
                if ($parts[0] === 't') {
                    $timestamp = $parts[1];
                } elseif ($parts[0] === 'v1') {
                    $signature = $parts[1];
                }
            }
        }

        if (!$timestamp || !$signature) {
            return false;
        }

        $signedPayload = "{$timestamp}.{$payload}";
        $expectedSignature = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
