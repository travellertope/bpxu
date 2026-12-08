'use client';

import { useState } from 'react';
import { EventItem } from '@/lib/api';

/* ── design tokens ── */
const DARK  = '#171717';
const TERRA = '#D15435';
const NAVY  = '#1B3664';
const BG    = '#F7F7F5';
const PAPER = '#ffffff';

const brutalCard: React.CSSProperties = {
  background: PAPER,
  border: `2px solid ${DARK}`,
  borderRadius: 14,
  boxShadow: `4px 4px 0 0 ${DARK}`,
};

const dotMatrix: React.CSSProperties = {
  backgroundColor: DARK,
  backgroundImage: 'radial-gradient(rgba(255,255,255,0.14) 1px, transparent 1px)',
  backgroundSize: '10px 10px',
};

/* ── date helpers ── */
function fmtDay(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); } catch { return d; }
}
function fmtTime(d: string) {
  try { return new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }); } catch { return ''; }
}
function fmtShort(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }).toUpperCase(); } catch { return ''; }
}
function dayNum(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit' }); } catch { return '—'; }
}
function monthShort(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { month: 'short' }).toUpperCase(); } catch { return ''; }
}

interface Props {
  event: EventItem;
  relatedEvents: EventItem[];
}

export default function EventDetailClient({ event: ev, relatedEvents }: Props) {
  const [copied, setCopied] = useState(false);
  const [rsvpDone, setRsvpDone] = useState(false);

  const isFree = !ev.cost || ev.cost === 'Free';
  const isPast = !!ev.past;
  const shareUrl = typeof window !== 'undefined' ? window.location.href : '';

  const handleCopy = async () => {
    await navigator.clipboard.writeText(shareUrl).catch(() => {});
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const handleRegister = () => {
    if (ev.register_url || ev.url) {
      window.open(ev.register_url || ev.url, '_blank', 'noopener');
    }
    setRsvpDone(true);
  };

  return (
    <div style={{ maxWidth: 1280, margin: '0 auto', padding: '0 0 80px' }}>

      {/* ═══════════════════════════════════════
          HERO BANNER
      ═══════════════════════════════════════ */}
      <section style={{ position: 'relative', marginBottom: 32, minHeight: 320, overflow: 'hidden' }}>
        {/* Background */}
        {ev.image ? (
          <>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={ev.image}
              alt={ev.title}
              style={{ position: 'absolute', inset: 0, width: '100%', height: '100%', objectFit: 'cover', opacity: isPast ? 0.5 : 0.65 }}
            />
            <div style={{ position: 'absolute', inset: 0, background: 'linear-gradient(to bottom, rgba(23,23,23,0.5) 0%, rgba(23,23,23,0.9) 60%, rgba(23,23,23,1) 100%)' }} />
          </>
        ) : (
          <div style={{ ...dotMatrix, position: 'absolute', inset: 0 }} />
        )}

        {/* Content */}
        <div style={{ position: 'relative', zIndex: 2, padding: '32px 24px 36px', maxWidth: 1280, margin: '0 auto' }}>
          {/* Back link */}
          <a
            href="/events"
            className="inline-flex items-center gap-1.5 mb-6"
            style={{ color: 'rgba(255,255,255,0.6)', fontSize: 11, fontWeight: 700, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.08em', textDecoration: 'none' }}
            onMouseEnter={e => (e.currentTarget.style.color = '#fff')}
            onMouseLeave={e => (e.currentTarget.style.color = 'rgba(255,255,255,0.6)')}
          >
            <svg width={14} height={14} fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            All Events
          </a>

          {/* Badge row */}
          <div className="flex flex-wrap items-center gap-2 mb-4">
            <span style={{ padding: '3px 10px', borderRadius: 6, background: TERRA, color: '#fff', border: `1px solid rgba(0,0,0,0.3)`, fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.1em' }}>
              BPU UK Event
            </span>
            <span style={{ padding: '3px 10px', borderRadius: 6, background: ev.is_virtual ? '#0c4a6e' : NAVY, color: '#fff', fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
              {ev.is_virtual ? 'Online' : 'In Person'}
            </span>
            <span style={{ padding: '3px 10px', borderRadius: 6, background: isFree ? '#166534' : DARK, color: '#fff', fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
              {isFree ? 'Free Entry' : ev.cost}
            </span>
            {isPast && (
              <span style={{ padding: '3px 10px', borderRadius: 6, background: '#6b7280', color: '#fff', fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
                Past Event
              </span>
            )}
          </div>

          {/* Title */}
          <h1 style={{ fontFamily: '"Inter", sans-serif', fontWeight: 900, fontSize: 'clamp(22px,4vw,42px)', color: '#fff', lineHeight: 1.15, letterSpacing: '-0.02em', textTransform: 'uppercase', maxWidth: 820, marginBottom: 16 }}>
            {ev.title}
          </h1>

          {/* Date + venue strip */}
          <div className="flex flex-wrap items-center gap-4">
            {ev.start_date && (
              <div style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'rgba(255,255,255,0.85)', fontSize: 12, fontWeight: 700, fontFamily: 'monospace' }}>
                <svg width={14} height={14} fill="none" stroke={TERRA} strokeWidth="2.2" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {fmtDay(ev.start_date)}
                {ev.start_date && ` · ${fmtTime(ev.start_date)}`}
                {ev.end_date && fmtTime(ev.end_date) !== fmtTime(ev.start_date) && ` – ${fmtTime(ev.end_date)}`}
              </div>
            )}
            {ev.venue && (
              <div style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'rgba(255,255,255,0.7)', fontSize: 12, fontWeight: 600, fontFamily: 'monospace' }}>
                <svg width={12} height={12} fill={TERRA} viewBox="0 0 20 20"><path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd"/></svg>
                {ev.venue}
              </div>
            )}
          </div>
        </div>
      </section>

      {/* ═══════════════════════════════════════
          2-COL WORKSPACE
      ═══════════════════════════════════════ */}
      <div style={{ padding: '0 24px' }}>
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

          {/* ══ LEFT (8 cols): event content ══ */}
          <div className="lg:col-span-8 flex flex-col gap-6">

            {/* Quick facts strip */}
            <div
              className="grid grid-cols-2 sm:grid-cols-4"
              style={{ ...brutalCard, overflow: 'hidden' }}
            >
              {[
                { label: 'Date', value: ev.start_date ? fmtShort(ev.start_date) : '—', sub: ev.start_date ? new Date(ev.start_date).getFullYear().toString() : '' },
                { label: 'Time', value: ev.start_date ? fmtTime(ev.start_date) : '—', sub: ev.end_date ? `until ${fmtTime(ev.end_date)}` : '' },
                { label: 'Format', value: ev.is_virtual ? 'Online' : 'In Person', sub: ev.is_virtual ? 'Join anywhere' : 'Venue event' },
                { label: 'Entry', value: isFree ? 'FREE' : ev.cost, sub: 'BPU Members' },
              ].map((item, i, arr) => (
                <div
                  key={item.label}
                  style={{
                    padding: '14px 16px',
                    borderRight: i < arr.length - 1 ? `2px solid ${DARK}` : undefined,
                    borderBottom: `2px solid ${DARK}`,
                    textAlign: 'center',
                  }}
                >
                  <div style={{ fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.1em', color: '#9ca3af', marginBottom: 4 }}>{item.label}</div>
                  <div style={{ fontSize: 15, fontWeight: 900, fontFamily: 'monospace', color: TERRA, lineHeight: 1.1 }}>{item.value}</div>
                  {item.sub && <div style={{ fontSize: 10, fontWeight: 600, color: '#6b7280', marginTop: 2 }}>{item.sub}</div>}
                </div>
              ))}
            </div>

            {/* About this event */}
            <section style={brutalCard}>
              <div style={{ padding: '16px 20px', borderBottom: `2px solid ${DARK}`, display: 'flex', alignItems: 'center', gap: 8 }}>
                <span style={{ width: 8, height: 8, borderRadius: 2, background: TERRA, flexShrink: 0 }} />
                <h2 style={{ fontSize: 11, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.1em', color: DARK }}>About This Event</h2>
              </div>
              <div style={{ padding: '20px 24px' }}>
                {ev.description ? (
                  <div
                    className="event-description prose max-w-none"
                    style={{ fontSize: 14, lineHeight: 1.75, color: '#374151', fontWeight: 500 }}
                    dangerouslySetInnerHTML={{ __html: ev.description }}
                  />
                ) : (
                  <p style={{ fontSize: 14, color: '#6b7280', fontStyle: 'italic' }}>
                    No additional details available for this event.
                  </p>
                )}
              </div>
            </section>

            {/* What to expect */}
            <section style={brutalCard}>
              <div style={{ padding: '16px 20px', borderBottom: `2px solid ${DARK}`, display: 'flex', alignItems: 'center', gap: 8 }}>
                <span style={{ width: 8, height: 8, borderRadius: 2, background: TERRA, flexShrink: 0 }} />
                <h2 style={{ fontSize: 11, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.1em', color: DARK }}>What to Expect</h2>
              </div>
              <div style={{ padding: '20px 24px' }}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  {[
                    { icon: '🤝', title: 'Networking', desc: 'Connect with verified Black professionals across UK industries.' },
                    { icon: '🎙️', title: 'Speakers & Panels', desc: 'Hear from leaders, executives and founders shaping their fields.' },
                    { icon: '📋', title: 'Career Resources', desc: 'Access job placement support and employer partnerships at the event.' },
                    { icon: '🌐', title: 'Community', desc: 'Be part of the UK\'s leading Black professional network in action.' },
                  ].map(item => (
                    <div key={item.title} style={{ display: 'flex', gap: 12, padding: '12px 14px', borderRadius: 10, background: BG, border: `1.5px solid #e5e7eb` }}>
                      <span style={{ fontSize: 20, flexShrink: 0, lineHeight: 1.2 }}>{item.icon}</span>
                      <div>
                        <div style={{ fontSize: 12, fontWeight: 800, color: DARK, marginBottom: 2 }}>{item.title}</div>
                        <div style={{ fontSize: 11, color: '#6b7280', lineHeight: 1.5 }}>{item.desc}</div>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
            </section>

            {/* Share */}
            <section style={{ ...brutalCard, padding: '16px 20px' }}>
              <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>
                <div>
                  <div style={{ fontSize: 11, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.08em', color: DARK }}>Share this event</div>
                  <div style={{ fontSize: 11, color: '#9ca3af', marginTop: 2 }}>Invite your network to join you</div>
                </div>
                <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
                  <button
                    onClick={handleCopy}
                    style={{ padding: '8px 16px', borderRadius: 10, background: copied ? DARK : PAPER, color: copied ? PAPER : DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`, fontSize: 11, fontWeight: 800, letterSpacing: '0.06em', textTransform: 'uppercase', cursor: 'pointer' }}
                  >
                    {copied ? '✓ Copied!' : 'Copy Link'}
                  </button>
                  <a
                    href={`https://twitter.com/intent/tweet?text=${encodeURIComponent(ev.title)}&url=${encodeURIComponent(shareUrl)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    style={{ padding: '8px 16px', borderRadius: 10, background: '#000', color: '#fff', border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`, fontSize: 11, fontWeight: 800, letterSpacing: '0.06em', textTransform: 'uppercase', textDecoration: 'none', display: 'inline-block' }}
                  >
                    Post on X
                  </a>
                  <a
                    href={`https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(shareUrl)}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    style={{ padding: '8px 16px', borderRadius: 10, background: '#0A66C2', color: '#fff', border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`, fontSize: 11, fontWeight: 800, letterSpacing: '0.06em', textTransform: 'uppercase', textDecoration: 'none', display: 'inline-block' }}
                  >
                    LinkedIn
                  </a>
                </div>
              </div>
            </section>

          </div>{/* end LEFT */}

          {/* ══ RIGHT (4 cols): sticky sidebar ══ */}
          <aside className="lg:col-span-4 flex flex-col gap-5" style={{ position: 'sticky', top: '5rem' }}>

            {/* CTA card */}
            <section style={{ ...brutalCard, overflow: 'hidden' }}>
              <div style={{ ...dotMatrix, padding: '20px 20px 14px' }}>
                <div style={{ fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.12em', color: TERRA, marginBottom: 4 }}>
                  BPU UK Event
                </div>
                <div style={{ fontSize: 18, fontWeight: 900, color: '#fff', lineHeight: 1.2, textTransform: 'uppercase', letterSpacing: '-0.01em' }}>
                  {ev.title.length > 60 ? ev.title.slice(0, 60) + '…' : ev.title}
                </div>
              </div>
              <div style={{ padding: '16px 20px' }}>
                {/* Date block */}
                {ev.start_date && (
                  <div style={{ display: 'flex', gap: 12, marginBottom: 14, padding: '12px 14px', borderRadius: 10, background: BG, border: `1.5px solid #e5e7eb` }}>
                    <div style={{ width: 44, height: 44, borderRadius: 10, background: TERRA, border: `2px solid ${DARK}`, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                      <div style={{ fontSize: 7, fontWeight: 800, fontFamily: 'monospace', color: 'rgba(255,255,255,0.8)', textTransform: 'uppercase' }}>{monthShort(ev.start_date)}</div>
                      <div style={{ fontSize: 18, fontWeight: 900, fontFamily: 'monospace', color: '#fff', lineHeight: 1 }}>{dayNum(ev.start_date)}</div>
                    </div>
                    <div>
                      <div style={{ fontSize: 12, fontWeight: 800, color: DARK }}>{fmtDay(ev.start_date)}</div>
                      <div style={{ fontSize: 11, color: '#6b7280', marginTop: 1 }}>
                        {fmtTime(ev.start_date)}{ev.end_date && fmtTime(ev.end_date) !== fmtTime(ev.start_date) ? ` – ${fmtTime(ev.end_date)}` : ''}
                      </div>
                    </div>
                  </div>
                )}

                {/* Venue */}
                {ev.venue && (
                  <div style={{ display: 'flex', gap: 10, marginBottom: 14, alignItems: 'flex-start' }}>
                    <div style={{ width: 28, height: 28, borderRadius: 8, background: NAVY, border: `2px solid ${DARK}`, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                      <svg width={12} height={12} fill="#fff" viewBox="0 0 20 20"><path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd"/></svg>
                    </div>
                    <div>
                      <div style={{ fontSize: 10, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: '#9ca3af' }}>{ev.is_virtual ? 'Platform' : 'Venue'}</div>
                      <div style={{ fontSize: 12, fontWeight: 700, color: DARK, marginTop: 1 }}>{ev.venue}</div>
                    </div>
                  </div>
                )}

                {/* Ticket tier */}
                <div style={{ marginBottom: 16, padding: '10px 14px', borderRadius: 10, background: isFree ? '#f0fdf4' : '#fff7ed', border: `1.5px solid ${isFree ? '#86efac' : '#fed7aa'}` }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                    <span style={{ fontSize: 11, fontWeight: 700, color: '#6b7280' }}>Ticket tier</span>
                    <span style={{ fontSize: 13, fontWeight: 900, color: isFree ? '#166534' : '#92400e' }}>
                      {isFree ? 'FREE · Verified Member' : ev.cost}
                    </span>
                  </div>
                </div>

                {/* CTA button */}
                {isPast ? (
                  <div style={{ padding: '12px 16px', borderRadius: 12, background: '#f3f4f6', border: `2px solid #e5e7eb`, textAlign: 'center', fontSize: 12, fontWeight: 700, color: '#9ca3af', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
                    Event Concluded
                  </div>
                ) : (
                  <button
                    onClick={handleRegister}
                    style={{
                      width: '100%', padding: '14px 16px', borderRadius: 12,
                      background: rsvpDone ? '#166534' : TERRA, color: '#fff',
                      border: `2px solid ${DARK}`, boxShadow: `3px 3px 0 ${DARK}`,
                      fontSize: 13, fontWeight: 900, letterSpacing: '0.08em',
                      textTransform: 'uppercase', cursor: 'pointer', transition: 'background 0.15s',
                    }}
                  >
                    {rsvpDone ? '✓ Opening Registration…' : 'Register for This Event →'}
                  </button>
                )}

                {!isPast && (
                  <p style={{ fontSize: 10, textAlign: 'center', color: '#9ca3af', marginTop: 8 }}>
                    Opens the official registration page
                  </p>
                )}
              </div>
            </section>

            {/* Key details summary card */}
            <section style={brutalCard}>
              <div style={{ padding: '12px 16px', borderBottom: `2px solid ${DARK}`, display: 'flex', alignItems: 'center', gap: 8 }}>
                <span style={{ width: 8, height: 8, borderRadius: 2, background: TERRA, flexShrink: 0 }} />
                <h3 style={{ fontSize: 10, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.1em', color: DARK }}>Event Details</h3>
              </div>
              <dl style={{ padding: '0 0 4px' }}>
                {[
                  ['Organiser', 'Black Professionals United'],
                  ['Format', ev.is_virtual ? 'Virtual / Online' : 'In-Person'],
                  ['Entry', isFree ? 'Free' : ev.cost],
                  ev.venue ? ['Location', ev.venue] : null,
                  ev.start_date ? ['Starts', fmtDay(ev.start_date)] : null,
                  ev.end_date ? ['Ends', fmtDay(ev.end_date)] : null,
                ].filter((x): x is string[] => x !== null).map(([label, val]) => (
                  <div key={label as string} style={{ display: 'flex', justifyContent: 'space-between', padding: '9px 16px', borderBottom: '1px solid #f3f4f6' }}>
                    <dt style={{ fontSize: 10, fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.07em', color: '#9ca3af' }}>{label}</dt>
                    <dd style={{ fontSize: 11, fontWeight: 700, color: DARK, textAlign: 'right', maxWidth: '55%' }}>{val}</dd>
                  </div>
                ))}
              </dl>
            </section>

            {/* BPU membership nudge */}
            <section style={{ ...brutalCard, overflow: 'hidden' }}>
              <div style={{ ...dotMatrix, padding: '14px 16px 10px' }}>
                <div style={{ fontSize: 9, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase', letterSpacing: '0.1em', color: TERRA }}>Member Benefit</div>
                <div style={{ fontSize: 13, fontWeight: 900, color: '#fff', marginTop: 2 }}>Free access to all BPU events</div>
              </div>
              <div style={{ padding: '12px 16px' }}>
                <p style={{ fontSize: 11, color: '#6b7280', lineHeight: 1.6, marginBottom: 10 }}>
                  BPU members get free or discounted entry to networking events, workshops and career fairs across the UK.
                </p>
                <a
                  href="/membership"
                  style={{ display: 'block', textAlign: 'center', padding: '9px 14px', borderRadius: 10, background: PAPER, color: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`, fontSize: 11, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.08em', textDecoration: 'none' }}
                >
                  Become a Member →
                </a>
              </div>
            </section>

          </aside>

        </div>

        {/* ═══════════════════════════════════════
            RELATED EVENTS
        ═══════════════════════════════════════ */}
        {relatedEvents.length > 0 && (
          <section style={{ marginTop: 48 }}>
            <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: 20 }}>
              <h2 style={{ fontSize: 11, fontWeight: 900, textTransform: 'uppercase', letterSpacing: '0.1em', color: DARK, display: 'flex', alignItems: 'center', gap: 8 }}>
                <span style={{ width: 8, height: 8, borderRadius: 2, background: TERRA, display: 'inline-block' }} />
                More BPU Events
              </h2>
              <a href="/events" style={{ fontSize: 11, fontWeight: 800, color: TERRA, textDecoration: 'none', textTransform: 'uppercase', letterSpacing: '0.07em' }}>
                View All →
              </a>
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
              {relatedEvents.map(rel => (
                <a
                  key={rel.id}
                  href={`/events/${rel.id}`}
                  style={{ ...brutalCard, display: 'flex', flexDirection: 'column', overflow: 'hidden', textDecoration: 'none', transition: 'transform 0.1s, box-shadow 0.1s' }}
                  onMouseEnter={e => { (e.currentTarget as HTMLElement).style.transform = 'translate(-2px,-2px)'; (e.currentTarget as HTMLElement).style.boxShadow = `6px 6px 0 ${DARK}`; }}
                  onMouseLeave={e => { (e.currentTarget as HTMLElement).style.transform = ''; (e.currentTarget as HTMLElement).style.boxShadow = `4px 4px 0 ${DARK}`; }}
                >
                  {/* Image / fallback */}
                  <div style={{ height: 120, background: rel.image ? undefined : `linear-gradient(135deg, ${DARK} 0%, ${NAVY} 60%, ${TERRA} 100%)`, position: 'relative', overflow: 'hidden' }}>
                    {rel.image && (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img src={rel.image} alt={rel.title} style={{ width: '100%', height: '100%', objectFit: 'cover', opacity: rel.past ? 0.6 : 1 }} />
                    )}
                    <div style={{ position: 'absolute', top: 8, left: 8, display: 'flex', gap: 5 }}>
                      <span style={{ padding: '2px 7px', borderRadius: 4, background: TERRA, color: '#fff', fontSize: 8, fontWeight: 800, fontFamily: 'monospace', textTransform: 'uppercase' }}>
                        {rel.is_virtual ? 'Online' : 'In Person'}
                      </span>
                    </div>
                  </div>
                  {/* Body */}
                  <div style={{ padding: '12px 14px', flex: 1, display: 'flex', flexDirection: 'column', gap: 6 }}>
                    <h3 style={{ fontSize: 13, fontWeight: 900, color: NAVY, lineHeight: 1.3, letterSpacing: '-0.01em', display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical', overflow: 'hidden' }}>
                      {rel.title}
                    </h3>
                    {rel.start_date && (
                      <div style={{ fontSize: 10, fontWeight: 700, fontFamily: 'monospace', color: '#9ca3af' }}>
                        {fmtDay(rel.start_date)}
                      </div>
                    )}
                    <div style={{ marginTop: 'auto', paddingTop: 8, borderTop: '1px solid #f3f4f6', fontSize: 10, fontWeight: 800, color: TERRA, textTransform: 'uppercase', letterSpacing: '0.07em' }}>
                      View Event →
                    </div>
                  </div>
                </a>
              ))}
            </div>
          </section>
        )}

      </div>

      {/* ── Sticky mobile register CTA ── */}
      {!isPast && (
        <div
          className="lg:hidden fixed bottom-0 left-0 right-0 z-30 p-4"
          style={{ background: PAPER, borderTop: `2px solid ${DARK}`, boxShadow: `0 -4px 0 ${DARK}` }}
        >
          <button
            onClick={handleRegister}
            style={{
              width: '100%', padding: '14px 16px', borderRadius: 12,
              background: rsvpDone ? '#166534' : TERRA, color: '#fff',
              border: `2px solid ${DARK}`, boxShadow: `3px 3px 0 ${DARK}`,
              fontSize: 13, fontWeight: 900, letterSpacing: '0.08em',
              textTransform: 'uppercase', cursor: 'pointer',
            }}
          >
            {rsvpDone ? '✓ Opening Registration…' : 'Register for This Event →'}
          </button>
        </div>
      )}

      {/* Description prose styles */}
      <style>{`
        .event-description h1, .event-description h2, .event-description h3 {
          font-weight: 900; color: #171717; margin: 1.2em 0 0.4em; line-height: 1.25;
        }
        .event-description h2 { font-size: 16px; }
        .event-description h3 { font-size: 14px; }
        .event-description p { margin: 0 0 0.9em; }
        .event-description ul, .event-description ol { padding-left: 1.4em; margin: 0 0 0.9em; }
        .event-description li { margin-bottom: 0.3em; }
        .event-description a { color: #D15435; font-weight: 700; }
        .event-description strong { color: #171717; }
      `}</style>
    </div>
  );
}
