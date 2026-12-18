'use client';

import { useState, useEffect, useCallback } from 'react';

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

interface BpuEvent {
    id: number;
    title: string;
    start_date: string;
    end_date: string;
    venue: string;
    cost: string;
    is_virtual: boolean;
    register_url: string;
    url: string;
    image: string;
    description: string;
    past?: boolean;
}

const SEGMENTS = [
    { key: 'all',      label: 'All Members (Free + Pro)' },
    { key: 'free',     label: 'Free Members' },
    { key: 'pro',      label: 'Pro Members' },
    { key: 'everyone', label: 'Everyone (incl. Mentors & Employers)' },
];

function fmtDate(d: string) {
    try {
        return new Date(d).toLocaleDateString('en-GB', {
            weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
        });
    } catch { return d; }
}
function fmtTime(d: string) {
    try {
        return new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
    } catch { return ''; }
}

function buildEmailBody(ev: BpuEvent): string {
    const isFree  = !ev.cost || ev.cost === 'Free';
    const dateStr = ev.start_date ? fmtDate(ev.start_date) : '';
    const timeStr = ev.start_date ? fmtTime(ev.start_date) : '';
    const endTime = ev.end_date   ? fmtTime(ev.end_date)   : '';
    const timeRange = timeStr ? (endTime ? `${timeStr} – ${endTime}` : timeStr) : '';
    const venue = ev.is_virtual ? 'Online (Virtual)' : (ev.venue || '');
    const link  = ev.register_url || ev.url || `https://blackprofessionals.uk/events/${ev.id}`;
    const cost  = isFree ? 'Free Entry' : ev.cost;

    return `<p>Hi {{first_name}},</p>

<p>We have an exciting event coming up and wanted to make sure you heard about it first.</p>

<h2 style="color:#1B3664;">${ev.title}</h2>

<table style="border-collapse:collapse;margin:16px 0;">
  ${dateStr  ? `<tr><td style="padding:4px 12px 4px 0;font-weight:600;color:#555;">📅 Date</td><td style="padding:4px 0;">${dateStr}</td></tr>` : ''}
  ${timeRange ? `<tr><td style="padding:4px 12px 4px 0;font-weight:600;color:#555;">🕐 Time</td><td style="padding:4px 0;">${timeRange}</td></tr>` : ''}
  ${venue    ? `<tr><td style="padding:4px 12px 4px 0;font-weight:600;color:#555;">${ev.is_virtual ? '💻' : '📍'} Location</td><td style="padding:4px 0;">${venue}</td></tr>` : ''}
  <tr><td style="padding:4px 12px 4px 0;font-weight:600;color:#555;">🎟️ Cost</td><td style="padding:4px 0;">${cost}</td></tr>
</table>

${ev.description ? `<p>${ev.description.replace(/<[^>]*>/g, '').slice(0, 400)}…</p>` : ''}

<p style="text-align:center;margin:28px 0;">
  <a href="${link}" style="background:#D15435;color:#fff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:16px;display:inline-block;">
    Register Now →
  </a>
</p>

<p>We hope to see you there!</p>
<p><strong>The BPU Team</strong></p>`;
}

