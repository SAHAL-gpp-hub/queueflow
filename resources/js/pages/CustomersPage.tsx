import React, { useEffect, useState } from 'react';
import { History, Plus, Search } from 'lucide-react';
import api from '../lib/api';
import { Modal, StatusBadge } from '../components/Ui';

export const CustomersPage: React.FC = () => {
  const [customers, setCustomers] = useState<any[]>([]);
  const [q, setQ] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [historyModal, setHistoryModal] = useState<{ customer: any; tickets: any[] } | null>(null);
  const [form, setForm] = useState({
    nome: '',
    documento: '',
    email: '',
    telefone: '',
    end_cidade: '',
    end_estado: '',
  });

  const load = async () => {
    const res = await api.get('/customers', { params: { q } });
    setCustomers(res.data.customers?.data ?? []);
  };

  useEffect(() => {
    load();
  }, []);

  const openNew = () => {
    setEditing(null);
    setForm({ nome: '', documento: '', email: '', telefone: '', end_cidade: '', end_estado: '' });
    setModalOpen(true);
  };

  const openEdit = (c: any) => {
    setEditing(c);
    setForm({
      nome: c.nome ?? '',
      documento: c.documento ?? '',
      email: c.email ?? '',
      telefone: c.telefone ?? '',
      end_cidade: c.end_cidade ?? '',
      end_estado: c.end_estado ?? '',
    });
    setModalOpen(true);
  };

  const save = async (e: React.FormEvent) => {
    e.preventDefault();
    if (editing) {
      await api.put(`/customers/${editing.id}`, form);
    } else {
      await api.post('/customers', form);
    }
    setModalOpen(false);
    load();
  };

  const viewTickets = async (c: any) => {
    const res = await api.get(`/customers/${c.id}/tickets`);
    setHistoryModal(res.data);
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="flex gap-2">
          <div className="relative">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input
              value={q}
              onChange={(e) => setQ(e.target.value)}
              onKeyDown={(e) => e.key === 'Enter' && load()}
              placeholder="Search name, doc, email..."
              className="pl-10 pr-4 py-2 rounded-xl border border-slate-200 bg-white text-sm"
            />
          </div>
          <button
            type="button"
            onClick={load}
            className="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold cursor-pointer"
          >
            Search
          </button>
        </div>
        <button
          type="button"
          onClick={openNew}
          className="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold flex items-center gap-2 cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          New Customer
        </button>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-x-auto">
        <table className="w-full text-sm text-left">
          <thead className="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
            <tr>
              <th className="px-5 py-3.5">Name</th>
              <th className="px-5 py-3.5">Document</th>
              <th className="px-5 py-3.5">Contact</th>
              <th className="px-5 py-3.5">Location</th>
              <th className="px-5 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {customers.map((c) => (
              <tr key={c.id} className="hover:bg-blue-50/30">
                <td className="px-5 py-3.5 font-semibold text-slate-800">{c.nome}</td>
                <td className="px-5 py-3.5 text-slate-600">{c.documento}</td>
                <td className="px-5 py-3.5 text-xs text-slate-600">
                  <div>{c.email ?? '—'}</div>
                  <div>{c.telefone ?? ''}</div>
                </td>
                <td className="px-5 py-3.5 text-slate-600">
                  {c.end_cidade ? `${c.end_cidade}${c.end_estado ? `, ${c.end_estado}` : ''}` : '—'}
                </td>
                <td className="px-5 py-3.5 text-right space-x-2">
                  <button
                    type="button"
                    onClick={() => viewTickets(c)}
                    className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold cursor-pointer"
                  >
                    <History className="w-3.5 h-3.5" />
                    History
                  </button>
                  <button
                    type="button"
                    onClick={() => openEdit(c)}
                    className="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Customer' : 'New Customer'}>
        <form onSubmit={save} className="space-y-3.5">
          <input
            required
            placeholder="Full Name *"
            value={form.nome}
            onChange={(e) => setForm({ ...form, nome: e.target.value })}
            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
          />
          <input
            required
            placeholder="Document / ID *"
            value={form.documento}
            onChange={(e) => setForm({ ...form, documento: e.target.value })}
            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
          />
          <div className="grid grid-cols-2 gap-3">
            <input
              type="email"
              placeholder="Email"
              value={form.email}
              onChange={(e) => setForm({ ...form, email: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
            <input
              placeholder="Phone"
              value={form.telefone}
              onChange={(e) => setForm({ ...form, telefone: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <input
              placeholder="City"
              value={form.end_cidade}
              onChange={(e) => setForm({ ...form, end_cidade: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
            <input
              placeholder="State"
              value={form.end_estado}
              onChange={(e) => setForm({ ...form, end_estado: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
          </div>
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Save Customer
          </button>
        </form>
      </Modal>

      <Modal
        open={Boolean(historyModal)}
        onClose={() => setHistoryModal(null)}
        title={`Ticket History — ${historyModal?.customer?.nome ?? ''}`}
        maxWidth="max-w-2xl"
      >
        {historyModal && (
          <div className="divide-y divide-slate-100">
            {historyModal.tickets.length === 0 ? (
              <p className="text-sm text-slate-400 text-center py-6">No tickets recorded for this customer.</p>
            ) : (
              historyModal.tickets.map((t) => (
                <div key={t.id} className="py-3 flex items-center justify-between text-sm">
                  <div>
                    <span className="font-bold text-blue-700 mr-2">{t.senha_formatada}</span>
                    <span className="text-slate-700">{t.servico?.nome}</span>
                    <span className="text-xs text-slate-400 ml-2">
                      {new Date(t.dt_cheg).toLocaleString()}
                    </span>
                  </div>
                  <StatusBadge status={t.status} />
                </div>
              ))
            )}
          </div>
        )}
      </Modal>
    </div>
  );
};
