import React, { useEffect, useState } from 'react';
import { Archive, Plus, RotateCcw, Trash2 } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal } from '../components/Ui';

export const UnitSettingsPage: React.FC = () => {
  const { user } = useAuth();
  const [tab, setTab] = useState<'services' | 'triage' | 'staff'>('services');
  const [data, setData] = useState<any>(null);
  const [attachModal, setAttachModal] = useState(false);
  const [attachForm, setAttachForm] = useState({
    servico_id: '',
    sigla: 'SRV',
    departamento_id: '',
    tipo: 1,
    peso: 1,
    numero_inicial: 1,
    incremento: 1,
    mensagem: '',
  });
  const [printForm, setPrintForm] = useState<any>({});
  const [msg, setMsg] = useState('');

  const load = async () => {
    const res = await api.get('/unit-settings');
    setData(res.data);
    setPrintForm({
      impressao_cabecalho: res.data.unit.impressao_cabecalho,
      impressao_rodape: res.data.unit.impressao_rodape,
      impressao_exibir_data: res.data.unit.impressao_exibir_data,
      impressao_exibir_prioridade: res.data.unit.impressao_exibir_prioridade,
      impressao_exibir_nome_unidade: res.data.unit.impressao_exibir_nome_unidade,
      impressao_exibir_nome_servico: res.data.unit.impressao_exibir_nome_servico,
      impressao_exibir_mensagem_servico: res.data.unit.impressao_exibir_mensagem_servico,
    });
  };

  useEffect(() => {
    load();
  }, [user?.current_unit?.id]);

  const attachService = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/unit-settings/services', {
      ...attachForm,
      servico_id: Number(attachForm.servico_id),
      departamento_id: attachForm.departamento_id ? Number(attachForm.departamento_id) : null,
    });
    setAttachModal(false);
    load();
  };

  const detachService = async (servicoId: number) => {
    await api.delete(`/unit-settings/services/${servicoId}`);
    load();
  };

  const resetCounter = async (servicoId: number) => {
    await api.post(`/unit-settings/counters/${servicoId}/reset`);
    setMsg('Counter reset to initial number.');
    load();
  };

  const savePrint = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/unit-settings/print', printForm);
    setMsg('Print settings saved.');
    load();
  };

  const archiveAll = async () => {
    const res = await api.post('/unit-settings/archive');
    setMsg(res.data.message);
    load();
  };

  const toggleStaffService = async (userId: number, servicoId: number, enabled: boolean) => {
    await api.post('/unit-settings/staff-service', { user_id: userId, servico_id: servicoId, enabled });
    load();
  };

  return (
    <div className="space-y-6">
      <div className="flex gap-2 bg-white p-1.5 rounded-2xl border border-slate-200 w-fit">
        {(['services', 'triage', 'staff'] as const).map((t) => (
          <button
            key={t}
            type="button"
            onClick={() => setTab(t)}
            className={`px-4 py-2 rounded-xl text-sm font-semibold capitalize transition cursor-pointer ${
              tab === t ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-blue-50'
            }`}
          >
            {t === 'triage' ? 'Triage & Print' : t === 'staff' ? 'Staff Services' : 'Services'}
          </button>
        ))}
      </div>

      {msg && (
        <div className="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-sm">
          {msg}
        </div>
      )}

      {tab === 'services' && (
        <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
          <div className="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 className="font-bold text-slate-900">Branch Services</h3>
            {data?.available_services?.length > 0 && (
              <button
                type="button"
                onClick={() => {
                  setAttachForm({
                    servico_id: String(data.available_services[0].id),
                    sigla: 'SRV',
                    departamento_id: '',
                    tipo: 1,
                    peso: 1,
                    numero_inicial: 1,
                    incremento: 1,
                    mensagem: '',
                  });
                  setAttachModal(true);
                }}
                className="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer"
              >
                <Plus className="w-4 h-4" />
                Attach Service
              </button>
            )}
          </div>
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
              <tr>
                <th className="px-5 py-3">Sigla</th>
                <th className="px-5 py-3">Service</th>
                <th className="px-5 py-3">Type</th>
                <th className="px-5 py-3">Next #</th>
                <th className="px-5 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {data?.attached_services?.map((s: any) => (
                <tr key={s.servico_id}>
                  <td className="px-5 py-3 font-bold text-blue-700">{s.sigla}</td>
                  <td className="px-5 py-3 font-medium text-slate-800">{s.servico_nome}</td>
                  <td className="px-5 py-3 text-slate-600">
                    {s.tipo === 2 ? 'Normal Only' : s.tipo === 3 ? 'Priority Only' : 'All'}
                  </td>
                  <td className="px-5 py-3 font-mono text-slate-700">{s.contador}</td>
                  <td className="px-5 py-3 text-right space-x-2">
                    <button
                      type="button"
                      onClick={() => resetCounter(s.servico_id)}
                      className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold cursor-pointer"
                    >
                      <RotateCcw className="w-3.5 h-3.5" />
                      Reset #
                    </button>
                    <button
                      type="button"
                      onClick={() => detachService(s.servico_id)}
                      className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {tab === 'triage' && (
        <div className="grid lg:grid-cols-2 gap-6">
          <form onSubmit={savePrint} className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h3 className="font-bold text-slate-900">Thermal Ticket Print Settings</h3>
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">Header</label>
              <input
                value={printForm.impressao_cabecalho ?? ''}
                onChange={(e) => setPrintForm({ ...printForm, impressao_cabecalho: e.target.value })}
                className="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">Footer</label>
              <input
                value={printForm.impressao_rodape ?? ''}
                onChange={(e) => setPrintForm({ ...printForm, impressao_rodape: e.target.value })}
                className="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm"
              />
            </div>
            <div className="space-y-2 pt-2">
              {[
                ['impressao_exibir_data', 'Show date & time'],
                ['impressao_exibir_prioridade', 'Show priority label'],
                ['impressao_exibir_nome_unidade', 'Show branch name'],
                ['impressao_exibir_nome_servico', 'Show service name'],
                ['impressao_exibir_mensagem_servico', 'Show service custom message'],
              ].map(([key, label]) => (
                <label key={key} className="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={Boolean(printForm[key])}
                    onChange={(e) => setPrintForm({ ...printForm, [key]: e.target.checked })}
                  />
                  {label}
                </label>
              ))}
            </div>
            <button type="submit" className="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">
              Save Print Settings
            </button>
          </form>

          <div className="bg-white rounded-2xl border border-rose-200 p-6 space-y-4 h-fit">
            <h3 className="font-bold text-rose-700">End-of-Day Maintenance</h3>
            <p className="text-sm text-slate-600">
              Archive all active tickets into historical reports, clear lobby display calls, and reset service counters back to their initial numbers.
            </p>
            <button
              type="button"
              onClick={archiveAll}
              className="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold flex items-center gap-2 cursor-pointer"
            >
              <Archive className="w-4 h-4" />
              Archive & Reset Counters
            </button>
          </div>
        </div>
      )}

      {tab === 'staff' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <h3 className="font-bold text-slate-900">Staff Service Assignments</h3>
          <div className="divide-y divide-slate-100">
            {data?.staff?.map((st: any) => {
              const assignedIds = st.services.map((s: any) => s.servico_id);
              return (
                <div key={st.user_id} className="py-4">
                  <div className="flex items-center justify-between mb-2">
                    <span className="font-semibold text-slate-800">{st.name} (@{st.login})</span>
                    <span className="text-xs px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">{st.perfil}</span>
                  </div>
                  <div className="flex flex-wrap gap-2">
                    {data?.attached_services?.map((srv: any) => {
                      const active = assignedIds.includes(srv.servico_id);
                      return (
                        <button
                          key={srv.servico_id}
                          type="button"
                          onClick={() => toggleStaffService(st.user_id, srv.servico_id, !active)}
                          className={`px-3 py-1.5 rounded-xl text-xs font-semibold border transition cursor-pointer ${
                            active
                              ? 'bg-blue-600 text-white border-blue-600'
                              : 'bg-white text-slate-600 border-slate-200 hover:border-blue-400'
                          }`}
                        >
                          {srv.servico_nome}
                        </button>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      <Modal open={attachModal} onClose={() => setAttachModal(false)} title="Attach Service to Unit">
        <form onSubmit={attachService} className="space-y-3.5">
          <select
            required
            value={attachForm.servico_id}
            onChange={(e) => setAttachForm({ ...attachForm, servico_id: e.target.value })}
            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
          >
            {data?.available_services?.map((s: any) => (
              <option key={s.id} value={s.id}>{s.nome}</option>
            ))}
          </select>
          <div className="grid grid-cols-2 gap-3">
            <input
              required
              maxLength={3}
              placeholder="Prefix (e.g. INF)"
              value={attachForm.sigla}
              onChange={(e) => setAttachForm({ ...attachForm, sigla: e.target.value.toUpperCase() })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
            <select
              value={attachForm.tipo}
              onChange={(e) => setAttachForm({ ...attachForm, tipo: Number(e.target.value) })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              <option value={1}>All Tickets</option>
              <option value={2}>Normal Only</option>
              <option value={3}>Priority Only</option>
            </select>
          </div>
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Attach Service
          </button>
        </form>
      </Modal>
    </div>
  );
};
