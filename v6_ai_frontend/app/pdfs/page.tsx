'use client';

import { useState, useEffect } from 'react';
import axios from 'axios';
import Link from 'next/link';

export default function PdfPage() {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<any[]>([]);
    const [recs, setRecs] = useState<any[]>([]);
    const [loading, setLoading] = useState(false);
    const [user, setUser] = useState<any>(null);

    const API_BASE = 'http://localhost/api';
    const STORAGE_BASE = 'http://localhost/storage';

    useEffect(() => {
        const token = localStorage.getItem('retail_token');
        const storedUser = localStorage.getItem('retail_user');
        if (token && storedUser) setUser(JSON.parse(storedUser));
        loadRecs(token);
    }, []);

    const loadRecs = async (token: string | null) => {
        try {
            const headers = token ? { Authorization: `Bearer ${token}` } : {};
            const res = await axios.get(`${API_BASE}/pdfs/recommendations`, { headers });
            setRecs(res.data);
        } catch (e) { console.error("Error recs PDF"); }
    };

    const trackPdf = async (id: number, type: 'view' | 'download') => {
        const token = localStorage.getItem('retail_token');
        if (!token) return;
        try {
            await axios.post(`${API_BASE}/pdfs/track`, { pdf_id: id, type }, {
                headers: { Authorization: `Bearer ${token}` }
            });
            if (type === 'download') loadRecs(token);
        } catch (e) { console.error("Error track PDF"); }
    };

    const handleUpload = async (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;

        const token = localStorage.getItem('retail_token');
        if (!token) {
            alert("Debes iniciar sesión para subir documentos");
            return;
        }

        const formData = new FormData();
        formData.append('pdf', file);

        setLoading(true);
        try {
            await axios.post(`${API_BASE}/pdfs/upload`, formData, {
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Content-Type': 'multipart/form-data'
                }
            });
            alert("PDF subido y procesado correctamente");
            loadRecs(token);
        } catch (error) {
            console.error("Error al subir el PDF", error);
            alert("Error al subir el PDF.");
        } finally {
            setLoading(false);
        }
    };

    const handleSearch = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        try {
            const res = await axios.post(`${API_BASE}/pdfs/search`, { query });
            setResults(res.data);
            if (res.data.length > 0) trackPdf(res.data[0].id, 'view');
        } catch (e) { console.error(e); }
        finally { setLoading(false); }
    };

    return (
        <div className="min-h-screen bg-[#0f1115] text-slate-100 font-sans">
            <nav className="p-4 flex justify-between items-center border-b border-slate-800 bg-[#0f1115] sticky top-0 z-50">
                <div className="text-emerald-500 font-black text-xl italic uppercase tracking-tighter">RetailAI Docs</div>
                <div className="flex gap-4 items-center">
                    <Link href="/" className="text-slate-400 hover:text-white text-[10px] font-black uppercase tracking-widest pt-1">Productos</Link>
                    {user ? (
                        <div className="flex gap-4 border-l border-slate-800 pl-4 items-center">
                            <span className="text-[10px] font-bold text-slate-500 uppercase">{user.name}</span>
                            <button onClick={() => { localStorage.clear(); window.location.reload(); }} className="text-red-500 text-[10px] font-bold uppercase">Salir</button>
                        </div>
                    ) : (
                        <Link href="/login" className="bg-emerald-600 text-white px-4 py-2 rounded-lg text-[10px] font-bold uppercase ml-4">Iniciar sesión</Link>
                    )}
                </div>
            </nav>

            <main className="max-w-7xl mx-auto py-12 px-6">
                {/* TENDENCIAS DE DOCUMENTOS */}
                <div className="mb-12 p-6 bg-[#111317] border border-slate-800 rounded-2xl">
                    <h2 className="text-[10px] font-black text-slate-500 uppercase mb-6 tracking-[0.3em]">🔥 Documentos Populares</h2>
                    <div className="grid grid-cols-2 md:grid-cols-7 gap-3">
                        {recs.map((pdf, i) => (
                            <Link key={i} href={`${STORAGE_BASE}/${pdf.file_path}`} target="_blank" onClick={() => trackPdf(pdf.id, 'download')}
                                className="bg-[#16191d] p-4 rounded-xl border border-slate-800 hover:border-emerald-500 text-center flex flex-col justify-between min-h-[140px] group transition-all">
                                <div className="text-[10px] font-bold text-slate-300 line-clamp-2 uppercase group-hover:text-white">{pdf.filename}</div>
                                <div className="text-emerald-500 font-black text-xl group-hover:scale-110 transition-transform pt-1">$</div>
                            </Link>
                        ))}
                    </div>
                </div>

                {/* SUBIDA DE PDF */}
                {user && (
                    <div className="max-w-3xl mx-auto mb-8 flex items-center justify-between bg-[#111317] border border-slate-800 p-4 rounded-2xl">
                        <span className="text-[10px] font-black text-slate-400 uppercase tracking-widest">Sube un nuevo manual PDF</span>
                        <label className="bg-emerald-600 hover:bg-emerald-500 cursor-pointer text-white px-6 py-2 rounded-lg font-black text-[10px] uppercase tracking-widest transition-colors">
                            {loading ? 'Subiendo...' : 'Seleccionar Archivo'}
                            <input type="file" accept=".pdf" className="hidden" onChange={handleUpload} disabled={loading} />
                        </label>
                    </div>
                )}

                {/* BUSCADOR RAG */}
                <form onSubmit={handleSearch} className="max-w-3xl mx-auto mb-20 relative">
                    <input type="text" value={query} onChange={e => setQuery(e.target.value)} placeholder="Busca dentro de los manuales y documentos..." className="w-full bg-[#111317] border border-slate-800 p-5 rounded-full outline-none focus:border-emerald-500 text-slate-300 text-sm shadow-2xl" />
                    <button type="submit" className="absolute right-2 top-2 bottom-2 bg-emerald-600 text-white px-8 rounded-full font-black text-[10px] uppercase tracking-widest">
                        {loading ? '...' : 'Analizar'}
                    </button>
                </form>

                {/* RESULTADOS VECTORIALES */}
                <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {results.map((doc, i) => (
                        <div key={i} className="bg-[#111317] p-6 rounded-3xl border border-slate-800 flex flex-col justify-between hover:border-emerald-500 transition-all shadow-xl">
                            <div>
                                <span className="text-[9px] font-black text-emerald-500 uppercase tracking-widest">Match {((1 - doc.distance) * 100).toFixed(0)}%</span>
                                <h3 className="font-bold text-slate-200 text-md mb-2 uppercase line-clamp-1">{doc.filename}</h3>
                                <p className="text-slate-500 text-[10px] line-clamp-4 italic">"...{doc.preview}..."</p>
                            </div>
                            <a href={`${STORAGE_BASE}/${doc.file_path}`} target="_blank" onClick={() => trackPdf(doc.id, 'download')}
                                className="block w-full py-4 bg-[#1a1d23] text-white text-center font-black text-[10px] uppercase rounded-2xl mt-6 border border-slate-800 hover:bg-emerald-600 transition-colors shadow-lg">
                                Descargar PDF
                            </a>
                        </div>
                    ))}
                </div>
            </main>
        </div>
    );
}