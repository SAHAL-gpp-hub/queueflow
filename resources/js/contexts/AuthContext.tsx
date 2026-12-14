import React, { createContext, useContext, useEffect, useState } from 'react';
import api from '../lib/api';

export interface Unit {
  id: number;
  nome: string;
  descricao?: string;
}

export interface AuthUser {
  id: number;
  login: string;
  name: string;
  sobrenome?: string;
  full_name: string;
  email?: string;
  admin: boolean;
  current_unit: Unit | null;
  units: Unit[];
  modules: string[];
}

interface AuthContextValue {
  user: AuthUser | null;
  loading: boolean;
  login: (login: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  setUnit: (unidadeId: number) => Promise<void>;
  hasModule: (key: string) => boolean;
  refreshUser: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [loading, setLoading] = useState(true);

  const refreshUser = async () => {
    const token = localStorage.getItem('novosga_token');
    if (!token) {
      setUser(null);
      setLoading(false);
      return;
    }
    try {
      const res = await api.get('/auth/me');
      setUser(res.data.user);
    } catch {
      localStorage.removeItem('novosga_token');
      setUser(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    refreshUser();
  }, []);

  const login = async (loginVal: string, password: string) => {
    const res = await api.post('/auth/login', { login: loginVal, password });
    localStorage.setItem('novosga_token', res.data.token);
    setUser(res.data.user);
  };

  const logout = async () => {
    try {
      await api.post('/auth/logout');
    } catch {
      // ignore
    }
    localStorage.removeItem('novosga_token');
    setUser(null);
  };

  const setUnit = async (unidadeId: number) => {
    const res = await api.post('/auth/unit', { unidade_id: unidadeId });
    setUser(res.data.user);
  };

  const hasModule = (key: string) => {
    if (!user) return false;
    if (user.admin) return true;
    return user.modules.includes(key);
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, logout, setUnit, hasModule, refreshUser }}>
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
};
