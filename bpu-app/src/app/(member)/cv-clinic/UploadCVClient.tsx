'use client';

import React, { useState, useRef } from 'react';
import { useRouter } from 'next/navigation';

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

function ProGate({ children, isPro }: { children: React.ReactNode; isPro: boolean }) {
    if (isPro) return <>{children}</>;
    return (
        <div style={{ position: 'relative', minHeight: '220px' }}>
            <div style={{ filter: 'blur(4px)', pointerEvents: 'none', userSelect: 'none', opacity: 0.5 }} aria-hidden="true">
                {children}
            </div>
            <div className="absolute inset-0 flex flex-col items-center justify-center gap-3" style={{ background: 'rgba(0,0,0,0.75)', borderRadius: 'var(--radius)', padding: '2rem', color: '#ffffff' }}>
                <p style={{ fontSize: '2rem', lineHeight: 1, color: '#f59e0b' }}>★</p>
                <p style={{ fontWeight: 700, fontSize: '1rem', textAlign: 'center', color: '#ffffff' }}>CV upload &amp; AI parsing</p>
                <p style={{ fontSize: '0.875rem', textAlign: 'center', color: 'rgba(255,255,255,0.75)' }}>Requires BPU Pro membership</p>
                <a href="/upgrade" className="btn btn-amber btn-sm">Upgrade to Pro →</a>
            </div>
        </div>
    );
}

interface Props {
    isPro: boolean;
    initialCvUrl: string;
}

export default function UploadCVClient({ isPro, initialCvUrl }: Props) {
    const router = useRouter();
    const [cvUrl, setCvUrl] = useState(initialCvUrl);
    const [pendingUploadFile, setPendingUploadFile] = useState<File | null>(null);
    const [uploading, setUploading] = useState(false);
    const [uploadMsg, setUploadMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
    const uploadAbortRef = useRef<AbortController | null>(null);

    const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        e.target.value = '';
        if (file.type !== 'application/pdf') { setUploadMsg({ type: 'err', text: 'Only PDF files are supported.' }); return; }
        if (file.size > 10 * 1024 * 1024) { setUploadMsg({ type: 'err', text: 'CV file must be under 10 MB.' }); return; }
        setUploadMsg(null);
        setPendingUploadFile(file);
    };

    const handleCVUpload = async () => {
        if (!pendingUploadFile) return;
        const controller = new AbortController();
        uploadAbortRef.current = controller;
        setUploading(true);
        setUploadMsg(null);
        setPendingUploadFile(null);

        const form = new FormData();
        form.append('cv_file', pendingUploadFile);

        try {
            const res = await fetch('/api/member/cv-upload', { method: 'POST', body: form, signal: controller.signal });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'Upload failed.');
            setCvUrl(data.cv_url);
            router.refresh();

            const parsed = data.parsed_data || {};
            const parts: string[] = [];
            if (parsed.first_name || parsed.last_name) parts.push('name');
            if (parsed.work_experiences?.length) parts.push(`${parsed.work_experiences.length} job${parsed.work_experiences.length !== 1 ? 's' : ''}`);
            if (parsed.education_history?.length) parts.push(`${parsed.education_history.length} education entr${parsed.education_history.length !== 1 ? 'ies' : 'y'}`);
            if (parsed.skills_separate) parts.push('skills');
            if (parsed.user_bio) parts.push('bio');
            const summary = parts.length ? ` Extracted: ${parts.join(', ')}.` : ' No data could be extracted — check the PDF is readable.';
            setUploadMsg({ type: 'ok', text: `CV uploaded — your profile has been updated automatically.${summary}` });
        } catch (err: unknown) {
            if (err instanceof Error && err.name === 'AbortError') return;
            setUploadMsg({ type: 'err', text: err instanceof Error ? err.message : 'Upload error.' });
        } finally {
            uploadAbortRef.current = null;
            setUploading(false);
        }
    };

    const handleUploadCancel = () => {
        uploadAbortRef.current?.abort();
        setUploading(false);
        setUploadMsg({ type: 'err', text: 'Upload cancelled.' });
    };

    return (
        <>
            <style>{PROGRESS_STYLE}</style>
            <div className="wrap-sm fade-up" style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
                <div>
                    <h2 className="text-xl font-bold">Upload CV</h2>
                    <p className="section-sub">Upload your CV and our AI will read it and automatically populate your BPU profile — work history, education, certifications, and more. Your CV is also stored so recruiters can view it. <strong>Pro members only.</strong></p>
                </div>

                <ProGate isPro={isPro}>
                    {cvUrl && (
                        <div className="alert alert-green flex items-center justify-between gap-4">
                            <span className="text-sm font-medium">CV on file</span>
                            <div className="flex items-center gap-2">
                                <a href={cvUrl} target="_blank" rel="noopener noreferrer" className="btn btn-outline btn-sm">Download</a>
                                {!uploading && (
                                    <label htmlFor="cv-file" className="btn btn-outline btn-sm" style={{ cursor: 'pointer' }}>Replace</label>
                                )}
                            </div>
                        </div>
                    )}

                    {pendingUploadFile && (
                        <div className="alert alert-green space-y-2">
                            <p className="text-sm font-medium">Ready to upload: <strong>{pendingUploadFile.name}</strong></p>
                            <div style={{ display: 'flex', gap: '8px' }}>
                                <button onClick={handleCVUpload} className="btn btn-amber btn-sm">Confirm upload</button>
                                <button onClick={() => { setPendingUploadFile(null); setUploadMsg(null); }} className="btn btn-ghost btn-sm">Cancel</button>
                            </div>
                        </div>
                    )}

                    {!pendingUploadFile && (
                        <div className="card" style={{ borderStyle: 'dashed' }}>
                            <label htmlFor="cv-file" className="block p-12 text-center space-y-3" style={{ cursor: uploading ? 'not-allowed' : 'pointer' }}>
                                <div className="text-4xl">{uploading ? '⏳' : '📄'}</div>
                                <p className="text-base font-semibold">
                                    {uploading ? 'Reading your CV…' : cvUrl ? 'Click to replace your CV' : 'Click to upload your CV'}
                                </p>
                                <p className="text-sm text-text-2">PDF only · Max 10 MB</p>
                                <input id="cv-file" type="file" accept=".pdf" className="sr-only" onChange={handleFileSelect} disabled={uploading} />
                            </label>
                        </div>
                    )}

                    {uploading && (
                        <div className="space-y-2">
                            <div className="h-1.5 w-full bg-border rounded-full overflow-hidden">
                                <div className="h-full bg-brand rounded-full" style={{ animation: 'bpuClinicLoad 90s linear forwards' }} />
                            </div>
                            <div className="flex justify-end">
                                <button onClick={handleUploadCancel} className="btn btn-ghost btn-sm">Cancel</button>
                            </div>
                        </div>
                    )}

                    {uploadMsg && (
                        <div className={`alert ${uploadMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>{uploadMsg.text}</div>
                    )}
                </ProGate>
            </div>
        </>
    );
}
