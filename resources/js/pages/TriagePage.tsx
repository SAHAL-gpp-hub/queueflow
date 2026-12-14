import React, { useEffect, useState } from 'react';
import { CalendarCheck, Printer, Search, Ticket, UserCheck, UserPlus, X } from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { Modal, StatusBadge } from '../components/Ui';

interface ServiceItem {
  servico_id: number;
  nome: string;
  descricao?: string;
  departamento?: string;
  sigla: string;
  tipo: number; // 1=All, 2=Normal, 3=Priority
  waiting_count: number;
  total_count: number;
}

interface Priority {
  id: number;
  nome: string;
  peso: number;
  cor: string;
}

export const TriagePage: React.FC = () => {
  const { user } = useAuth();
  const [services, setServices] = useState<ServiceItem[]>([]);
  const [priorities, setPriorities] = useState<Priority[]>([]);
  const [customerQuery, setCustomerQuery] = useState('');
  const [customerResults, setCustomerResults] = useState<any[]>([]);
  const [selectedCustomer, setSelectedCustomer] = useState<any>(null);
  const [newCustomer, setNewCustomer] = useState({ nome: '', documento: '', telefone: '', email: '' });
  const [showNewCustomer, setShowNewCustomer] = useState(false);

  const [priorityModalService, setPriorityModalService] = useState<ServiceItem | null>(null);
  const [issuedTicket, setIssuedTicket] = useState<{ ticket: any; print_config: any } | null>(null);
  const [appointmentsModal, setAppointmentsModal] = useState(false);
  const [appointments, setAppointments] = useState<any[]>([]);
  const [searchModal, setSearchModal] = useState(false);
  const [ticketQuery, setTicketQuery] = useState('');
  const [ticketResults, setTicketResults] = useState<any[]>([]);
  const [error, setError] = useState('');

  const load = async () => {
    try {
      const res = await api.get('/triage');
      setServices(res.data.services);
      setPriorities(res.data.priorities);
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Failed to load triage services.');
    }
  };

  useEffect(() => {
    load();
    const timer = setInterval(load, 5000);
    return () => clearInterval(timer);
  }, [user?.current_unit?.id]);

  useEffect(() => {
    if (customerQuery.trim().length < 2) {
      setCustomerResults([]);
      return;
    }
    const t = setTimeout(async () => {
      const res = await api.get('/triage/customers', { params: { q: customerQuery } });
      setCustomerResults(res.data.customers);
    }, 250);
    return () => clearTimeout(t);
  }, [customerQuery]);

  const issueTicket = async (servicoId: number, prioridadeId: number) => {
    setError('');
    try {
      const payload: any = { servico_id: servicoId, prioridade_id: prioridadeId };
      if (selectedCustomer) {
        payload.cliente_id = selectedCustomer.id;
      } else if (showNewCustomer && newCustomer.nome && newCustomer.documento) {
        payload.cliente = newCustomer;
      }
      const res = await api.post('/triage/issue', payload);
      setIssuedTicket(res.data);
      setPriorityModalService(null);
      setSelectedCustomer(null);
      setShowNewCustomer(false);
      setNewCustomer({ nome: '', documento: '', telefone: '', email: '' });
      setCustomerQuery('');
      load();
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Could not issue ticket.');
    }
  };

  const handleNormalClick = (srv: ServiceItem) => {
    const normal = priorities.find((p) => p.peso === 0) ?? priorities[0];
    if (normal) issueTicket(srv.servico_id, normal.id);
  };

  const handlePriorityClick = (srv: ServiceItem) => {
    const prios = priorities.filter((p) => p.peso > 0);
    if (prios.length === 1) {
      issueTicket(srv.servico_id, prios[0].id);
    } else {
      setPriorityModalService(srv);
    }
  };

  const openAppointments = async () => {
    const res = await api.get('/triage/appointments');
    setAppointments(res.data.appointments);
    setAppointmentsModal(true);
  };

  const confirmAppointment = async (id: number) => {
    try {
      const res = await api.post(`/triage/appointments/${id}/confirm`);
      setAppointmentsModal(false);
      setIssuedTicket({ ticket: res.data.ticket, print_config: null });
      load();
    } catch (e: any) {
      setError(e.response?.data?.message ?? 'Failed to confirm appointment.');
    }
  };

  const searchTickets = async () => {
    const res = await api.get('/triage/tickets', { params: { q: ticketQuery } });
    setTicketResults(res.data.tickets);
  };

  return (
    <div className="space-y-6">
      {/* Top Toolbar */}
      <div className="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div className="flex-1 relative">
          <label className="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
            Customer (Optional)
          </label>
          {selectedCustomer ? (
            <div className="flex items-center justify-between bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5">
              <div className="flex items-center gap-2.5">
                <UserCheck className="w-4 h-4 text-blue-600" />
                <div>
                  <span className="text-sm font-semibold text-blue-950">{selectedCustomer.nome}</span>
                  <span className="text-xs text-blue-700 ml-2">Doc: {selectedCustomer.documento}</span>
                </div>
              </div>
              <button
                type="button"
                onClick={() => setSelectedCustomer(null)}
                className="p-1 text-blue-600 hover:bg-blue-100 rounded-lg"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          ) : (
            <div className="flex gap-2">
              <div className="relative flex-1">
                <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                <input
                  type="text"
                  value={customerQuery}
                  onChange={(e) => setCustomerQuery(e.target.value)}
                  placeholder="Search customer by name or document..."
                  className="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none text-sm"
                />
                {customerResults.length > 0 && (
                  <div className="absolute z-20 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg overflow-hidden">
                    {customerResults.map((c) => (
                      <button
                        key={c.id}
                        type="button"
                        onClick={() => {
                          setSelectedCustomer(c);
                          setCustomerResults([]);
                        }}
                        className="w-full text-left px-4 py-2.5 hover:bg-blue-50 text-sm flex justify-between border-b border-slate-100 last:border-0"
                      >
                        <span className="font-medium text-slate-800">{c.nome}</span>
                        <span className="text-xs text-slate-500">{c.documento}</span>
                      </button>
                    ))}
                  </div>
                )}
              </div>
              <button
                type="button"
                onClick={() => setShowNewCustomer(!showNewCustomer)}
                className="px-3.5 py-2.5 rounded-xl border border-slate-200 hover:border-blue-400 text-slate-700 hover:text-blue-700 text-sm font-medium flex items-center gap-1.5 transition cursor-pointer"
              >
                <UserPlus className="w-4 h-4" />
                New
              </button>
            </div>
          )}
        </div>

        <div className="flex items-end gap-2.5">
          <button
            type="button"
            onClick={openAppointments}
            className="px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-semibold text-sm flex items-center gap-2 transition cursor-pointer"
          >
            <CalendarCheck className="w-4 h-4" />
            Appointments
          </button>
          <button
            type="button"
            onClick={() => {
              setSearchModal(true);
              searchTickets();
            }}
            className="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm flex items-center gap-2 transition cursor-pointer"
          >
            <Search className="w-4 h-4" />
            Lookup Ticket
          </button>
        </div>
      </div>

      {showNewCustomer && !selectedCustomer && (
        <div className="bg-blue-50/60 border border-blue-200 rounded-2xl p-4 grid sm:grid-cols-4 gap-3">
          <input
            placeholder="Full Name *"
            value={newCustomer.nome}
            onChange={(e) => setNewCustomer({ ...newCustomer, nome: e.target.value })}
            className="px-3 py-2 rounded-xl bg-white border border-blue-200 text-sm"
          />
          <input
            placeholder="Document / ID *"
            value={newCustomer.documento}
            onChange={(e) => setNewCustomer({ ...newCustomer, documento: e.target.value })}
            className="px-3 py-2 rounded-xl bg-white border border-blue-200 text-sm"
          />
          <input
            placeholder="Phone"
            value={newCustomer.telefone}
            onChange={(e) => setNewCustomer({ ...newCustomer, telefone: e.target.value })}
            className="px-3 py-2 rounded-xl bg-white border border-blue-200 text-sm"
          />
          <input
            placeholder="Email"
            value={newCustomer.email}
            onChange={(e) => setNewCustomer({ ...newCustomer, email: e.target.value })}
            className="px-3 py-2 rounded-xl bg-white border border-blue-200 text-sm"
          />
        </div>
      )}

      {error && (
        <div className="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
          {error}
        </div>
      )}

      {/* Services Grid */}
      <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        {services.map((srv) => (
          <div
            key={srv.servico_id}
            className="bg-white rounded-2xl p-5 border border-slate-200 shadow-xs flex flex-col justify-between gap-4"
          >
            <div>
              <div className="flex items-start justify-between gap-2">
                <div>
                  <span className="inline-block px-2.5 py-0.5 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs mb-1.5">
                    {srv.sigla}
                  </span>
                  <h3 className="font-bold text-slate-900 text-lg leading-tight">{srv.nome}</h3>
                </div>
                <div className="text-right">
                  <span className="text-xs text-slate-400 block">Waiting</span>
                  <span className="text-xl font-bold text-blue-600">{srv.waiting_count}</span>
                </div>
              </div>
              {srv.descricao && <p className="text-xs text-slate-500 mt-1.5">{srv.descricao}</p>}
            </div>

            <div className="flex gap-2.5 pt-2 border-t border-slate-100">
              {(srv.tipo === 1 || srv.tipo === 2) && (
                <button
                  type="button"
                  onClick={() => handleNormalClick(srv)}
                  className="flex-1 py-2.5 px-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm flex items-center justify-center gap-1.5 shadow-sm shadow-blue-600/20 transition cursor-pointer"
                >
                  <Ticket className="w-4 h-4" />
                  Normal
                </button>
              )}
              {(srv.tipo === 1 || srv.tipo === 3) && (
                <button
                  type="button"
                  onClick={() => handlePriorityClick(srv)}
                  className="flex-1 py-2.5 px-3 rounded-xl bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 font-semibold text-sm flex items-center justify-center gap-1.5 transition cursor-pointer"
                >
                  <Ticket className="w-4 h-4" />
                  Priority
                </button>
              )}
            </div>
          </div>
        ))}
      </div>

      {/* Priority Picker Modal */}
      <Modal
        open={Boolean(priorityModalService)}
        onClose={() => setPriorityModalService(null)}
        title={`Select Priority — ${priorityModalService?.nome ?? ''}`}
      >
        <div className="space-y-2.5">
          {priorities
            .filter((p) => p.peso > 0)
            .map((p) => (
              <button
                key={p.id}
                type="button"
                onClick={() =>
                  priorityModalService && issueTicket(priorityModalService.servico_id, p.id)
                }
                className="w-full p-4 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 flex items-center justify-between transition cursor-pointer"
              >
                <div className="flex items-center gap-3">
                  <span className="w-3.5 h-3.5 rounded-full" style={{ backgroundColor: p.cor }} />
                  <span className="font-semibold text-slate-800">{p.nome}</span>
                </div>
                <span className="text-xs font-medium text-slate-500">Weight {p.peso}</span>
              </button>
            ))}
        </div>
      </Modal>

      {/* Thermal Ticket Print Preview Modal */}
      <Modal
        open={Boolean(issuedTicket)}
        onClose={() => setIssuedTicket(null)}
        title="Ticket Issued"
        maxWidth="max-w-sm"
      >
        {issuedTicket && (
          <div className="space-y-4">
            <div
              id="thermal-ticket-print"
              className="border border-dashed border-slate-300 rounded-xl p-5 text-center bg-slate-50"
            >
              <p className="text-xs font-bold uppercase tracking-wider text-slate-600">
                {issuedTicket.print_config?.cabecalho ?? 'QueueFlow'}
              </p>
              {issuedTicket.print_config?.exibir_nome_unidade !== false && (
                <p className="text-xs text-slate-500 mt-0.5">{issuedTicket.ticket.unidade?.nome}</p>
              )}
              <div className="my-4 py-3 border-y border-dashed border-slate-300">
                <p className="text-5xl font-black tracking-tight text-blue-700">
                  {issuedTicket.ticket.senha_formatada}
                </p>
                {issuedTicket.print_config?.exibir_prioridade !== false && (
                  <p className="text-xs font-semibold uppercase mt-1.5 text-slate-700">
                    {issuedTicket.ticket.prioridade?.nome}
                  </p>
                )}
              </div>
              {issuedTicket.print_config?.exibir_nome_servico !== false && (
                <p className="text-sm font-semibold text-slate-800">
                  {issuedTicket.ticket.servico?.nome}
                </p>
              )}
              {issuedTicket.ticket.cliente && (
                <p className="text-xs text-slate-600 mt-1">{issuedTicket.ticket.cliente.nome}</p>
              )}
              {issuedTicket.print_config?.exibir_mensagem_servico !== false &&
                issuedTicket.print_config?.mensagem_servico && (
                  <p className="text-xs text-slate-500 mt-2">
                    {issuedTicket.print_config.mensagem_servico}
                  </p>
                )}
              {issuedTicket.print_config?.exibir_data !== false && (
                <p className="text-[11px] text-slate-400 mt-3">
                  {new Date(issuedTicket.ticket.dt_cheg).toLocaleString()}
                </p>
              )}
              <p className="text-[11px] text-slate-500 mt-1">
                {issuedTicket.print_config?.rodape ?? 'Please wait for your number'}
              </p>
            </div>

            <div className="flex gap-2.5">
              <button
                type="button"
                onClick={() => window.print()}
                className="flex-1 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer"
              >
                <Printer className="w-4 h-4" />
                Print Ticket
              </button>
              <button
                type="button"
                onClick={() => setIssuedTicket(null)}
                className="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm cursor-pointer"
              >
                Done
              </button>
            </div>
          </div>
        )}
      </Modal>

      {/* Appointments Check-in Modal */}
      <Modal
        open={appointmentsModal}
        onClose={() => setAppointmentsModal(false)}
        title="Today's Scheduled Appointments"
        maxWidth="max-w-2xl"
      >
        {appointments.length === 0 ? (
          <p className="text-sm text-slate-500 text-center py-6">
            No pending appointments for today.
          </p>
        ) : (
          <div className="divide-y divide-slate-100">
            {appointments.map((a) => (
              <div key={a.id} className="py-3 flex items-center justify-between gap-4">
                <div>
                  <p className="font-semibold text-slate-800 text-sm">{a.cliente?.nome}</p>
                  <p className="text-xs text-slate-500">
                    {a.servico?.nome} · {a.hora} · Doc: {a.cliente?.documento}
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => confirmAppointment(a.id)}
                  className="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer"
                >
                  Check In & Issue
                </button>
              </div>
            ))}
          </div>
        )}
      </Modal>

      {/* Ticket Lookup Modal */}
      <Modal
        open={searchModal}
        onClose={() => setSearchModal(false)}
        title="Lookup Tickets"
        maxWidth="max-w-2xl"
      >
        <div className="space-y-4">
          <div className="flex gap-2">
            <input
              value={ticketQuery}
              onChange={(e) => setTicketQuery(e.target.value)}
              placeholder="Search by ticket (e.g. INF001) or customer..."
              className="flex-1 px-3.5 py-2 rounded-xl border border-slate-200 text-sm"
            />
            <button
              type="button"
              onClick={searchTickets}
              className="px-4 py-2 rounded-xl bg-blue-600 text-white text-sm font-semibold cursor-pointer"
            >
              Search
            </button>
          </div>
          <div className="divide-y divide-slate-100">
            {ticketResults.map((t) => (
              <div key={t.id} className="py-2.5 flex items-center justify-between text-sm">
                <div>
                  <span className="font-bold text-blue-700 mr-2">{t.senha_formatada}</span>
                  <span className="text-slate-700">{t.servico?.nome}</span>
                  {t.cliente && <span className="text-xs text-slate-500 ml-2">({t.cliente.nome})</span>}
                </div>
                <StatusBadge status={t.status} />
              </div>
            ))}
          </div>
        </div>
      </Modal>
    </div>
  );
};
