import React, { useEffect, useState } from 'react';
import { Download } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { formatDuration } from '../components/Ui';

const REPORT_TYPES = [
  { key: 'all_attendances', label: 'All Attendances' },
  { key: 'concluded_attendances', label: 'Concluded Attendances' },
  { key: 'avg_times_attendant', label: 'Average Times by Attendant' },
  { key: 'coded_services', label: 'Performed Coded Services' },
  { key: 'unit_services', label: 'Unit Available Services' },
  { key: 'global_services', label: 'Global Available Services' },
  { key: 'unit_allocations', label: 'Unit Staff Allocations' },
  { key: 'profiles', label: 'Profiles & Permissions' },
];

export const ReportsPage: React.FC = () => {
  const { user } = useAuth();
  const [from, setFrom] = useState(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10));
  const [to, setTo] = useState(new Date().toISOString().slice(0, 10));
  const [charts, setCharts] = useState<any>(null);
  const [reportType, setReportType] = useState('all_attendances');
  const [report, setReport] = useState<any>(null);

  const loadAll = async () => {
    const [cRes, rRes] = await Promise.all([
      api.get('/reports/charts', { params: { from, to } }),
      api.get('/reports/report', { params: { type: reportType, from, to } }),
    ]);
    setCharts(cRes.data);
    setReport(rRes.data);
  };

  useEffect(() => {
    loadAll();
  }, [user?.current_unit?.id, reportType]);

  const exportCsv = () => {
    if (!report?.columns?.length) return;
    const escape = (v: any) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const lines = [
      report.columns.map(escape).join(','),
      ...(report.rows ?? []).map((r: any[]) => r.map(escape).join(',')),
    ];
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `${reportType}_${from}_${to}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  const maxStatus = Math.max(1, ...(charts?.by_status?.map((s: any) => Number(s.total)) ?? [1]));

  return (
    <div className="space-y-6">
      <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs flex flex-wrap items-end gap-4">
        <div>
          <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">From</label>
          <input type="date" value={from} onChange={(e) => setFrom(e.target.value)} className="px-3 py-2 rounded-xl border border-slate-200 text-sm" />
        </div>
        <div>
          <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">To</label>
          <input type="date" value={to} onChange={(e) => setTo(e.target.value)} className="px-3 py-2 rounded-xl border border-slate-200 text-sm" />
        </div>
        <button type="button" onClick={loadAll} className="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">
          Apply Filter
        </button>
      </div>

      {/* Charts */}
      {charts && (
        <div className="grid lg:grid-cols-3 gap-5">
          <div className="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
            <h3 className="font-bold text-slate-900 mb-4">Attendances by Status</h3>
            <div className="space-y-3">
              {charts.by_status?.map((s: any) => (
                <div key={s.status}>
                  <div className="flex justify-between text-xs font-medium text-slate-700 mb-1">
                    <span className="capitalize">
                      {({
                        emitida: 'Waiting',
                        chamado: 'Called',
                        iniciado: 'In Progress',
                        encerrado: 'Finished',
                        nao_compareceu: 'No Show',
                        cancelada: 'Canceled',
                        erro_triagem: 'Redirected',
                      } as Record<string, string>)[s.status] ?? s.status}
                    </span>
                    <span>{s.total}</span>
                  </div>
                  <div className="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                    <div
                      className="h-full bg-blue-600 rounded-full"
                      style={{ width: `${(Number(s.total) / maxStatus) * 100}%` }}
                    />
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div className="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
            <h3 className="font-bold text-slate-900 mb-4">Finished by Service</h3>
            <div className="space-y-2.5">
              {charts.by_service?.length ? (
                charts.by_service.map((s: any) => (
                  <div key={s.label} className="flex items-center justify-between p-2.5 rounded-xl bg-blue-50/60">
                    <span className="text-sm font-medium text-slate-800">{s.label}</span>
                    <span className="font-bold text-blue-700">{s.total}</span>
                  </div>
                ))
              ) : (
                <p className="text-xs text-slate-400">No finished attendances in range.</p>
              )}
            </div>
          </div>

          <div className="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs">
            <h3 className="font-bold text-slate-900 mb-4">Average Durations</h3>
            <div className="grid grid-cols-2 gap-3">
              <div className="p-3 rounded-xl bg-slate-50">
                <span className="text-[11px] uppercase text-slate-500">Avg Wait</span>
                <p className="text-xl font-bold text-blue-700">{formatDuration(charts.avg_times?.avg_wait)}</p>
              </div>
              <div className="p-3 rounded-xl bg-slate-50">
                <span className="text-[11px] uppercase text-slate-500">Displacement</span>
                <p className="text-xl font-bold text-slate-800">{formatDuration(charts.avg_times?.avg_displacement)}</p>
              </div>
              <div className="p-3 rounded-xl bg-slate-50">
                <span className="text-[11px] uppercase text-slate-500">Avg Service</span>
                <p className="text-xl font-bold text-emerald-700">{formatDuration(charts.avg_times?.avg_service)}</p>
              </div>
              <div className="p-3 rounded-xl bg-slate-50">
                <span className="text-[11px] uppercase text-slate-500">Total Stay</span>
                <p className="text-xl font-bold text-slate-800">{formatDuration(charts.avg_times?.avg_total)}</p>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Tabular Report */}
      <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div className="p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <select
              value={reportType}
              onChange={(e) => setReportType(e.target.value)}
              className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm font-medium"
            >
              {REPORT_TYPES.map((rt) => (
                <option key={rt.key} value={rt.key}>
                  {rt.label}
                </option>
              ))}
            </select>
          </div>
          <button
            type="button"
            onClick={exportCsv}
            className="px-4 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-semibold flex items-center gap-2 cursor-pointer"
          >
            <Download className="w-4 h-4" />
            Export CSV
          </button>
        </div>

        <div className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
              <tr>
                {report?.columns?.map((c: string) => (
                  <th key={c} className="px-5 py-3">{c}</th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {!report?.rows?.length ? (
                <tr>
                  <td colSpan={report?.columns?.length || 1} className="px-5 py-8 text-center text-slate-400">
                    No records found.
                  </td>
                </tr>
              ) : (
                report.rows.map((row: any[], i: number) => (
                  <tr key={i} className="hover:bg-blue-50/30">
                    {row.map((cell, j) => (
                      <td key={j} className="px-5 py-3 text-slate-700">{String(cell ?? '—')}</td>
                    ))}
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
};
