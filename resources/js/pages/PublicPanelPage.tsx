import React, { useEffect, useRef, useState } from 'react';
import { useParams } from 'react-router-dom';
import { Volume2, VolumeX } from 'lucide-react';
import api from '../lib/api';

function playChime() {
  try {
    const AudioCtx = window.AudioContext || (window as any).webkitAudioContext;
    const ctx = new AudioCtx();
    const playTone = (freq: number, start: number, dur: number) => {
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
      gain.gain.setValueAtTime(0.25, ctx.currentTime + start);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + start + dur);
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start(ctx.currentTime + start);
      osc.stop(ctx.currentTime + start + dur);
    };
    playTone(880, 0, 0.25);
    playTone(660, 0.25, 0.4);
  } catch {
    // ignore audio block
  }
}

export const PublicPanelPage: React.FC = () => {
  const { publicId } = useParams<{ publicId: string }>();
  const [data, setData] = useState<any>(null);
  const [soundEnabled, setSoundEnabled] = useState(true);
  const [flash, setFlash] = useState(false);
  const [clock, setClock] = useState(new Date());
  const lastCallId = useRef<number | null>(null);

  const load = async () => {
    if (!publicId) return;
    try {
      const res = await api.get(`/panels/public/${publicId}`);
      const latest = res.data.calls?.[0];
      if (latest && lastCallId.current !== null && latest.id !== lastCallId.current) {
        setFlash(true);
        setTimeout(() => setFlash(false), 2500);
        if (soundEnabled) playChime();
      }
      if (latest) lastCallId.current = latest.id;
      setData(res.data);
    } catch {
      // ignore
    }
  };

  useEffect(() => {
    load();
    const poll = setInterval(load, 3000);
    const clk = setInterval(() => setClock(new Date()), 1000);
    return () => {
      clearInterval(poll);
      clearInterval(clk);
    };
  }, [publicId, soundEnabled]);

  const current = data?.calls?.[0];
  const history = data?.calls?.slice(1, 8) ?? [];

  return (
    <div className="min-h-screen bg-slate-100 flex flex-col">
      {/* Header */}
      <header className="bg-blue-900 text-white px-8 py-4 flex items-center justify-between shadow-md">
        <div>
          <h1 className="text-2xl font-bold tracking-tight">{data?.panel?.unidade_nome ?? 'QueueFlow'}</h1>
          <p className="text-xs text-blue-200 uppercase tracking-wider">{data?.panel?.nome ?? 'Display Panel'}</p>
        </div>
        <div className="flex items-center gap-6">
          <button
            type="button"
            onClick={() => setSoundEnabled(!soundEnabled)}
            className="p-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white cursor-pointer"
            title="Toggle Sound"
          >
            {soundEnabled ? <Volume2 className="w-5 h-5" /> : <VolumeX className="w-5 h-5" />}
          </button>
          <div className="text-right">
            <p className="text-2xl font-mono font-bold">{clock.toLocaleTimeString()}</p>
            <p className="text-xs text-blue-200">{clock.toLocaleDateString()}</p>
          </div>
        </div>
      </header>

      {/* Main Display */}
      <div className="flex-1 grid lg:grid-cols-12 gap-6 p-6">
        {/* Featured Current Ticket */}
        <div
          className={`lg:col-span-8 rounded-3xl p-10 flex flex-col items-center justify-center text-white shadow-xl transition-all duration-300 ${
            flash ? 'ring-8 ring-amber-400 scale-[1.01]' : ''
          }`}
          style={{ backgroundColor: data?.panel?.cor_fundo_destaque ?? '#1D4ED8' }}
        >
          {current ? (
            <>
              <span className="px-4 py-1.5 rounded-full bg-white/15 text-sm font-bold uppercase tracking-widest mb-4">
                {current.prioridade}
              </span>
              <div className="text-7xl sm:text-9xl font-black tracking-tight my-4">
                {current.senha}
              </div>
              <div className="text-3xl sm:text-5xl font-bold mt-4 bg-white/15 px-8 py-4 rounded-2xl">
                {current.local} {current.num_local}
              </div>
              <p className="text-xl text-blue-100 mt-6 font-medium">{current.servico}</p>
              {current.nome_cliente && (
                <p className="text-2xl font-semibold mt-2">{current.nome_cliente}</p>
              )}
            </>
          ) : (
            <p className="text-3xl font-semibold text-blue-100">Waiting for calls...</p>
          )}
        </div>

        {/* History Sidebar */}
        <div className="lg:col-span-4 bg-white rounded-3xl border border-slate-200 shadow-sm p-6 flex flex-col">
          <h2 className="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4">
            Recent Calls
          </h2>
          <div className="space-y-3 flex-1">
            {history.length === 0 ? (
              <p className="text-sm text-slate-400 text-center py-8">No previous calls yet</p>
            ) : (
              history.map((h: any) => (
                <div
                  key={h.id}
                  className="p-4 rounded-2xl bg-blue-50/70 border border-blue-100 flex items-center justify-between"
                >
                  <div>
                    <p className="text-2xl font-black text-blue-700">{h.senha}</p>
                    <p className="text-xs text-slate-600">{h.servico}</p>
                  </div>
                  <div className="text-right">
                    <p className="text-base font-bold text-slate-800">
                      {h.local} {h.num_local}
                    </p>
                    <p className="text-[11px] text-slate-400">
                      {new Date(h.created_at).toLocaleTimeString()}
                    </p>
                  </div>
                </div>
              ))
            )}
          </div>
        </div>
      </div>
    </div>
  );
};
