'use client';

import React, { useState, useEffect } from 'react';
import QRCode from '@/components/QRCode';
import Link from 'next/link';
import { PublicMemberProfile, PublicTestimonial } from './types';
import { BPUUser } from '@/lib/auth';

/* ── Design tokens ────────────────────────────────────────── */
const NAV    = '#171717';
const NAVY   = '#1B3664';
const RED    = '#C8102E';
const OCHRE  = '#C5491F';
const SLATE  = '#111317';
const PAPER  = '#ffffff';

/* ── Helpers ──────────────────────────────────────────────── */
function deriveStatus(m: PublicMemberProfile): string {
  if (m.roles?.includes('bpu_mentor') || m.roles?.includes('mentor')) return 'ALUMNI MENTOR';
  if (m.is_pro) return 'PRO MEMBER';
  return 'VERIFIED MEMBER';
}

function passportNo(id: number) {
  return `BPU-${String(id).slice(-4).padStart(4, '0')}`;
}

function avatarUrl(member: PublicMemberProfile | null, username: string) {
  return member?.photo_url || `https://www.gravatar.com/avatar/${username}?s=400&d=mp`;
}

/* ── Reusable card wrapper ────────────────────────────────── */
function Card({ children, className = '', style = {} }: { children: React.ReactNode; className?: string; style?: React.CSSProperties }) {
  return (
    <div
      className={className}
      style={{
        background: PAPER,
        border: `2px solid ${NAV}`,
        borderRadius: 14,
        boxShadow: `4px 4px 0 0 ${NAV}`,
        ...style,
      }}
    >
      {children}
    </div>
  );
}

/* ── Section heading ──────────────────────────────────────── */
function SectionHead({ children, right }: { children: React.ReactNode; right?: React.ReactNode }) {
  return (
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', paddingBottom: 12, borderBottom: `2px solid ${NAV}`, marginBottom: 16 }}>
      <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#555' }}>
        {children}
      </span>
      {right}
    </div>
  );
}

/* ── Brutal pill ──────────────────────────────────────────── */
function BrutalPill({ children, style = {} }: { children: React.ReactNode; style?: React.CSSProperties }) {
  return (
    <span style={{
      background: PAPER, border: `1.5px solid ${NAV}`, borderRadius: 6,
      boxShadow: `2px 2px 0 0 ${NAV}`,
      padding: '4px 10px',
      fontFamily: 'monospace', fontWeight: 700, fontSize: 11,
      display: 'inline-flex', alignItems: 'center', gap: 5,
      whiteSpace: 'nowrap',
      ...style,
    }}>
      {children}
    </span>
  );
}

/* ── Skill bar ────────────────────────────────────────────── */
function SkillBar({ name, votes, maxVotes, endorsed, onEndorse }: {
  name: string; votes: number; maxVotes: number; endorsed?: boolean; onEndorse?: () => void;
}) {
  const pct = maxVotes > 0 ? Math.round((votes / maxVotes) * 100) : 0;
  return (
    <div style={{ marginBottom: 10 }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 4 }}>
        <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', flex: 1 }}>{name}</span>
        <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 10, color: OCHRE, marginRight: onEndorse ? 6 : 0 }}>{votes}v</span>
        {onEndorse && (
          <button
            onClick={onEndorse}
            style={{
              border: `1.5px solid ${endorsed ? OCHRE : NAV}`,
              color: endorsed ? '#fff' : NAV,
              background: endorsed ? OCHRE : 'transparent',
              borderRadius: 5, padding: '2px 8px',
              fontFamily: 'monospace', fontWeight: 700, fontSize: 9,
              textTransform: 'uppercase', cursor: 'pointer',
              flexShrink: 0,
            }}
          >
            {endorsed ? '✓ Endorsed' : '+ Endorse'}
          </button>
        )}
      </div>
      <div style={{ width: '100%', height: 8, borderRadius: 99, overflow: 'hidden', background: '#f0f0f0', border: `1.5px solid ${NAV}` }}>
        <div style={{ height: '100%', borderRadius: 99, width: `${pct}%`, background: SLATE, transition: 'width 0.5s' }} />
      </div>
    </div>
  );
}

/* ── Modal ────────────────────────────────────────────────── */
function Modal({ id, open, onClose, children }: {
  id: string; open: boolean; onClose: () => void; children: React.ReactNode;
}) {
  if (!open) return null;
  return (
    <div style={{ position: 'fixed', inset: 0, zIndex: 50, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: 16 }}>
      <div style={{ position: 'absolute', inset: 0, background: 'rgba(17,19,23,0.85)', backdropFilter: 'blur(4px)' }} onClick={onClose} />
      <div id={id} style={{ position: 'relative', zIndex: 10, background: PAPER, borderRadius: 16, maxWidth: 520, width: '100%', overflow: 'hidden', border: `3px solid ${NAV}`, boxShadow: `10px 10px 0 ${NAV}` }}>
        {children}
      </div>
    </div>
  );
}

function ModalHeader({ title, onClose }: { title: string; onClose: () => void }) {
  return (
    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '14px 18px', background: SLATE, borderBottom: `2px solid ${NAV}` }}>
      <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.1em', color: OCHRE }}>
        {title}
      </span>
      <button onClick={onClose} style={{ width: 28, height: 28, display: 'flex', alignItems: 'center', justifyContent: 'center', borderRadius: 6, background: OCHRE, border: `1.5px solid ${NAV}`, color: '#fff', cursor: 'pointer', fontSize: 12, fontWeight: 700 }}>✕</button>
    </div>
  );
}

/* ── Toast ────────────────────────────────────────────────── */
function Toast({ msg, onClose }: { msg: string; onClose: () => void }) {
  React.useEffect(() => {
    const t = setTimeout(onClose, 3500);
    return () => clearTimeout(t);
  }, [onClose]);
  return (
    <div style={{ position: 'fixed', bottom: 24, right: 24, zIndex: 50, display: 'flex', alignItems: 'center', gap: 12, padding: '14px 18px', borderRadius: 12, background: SLATE, border: `2px solid ${NAV}`, boxShadow: `6px 6px 0 ${NAV}`, color: PAPER, maxWidth: 340 }}>
      <span style={{ color: OCHRE, fontSize: '1.4rem' }}>✓</span>
      <div>
        <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: OCHRE, display: 'block' }}>Notification</span>
        <p style={{ fontSize: 11, fontWeight: 700, color: '#d1d5db', marginTop: 2 }}>{msg}</p>
      </div>
    </div>
  );
}

