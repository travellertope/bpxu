import { getBPUSession } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import { cookies } from 'next/headers';
import AiCVReviewClient from './AiCVReviewClient';
import { AnalysisHistoryEntry } from './cv-clinic-history-types';

export const metadata = { title: 'AI CV Review' };

export default async function AiCVReviewPage() {
    const session = await getBPUSession();
    if (!session.authenticated || !session.user) {
        const { redirect } = await import('next/navigation');
        redirect('/login?returnTo=/cv-clinic');
    }

    const cookieStore = await cookies();
    const jwt = cookieStore.get('bpu_session')?.value ?? '';
    const historyRaw = await BPUApi.getCVClinicHistory(jwt);

    return (
        <AiCVReviewClient
            user={session.user!}
            initialAnalyses={historyRaw.analyses as AnalysisHistoryEntry[]}
        />
    );
}
