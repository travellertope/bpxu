'use client';

import React, { useState, useRef } from 'react';
import { BPUUser } from '@/lib/auth';
import { AnalysisHistoryEntry } from './cv-clinic-history-types';

const PROGRESS_STYLE = `
@keyframes bpuClinicLoad {
  0%   { width: 2% }
  10%  { width: 18% }
  25%  { width: 35% }
  50%  { width: 55% }
  75%  { width: 70% }
  100% { width: 85% }
}
`;

function AnalysisHistoryPanel({ entries, onLoad }: { entries: AnalysisHistoryEntry[]; onLoad: (e: AnalysisHistoryEntry) => void }) {
    const [open, setOpen] = useState(false);
    if (entries.length === 0) return null;
    return (
        <div>
            <button
                className="btn btn-ghost btn-sm"
                onClick={() => setOpen(o => !o)}
                style={{ fontSize: '0.8rem', display: 'flex', alignItems: 'center', gap: '6px' }}
            >
                <span>{open ? '▲' : '▼'}</span>
                Past analyses ({entries.length})
            </button>
            {open && (
                <div className="space-y-2" style={{ marginTop: '10px' }}>
                    {entries.map(e => (
                        <div key={e.id} className="card" style={{ padding: '10px 14px', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', flexWrap: 'wrap' }}>
                            <div style={{ flex: 1, minWidth: 0 }}>
                                <p style={{ fontWeight: 600, fontSize: '0.875rem', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{e.role}</p>
                                <p style={{ fontSize: '0.75rem', color: 'var(--text-3)', marginTop: '2px' }}>
                                    {new Date(e.date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })}
                                    {' · '}
                                    <span style={{ fontWeight: 700, color: e.score >= 70 ? 'var(--green)' : e.score >= 45 ? '#a16207' : '#b91c1c' }}>
                                        {e.score}/100
                                    </span>
                                </p>
                            </div>
                            <button className="btn btn-ghost btn-sm" style={{ fontSize: '0.75rem', flexShrink: 0 }} onClick={() => { onLoad(e); setOpen(false); }}>
                                Load
                            </button>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}

interface Props {
    user: BPUUser;
    initialAnalyses: AnalysisHistoryEntry[];
}

export default function AiCVReviewClient({ user, initialAnalyses }: Props) {
    const cvUrl = user.cv_url || '';

    const [analyzeHistory, setAnalyzeHistory] = useState<AnalysisHistoryEntry[]>(initialAnalyses);
    const [analyzeRole, setAnalyzeRole] = useState('');
    const [analyzeJD, setAnalyzeJD] = useState('');
    const [analyzeCvFile, setAnalyzeCvFile] = useState<File | null>(null);
    const [analyzing, setAnalyzing] = useState(false);
    const [analyzeMsg, setAnalyzeMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
    const [analyzeResult, setAnalyzeResult] = useState<{
        score: number;
        strengths: string[];
        weaknesses: string[];
        recommendation: string;
    } | null>(null);
    const analyzeAbortRef = useRef<AbortController | null>(null);

    const handleCVAnalyze = async () => {
        if (!analyzeRole.trim()) { setAnalyzeMsg({ type: 'err', text: 'Please enter a target role.' }); return; }
        if (!cvUrl && !analyzeCvFile) { setAnalyzeMsg({ type: 'err', text: 'Please upload a CV to analyse.' }); return; }
        if (analyzeCvFile && analyzeCvFile.size > 10 * 1024 * 1024) { setAnalyzeMsg({ type: 'err', text: 'CV file must be under 10 MB.' }); return; }

        const controller = new AbortController();
        analyzeAbortRef.current = controller;
        setAnalyzing(true);
        setAnalyzeMsg(null);
        setAnalyzeResult(null);

        try {
            const form = new FormData();
            form.append('target_role', analyzeRole.trim());
            if (analyzeJD.trim()) form.append('job_description', analyzeJD.trim());
            if (analyzeCvFile) form.append('cv_file', analyzeCvFile);

            const res = await fetch('/api/member/cv-analyze', { method: 'POST', body: form, signal: controller.signal });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Analysis failed.');

            setAnalyzeResult(data);

            const entry: AnalysisHistoryEntry = {
                id: new Date().toISOString(),
                date: new Date().toISOString(),
                role: analyzeRole.trim(),
                jd_snippet: analyzeJD.trim().slice(0, 200),
                score: data.score,
                strengths: data.strengths,
                weaknesses: data.weaknesses,
                recommendation: data.recommendation,
            };
            setAnalyzeHistory(prev => [entry, ...prev].slice(0, 10));
            fetch('/api/member/save-cv-analysis', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(entry),
            }).catch(() => undefined);
        } catch (err: unknown) {
            if (err instanceof Error && err.name === 'AbortError') return;
            setAnalyzeMsg({ type: 'err', text: err instanceof Error ? err.message : 'Analysis error.' });
        } finally {
            analyzeAbortRef.current = null;
            setAnalyzing(false);
        }
    };

    const handleAnalyzeCancel = () => {
        analyzeAbortRef.current?.abort();
        setAnalyzing(false);
        setAnalyzeMsg({ type: 'err', text: 'Analysis cancelled.' });
    };

    const handleLoadAnalysis = (entry: AnalysisHistoryEntry) => {
        setAnalyzeRole(entry.role);
        setAnalyzeJD(entry.jd_snippet);
        setAnalyzeResult({ score: entry.score, strengths: entry.strengths, weaknesses: entry.weaknesses, recommendation: entry.recommendation });
        setAnalyzeMsg(null);
        setAnalyzeCvFile(null);
    };

    return (
        <>
            <style>{PROGRESS_STYLE}</style>
            <div className="wrap-sm fade-up" style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
                <div>
                    <h2 className="text-xl font-bold">AI CV Review</h2>
                    <p className="section-sub">Paste a job description and upload your CV — our AI scores how well you match the role and highlights specific strengths and gaps. <strong>Free for all members.</strong></p>
                </div>

                <div className="card card-p space-y-5">
                    <div className="space-y-3">
                        <div>
                            <label className="field-label">Target role <span className="text-red-400">*</span></label>
                            <input
                                className="field-input"
                                placeholder="e.g. Senior Software Engineer"
                                value={analyzeRole}
                                onChange={e => setAnalyzeRole(e.target.value)}
                                disabled={analyzing}
                            />
                        </div>
                        <div>
                            <label className="field-label">
                                Job description <span className="text-text-3 font-normal">(optional — paste the JD for a more accurate score)</span>
                            </label>
                            <textarea
                                className="field-input field-textarea"
                                placeholder="Paste the job description here…"
                                rows={4}
                                value={analyzeJD}
                                onChange={e => setAnalyzeJD(e.target.value)}
                                disabled={analyzing}
                            />
                        </div>
                        {cvUrl
                            ? <p className="text-xs text-text-2">
                                Using your saved CV.{' '}
                                <label htmlFor="analyze-cv-file" className="underline cursor-pointer">Use a different file</label>
                                {analyzeCvFile && <span className="ml-2 text-brand">✓ {analyzeCvFile.name}</span>}
                                <input id="analyze-cv-file" type="file" accept=".pdf" className="sr-only" onChange={e => setAnalyzeCvFile(e.target.files?.[0] ?? null)} />
                              </p>
                            : <div>
                                <label className="field-label">CV (PDF) <span className="text-red-400">*</span></label>
                                <label htmlFor="analyze-cv-file" className="block card p-4 text-center text-sm text-text-2 cursor-pointer" style={{ borderStyle: 'dashed' }}>
                                    {analyzeCvFile
                                        ? <span className="text-brand font-medium">✓ {analyzeCvFile.name}</span>
                                        : 'Click to upload PDF'}
                                </label>
                                <input id="analyze-cv-file" type="file" accept=".pdf" className="sr-only" onChange={e => setAnalyzeCvFile(e.target.files?.[0] ?? null)} />
                              </div>
                        }
                        {analyzeMsg && (
                            <div className={`alert ${analyzeMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>{analyzeMsg.text}</div>
                        )}
                        <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
                            <button onClick={handleCVAnalyze} disabled={analyzing} className="btn btn-amber">
                                {analyzing ? 'Analysing…' : 'Analyse my CV'}
                            </button>
                            {analyzing && (
                                <button onClick={handleAnalyzeCancel} className="btn btn-ghost btn-sm" style={{ alignSelf: 'center' }}>Cancel</button>
                            )}
                        </div>
                    </div>

                    {analyzing && (
                        <div className="space-y-2 text-center py-4">
                            <div className="h-1.5 w-full bg-border rounded-full overflow-hidden">
                                <div className="h-full bg-brand rounded-full" style={{ animation: 'bpuClinicLoad 90s linear forwards' }} />
                            </div>
                            <p className="text-sm text-text-2">Our AI is reviewing your CV…</p>
                        </div>
                    )}

                    {analyzeResult && (
                        <div className="space-y-4 pt-2 border-t border-border">
                            <div className="flex items-center gap-5">
                                <div className="shrink-0 w-20 h-20 rounded-full flex items-center justify-center text-2xl font-extrabold" style={{
                                    background: analyzeResult.score >= 70 ? 'var(--green-bg)' : analyzeResult.score >= 45 ? '#fef9c3' : '#fee2e2',
                                    color: analyzeResult.score >= 70 ? 'var(--green)' : analyzeResult.score >= 45 ? '#a16207' : '#b91c1c',
                                }}>
                                    {analyzeResult.score}
                                </div>
                                <div>
                                    <p className="font-bold">Match Score</p>
                                    <p className="text-sm text-text-2">
                                        {analyzeResult.score >= 70 ? 'Strong match for this role.' : analyzeResult.score >= 45 ? 'Moderate match — some gaps to address.' : 'Low match — significant improvements recommended.'}
                                    </p>
                                </div>
                            </div>

                            {analyzeResult.strengths.length > 0 && (
                                <div className="space-y-2">
                                    <p className="text-xs font-bold uppercase tracking-wide" style={{ color: 'var(--green)' }}>Strengths</p>
                                    <ul className="space-y-1">
                                        {analyzeResult.strengths.map((s, i) => (
                                            <li key={i} className="flex items-start gap-2 text-sm"><span style={{ color: 'var(--green)' }} className="mt-0.5 shrink-0">✓</span> {s}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {analyzeResult.weaknesses.length > 0 && (
                                <div className="space-y-2">
                                    <p className="text-xs font-bold uppercase tracking-wide text-red-500">Areas to improve</p>
                                    <ul className="space-y-1">
                                        {analyzeResult.weaknesses.map((w, i) => (
                                            <li key={i} className="flex items-start gap-2 text-sm"><span className="text-red-400 mt-0.5 shrink-0">✗</span> {w}</li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {analyzeResult.recommendation && (
                                <div className="card card-p space-y-1" style={{ background: 'var(--bg-2)' }}>
                                    <p className="text-xs font-bold uppercase tracking-wide text-text-3">Top recommendation</p>
                                    <p className="text-sm leading-relaxed">{analyzeResult.recommendation}</p>
                                </div>
                            )}

                            <button onClick={() => setAnalyzeResult(null)} className="btn btn-ghost btn-sm">Analyse again</button>
                        </div>
                    )}

                    <div className="pt-2 border-t border-border">
                        <AnalysisHistoryPanel entries={analyzeHistory} onLoad={handleLoadAnalysis} />
                    </div>
                </div>
            </div>
        </>
    );
}
