'use client';

import { useState, useMemo, useEffect, useCallback } from 'react';
import { EventItem } from '@/lib/api';

/* ── Design tokens ────────────────────────────────────────── */
const NAV    = '#171717';
const NAVY   = '#1B3664';
const RED    = '#D15435';   // mockup terracotta brand
const BPU_RED = '#C8102E';  // BPU red (kept for accents)
const BG     = '#F7F7F5';

/* ── Date helpers ─────────────────────────────────────────── */
function fmtMonthYear(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }); } catch { return ''; }
}
function fmtDayNum(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit' }); } catch { return '—'; }
}
function fmtMonthShort(d: string) {
  try { return new Date(d).toLocaleDateString('en-GB', { month: 'short' }).toUpperCase(); } catch { return ''; }
}
function fmtDateTime(d: string, e?: string) {
  try {
    const start = new Date(d).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    const t1 = new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
    const t2 = e ? new Date(e).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }) : '';
    return `${start} · ${t1}${t2 && t2 !== t1 ? ` – ${t2}` : ''}`;
  } catch { return d; }
}

const dotMatrix: React.CSSProperties = {
  backgroundColor: NAV,
  backgroundImage: 'radial-gradient(rgba(255,255,255,0.14) 1px, transparent 1px)',
  backgroundSize: '10px 10px',
};

