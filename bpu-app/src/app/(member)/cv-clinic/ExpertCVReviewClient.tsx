'use client';

import { useState } from 'react';
import { CVReview, BPUApi } from '@/lib/api';

interface Props {
    isPro: boolean;
    reviews: CVReview[];
}

export default function ExpertCVReviewClient({ isPro, reviews: initialReviews }: Props) {
    const [reviews] = useState<CVReview[]>(initialReviews);
    const [reviewConfirm, setReviewConfirm] = useState(false);
    const [requestingReview, setRequestingReview] = useState(false);
    const [reviewRequestMsg, setReviewRequestMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
    const [openReview, setOpenReview] = useState<number | null>(null);

    const handleRequestReview = async () => {
        setRequestingReview(true);
        setReviewRequestMsg(null);
        setReviewConfirm(false);
        const result = await BPUApi.requestCVReview();
        setReviewRequestMsg(result.success
            ? { type: 'ok', text: 'Review requested — our team will be in touch within 5 working days.' }
            : { type: 'err', text: result.error || 'Could not submit request.' }
        );
        setRequestingReview(false);
    };

    return (
        <div className="wrap-sm fade-up" style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div>
                <h2 className="text-xl font-bold">Expert CV Review</h2>
                <p className="section-sub">A real BPU recruiter reads your CV and writes a personalised, actionable critique — covering structure, language, keywords, and presentation. Typically returned within 3–5 business days. <strong>Pro members only.</strong></p>
            </div>

            {isPro ? (
                <div className="space-y-3">
                    {!reviewConfirm ? (
                        <div className="card card-p flex items-center justify-between">
                            <p className="text-sm text-text-2">Submit your CV for a written critique.</p>
                            <button onClick={() => setReviewConfirm(true)} disabled={requestingReview} className="btn btn-amber btn-sm shrink-0">
                                Request review
                            </button>
                        </div>
                    ) : (
                        <div className="alert alert-green space-y-2">
                            <p className="text-sm font-medium">This will send your saved CV to our review team. Continue?</p>
                            <div style={{ display: 'flex', gap: '8px' }}>
                                <button onClick={handleRequestReview} disabled={requestingReview} className="btn btn-amber btn-sm">
                                    {requestingReview ? 'Submitting…' : 'Yes, submit'}
                                </button>
                                <button onClick={() => setReviewConfirm(false)} className="btn btn-ghost btn-sm">Cancel</button>
                            </div>
                        </div>
                    )}
                    {reviewRequestMsg && (
                        <div className={`alert ${reviewRequestMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>
                            {reviewRequestMsg.text}
                        </div>
                    )}
                    {reviews.length === 0
                        ? <div className="empty">No reviews yet.</div>
                        : reviews.map(r => (
                            <div key={r.id} className="card overflow-hidden">
                                <button
                                    className="w-full flex items-center justify-between px-5 py-4 text-left text-sm font-semibold hover:bg-bg transition-colors"
                                    onClick={() => setOpenReview(openReview === r.id ? null : r.id)}
                                >
                                    <span className="flex items-center gap-3">
                                        {r.title}
                                        {r.score != null && <span className="badge badge-green">Score: {r.score}/100</span>}
                                    </span>
                                    <span className="text-text-3">{openReview === r.id ? '▲' : '▼'}</span>
                                </button>
                                {openReview === r.id && (
                                    <div className="px-5 pb-5 pt-2 border-t border-border text-sm space-y-3">
                                        <p className="whitespace-pre-line leading-relaxed text-text-2">{r.critique}</p>
                                        <div className="flex justify-between text-xs text-text-3 pt-2 border-t border-border">
                                            <span>Reviewer: {r.reviewer}</span>
                                            <span>{new Date(r.date).toLocaleDateString('en-GB')}</span>
                                        </div>
                                    </div>
                                )}
                            </div>
                        ))
                    }
                </div>
            ) : (
                <div className="card card-p text-center py-8 space-y-3">
                    <p className="text-sm text-text-2">Get written feedback from a BPU recruiter with a Pro membership.</p>
                    <a href="/upgrade" className="btn btn-amber btn-sm inline-flex mx-auto">Upgrade to Pro →</a>
                </div>
            )}
        </div>
    );
}