/* ── Download passport as PNG via Canvas ── */
function downloadPassport(m: PublicMemberProfile) {
  const canvas = document.createElement('canvas');
  canvas.width = 1200; canvas.height = 630;
  const ctx = canvas.getContext('2d')!;
  ctx.fillStyle = SLATE; ctx.fillRect(0, 0, 1200, 630);
  ctx.fillStyle = PAPER; ctx.strokeStyle = NAV; ctx.lineWidth = 8;
  ctx.fillRect(40, 40, 1120, 550); ctx.strokeRect(40, 40, 1120, 550);
  ctx.fillStyle = SLATE; ctx.font = 'bold 30px "Plus Jakarta Sans", sans-serif';
  ctx.fillText('BLACK PROFESSIONALS UNITED KINGDOM', 80, 105);
  ctx.fillStyle = RED; ctx.font = 'bold 18px monospace';
  ctx.fillText('VERIFIED DIGITAL PASSPORT • ' + passportNo(m.id), 80, 138);
  ctx.strokeStyle = NAV; ctx.lineWidth = 3;
  ctx.beginPath(); ctx.moveTo(80, 158); ctx.lineTo(1120, 158); ctx.stroke();
  const name = m.display_name || m.username;
  ctx.fillStyle = SLATE; ctx.font = '900 52px "Plus Jakarta Sans", sans-serif';
  ctx.fillText(name.toUpperCase(), 80, 230);
  const titleLine = [m.job_title, m.current_employer ? `at ${m.current_employer}` : ''].filter(Boolean).join(' · ');
  ctx.fillStyle = OCHRE; ctx.font = 'bold 26px "DM Sans", sans-serif';
  ctx.fillText(titleLine || 'BPU Verified Professional', 80, 272);
  const loc = [m.location_city, m.where_in_the_uk].filter(Boolean).join(', ');
  ctx.fillStyle = '#555'; ctx.font = 'bold 20px monospace';
  ctx.fillText(`LOC: ${loc || 'UK'}    SEC: ${m.industry || 'Professional'}`, 80, 315);
  ctx.fillStyle = SLATE; ctx.font = 'bold 18px monospace';
  ctx.fillText('SKILLS:', 80, 370);
  const skills = (m.skills_separate || '').split(',').map(s => s.trim()).filter(Boolean).slice(0, 5);
  ctx.font = '500 20px "DM Sans", sans-serif';
  ctx.fillText(skills.join('  •  ') || '—', 80, 400);
  ctx.fillStyle = SLATE; ctx.fillRect(80, 480, 600, 64);
  ctx.fillStyle = PAPER; ctx.font = 'bold 18px monospace';
  ctx.fillText(`STATUS: ${deriveStatus(m)}  //  web.blackprofessionals.uk/members/${m.username}`, 100, 518);
  if (m.open_to_opportunities === 'Yes' || m.open_to_opportunities === 'Passive') {
    ctx.fillStyle = '#16a34a'; ctx.fillRect(700, 480, 440, 64);
    ctx.fillStyle = '#fff'; ctx.font = 'bold 18px monospace';
    ctx.fillText('✓ OPEN TO OPPORTUNITIES', 720, 518);
  }
  const link = document.createElement('a');
  link.download = `BPU-Passport-${name.replace(/\s+/g, '-')}.png`;
  link.href = canvas.toDataURL('image/png');
  link.click();
}

/* ================================================================ */
interface Props {
  member: PublicMemberProfile | null;
  username: string;
  isOwner: boolean;
  viewer: BPUUser | null;
}

