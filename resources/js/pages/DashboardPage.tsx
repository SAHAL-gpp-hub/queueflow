import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  BarChart3,
  Calendar,
  CheckCircle2,
  Clock,
  Headset,
  Monitor,
  Settings,
  Shield,
  Ticket,
  Tv,
  Users,
} from 'lucide-react';
import api from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { formatDuration } from '../components/Ui';

interface Stats {
  waiting: number;
  called: number;
  in_progress: number;
  finished: number;
  avg_wait_seconds: number;
}

export const DashboardPage: React.FC = () => {
  const { user, hasModule } = useAuth();
  const [stats, setStats] = useState<Stats | null>(null);

  const load = async () => {
    try {
      const res = await api.get('/dashboard');
      setStats(res.data.stats);
    } catch {
      // ignore
    }
  };

  useEffect(() => {
    load();
    const timer = setInterval(load, 8000);
    return () => clearInterval(timer);
  }, [user?.current_unit?.id]);

  const cards = [
    { to: '/triage', title: 'Triage & Ticket Desk', desc: 'Issue normal/priority tickets & check-in appointments', icon: Ticket, mod: 'novosga.triage' },
    { to: '/attendance', title: 'Attendance Workstation', desc: 'Call next ticket, start service, code & finish', icon: Headset, mod: 'novosga.attendance' },
    { to: '/monitor', title: 'Queue Monitor', desc: 'Supervisor live queue control, transfer & cancel', icon: Monitor, mod: 'novosga.monitor' },
    { to: '/panels', title: 'Display Panels', desc: 'Configure lobby screens & open public displays', icon: Tv, mod: 'novosga.panel' },
    { to: '/scheduling', title: 'Scheduling', desc: 'Manage customer appointments', icon: Calendar, mod: 'novosga.scheduling' },
    { to: '/customers', title: 'Customers', desc: 'Customer directory & ticket history', icon: Users, mod: 'novosga.customers' },
    { to: '/reports', title: 'Reports & Charts', desc: 'Service metrics, wait times & CSV exports', icon: BarChart3, mod: 'novosga.reports' },
    { to: '/unit-settings', title: 'Unit Settings', desc: 'Branch services, counters, print layout & staff', icon: Settings, mod: 'novosga.settings' },
    { to: '/admin', title: 'Global Admin', desc: 'Units, global services, profiles, queue rules & webhooks', icon: Shield, mod: 'admin' },
  ].filter((c) => (c.mod === 'admin' ? user?.admin : hasModule(c.mod)));

  return (
    <div className="space-y-6">
      <div className="bg-gradient-to-r from-blue-700 to-blue-600 rounded-2xl p-6 text-white shadow-lg shadow-blue-700/15">
        <p className="text-blue-100 text-xs font-semibold uppercase tracking-wider">
          Active Branch · {user?.current_unit?.nome ?? 'None Selected'}
        </p>
        <h2 className="text-2xl font-bold mt-1">Welcome back, {user?.full_name}</h2>
        <p className="text-blue-100 text-sm mt-1">
          Real-time overview of queue operations for your selected branch.
        </p>
      </div>

      {stats && (
        <div className="grid grid-cols-2 lg:grid-cols-5 gap-4">
          <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <span className="text-xs font-semibold text-slate-500 uppercase">Waiting</span>
            <p className="text-3xl font-bold text-blue-600 mt-1">{stats.waiting}</p>
          </div>
          <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <span className="text-xs font-semibold text-slate-500 uppercase">Called</span>
            <p className="text-3xl font-bold text-amber-600 mt-1">{stats.called}</p>
          </div>
          <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <span className="text-xs font-semibold text-slate-500 uppercase">In Progress</span>
            <p className="text-3xl font-bold text-sky-600 mt-1">{stats.in_progress}</p>
          </div>
          <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <span className="text-xs font-semibold text-slate-500 uppercase flex items-center gap-1">
              <CheckCircle2 className="w-3.5 h-3.5 text-emerald-500" /> Finished
            </span>
            <p className="text-3xl font-bold text-emerald-600 mt-1">{stats.finished}</p>
          </div>
          <div className="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs col-span-2 lg:col-span-1">
            <span className="text-xs font-semibold text-slate-500 uppercase flex items-center gap-1">
              <Clock className="w-3.5 h-3.5 text-blue-500" /> Avg Wait
            </span>
            <p className="text-3xl font-bold text-slate-800 mt-1">
              {formatDuration(stats.avg_wait_seconds)}
            </p>
          </div>
        </div>
      )}

      <div>
        <h3 className="text-sm font-semibold text-slate-700 uppercase tracking-wider mb-3">
          Available Modules
        </h3>
        <div className="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {cards.map((c) => {
            const Icon = c.icon;
            return (
              <Link
                key={c.to}
                to={c.to}
                className="group bg-white rounded-2xl p-5 border border-slate-200 hover:border-blue-400 hover:shadow-md hover:shadow-blue-600/5 transition flex items-start gap-4"
              >
                <div className="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center shrink-0 transition">
                  <Icon className="w-5 h-5" />
                </div>
                <div>
                  <h4 className="font-semibold text-slate-900 group-hover:text-blue-700 transition">
                    {c.title}
                  </h4>
                  <p className="text-xs text-slate-500 mt-1 leading-relaxed">{c.desc}</p>
                </div>
              </Link>
            );
          })}
        </div>
      </div>
    </div>
  );
};
