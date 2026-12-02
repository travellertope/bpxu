'use client';

import { useState } from 'react';
import { PrepHistoryEntry } from './cv-clinic-history-types';
import InterviewPrepTab from './InterviewPrepTab';

interface Props {
    cvUrl: string;
    initialPrepSessions: PrepHistoryEntry[];
}

export default function MockInterviewPrepClient({ cvUrl, initialPrepSessions }: Props) {
    const [prepHistory, setPrepHistory] = useState<PrepHistoryEntry[]>(initialPrepSessions);

    const handleSaveSession = async (sessionData: {
        jd: string;
        questions: unknown[];
        answers: Record<string, unknown>;
        answeredCount: number;
    }) => {
        const entry: PrepHistoryEntry = {
            id: new Date().toISOString(),
            date: new Date().toISOString(),
            jd_snippet: sessionData.jd.slice(0, 200),
            question_count: sessionData.questions.length,
            answered_count: sessionData.answeredCount,
            questions: sessionData.questions as PrepHistoryEntry['questions'],
            answers: sessionData.answers as PrepHistoryEntry['answers'],
        };
        setPrepHistory(prev => [entry, ...prev].slice(0, 5));
        fetch('/api/member/save-interview-prep', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(entry),
        }).catch(() => undefined);
    };

    return (
        <div className="wrap-sm fade-up" style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
            <div>
                <h2 className="text-xl font-bold">Mock Interview Prep</h2>
                <p className="section-sub">Paste a job description and get personalised culture-add interview questions based on your CV and the role. <strong>Free for all members.</strong></p>
            </div>
            <InterviewPrepTab
                cvUrl={cvUrl}
                prepHistory={prepHistory}
                onSaveSession={handleSaveSession}
            />
        </div>
    );
}