export default function EventEmailPanel() {
    const [events, setEvents]   = useState<BpuEvent[]>([]);
    const [loading, setLoading] = useState(true);
    const [selected, setSelected] = useState<BpuEvent | null>(null);

    // Compose state
    const [subject,  setSubject]  = useState('');
    const [body,     setBody]     = useState('');
    const [audience, setAudience] = useState('all');
    const [saving,   setSaving]   = useState(false);
    const [result,   setResult]   = useState<{ ok: boolean; msg: string } | null>(null);

    const fetchEvents = useCallback(async () => {
        setLoading(true);
        try {
            const res = await fetch(`${WP_URL}/wp-json/bpu/v1/events?per_page=20`);
            const data = await res.json();
            setEvents(Array.isArray(data) ? data.filter((e: BpuEvent) => !e.past) : []);
        } catch { /* silent */ }
        finally { setLoading(false); }
    }, []);

    useEffect(() => { fetchEvents(); }, [fetchEvents]);

    function selectEvent(ev: BpuEvent) {
        setSelected(ev);
        setSubject(`You're Invited: ${ev.title}`);
        setBody(buildEmailBody(ev));
        setAudience('all');
        setResult(null);
    }

    async function saveDraft() {
        if (!subject.trim() || !body.trim()) return;
        setSaving(true);
        setResult(null);
        try {
            const res = await fetch('/api/paired/admin/newsletter/campaigns', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ subject, body, audience }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || data.message || 'Failed to save.');
            setResult({ ok: true, msg: `Draft saved (ID #${data.campaign?.id}). Go to Campaigns tab to review and send.` });
        } catch (e) {
            setResult({ ok: false, msg: e instanceof Error ? e.message : 'Failed to save draft.' });
        } finally {
            setSaving(false);
        }
    }

    if (loading) {
        return <p className="text-sm text-text-3 p-4">Loading events…</p>;
    }

    return (
        <div className="space-y-5">
            <p className="text-sm text-text-3">
                Select an upcoming event to generate a pre-filled email campaign. You can edit the subject and body before saving as a draft, then send it from the <strong>Campaigns</strong> tab.
            </p>

            {events.length === 0 && (
                <div className="card card-p text-center text-sm text-text-3">No upcoming events found.</div>
            )}

            {/* Event list */}
            <div className="space-y-2">
                {events.map(ev => {
                    const isActive = selected?.id === ev.id;
                    return (
                        <div
                            key={ev.id}
                            className="card card-p flex items-center justify-between gap-4 cursor-pointer"
                            style={{ border: isActive ? '2px solid var(--purple)' : undefined, background: isActive ? 'var(--purple-bg)' : undefined }}
                            onClick={() => selectEvent(ev)}
                        >
                            <div className="flex-1 min-w-0">
                                <p className="font-semibold text-sm truncate">{ev.title}</p>
                                <p className="text-xs text-text-3">
                                    {ev.start_date ? fmtDate(ev.start_date) : 'Date TBC'}
                                    {' · '}
                                    {ev.is_virtual ? 'Online' : (ev.venue || 'In Person')}
                                    {' · '}
                                    {!ev.cost || ev.cost === 'Free' ? 'Free' : ev.cost}
                                </p>
                            </div>
                            <button
                                className="btn btn-sm btn-outline flex-shrink-0"
                                style={isActive ? { background: 'var(--purple)', color: '#fff', borderColor: 'var(--purple)' } : {}}
                                onClick={e => { e.stopPropagation(); selectEvent(ev); }}
                            >
                                {isActive ? 'Selected ✓' : 'Create Email'}
                            </button>
                        </div>
                    );
                })}
            </div>

            {/* Compose area */}
            {selected && (
                <div className="card card-p space-y-4" style={{ borderTop: '3px solid var(--purple)' }}>
                    <h3 className="font-bold text-sm">Compose Email — {selected.title}</h3>

                    <div>
                        <label className="field-label mb-1 block">Subject</label>
                        <input
                            className="field-input"
                            value={subject}
                            onChange={e => setSubject(e.target.value)}
                        />
                    </div>

                    <div>
                        <label className="field-label mb-1 block">Audience</label>
                        <select
                            className="field-input"
                            value={audience}
                            onChange={e => setAudience(e.target.value)}
                        >
                            {SEGMENTS.map(s => (
                                <option key={s.key} value={s.key}>{s.label}</option>
                            ))}
                        </select>
                    </div>

                    <div>
                        <label className="field-label mb-1 block">Body (HTML)</label>
                        <textarea
                            className="field-input font-mono text-xs"
                            rows={18}
                            value={body}
                            onChange={e => setBody(e.target.value)}
                            style={{ resize: 'vertical' }}
                        />
                        <p className="text-xs text-text-3 mt-1">
                            Use <code>{'{{first_name}}'}</code> for personalisation. HTML is supported.
                        </p>
                    </div>

                    {result && (
                        <div className={`badge ${result.ok ? 'badge-green' : 'badge-red'} text-sm p-3`}>
                            {result.msg}
                        </div>
                    )}

                    <div className="flex gap-2 flex-wrap">
                        <button
                            className="btn btn-primary btn-sm"
                            onClick={saveDraft}
                            disabled={saving || !subject.trim() || !body.trim()}
                        >
                            {saving ? 'Saving…' : 'Save as Draft'}
                        </button>
                        <button
                            className="btn btn-outline btn-sm"
                            onClick={() => { setSelected(null); setResult(null); }}
                        >
                            Cancel
                        </button>
                    </div>
                </div>
            )}
        </div>
    );
}
