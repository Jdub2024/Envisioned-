import React, { useState } from 'react';
import { WebhookResult } from '../types';
import { Database, Send, RefreshCw, CheckCircle2, AlertCircle, ShieldCheck } from 'lucide-react';

interface WebhookSimulatorProps {
  onSendWebhook: (payload: any) => Promise<WebhookResult>;
}

export const WebhookSimulator: React.FC<WebhookSimulatorProps> = ({ onSendWebhook }) => {
  const [eventType, setEventType] = useState('checkout.session.completed');
  const [eventId, setEventId] = useState('evt_test_1001');
  const [email, setEmail] = useState('webhook.operator@acme.com');
  const [tier, setTier] = useState('enterprise');

  const [lastResult, setLastResult] = useState<WebhookResult | null>(null);
  const [loading, setLoading] = useState(false);
  const [logsHistory, setLogsHistory] = useState<WebhookResult[]>([]);

  const handleFireWebhook = async (customEvtId?: string) => {
    const eid = customEvtId || eventId;
    setLoading(true);

    try {
      const payload = {
        event_id: eid,
        event_type: eventType,
        email,
        tier,
      };

      const res = await onSendWebhook(payload);
      setLastResult(res);
      setLogsHistory((prev) => [res, ...prev]);
    } catch (e: any) {
      const errRes: WebhookResult = {
        success: false,
        status_code: 500,
        message: e.message || 'Webhook failed',
        event_id: eid,
        action_taken: 'ERROR',
      };
      setLastResult(errRes);
      setLogsHistory((prev) => [errRes, ...prev]);
    } finally {
      setLoading(false);
    }
  };

  const handleDuplicateFire = () => {
    // Fire exact same event ID to test idempotency
    handleFireWebhook(eventId);
  };

  const handleNewEventId = () => {
    const newId = `evt_test_${Math.floor(Math.random() * 9000 + 1000)}`;
    setEventId(newId);
  };

  return (
    <div className="space-y-4">
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139] flex items-center justify-between">
          <div className="flex items-center space-x-2">
            <Database className="w-4 h-4 text-blue-400" />
            <h2 className="text-[11px] font-bold text-white uppercase tracking-wider">Idempotent Webhook Telemetry & Ingestion</h2>
          </div>
          <span className="text-[10px] font-mono text-[#9CA3AF] uppercase">Endpoint: /v1/whk/stripe_sync</span>
        </div>

        <div className="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="space-y-3">
            <div>
              <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Stripe Event Type</label>
              <select
                value={eventType}
                onChange={(e) => setEventType(e.target.value)}
                className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-white focus:outline-none focus:border-[#3B82F6] font-mono"
              >
                <option value="checkout.session.completed">checkout.session.completed (Provision Tenant & License)</option>
                <option value="customer.subscription.updated">customer.subscription.updated (Sync Tier & Status)</option>
                <option value="customer.subscription.deleted">customer.subscription.deleted (Revoke License)</option>
                <option value="invoice.payment_failed">invoice.payment_failed (Suspend Tenant)</option>
              </select>
            </div>

            <div>
              <div className="flex justify-between items-center mb-1">
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase">Event ID (`event_id`)</label>
                <button
                  type="button"
                  onClick={handleNewEventId}
                  className="text-[10px] text-blue-400 hover:underline font-mono uppercase"
                >
                  Generate ID
                </button>
              </div>
              <input
                type="text"
                value={eventId}
                onChange={(e) => setEventId(e.target.value)}
                className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs text-blue-400 font-mono focus:outline-none focus:border-[#3B82F6]"
              />
            </div>

            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Customer Email</label>
                <input
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs font-mono text-white focus:outline-none focus:border-[#3B82F6]"
                />
              </div>
              <div>
                <label className="block text-[10px] font-mono text-[#9CA3AF] uppercase mb-1">Plan Tier</label>
                <select
                  value={tier}
                  onChange={(e) => setTier(e.target.value)}
                  className="w-full bg-[#0F1115] border border-[#2D3139] rounded px-3 py-1.5 text-xs font-mono text-white focus:outline-none focus:border-[#3B82F6]"
                >
                  <option value="starter">Starter</option>
                  <option value="professional">Professional</option>
                  <option value="enterprise">Enterprise</option>
                </select>
              </div>
            </div>

            <div className="flex flex-col sm:flex-row gap-2 pt-1">
              <button
                onClick={() => handleFireWebhook()}
                disabled={loading}
                className="flex-1 py-2 px-4 bg-[#3B82F6] hover:bg-blue-600 text-white font-semibold text-xs rounded border border-blue-400/30 uppercase tracking-wider transition-colors flex items-center justify-center space-x-2"
              >
                <Send className="w-3.5 h-3.5" />
                <span>Simulate Webhook Ingestion</span>
              </button>

              <button
                onClick={handleDuplicateFire}
                disabled={loading}
                className="py-2 px-4 bg-[#2D3139] hover:bg-[#3F444E] text-white font-semibold text-xs rounded border border-[#3F444E] uppercase tracking-wider transition-colors flex items-center justify-center space-x-2"
              >
                <RefreshCw className="w-3.5 h-3.5 text-green-400" />
                <span>Fire Duplicate</span>
              </button>
            </div>
          </div>

          {/* Webhook Execution Response Display */}
          <div className="bg-[#0F1115] border border-[#2D3139] rounded p-3 font-mono flex flex-col justify-between">
            <div>
              <span className="text-[10px] text-[#9CA3AF] uppercase block mb-2">Latest Ingestion Telemetry:</span>

              {lastResult ? (
                <div className="space-y-2">
                  <div className="flex items-center space-x-2">
                    {lastResult.action_taken === 'IDEMPOTENT_SKIPPED' ? (
                      <ShieldCheck className="w-4 h-4 text-green-400" />
                    ) : lastResult.success ? (
                      <CheckCircle2 className="w-4 h-4 text-blue-400" />
                    ) : (
                      <AlertCircle className="w-4 h-4 text-red-400" />
                    )}
                    <span className="font-bold text-xs text-white uppercase">
                      HTTP {lastResult.status_code} • {lastResult.action_taken}
                    </span>
                  </div>

                  <div className="text-xs text-[#D1D5DB] bg-[#161920] border border-[#2D3139] p-2.5 rounded leading-relaxed">
                    {lastResult.message}
                  </div>
                </div>
              ) : (
                <div className="text-[#9CA3AF] text-xs py-8 text-center">
                  No webhook event processed yet. Click 'Simulate Webhook Ingestion'.
                </div>
              )}
            </div>

            {lastResult && (
              <div className="text-[10px] text-[#9CA3AF] pt-2 border-t border-[#2D3139]">
                EVENT_ID: <span className="text-white">{lastResult.event_id}</span>
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Webhook Ingestion Logs History */}
      <div className="bg-[#161920] border border-[#2D3139] rounded-lg overflow-hidden">
        <div className="bg-[#1C2028] px-4 py-2.5 border-b border-[#2D3139]">
          <h3 className="text-[11px] font-bold text-white uppercase tracking-wider">Webhook Execution Log (`webhook_logs` Table)</h3>
        </div>

        <div className="p-3 space-y-1.5 max-h-52 overflow-y-auto font-mono text-xs">
          {logsHistory.map((log, idx) => (
            <div
              key={idx}
              className="bg-[#0F1115] border border-[#2D3139] rounded p-2.5 flex justify-between items-center"
            >
              <div className="flex items-center space-x-3">
                <span className="text-blue-400 font-semibold text-[11px]">{log.event_id}</span>
                <span
                  className={`px-2 py-0.5 rounded text-[9px] font-bold uppercase ${
                    log.action_taken === 'IDEMPOTENT_SKIPPED'
                      ? 'bg-[#161920] text-green-400 border border-green-500/30'
                      : 'bg-[#161920] text-blue-400 border border-blue-500/30'
                  }`}
                >
                  {log.action_taken}
                </span>
              </div>
              <span className="text-[#D1D5DB] text-[11px]">{log.message}</span>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
};

