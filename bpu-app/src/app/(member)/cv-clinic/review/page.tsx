import { getBPUSession } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import { cookies } from 'next/headers';
import ExpertCVReviewClient from '../ExpertCVReviewClient';

export const metadata = { title: 'Expert CV Review' };

export default async function ExpertCVReviewPage() {
    const session = await getBPUSession();
    if (!session.authenticated || !session.user) {
        const { redirect } = await import('next/navigation');
        redirect('/login?returnTo=/cv-clinic/review');
    }

    const cookieStore = await cookies();
    const jwt = cookieStore.get('bpu_session')?.value ?? '';
    const reviews = await BPUApi.getCVClinicReviews(jwt);

    return (
        <ExpertCVReviewClient
            isPro={session.user!.is_pro}
            reviews={reviews}
        />
    );
}
