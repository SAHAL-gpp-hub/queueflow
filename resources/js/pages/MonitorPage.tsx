import React, { useEffect, useState } from 'react';
import { ArrowRightLeft, Ban, RotateCcw, Search } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal, StatusBadge } from '../components/Ui';

export const MonitorPage: React.FC = () => {
  const { user } = useAuth();
  const [data, setData] = useState<any>(null);
  const [searchQuery, setSearchQuery] = useState('');
  const [searchResults, setSearchResults] = useState<any[] | null>(null);
  const [transferTicket, setTransferTicket] = useState<any>(null);
  const [transferForm, setTransferForm] = useState({ servico_id: '', prioridade_id: '' });

  const load = async () => {
    const res = await api.get('/monitor');
    setData(res.data);
  };

  useEffect(() => {
    load();
    const timer = setInterval(load, 5000);
    return () => clearInterval(timer);
  }, [user?.current_unit?.id]);

  const doSearch = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!searchQuery.trim()) {
      setSearchResults(null);
      return;
    }
    const res = await api.get('/monitor/search', { params: { q: searchQuery } });
    setSearchResults(res.data.tickets);
  };

  const handleTransfer = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!transferTicket) return;
    await api.post(`/monitor/${transferTicket.id}/transfer`, {
      servico_id: Number(transferForm.servico_id),
      prioridade_id: Number(transferForm.prioridade_id),
    });
    setTransferTicket(null);
    load();
    if (searchResults) {
      const res = await api.get('/monitor/search', { params: { q: searchQuery } });
      setSearchResults(res.data.tickets);
    }
  };

  const handleCancel = async (id: number) => {
    await api.post(`/monitor/${id}/cancel`);
    load();
    if (searchResults) {
      const res = await api.get('/monitor/search', { params: { q: searchQuery } });
      setSearchResults(res.data.tickets);
    }
  };

  const handleReactivate = async (id: number) => {
    await api.post(`/monitor/${id}/reactivate`);
    load();
    if (searchResults) {
      const res = await api.get('/monitor/search', { params: { q: searchQuery } });
      setSearchResults(res.data.tickets);
    }
  };

  const openTransfer = (t: any) => {
    setTransferTicket(t);
    setTransferForm({
      servico_id: String(t.servico_id),
      prioridade_id: String(t.prioridade_id),
    });
  };

  return (
    <div className="space-y-6">
      <form
        onSubmit={doSearch}
        className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs flex gap-3"
      >
        <div className="relative flex-1">
          <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            placeholder="Search tickets by number (e.g. INF001) or customer..."
            className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm"
          />
        </div>
        <button
          type="submit"
          className="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer"
        >
          Search
        </button>
        {searchResults && (
          <button
            type="button"
            onClick={() => {
              setSearchQuery('');
              setSearchResults(null);
            }}
            className="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-sm font-semibold cursor-pointer"
          >
            Clear
          </button>
        )}
      </form>

      {searchResults && (
        <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div className="px-5 py-3.5 bg-blue-50/70 border-b border-blue-100 font-semibold text-sm text-blue-900">
            Search Results ({searchResults.length})
          </div>
          <div className="divide-y divide-slate-100">
            {searchResults.map((t) => (
              <div key={t.id} className="px-5 py-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <span className="font-bold text-blue-700 mr-2">{t.senha_formatada}</span>
                  <span className="text-sm text-slate-800">{t.servico?.nome}</span>
                  <span className="text-xs text-slate-500 ml-2">({t.prioridade?.nome})</span>
                  {t.cliente && <span className="text-xs text-slate-500 ml-2">· {t.cliente.nome}</span>}
                </div>
                <div className="flex items-center gap-2">
                  <StatusBadge status={t.status} />
                  {!t.dt_fim && (
                    <>
                      <button
                        type="button"
                        onClick={() => openTransfer(t)}
                        className="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold cursor-pointer"
                      >
                        Transfer
                      </button>
                      <button
                        type="button"
                        onClick={() => handleCancel(t.id)}
                        className="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer"
                      >
                        Cancel
                      </button>
                    </>
                  )}
                  {(t.status === 'cancelada' || t.status === 'nao_compareceu') && (
                    <button
                      type="button"
                      onClick={() => handleReactivate(t.id)}
                      className="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold cursor-pointer"
                    >
                      Reactivate
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Active Attendances */}
      {data?.active_attendances?.length > 0 && (
        <div className="bg-white rounded-2xl border border-slate-200 shadow-xs p-5">
          <h3 className="font-bold text-slate-900 mb-3">In Progress / Called Now</h3>
          <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
            {data.active_attendances.map((a: any) => (
              <div key={a.id} className="p-3.5 rounded-xl bg-blue-50/50 border border-blue-200 flex items-center justify-between">
                <div>
                  <span className="text-lg font-bold text-blue-700">{a.senha_formatada}</span>
                  <p className="text-xs text-slate-600">{a.servico?.nome}</p>
                  <p className="text-[11px] text-slate-500">
                    {a.usuario?.full_name} · {a.local?.nome} #{a.num_local}
                  </p>
                </div>
                <StatusBadge status={a.status} />
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Waiting Queues per Service */}
      <div className="grid md:grid-cols-2 gap-5">
        {data?.services?.map((srv: any) => (
          <div key={srv.servico_id} className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div className="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
              <div>
                <span className="text-xs font-bold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-md mr-2">
                  {srv.sigla}
                </span>
                <span className="font-bold text-slate-900">{srv.nome}</span>
              </div>
              <span className="text-xs font-bold px-2.5 py-1 rounded-full bg-blue-600 text-white">
                {srv.waiting_count} waiting
              </span>
            </div>
            <div className="divide-y divide-slate-100 max-h-72 overflow-y-auto">
              {srv.tickets.length === 0 ? (
                <p className="text-xs text-slate-400 text-center py-6">Queue empty</p>
              ) : (
                srv.tickets.map((t: any) => (
                  <div key={t.id} className="px-5 py-3 flex items-center justify-between gap-2">
                    <div>
                      <span className="font-bold text-blue-700 mr-2">{t.senha_formatada}</span>
                      <span
                        className="text-[11px] font-semibold px-2 py-0.5 rounded-full text-white"
                        style={{ backgroundColor: t.prioridade?.cor ?? '#2563EB' }}
                      >
                        {t.prioridade?.nome}
                      </span>
                      {t.cliente && <span className="text-xs text-slate-500 ml-2">{t.cliente.nome}</span>}
                    </div>
                    <div className="flex items-center gap-1.5">
                      <button
                        type="button"
                        onClick={() => openTransfer(t)}
                        title="Transfer"
                        className="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 cursor-pointer"
                      >
                        <ArrowRightLeft className="w-4 h-4" />
                      </button>
                      <button
                        type="button"
                        onClick={() => handleCancel(t.id)}
                        title="Cancel"
                        className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                      >
                        <Ban className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>
        ))}
      </div>

      {/* Transfer Modal */}
      <Modal
        open={Boolean(transferTicket)}
        onClose={() => setTransferTicket(null)}
        title={`Transfer Ticket ${transferTicket?.senha_formatada ?? ''}`}
      >
        <form onSubmit={handleTransfer} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Target Service
            </label>
            <select
              value={transferForm.servico_id}
              onChange={(e) => setTransferForm({ ...transferForm, servico_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              {data?.services?.map((s: any) => (
                <option key={s.servico_id} value={s.servico_id}>
                  {s.nome}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Priority
            </label>
            <select
              value={transferForm.prioridade_id}
              onChange={(e) => setTransferForm({ ...transferForm, prioridade_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              {data?.priorities?.map((p: any) => (
                <option key={p.id} value={p.id}>
                  {p.nome}
                </option>
              ))}
            </select>
          </div>
          <button
            type="submit"
            className="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm cursor-pointer"
          >
            Confirm Transfer
          </button>
        </form>
      </Modal>
    </div>
  );
};
