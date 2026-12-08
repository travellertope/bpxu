import { getBPUSession } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import SiteHeader from '@/components/SiteHeader';
import EventBoard from './EventBoard';

export const metadata = {
    title: 'Events | BPU Portal',
    description: 'Browse upcoming BPU networking events, workshops, and community meetups.',
};

export default async function EventsPage() {
    const [, events] = await Promise.all([
        getBPUSession(),
        BPUApi.getEvents(),
    ]);

    return (
        <div style={{ minHeight: '100vh', display: 'flex', flexDirection: 'column', background: '#F7F7F5', color: '#171717' }}>
            <SiteHeader />

            <main style={{ flex: 1, paddingTop: 72 }}>
                <div style={{ maxWidth: 1280, margin: '0 auto', padding: '24px 20px 60px' }}>
                    <EventBoard events={events} />
                </div>
            </main>
        </div>
    );
}