/* ── Poster artwork ───────────────────────────────────────── */
function EventPoster({ ev }: { ev: EventItem }) {
  if (ev.image) {
    return (
      <div style={{ width: '100%', maxWidth: 180, flexShrink: 0, borderRadius: 10, overflow: 'hidden', border: `2px solid ${NAV}`, minHeight: 130 }}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={ev.image} alt={ev.title} style={{ width: '100%', height: '100%', objectFit: 'cover', opacity: ev.past ? 0.65 : 1 }} />
      </div>
    );
  }
  const bg = ev.is_virtual
    ? { background: `linear-gradient(135deg, ${NAVY} 0%, ${NAV} 100%)` }
    : { background: `linear-gradient(135deg, ${NAV} 0%, ${NAVY} 60%, ${RED} 100%)` };
  return (
    <div style={{ width: '100%', maxWidth: 180, flexShrink: 0, borderRadius: 10, border: `2px solid ${NAV}`, padding: 14, display: 'flex', flexDirection: 'column', justifyContent: 'space-between', minHeight: 130, ...bg }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <span style={{ padding: '2px 7px', borderRadius: 4, background: 'rgba(255,255,255,0.15)', color: '#fff', fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase' }}>{ev.is_virtual ? 'Online' : 'In Person'}</span>
        <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: 'rgba(255,255,255,0.7)' }}>{ev.start_date ? fmtMonthShort(ev.start_date) : ''}</span>
      </div>
      <div>
        <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', lineHeight: 1.3, color: '#fff', marginBottom: 6 }}>
          {ev.title.length > 50 ? ev.title.slice(0, 50) + '…' : ev.title}
        </div>
      </div>
      <div style={{ paddingTop: 8, borderTop: '1px solid rgba(255,255,255,0.15)', fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: 'rgba(255,255,255,0.6)', textTransform: 'uppercase' }}>
        BPU UK {ev.past ? 'ARCHIVE' : 'EVENT'}
      </div>
    </div>
  );
}

/* ── Event card ───────────────────────────────────────────── */
function EventCard({ ev, onRegister, onShare }: { ev: EventItem; onRegister: (ev: EventItem) => void; onShare: (url: string) => void }) {
  const isFree = !ev.cost || ev.cost === 'Free';
  const dateText = ev.start_date ? fmtDateTime(ev.start_date, ev.end_date) : '';

  return (
    <article style={{
      background: '#fff',
      border: `2px solid ${NAV}`,
      borderRadius: 14,
      boxShadow: `4px 4px 0 ${NAV}`,
      padding: '16px 18px',
      display: 'flex',
      flexDirection: 'column',
      gap: 14,
      position: 'relative',
      transition: 'transform 0.12s',
    }}>
      {/* Timeline dot */}
      <span style={{ position: 'absolute', left: -22, top: 20, width: 10, height: 10, borderRadius: '50%', background: RED, border: `2px solid ${NAV}` }} />

      <div style={{ display: 'flex', gap: 14, flexWrap: 'wrap' }}>
        {/* Poster */}
        <EventPoster ev={ev} />

        {/* Details */}
        <div style={{ flex: '1 1 180px', display: 'flex', flexDirection: 'column', gap: 8, minWidth: 0 }}>
          {/* Badges row */}
          <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 6 }}>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 5 }}>
              <span style={{
                padding: '2px 8px', borderRadius: 5, border: `1px solid ${NAV}`,
                background: ev.is_virtual ? '#e0f2fe' : '#e0e7ff',
                color: ev.is_virtual ? '#0c4a6e' : '#3730a3',
                fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase',
              }}>
                {ev.is_virtual ? 'Online' : 'In Person'}
              </span>
              <span style={{ padding: '2px 8px', borderRadius: 5, border: '1px solid #86efac', background: '#dcfce7', color: '#166534', fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase' }}>
                {isFree ? 'Free' : ev.cost}
              </span>
              {ev.past && (
                <span style={{ padding: '2px 8px', borderRadius: 5, border: '1px solid #e5e7eb', background: '#f3f4f6', color: '#6b7280', fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase' }}>
                  Past Event
                </span>
              )}
            </div>
          </div>

          {/* Title */}
          <h3 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 15, color: NAVY, lineHeight: 1.3, letterSpacing: '-0.01em' }}>
            {ev.title}
          </h3>

          {/* Date & venue */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 4 }}>
            {dateText && (
              <div style={{ display: 'flex', alignItems: 'center', gap: 5, fontFamily: 'monospace', fontWeight: 700, fontSize: 10, color: NAV }}>
                <svg width={12} height={12} fill="none" stroke={RED} strokeWidth="2.2" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                {dateText}
              </div>
            )}
            {ev.venue && (
              <div style={{ display: 'flex', alignItems: 'flex-start', gap: 5, fontSize: 11, fontWeight: 500, color: '#6b7280' }}>
                <svg width={12} height={12} fill={RED} viewBox="0 0 20 20" style={{ flexShrink: 0, marginTop: 1 }}><path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd"/></svg>
                <span>{ev.venue}</span>
              </div>
            )}
          </div>

          {/* Description */}
          {ev.description && (
            <p style={{ fontSize: 12, fontWeight: 500, color: '#4b5563', lineHeight: 1.6, display: '-webkit-box', WebkitLineClamp: 3, WebkitBoxOrient: 'vertical', overflow: 'hidden' }}>
              {ev.description}
            </p>
          )}

          {/* Action row */}
          <div style={{ marginTop: 'auto', paddingTop: 10, borderTop: '1px solid #e5e7eb', display: 'flex', alignItems: 'center', justifyContent: 'space-between', flexWrap: 'wrap', gap: 8 }}>
            {ev.past ? (
              <a
                href={`/events/${ev.id}`}
                style={{ padding: '6px 12px', borderRadius: 8, background: '#f3f4f6', border: '1px solid #e5e7eb', fontFamily: 'monospace', fontWeight: 700, fontSize: 10, color: '#9ca3af', textTransform: 'uppercase', textDecoration: 'none' }}
              >
                View Archive →
              </a>
            ) : (
              <a
                href={`/events/${ev.id}`}
                style={{
                  padding: '7px 16px', borderRadius: 10,
                  background: RED, color: '#fff',
                  border: `2px solid ${NAV}`, boxShadow: `2px 2px 0 ${NAV}`,
                  fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10,
                  textTransform: 'uppercase', letterSpacing: '0.08em', textDecoration: 'none', display: 'inline-block',
                }}
              >
                View Event →
              </a>
            )}
            <button
              onClick={() => {
                const isExternal = !!ev.url && !ev.url.includes('blackprofessionals.uk');
                const detailUrl = isExternal
                  ? (ev.url || ev.register_url || `${window.location.origin}/events/${ev.id}`)
                  : `${window.location.origin}/events/${ev.id}`;
                if (navigator.clipboard) {
                  navigator.clipboard.writeText(detailUrl)
                    .then(() => onShare(detailUrl))
                    .catch(() => onShare(detailUrl));
                } else {
                  onShare(detailUrl);
                }
              }}
              style={{ padding: '6px 12px', borderRadius: 8, background: 'transparent', border: '1px solid transparent', fontWeight: 700, fontSize: 10, color: '#6b7280', cursor: 'pointer', fontFamily: 'Plus Jakarta Sans, sans-serif' }}
            >
              Share Event
            </button>
          </div>
        </div>
      </div>
    </article>
  );
}

