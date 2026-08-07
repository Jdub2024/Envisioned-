-- ==============================================================================
-- Digital Envisioned Operator Framework - Database Schema (SQLite 3)
-- Strict pragmas and table structures with WAL mode optimization & Tenant Isolation
-- ==============================================================================

PRAGMA foreign_keys = ON;

-- 1. Tenants Table
CREATE TABLE IF NOT EXISTS tenants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tenant_id TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'suspended', 'cancelled', 'pending')),
    stripe_customer_id TEXT UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 2. Licenses Table (Tenant Scoped & Usage Counter)
CREATE TABLE IF NOT EXISTS licenses (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    license_id TEXT UNIQUE NOT NULL,
    tenant_id TEXT NOT NULL,
    tier TEXT NOT NULL DEFAULT 'starter' CHECK(tier IN ('starter', 'professional', 'enterprise', 'custom')),
    max_activations INTEGER NOT NULL DEFAULT 1,
    usage_count INTEGER NOT NULL DEFAULT 0,
    allowed_domains TEXT DEFAULT '[]', -- JSON array
    allowed_ips TEXT DEFAULT '[]',     -- JSON array
    features TEXT DEFAULT '{}',        -- JSON object
    license_key TEXT UNIQUE NOT NULL,
    signature TEXT NOT NULL,           -- OpenSSL RSA SHA256 Signature
    status TEXT NOT NULL DEFAULT 'active' CHECK(status IN ('active', 'expired', 'revoked', 'suspended')),
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id) ON DELETE CASCADE
);

-- 3. License Activations Table (Domain & Hardware Binding + Tenant Isolated)
CREATE TABLE IF NOT EXISTS license_activations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    license_id TEXT NOT NULL,
    tenant_id TEXT NOT NULL,
    hardware_id TEXT NOT NULL,
    domain TEXT,
    ip_address TEXT,
    activated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_check_in DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active INTEGER NOT NULL DEFAULT 1 CHECK(is_active IN (0, 1)),
    FOREIGN KEY (license_id) REFERENCES licenses(license_id) ON DELETE CASCADE,
    FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id) ON DELETE CASCADE
);

-- 4. Idempotent Webhook Execution Logs Table (Tenant Scoped)
CREATE TABLE IF NOT EXISTS webhook_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_id TEXT UNIQUE NOT NULL,
    tenant_id TEXT,
    event_type TEXT NOT NULL,
    payload TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'processed' CHECK(status IN ('processed', 'failed', 'ignored', 'duplicate')),
    error_message TEXT,
    processed_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Audit Trail Logs Table (Tenant Scoped)
CREATE TABLE IF NOT EXISTS audit_trail (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    tenant_id TEXT,
    action TEXT NOT NULL,
    entity_type TEXT NOT NULL,
    entity_id TEXT NOT NULL,
    details TEXT,
    ip_address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for performance & tenant-isolated query execution
CREATE INDEX IF NOT EXISTS idx_tenants_email ON tenants(email);
CREATE INDEX IF NOT EXISTS idx_tenants_stripe ON tenants(stripe_customer_id);
CREATE INDEX IF NOT EXISTS idx_licenses_tenant ON licenses(tenant_id);
CREATE INDEX IF NOT EXISTS idx_licenses_status ON licenses(status);
CREATE INDEX IF NOT EXISTS idx_activations_license ON license_activations(license_id);
CREATE INDEX IF NOT EXISTS idx_activations_tenant ON license_activations(tenant_id);
CREATE INDEX IF NOT EXISTS idx_webhooks_event ON webhook_logs(event_id);
CREATE INDEX IF NOT EXISTS idx_webhooks_tenant ON webhook_logs(tenant_id);
CREATE INDEX IF NOT EXISTS idx_audit_tenant ON audit_trail(tenant_id);
