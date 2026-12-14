import React, { useEffect, useState } from 'react';
import { ExternalLink, Plus, Trash2, Tv } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal } from '../components/Ui';

export const PanelsPage: React.FC = () => {
  const { user } = useAuth();
  const [panels, setPanels] = useState<any[]>([]);
  const [unitServices, setUnitServices] = useState<any[]>([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [form, setForm] = useState({
    nome: '',
    servicos: [] as number[],
    cor_fundo_destaque: '#1D4ED8',
    cor_fundo_rodape: '#1E3A8A',
    cor_fundo_historico: '#FFFFFF',
    cor_fundo_relogio: '#EFF6FF',
  });

  const load = async () => {
    const res = await api.get('/panels');
    setPanels(res.data.panels);
    setUnitServices(res.data.unit_services);
  };

  useEffect(() => {
    load();
  }, [user?.current_unit?.id]);

  const openNew = () => {
    setEditing(null);
    setForm({
      nome: '',
      servicos: unitServices.map((s) => s.id),
      cor_fundo_destaque: '#1D4ED8',
      cor_fundo_rodape: '#1E3A8A',
      cor_fundo_historico: '#FFFFFF',
      cor_fundo_relogio: '#EFF6FF',
    });
    setModalOpen(true);
  };

  const openEdit = (p: any) => {
    setEditing(p);
    setForm({
      nome: p.nome,
      servicos: p.servicos?.map((s: any) => s.id) ?? [],
      cor_fundo_destaque: p.cor_fundo_destaque,
      cor_fundo_rodape: p.cor_fundo_rodape,
      cor_fundo_historico: p.cor_fundo_historico,
      cor_fundo_relogio: p.cor_fundo_relogio,
    });
    setModalOpen(true);
  };

  const save = async (e: React.FormEvent) => {
    e.preventDefault();
    if (editing) {
      await api.put(`/panels/${editing.id}`, form);
    } else {
      await api.post('/panels', form);
    }
    setModalOpen(false);
    load();
  };

  const remove = async (id: number) => {
    await api.delete(`/panels/${id}`);
    load();
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Display Panels</h2>
          <p className="text-sm text-slate-500">Manage lobby TV displays for {user?.current_unit?.nome}</p>
        </div>
        <button
          type="button"
          onClick={openNew}
          className="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold flex items-center gap-2 cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          New Panel
        </button>
      </div>

      <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
        {panels.map((p) => (
          <div key={p.id} className="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs flex flex-col justify-between gap-4">
            <div>
              <div className="flex items-center gap-2.5">
                <div className="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                  <Tv className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="font-bold text-slate-900">{p.nome}</h3>
                  <p className="text-xs text-slate-500">{p.servicos?.length ?? 0} subscribed services</p>
                </div>
              </div>
              <div className="flex flex-wrap gap-1.5 mt-3">
                {p.servicos?.map((s: any) => (
                  <span key={s.id} className="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-xs font-medium">
                    {s.nome}
                  </span>
                ))}
              </div>
            </div>

            <div className="flex items-center gap-2 pt-3 border-t border-slate-100">
              <a
                href={`/painel/${p.public_id}`}
                target="_blank"
                rel="noreferrer"
                className="flex-1 py-2 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold flex items-center justify-center gap-1.5"
              >
                <ExternalLink className="w-3.5 h-3.5" />
                Open Display
              </a>
              <button
                type="button"
                onClick={() => openEdit(p)}
                className="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold cursor-pointer"
              >
                Edit
              </button>
              <button
                type="button"
                onClick={() => remove(p.id)}
                className="p-2 rounded-xl text-rose-600 hover:bg-rose-50 cursor-pointer"
              >
                <Trash2 className="w-4 h-4" />
              </button>
            </div>
          </div>
        ))}
      </div>

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit Panel' : 'New Display Panel'}>
        <form onSubmit={save} className="space-y-4">
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Panel Name *</label>
            <input
              required
              value={form.nome}
              onChange={(e) => setForm({ ...form, nome: e.target.value })}
              className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
            />
          </div>
          <div>
            <label className="block text-xs font-semibold uppercase text-slate-500 mb-1.5">Subscribed Services</label>
            <div className="grid grid-cols-2 gap-2">
              {unitServices.map((s) => {
                const checked = form.servicos.includes(s.id);
                return (
                  <label key={s.id} className="flex items-center gap-2 text-sm p-2 rounded-lg border border-slate-200 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={checked}
                      onChange={() =>
                        setForm({
                          ...form,
                          servicos: checked
                            ? form.servicos.filter((id) => id !== s.id)
                            : [...form.servicos, s.id],
                        })
                      }
                    />
                    {s.nome}
                  </label>
                );
              })}
            </div>
          </div>
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Save Panel
          </button>
        </form>
      </Modal>
    </div>
  );
};
