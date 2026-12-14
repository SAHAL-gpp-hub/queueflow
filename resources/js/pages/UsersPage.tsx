import React, { useEffect, useState } from 'react';
import { KeyRound, Plus } from 'lucide-react';
import api from '../lib/api';
import { Modal } from '../components/Ui';

export const UsersPage: React.FC = () => {
  const [users, setUsers] = useState<any[]>([]);
  const [units, setUnits] = useState<any[]>([]);
  const [profiles, setProfiles] = useState<any[]>([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState<any>(null);
  const [pwUser, setPwUser] = useState<any>(null);
  const [newPassword, setNewPassword] = useState('');
  const [form, setForm] = useState({
    login: '',
    name: '',
    sobrenome: '',
    email: '',
    password: '',
    ativo: true,
    admin: false,
    lotacoes: [] as { unidade_id: number; perfil_id: number }[],
  });

  const load = async () => {
    const res = await api.get('/users');
    setUsers(res.data.users?.data ?? []);
    setUnits(res.data.units ?? []);
    setProfiles(res.data.profiles ?? []);
  };

  useEffect(() => {
    load();
  }, []);

  const openNew = () => {
    setEditing(null);
    setForm({
      login: '',
      name: '',
      sobrenome: '',
      email: '',
      password: '',
      ativo: true,
      admin: false,
      lotacoes: units[0] && profiles[0] ? [{ unidade_id: units[0].id, perfil_id: profiles[0].id }] : [],
    });
    setModalOpen(true);
  };

  const openEdit = (u: any) => {
    setEditing(u);
    setForm({
      login: u.login,
      name: u.name,
      sobrenome: u.sobrenome ?? '',
      email: u.email ?? '',
      password: '',
      ativo: u.ativo,
      admin: u.admin,
      lotacoes: u.lotacoes?.map((l: any) => ({ unidade_id: l.unidade_id, perfil_id: l.perfil_id })) ?? [],
    });
    setModalOpen(true);
  };

  const save = async (e: React.FormEvent) => {
    e.preventDefault();
    if (editing) {
      await api.put(`/users/${editing.id}`, form);
    } else {
      await api.post('/users', form);
    }
    setModalOpen(false);
    load();
  };

  const resetPw = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!pwUser) return;
    await api.post(`/users/${pwUser.id}/password`, { password: newPassword });
    setPwUser(null);
    setNewPassword('');
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-xl font-bold text-slate-900">Users & Staff Allocations</h2>
          <p className="text-sm text-slate-500">Manage staff accounts, branch assignments, and permission profiles</p>
        </div>
        <button
          type="button"
          onClick={openNew}
          className="px-4 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-semibold flex items-center gap-2 cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          New User
        </button>
      </div>

      <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-x-auto">
        <table className="w-full text-sm text-left">
          <thead className="bg-slate-50 border-b border-slate-200 text-xs uppercase text-slate-500">
            <tr>
              <th className="px-5 py-3.5">User</th>
              <th className="px-5 py-3.5">Login</th>
              <th className="px-5 py-3.5">Branch Allocations</th>
              <th className="px-5 py-3.5">Status</th>
              <th className="px-5 py-3.5 text-right">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {users.map((u) => (
              <tr key={u.id}>
                <td className="px-5 py-3.5">
                  <p className="font-semibold text-slate-800">{u.full_name}</p>
                  <p className="text-xs text-slate-500">{u.email ?? '—'}</p>
                </td>
                <td className="px-5 py-3.5 font-mono text-xs text-slate-700">
                  {u.login} {u.admin && <span className="ml-1 px-2 py-0.5 rounded-full bg-blue-600 text-white text-[10px]">ADMIN</span>}
                </td>
                <td className="px-5 py-3.5">
                  <div className="flex flex-wrap gap-1.5">
                    {u.lotacoes?.map((l: any) => (
                      <span key={l.id} className="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-xs font-medium">
                        {l.unidade?.nome}: {l.perfil?.nome}
                      </span>
                    ))}
                  </div>
                </td>
                <td className="px-5 py-3.5">
                  <span className={`px-2 py-0.5 rounded-full text-xs font-semibold ${u.ativo ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'}`}>
                    {u.ativo ? 'Active' : 'Inactive'}
                  </span>
                </td>
                <td className="px-5 py-3.5 text-right space-x-2">
                  <button
                    type="button"
                    onClick={() => setPwUser(u)}
                    className="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                  >
                    <KeyRound className="w-3.5 h-3.5" />
                    Password
                  </button>
                  <button
                    type="button"
                    onClick={() => openEdit(u)}
                    className="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold cursor-pointer"
                  >
                    Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editing ? 'Edit User' : 'New User'}>
        <form onSubmit={save} className="space-y-3.5">
          <div className="grid grid-cols-2 gap-3">
            <input required placeholder="First Name *" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <input placeholder="Last Name" value={form.sobrenome} onChange={(e) => setForm({ ...form, sobrenome: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          <div className="grid grid-cols-2 gap-3">
            <input required placeholder="Login *" value={form.login} onChange={(e) => setForm({ ...form, login: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
            <input type="email" placeholder="Email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} className="px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
          </div>
          {!editing && (
            <input required type="password" placeholder="Initial Password (min 6) *" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} className="w-full px-3.5 py-2 rounded-xl border border-slate-200 text-sm" />
          )}
          <div className="flex gap-4">
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" checked={form.ativo} onChange={(e) => setForm({ ...form, ativo: e.target.checked })} /> Active
            </label>
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" checked={form.admin} onChange={(e) => setForm({ ...form, admin: e.target.checked })} /> Global Admin
            </label>
          </div>
          <div className="border-t border-slate-100 pt-3">
            <p className="text-xs font-semibold uppercase text-slate-500 mb-2">Branch Allocations</p>
            {units.map((unit) => {
              const existing = form.lotacoes.find((l) => l.unidade_id === unit.id);
              return (
                <div key={unit.id} className="flex items-center justify-between gap-2 py-1.5">
                  <span className="text-sm text-slate-700">{unit.nome}</span>
                  <select
                    value={existing?.perfil_id ?? ''}
                    onChange={(e) => {
                      const val = e.target.value;
                      setForm({
                        ...form,
                        lotacoes: val
                          ? [...form.lotacoes.filter((l) => l.unidade_id !== unit.id), { unidade_id: unit.id, perfil_id: Number(val) }]
                          : form.lotacoes.filter((l) => l.unidade_id !== unit.id),
                      });
                    }}
                    className="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs"
                  >
                    <option value="">Not allocated</option>
                    {profiles.map((p) => (
                      <option key={p.id} value={p.id}>{p.nome}</option>
                    ))}
                  </select>
                </div>
              );
            })}
          </div>
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Save User
          </button>
        </form>
      </Modal>

      <Modal open={Boolean(pwUser)} onClose={() => setPwUser(null)} title={`Reset Password — ${pwUser?.login ?? ''}`}>
        <form onSubmit={resetPw} className="space-y-4">
          <input
            required
            minLength={6}
            type="password"
            placeholder="New Password (min 6 chars)"
            value={newPassword}
            onChange={(e) => setNewPassword(e.target.value)}
            className="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"
          />
          <button type="submit" className="w-full py-2.5 rounded-xl bg-blue-600 text-white font-semibold text-sm cursor-pointer">
            Update Password
          </button>
        </form>
      </Modal>
    </div>
  );
};
