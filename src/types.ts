export interface PhpHealthStatus {
  framework: string;
  php: {
    installed: boolean;
    version?: string;
  };
  target_environment: string;
  structure: {
    path: string;
    exists: boolean;
    size: number;
  }[];
  wal_pragmas: {
    journal_mode: string;
    synchronous: string;
    foreign_keys: string;
    busy_timeout: number;
  };
}

export interface TestCase {
  name: string;
  status: 'PASSED' | 'FAILED';
  message: string;
  meta?: Record<string, any>;
}

export interface TestSuiteResult {
  engine: string;
  passed: number;
  failed: number;
  total: number;
  score: number;
  output?: string;
  suite?: TestCase[];
}

export interface Tenant {
  id: number;
  tenant_id: string;
  name: string;
  email: string;
  status: 'active' | 'suspended' | 'cancelled' | 'pending';
  stripe_customer_id: string;
  created_at: string;
}

export interface License {
  id: number;
  license_id: string;
  tenant_id: string;
  tier: 'starter' | 'professional' | 'enterprise' | 'custom';
  max_activations: number;
  usage_count?: number;
  allowed_domains: string[];
  allowed_ips: string[];
  features: Record<string, any>;
  license_key: string;
  signature: string;
  status: 'active' | 'expired' | 'revoked' | 'suspended';
  expires_at: string;
  created_at: string;
}

export interface VerificationResult {
  valid: boolean;
  reason: string;
  tenant_id?: string;
  payload?: Record<string, any>;
  usage_count?: number;
}

export interface WebhookResult {
  success: boolean;
  status_code: number;
  message: string;
  event_id: string;
  action_taken: string;
}
