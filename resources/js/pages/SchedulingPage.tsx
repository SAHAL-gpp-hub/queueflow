import React, { useEffect, useState } from 'react';
import { Calendar, Plus, Trash2 } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal, StatusBadge } from '../components/Ui';

export const SchedulingPage: React.FC = () => {
  const { user } = useAuth();
  const [appointments, setAppointments] = useState<any[]>([]);
  const [services, setServices] = useState<any[]>([]);
  const [customers, setCustomers] = useState<any[]>([]);
  const [situacao, setSituacao] = useState('');
  const [q, setQ] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [form, setForm] = useState({
    cliente_id: '',
    servico_id: '',
    data: new Date().toISOString().slice(0, 10),
    hora: '09:00',
  });

  const load = async () => {
    const res = await api.get('/scheduling', { params: { situacao, q } });
    setAppointments(res.data.appointments?.data ?? []);
    setServices(res.data.unit_services ?? []);
  };

  const loadCustomers = async () => {
    const res = await api.get('/customers');
    setCustomers(res.data.customers?.data ?? []);
  };

  useEffect(() => {
    load();
    loadCustomers();
  }, [user?.current_unit?.id, situacao]);

  const create = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/scheduling', {
      cliente_id: Number(form.cliente_id),
      servico_id: Number(form.servico_id),
      data: form.data,
      hora: form.hora,
    });
    setModalOpen(false);
    load();
  };

  const remove = async (id: number) => {
    await api.delete(`/scheduling/${id}`);
    load();
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && load()}
            placeholder="Filter by customer..."
            className="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm"
          />
          <select
            value={situacao}
            onChange={(e) => setSituacao(e.target.value)}
            className="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-sm"
          >
            <option value="">All Statuses</option>
            <option value="agendado">Scheduled</option>
            <option value="confirmado">Confirmed</option>
            <option value="nao_compareceu">No Show</option>
          </select>
        </div>
        <button
          type="button"
          onClick={() => {
            setForm({
              cliente_id: String(customers[0]?.id ?? ''),
              servico_id: String(services[0]?.id ?? ''),
              data: new Date().toISOString().slice(0, 10),
              hora: '09:00',
            });
            setModalOpen(true);
          }}
          className="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold flex items-center gap-2 cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          New Appointment
        </button>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-x-auto">
        <table className="w-full text-sm text-left">
          <thead className="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
            <tr>
              <th className="px-5 py-3.5">Date & Time</th>
              <th className="px-5 py-3.5">Customer</th>
              <th className="px-5 py-3.5">Service</th>
              <th className="px-5 py-3.5">Status</th>
              <th className="px-5 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {appointments.map((a) => (
              <tr key={a.id} className="hover:bg-blue-50/30">
                <td className="px-5 py-3.5 font-medium text-slate-800">
                  <div className="flex items-center gap-2">
                    <Calendar className="w-4 h-4 text-blue-600" />
                    {a.data} · {a.hora?.slice(0, 5)}
                  </div>
                </td>
                <td className="px-5 py-3.5">
                  <p className="font-semibold text-slate-800">{a.cliente?.nome}</p>
                  <p className="text-xs text-slate-500">{a.cliente?.documento}</p>
                </td>
                <td className="px-5 py-3.5 text-slate-700">{a.servico?.nome}</td>
                <td className="px-5 py-3.5">
                  <StatusBadge status={a.situacao} />
                </td>
                <td className="px-5 py-3.5 text-right">
                  {a.situacao !== 'confirmado' && (
                    <button
                      type="button"
                      onClick={() => remove(a.id)}
                      className="p-1.5 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer"
                    >
                      <Trash2 className="w-4 h-4" />
                    </button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title="Schedule Appointment">
        <form onSubmit={create} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Customer *</label>
            <select
              required
              value={form.cliente_id}
              onChange={(e) => setForm({ ...form, cliente_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              {customers.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.nome} ({c.documento})
                </option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Service *</label>
            <select
              required
              value={form.servico_id}
              onChange={(e) => setForm({ ...form, servico_id: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            >
              {services.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.nome}
                </option>
              ))}
            </select>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Date *</label>
              <input
                type="date"
                required
                value={form.data}
                onChange={(e) => setForm({ ...form, data: e.target.value })}
                className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Time *</label>
              <input
                type="time"
                required
                value={form.hora}
                onChange={(e) => setForm({ ...form, hora: e.target.value })}
                className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
              />
            </div>
          </div>
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Create Appointment
          </button>
        </form>
      </Modal>
    </div>
  );
};
