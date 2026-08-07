import React, { useState } from 'react';
import { Tenant, License } from '../types';
import { KeyRound, Plus, Copy, Check, Sparkles } from 'lucide-react';

interface LicenseManagerProps {
  tenants: Tenant[];
  licenses: License[];
  onCreateTenant: (name: string, email: string) => void;
  onCreateLicense: (data: any) => void;
}

export const LicenseManager: React.FC<LicenseManagerProps> = ({
  tenants,
  licenses,
  onCreateTenant,
  onCreateLicense,
}) => {
  const [tenantName, setTenantName] = useState('');
  const [tenantEmail, setTenantEmail] = useState('');
  
  const [selectedTenant, setSelectedTenant] = useState('');
  const [tier, setTier] = useState<'starter' | 'professional' | 'enterprise'>('professional');
  const [duration, setDuration] = useState('365');
  const [maxActivations, setMaxActivations] = useState('3');
  const [domains, setDomains] = useState('app.operator.io, *.operator.io');
  const [copiedKey, setCopiedKey] = useState<string | null>(null);

  const handleCreateTenantSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!tenantName || !tenantEmail) return;
    onCreateTenant(tenantName, tenantEmail);
    setTenantName('');
    setTenantEmail('');
  };

  const handleCreateLicenseSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const tId = selectedTenant || tenants[0]?.tenant_id || 'TNT-DEMO-01';
    onCreateLicense({
      tenant_id: tId,
      tier,
      duration_days: Number(duration),
      max_activations: Number(maxActivations),
      domains,
    });
  };

  const copyToClipboard = (text: string, id: string) => {
    navigator.clipboard.writeText(text);
    setCopiedKey(id);
    setTimeout(() => setCopiedKey(null), 2000);
  };

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {/* Create Tenant Card */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden flex flex-col">
          <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
            <h3 className="text-[11px] font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
              <Plus className="w-3.5 h-3.5 text-blue-400" />
              <span>1. Provision Tenant</span>
            </h3>
          </div>

          <div className="p-4 flex-1 flex flex-col justify-between">
            <form onSubmit={handleCreateTenantSubmit} className="space-y-3">
              <div>
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Tenant Name</label>
                <input
                  type="text"
                  value={tenantName}
                  onChange={(e) => setTenantName(e.target.value)}
                  placeholder="Acme Operator Corp"
                  className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white placeholder-[#9CA3AF]/50 focus:outline-none focus:border-[#3B82F6]"
                />
              </div>
              <div>
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Admin Email</label>
                <input
                  type="email"
                  value={tenantEmail}
                  onChange={(e) => setTenantEmail(e.target.value)}
                  placeholder="admin@acme.com"
                  className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white placeholder-[#9CA3AF]/50 focus:outline-none focus:border-[#3B82F6]"
                />
              </div>

              <button
                type="submit"
                className="w-full py-2 bg-[#2D3139] hover:bg-[#3F444E] text-white font-semibold text-xs rounded border border-[#3F444E] uppercase tracking-wider transition-colors"
              >
                Register Tenant
              </button>
            </form>

            {/* Tenants List */}
            <div className="mt-4 border-t border-[#2D3139] pt-3">
              <span className="text-[10px] font-mono text-[#9CA3AF] uppercase block mb-2">Registered Tenants ({tenants.length})</span>
              <div className="space-y-1.5 max-h-40 overflow-y-auto pr-1">
                {tenants.map((t) => (
                  <div key={t.id} className="bg-[#0F1115] border border-[#2D3139] rounded p-2 text-xs font-mono">
                    <div className="flex justify-between items-center">
                      <span className="text-blue-400 font-bold text-[11px]">{t.tenant_id}</span>
                      <span className="text-green-400 text-[9px] uppercase">{t.status}</span>
                    </div>
                    <div className="text-white font-semibold mt-0.5">{t.name}</div>
                    <div className="text-[#9CA3AF] text-[10px] truncate">{t.email}</div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>

        {/* Issue License Card */}
        <div className="lg:col-span-2 bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden flex flex-col">
          <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139]">
            <h3 className="text-[11px] font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
              <KeyRound className="w-3.5 h-3.5 text-blue-400" />
              <span>2. Issue Cryptographically Signed License</span>
            </h3>
          </div>

          <div className="p-4 flex-1">
            <form onSubmit={handleCreateLicenseSubmit} className="space-y-3">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Target Tenant</label>
                  <select
                    value={selectedTenant}
                    onChange={(e) => setSelectedTenant(e.target.value)}
                    className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white focus:outline-none focus:border-[#3B82F6]"
                  >
                    {tenants.map((t) => (
                      <option key={t.id} value={t.tenant_id}>
                        {t.name} ({t.tenant_id})
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Subscription Tier</label>
                  <select
                    value={tier}
                    onChange={(e: any) => setTier(e.target.value)}
                    className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white focus:outline-none focus:border-[#3B82F6]"
                  >
                    <option value="starter">Starter (1 Node)</option>
                    <option value="professional">Professional (3 Nodes)</option>
                    <option value="enterprise">Enterprise (10 Nodes + Priority API)</option>
                  </select>
                </div>

                <div>
                  <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Validity (Days)</label>
                  <input
                    type="number"
                    value={duration}
                    onChange={(e) => setDuration(e.target.value)}
                    className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white focus:outline-none focus:border-[#3B82F6]"
                  />
                </div>

                <div>
                  <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Max Activations</label>
                  <input
                    type="number"
                    value={maxActivations}
                    onChange={(e) => setMaxActivations(e.target.value)}
                    className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white focus:outline-none focus:border-[#3B82F6]"
                  />
                </div>
              </div>

              <div>
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Allowed Domains (Wildcard pattern)</label>
                <input
                  type="text"
                  value={domains}
                  onChange={(e) => setDomains(e.target.value)}
                  placeholder="app.acme.com, *.acme.com"
                  className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white placeholder-[#9CA3AF]/50 focus:outline-none focus:border-[#3B82F6] font-mono"
                />
              </div>

              <button
                type="submit"
                className="w-full py-2.5 bg-[#3B82F6] hover:bg-blue-600 text-white font-semibold text-xs rounded border border-blue-400/30 uppercase tracking-wider transition-colors flex items-center justify-center gap-2"
              >
                <Sparkles className="w-3.5 h-3.5" />
                <span>Generate OpenSSL RSA-SHA256 Signed License Key</span>
              </button>
            </form>
          </div>
        </div>
      </div>

      {/* Issued Licenses Table */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139]">
          <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">Active & Issued Licenses ({licenses.length})</h3>
        </div>

        <div className="p-4 space-y-2">
          {licenses.map((lic) => (
            <div key={lic.id} className="bg-[#0F1115] border border-[#2D3139] rounded p-3 font-mono">
              <div className="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-2">
                <div className="flex items-center space-x-2">
                  <span className="text-blue-400 font-bold text-xs">{lic.license_id}</span>
                  <span className="bg-[#161920] text-[#9CA3AF] text-[9px] px-2 py-0.5 rounded border border-[#2D3139] uppercase">
                    {lic.tier}
                  </span>
                  <span className="bg-[#161920] text-green-400 text-[9px] px-2 py-0.5 rounded border border-[#2D3139] uppercase">
                    {lic.status}
                  </span>
                </div>
                <div className="text-[10px] text-[#9CA3AF]">
                  EXPIRES: {new Date(lic.expires_at).toLocaleDateString()}
                </div>
              </div>

              <div className="text-[11px] text-[#9CA3AF] mb-2">
                TENANT: <span className="text-white">{lic.tenant_id}</span> • MAX ACTIVATIONS:{' '}
                <span className="text-white">{lic.max_activations}</span> • DOMAINS:{' '}
                <span className="text-white">{lic.allowed_domains.join(', ') || 'Any'}</span>
              </div>

              {/* License Token Input Box */}
              <div className="relative">
                <input
                  type="text"
                  readOnly
                  value={lic.license_key}
                  className="w-full bg-[#161920] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-green-400 pr-10 font-mono"
                />
                <button
                  onClick={() => copyToClipboard(lic.license_key, lic.license_id)}
                  className="absolute right-2 top-1 p-1 rounded hover:bg-[#2D3139] text-[#9CA3AF] hover:text-white"
                  title="Copy License Token"
                >
                  {copiedKey === lic.license_id ? (
                    <Check className="w-3.5 h-3.5 text-green-400" />
                  ) : (
                    <Copy className="w-3.5 h-3.5" />
                  )}
                </button>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

