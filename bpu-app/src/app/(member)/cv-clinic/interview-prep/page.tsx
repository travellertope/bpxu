import { getBPUSession } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import { cookies } from 'next/headers';
import MockInterviewPrepClient from '../MockInterviewPrepClient';
import { PrepHistoryEntry } from '../cv-clinic-history-types';

export const metadata = { title: 'Mock Interview Prep' };

export default async function MockInterviewPrepPage() {
    const session = await getBPUSession();
    if (!session.authenticated || !session.user) {
        const { redirect } = await import('next/navigation');
        redirect('/login?returnTo=/cv-clinic/interview-prep');
    }

    const cookieStore = await cookies();
    const jwt = cookieStore.get('bpu_session')?.value ?? '';
    const historyRaw = await BPUApi.getCVClinicHistory(jwt);

    return (
        <MockInterviewPrepClient
            cvUrl={session.user!.cv_url || ''}
            initialPrepSessions={historyRaw.prep_sessions as PrepHistoryEntry[]}
        />
    );
}
