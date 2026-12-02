'use client';

import { useState, useEffect } from 'react';
import { useRouter } from 'next/navigation';

interface Question { id: string; question: string; required: boolean; }

export default function NewJobPage() {
    const router = useRouter();
    const [form, setForm] = useState({
        title: '', location: '', employment_type: '', industry: '',
        job_type: 'outbound' as 'inbound' | 'outbound', description: '',
        apply_url: '', salary_min: '', salary_max: '', expires_date: '',
    });
    const [companyName, setCompanyName] = useState('');
    const [profileLoading, setProfileLoading] = useState(true);
    const [profileIncomplete, setProfileIncomplete] = useState(false);
    const [questions, setQuestions] = useState<Question[]>([]);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');

    useEffect(() => {
        fetch('/api/employer/profile')
            .then(r => r.json())
            .then(data => {
                const name = data.profile?.name ?? data.name ?? '';
                if (!name) {
                    setProfileIncomplete(true);
                } else {
                    setCompanyName(name);
                }
            })
            .catch(() => setProfileIncomplete(true))
            .finally(() => setProfileLoading(false));
    }, []);

    const addQuestion = () => setQuestions(qs => [...qs, { id: crypto.randomUUID(), question: '', required: false }]);
    const removeQuestion = (id: string) => setQuestions(qs => qs.filter(q => q.id !== id));
    const updateQuestion = (id: string, field: keyof Question, value: string | boolean) =>
        setQuestions(qs => qs.map(q => q.id === id ? { ...q, [field]: value } : q));

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();
        setLoading(true);
        setError('');
        try {
            const payload = {
                ...form,
                company: companyName,
                salary_min: form.salary_min ? parseInt(form.salary_min) : undefined,
                salary_max: form.salary_max ? parseInt(form.salary_max) : undefined,
                screening_questions: questions.filter(q => q.question.trim()),
            };
            const res = await fetch('/api/employer/jobs', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) {
                setError(data.error || 'Failed to post job.');
                setLoading(false);
                return;
            }
            // Keep spinner running through the redirect
            router.push('/employer/jobs');
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : 'Failed to post job.');
            setLoading(false);
        }
    };

    const set = (key: string, val: string) => setForm(f => ({ ...f, [key]: val }));

    if (profileLoading) {
        return <div className="text-sm text-text-2 py-12 text-center">Loading…</div>;
    }

    if (profileIncomplete) {
        return (
            <div className="fade-up space-y-6">
                <div>
                    <h1 className="text-2xl font-bold">Post a new job</h1>
                </div>
                <div className="card card-p space-y-4">
                    <div className="alert alert-red text-sm">
                        You need to complete your company profile before you can post a job.
                        Please add your company name and save your profile first.
                    </div>
                    <a href="/employer/profile" className="btn btn-amber">Complete company profile →</a>
                </div>
            </div>
        );
    }

    return (
        <div className="fade-up space-y-6">
                <div>
                    <h1 className="text-2xl font-bold">Post a new job</h1>
                    <p className="section-sub">Jobs posted by employers are reviewed before going live.</p>
                </div>

                {error && <div className="alert alert-red text-sm">{error}</div>}

                <form onSubmit={handleSubmit} className="space-y-5">
                    {/* Job type selector */}
                    <div className="card card-p space-y-3">
                        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Job type <span className="text-brand">*</span></p>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            {([
                                {
                                    value: 'inbound',
                                    icon: '📥',
                                    label: 'Direct application',
                                    sub: 'In-platform',
                                    desc: 'Candidates apply directly on BPU. You receive their CV, cover letter and screening answers in your dashboard.',
                                },
                                {
                                    value: 'outbound',
                                    icon: '🔗',
                                    label: 'External link',
                                    sub: 'Partner / career site',
                                    desc: 'Candidates click through to your website or ATS. We track every click and application.',
                                },
                            ] as const).map(opt => {
                                const selected = form.job_type === opt.value;
                                return (
                                    <button
                                        key={opt.value}
                                        type="button"
                                        onClick={() => set('job_type', opt.value)}
                                        className="text-left rounded-xl p-4 transition-all"
                                        style={{
                                            border: selected ? '2px solid var(--brand)' : '2px solid var(--border)',
                                            background: selected ? 'var(--brand-pale, #fff7ed)' : 'var(--card)',
                                            boxShadow: selected ? '0 0 0 3px color-mix(in srgb, var(--brand) 15%, transparent)' : 'none',
                                        }}
                                    >
                                        <div className="flex items-start justify-between gap-2 mb-2">
                                            <span className="text-2xl">{opt.icon}</span>
                                            {selected && (
                                                <span className="text-xs font-black uppercase tracking-wide px-2 py-0.5 rounded-full" style={{ background: 'var(--brand)', color: '#fff' }}>
                                                    Selected
                                                </span>
                                            )}
                                        </div>
                                        <p className="font-bold text-sm" style={{ color: selected ? 'var(--brand)' : 'var(--text)' }}>{opt.label}</p>
                                        <p className="text-xs font-semibold mb-2" style={{ color: 'var(--text-3)' }}>{opt.sub}</p>
                                        <p className="text-xs leading-relaxed" style={{ color: 'var(--text-2)' }}>{opt.desc}</p>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* Basic info */}
                    <div className="card card-p space-y-4">
                        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Role details</p>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div className="sm:col-span-2">
                                <label className="field-label">Job title *</label>
                                <input className="field-input" required placeholder="e.g. Senior Software Engineer" value={form.title} onChange={e => set('title', e.target.value)} />
                            </div>
                            <div className="sm:col-span-2">
                                <label className="field-label">Company</label>
                                <div className="field-input flex items-center gap-2" style={{ background: 'var(--surface)', color: 'var(--text-2)', cursor: 'default' }}>
                                    <span className="font-medium" style={{ color: 'var(--text)' }}>{companyName}</span>
                                    <a href="/employer/profile" className="text-xs ml-auto" style={{ color: 'var(--brand)' }}>Edit profile</a>
                                </div>
                                <p className="text-xs text-text-3 mt-1">Auto-filled from your company profile.</p>
                            </div>
                            <div>
                                <label className="field-label">Location *</label>
                                <input className="field-input" required placeholder="e.g. London, UK (Hybrid)" value={form.location} onChange={e => set('location', e.target.value)} />
                            </div>
                            <div>
                                <label className="field-label">Employment type</label>
                                <select className="field-input" value={form.employment_type} onChange={e => set('employment_type', e.target.value)}>
                                    <option value="">Select…</option>
                                    {['Full-time', 'Part-time', 'Contract', 'Freelance', 'Internship'].map(o => <option key={o}>{o}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="field-label">Industry</label>
                                <select className="field-input" value={form.industry} onChange={e => set('industry', e.target.value)}>
                                    <option value="">Select…</option>
                                    {['Technology','Finance','Legal','Healthcare','Engineering','Marketing','Education','Other'].map(o => <option key={o}>{o}</option>)}
                                </select>
                            </div>
                            <div>
                                <label className="field-label">Salary min (£)</label>
                                <input type="number" className="field-input" placeholder="30000" value={form.salary_min} onChange={e => set('salary_min', e.target.value)} />
                            </div>
                            <div>
                                <label className="field-label">Salary max (£)</label>
                                <input type="number" className="field-input" placeholder="50000" value={form.salary_max} onChange={e => set('salary_max', e.target.value)} />
                            </div>
                            <div>
                                <label className="field-label">Closing date</label>
                                <input type="date" className="field-input" value={form.expires_date} onChange={e => set('expires_date', e.target.value)} />
                            </div>
                            {form.job_type === 'outbound' && (
                                <div className="sm:col-span-2">
                                    <label className="field-label">Application URL *</label>
                                    <input type="url" className="field-input" required placeholder="https://careers.yourcompany.com/..." value={form.apply_url} onChange={e => set('apply_url', e.target.value)} />
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Description */}
                    <div className="card card-p space-y-3">
                        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Job description *</p>
                        <textarea
                            className="field-input field-textarea"
                            rows={10}
                            required
                            placeholder="Describe the role, responsibilities, requirements…"
                            value={form.description}
                            onChange={e => set('description', e.target.value)}
                        />
                    </div>

                    {/* Screening questions — inbound only */}
                    {form.job_type === 'inbound' && (
                        <div className="card card-p space-y-4">
                            <div className="flex items-center justify-between">
                                <p className="text-xs font-bold uppercase tracking-wide text-text-3">Screening questions</p>
                                <button type="button" onClick={addQuestion} className="btn btn-ghost btn-sm">+ Add question</button>
                            </div>
                            {questions.length === 0 && (
                                <p className="text-sm text-text-2">No screening questions yet. Candidates will only be asked for their CV and cover letter.</p>
                            )}
                            {questions.map((q, i) => (
                                <div key={q.id} className="flex items-start gap-3">
                                    <span className="text-text-3 text-xs mt-3 shrink-0">Q{i + 1}</span>
                                    <input
                                        className="field-input flex-1"
                                        placeholder="e.g. Are you eligible to work in the UK?"
                                        value={q.question}
                                        onChange={e => updateQuestion(q.id, 'question', e.target.value)}
                                    />
                                    <label className="flex items-center gap-1 text-xs mt-3 shrink-0 cursor-pointer">
                                        <input type="checkbox" checked={q.required} onChange={e => updateQuestion(q.id, 'required', e.target.checked)} className="w-3 h-3" />
                                        Required
                                    </label>
                                    <button type="button" onClick={() => removeQuestion(q.id)} className="btn btn-ghost btn-sm mt-1.5 shrink-0 text-red-400">✕</button>
                                </div>
                            ))}
                        </div>
                    )}

                    <div className="flex justify-end gap-3">
                        <a href="/employer/jobs" className="btn btn-ghost">Cancel</a>
                        <button type="submit" disabled={loading} className="btn btn-amber">
                            {loading ? 'Submitting…' : 'Submit for review →'}
                        </button>
                    </div>
                </form>
        </div>
    );
}
