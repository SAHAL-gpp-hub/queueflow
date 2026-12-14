import React, { useEffect, useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import api from '../lib/api';

type AdminTab = 'unidades' | 'servicos' | 'departamentos' | 'locais' | 'prioridades' | 'perfis' | 'behavior' | 'webhooks';

export const AdminPage: React.FC = () => {
  const [tab, setTab] = useState<AdminTab>('unidades');
  const [data, setData] = useState<any>(null);
  const [msg, setMsg] = useState('');

  // Quick add forms
  const [unitName, setUnitName] = useState('');
  const [srvName, setSrvName] = useState('');
  const [srvMacro, setSrvMacro] = useState('');
  const [depName, setDepName] = useState('');
  const [localName, setLocalName] = useState('');
  const [prioForm, setPrioForm] = useState({ nome: '', peso: 1, cor: '#DC2626' });
  const [perfilForm, setPerfilForm] = useState({ nome: '', descricao: '', modulos: [] as string[] });
  const [webhookForm, setWebhookForm] = useState({ name: '', url: '', events: ['ticket.created', 'ticket.called'] });
  const [behavior, setBehavior] = useState<any>({});

  const load = async () => {
    const res = await api.get('/admin/overview');
    setData(res.data);
    setBehavior(res.data.behavior);
  };

  useEffect(() => {
    load();
  }, []);

  const flash = (m: string) => {
    setMsg(m);
    setTimeout(() => setMsg(''), 3000);
  };

  const addUnit = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/units', { nome: unitName, ativo: true });
    setUnitName('');
    flash('Unit created.');
    load();
  };

  const addService = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/services', {
      nome: srvName,
      macro_id: srvMacro ? Number(srvMacro) : null,
      peso: 1,
      ativo: true,
    });
    setSrvName('');
    setSrvMacro('');
    flash('Service created.');
    load();
  };

  const addDepartment = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/departments', { nome: depName, ativo: true });
    setDepName('');
    flash('Department created.');
    load();
  };

  const addLocal = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/locais', { nome: localName });
    setLocalName('');
    flash('Counter type created.');
    load();
  };

  const addPriority = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/priorities', { ...prioForm, ativo: true });
    setPrioForm({ nome: '', peso: 1, cor: '#DC2626' });
    flash('Priority created.');
    load();
  };

  const addProfile = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/profiles', perfilForm);
    setPerfilForm({ nome: '', descricao: '', modulos: [] });
    flash('Profile created.');
    load();
  };

  const addWebhook = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/webhooks', { ...webhookForm, enabled: true });
    setWebhookForm({ name: '', url: '', events: ['ticket.created', 'ticket.called'] });
    flash('Webhook created.');
    load();
  };

  const saveBehavior = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/admin/behavior', behavior);
    flash('Behavior settings saved.');
    load();
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap gap-2 bg-white p-1.5 rounded-2xl border border-slate-200">
        {(
          [
            ['unidades', 'Units'],
            ['servicos', 'Services'],
            ['departamentos', 'Departments'],
            ['locais', 'Counters'],
            ['prioridades', 'Priorities'],
            ['perfis', 'Profiles'],
            ['behavior', 'Behavior & Queue'],
            ['webhooks', 'Webhooks'],
          ] as [AdminTab, string][]
        ).map(([key, label]) => (
          <button
            key={key}
            type="button"
            onClick={() => setTab(key)}
            className={`px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition cursor-pointer ${
              tab === key ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-blue-50'
            }`}
          >
            {label}
          </button>
        ))}
      </div>

      {msg && (
        <div className="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 text-sm">
          {msg}
        </div>
      )}

      {tab === 'unidades' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addUnit} className="flex gap-2">
            <input required placeholder="New Unit / Branch Name" value={unitName} onChange={(e) => setUnitName(e.target.value)} className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold flex items-center gap-1 cursor-pointer">
              <Plus className="w-4 h-4" /> Add Unit
            </button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.unidades?.map((u: any) => (
              <div key={u.id} className="py-3 flex items-center justify-between">
                <div>
                  <p className="font-semibold text-slate-800">{u.nome}</p>
                  <p className="text-xs text-slate-500">{u.descricao}</p>
                </div>
                <button type="button" onClick={async () => { await api.delete(`/admin/units/${u.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'servicos' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addService} className="flex flex-wrap gap-2">
            <input required placeholder="Service Name" value={srvName} onChange={(e) => setSrvName(e.target.value)} className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <select value={srvMacro} onChange={(e) => setSrvMacro(e.target.value)} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm">
              <option value="">Macro Service (Top-level)</option>
              {data?.servicos?.filter((s: any) => !s.macro_id).map((s: any) => (
                <option key={s.id} value={s.id}>Sub-service of: {s.nome}</option>
              ))}
            </select>
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold flex items-center gap-1 cursor-pointer">
              <Plus className="w-4 h-4" /> Add Service
            </button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.servicos?.map((s: any) => (
              <div key={s.id} className="py-2.5 flex items-center justify-between">
                <div>
                  <span className="font-semibold text-slate-800">{s.nome}</span>
                  {s.macro && <span className="ml-2 text-xs text-blue-600">(Sub-service of {s.macro.nome})</span>}
                </div>
                <button type="button" onClick={async () => { await api.delete(`/admin/services/${s.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'departamentos' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addDepartment} className="flex gap-2">
            <input required placeholder="Department Name" value={depName} onChange={(e) => setDepName(e.target.value)} className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Add Department</button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.departamentos?.map((d: any) => (
              <div key={d.id} className="py-2.5 flex items-center justify-between">
                <span className="font-semibold text-slate-800">{d.nome}</span>
                <button type="button" onClick={async () => { await api.delete(`/admin/departments/${d.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'locais' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addLocal} className="flex gap-2">
            <input required maxLength={20} placeholder="Counter Type (e.g. Booth, Room)" value={localName} onChange={(e) => setLocalName(e.target.value)} className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Add Counter Type</button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.locais?.map((l: any) => (
              <div key={l.id} className="py-2.5 flex items-center justify-between">
                <span className="font-semibold text-slate-800">{l.nome}</span>
                <button type="button" onClick={async () => { await api.delete(`/admin/locais/${l.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'prioridades' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addPriority} className="flex flex-wrap gap-2">
            <input required placeholder="Priority Name" value={prioForm.nome} onChange={(e) => setPrioForm({ ...prioForm, nome: e.target.value })} className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <input type="number" min={0} placeholder="Weight" value={prioForm.peso} onChange={(e) => setPrioForm({ ...prioForm, peso: Number(e.target.value) })} className="w-24 px-3 py-2 rounded-xl border border-slate-200 text-sm" />
            <input type="color" value={prioForm.cor} onChange={(e) => setPrioForm({ ...prioForm, cor: e.target.value })} className="w-12 h-10 rounded-xl border border-slate-200 cursor-pointer" />
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Add Priority</button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.prioridades?.map((p: any) => (
              <div key={p.id} className="py-2.5 flex items-center justify-between">
                <div className="flex items-center gap-2.5">
                  <span className="w-3.5 h-3.5 rounded-full" style={{ backgroundColor: p.cor }} />
                  <span className="font-semibold text-slate-800">{p.nome}</span>
                  <span className="text-xs text-slate-500">Weight: {p.peso}</span>
                </div>
                <button type="button" onClick={async () => { await api.delete(`/admin/priorities/${p.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'perfis' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
          <form onSubmit={addProfile} className="space-y-3 border-b border-slate-100 pb-5">
            <div className="grid sm:grid-cols-2 gap-3">
              <input required placeholder="Profile Name" value={perfilForm.nome} onChange={(e) => setPerfilForm({ ...perfilForm, nome: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
              <input placeholder="Description" value={perfilForm.descricao} onChange={(e) => setPerfilForm({ ...perfilForm, descricao: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            </div>
            <div className="flex flex-wrap gap-2">
              {Object.entries(data?.all_modules ?? {}).map(([k, label]: any) => {
                const checked = perfilForm.modulos.includes(k);
                return (
                  <label key={k} className={`px-3 py-1.5 rounded-xl border text-xs font-medium cursor-pointer ${checked ? 'bg-blue-50 border-blue-400 text-blue-800' : 'border-slate-200'}`}>
                    <input
                      type="checkbox"
                      className="mr-1.5"
                      checked={checked}
                      onChange={() => setPerfilForm({ ...perfilForm, modulos: checked ? perfilForm.modulos.filter((m) => m !== k) : [...perfilForm.modulos, k] })}
                    />
                    {label}
                  </label>
                );
              })}
            </div>
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Create Profile</button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.perfis?.map((p: any) => (
              <div key={p.id} className="py-3 flex items-center justify-between">
                <div>
                  <p className="font-semibold text-slate-800">{p.nome}</p>
                  <p className="text-xs text-slate-500">{(p.modulos ?? []).join(', ')}</p>
                </div>
                <button type="button" onClick={async () => { await api.delete(`/admin/profiles/${p.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {tab === 'behavior' && (
        <form onSubmit={saveBehavior} className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 max-w-2xl">
          <h3 className="font-bold text-slate-900">Queue & Attendance Behavior Rules</h3>
          <div className="space-y-2.5">
            {[
              ['prioritySwap', 'Enable Priority Swap (prevent priority starvation)'],
              ['callTicketByService', 'Allow attendants to call next ticket by specific service'],
              ['callTicketOutOfOrder', 'Allow attendants to call tickets out of order'],
              ['changeTicketType', 'Allow attendants to filter queue type'],
            ].map(([k, label]) => (
              <label key={k} className="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" checked={Boolean(behavior[k])} onChange={(e) => setBehavior({ ...behavior, [k]: e.target.checked })} />
                {label}
              </label>
            ))}
          </div>
          <div className="grid grid-cols-3 gap-3 pt-2">
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">Swap Method</label>
              <select value={behavior.prioritySwapMethod ?? 'unity'} onChange={(e) => setBehavior({ ...behavior, prioritySwapMethod: e.target.value })} className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                <option value="unity">Per Branch</option>
                <option value="user">Per Attendant</option>
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">Swap Count</label>
              <input type="number" min={1} value={behavior.prioritySwapCount ?? 2} onChange={(e) => setBehavior({ ...behavior, prioritySwapCount: Number(e.target.value) })} className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
            </div>
            <div>
              <label className="block text-xs font-semibold uppercase text-slate-500 mb-1">Appt Delay (min)</label>
              <input type="number" min={5} value={behavior.appointmentConfirmationDelay ?? 60} onChange={(e) => setBehavior({ ...behavior, appointmentConfirmationDelay: Number(e.target.value) })} className="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm" />
            </div>
          </div>
          <button type="submit" className="px-5 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">
            Save Behavior Settings
          </button>
        </form>
      )}

      {tab === 'webhooks' && (
        <div className="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
          <form onSubmit={addWebhook} className="grid sm:grid-cols-3 gap-3">
            <input required placeholder="Webhook Name" value={webhookForm.name} onChange={(e) => setWebhookForm({ ...webhookForm, name: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <input required type="url" placeholder="https://example.com/hook" value={webhookForm.url} onChange={(e) => setWebhookForm({ ...webhookForm, url: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <button type="submit" className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer">Add Webhook</button>
          </form>
          <div className="divide-y divide-slate-100">
            {data?.webhooks?.map((w: any) => (
              <div key={w.id} className="py-3 flex items-center justify-between">
                <div>
                  <p className="font-semibold text-slate-800">{w.name}</p>
                  <p className="text-xs text-slate-500">{w.url} · {(w.events ?? []).join(', ')}</p>
                </div>
                <button type="button" onClick={async () => { await api.delete(`/admin/webhooks/${w.id}`); load(); }} className="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg cursor-pointer">
                  <Trash2 className="w-4 h-4" />
                </button>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
};
