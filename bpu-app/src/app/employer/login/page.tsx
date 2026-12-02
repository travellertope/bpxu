'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import {
    getRecaptchaToken,
    loadRecaptchaScript,
    RecaptchaUnavailableError,
    RECAPTCHA_BLOCKED_MESSAGE,
} from '@/lib/recaptcha-client';

export default function EmployerLoginPage() {
    const router = useRouter();
    const [email, setEmail]       = useState('');
    const [password, setPassword] = useState('');
    const [loading, setLoading]   = useState(false);
    const [error, setError]       = useState('');

    useEffect(() => { loadRecaptchaScript(); }, []);

    async function handleSubmit(e: React.FormEvent) {
        e.preventDefault();
        setError('');
        setLoading(true);
        try {
            let recaptcha_token: string;
            try {
                recaptcha_token = await getRecaptchaToken('login');
            } catch (err) {
                if (err instanceof RecaptchaUnavailableError) {
                    setError(RECAPTCHA_BLOCKED_MESSAGE);
                    setLoading(false);
                    return;
                }
                throw err;
            }
            const res = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username: email, password, recaptcha_token }),
            });
            const data = await res.json();
            if (!res.ok) {
                setError(data.error || 'Invalid email or password.');
                setLoading(false);
                return;
            }
            // Keep spinner running through the redirect so the button stays disabled.
            router.push('/employer/jobs');
        } catch {
            setError('Something went wrong. Please try again.');
            setLoading(false);
        }
    }

    return (
        <main className="min-h-screen flex items-center justify-center bg-bg px-4">
            <div style={{ width: '100%', maxWidth: 420 }}>
                {/* Logo */}
                <div className="text-center mb-8">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img
                        src="https://blackprofessionals.uk/wp-content/uploads/2025/03/bpu_logo-.png"
                        alt="BPU"
                        className="h-10 mx-auto mb-4"
                    />
                    <h1 className="text-xl font-black uppercase tracking-tight" style={{ color: 'var(--text)' }}>
                        Employer Sign In
                    </h1>
                    <p className="text-sm mt-1" style={{ color: 'var(--text-2)' }}>
                        Sign in to your employer dashboard
                    </p>
                </div>

                <div className="card card-p space-y-5">
                    {error && <div className="alert alert-red text-sm">{error}</div>}

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div>
                            <label className="field-label mb-1 block">Email address</label>
                            <input
                                type="email"
                                required
                                autoComplete="email"
                                className="field-input"
                                placeholder="you@company.com"
                                value={email}
                                onChange={e => setEmail(e.target.value)}
                            />
                        </div>
                        <div>
                            <label className="field-label mb-1 block">Password</label>
                            <input
                                type="password"
                                required
                                autoComplete="current-password"
                                className="field-input"
                                placeholder="••••••••"
                                value={password}
                                onChange={e => setPassword(e.target.value)}
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={loading}
                            className="btn btn-amber w-full"
                        >
                            {loading ? 'Signing in…' : 'Sign In'}
                        </button>
                    </form>

                    <p className="text-xs text-center" style={{ color: 'var(--text-3)' }}>
                        Don&apos;t have an account?{' '}
                        <a href="/employer/register" style={{ color: 'var(--brand)' }} className="font-bold">
                            Register as an employer
                        </a>
                    </p>
                    <p className="text-xs text-center" style={{ color: 'var(--text-3)' }}>
                        <a href="/forgot-password" style={{ color: 'var(--text-2)' }}>
                            Forgot your password?
                        </a>
                    </p>
                    <p className="text-xs text-center" style={{ color: 'var(--text-3)' }}>
                        BPU member?{' '}
                        <a href="/login" style={{ color: 'var(--brand)' }} className="font-bold">
                            Sign in to member portal
                        </a>
                    </p>
                </div>
            </div>
        </main>
    );
}
