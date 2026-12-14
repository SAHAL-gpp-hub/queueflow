import React from 'react';
import { X } from 'lucide-react';

export const StatusBadge: React.FC<{ status: string }> = ({ status }) => {
  const map: Record<string, { label: string; cls: string }> = {
    emitida: { label: 'Waiting', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
    chamado: { label: 'Called', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    iniciado: { label: 'In Progress', cls: 'bg-sky-50 text-sky-700 border-sky-200' },
    encerrado: { label: 'Finished', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    nao_compareceu: { label: 'No Show', cls: 'bg-rose-50 text-rose-700 border-rose-200' },
    cancelada: { label: 'Canceled', cls: 'bg-slate-100 text-slate-600 border-slate-200' },
    erro_triagem: { label: 'Redirected', cls: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
    agendado: { label: 'Scheduled', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
    confirmado: { label: 'Confirmed', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  };
  const item = map[status] ?? { label: status, cls: 'bg-slate-100 text-slate-700 border-slate-200' };
  return (
    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${item.cls}`}>
      {item.label}
    </span>
  );
};

export const Modal: React.FC<{
  open: boolean;
  onClose: () => void;
  title: string;
  children: React.ReactNode;
  maxWidth?: string;
}> = ({ open, onClose, title, children, maxWidth = 'max-w-lg' }) => {
  if (!open) return null;
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs p-4">
      <div className={`w-full ${maxWidth} bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden`}>
        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50/70">
          <h3 className="text-base font-semibold text-slate-900">{title}</h3>
          <button
            type="button"
            onClick={onClose}
            className="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
          >
            <X className="w-4 h-4" />
          </button>
        </div>
        <div className="p-6 max-h-[80vh] overflow-y-auto">{children}</div>
      </div>
    </div>
  );
};

export const formatDuration = (seconds?: number | null): string => {
  if (seconds === null || seconds === undefined) return '—';
  const s = Math.max(0, Math.floor(seconds));
  const m = Math.floor(s / 60);
  const rem = s % 60;
  if (m >= 60) {
    const h = Math.floor(m / 60);
    return `${h}h ${m % 60}m`;
  }
  return m > 0 ? `${m}m ${rem}s` : `${rem}s`;
};
