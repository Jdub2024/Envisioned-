import React from 'react';
import { ShieldCheck, Server, Database, KeyRound, Terminal, Code2 } from 'lucide-react';

interface HeaderProps {
  activeTab: string;
  setActiveTab: (tab: string) => void;
  phpVersion?: string;
}

export const Header: React.FC<HeaderProps> = ({ activeTab, setActiveTab, phpVersion }) => {
  const tabs = [
    { id: 'overview', label: 'System Overview & Health', icon: Server },
    { id: 'tests', label: 'Automated Test Suite', icon: Terminal },
    { id: 'licenses', label: 'License Generator', icon: KeyRound },
    { id: 'verifier', label: 'Verification & Tamper Test', icon: ShieldCheck },
    { id: 'webhooks', label: 'Stripe Webhooks', icon: Database },
    { id: 'code', label: 'PHP Code Inspector', icon: Code2 },
  ];

  return (
    <header className="border-b border-[#2D3139] bg-[#161920] sticky top-0 z-50">
      <div className="max-w-7xl mx-auto px-4 sm:px-6">
        <div className="flex items-center justify-between h-14">
          <div className="flex items-center space-x-3">
            <div className="w-8 h-8 bg-[#3B82F6] rounded flex items-center justify-center font-bold text-white text-xs font-mono">
              DE
            </div>
            <div>
              <h1 className="text-xs sm:text-sm font-bold tracking-tight text-white uppercase">Digital Envisioned Operator Framework</h1>
              <p className="text-[10px] text-[#9CA3AF] font-mono uppercase">System Version: 8.3.4-PROD | Node: DE-ALPHA-01</p>
            </div>
          </div>

          <div className="flex items-center space-x-4 text-[11px] font-mono">
            <div className="flex items-center gap-1.5 bg-[#0F1115] px-2.5 py-1 rounded border border-[#2D3139]">
              <span className="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
              <span className="text-green-400">SQLITE WAL: ACTIVE</span>
            </div>
            <div className="hidden sm:flex items-center gap-1.5 bg-[#0F1115] px-2.5 py-1 rounded border border-[#2D3139]">
              <span className="w-2 h-2 rounded-full bg-blue-500"></span>
              <span className="text-blue-400">{phpVersion || 'PHP 8.3 STRICT'}</span>
            </div>
          </div>
        </div>

        {/* High Density Tab Navigation */}
        <nav className="flex space-x-1 overflow-x-auto pb-2 pt-1 border-t border-[#2D3139]">
          {tabs.map((tab) => {
            const Icon = tab.icon;
            const isActive = activeTab === tab.id;
            return (
              <button
                key={tab.id}
                onClick={() => setActiveTab(tab.id)}
                className={`flex items-center space-x-2 px-3 py-1.5 rounded text-[11px] font-semibold uppercase tracking-wider whitespace-nowrap transition-colors ${
                  isActive
                    ? 'bg-[#2D3139] text-white border border-[#3F444E]'
                    : 'text-[#9CA3AF] hover:text-white hover:bg-[#1C2028]'
                }`}
              >
                <Icon className={`w-3.5 h-3.5 ${isActive ? 'text-blue-400' : 'text-[#9CA3AF]'}`} />
                <span>{tab.label}</span>
              </button>
            );
          })}
        </nav>
      </div>
    </header>
  );
};

