<?php
declare(strict_types=1);

namespace DigitalEnvisioned\Licensing;

use RuntimeException;

/**
 * DigitalEnvisioned\Licensing\TenantContext
 * Request-Level Tenant Context Manager for Tenant Isolation
 */
class TenantContext
{
    private static ?string $currentTenantId = null;

    /**
     * Set active tenant ID for current execution thread/request
     */
    public static function setTenantId(?string $tenantId): void
    {
        self::$currentTenantId = $tenantId;
    }

    /**
     * Get active tenant ID, or null if unconstrained
     */
    public static function getTenantId(): ?string
    {
        return self::$currentTenantId;
    }

    /**
     * Enforce that a valid tenant context is present
     */
    public static function requireTenantId(): string
    {
        if (self::$currentTenantId === null || self::$currentTenantId === '') {
            throw new RuntimeException("Tenant isolation context is required but not set for this operation.");
        }
        return self::$currentTenantId;
    }

    /**
     * Clear active tenant context
     */
    public static function clear(): void
    {
        self::$currentTenantId = null;
    }

    /**
     * Verify if provided record's tenant matches the active tenant context
     */
    public static function verifyIsolation(string $recordTenantId): bool
    {
        if (self::$currentTenantId === null) {
            return true; // No tenant filter active
        }
        return self::$currentTenantId === $recordTenantId;
    }
}
