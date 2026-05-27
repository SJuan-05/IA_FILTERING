'use client';

import { useState, useEffect } from 'react';
import axios from 'axios';
import Link from 'next/link';

export default function Home() {
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<any[]>([]);
  const [recs, setRecs] = useState<any[]>([]);
  const [user, setUser] = useState<any>(null);
  const [loading, setLoading] = useState(false);

  const API_BASE = 'http://localhost/api';

  useEffect(() => {
    const token = localStorage.getItem('retail_token');
    const storedUser = localStorage.getItem('retail_user');
    if (token && storedUser) {
      setUser(JSON.parse(storedUser));
      loadRecs(token);
    } else {
      loadRecs(null);
    }
  }, []);

  const loadRecs = async (token: string | null) => {
    try {
      const headers = token ? { Authorization: `Bearer ${token}` } : {};
      const res = await axios.get(`${API_BASE}/products/recommendations`, { headers });
      setRecs(res.data.data || []);
    } catch (e) { console.error("Error recs"); }
  };

  const handleSearch = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!query.trim()) return;
    setLoading(true);
    try {
      const res = await axios.post(`${API_BASE}/products/search`, { query });
      setResults(res.data);
    } catch (e) { console.error("Error search"); }
    finally { setLoading(false); }
  };

  const trackClick = async (id: string) => {
    const token = localStorage.getItem('retail_token');
    if (!token) return;
    try {
      // ENVIAMOS prod_id EXACTAMENTE COMO EL CONTROLADOR LO PIDE
      await axios.post(`${API_BASE}/products/track`,
        { prod_id: id },
        { headers: { Authorization: `Bearer ${token}` } }
      );
      loadRecs(token); // Recargar para ver los puntos subir
    } catch (e) {
      console.error("Error en track:", e);
      alert("Fallo al registrar interacción. Revisa la consola del servidor.");
    }
  };

  return (
    <div className="min-h-screen bg-[#0f1115] text-slate-100 font-sans">
      <nav className="p-4 flex justify-between items-center border-b border-slate-800 bg-[#0f1115] sticky top-0 z-50">
        <div className="text-emerald-500 font-black text-xl italic uppercase tracking-tighter">RetailAI Shop</div>
        <div className="flex gap-4 items-center">
          <Link href="/pdfs" className="text-slate-400 text-[10px] font-bold uppercase tracking-widest">Documentos</Link>
          {user ? (
            <div className="flex gap-4 border-l border-slate-800 pl-4 items-center">
              <span className="text-[10px] font-bold text-slate-500 uppercase">{user.name}</span>
              <button onClick={() => { localStorage.clear(); window.location.reload(); }} className="text-red-500 text-[10px] font-bold uppercase">Salir</button>
            </div>
          ) : (
            <Link href="/login" className="bg-emerald-600 text-white px-4 py-2 rounded-lg text-[10px] font-bold uppercase">Iniciar sesión</Link>
          )}
        </div>
      </nav>

      <main className="max-w-7xl mx-auto py-12 px-6">

        {/* RECOMENDADOS CON PUNTOS REALES */}
        <div className="mb-12 p-8 bg-[#111317] border border-slate-800 rounded-[2.5rem] shadow-2xl relative">
          <h2 className="text-xs font-black text-slate-400 uppercase mb-6 tracking-[0.3em]">💡 Recomendados para ti</h2>
          <div className="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-4">
            {recs.map((p, i) => (
              <div key={i} onClick={() => trackClick(p.prod_id)} className="bg-[#16191d] p-5 rounded-2xl border border-slate-800 hover:border-emerald-500 transition-all text-center flex flex-col justify-between min-h-[160px] cursor-pointer group relative">
                <div className="absolute -top-2 -right-1 bg-emerald-600 text-white text-[7px] font-black px-2 py-1 rounded shadow-lg">
                  {p.total_points || 0} <span className="opacity-60 italic">pts</span>
                </div>
                <div className="text-[10px] font-bold text-slate-300 line-clamp-3 group-hover:text-white">{p.prod_name}</div>
                <div className="mt-4">
                  <div className="text-emerald-500 font-black text-lg group-hover:scale-110 transition-transform">${p.prod_unit_price}</div>
                </div>
              </div>
            ))}
          </div>
        </div>

        <form onSubmit={handleSearch} className="max-w-2xl mx-auto mb-20 relative">
          <input type="text" value={query} onChange={e => setQuery(e.target.value)} placeholder="Busca productos..." className="w-full bg-[#111317] border border-slate-800 p-5 rounded-full outline-none focus:border-emerald-500 text-slate-300 text-sm" />
          <button type="submit" className="absolute right-2 top-2 bottom-2 bg-emerald-600 px-8 rounded-full font-black text-[10px] uppercase">
            {loading ? '...' : 'Buscar'}
          </button>
        </form>

        <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
          {results.map((p, i) => (
            <div key={i} onClick={() => trackClick(p.prod_id)} className="bg-[#111317] p-6 rounded-3xl border border-slate-800 hover:border-emerald-500 transition-all cursor-pointer group">
              <span className="text-[9px] font-black text-slate-500 uppercase">{p.prod_brand}</span>
              <h3 className="font-bold text-slate-200 text-sm mb-2 line-clamp-3 group-hover:text-emerald-400">{p.prod_name}</h3>
              <div className="text-emerald-500 font-black mt-4">${p.prod_unit_price}</div>
            </div>
          ))}
        </div>
      </main>
    </div>
  );
}