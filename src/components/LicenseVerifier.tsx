import React, { useState } from 'react';
import { VerificationResult, License } from '../types';
import { ShieldCheck, ShieldAlert, CheckCircle2, Bug, Building2, Hash, Lock } from 'lucide-react';

interface LicenseVerifierProps {
  licenses: License[];
  onVerify: (data: { license_key: string; domain?: string; ip?: string; tenant_id?: string }) => Promise<VerificationResult>;
}

export const LicenseVerifier: React.FC<LicenseVerifierProps> = ({ licenses, onVerify }) => {
  const [tokenInput, setTokenInput] = useState('');
  const [domainInput, setDomainInput] = useState('app.digitalsystems.io');
  const [ipInput, setIpInput] = useState('192.168.1.100');
  const [tenantContextInput, setTenantContextInput] = useState('');

  const [result, setResult] = useState<VerificationResult | null>(null);
  const [loading, setLoading] = useState(false);

  const handleVerify = async (tokenToTest?: string, tenantToTest?: string) => {
    const token = tokenToTest || tokenInput || (licenses[0]?.license_key ?? '');
    if (!token) return;

    setLoading(true);
    try {
      const res = await onVerify({
        license_key: token,
        domain: domainInput || undefined,
        ip: ipInput || undefined,
        tenant_id: tenantToTest !== undefined ? tenantToTest : (tenantContextInput || undefined),
      });
      setResult(res);
    } catch (e: any) {
      setResult({ valid: false, reason: e.message || 'Validation failed' });
    } finally {
      setLoading(false);
    }
  };

  const handleTamperTest = () => {
    const token = tokenInput || (licenses[0]?.license_key ?? '');
    if (!token) return;

    // Corrupt signature bytes
    const tampered = token.slice(0, -10) + 'TAMPERED99';
    setTokenInput(tampered);
    handleVerify(tampered, tenantContextInput);
  };

  const handleWrongTenantIsolationTest = () => {
    const token = tokenInput || (licenses[0]?.license_key ?? '');
    if (!token) return;

    const wrongTenant = 'TNT-MALICIOUS-TENANT';
    setTenantContextInput(wrongTenant);
    handleVerify(token, wrongTenant);
  };

  return (
    <div className="space-y-4">
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <ShieldCheck className="w-4 h-4 text-blue-400" />
            <h2 className="text-[11px] font-bold text-white uppercase tracking-wider">
              DigitalEnvisioned\Licensing\LicenseValidationService
            </h2>
          </div>
          <span className="text-[10px] font-mono text-green-400 uppercase bg-green-950/40 px-2 py-0.5 rounded border border-green-800/40">
            Tenant Isolated • Usage Counter
          </span>
        </div>

        <div className="p-4 space-y-3">
          <div>
            <div className="flex justify-between items-center mb-1">
              <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase">
                License Token (`DEOF.&lt;Base64Payload&gt;.&lt;Base64Signature&gt;`)
              </label>
              {licenses.length > 0 && (
                <button
                  onClick={() => {
                    setTokenInput(licenses[0].license_key);
                    setTenantContextInput(licenses[0].tenant_id);
                  }}
                  className="text-[10px] text-blue-400 hover:underline font-mono uppercase"
                >
                  Load Sample Token ({licenses[0].license_id} / {licenses[0].tenant_id})
                </button>
              )}
            </div>
            <textarea
              rows={3}
              value={tokenInput}
              onChange={(e) => setTokenInput(e.target.value)}
              placeholder="DEOF.eyJsaWNlbnNlX2lkIjoiTElDLTEyMyIs... (Paste license token here)"
              className="w-full bg-[#0F1115] border border-[#2D3139] rounded p-2.5 text-xs text-green-400 font-mono focus:outline-none focus:border-[#3B82F6]"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1 flex items-center gap-1">
                <Building2 className="w-3 h-3 text-blue-400" /> Request Tenant Context (`tenant_id`)
              </label>
              <input
                type="text"
                value={tenantContextInput}
                onChange={(e) => setTenantContextInput(e.target.value)}
                placeholder="TNT-OPERATOR-01"
                className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs font-mono text-white focus:outline-none focus:border-[#3B82F6]"
              />
            </div>
            <div>
              <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Requesting Domain</label>
              <input
                type="text"
                value={domainInput}
                onChange={(e) => setDomainInput(e.target.value)}
                placeholder="app.digitalsystems.io"
                className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs font-mono text-white focus:outline-none focus:border-[#3B82F6]"
              />
            </div>
            <div>
              <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Requesting IP</label>
              <input
                type="text"
                value={ipInput}
                onChange={(e) => setIpInput(e.target.value)}
                placeholder="192.168.1.100"
                className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs font-mono text-white focus:outline-none focus:border-[#3B82F6]"
              />
            </div>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-1">
            <button
              onClick={() => handleVerify()}
              disabled={loading}
              className="py-2 px-3 bg-[#3B82F6] hover:bg-blue-600 text-white font-semibold text-xs rounded border border-blue-400/30 uppercase tracking-wider transition-colors flex items-center justify-center space-x-1.5"
            >
              <ShieldCheck className="w-3.5 h-3.5" />
              <span>Validate License & Increment Usage</span>
            </button>

            <button
              onClick={handleWrongTenantIsolationTest}
              className="py-2 px-3 bg-[#0F1115] border border-yellow-500/40 text-yellow-400 hover:bg-yellow-950/30 font-semibold text-xs rounded uppercase tracking-wider transition-colors flex items-center justify-center space-x-1.5"
            >
              <Lock className="w-3.5 h-3.5" />
              <span>Test Tenant Isolation Guard</span>
            </button>

            <button
              onClick={handleTamperTest}
              className="py-2 px-3 bg-[#0F1115] border border-red-500/40 text-red-400 hover:bg-red-950/30 font-semibold text-xs rounded uppercase tracking-wider transition-colors flex items-center justify-center space-x-1.5"
            >
              <Bug className="w-3.5 h-3.5" />
              <span>Test Signature Tampering</span>
            </button>
          </div>
        </div>
      </div>

      {/* Validation Result Output */}
      {result && (
        <div
          className={`border rounded-lg p-4 font-mono transition-all ${
            result.valid
              ? 'bg-[#0F1115] border-green-500/50'
              : 'bg-[#0F1115] border-red-500/50'
          }`}
        >
          <div className="flex items-center justify-between mb-2">
            <div className="flex items-center space-x-3">
              {result.valid ? (
                <CheckCircle2 className="w-5 h-5 text-green-400 flex-shrink-0" />
              ) : (
                <ShieldAlert className="w-5 h-5 text-red-400 flex-shrink-0" />
              )}
              <div>
                <h3 className={`font-bold text-xs uppercase tracking-wider ${result.valid ? 'text-green-400' : 'text-red-400'}`}>
                  {result.valid ? 'LICENSE VALIDATED & USAGE RECORDED' : 'VALIDATION REJECTED / ISOLATION BLOCKED'}
                </h3>
                <p className="text-xs text-white mt-0.5">{result.reason}</p>
              </div>
            </div>

            {result.usage_count !== undefined && (
              <div className="flex items-center space-x-1.5 bg-[#161920] px-3 py-1 rounded border border-[#2D3139]">
                <Hash className="w-3.5 h-3.5 text-blue-400" />
                <span className="text-xs text-[#9CA3AF] uppercase">Usage Count:</span>
                <span className="text-xs font-bold text-white">{result.usage_count}</span>
              </div>
            )}
          </div>

          {result.payload && (
            <div className="mt-3 border-t border-[#2D3139] pt-2">
              <div className="flex justify-between items-center mb-1">
                <span className="text-[10px] text-[#9CA3AF] uppercase">Decoded Canonical Payload JSON:</span>
                {result.tenant_id && (
                  <span className="text-[10px] text-blue-400 font-mono">Scoped Tenant: {result.tenant_id}</span>
                )}
              </div>
              <pre className="bg-[#161920] border border-[#2D3139] p-2.5 rounded text-xs text-blue-300 overflow-x-auto">
                {JSON.stringify(result.payload, null, 2)}
              </pre>
            </div>
          )}
        </div>
      )}
    </div>
  );
};
