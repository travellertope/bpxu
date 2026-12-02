import { getBPUSession } from '@/lib/auth';
import UploadCVClient from '../UploadCVClient';

export const metadata = { title: 'Upload CV' };

export default async function UploadCVPage() {
    const session = await getBPUSession();
    if (!session.authenticated || !session.user) {
        const { redirect } = await import('next/navigation');
        redirect('/login?returnTo=/cv-clinic/upload');
    }

    return (
        <UploadCVClient
            isPro={session.user!.is_pro}
            initialCvUrl={session.user!.cv_url || ''}
        />
    );
}
