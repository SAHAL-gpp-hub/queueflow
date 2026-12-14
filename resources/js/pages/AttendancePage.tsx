import React, { useEffect, useState } from 'react';
import {
  ArrowRightLeft,
  Bell,
  CheckCircle,
  MapPin,
  PhoneCall,
  Play,
  RotateCcw,
  UserX,
} from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal, StatusBadge, formatDuration } from '../components/Ui';

export const AttendancePage: React.FC = () => {
  const { user } = useAuth();
  const [data, setData] = useState<any>(null);
  const [tipoFiltro, setTipoFiltro] = useState('todos');
  const [localModal, setLocalModal] = useState(false);
  const [localForm, setLocalForm] = useState({ local_id: 1, num_local: 1, tipo: 'todos' });

  // Finish / Redirect form state
  const [selectedSubServices, setSelectedSubServices] = useState<number[]>([]);
  const [resolucao, setResolucao] = useState<'resolvido' | 'pendente'>('resolvido');
  const [observacao, setObservacao] = useState('');
  const [redirectModal, setRedirectModal] = useState(false);
  const [redirectForm, setRedirectForm] = useState({ servico_id: '', usuario_id: '' });
  const [error, setError] = useState('');

  const load = async () => {
    try {
      const res = await api.get('/attendance', { params: { tipo: tipoFiltro } });
      setData(res.data);
      if (res.data.current_local) {
        setLocalForm({
          local_id: res.data.current_local.id,
          num_local: res.data.num_local ?? 1,
          tipo: res.data.tipo_atendimento ?? 'todos',
        });
      }
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Failed to load attendance workspace.');
    }
  };

  useEffect(() => {
    load();
    const timer = setInterval(load, 4000);
    return () => clearInterval(timer);
  }, [user?.current_unit?.id, tipoFiltro]);

  const saveLocal = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/attendance/local', localForm);
    setLocalModal(false);
    load();
  };

  const callNext = async (servicoId?: number) => {
    setError('');
    try {
      await api.post('/attendance/call-next', { tipo: tipoFiltro, servico_id: servicoId ?? null });
      load();
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Failed to call next ticket.');
    }
  };

  const callSpecific = async (id: number) => {
    setError('');
    try {
      await api.post(`/attendance/call/${id}`);
      load();
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Failed to call ticket.');
    }
  };

  const callAgain = async () => {
    await api.post('/attendance/call-again');
  };

  const startTicket = async () => {
    setSelectedSubServices([]);
    setObservacao('');
    await api.post('/attendance/start');
    load();
  };

  const noShow = async () => {
    await api.post('/attendance/no-show');
    load();
  };

  const finishTicket = async (e: React.FormEvent) => {
    e.preventDefault();
    const servicos =
      selectedSubServices.length > 0
        ? selectedSubServices
        : data?.current?.servico_id
        ? [data.current.servico_id]
        : [];
    await api.post('/attendance/finish', {
      servicos,
      resolucao,
      observacao,
    });
    setSelectedSubServices([]);
    setObservacao('');
    load();
  };

  const redirectTicket = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!redirectForm.servico_id) return;
    await api.post('/attendance/redirect', {
      servico_id: Number(redirectForm.servico_id),
      usuario_id: redirectForm.usuario_id ? Number(redirectForm.usuario_id) : null,
    });
    setRedirectModal(false);
    load();
  };

  const current = data?.current;
  const subServices = current?.servico?.sub_servicos ?? [];

  return (
    <div className="space-y-6">
      {/* Header Bar */}
      <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <div className="px-3.5 py-2 rounded-xl bg-blue-50 border border-blue-200 flex items-center gap-2">
            <MapPin className="w-4 h-4 text-blue-600" />
            <span className="text-sm font-semibold text-blue-900">
              {data?.current_local?.nome ?? 'Counter'} #{data?.num_local ?? 1}
            </span>
          </div>
          <button
            type="button"
            onClick={() => setLocalModal(true)}
            className="text-xs font-semibold text-blue-600 hover:underline cursor-pointer"
          >
            Change Counter
          </button>
        </div>

        <div className="flex items-center gap-2">
          {(['todos', 'normal', 'prioridade', 'agendamento'] as const).map((t) => (
            <button
              key={t}
              type="button"
              onClick={() => setTipoFiltro(t)}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold capitalize transition cursor-pointer ${
                tipoFiltro === t
                  ? 'bg-blue-600 text-white'
                  : 'bg-slate-100 text-slate-600 hover:bg-blue-50 hover:text-blue-700'
              }`}
            >
              {t === 'todos' ? 'All' : t === 'prioridade' ? 'Priority' : t === 'agendamento' ? 'Scheduled' : 'Normal'}
            </button>
          ))}
        </div>
      </div>

      {error && (
        <div className="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
          {error}
        </div>
      )}

      <div className="grid lg:grid-cols-12 gap-6">
        {/* Left: Active Ticket Stage */}
        <div className="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-xs p-6">
          {!current ? (
            <div className="text-center py-12 space-y-5">
              <div className="w-16 h-16 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center mx-auto">
                <PhoneCall className="w-8 h-8" />
              </div>
              <div>
                <h3 className="text-lg font-bold text-slate-900">Ready for Next Ticket</h3>
                <p className="text-sm text-slate-500 mt-1">
                  {data?.queue?.length ?? 0} ticket(s) waiting in your queue
                </p>
              </div>
              <button
                type="button"
                disabled={!data?.queue?.length}
                onClick={() => callNext()}
                className="px-8 py-3.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-semibold text-base shadow-md shadow-blue-600/20 transition cursor-pointer"
              >
                Call Next Ticket
              </button>

              {data?.behavior?.callTicketByService && data?.user_services?.length > 1 && (
                <div className="pt-4 border-t border-slate-100">
                  <p className="text-xs font-semibold text-slate-400 uppercase mb-2">
                    Or Call by Specific Service
                  </p>
                  <div className="flex flex-wrap justify-center gap-2">
                    {data.user_services.map((s: any) => (
                      <button
                        key={s.id}
                        type="button"
                        onClick={() => callNext(s.id)}
                        className="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold cursor-pointer"
                      >
                        {s.nome}
                      </button>
                    ))}
                  </div>
                </div>
              )}
            </div>
          ) : (
            <div className="space-y-6">
              <div className="flex items-start justify-between gap-4 pb-5 border-b border-slate-100">
                <div>
                  <div className="flex items-center gap-2.5">
                    <span className="text-4xl font-black text-blue-700 tracking-tight">
                      {current.senha_formatada}
                    </span>
                    <StatusBadge status={current.status} />
                  </div>
                  <p className="text-sm font-semibold text-slate-800 mt-1">
                    {current.servico?.nome} ·{' '}
                    <span style={{ color: current.prioridade?.cor }}>{current.prioridade?.nome}</span>
                  </p>
                  {current.cliente && (
                    <p className="text-xs text-slate-500 mt-1">
                      Customer: <strong>{current.cliente.nome}</strong> ({current.cliente.documento})
                    </p>
                  )}
                </div>
                <div className="text-right text-xs text-slate-500">
                  <p>Wait: {formatDuration(current.tempo_espera)}</p>
                  <p className="mt-0.5">Called: {new Date(current.dt_cha).toLocaleTimeString()}</p>
                </div>
              </div>

              {current.status === 'chamado' && (
                <div className="flex flex-wrap gap-3">
                  <button
                    type="button"
                    onClick={startTicket}
                    className="flex-1 py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm flex items-center justify-center gap-2 shadow-sm cursor-pointer"
                  >
                    <Play className="w-4 h-4" />
                    Start Attendance
                  </button>
                  <button
                    type="button"
                    onClick={callAgain}
                    className="py-3 px-4 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-semibold text-sm flex items-center gap-2 cursor-pointer"
                  >
                    <Bell className="w-4 h-4" />
                    Call Again
                  </button>
                  <button
                    type="button"
                    onClick={noShow}
                    className="py-3 px-4 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-sm flex items-center gap-2 cursor-pointer"
                  >
                    <UserX className="w-4 h-4" />
                    No Show
                  </button>
                </div>
              )}

              {current.status === 'iniciado' && (
                <form onSubmit={finishTicket} className="space-y-4">
                  {subServices.length > 0 && (
                    <div>
                      <label className="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">
                        Performed Sub-services
                      </label>
                      <div className="grid sm:grid-cols-2 gap-2">
                        {subServices.map((sub: any) => {
                          const checked = selectedSubServices.includes(sub.id);
                          return (
                            <label
                              key={sub.id}
                              className={`flex items-center gap-2.5 p-2.5 rounded-xl border text-sm cursor-pointer transition ${
                                checked
                                  ? 'bg-blue-50 border-blue-400 text-blue-900'
                                  : 'border-slate-200 text-slate-700'
                              }`}
                            >
                              <input
                                type="checkbox"
                                checked={checked}
                                onChange={() =>
                                  setSelectedSubServices((prev) =>
                                    checked ? prev.filter((i) => i !== sub.id) : [...prev, sub.id]
                                  )
                                }
                              />
                              {sub.nome}
                            </label>
                          );
                        })}
                      </div>
                    </div>
                  )}

                  <div className="grid sm:grid-cols-2 gap-4">
                    <div>
                      <label className="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Resolution
                      </label>
                      <select
                        value={resolucao}
                        onChange={(e) => setResolucao(e.target.value as any)}
                        className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
                      >
                        <option value="resolvido">Resolved</option>
                        <option value="pendente">Pending</option>
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Notes
                      </label>
                      <input
                        value={observacao}
                        onChange={(e) => setObservacao(e.target.value)}
                        placeholder="Optional attendance notes..."
                        className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
                      />
                    </div>
                  </div>

                  <div className="flex flex-wrap gap-3 pt-2">
                    <button
                      type="submit"
                      className="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer"
                    >
                      <CheckCircle className="w-4 h-4" />
                      Finish Attendance
                    </button>
                    <button
                      type="button"
                      onClick={() => setRedirectModal(true)}
                      className="py-3 px-4 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-sm flex items-center gap-2 cursor-pointer"
                    >
                      <ArrowRightLeft className="w-4 h-4" />
                      Redirect (Triage Error)
                    </button>
                  </div>
                </form>
              )}
            </div>
          )}
        </div>

        {/* Right: Waiting Queue */}
        <div className="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-xs p-5 flex flex-col">
          <div className="flex items-center justify-between mb-4">
            <h3 className="font-bold text-slate-900">
              My Queue ({data?.queue?.length ?? 0})
            </h3>
            <button
              type="button"
              onClick={load}
              className="p-1.5 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50"
            >
              <RotateCcw className="w-4 h-4" />
            </button>
          </div>

          <div className="space-y-2.5 max-h-[500px] overflow-y-auto">
            {!data?.queue?.length ? (
              <p className="text-sm text-slate-400 text-center py-8">No tickets waiting.</p>
            ) : (
              data.queue.map((t: any, idx: number) => (
                <div
                  key={t.id}
                  className={`p-3.5 rounded-xl border flex items-center justify-between gap-3 ${
                    idx === 0 ? 'bg-blue-50/70 border-blue-200' : 'border-slate-200'
                  }`}
                >
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="font-bold text-blue-700">{t.senha_formatada}</span>
                      <span
                        className="text-[11px] font-semibold px-2 py-0.5 rounded-full text-white"
                        style={{ backgroundColor: t.prioridade?.cor ?? '#2563EB' }}
                      >
                        {t.prioridade?.nome}
                      </span>
                    </div>
                    <p className="text-xs text-slate-600 mt-0.5">{t.servico?.nome}</p>
                    {t.cliente && <p className="text-[11px] text-slate-400">{t.cliente.nome}</p>}
                  </div>
                  {data?.behavior?.callTicketOutOfOrder && !current && (
                    <button
                      type="button"
                      onClick={() => callSpecific(t.id)}
                      className="px-3 py-1.5 rounded-lg bg-white border border-blue-200 hover:bg-blue-600 hover:text-white text-blue-700 text-xs font-semibold transition cursor-pointer"
                    >
                      Call
                    </button>
                  )}
                </div>
              ))
            )}
          </div>
        </div>
      </div>

      {/* Counter Setup Modal */}
      <Modal open={localModal} onClose={() => setLocalModal(false)} title="Counter & Desk Setup">
        <form onSubmit={saveLocal} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Counter Type
            </label>
            <select
              value={localForm.local_id}
              onChange={(e) => setLocalForm({ ...localForm, local_id: Number(e.target.value) })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              {data?.locais?.map((l: any) => (
                <option key={l.id} value={l.id}>
                  {l.nome}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Counter Number
            </label>
            <input
              type="number"
              min={1}
              max={999}
              value={localForm.num_local}
              onChange={(e) => setLocalForm({ ...localForm, num_local: Number(e.target.value) })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
          </div>
          <button
            type="submit"
            className="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm cursor-pointer"
          >
            Save Counter
          </button>
        </form>
      </Modal>

      {/* Redirect Modal */}
      <Modal open={redirectModal} onClose={() => setRedirectModal(false)} title="Redirect Ticket">
        <form onSubmit={redirectTicket} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Target Service *
            </label>
            <select
              required
              value={redirectForm.servico_id}
              onChange={(e) => setRedirectForm({ ...redirectForm, servico_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              <option value="">Select service...</option>
              {data?.unit_services?.map((s: any) => (
                <option key={s.id} value={s.id}>
                  {s.nome}
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">
              Specific Attendant (Optional)
            </label>
            <select
              value={redirectForm.usuario_id}
              onChange={(e) => setRedirectForm({ ...redirectForm, usuario_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              <option value="">Any available attendant</option>
              {data?.unit_staff?.map((u: any) => (
                <option key={u.id} value={u.id}>
                  {u.full_name}
                </option>
              ))}
            </select>
          </div>
          <button
            type="submit"
            className="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm cursor-pointer"
          >
            Confirm Redirect
          </button>
        </form>
      </Modal>
    </div>
  );
};
