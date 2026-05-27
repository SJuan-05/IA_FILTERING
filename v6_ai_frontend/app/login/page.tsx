'use client';

import { useState } from 'react';
import axios from 'axios';
import { useRouter } from 'next/navigation';
import Link from 'next/link';

export default function LoginPage() {
    const [form, setForm] = useState({ email: '', password: '' });
    const [loading, setLoading] = useState(false);
    const router = useRouter();

    const handleLogin = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        try {
            const res = await axios.post('http://localhost/api/login', form);
            // Almacenamos el Token OAuth2
            localStorage.setItem('retail_token', res.data.token);
            localStorage.setItem('retail_user', JSON.stringify(res.data.user));
            router.push('/'); // Redirigir a la Home de productos
        } catch (error: any) {
            alert("Credenciales incorrectas o servidor no disponible.");
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen bg-[#0f1115] flex items-center justify-center p-6 text-slate-100 font-sans">
            <div className="max-w-md w-full bg-[#111317] border border-slate-800 p-10 rounded-[2.5rem] shadow-2xl">
                <div className="mb-8 text-center">
                    <div className="text-emerald-500 font-black text-3xl tracking-tighter uppercase italic mb-2">RetailAI</div>
                    <h1 className="text-sm font-bold text-slate-500 uppercase tracking-widest">Acceso al sistema</h1>
                </div>

                <form onSubmit={handleLogin} className="space-y-4">
                    <div>
                        <input
                            type="email"
                            placeholder="Email"
                            required
                            className="w-full bg-[#1a1d23] border border-slate-800 p-4 rounded-2xl outline-none focus:border-emerald-500 text-white transition-all"
                            onChange={e => setForm({ ...form, email: e.target.value })}
                        />
                    </div>
                    <div>
                        <input
                            type="password"
                            placeholder="Contraseña"
                            required
                            className="w-full bg-[#1a1d23] border border-slate-800 p-4 rounded-2xl outline-none focus:border-emerald-500 text-white transition-all"
                            onChange={e => setForm({ ...form, password: e.target.value })}
                        />
                    </div>
                    <button
                        disabled={loading}
                        className="w-full bg-emerald-600 hover:bg-emerald-500 py-4 rounded-2xl font-black uppercase text-xs tracking-[0.2em] transition-all shadow-lg shadow-emerald-900/20 disabled:opacity-50"
                    >
                        {loading ? 'Validando...' : 'Entrar'}
                    </button>
                </form>

                <div className="mt-8 text-center text-[10px] uppercase font-bold tracking-widest text-slate-600">
                    ¿No eres miembro? <Link href="/register" className="text-emerald-500 hover:text-emerald-400">Crear cuenta gratuita</Link>
                </div>
            </div>
        </div>
    );
}