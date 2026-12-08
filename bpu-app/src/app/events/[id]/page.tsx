import { notFound } from 'next/navigation';
import { BPUApi } from '@/lib/api';
import SiteHeader from '@/components/SiteHeader';
import EventDetailClient from './EventDetailClient';

export async function generateMetadata({ params }: { params: { id: string } }) {
  const ev = await BPUApi.getEventById(Number(params.id));
  if (!ev) return { title: 'Event Not Found' };
  return {
    title: `${ev.title} | BPU Events`,
    description: ev.description?.replace(/<[^>]+>/g, '').slice(0, 160),
    openGraph: ev.image ? { images: [{ url: ev.image }] } : undefined,
  };
}

export default async function EventDetailPage({ params }: { params: { id: string } }) {
  const id = Number(params.id);
  if (!id) notFound();

  const [ev, related] = await Promise.all([
    BPUApi.getEventById(id),
    BPUApi.getEvents(6),
  ]);

  if (!ev) notFound();

  const relatedEvents = related.filter(e => e.id !== id).slice(0, 3);

  return (
    <div style={{ minHeight: '100vh', background: '#F7F7F5', color: '#171717' }}>
      <SiteHeader />
      <main style={{ paddingTop: 72 }}>
        <EventDetailClient event={ev} relatedEvents={relatedEvents} />
      </main>
    </div>
  );
}
