import React, { useState } from 'react';
import { TestSuiteResult } from '../types';
import { Play, CheckCircle2, XCircle, Terminal, RefreshCw, ChevronDown, ChevronRight } from 'lucide-react';

interface TestRunnerProps {
  testResults: TestSuiteResult | null;
  onRunTests: () => void;
  isRunning: boolean;
}

export const TestRunner: React.FC<TestRunnerProps> = ({ testResults, onRunTests, isRunning }) => {
  const [expandedIdx, setExpandedIdx] = useState<number | null>(0);

  return (
    <div className="space-y-4">
      {/* Test Control Header */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
          <div className="flex items-center space-x-2">
            <Terminal className="w-4 h-4 text-blue-400" />
            <h2 className="text-base font-bold text-white uppercase tracking-tight">Automated Test Battery</h2>
          </div>
          <p className="text-xs text-[#9CA3AF] mt-1 font-mono">
            Validates OpenSSL RSA digital signatures, SQLite WAL mode, domain wildcard pattern verification, and Stripe webhooks.
          </p>
        </div>

        <button
          onClick={onRunTests}
          disabled={isRunning}
          className="px-4 py-2 bg-[#3B82F6] hover:bg-blue-600 text-white font-semibold text-xs rounded border border-blue-400/30 uppercase tracking-wider transition-colors flex items-center gap-2 disabled:opacity-50"
        >
          {isRunning ? (
            <>
              <RefreshCw className="w-3.5 h-3.5 animate-spin" />
              <span>Executing PHP Tests...</span>
            </>
          ) : (
            <>
              <Play className="w-3.5 h-3.5 fill-white" />
              <span>Run Automated Test Battery</span>
            </>
          )}
        </button>
      </div>

      {/* Score Cards */}
      {testResults && (
        <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-3">
            <span className="text-[10px] text-[#9CA3AF] font-mono uppercase tracking-wider">Total Tests</span>
            <div className="text-2xl font-light text-white mt-1 font-mono">{testResults.total}</div>
          </div>
          <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-3">
            <span className="text-[10px] text-green-400 font-mono uppercase tracking-wider">Passed</span>
            <div className="text-2xl font-light text-green-400 mt-1 font-mono">{testResults.passed}</div>
          </div>
          <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-3">
            <span className="text-[10px] text-red-400 font-mono uppercase tracking-wider">Failed</span>
            <div className="text-2xl font-light text-red-400 mt-1 font-mono">{testResults.failed}</div>
          </div>
          <div className="bg-[#161920] border border-[#2D3139] rounded-lg p-3">
            <span className="text-[10px] text-blue-400 font-mono uppercase tracking-wider">Success Score</span>
            <div className="text-2xl font-light text-blue-400 mt-1 font-mono">{testResults.score}%</div>
          </div>
        </div>
      )}

      {/* Test List */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
          <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">Test Suite Diagnostics</h3>
          <span className="text-[10px] font-mono text-[#9CA3AF] uppercase">Engine: {testResults?.engine || 'Ready'}</span>
        </div>

        <div className="p-4">
          {testResults?.suite ? (
            <div className="space-y-2">
              {testResults.suite.map((test, idx) => {
                const isExpanded = expandedIdx === idx;
                return (
                  <div
                    key={idx}
                    className="bg-[#0F1115] border border-[#2D3139] rounded overflow-hidden"
                  >
                    <button
                      onClick={() => setExpandedIdx(isExpanded ? null : idx)}
                      className="w-full p-3 flex items-center justify-between text-left hover:bg-[#1E222B] transition-colors"
                    >
                      <div className="flex items-center space-x-3">
                        {test.status === 'PASSED' ? (
                          <CheckCircle2 className="w-4 h-4 text-green-400 flex-shrink-0" />
                        ) : (
                          <XCircle className="w-4 h-4 text-red-400 flex-shrink-0" />
                        )}
                        <div>
                          <div className="font-semibold text-white text-xs font-mono">{test.name}</div>
                          <div className="text-[11px] text-[#9CA3AF] mt-0.5">{test.message}</div>
                        </div>
                      </div>

                      <div className="flex items-center space-x-3">
                        <span
                          className={`text-[10px] font-mono font-bold px-2 py-0.5 rounded border uppercase ${
                            test.status === 'PASSED'
                              ? 'bg-[#0F1115] text-green-400 border-green-500/30'
                              : 'bg-[#0F1115] text-red-400 border-red-500/30'
                          }`}
                        >
                          {test.status}
                        </span>
                        {isExpanded ? (
                          <ChevronDown className="w-4 h-4 text-[#9CA3AF]" />
                        ) : (
                          <ChevronRight className="w-4 h-4 text-[#9CA3AF]" />
                        )}
                      </div>
                    </button>

                    {isExpanded && test.meta && (
                      <div className="px-3 pb-3 border-t border-[#2D3139] bg-[#161920] pt-2">
                        <div className="text-[10px] text-[#9CA3AF] font-mono uppercase mb-1">Execution Metadata Log:</div>
                        <pre className="bg-[#0F1115] border border-[#2D3139] p-2.5 rounded text-[11px] font-mono text-blue-300 overflow-x-auto">
                          {JSON.stringify(test.meta, null, 2)}
                        </pre>
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          ) : (
            <div className="text-center py-10 text-[#9CA3AF] text-xs font-mono">
              Click 'Run Automated Test Battery' to execute suite diagnostics.
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

