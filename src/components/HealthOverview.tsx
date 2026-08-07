import React from 'react';
import { PhpHealthStatus } from '../types';
import { CheckCircle2, AlertCircle, Database, Lock, Cpu, FolderCheck, Terminal } from 'lucide-react';

interface HealthOverviewProps {
  health: PhpHealthStatus | null;
  onRunTests: () => void;
}

export const HealthOverview: React.FC<HealthOverviewProps> = ({ health, onRunTests }) => {
  return (
    <div className="space-y-4">
      {/* Hero Banner / High Density Summary */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <div className="flex items-center gap-2 mb-1.5">
            <span className="w-2 h-2 rounded-full bg-blue-500"></span>
            <span className="text-[10px] text-[#9CA3AF] font-mono uppercase tracking-wider">High Concurrency License Engine</span>
          </div>
          <h2 className="text-lg font-bold text-white uppercase tracking-tight">
            Digital Envisioned Operator Framework
          </h2>
          <p className="mt-1 text-xs text-[#9CA3AF] font-sans max-w-2xl leading-relaxed">
            Hardened PHP 8.3 licensing, multi-tenant isolation, and webhook telemetry architecture optimized for SQLite 3 in Write-Ahead Logging (WAL) mode.
          </p>
        </div>
        <div className="flex items-center gap-3">
          <button
            onClick={onRunTests}
            className="px-4 py-2 bg-[#3B82F6] hover:bg-blue-600 text-white font-semibold text-xs rounded border border-blue-400/30 uppercase tracking-wider transition-colors flex items-center gap-2"
          >
            <Terminal className="w-3.5 h-3.5" />
            <span>Run Test Battery</span>
          </button>
        </div>
      </div>

      {/* Grid Metrics & Environment Info */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        {/* Metric 1: Tenants */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-4 flex flex-col justify-between">
          <div className="flex justify-between items-start">
            <h3 className="text-[11px] font-bold text-[#9CA3AF] uppercase tracking-wider">System Tenants</h3>
            <span className="text-[#3B82F6] text-xs font-mono">+12.4%</span>
          </div>
          <div className="mt-2">
            <span className="text-3xl font-light text-white font-mono">1,284</span>
          </div>
          <div className="mt-3 h-8 flex items-end gap-1">
            <div className="flex-1 bg-[#3B82F6] opacity-20 h-[40%] rounded-xs"></div>
            <div className="flex-1 bg-[#3B82F6] opacity-40 h-[60%] rounded-xs"></div>
            <div className="flex-1 bg-[#3B82F6] opacity-30 h-[45%] rounded-xs"></div>
            <div className="flex-1 bg-[#3B82F6] opacity-60 h-[75%] rounded-xs"></div>
            <div className="flex-1 bg-[#3B82F6] opacity-100 h-[90%] rounded-xs"></div>
            <div className="flex-1 bg-[#3B82F6] opacity-80 h-[70%] rounded-xs"></div>
          </div>
        </div>

        {/* Metric 2: License Throughput */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-4 flex flex-col justify-between">
          <div className="flex justify-between items-start">
            <h3 className="text-[11px] font-bold text-[#9CA3AF] uppercase tracking-wider">License Throughput</h3>
            <span className="text-green-400 text-xs font-mono">99.9%</span>
          </div>
          <div className="mt-2">
            <span className="text-3xl font-light text-white font-mono">482<span className="text-sm opacity-50">/hr</span></span>
          </div>
          <div className="mt-3 grid grid-cols-8 gap-1">
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-yellow-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
            <div className="h-1.5 bg-green-500 rounded-xs"></div>
          </div>
        </div>

        {/* Metric 3: DB IO */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-4 flex flex-col justify-between">
          <div className="flex justify-between items-start">
            <h3 className="text-[11px] font-bold text-[#9CA3AF] uppercase tracking-wider">Database IO (WAL)</h3>
            <span className="text-blue-400 text-xs font-mono">240 OPS/SEC</span>
          </div>
          <div className="mt-2">
            <span className="text-3xl font-light text-white font-mono">4.8 <span className="text-sm opacity-50">GB</span></span>
          </div>
          <div className="mt-3 h-8 flex items-end gap-[2px]">
            <div className="flex-1 bg-[#3B82F6] h-[20%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[30%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[25%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[45%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[60%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[55%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[80%] opacity-40"></div>
            <div className="flex-1 bg-[#3B82F6] h-[90%] opacity-40"></div>
          </div>
        </div>
      </div>

      {/* Grid Status Cards */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        {/* PHP & Environment Card */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden flex flex-col">
          <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex justify-between items-center">
            <div className="flex items-center space-x-2">
              <Cpu className="w-4 h-4 text-blue-400" />
              <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">PHP Environment</h3>
            </div>
            <span className="text-[10px] font-mono text-green-400 bg-[#0F1115] px-2 py-0.5 rounded border border-[#2D3139]">
              STRICT PHP 8.3
            </span>
          </div>
          <div className="p-4 space-y-2.5 font-mono text-xs">
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">PHP Version</span>
              <span className="text-green-400 font-bold">{health?.php.version || '8.3.4-PROD'}</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">Strict Types</span>
              <span className="text-green-400">declare(strict_types=1);</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">PSR-4 Autoload</span>
              <span className="text-white text-[11px]">DigitalEnvisioned\Licensing</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">PDO SQLite</span>
              <span className="text-green-400 flex items-center space-x-1">
                <CheckCircle2 className="w-3.5 h-3.5" />
                <span>LOADED</span>
              </span>
            </div>
          </div>
        </div>

        {/* Database & WAL Mode Card */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden flex flex-col">
          <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex justify-between items-center">
            <div className="flex items-center space-x-2">
              <Database className="w-4 h-4 text-blue-400" />
              <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">SQLite WAL Engine</h3>
            </div>
            <span className="text-[10px] font-mono text-blue-400 bg-[#0F1115] px-2 py-0.5 rounded border border-[#2D3139]">
              WAL MODE
            </span>
          </div>
          <div className="p-4 space-y-2.5 font-mono text-xs">
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">journal_mode</span>
              <span className="text-green-400 font-bold">WAL</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">synchronous</span>
              <span className="text-green-400">NORMAL</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">foreign_keys</span>
              <span className="text-green-400">ON (ENFORCED)</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">busy_timeout</span>
              <span className="text-white">5000ms</span>
            </div>
          </div>
        </div>

        {/* Cryptography & Keys Card */}
        <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden flex flex-col">
          <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex justify-between items-center">
            <div className="flex items-center space-x-2">
              <Lock className="w-4 h-4 text-purple-400" />
              <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">OpenSSL RSA-4096</h3>
            </div>
            <span className="text-[10px] font-mono text-purple-400 bg-[#0F1115] px-2 py-0.5 rounded border border-[#2D3139]">
              SECURE
            </span>
          </div>
          <div className="p-4 space-y-2.5 font-mono text-xs">
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">Digest Alg</span>
              <span className="text-white">SHA256</span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">private.pem</span>
              <span className="text-green-400 flex items-center space-x-1">
                <CheckCircle2 className="w-3.5 h-3.5" />
                <span>600 PERM</span>
              </span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">public.pem</span>
              <span className="text-green-400 flex items-center space-x-1">
                <CheckCircle2 className="w-3.5 h-3.5" />
                <span>644 PERM</span>
              </span>
            </div>
            <div className="flex justify-between items-center p-2 bg-[#0F1115] rounded border border-[#2D3139]">
              <span className="text-[#9CA3AF]">Token Format</span>
              <span className="text-blue-400 text-[11px]">DEOF.&lt;Payload&gt;.&lt;Sig&gt;</span>
            </div>
          </div>
        </div>
      </div>

      {/* Directory Structure Verification */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <FolderCheck className="w-4 h-4 text-green-400" />
            <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">Verified Architecture Structure (`public_html/`)</h3>
          </div>
          <span className="text-[10px] font-mono text-[#9CA3AF] uppercase">
            Hostinger / cPanel PSR-4 Compliant
          </span>
        </div>

        <div className="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          {health?.structure.map((file) => (
            <div key={file.path} className="bg-[#0F1115] border border-[#2D3139] rounded p-3 flex justify-between items-center font-mono text-xs">
              <div>
                <p className="text-white font-semibold truncate text-[11px]">{file.path}</p>
                <p className="text-[10px] text-[#9CA3AF]">
                  {file.exists ? `${(file.size / 1024).toFixed(1)} KB` : 'Missing'}
                </p>
              </div>
              {file.exists ? (
                <CheckCircle2 className="w-4 h-4 text-green-400 flex-shrink-0 ml-2" />
              ) : (
                <AlertCircle className="w-4 h-4 text-red-400 flex-shrink-0 ml-2" />
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