export default function MemberProfileClient({ member: initialMember, username, isOwner, viewer }: Props) {
  const [member, setMember] = useState<PublicMemberProfile | null>(initialMember);
  const [loading, setLoading] = useState(!initialMember);
  const [toast, setToast] = useState<string | null>(null);
  const [showMessage, setShowMessage] = useState(false);
  const [showPassport, setShowPassport] = useState(false);
  const [showShare, setShowShare] = useState(false);
  const [showRecommendation, setShowRecommendation] = useState(false);
  const [msgText, setMsgText] = useState('');
  const [msgSubject, setMsgSubject] = useState('');
  const [msgSending, setMsgSending] = useState(false);
  const [msgError, setMsgError] = useState<string | null>(null);
  const [recText, setRecText] = useState('');
  const [recAuthor, setRecAuthor] = useState(viewer?.display_name ?? '');
  const [recRole, setRecRole] = useState('');
  const [recSubmitting, setRecSubmitting] = useState(false);
  const [recError, setRecError] = useState<string | null>(null);
  const [testimonials, setTestimonials] = useState<PublicTestimonial[]>(initialMember?.testimonials ?? []);
  const [endorsements, setEndorsements] = useState<{ skill: string; count: number }[]>(initialMember?.endorsements ?? []);
  const [endorsedSkills, setEndorsedSkills] = useState<Set<string>>(new Set<string>());
  const [connectionState, setConnectionState] = useState<'not_connected' | 'pending' | 'pending_received' | 'connected'>('not_connected');
  const [showConnect, setShowConnect] = useState(false);
  const [connectContext, setConnectContext] = useState('Peer Professional');
  const [connectNote, setConnectNote] = useState('');
  const [connectSubmitting, setConnectSubmitting] = useState(false);

  useEffect(() => {
    if (initialMember) return;
    fetch(`/api/members/${encodeURIComponent(username)}`)
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (data) { setMember(data); setTestimonials(data.testimonials ?? []); setEndorsements(data.endorsements ?? []); }
      })
      .catch(() => {})
      .finally(() => setLoading(false));
  }, [initialMember, username]);

  useEffect(() => {
    if (!viewer || isOwner) return;
    fetch(`/api/member/connect?username=${encodeURIComponent(username)}`)
      .then(r => r.json())
      .then(data => {
        const s = data.status;
        if (s === 'connected') setConnectionState('connected');
        else if (s === 'pending_sent') setConnectionState('pending');
        else if (s === 'pending_received') setConnectionState('pending_received');
        else setConnectionState('not_connected');
      })
      .catch(() => {});
  }, [viewer, isOwner, username]);

  const openToast = (msg: string) => setToast(msg);

  const handleEndorse = async (skill: string) => {
    if (connectionState !== 'connected') { setShowConnect(true); return; }
    try {
      const res = await fetch('/api/member/endorse', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ to_username: username, skill }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Could not save endorsement.');
      const action: 'added' | 'removed' = data.action;
      setEndorsedSkills(prev => { const n = new Set(prev); if (action === 'added') n.add(skill); else n.delete(skill); return n; });
      setEndorsements(prev => {
        const hit = prev.find(e => e.skill === skill);
        if (hit) return prev.map(e => e.skill === skill ? { ...e, count: data.count } : e);
        return [...prev, { skill, count: data.count }];
      });
    } catch (err: unknown) { openToast(err instanceof Error ? err.message : 'Could not save endorsement.'); }
  };

  const profileUrl = `https://web.blackprofessionals.uk/members/${username}`;

  /* ── Loading ── */
  if (loading) {
    return (
      <div style={{ minHeight: '100vh', display: 'flex', alignItems: 'center', justifyContent: 'center', background: PAPER }}>
        <p style={{ fontSize: 11, fontWeight: 700, color: '#9ca3af', textTransform: 'uppercase', letterSpacing: '0.1em', fontFamily: 'monospace' }}>Loading profile…</p>
      </div>
    );
  }

  /* ── Not found ── */
  if (!member) {
    return (
      <div style={{ minHeight: '100vh', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', gap: 24, padding: 32, textAlign: 'center', background: PAPER }}>
        <div style={{ width: 80, height: 80, display: 'flex', alignItems: 'center', justifyContent: 'center', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 32, color: '#fff', borderRadius: 14, background: SLATE, border: `3px solid ${NAV}`, boxShadow: `4px 4px 0 ${NAV}` }}>?</div>
        <h1 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 28, textTransform: 'uppercase' }}>Member Not Found</h1>
        <p style={{ fontSize: 13, fontWeight: 500, color: '#6b7280', maxWidth: 340 }}>
          The profile for <strong>@{username}</strong> does not exist or has not been made public yet.
        </p>
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 12, justifyContent: 'center' }}>
          <Link href="/members" style={{ padding: '12px 24px', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', borderRadius: 10, color: '#fff', background: SLATE, border: `2px solid ${NAV}`, boxShadow: `4px 4px 0 ${NAV}`, textDecoration: 'none' }}>
            ← Browse Directory
          </Link>
        </div>
      </div>
    );
  }

  const m = member;
  const name = m.display_name || m.username;
  const status = deriveStatus(m);
  const pNo = passportNo(m.id);
  const location = [m.location_city, m.where_in_the_uk, m.country_location !== 'United Kingdom' ? m.country_location : undefined].filter(Boolean).join(', ');
  const skills = (m.skills_separate || '').split(',').map(s => s.trim()).filter(Boolean);
  const topSkills = skills.slice(0, 5);
  const cleanIndustry = (v?: string | null) => (!v || /^others?$/i.test(v.trim()) || /others?\s*\(input below\)/i.test(v) ? '' : v);
  const industry = (/others?\s*\(input below\)/i.test(m.industryfield_of_expertise || '') && m.expertise_not_listed)
    ? m.expertise_not_listed
    : cleanIndustry(m.industryfield_of_expertise) || cleanIndustry(m.industry);
  const headline = m.profile_headline || [m.job_title, m.current_employer ? `at ${m.current_employer}` : ''].filter(Boolean).join(' · ') || industry || '';
  const totalVotes = m.total_endorsements ?? endorsements.reduce((s, e) => s + e.count, 0);
  const firstName = name.split(' ')[0];

  /* ── dot-matrix background style ── */
  const dotMatrix: React.CSSProperties = {
    backgroundColor: '#171717',
    backgroundImage: 'radial-gradient(rgba(255,255,255,0.14) 1px, transparent 1px)',
    backgroundSize: '10px 10px',
  };

  return (
    <div style={{ minHeight: '100vh', background: '#F7F7F5', fontFamily: '"DM Sans", sans-serif', color: SLATE }}>

      <main style={{ maxWidth: 1280, margin: '0 auto', padding: '24px 16px 80px', width: '100%' }}>

        {/* ════════════════════════════════════════════════
            HERO BANNER
        ════════════════════════════════════════════════ */}
        <Card style={{ overflow: 'hidden', marginBottom: 24 }}>

          {/* Dark dot-matrix strip */}
          <div style={{ ...dotMatrix, padding: '14px 20px 40px', borderBottom: `2px solid ${NAV}`, display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: 10 }}>
            {/* Left: official label */}
            <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 8 }}>
              <span style={{
                display: 'inline-flex', alignItems: 'center', gap: 5,
                background: OCHRE, border: `1.5px solid ${NAV}`, borderRadius: 6,
                padding: '4px 10px',
                fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900,
                fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#fff',
              }}>
                Official BPU UK Profile
              </span>
              <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: 'rgba(255,255,255,0.45)', textTransform: 'uppercase', letterSpacing: '0.08em' }}>
                • Verified Member Directory
              </span>
            </div>
            {/* Right: open to collab */}
            {m.open_to_opportunities && m.open_to_opportunities !== 'No' && (
              <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                <span style={{
                  width: 8, height: 8, borderRadius: '50%', background: '#22c55e',
                  boxShadow: '0 0 0 3px rgba(34,197,94,0.3)',
                  display: 'inline-block', flexShrink: 0,
                }} />
                <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 800, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: 'rgba(255,255,255,0.75)' }}>
                  Open to Collaboration &amp; Speaking
                </span>
              </div>
            )}
          </div>

          {/* White identity area */}
          <div style={{ padding: '0 20px 20px', display: 'flex', flexDirection: 'column', gap: 16 }}>

            {/* Avatar + name row */}
            <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', gap: 14 }}>
              {/* Overlapping avatar */}
              <div style={{ marginTop: -36, flexShrink: 0 }}>
                <div style={{
                  width: 88, height: 88, borderRadius: 12,
                  overflow: 'hidden', background: '#fff',
                  border: `3px solid ${NAV}`,
                  boxShadow: `4px 4px 0 ${NAV}`,
                }}>
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={avatarUrl(m, username)} alt={name} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                </div>
              </div>

              {/* Name / title / location */}
              <div style={{ flex: 1, minWidth: 160, paddingBottom: 4 }}>
                <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 8, marginBottom: 4 }}>
                  <h1 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 26, textTransform: 'uppercase', letterSpacing: '-0.01em', lineHeight: 1 }}>
                    {name}
                  </h1>
                  <span style={{
                    display: 'inline-flex', alignItems: 'center', gap: 4,
                    background: SLATE, color: '#fff', borderRadius: 6,
                    padding: '3px 8px',
                    fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 8,
                    textTransform: 'uppercase', letterSpacing: '0.1em',
                    border: `1.5px solid ${NAV}`,
                  }}>
                    <span style={{ color: '#22c55e' }}>✓</span> {status}
                  </span>
                </div>
                {headline && (
                  <p style={{ fontWeight: 600, fontSize: 13, color: '#444', lineHeight: 1.3, marginBottom: 4 }}>{headline}</p>
                )}
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8 }}>
                  {location && (
                    <BrutalPill style={{ background: '#FFF5F0', borderColor: '#E8C4B0' }}>
                      <span>📍</span> {location}
                    </BrutalPill>
                  )}
                  {m.years_of_experience && (
                    <BrutalPill style={{ background: '#F0FFF4', borderColor: '#86efac' }}>
                      <span>⏱</span> {m.years_of_experience}yr exp
                    </BrutalPill>
                  )}
                  {industry && (
                    <BrutalPill>
                      {industry}
                    </BrutalPill>
                  )}
                </div>
              </div>
            </div>

            {/* Stat strip + action buttons */}
            <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'stretch', gap: 10 }}>
              {/* 4-col stat grid */}
              <div style={{
                display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)',
                border: `2px solid ${NAV}`, borderRadius: 12,
                background: '#F7F7F5', overflow: 'hidden',
                flex: '1 1 300px',
              }}>
                {[
                  { label: 'Votes', value: String(totalVotes) },
                  { label: 'Exp', value: m.years_of_experience ? `${m.years_of_experience}yr` : '—' },
                  { label: 'Joined', value: m.member_since || '—' },
                  { label: 'ID', value: pNo },
                ].map((stat, i) => (
                  <div
                    key={stat.label}
                    style={{
                      padding: '10px 8px', textAlign: 'center',
                      borderLeft: i > 0 ? `2px solid ${NAV}` : 'none',
                    }}
                  >
                    <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 14, lineHeight: 1 }}>{stat.value}</div>
                    <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', letterSpacing: '0.08em', color: '#888', marginTop: 3 }}>{stat.label}</div>
                  </div>
                ))}
              </div>

              {/* Action buttons */}
              <div style={{ display: 'flex', alignItems: 'stretch', gap: 8, flexWrap: 'wrap' }}>
                {viewer && !isOwner && (
                  <>
                    {connectionState === 'not_connected' && (
                      <button
                        onClick={() => setShowConnect(true)}
                        style={{ padding: '0 20px', borderRadius: 10, background: NAV, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                      >
                        + Connect
                      </button>
                    )}
                    {connectionState === 'pending' && (
                      <button
                        onClick={async () => {
                          try {
                            const res = await fetch('/api/member/connect', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'withdraw', to_username: username }) });
                            if (res.ok) { setConnectionState('not_connected'); openToast('Connection request withdrawn.'); }
                          } catch { /* ignore */ }
                        }}
                        style={{ padding: '0 20px', borderRadius: 10, background: '#fff', color: SLATE, border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                      >
                        Request Sent ⏳
                      </button>
                    )}
                    {connectionState === 'pending_received' && (
                      <button
                        onClick={async () => {
                          try {
                            const res = await fetch('/api/member/connect', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'accept', from_username: username }) });
                            if (res.ok) { setConnectionState('connected'); openToast(`You are now connected with ${name}!`); }
                          } catch { /* ignore */ }
                        }}
                        style={{ padding: '0 20px', borderRadius: 10, background: '#166534', color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                      >
                        Accept Request ✓
                      </button>
                    )}
                    {connectionState === 'connected' && (
                      <button disabled style={{ padding: '0 20px', borderRadius: 10, background: '#166534', color: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', whiteSpace: 'nowrap' }}>
                        Connected ✓
                      </button>
                    )}
                    {connectionState === 'connected' && (
                      <button
                        onClick={() => setShowMessage(true)}
                        style={{ padding: '0 20px', borderRadius: 10, background: OCHRE, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                      >
                        ✉ Message
                      </button>
                    )}
                  </>
                )}
                {isOwner && (
                  <>
                    <button
                      onClick={() => downloadPassport(m)}
                      style={{ padding: '0 20px', borderRadius: 10, background: OCHRE, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                    >
                      ↓ Download Passport
                    </button>
                    <Link
                      href="/profile"
                      style={{ padding: '0 20px', borderRadius: 10, background: '#fff', color: SLATE, border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', textDecoration: 'none', display: 'flex', alignItems: 'center' }}
                    >
                      ✏ Edit Profile
                    </Link>
                  </>
                )}
                <button
                  onClick={() => setShowShare(true)}
                  style={{ padding: '0 16px', borderRadius: 10, background: '#fff', color: SLATE, border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', whiteSpace: 'nowrap' }}
                  aria-label="Share profile"
                >
                  ↗ Share
                </button>
              </div>
            </div>
          </div>
        </Card>


        {/* ════════════════════════════════════════════════
            TWO-COLUMN BODY
        ════════════════════════════════════════════════ */}
        <div style={{ display: 'grid', gridTemplateColumns: '1fr', gap: 24 }} className="bpu-profile-grid">

          {/* ── LEFT COLUMN ── */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }} className="bpu-profile-left">

            {/* ABOUT */}
            {m.user_bio && (
              <Card style={{ padding: '20px 20px' }}>
                <SectionHead>About &amp; Executive Summary</SectionHead>
                <p style={{ fontSize: 13, fontWeight: 500, color: '#374151', lineHeight: 1.65, whiteSpace: 'pre-wrap', marginBottom: 16 }}>{m.user_bio}</p>

                {/* Focus highlights grid */}
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 8 }} className="bpu-focus-grid">
                  {[
                    { label: 'Primary Craft', value: m.job_title || industry || '—' },
                    { label: 'Operating Style', value: m.mentorship_status || m.placement_scheme || '—' },
                    { label: 'Regions', value: location || 'United Kingdom' },
                    { label: 'Availability', value: m.open_to_opportunities === 'Yes' ? 'Open' : m.open_to_opportunities === 'Passive' ? 'Selective' : 'Not Active' },
                  ].map(item => (
                    <div key={item.label} style={{ padding: '10px 12px', borderRadius: 8, background: '#F7F7F5', border: `1.5px solid ${NAV}` }}>
                      <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#888', marginBottom: 4 }}>{item.label}</div>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 800, fontSize: 11, color: SLATE }}>{item.value}</div>
                    </div>
                  ))}
                </div>
              </Card>
            )}

            {/* SKILLS */}
            {topSkills.length > 0 && (
              <Card style={{ padding: '20px 20px' }}>
                <SectionHead>Verified Skills &amp; Endorsements</SectionHead>

                {/* Skill pills */}
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginBottom: 20 }}>
                  {skills.map(s => (
                    <BrutalPill key={s}>{s}</BrutalPill>
                  ))}
                </div>

                {/* Endorsement bars — 2 col */}
                <div style={{ borderTop: `2px solid #e5e7eb`, paddingTop: 14 }}>
                  <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#888', marginBottom: 10 }}>
                    Top Endorsed Competencies
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: '0 20px' }} className="bpu-skill-bars">
                    {(() => {
                      const maxVotes = Math.max(1, ...endorsements.map(e => e.count));
                      return topSkills.map(s => {
                        const endorsement = endorsements.find(e => e.skill.toLowerCase() === s.toLowerCase());
                        return (
                          <SkillBar
                            key={s}
                            name={s}
                            votes={endorsement?.count ?? 0}
                            maxVotes={maxVotes}
                            endorsed={endorsedSkills.has(s)}
                            onEndorse={viewer && !isOwner ? () => handleEndorse(s) : undefined}
                          />
                        );
                      });
                    })()}
                  </div>
                </div>
              </Card>
            )}

            {/* WORK EXPERIENCE */}
            {(m.experiences?.length ?? 0) > 0 && (
              <Card style={{ padding: '20px 20px' }}>
                <SectionHead>Work Experience</SectionHead>
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 10 }} className="bpu-exp-grid">
                  {m.experiences!.map((exp, i) => (
                    <div key={i} style={{ padding: '12px 14px', borderRadius: 10, border: `1.5px solid ${NAV}`, background: '#F7F7F5', boxShadow: `2px 2px 0 ${NAV}` }}>
                      <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: OCHRE, textTransform: 'uppercase', marginBottom: 4 }}>
                        {exp.start_date || ''}{exp.start_date && (exp.end_date || exp.is_current) ? ' — ' : ''}{exp.is_current ? 'Present' : exp.end_date || ''}
                      </div>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 12, textTransform: 'uppercase', marginBottom: 2 }}>{exp.title}</div>
                      <div style={{ fontWeight: 600, fontSize: 11, color: '#6b7280' }}>{exp.company}</div>
                      {exp.description && (
                        <p style={{ fontSize: 10, fontWeight: 500, color: '#6b7280', lineHeight: 1.5, marginTop: 6 }}>{exp.description}</p>
                      )}
                    </div>
                  ))}
                </div>
              </Card>
            )}

            {/* EDUCATION */}
            {(m.educations?.length ?? 0) > 0 && (
              <Card style={{ padding: '20px 20px' }}>
                <SectionHead>Education &amp; Certifications</SectionHead>
                <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                  {m.educations!.map((edu, i) => (
                    <div key={i} style={{ padding: '10px 14px', borderRadius: 10, border: `1.5px solid ${NAV}`, background: '#F7F7F5' }}>
                      <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, color: OCHRE, textTransform: 'uppercase', marginBottom: 2 }}>
                        {edu.start_year || ''}{edu.start_year && edu.end_year ? ' – ' : ''}{edu.end_year || ''}
                      </div>
                      <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 12, textTransform: 'uppercase' }}>
                        {[edu.degree, edu.field_of_study].filter(Boolean).join(', ')}
                      </div>
                      <div style={{ fontWeight: 600, fontSize: 11, color: '#6b7280' }}>{edu.institution}</div>
                    </div>
                  ))}
                  {(m.certifications?.length ?? 0) > 0 && (
                    <div style={{ marginTop: 6 }}>
                      <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#888', marginBottom: 6 }}>Certifications</div>
                      {m.certifications!.map((cert, i) => (
                        <div key={i} style={{ display: 'flex', alignItems: 'flex-start', gap: 8, fontSize: 12, marginBottom: 4 }}>
                          <span style={{ color: OCHRE, marginTop: 1 }}>✓</span>
                          <span>
                            <span style={{ fontWeight: 700 }}>{cert.name}</span>
                            {cert.issuer && <span style={{ color: '#6b7280' }}> — {cert.issuer}</span>}
                            {cert.year && <span style={{ color: '#9ca3af' }}> ({cert.year})</span>}
                          </span>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              </Card>
            )}

          </div>


          {/* ── RIGHT SIDEBAR ── */}
          <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }} className="bpu-profile-right">

            {/* PASSPORT CARD (dark) */}
            <div style={{
              borderRadius: 14, padding: '18px 18px',
              background: SLATE, border: `2px solid ${NAV}`, boxShadow: `4px 4px 0 ${NAV}`,
              color: '#fff', position: 'relative', overflow: 'hidden',
            }}>
              {/* bg dot overlay */}
              <div style={{ ...dotMatrix, position: 'absolute', inset: 0, opacity: 0.5, pointerEvents: 'none' }} />
              <div style={{ position: 'relative', zIndex: 1 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', paddingBottom: 14, borderBottom: '1.5px solid rgba(255,255,255,0.15)', marginBottom: 16 }}>
                  <div>
                    <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.1em', color: OCHRE, marginBottom: 2 }}>BPU Identity System</div>
                    <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 13, textTransform: 'uppercase' }}>Digital Passport Pass</div>
                  </div>
                  <span style={{ fontSize: '1.4rem' }}>🛡</span>
                </div>

                {/* QR code */}
                <div style={{ padding: 14, borderRadius: 10, background: '#fff', border: `2px solid ${NAV}`, textAlign: 'center', marginBottom: 14 }}>
                  <div style={{ width: 100, height: 100, margin: '0 auto 8px', background: '#fff', border: `1px solid ${NAV}`, padding: 2, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                    <QRCode value={profileUrl} size={92} fgColor={SLATE} bgColor="#ffffff" />
                  </div>
                  <div style={{ fontFamily: 'monospace', fontWeight: 800, fontSize: 11, color: OCHRE }}>{pNo}</div>
                  <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#6b7280', marginTop: 3 }}>Scan to verify</div>
                </div>

                <button
                  onClick={() => setShowPassport(true)}
                  style={{ width: '100%', padding: '10px 0', borderRadius: 10, background: OCHRE, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', marginBottom: 8 }}
                >
                  Expand Official Passport Card
                </button>

                {isOwner && (
                  <button
                    onClick={() => downloadPassport(m)}
                    style={{ width: '100%', padding: '10px 0', borderRadius: 10, background: 'rgba(255,255,255,0.08)', color: '#fff', border: '1.5px solid rgba(255,255,255,0.3)', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer' }}
                  >
                    ↓ Download PNG
                  </button>
                )}
              </div>
            </div>

            {/* VERIFICATION & ENGAGEMENT */}
            <Card style={{ padding: '18px 18px' }}>
              <SectionHead>Verification &amp; Engagement</SectionHead>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {[
                  { label: 'Membership Tier', value: m.is_pro ? 'Pro Member' : 'Standard Member', accent: m.is_pro },
                  { label: 'Member Since', value: m.member_since || '—' },
                  { label: 'Sector', value: industry || '—' },
                  { label: 'Peer Endorsements', value: `${totalVotes} votes` },
                  ...(m.mentorship_status ? [{ label: 'Mentorship', value: m.mentorship_status }] : []),
                  ...(m.placement_scheme ? [{ label: 'Placement Scheme', value: m.placement_scheme }] : []),
                  ...(m.linkedin_url ? [{ label: 'LinkedIn', value: 'View Profile', href: m.linkedin_url }] : []),
                ].map((row, i) => (
                  <div key={row.label} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', paddingTop: i > 0 ? 10 : 0, borderTop: i > 0 ? `1px solid #e5e7eb` : 'none' }}>
                    <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 700, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.06em', color: '#6b7280' }}>{row.label}</span>
                    {'href' in row && row.href ? (
                      <a href={row.href} target="_blank" rel="noopener noreferrer" style={{ fontFamily: 'monospace', fontWeight: 800, fontSize: 11, color: '#0077B5', textDecoration: 'none' }}>{row.value} →</a>
                    ) : (
                      <span style={{ fontFamily: 'monospace', fontWeight: 800, fontSize: 11, color: row.accent ? OCHRE : SLATE }}>{row.value}</span>
                    )}
                  </div>
                ))}
              </div>
            </Card>

            {/* RECOMMENDATIONS */}
            <Card style={{ padding: '18px 18px' }}>
              <SectionHead
                right={
                  <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: 20, height: 20, borderRadius: '50%', background: NAV, color: '#fff', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10 }}>
                    {testimonials.length}
                  </span>
                }
              >
                Recommendations
              </SectionHead>

              {testimonials.length === 0 ? (
                <div style={{ padding: '20px 0', textAlign: 'center' }}>
                  <p style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', color: '#9ca3af', marginBottom: 12 }}>
                    No recommendations yet.
                  </p>
                  {viewer && !isOwner && connectionState === 'connected' && (
                    <button
                      onClick={() => setShowRecommendation(true)}
                      style={{ padding: '8px 16px', borderRadius: 8, background: NAV, color: '#fff', border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}
                    >
                      Be first to recommend {firstName}
                    </button>
                  )}
                  {viewer && !isOwner && connectionState !== 'connected' && (
                    <button
                      onClick={() => setShowConnect(true)}
                      style={{ padding: '8px 16px', borderRadius: 8, background: '#fff', color: SLATE, border: `2px solid ${NAV}`, boxShadow: `3px 3px 0 ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}
                    >
                      Connect to recommend
                    </button>
                  )}
                </div>
              ) : (
                <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                  {testimonials.map((t, i) => (
                    <div key={i} style={{ padding: '12px 14px', borderRadius: 10, border: `1.5px solid ${NAV}`, background: '#fafaf9', position: 'relative' }}>
                      <span style={{ position: 'absolute', top: 8, right: 12, fontWeight: 900, fontSize: 24, color: OCHRE, opacity: 0.2 }}>&ldquo;</span>
                      <p style={{ fontSize: 11, fontWeight: 500, color: '#374151', fontStyle: 'italic', lineHeight: 1.6, marginBottom: 8 }}>&ldquo;{t.quote}&rdquo;</p>
                      <div style={{ display: 'flex', alignItems: 'center', gap: 8, borderTop: '1px solid #e5e7eb', paddingTop: 8 }}>
                        <div style={{ width: 24, height: 24, borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', background: SLATE, color: '#fff', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, flexShrink: 0 }}>
                          {t.author.charAt(0)}
                        </div>
                        <div>
                          <div style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase' }}>{t.author}</div>
                          <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', color: '#9ca3af' }}>{t.role}</div>
                        </div>
                      </div>
                    </div>
                  ))}
                  {viewer && !isOwner && connectionState === 'connected' && (
                    <button
                      onClick={() => setShowRecommendation(true)}
                      style={{ width: '100%', padding: '8px 0', borderRadius: 8, background: 'transparent', color: OCHRE, border: `1.5px solid ${OCHRE}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', cursor: 'pointer', marginTop: 4 }}
                    >
                      + Write Recommendation
                    </button>
                  )}
                </div>
              )}
            </Card>

          </div>
        </div>

      </main>


      {/* ── Responsive grid styles ── */}
      <style>{`
        @media (min-width: 1024px) {
          .bpu-profile-grid {
            grid-template-columns: 1fr !important;
          }
          .bpu-profile-grid {
            grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) !important;
            align-items: start !important;
          }
          .bpu-profile-right {
            position: sticky !important;
            top: 80px !important;
          }
        }
        @media (max-width: 640px) {
          .bpu-focus-grid { grid-template-columns: 1fr !important; }
          .bpu-exp-grid { grid-template-columns: 1fr !important; }
          .bpu-skill-bars { grid-template-columns: 1fr !important; }
        }
      `}</style>


      {/* ═══════════════════════
          MODALS
      ═══════════════════════ */}

      {/* Message */}
      <Modal id="modal-message" open={showMessage} onClose={() => { setShowMessage(false); setMsgError(null); }}>
        <ModalHeader title="Direct BPU Network Message" onClose={() => { setShowMessage(false); setMsgError(null); }} />
        <form
          onSubmit={async e => {
            e.preventDefault(); setMsgSending(true); setMsgError(null);
            try {
              const res = await fetch('/api/member/message', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ to_username: username, subject: msgSubject, message: msgText }) });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Message could not be sent.');
              setShowMessage(false); setMsgText(''); setMsgSubject(''); openToast(`Message sent to ${name}!`);
            } catch (err: unknown) { setMsgError(err instanceof Error ? err.message : 'Could not send message.'); }
            finally { setMsgSending(false); }
          }}
          style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14 }}
        >
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Recipient</label>
            <input readOnly value={name} style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, background: '#f9fafb', fontSize: 12, fontWeight: 700 }} />
          </div>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Subject <span style={{ color: OCHRE }}>*</span></label>
            <input required value={msgSubject} onChange={e => setMsgSubject(e.target.value)} placeholder="e.g. Collaboration Opportunity" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none' }} />
          </div>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Message <span style={{ color: OCHRE }}>*</span></label>
            <textarea required rows={4} value={msgText} onChange={e => setMsgText(e.target.value)} placeholder="Type your message…" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none', resize: 'vertical' }} />
          </div>
          {msgError && <p style={{ fontSize: 11, fontWeight: 700, color: '#dc2626' }}>{msgError}</p>}
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 8 }}>
            <button type="button" onClick={() => { setShowMessage(false); setMsgError(null); }} style={{ padding: '8px 16px', borderRadius: 8, border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer', background: '#fff' }}>Cancel</button>
            <button type="submit" disabled={msgSending} style={{ padding: '8px 20px', borderRadius: 8, background: OCHRE, color: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: msgSending ? 'not-allowed' : 'pointer', opacity: msgSending ? 0.7 : 1 }}>
              {msgSending ? 'Sending…' : 'Send'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Passport verify */}
      <Modal id="modal-passport" open={showPassport} onClose={() => setShowPassport(false)}>
        <ModalHeader title="Verified Credential Scanner" onClose={() => setShowPassport(false)} />
        <div style={{ padding: 16, display: 'flex', flexDirection: 'column', gap: 14 }}>
          <div style={{ borderRadius: 12, overflow: 'hidden', background: PAPER, border: `3px solid ${NAV}`, boxShadow: `4px 4px 0 ${NAV}` }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '12px 16px', borderBottom: `2px solid ${NAV}` }}>
              <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 10, textTransform: 'uppercase', letterSpacing: '0.08em', color: '#888' }}>Verified Digital Passport</span>
              <span style={{ fontFamily: 'monospace', fontWeight: 800, fontSize: 11, padding: '3px 8px', borderRadius: 5, background: OCHRE, color: '#fff', border: `1px solid ${NAV}` }}>{pNo}</span>
            </div>
            <div style={{ padding: '14px 16px', display: 'grid', gridTemplateColumns: '1fr 2fr', gap: 14, alignItems: 'center' }}>
              <div style={{ aspectRatio: '1', borderRadius: 8, overflow: 'hidden', border: `2px solid ${NAV}` }}>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={avatarUrl(m, username)} alt={name} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
              </div>
              <div>
                <span style={{ display: 'inline-block', fontFamily: 'monospace', fontWeight: 800, fontSize: 9, textTransform: 'uppercase', background: OCHRE, color: '#fff', padding: '2px 8px', borderRadius: 4, border: `1px solid ${NAV}`, marginBottom: 6 }}>{status}</span>
                <h2 style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 18, textTransform: 'uppercase', lineHeight: 1.1, marginBottom: 4 }}>{name}</h2>
                <p style={{ fontWeight: 600, fontSize: 12, color: '#555', marginBottom: 6 }}>{m.job_title}{m.current_employer ? ` · ${m.current_employer}` : ''}</p>
                <div style={{ fontSize: 10, fontFamily: 'monospace', fontWeight: 700, color: '#888' }}>
                  {location && <div>LOC: <strong style={{ color: SLATE }}>{location}</strong></div>}
                  {industry && <div>SEC: <strong style={{ color: SLATE }}>{industry}</strong></div>}
                </div>
              </div>
            </div>
            {topSkills.length > 0 && (
              <div style={{ padding: '0 16px 14px' }}>
                <div style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 8, textTransform: 'uppercase', letterSpacing: '0.1em', color: '#888', marginBottom: 6 }}>Verified Skills:</div>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 5 }}>
                  {topSkills.slice(0, 4).map(b => (
                    <span key={b} style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 10, padding: '2px 8px', borderRadius: 4, border: `1px solid ${NAV}`, background: 'rgba(0,0,0,0.04)' }}>{b}</span>
                  ))}
                </div>
              </div>
            )}
            <div style={{ padding: '12px 16px', borderTop: `2px solid ${NAV}`, display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <div style={{ fontSize: 10, fontFamily: 'monospace', fontWeight: 700, color: '#16a34a' }}>✓ AUTHENTICATED BPU UNITED KINGDOM RECORD</div>
              <div style={{ textAlign: 'center' }}>
                <div style={{ width: 48, height: 48, background: '#fff', border: `1px solid ${NAV}`, padding: 2, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  <QRCode value={profileUrl} size={40} fgColor={SLATE} bgColor="#ffffff" />
                </div>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 7, textTransform: 'uppercase', color: '#888', display: 'block', marginTop: 2 }}>VERIFY</span>
              </div>
            </div>
          </div>
          <div style={{ display: 'flex', gap: 8 }}>
            <button onClick={() => { navigator.clipboard?.writeText(profileUrl); openToast('Profile link copied!'); setShowPassport(false); }} style={{ flex: 1, padding: '10px 0', borderRadius: 8, background: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}>Copy Link</button>
            <button onClick={() => setShowPassport(false)} style={{ flex: 1, padding: '10px 0', borderRadius: 8, background: SLATE, color: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer' }}>Close</button>
          </div>
        </div>
      </Modal>

      {/* Share */}
      <Modal id="modal-share" open={showShare} onClose={() => setShowShare(false)}>
        <ModalHeader title="Share Member Profile" onClose={() => setShowShare(false)} />
        <div style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14 }}>
          <p style={{ fontSize: 12, fontWeight: 500, color: '#555' }}>Share this verified BPU member profile across professional networks.</p>
          <div style={{ padding: '10px 14px', borderRadius: 8, background: '#f9fafb', border: `2px solid ${NAV}`, display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
            <span style={{ fontFamily: 'monospace', fontSize: 11, fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{profileUrl}</span>
            <button onClick={() => { navigator.clipboard?.writeText(profileUrl); openToast('Copied!'); setShowShare(false); }} style={{ padding: '5px 12px', borderRadius: 6, background: SLATE, color: '#fff', border: 'none', fontFamily: 'monospace', fontWeight: 700, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer', flexShrink: 0 }}>Copy</button>
          </div>
          <div style={{ display: 'flex', justifyContent: 'flex-end' }}>
            <button onClick={() => setShowShare(false)} style={{ padding: '8px 16px', borderRadius: 8, border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer', background: '#fff' }}>Close</button>
          </div>
        </div>
      </Modal>

      {/* Connect */}
      <Modal id="modal-connect" open={showConnect} onClose={() => setShowConnect(false)}>
        <ModalHeader title="BPU Network Connection Request" onClose={() => setShowConnect(false)} />
        <form
          onSubmit={async e => {
            e.preventDefault(); setConnectSubmitting(true);
            try {
              const res = await fetch('/api/member/connect', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'send', to_username: username, context: connectContext, note: connectNote }) });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Could not send connection request.');
              setShowConnect(false); setConnectContext('Peer Professional'); setConnectNote(''); setConnectionState('pending'); openToast(`Connection request sent to ${name}!`);
            } catch (err: unknown) { openToast(err instanceof Error ? err.message : 'Could not send connection request.'); }
            finally { setConnectSubmitting(false); }
          }}
          style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14 }}
        >
          <div style={{ padding: '10px 14px', borderRadius: 8, background: '#f9fafb', border: `1.5px solid ${NAV}`, display: 'flex', alignItems: 'center', gap: 12, fontSize: 12, fontWeight: 500 }}>
            <div style={{ width: 40, height: 40, borderRadius: 10, overflow: 'hidden', border: `2px solid ${NAV}`, flexShrink: 0 }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={avatarUrl(m, username)} alt={name} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
            </div>
            <div>
              <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 11, textTransform: 'uppercase', display: 'block' }}>{name}</span>
              <span style={{ color: '#6b7280', fontSize: 11 }}>{m.job_title || industry || 'BPU Member'}</span>
            </div>
          </div>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>How do you know each other? <span style={{ color: OCHRE }}>*</span></label>
            <select required value={connectContext} onChange={e => setConnectContext(e.target.value)} style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, background: '#fff', outline: 'none' }}>
              <option value="Peer Professional">Peer / Industry Professional</option>
              <option value="Seeking Mentorship">Seeking Career Guidance / Mentorship</option>
              <option value="Recruiter / Hiring Lead">Recruiter / Employer Representative</option>
              <option value="Colleague / Placement Alumni">Colleague / Placement Alumni</option>
            </select>
          </div>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Personal Note <span style={{ fontSize: 10, fontWeight: 500, textTransform: 'none', color: '#888' }}>(optional)</span></label>
            <textarea rows={3} value={connectNote} onChange={e => setConnectNote(e.target.value)} placeholder={`Hi ${firstName}, I'd love to connect with you on BPU…`} style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none', resize: 'vertical' }} />
          </div>
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 8 }}>
            <button type="button" onClick={() => setShowConnect(false)} style={{ padding: '8px 16px', borderRadius: 8, border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer', background: '#fff' }}>Cancel</button>
            <button type="submit" disabled={connectSubmitting} style={{ padding: '8px 20px', borderRadius: 8, background: SLATE, color: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: connectSubmitting ? 'not-allowed' : 'pointer', opacity: connectSubmitting ? 0.7 : 1 }}>
              {connectSubmitting ? 'Sending…' : 'Send Invitation'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Recommendation */}
      <Modal id="modal-recommendation" open={showRecommendation} onClose={() => { setShowRecommendation(false); setRecError(null); }}>
        <ModalHeader title="Write a Recommendation" onClose={() => { setShowRecommendation(false); setRecError(null); }} />
        <form
          onSubmit={async e => {
            e.preventDefault(); setRecSubmitting(true); setRecError(null);
            try {
              const res = await fetch('/api/member/testimonial', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ to_username: username, quote: recText, author_name: recAuthor, role: recRole }) });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Could not save recommendation.');
              setTestimonials(prev => [...prev, { quote: recText, author: recAuthor, role: recRole }]);
              setShowRecommendation(false); setRecText(''); setRecRole(''); openToast('Your recommendation has been published!');
            } catch (err: unknown) { setRecError(err instanceof Error ? err.message : 'Could not submit recommendation.'); }
            finally { setRecSubmitting(false); }
          }}
          style={{ padding: 20, display: 'flex', flexDirection: 'column', gap: 14 }}
        >
          <div style={{ padding: '10px 14px', borderRadius: 8, background: '#f9fafb', border: `1.5px solid ${NAV}`, fontSize: 12, fontWeight: 500 }}>
            You are writing a recommendation for <strong>{name}</strong>. It will appear on their public profile immediately.
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10 }}>
            <div>
              <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Your name <span style={{ color: OCHRE }}>*</span></label>
              <input required value={recAuthor} onChange={e => setRecAuthor(e.target.value)} placeholder="Your full name" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none' }} />
            </div>
            <div>
              <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Your title &amp; org</label>
              <input value={recRole} onChange={e => setRecRole(e.target.value)} placeholder="e.g. Senior Engineer at HSBC" style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none' }} />
            </div>
          </div>
          <div>
            <label style={{ display: 'block', fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', marginBottom: 4 }}>Recommendation <span style={{ color: OCHRE }}>*</span></label>
            <textarea required rows={5} value={recText} onChange={e => setRecText(e.target.value)} placeholder={`Share how you know ${firstName} and what makes them stand out professionally…`} style={{ width: '100%', padding: '9px 12px', borderRadius: 8, border: `2px solid ${NAV}`, fontSize: 12, fontWeight: 500, outline: 'none', resize: 'vertical' }} />
            <p style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: 9, textTransform: 'uppercase', color: '#9ca3af', marginTop: 4 }}>Minimum 50 characters.</p>
          </div>
          {recError && <p style={{ fontSize: 11, fontWeight: 700, color: '#dc2626' }}>{recError}</p>}
          <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 8 }}>
            <button type="button" onClick={() => { setShowRecommendation(false); setRecError(null); }} style={{ padding: '8px 16px', borderRadius: 8, border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: 'pointer', background: '#fff' }}>Cancel</button>
            <button type="submit" disabled={recSubmitting || recText.length < 50} style={{ padding: '8px 20px', borderRadius: 8, background: OCHRE, color: '#fff', border: `2px solid ${NAV}`, fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10, textTransform: 'uppercase', cursor: (recSubmitting || recText.length < 50) ? 'not-allowed' : 'pointer', opacity: (recSubmitting || recText.length < 50) ? 0.6 : 1 }}>
              {recSubmitting ? 'Publishing…' : 'Publish Recommendation'}
            </button>
          </div>
        </form>
      </Modal>

      {toast && <Toast msg={toast} onClose={() => setToast(null)} />}
    </div>
  );
}
