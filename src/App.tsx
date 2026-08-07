import React, { useState, useEffect } from 'react';
import { Header } from './components/Header';
import { HealthOverview } from './components/HealthOverview';
import { TestRunner } from './components/TestRunner';
import { LicenseManager } from './components/LicenseManager';
import { LicenseVerifier } from './components/LicenseVerifier';
import { WebhookSimulator } from './components/WebhookSimulator';
import { CodeInspector } from './components/CodeInspector';
import { PhpHealthStatus, TestSuiteResult, Tenant, License, VerificationResult, WebhookResult } from './types';

export default function App() {
  const [activeTab, setActiveTab] = useState('overview');
  const [health, setHealth] = useState<PhpHealthStatus | null>(null);
  const [testResults, setTestResults] = useState<TestSuiteResult | null>(null);
  const [isRunningTests, setIsRunningTests] = useState(false);

  const [tenants, setTenants] = useState<Tenant[]>([]);
  const [licenses, setLicenses] = useState<License[]>([]);

  useEffect(() => {
    fetchHealth();
    fetchTenants();
    fetchLicenses();
  }, []);

  const fetchHealth = async () => {
    try {
      const res = await fetch('/api/php-health');
      const data = await res.json();
      setHealth(data);
    } catch (e) {
      console.error('Failed to fetch health', e);
    }
  };

  const fetchTenants = async () => {
    try {
      const res = await fetch('/api/tenants');
      const data = await res.json();
      setTenants(data);
    } catch (e) {
      console.error('Failed to fetch tenants', e);
    }
  };

  const fetchLicenses = async () => {
    try {
      const res = await fetch('/api/licenses');
      const data = await res.json();
      setLicenses(data);
    } catch (e) {
      console.error('Failed to fetch licenses', e);
    }
  };

  const handleRunTests = async () => {
    setIsRunningTests(true);
    try {
      const res = await fetch('/api/run-tests');
      const data = await res.json();
      setTestResults(data);
    } catch (e) {
      console.error('Failed to run tests', e);
    } finally {
      setIsRunningTests(false);
    }
  };

  const handleCreateTenant = async (name: string, email: string) => {
    try {
      const res = await fetch('/api/tenants', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name, email }),
      });
      if (res.ok) {
        fetchTenants();
      }
    } catch (e) {
      console.error('Failed to create tenant', e);
    }
  };

  const handleCreateLicense = async (payload: any) => {
    try {
      const res = await fetch('/api/licenses', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      if (res.ok) {
        fetchLicenses();
      }
    } catch (e) {
      console.error('Failed to create license', e);
    }
  };

  const handleVerifyLicense = async (data: any): Promise<VerificationResult> => {
    const headers: Record<string, string> = { 'Content-Type': 'application/json' };
    if (data.tenant_id) {
      headers['X-Tenant-ID'] = data.tenant_id;
    }

    const res = await fetch('/api/validate', {
      method: 'POST',
      headers,
      body: JSON.stringify(data),
    });
    const result = await res.json();
    fetchLicenses();
    return result;
  };

  const handleSendWebhook = async (payload: any): Promise<WebhookResult> => {
    const res = await fetch('/api/webhooks', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await res.json();
    fetchTenants();
    fetchLicenses();
    return result;
  };

  return (
    <div className="min-h-screen bg-[#0F1115] text-[#D1D5DB] flex flex-col font-sans antialiased">
      <Header
        activeTab={activeTab}
        setActiveTab={setActiveTab}
        phpVersion={health?.php.version}
      />

      <main className="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        {activeTab === 'overview' && (
          <HealthOverview health={health} onRunTests={() => { setActiveTab('tests'); handleRunTests(); }} />
        )}

        {activeTab === 'tests' && (
          <TestRunner testResults={testResults} onRunTests={handleRunTests} isRunning={isRunningTests} />
        )}

        {activeTab === 'licenses' && (
          <LicenseManager
            tenants={tenants}
            licenses={licenses}
            onCreateTenant={handleCreateTenant}
            onCreateLicense={handleCreateLicense}
          />
        )}

        {activeTab === 'verifier' && (
          <LicenseVerifier licenses={licenses} onVerify={handleVerifyLicense} />
        )}

        {activeTab === 'webhooks' && (
          <WebhookSimulator onSendWebhook={handleSendWebhook} />
        )}

        {activeTab === 'code' && (
          <CodeInspector />
        )}
      </main>

      <footer className="border-t border-slate-900 bg-slate-950 py-6 text-center text-xs font-mono text-slate-500">
        Digital Envisioned Operator Framework • Optimized for Hostinger / cPanel / Linux VPS • Strict PHP 8.3 & SQLite 3 WAL Mode
      </footer>
    </div>
  );
}
