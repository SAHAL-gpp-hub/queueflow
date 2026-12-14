import React, { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import {
  Activity,
  BarChart3,
  Building2,
  Calendar,
  Headset,
  LayoutDashboard,
  LogOut,
  Menu,
  Monitor,
  Settings,
  Shield,
  Ticket,
  Tv,
  Users,
  X,
} from 'lucide-react';
import { useAuth } from '../contexts/AuthContext';

interface NavItem {
  to: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  module?: string;
}

const NAV_ITEMS: NavItem[] = [
  { to: '/', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/triage', label: 'Triage & Tickets', icon: Ticket, module: 'novosga.triage' },
  { to: '/attendance', label: 'Attendance Desk', icon: Headset, module: 'novosga.attendance' },
  { to: '/monitor', label: 'Queue Monitor', icon: Monitor, module: 'novosga.monitor' },
  { to: '/panels', label: 'Display Panels', icon: Tv, module: 'novosga.panel' },
  { to: '/scheduling', label: 'Scheduling', icon: Calendar, module: 'novosga.scheduling' },
  { to: '/customers', label: 'Customers', icon: Users, module: 'novosga.customers' },
  { to: '/reports', label: 'Reports', icon: BarChart3, module: 'novosga.reports' },
  { to: '/unit-settings', label: 'Unit Settings', icon: Settings, module: 'novosga.settings' },
  { to: '/users', label: 'Users & Staff', icon: Users, module: 'novosga.users' },
  { to: '/admin', label: 'Global Admin', icon: Shield, module: 'admin' },
];

export const Layout: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const { user, logout, setUnit, hasModule } = useAuth();
  const location = useLocation();
  const navigate = useNavigate();
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const visibleNav = NAV_ITEMS.filter((item) => {
    if (!item.module) return true;
    if (item.module === 'admin') return Boolean(user?.admin);
    return hasModule(item.module);
  });

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div className="min-h-screen bg-slate-50 flex">
      {/* Mobile backdrop */}
      {sidebarOpen && (
        <div
          className="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Sidebar */}
      <aside
        className={`fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 lg:static lg:translate-x-0 ${
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div className="h-16 px-5 flex items-center justify-between border-b border-slate-100">
          <Link to="/" className="flex items-center gap-2.5">
            <div className="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white shadow-sm shadow-blue-600/20">
              <Activity className="w-5 h-5" />
            </div>
            <div>
              <span className="font-bold text-slate-900 text-lg tracking-tight">QueueFlow</span>
              <span className="block text-[10px] font-semibold uppercase tracking-wider text-blue-600">
                Queue System
              </span>
            </div>
          </Link>
          <button
            type="button"
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <nav className="flex-1 p-3 space-y-1 overflow-y-auto">
          {visibleNav.map((item) => {
            const Icon = item.icon;
            const active =
              item.to === '/'
                ? location.pathname === '/'
                : location.pathname.startsWith(item.to);
            return (
              <Link
                key={item.to}
                to={item.to}
                onClick={() => setSidebarOpen(false)}
                className={`flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition ${
                  active
                    ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/20'
                    : 'text-slate-600 hover:bg-blue-50 hover:text-blue-700'
                }`}
              >
                <Icon className={`w-4 h-4 ${active ? 'text-white' : 'text-slate-400'}`} />
                {item.label}
              </Link>
            );
          })}
        </nav>

        <div className="p-3 border-t border-slate-100">
          <div className="px-3 py-2.5 rounded-xl bg-blue-50/70 border border-blue-100 mb-2">
            <p className="text-xs font-semibold text-slate-800 truncate">{user?.full_name}</p>
            <p className="text-[11px] text-blue-700 truncate">
              @{user?.login} {user?.admin ? '· Admin' : ''}
            </p>
          </div>
          <button
            type="button"
            onClick={handleLogout}
            className="w-full flex items-center gap-2.5 px-3.5 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-700 transition"
          >
            <LogOut className="w-4 h-4" />
            Sign Out
          </button>
        </div>
      </aside>

      {/* Main Content */}
      <div className="flex-1 flex flex-col min-w-0">
        <header className="h-16 bg-white border-b border-slate-200 px-4 lg:px-8 flex items-center justify-between sticky top-0 z-20">
          <div className="flex items-center gap-3">
            <button
              type="button"
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100"
            >
              <Menu className="w-5 h-5" />
            </button>
            <h1 className="text-sm font-semibold text-slate-700 hidden sm:block">
              {visibleNav.find((n) =>
                n.to === '/' ? location.pathname === '/' : location.pathname.startsWith(n.to)
              )?.label ?? 'QueueFlow'}
            </h1>
          </div>

          <div className="flex items-center gap-3">
            {user && user.units.length > 0 && (
              <div className="flex items-center gap-2 bg-blue-50 border border-blue-200 rounded-xl px-3 py-1.5">
                <Building2 className="w-4 h-4 text-blue-600 shrink-0" />
                <select
                  value={user.current_unit?.id ?? ''}
                  onChange={(e) => setUnit(Number(e.target.value))}
                  className="bg-transparent text-xs sm:text-sm font-medium text-blue-900 focus:outline-none cursor-pointer"
                  aria-label="Current Branch"
                >
                  {user.units.map((u) => (
                    <option key={u.id} value={u.id}>
                      {u.nome}
                    </option>
                  ))}
                </select>
              </div>
            )}
          </div>
        </header>

        <main className="flex-1 p-4 lg:p-8 max-w-7xl w-full mx-auto">{children}</main>
      </div>
    </div>
  );
};
