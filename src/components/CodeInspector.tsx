import React, { useState, useEffect } from 'react';
import { Code2, Copy, Check, FileText } from 'lucide-react';

export const CodeInspector: React.FC = () => {
  const files = [
    { name: 'index.php', path: 'index.php', label: 'Main Entry & Test Suite Runner' },
    { name: 'database.php', path: 'includes/database.php', label: 'SQLite PDO WAL Factory' },
    { name: 'license_generator.php', path: 'includes/license_generator.php', label: 'OpenSSL Cryptographic Engine' },
    { name: 'webhook_handler.php', path: 'includes/webhook_handler.php', label: 'Idempotent Webhook Handler' },
    { name: 'schema.sql', path: 'db/schema.sql', label: 'Database Schema Script' },
  ];

  const [activeFile, setActiveFile] = useState(files[0].path);
  const [content, setContent] = useState('');
  const [loading, setLoading] = useState(false);
  const [copied, setCopied] = useState(false);

  useEffect(() => {
    fetchFileContent(activeFile);
  }, [activeFile]);

  const fetchFileContent = async (filePath: string) => {
    setLoading(true);
    try {
      const res = await fetch(`/api/files?path=${encodeURIComponent(filePath)}`);
      const data = await res.json();
      setContent(data.content || '// File empty or unavailable');
    } catch (e: any) {
      setContent(`// Error loading file: ${e.message}`);
    } finally {
      setLoading(false);
    }
  };

  const handleCopy = () => {
    navigator.clipboard.writeText(content);
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  return (
    <div className="space-y-4">
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <Code2 className="w-4 h-4 text-blue-400" />
            <h2 className="text-[11px] font-bold text-white uppercase tracking-wider">PHP 8.3 Strict Source Inspector</h2>
          </div>

          <button
            onClick={handleCopy}
            className="inline-flex items-center space-x-1.5 px-3 py-1 rounded bg-[#2D3139] hover:bg-[#3F444E] text-white font-semibold text-[10px] uppercase tracking-wider transition-colors border border-[#3F444E]"
          >
            {copied ? (
              <>
                <Check className="w-3.5 h-3.5 text-green-400" />
                <span>Copied!</span>
              </>
            ) : (
              <>
                <Copy className="w-3.5 h-3.5 text-[#9CA3AF]" />
                <span>Copy File</span>
              </>
            )}
          </button>
        </div>

        {/* File Tabs */}
        <div className="bg-[#0F1115] border-b border-[#2D3139] px-2 pt-2 flex space-x-1 overflow-x-auto">
          {files.map((file) => (
            <button
              key={file.path}
              onClick={() => setActiveFile(file.path)}
              className={`flex items-center space-x-1.5 px-3 py-1.5 rounded-t text-[11px] font-mono whitespace-nowrap transition-all border-t border-x ${
                activeFile === file.path
                  ? 'bg-[#161920] text-blue-400 border-[#2D3139] font-bold'
                  : 'bg-[#0F1115] text-[#9CA3AF] border-transparent hover:text-white hover:bg-[#161920]/50'
              }`}
            >
              <FileText className="w-3 h-3" />
              <span>public_html/{file.path}</span>
            </button>
          ))}
        </div>

        {/* Code Content Box */}
        <div className="p-4 bg-[#161920]">
          {loading ? (
            <div className="h-96 bg-[#0F1115] border border-[#2D3139] rounded flex items-center justify-center text-[#9CA3AF] text-xs font-mono">
              Loading source code...
            </div>
          ) : (
            <pre className="bg-[#0F1115] border border-[#2D3139] rounded p-3.5 text-xs font-mono text-green-400 overflow-x-auto max-h-[500px] leading-relaxed">
              <code>{content}</code>
            </pre>
          )}
        </div>
      </div>
    </div>
  );
};

