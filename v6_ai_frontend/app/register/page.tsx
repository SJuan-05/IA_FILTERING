'use client';

import { useState } from 'react';
import axios from 'axios';
import { useRouter } from 'next/navigation';
import Link from 'next/link';

// AQUÍ ESTÁ EL CAMBIO: Asegúrate de que diga "export default"
export default function RegisterPage() {
    const [form, setForm] = useState({ name: '', email: '', password: '' });
    const [loading, setLoading] = useState(false);
    const router = useRouter();

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        try {
            const res = await axios.post('http://localhost/api/register', form);
            localStorage.setItem('retail_token', res.data.token);
            localStorage.setItem('retail_user', JSON.stringify(res.data.user));
            router.push('/pdfs');
        } catch (error) {
            alert("Error: El usuario ya existe o el servidor falló.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen bg-[#0f1115] flex items-center justify-center p-6 text-slate-100 font-sans">
            <div className="max-w-md w-full bg-[#111317] border border-slate-800 p-10 rounded-[2.5rem] shadow-2xl">
                <div className="mb-8 text-center">
                    <div className="text-emerald-500 font-black text-3xl tracking-tighter uppercase italic mb-2">RetailAI</div>
                    <h1 className="text-sm font-bold text-slate-500 uppercase tracking-widest">Crear Cuenta</h1>
                </div>
                <form onSubmit={handleSubmit} className="space-y-4">
                    <input type="text" placeholder="Nombre" required className="w-full bg-[#1a1d23] border border-slate-800 p-4 rounded-2xl outline-none focus:border-emerald-500 text-white"
                        onChange={e => setForm({ ...form, name: e.target.value })} />
                    <input type="email" placeholder="Email" required className="w-full bg-[#1a1d23] border border-slate-800 p-4 rounded-2xl outline-none focus:border-emerald-500 text-white"
                        onChange={e => setForm({ ...form, email: e.target.value })} />
                    <input type="password" placeholder="Contraseña" required className="w-full bg-[#1a1d23] border border-slate-800 p-4 rounded-2xl outline-none focus:border-emerald-500 text-white"
                        onChange={e => setForm({ ...form, password: e.target.value })} />
                    <button disabled={loading} className="w-full bg-emerald-600 hover:bg-emerald-500 py-4 rounded-2xl font-black uppercase text-xs tracking-widest transition-all">
                        {loading ? 'PROCESANDO...' : 'REGISTRARSE'}
                    </button>
                </form>
            </div>
        </div>
    );
}