/* ── Register modal ───────────────────────────────────────── */
function RegisterModal({ ev, onConfirm, onClose }: { ev: EventItem; onConfirm: (ev: EventItem) => void; onClose: () => void }) {
  const dateText = ev.start_date ? fmtDateTime(ev.start_date, ev.end_date) : '';
  return (
    <div style={{ position: 'fixed', inset: 0, zIndex: 50, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16, background: 'rgba(0,0,0,0.75)', backdropFilter: 'blur(2px)' }}>
      <div style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `6px 6px 0 ${NAV}`, maxWidth: 440, width: '100%', padding: 24, position: 'relative' }}>
        <button onClick={onClose} style={{ position: 'absolute', top: 14, right: 14, width: 32, height: 32, borderRadius: 8, border: `2px solid ${NAV}`, background: '#fff', cursor: 'pointer', fontWeight: 700, display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 14 }}>✕</button>
        <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: RED, marginBottom: 4 }}>Instant Member RSVP</div>
        <h3 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 16, textTransform: 'uppercase', color: NAV, lineHeight: 1.2, marginBottom: 4, paddingRight: 32 }}>{ev.title}</h3>
        <div style={{ fontFamily: 'monospace', fontWeight: 600, fontSize: 10, color: '#6b7280', marginBottom: 16 }}>{dateText}</div>

        <div style={{ padding: '12px 14px', borderRadius: 10, background: BG, border: `2px solid ${NAV}`, marginBottom: 16, display: 'flex', flexDirection: 'column', gap: 8, fontSize: 11 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between' }}>
            <span style={{ fontWeight: 700, color: '#6b7280' }}>Ticket Tier:</span>
            <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, color: '#166534' }}>Verified Member · FREE</span>
          </div>
          {ev.venue && (
            <div style={{ display: 'flex', justifyContent: 'space-between' }}>
              <span style={{ fontWeight: 700, color: '#6b7280' }}>Venue:</span>
              <span style={{ fontWeight: 700, color: NAV, textAlign: 'right', maxWidth: '65%' }}>{ev.venue}</span>
            </div>
          )}
        </div>

        <div style={{ display: 'flex', gap: 8 }}>
          <a
            href={ev.register_url || ev.url}
            target="_blank"
            rel="noopener noreferrer"
            onClick={() => onConfirm(ev)}
            style={{
              flex: 1, padding: '10px 0', borderRadius: 10,
              background: RED, color: '#fff',
              border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`,
              fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900,
              fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em',
              textDecoration: 'none', display: 'flex', alignItems: 'center', justifyContent: 'center',
            }}
          >
            Confirm &amp; Register →
          </a>
          <button onClick={onClose} style={{ padding: '10px 16px', borderRadius: 10, background: '#fff', color: NAV, border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}>Cancel</button>
        </div>
      </div>
    </div>
  );
}

/* ── Suggest event modal ──────────────────────────────────── */
function SuggestModal({ onClose, onSubmit }: { onClose: () => void; onSubmit: (title: string) => void }) {
  const [title, setTitle] = useState('');
  const [format, setFormat] = useState('In Person');
  const [location, setLocation] = useState('');
  return (
    <div style={{ position: 'fixed', inset: 0, zIndex: 50, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16, background: 'rgba(0,0,0,0.75)', backdropFilter: 'blur(2px)' }}>
      <div style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `6px 6px 0 ${NAV}`, maxWidth: 440, width: '100%', padding: 24, position: 'relative' }}>
        <button onClick={onClose} style={{ position: 'absolute', top: 14, right: 14, width: 32, height: 32, borderRadius: 8, border: `2px solid ${NAV}`, background: '#fff', cursor: 'pointer', fontWeight: 700, display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 14 }}>✕</button>
        <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: RED, marginBottom: 4 }}>Community Curation</div>
        <h3 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 16, textTransform: 'uppercase', color: NAV, marginBottom: 16 }}>Suggest a BPU UK Event</h3>
        <form onSubmit={e => { e.preventDefault(); if (title.trim()) { onSubmit(title.trim()); } }} style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Event Title</label>
            <input required value={title} onChange={e => setTitle(e.target.value)} placeholder="e.g. Black Tech Founders Mixer London" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none' }} />
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10 }}>
            <div>
              <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Format</label>
              <select value={format} onChange={e => setFormat(e.target.value)} style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, background: '#fff', outline: 'none' }}>
                <option>In Person</option>
                <option>Online</option>
              </select>
            </div>
            <div>
              <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>City / Venue</label>
              <input required value={location} onChange={e => setLocation(e.target.value)} placeholder="e.g. London / Manchester" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none' }} />
            </div>
          </div>
          <button type="submit" style={{ padding: '10px 0', borderRadius: 10, background: NAV, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer' }}>
            Send Proposal to BPU Team
          </button>
        </form>
      </div>
    </div>
  );
}

/* ── Toast ────────────────────────────────────────────────── */
function Toast({ msg, onClose }: { msg: string; onClose: () => void }) {
  useEffect(() => { const t = setTimeout(onClose, 3000); return () => clearTimeout(t); }, [onClose]);
  return (
    <div style={{ position: 'fixed', bottom: 20, right: 20, zIndex: 60, display: 'flex', alignItems: 'center', gap: 10, padding: '12px 16px', borderRadius: 12, background: NAV, color: '#fff', border: `2px solid ${RED}`, boxShadow: `4px 4px 0 ${NAV}`, fontSize: 11, fontWeight: 700 }}>
      <span style={{ width: 8, height: 8, borderRadius: '50%', background: RED, flexShrink: 0 }} />
      {msg}
    </div>
  );
}

/* ── Main EventBoard component ───────────────────────────── */
interface Props { events: EventItem[]; }

export default function EventBoard({ events }: Props) {
  const [timeTab, setTimeTab]       = useState<'upcoming' | 'past'>('upcoming');
  const [search, setSearch]         = useState('');
  const [format, setFormat]         = useState<'all' | 'Online' | 'In Person'>('all');
  const [freeOnly, setFreeOnly]     = useState(false);
  const [pastEvents, setPastEvents] = useState<EventItem[]>([]);
  const [loadingPast, setLoadingPast] = useState(false);
  const [registerModal, setRegisterModal] = useState<EventItem | null>(null);
  const [suggestModal, setSuggestModal]   = useState(false);
  const [rsvps, setRsvps]           = useState<EventItem[]>([]);
  const [toast, setToast]           = useState<string | null>(null);

  useEffect(() => {
    if (timeTab !== 'past' || pastEvents.length > 0) return;
    setLoadingPast(true);
    fetch('/api/events?type=past&per_page=50')
      .then(r => r.ok ? r.json() : { events: [] })
      .then(data => setPastEvents((data.events || []).map((e: EventItem) => ({ ...e, past: true }))))
      .catch(() => {})
      .finally(() => setLoadingPast(false));
  }, [timeTab, pastEvents.length]);

  const activeEvents = timeTab === 'past' ? pastEvents : events;
  const upcomingCount = events.length;
  const freeCount = events.filter(e => !e.cost || e.cost === 'Free').length;
  const freePercent = upcomingCount > 0 ? Math.round((freeCount / upcomingCount) * 100) : 0;

  const filtered = useMemo(() => {
    return activeEvents.filter(ev => {
      if (format === 'Online' && !ev.is_virtual) return false;
      if (format === 'In Person' && ev.is_virtual) return false;
      if (freeOnly) {
        const isFreeEvent = ev.cost === 'Free' || (!ev.cost && !ev.url?.includes('bigcareerconference'));
        if (!isFreeEvent) return false;
      }
      if (search) {
        const hay = `${ev.title} ${ev.venue} ${ev.description}`.toLowerCase();
        if (!hay.includes(search.toLowerCase())) return false;
      }
      return true;
    });
  }, [activeEvents, search, format, freeOnly]);

  const grouped = useMemo(() => {
    const map = new Map<string, EventItem[]>();
    for (const ev of filtered) {
      const key = ev.start_date ? fmtMonthYear(ev.start_date) : 'TBC';
      if (!map.has(key)) map.set(key, []);
      map.get(key)!.push(ev);
    }
    return Array.from(map.entries());
  }, [filtered]);

  const handleRegister = useCallback((ev: EventItem) => {
    setRegisterModal(ev);
  }, []);

  const handleShare = useCallback((_url: string) => {
    setToast('Event link copied to clipboard!');
  }, []);

  const handleConfirmRsvp = useCallback((ev: EventItem) => {
    setRsvps(prev => prev.find(r => r.id === ev.id) ? prev : [...prev, ev]);
    setRegisterModal(null);
    setToast(`RSVP confirmed for "${ev.title.slice(0, 40)}…"`);
  }, []);

  /* Next 2 upcoming events for sidebar */
  const nextEvents = events.slice(0, 2);

  return (
    <div style={{ fontFamily: '"DM Sans", sans-serif', color: NAV }}>

      {/* ═══════════════════════════════════════
          HERO BANNER
      ═══════════════════════════════════════ */}
      <section style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `4px 4px 0 ${NAV}`, overflow: 'hidden', marginBottom: 20 }}>
        <div style={{ ...dotMatrix, padding: '22px 22px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 20 }}>

          {/* Left: title */}
          <div style={{ maxWidth: 560 }}>
            <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 8, marginBottom: 10 }}>
              <span style={{ padding: '4px 10px', borderRadius: 6, background: RED, color: '#fff', border: `1px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em' }}>
                BPU UK Community Calendar
              </span>
              {upcomingCount > 0 && (
                <span style={{ display: 'inline-flex', alignItems: 'center', gap: 5, padding: '4px 10px', borderRadius: 999, background: 'rgba(255,255,255,0.1)', fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: 'rgba(255,255,255,0.8)' }}>
                  <span style={{ width: 7, height: 7, borderRadius: '50%', background: '#4ade80', animation: 'pulse 2s infinite' }} />
                  {upcomingCount} Upcoming Event{upcomingCount !== 1 ? 's' : ''} Curated
                </span>
              )}
            </div>
            <h1 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 28, textTransform: 'uppercase', letterSpacing: '-0.01em', lineHeight: 1, color: '#fff', marginBottom: 8 }}>
              Events &amp; Gatherings
            </h1>
            <p style={{ fontSize: 12, color: 'rgba(255,255,255,0.65)', lineHeight: 1.6, maxWidth: 480 }}>
              Networking events, workshops, panel discussions, and community meetups, all curated for Black professionals across the UK.
            </p>
          </div>

          {/* Right: stat strip + CTA */}
          <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 10, flexShrink: 0 }}>
            {/* 3-col stat */}
            <div style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', border: `2px solid rgba(255,255,255,0.2)`, borderRadius: 12, background: '#fff', overflow: 'hidden', textAlign: 'center' }}>
              {[
                { label: 'Upcoming', value: String(upcomingCount), color: RED },
                { label: 'Free Entry', value: `${freePercent}%`, color: '#166534' },
                { label: 'My RSVPs', value: String(rsvps.length), color: NAVY },
              ].map((s, i) => (
                <div key={s.label} style={{ padding: '8px 14px', borderLeft: i > 0 ? `2px solid ${NAV}` : 'none' }}>
                  <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', letterSpacing: '0.08em', color: '#9ca3af', marginBottom: 2 }}>{s.label}</div>
                  <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 16, color: s.color }}>{s.value}</div>
                </div>
              ))}
            </div>
            <button
              onClick={() => setSuggestModal(true)}
              style={{ padding: '10px 16px', borderRadius: 10, background: RED, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `2px 2px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
            >
              + Suggest Event
            </button>
          </div>
        </div>
      </section>


      {/* ═══════════════════════════════════════
          FILTER TOOLBAR
      ═══════════════════════════════════════ */}
      <section style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `4px 4px 0 ${NAV}`, padding: '14px 16px', marginBottom: 20 }}>
        <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 12 }}>

          {/* Upcoming / Past toggle */}
          <div style={{ display: 'inline-flex', padding: 4, borderRadius: 12, background: BG, border: `2px solid ${NAV}`, flexShrink: 0 }}>
            {(['upcoming', 'past'] as const).map(tab => (
              <button
                key={tab}
                onClick={() => setTimeTab(tab)}
                style={{
                  padding: '6px 16px', borderRadius: 8,
                  fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10,
                  textTransform: 'uppercase', letterSpacing: '0.08em',
                  cursor: 'pointer', whiteSpace: 'nowrap',
                  background: timeTab === tab ? RED : 'transparent',
                  color: timeTab === tab ? '#fff' : '#6b7280',
                  border: timeTab === tab ? `1px solid ${NAV}` : '1px solid transparent',
                  boxShadow: timeTab === tab ? `2px 2px 0 ${NAV}` : 'none',
                  transition: 'all 0.12s',
                }}
              >
                {tab === 'upcoming' ? `Upcoming (${upcomingCount})` : 'Past Events'}
              </button>
            ))}
          </div>

          {/* Search */}
          <div style={{ flex: '1 1 200px', position: 'relative' }}>
            <svg style={{ position: 'absolute', left: 12, top: '50%', transform: 'translateY(-50%)', color: '#9ca3af', pointerEvents: 'none' }} width={14} height={14} fill="none" stroke="currentColor" strokeWidth="2.4" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
              type="text"
              value={search}
              onChange={e => setSearch(e.target.value)}
              placeholder="Search by title, city, or topic…"
              style={{ width: '100%', paddingLeft: 36, paddingRight: 12, paddingTop: 8, paddingBottom: 8, fontSize: 12, fontWeight: 500, background: BG, border: `2px solid ${NAV}`, borderRadius: 10, outline: 'none', transition: 'background 0.12s, border-color 0.12s' }}
            />
          </div>

          {/* Right: format pills + free only */}
          <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 8, flexShrink: 0 }}>
            <div style={{ display: 'inline-flex', border: `2px solid ${NAV}`, borderRadius: 10, overflow: 'hidden' }}>
              {(['all', 'Online', 'In Person'] as const).map((f, i) => (
                <button
                  key={f}
                  onClick={() => setFormat(f)}
                  style={{
                    padding: '7px 12px',
                    fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9,
                    textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer',
                    background: format === f ? NAV : '#fff',
                    color: format === f ? '#fff' : NAV,
                    borderRight: i < 2 ? `2px solid ${NAV}` : 'none',
                    transition: 'all 0.12s',
                  }}
                >
                  {f === 'all' ? 'All' : f}
                </button>
              ))}
            </div>
            <label style={{ display: 'inline-flex', alignItems: 'center', gap: 7, padding: '7px 12px', borderRadius: 10, border: `2px solid ${NAV}`, background: freeOnly ? '#dcfce7' : BG, cursor: 'pointer', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.08em', userSelect: 'none', transition: 'background 0.12s' }}>
              <input type="checkbox" checked={freeOnly} onChange={e => setFreeOnly(e.target.checked)} style={{ width: 13, height: 13, accentColor: RED, cursor: 'pointer' }} />
              Free only
            </label>
          </div>
        </div>
      </section>


      {/* ═══════════════════════════════════════
          12-COL BENTO GRID
      ═══════════════════════════════════════ */}
      <div style={{ display: 'grid', gridTemplateColumns: '1fr', gap: 20 }} className="ev-grid">

        {/* LEFT: events stream */}
        <div className="ev-main">
          {loadingPast ? (
            <div style={{ padding: 40, textAlign: 'center', background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14 }}>
              <p style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 10, textTransform: 'uppercase', color: '#9ca3af' }}>Loading past events…</p>
            </div>
          ) : filtered.length === 0 ? (
            <div style={{ padding: '40px 20px', textAlign: 'center', background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `4px 4px 0 ${NAV}` }}>
              <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.1em', color: RED, marginBottom: 8 }}>No Matching Events</div>
              <p style={{ fontSize: 13, fontWeight: 500, color: '#6b7280', marginBottom: 16 }}>No events match your current search or filter criteria.</p>
              <button
                onClick={() => { setSearch(''); setFormat('all'); setFreeOnly(false); }}
                style={{ padding: '8px 20px', borderRadius: 10, background: NAV, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}
              >
                Reset All Filters
              </button>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 28 }}>
              {grouped.map(([month, evs]) => (
                <div key={month}>
                  {/* Month header */}
                  <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginBottom: 14 }}>
                    <span style={{ padding: '4px 14px', borderRadius: 999, background: RED, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `2px 2px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', flexShrink: 0 }}>
                      {month}
                    </span>
                    <div style={{ flex: 1, height: 2, background: 'rgba(23,23,23,0.15)' }} />
                  </div>

                  {/* Timeline */}
                  <div style={{ paddingLeft: 16, borderLeft: `2px solid rgba(23,23,23,0.2)`, marginLeft: 10, display: 'flex', flexDirection: 'column', gap: 16 }}>
                    {evs.map(ev => (
                      <EventCard key={ev.id} ev={ev} onRegister={handleRegister} onShare={handleShare} />
                    ))}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>


        {/* RIGHT: sticky sidebar */}
        <aside style={{ display: 'flex', flexDirection: 'column', gap: 20 }} className="ev-sidebar">

          {/* Card 1: My Registered Events (dark) */}
          <section style={{ borderRadius: 16, background: NAV, border: `2px solid ${NAV}`, boxShadow: `4px 4px 0 ${NAV}`, padding: '18px 18px', color: '#fff' }}>
            <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 14 }}>
              <div>
                <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: RED, marginBottom: 2 }}>BPU Member Pass</div>
                <h2 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 13, textTransform: 'uppercase' }}>My Registered Events</h2>
              </div>
              <span style={{ padding: '2px 8px', borderRadius: 5, background: RED, color: '#fff', fontFamily: 'monospace', fontWeight: 800, fontSize: 11, border: `1px solid ${NAV}` }}>{rsvps.length}</span>
            </div>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
              {rsvps.length === 0 ? (
                <div style={{ padding: '12px 14px', borderRadius: 10, background: 'rgba(255,255,255,0.05)', border: '1px solid rgba(255,255,255,0.15)', fontSize: 11, fontWeight: 500, color: 'rgba(255,255,255,0.65)', lineHeight: 1.6 }}>
                  You haven&apos;t registered for any upcoming events yet. Browse events below and click <span style={{ color: '#fff', fontWeight: 700 }}>View Event →</span> to see full details and register.
                </div>
              ) : rsvps.map(r => (
                <div key={r.id} style={{ padding: '10px 12px', borderRadius: 10, background: '#fff', color: NAV, border: `2px solid ${NAV}` }}>
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontFamily: 'monospace', fontWeight: 800, fontSize: 9, textTransform: 'uppercase', color: RED, marginBottom: 4 }}>
                    <span>PASS #{r.start_date ? fmtDayNum(r.start_date) : '—'}01</span>
                    <span style={{ padding: '1px 6px', borderRadius: 4, background: '#dcfce7', color: '#166534' }}>CONFIRMED</span>
                  </div>
                  <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, lineHeight: 1.3 }}>{r.title}</div>
                  <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: '#6b7280', marginTop: 3 }}>{r.start_date ? fmtDateTime(r.start_date, r.end_date) : ''}</div>
                </div>
              ))}
            </div>
          </section>

          {/* Card 2: Key Dates at-a-glance */}
          {nextEvents.length > 0 && (
            <section style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `4px 4px 0 ${NAV}`, padding: '16px 18px' }}>
              <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingBottom: 12, borderBottom: `2px solid ${NAV}`, marginBottom: 14 }}>
                <h2 style={{ display: 'flex', alignItems: 'center', gap: 7, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.1em' }}>
                  <span style={{ width: 8, height: 8, borderRadius: 2, background: RED, flexShrink: 0 }} />
                  Upcoming Key Dates
                </h2>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', color: '#9ca3af' }}>UK</span>
              </div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {nextEvents.map((ev, i) => (
                  <div key={ev.id} style={{ display: 'flex', alignItems: 'flex-start', gap: 10, padding: '10px 12px', borderRadius: 10, background: BG, border: '1px solid #e5e7eb' }}>
                    <div style={{ width: 42, flexShrink: 0, borderRadius: 8, background: i === 0 ? RED : NAVY, color: '#fff', border: `1px solid ${NAV}`, textAlign: 'center', padding: '5px 0' }}>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 8, textTransform: 'uppercase' }}>{ev.start_date ? fmtMonthShort(ev.start_date) : ''}</div>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 16, lineHeight: 1 }}>{ev.start_date ? fmtDayNum(ev.start_date) : '—'}</div>
                    </div>
                    <div style={{ minWidth: 0 }}>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, color: NAV, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{ev.title}</div>
                      <div style={{ fontSize: 10, fontWeight: 500, color: '#6b7280', marginTop: 2 }}>{ev.venue ? ev.venue.split(',')[0] : ''}</div>
                    </div>
                  </div>
                ))}
              </div>
            </section>
          )}

          {/* Card 3: Partner CTA */}
          <section style={{ background: '#fff', border: `2px solid ${NAV}`, borderRadius: 14, boxShadow: `4px 4px 0 ${NAV}`, padding: '16px 18px' }}>
            <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: RED, marginBottom: 4 }}>Host With Us</div>
            <h3 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 13, textTransform: 'uppercase', letterSpacing: '-0.01em', marginBottom: 8 }}>
              Partner on a Community Workshop or Panel
            </h3>
            <p style={{ fontSize: 11, fontWeight: 500, color: '#6b7280', lineHeight: 1.6, marginBottom: 14 }}>
              Collaborate with Black Professionals UK to host talent mixers, recruitment showcases, or industry masterclasses across the UK.
            </p>
            <button
              onClick={() => setSuggestModal(true)}
              style={{ width: '100%', padding: '10px 0', borderRadius: 10, background: '#fff', color: NAV, border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', transition: 'background 0.12s' }}
            >
              Submit Event Proposal →
            </button>
          </section>

        </aside>
      </div>


      {/* Responsive grid */}
      <style>{`
        @media (min-width: 1024px) {
          .ev-grid {
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) !important;
            align-items: start !important;
          }
          .ev-sidebar {
            position: sticky !important;
            top: 80px !important;
          }
        }
        @keyframes pulse {
          0%, 100% { opacity: 1; }
          50% { opacity: 0.4; }
        }
      `}</style>

      {/* Modals */}
      {registerModal && (
        <RegisterModal
          ev={registerModal}
          onConfirm={handleConfirmRsvp}
          onClose={() => setRegisterModal(null)}
        />
      )}
      {suggestModal && (
        <SuggestModal
          onClose={() => setSuggestModal(false)}
          onSubmit={title => { setSuggestModal(false); setToast(`Proposal "${title}" sent to BPU UK Events team!`); }}
        />
      )}
      {toast && <Toast msg={toast} onClose={() => setToast(null)} />}
    </div>
  );
}
