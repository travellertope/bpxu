'use client';

import React, { useState, useEffect, useMemo } from 'react';
import QRCode from '@/components/QRCode';
import QRCodeLib from 'qrcode';
import Link from 'next/link';
import { PublicMemberProfile, PublicTestimonial } from './types';
import { BPUUser } from '@/lib/auth';

/* ── colour constants ── */
const TERRA  = '#D15435';
const DARK   = '#171717';
const NAVY   = '#1B3664';
const PAPER  = '#ffffff';
const BG     = '#F7F7F5';
/* kept for canvas download */
const OCHRE  = '#C5491F';
const SLATE  = '#111317';
const BORDER = '#1E2229';
const BPU_RED = '#C8102E';

/* ── brutal helpers ── */
const brutalCard: React.CSSProperties = {
  background: PAPER,
  border: `2px solid ${DARK}`,
  borderRadius: 14,
  boxShadow: `4px 4px 0 0 ${DARK}`,
};
const brutalPill: React.CSSProperties = {
  background: PAPER,
  border: `1.5px solid ${DARK}`,
  borderRadius: 6,
  boxShadow: `2px 2px 0 0 ${DARK}`,
};

interface Props {
  member: PublicMemberProfile | null;
  username: string;
  isOwner: boolean;
  viewer: BPUUser | null;
}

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

/* ── Modal wrapper ── */
function Modal({ id, open, onClose, children }: {
  id: string; open: boolean; onClose: () => void; children: React.ReactNode;
}) {
  if (!open) return null;
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div
        className="absolute inset-0"
        style={{ background: 'rgba(17,19,23,0.85)', backdropFilter: 'blur(4px)' }}
        onClick={onClose}
      />
      <div
        id={id}
        className="relative z-10 bg-white rounded-2xl max-w-lg w-full overflow-hidden"
        style={{ border: `4px solid ${BORDER}`, boxShadow: `12px 12px 0 ${BORDER}` }}
      >
        {children}
      </div>
    </div>
  );
}

function ModalHeader({ title, onClose }: { title: string; onClose: () => void }) {
  return (
    <div className="flex justify-between items-center p-5 border-b-2" style={{ background: SLATE, borderColor: BORDER }}>
      <span className="font-black text-xs uppercase tracking-wider" style={{ color: OCHRE, fontFamily: 'Inter, sans-serif' }}>
        {title}
      </span>
      <button
        onClick={onClose}
        className="w-8 h-8 flex items-center justify-center rounded text-white border"
        style={{ background: OCHRE, borderColor: BORDER }}
      >
        ✕
      </button>
    </div>
  );
}

/* ── Toast ── */
function Toast({ msg, onClose }: { msg: string; onClose: () => void }) {
  React.useEffect(() => {
    const t = setTimeout(onClose, 3500);
    return () => clearTimeout(t);
  }, [onClose]);

  return (
    <div
      className="fixed bottom-6 right-6 z-50 flex items-center gap-3 p-4 rounded-lg max-w-sm"
      style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `8px 8px 0 ${BORDER}`, color: PAPER }}
    >
      <span style={{ color: OCHRE, fontSize: '1.5rem' }}>✓</span>
      <div>
        <span className="font-black text-xs uppercase block" style={{ color: OCHRE, fontFamily: 'Inter, sans-serif' }}>Notification</span>
        <p className="text-xs font-bold" style={{ color: '#d1d5db' }}>{msg}</p>
      </div>
    </div>
  );
}

/* ── Download passport as PNG via Canvas (square) ── */
function downloadPassport(m: PublicMemberProfile) {
  const S = 900; // square
  const PAD = 44;
  const profileUrl = `https://web.blackprofessionals.uk/members/${m.username}`;
  const name = m.display_name || m.username;
  const pNo = passportNo(m.id);

  QRCodeLib.toDataURL(profileUrl, {
    width: 160, margin: 1,
    color: { dark: SLATE, light: '#F3ECE0' },
    errorCorrectionLevel: 'M',
  }).then((qrDataUrl: string) => {
    const canvas = document.createElement('canvas');
    canvas.width = S; canvas.height = S;
    const ctx = canvas.getContext('2d')!;

    // ── Background (paper) ──
    ctx.fillStyle = '#F3ECE0';
    ctx.fillRect(0, 0, S, S);

    // ── Outer border ──
    ctx.strokeStyle = SLATE;
    ctx.lineWidth = 6;
    ctx.strokeRect(3, 3, S - 6, S - 6);

    // ── Header band ──
    const hH = 80;
    ctx.fillStyle = SLATE;
    ctx.fillRect(0, 0, S, hH);

    // Header text
    ctx.fillStyle = 'rgba(255,255,255,0.45)';
    ctx.font = '700 11px monospace';
    ctx.letterSpacing = '0.12em';
    ctx.fillText('BLACK PROFESSIONALS UK  ·  DIGITAL PASSPORT', PAD, 32);

    // Status badge
    const statusText = deriveStatus(m);
    ctx.fillStyle = BPU_RED;
    const sbW = 160, sbH = 24, sbX = PAD, sbY = 42;
    roundRect(ctx, sbX, sbY, sbW, sbH, 4);
    ctx.fill();
    ctx.fillStyle = '#fff';
    ctx.font = '800 10px monospace';
    ctx.letterSpacing = '0.08em';
    ctx.fillText(statusText, sbX + 10, sbY + 16);

    // Passport number top-right
    ctx.fillStyle = BPU_RED;
    ctx.font = '900 16px monospace';
    ctx.letterSpacing = '0';
    ctx.textAlign = 'right';
    ctx.fillText(pNo, S - PAD, 60);
    ctx.textAlign = 'left';

    // ── Load avatar, then draw rest ──
    const avatarImg = new Image();
    avatarImg.crossOrigin = 'anonymous';
    avatarImg.onload = () => {
      // ── Avatar (square, clipped to rounded rect) ──
      const avSize = 110;
      const avX = PAD;
      const avY = hH + PAD;
      ctx.save();
      roundRect(ctx, avX, avY, avSize, avSize, 10);
      ctx.clip();
      ctx.drawImage(avatarImg, avX, avY, avSize, avSize);
      ctx.restore();
      ctx.strokeStyle = SLATE;
      ctx.lineWidth = 2.5;
      roundRect(ctx, avX, avY, avSize, avSize, 10);
      ctx.stroke();

      // ── Name ──
      const nameX = avX + avSize + 20;
      const maxNameW = S - nameX - PAD;
      ctx.fillStyle = SLATE;
      ctx.font = '900 32px "Inter", Arial, sans-serif';
      ctx.letterSpacing = '-0.01em';
      // truncate name if too long
      let displayName = name.toUpperCase();
      while (ctx.measureText(displayName).width > maxNameW && displayName.length > 2) {
        displayName = displayName.slice(0, -1);
      }
      ctx.fillText(displayName, nameX, avY + 36);

      // Job title · employer
      const titleLine = [m.job_title, m.current_employer ? `at ${m.current_employer}` : ''].filter(Boolean).join(' · ');
      if (titleLine) {
        ctx.fillStyle = `${SLATE}99`;
        ctx.font = '600 14px "Inter", Arial, sans-serif';
        ctx.letterSpacing = '0';
        ctx.fillText(titleLine, nameX, avY + 62);
      }

      // Headline
      if (m.profile_headline) {
        ctx.fillStyle = `${SLATE}77`;
        ctx.font = 'italic 500 12px "Inter", Arial, sans-serif';
        ctx.fillText(`"${m.profile_headline}"`, nameX, avY + 84);
      }

      // ── Divider 1 ──
      const d1Y = hH + PAD + avSize + 24;
      ctx.strokeStyle = `${SLATE}20`;
      ctx.lineWidth = 1.5;
      ctx.beginPath(); ctx.moveTo(PAD, d1Y); ctx.lineTo(S - PAD, d1Y); ctx.stroke();

      // ── 3-col data row ──
      const dataY = d1Y + 20;
      const loc = [m.location_city, m.where_in_the_uk].filter(Boolean).join(', ') || [m.location_city, m.country_location !== 'United Kingdom' ? m.country_location : undefined].filter(Boolean).join(', ') || '';
      const cleanIndustry = (v?: string | null) => (!v || /^others?$/i.test(v.trim()) || /others?\s*\(input below\)/i.test(v) ? '' : v);
      const sector =
        (/others?\s*\(input below\)/i.test(m.industryfield_of_expertise || '') && m.expertise_not_listed)
          ? m.expertise_not_listed
          : cleanIndustry(m.industryfield_of_expertise) || cleanIndustry(m.industry) || '';

      const dataCols: [string, string][] = [
        ['Location', loc || '—'],
        ['Sector', sector || '—'],
        ['Experience', m.years_of_experience ? `${m.years_of_experience} years` : '—'],
      ];
      const colW = (S - PAD * 2) / 3;
      dataCols.forEach(([label, value], i) => {
        const cx2 = PAD + i * colW;
        ctx.fillStyle = `${SLATE}66`;
        ctx.font = '700 9px monospace';
        ctx.letterSpacing = '0.1em';
        ctx.fillText(label.toUpperCase(), cx2, dataY);
        ctx.fillStyle = SLATE;
        ctx.font = '800 13px "Inter", Arial, sans-serif';
        ctx.letterSpacing = '0';
        ctx.fillText(value, cx2, dataY + 22);
      });

      // ── Divider 2 ──
      const d2Y = dataY + 44;
      ctx.strokeStyle = `${SLATE}20`;
      ctx.lineWidth = 1.5;
      ctx.beginPath(); ctx.moveTo(PAD, d2Y); ctx.lineTo(S - PAD, d2Y); ctx.stroke();

      // ── Skills chips ──
      const skills = (m.skills_separate || '').split(',').map(s => s.trim()).filter(Boolean).slice(0, 6);
      let skillsRowH = 0;
      if (skills.length) {
        const skY = d2Y + 18;
        ctx.fillStyle = `${SLATE}66`;
        ctx.font = '700 9px monospace';
        ctx.letterSpacing = '0.1em';
        ctx.fillText('SKILLS', PAD, skY);
        let sx = PAD;
        const skChipY = skY + 10;
        ctx.font = '700 11px monospace';
        ctx.letterSpacing = '0';
        skills.forEach(sk => {
          const tw = ctx.measureText(sk).width + 20;
          ctx.fillStyle = `${SLATE}12`;
          ctx.strokeStyle = `${SLATE}30`;
          ctx.lineWidth = 1;
          roundRect(ctx, sx, skChipY, tw, 22, 4);
          ctx.fill(); ctx.stroke();
          ctx.fillStyle = SLATE;
          ctx.fillText(sk, sx + 10, skChipY + 15);
          sx += tw + 6;
        });
        skillsRowH = 48;
      }

      // ── QR + footer area ──
      const footerBandY = S - 70;
      ctx.fillStyle = SLATE;
      ctx.fillRect(0, footerBandY, S, 70);

      // Open to opps badge
      if (m.open_to_opportunities === 'Yes' || m.open_to_opportunities === 'Passive') {
        ctx.fillStyle = '#16a34a';
        const badgeW = 190, badgeH = 22;
        const badgeY2 = footerBandY - skillsRowH - 44;
        roundRect(ctx, PAD, badgeY2, badgeW, badgeH, 4);
        ctx.fill();
        ctx.fillStyle = '#fff';
        ctx.font = '800 10px monospace';
        ctx.letterSpacing = '0.06em';
        ctx.fillText('✓ OPEN TO OPPORTUNITIES', PAD + 10, badgeY2 + 15);
      }

      // QR code in footer
      const qrImg = new Image();
      qrImg.onload = () => {
        const qrSize = 54;
        const qrX = PAD;
        const qrY2 = footerBandY + 8;
        ctx.drawImage(qrImg, qrX, qrY2, qrSize, qrSize);

        ctx.fillStyle = 'rgba(255,255,255,0.4)';
        ctx.font = '600 9px monospace';
        ctx.letterSpacing = '0.08em';
        ctx.fillText('web.blackprofessionals.uk  ·  MEMBER ID: ' + pNo, qrX + qrSize + 12, footerBandY + 28);
        ctx.fillStyle = 'rgba(255,255,255,0.3)';
        ctx.font = '500 9px monospace';
        ctx.fillText(profileUrl, qrX + qrSize + 12, footerBandY + 48);

        // ── Verification tick ──
        ctx.textAlign = 'right';
        ctx.fillStyle = '#22c55e';
        ctx.font = '800 10px monospace';
        ctx.letterSpacing = '0.06em';
        ctx.fillText('✓ AUTHENTICATED BPU RECORD', S - PAD, footerBandY + 38);
        ctx.textAlign = 'left';

        const link = document.createElement('a');
        link.download = `BPU-Passport-${name.replace(/\s+/g, '-')}.png`;
        link.href = canvas.toDataURL('image/png');
        link.click();
      };
      qrImg.src = qrDataUrl;
    };
    avatarImg.onerror = () => {
      // fallback: draw initials
      const avSize = 110;
      const avX = PAD;
      const avY = hH + PAD;
      ctx.fillStyle = SLATE;
      roundRect(ctx, avX, avY, avSize, avSize, 10);
      ctx.fill();
      ctx.fillStyle = '#F3ECE0';
      ctx.font = '900 42px "Inter", Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText((name[0] || '?').toUpperCase(), avX + avSize / 2, avY + avSize / 2 + 15);
      ctx.textAlign = 'left';
      // re-fire the same body
      avatarImg.dispatchEvent(new Event('load'));
    };
    const avatarSrc = m.photo_url || `https://www.gravatar.com/avatar/${encodeURIComponent(m.username)}?s=220&d=mp`;
    avatarImg.src = avatarSrc;
  });
}

function roundRect(ctx: CanvasRenderingContext2D, x: number, y: number, w: number, h: number, r: number) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.lineTo(x + w - r, y);
  ctx.arcTo(x + w, y, x + w, y + r, r);
  ctx.lineTo(x + w, y + h - r);
  ctx.arcTo(x + w, y + h, x + w - r, y + h, r);
  ctx.lineTo(x + r, y + h);
  ctx.arcTo(x, y + h, x, y + h - r, r);
  ctx.lineTo(x, y + r);
  ctx.arcTo(x, y, x + r, y, r);
  ctx.closePath();
}

/* ================================================================ */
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

  const completionPercent = useMemo(() => {
    const m = member;
    if (!m) return 0;
    let done = 0;
    if (m.photo_url) done++;
    if (m.first_name?.trim()) done++;
    if (m.last_name?.trim()) done++;
    if ((m as any).country_location?.trim()) done++;
    if ((m as any).location_city?.trim() || m.location?.trim()) done++;
    if (m.job_title?.trim()) done++;
    if ((m as any).current_employer?.trim()) done++;
    if (m.profile_headline?.trim()) done++;
    if (m.linkedin_url?.trim()) done++;
    if (m.industry?.trim()) done++;
    if ((m as any).industryfield_of_expertise?.trim()) done++;
    if ((m as any).years_of_experience?.trim()) done++;
    if (m.skills?.length) done++;
    if (m.bio?.trim()) done++;
    return Math.round((done / 14) * 100);
  }, [member]);

  useEffect(() => {
    if (initialMember) return;
    fetch(`/api/members/${encodeURIComponent(username)}`)
      .then(r => r.ok ? r.json() : null)
      .then(data => {
        if (data) {
          setMember(data);
          setTestimonials(data.testimonials ?? []);
          setEndorsements(data.endorsements ?? []);
        }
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
      .catch(() => { /* silently keep not_connected */ });
  }, [viewer, isOwner, username]);

  const openToast = (msg: string) => setToast(msg);

  const handleEndorse = async (skill: string) => {
    if (connectionState !== 'connected') {
      setShowConnect(true);
      return;
    }
    try {
      const res = await fetch('/api/member/endorse', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ to_username: username, skill }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Could not save endorsement.');
      const action: 'added' | 'removed' = data.action;
      setEndorsedSkills(prev => {
        const next = new Set(prev);
        if (action === 'added') next.add(skill); else next.delete(skill);
        return next;
      });
      setEndorsements(prev => {
        const hit = prev.find(e => e.skill === skill);
        if (hit) return prev.map(e => e.skill === skill ? { ...e, count: data.count } : e);
        return [...prev, { skill, count: data.count }];
      });
    } catch (err: unknown) {
      openToast(err instanceof Error ? err.message : 'Could not save endorsement.');
    }
  };
  const profileUrl = `https://web.blackprofessionals.uk/members/${username}`;

  /* ── Loading ── */
  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center" style={{ background: BG }}>
        <p className="text-sm font-bold text-gray-400 uppercase tracking-wider">Loading profile…</p>
      </div>
    );
  }

  /* ── Not found ── */
  if (!member) {
    return (
      <div className="min-h-screen flex flex-col items-center justify-center gap-6 p-8 text-center" style={{ background: BG }}>
        <div className="w-20 h-20 flex items-center justify-center font-black text-3xl text-white rounded"
          style={{ background: DARK, border: `4px solid ${DARK}` }}>?</div>
        <h1 className="font-black text-3xl uppercase" style={{ fontFamily: 'Inter, sans-serif' }}>Member Not Found</h1>
        <p className="text-sm font-medium text-gray-600 max-w-sm">
          The profile for <strong>@{username}</strong> does not exist or has not been made public yet.
        </p>
        <div className="flex flex-wrap gap-3 justify-center">
          <Link href="/members" className="px-6 py-3 font-black text-xs uppercase rounded text-white"
            style={{ background: DARK, border: `3px solid ${DARK}`, boxShadow: `4px 4px 0 ${DARK}` }}>
            ← Browse Directory
          </Link>
          <Link href={`/members?search=${encodeURIComponent(username)}`} className="px-6 py-3 font-black text-xs uppercase rounded"
            style={{ background: PAPER, border: `3px solid ${DARK}`, boxShadow: `4px 4px 0 ${DARK}` }}>
            Search for this member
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
  const industry =
    (/others?\s*\(input below\)/i.test(m.industryfield_of_expertise || '') && m.expertise_not_listed)
      ? m.expertise_not_listed
      : cleanIndustry(m.industryfield_of_expertise) || cleanIndustry(m.industry);
  const headline = m.profile_headline || [m.job_title, m.current_employer ? `at ${m.current_employer}` : ''].filter(Boolean).join(' · ') || industry || '';
  const memberYear = m.member_since ? new Date(m.member_since).getFullYear() : null;
  const totalVotes = m.total_endorsements ?? endorsements.reduce((s, e) => s + e.count, 0);

  /* ── dot-matrix strip style ── */
  const dotMatrix: React.CSSProperties = {
    backgroundColor: DARK,
    backgroundImage: 'radial-gradient(rgba(255,255,255,0.14) 1px, transparent 1px)',
    backgroundSize: '10px 10px',
  };

  return (
    <div className="min-h-screen flex flex-col" style={{ background: '#ffffff', fontFamily: '"Inter", sans-serif', color: DARK }}>

      <main className="max-w-[1380px] mx-auto px-4 sm:px-6 lg:px-8 py-6 w-full flex-grow">

        {/* ════════════════════════════════════════════
            IDENTITY HERO BANNER
        ════════════════════════════════════════════ */}
        <section style={{ ...brutalCard, overflow: 'hidden', marginBottom: 24 }}>

          {/* Top dark dot-matrix strip */}
          <div
            style={{ ...dotMatrix, borderBottom: `2px solid ${DARK}`, position: 'relative' }}
            className="px-5 sm:px-7 pt-4 pb-10 sm:pb-11 flex flex-wrap items-center justify-between gap-3"
          >
            <div className="flex items-center gap-2.5">
              <span className="px-2.5 py-1 rounded text-white text-[10px] font-extrabold tracking-wider uppercase border border-black"
                style={{ background: TERRA }}>
                Official BPU UK Profile
              </span>
              <span className="text-white/80 text-[11px] font-bold tracking-widest uppercase hidden sm:inline">
                · Verified Member Directory
              </span>
            </div>
            {m.open_to_opportunities && m.open_to_opportunities !== 'No' && (
              <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-white text-[10px] font-mono"
                style={{ background: 'rgba(255,255,255,0.1)' }}>
                <span className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
                OPEN TO COLLABORATION &amp; OPPORTUNITIES
              </span>
            )}
            {/* Cover photo CTA — owner only, centered in strip */}
            {isOwner && (
              <Link
                href="/profile"
                style={{ position: 'absolute', top: '50%', left: '50%', transform: 'translate(-50%,-50%)', display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 4, background: 'rgba(0,0,0,0.45)', border: '1.5px dashed rgba(255,255,255,0.4)', borderRadius: 10, padding: '8px 16px', backdropFilter: 'blur(2px)', textDecoration: 'none' }}
                title="Edit cover photo"
              >
                <svg style={{ width: 18, height: 18, color: TERRA }} fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span style={{ fontSize: 9, fontWeight: 800, letterSpacing: '0.1em', textTransform: 'uppercase', color: 'rgba(255,255,255,0.85)', whiteSpace: 'nowrap' }}>
                  {m.cover_photo_url ? 'Change cover photo' : 'Add cover photo'}
                </span>
              </Link>
            )}
          </div>

          {/* White identity area */}
          <div className="px-5 sm:px-7 pb-5 pt-0 flex flex-col lg:flex-row lg:items-end justify-between gap-5">

            {/* Left: avatar + name — pulled up with -mt-9 sm:-mt-10 */}
            <div className="flex flex-col sm:flex-row sm:items-end gap-4 -mt-9 sm:-mt-10">

              {/* Avatar */}
              <div
                className="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl overflow-hidden relative flex-shrink-0"
                style={{ background: '#D4D4D4', border: `3px solid ${DARK}`, boxShadow: `2px 2px 0 0 ${DARK}` }}
              >
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={avatarUrl(member, username)} alt={name} className="w-full h-full object-cover" />
                {isOwner ? (
                  <Link
                    href="/profile"
                    className="absolute bottom-1.5 right-1.5 w-6 h-6 rounded-full flex items-center justify-center"
                    style={{ background: TERRA, border: '2px solid #fff' }}
                    title="Edit profile photo"
                  >
                    <svg style={{ width: 11, height: 11, color: '#fff' }} fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/>
                    </svg>
                  </Link>
                ) : (
                  <span
                    className="absolute bottom-1.5 right-1.5 w-5 h-5 rounded-full flex items-center justify-center text-white text-[10px] font-black"
                    style={{ background: '#22c55e', border: `2px solid ${DARK}` }}
                  >✓</span>
                )}
              </div>

              {/* Name & meta */}
              <div className="pb-0.5">
                <div className="flex flex-wrap items-center gap-2.5">
                  <h1 className="text-2xl sm:text-3xl font-black tracking-tight uppercase leading-none" style={{ color: DARK }}>
                    {name}
                  </h1>
                  <span className="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider"
                    style={{ background: '#DCFCE7', color: '#166534', border: '1px solid rgba(22,101,52,0.3)' }}>
                    ✓ BPU Verified
                  </span>
                </div>
                <div className="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm">
                  <span className="font-bold" style={{ color: DARK }}>{headline}</span>
                  {location && (
                    <>
                      <span className="text-neutral-300 hidden sm:inline">|</span>
                      <span className="inline-flex items-center gap-1 text-neutral-600 font-mono text-xs">
                        <svg className="w-3.5 h-3.5 shrink-0" style={{ color: TERRA }} fill="currentColor" viewBox="0 0 20 20">
                          <path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd" />
                        </svg>
                        {location}
                      </span>
                    </>
                  )}
                </div>
                {(industry || m.current_employer) && (
                  <div className="mt-2 flex flex-wrap items-center gap-2">
                    {industry && (
                      <span
                        className="px-2.5 py-0.5 rounded text-white text-[10px] font-extrabold tracking-wider uppercase border border-black"
                        style={{ background: TERRA }}
                      >
                        {industry}
                      </span>
                    )}
                    {m.current_employer && (
                      <span
                        className="px-2.5 py-0.5 rounded text-[10px] font-extrabold uppercase tracking-wider"
                        style={{ background: '#DCFCE7', color: '#166534', border: '1px solid rgba(22,101,52,0.3)' }}
                      >
                        ✓ {m.current_employer}
                      </span>
                    )}
                  </div>
                )}
              </div>
            </div>

            {/* Right: stat strip + action buttons */}
            <div className="flex flex-wrap items-center gap-3 lg:justify-end">

              {/* 4-col stat strip */}
              <div
                className="grid grid-cols-4 text-center overflow-hidden"
                style={{ border: `2px solid ${DARK}`, borderRadius: 12, background: BG }}
              >
                {[
                  { label: 'Votes', val: String(totalVotes), accent: false },
                  { label: 'Exp', val: m.years_of_experience ? `${m.years_of_experience} YRS` : '—', accent: true },
                  { label: 'Joined', val: memberYear ? String(memberYear) : '—', accent: false },
                  { label: 'ID', val: pNo, accent: true },
                ].map((cell, i) => (
                  <div
                    key={cell.label}
                    className="px-3 py-1.5"
                    style={{ borderLeft: i > 0 ? `2px solid ${DARK}` : undefined }}
                  >
                    <div className="text-[9px] font-extrabold uppercase tracking-wider text-neutral-500">{cell.label}</div>
                    <div
                      className="text-xs sm:text-sm font-black font-mono"
                      style={{ color: cell.accent ? TERRA : DARK }}
                    >
                      {cell.val}
                    </div>
                  </div>
                ))}
              </div>

              {/* Action buttons */}
              <div className="flex items-center gap-2">
                {viewer && !isOwner && (
                  <>
                    {connectionState === 'not_connected' && (
                      <button
                        onClick={() => setShowConnect(true)}
                        className="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold uppercase tracking-wider"
                        style={{ background: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                      >
                        Connect
                      </button>
                    )}
                    {connectionState === 'pending' && (
                      <button
                        onClick={async () => {
                          try {
                            const res = await fetch('/api/member/connect', {
                              method: 'POST',
                              headers: { 'Content-Type': 'application/json' },
                              body: JSON.stringify({ action: 'withdraw', to_username: username }),
                            });
                            if (res.ok) { setConnectionState('not_connected'); openToast('Connection request withdrawn.'); }
                          } catch { /* ignore */ }
                        }}
                        className="px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase tracking-wider"
                        style={{ background: PAPER, color: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                      >
                        Request Sent ⏳
                      </button>
                    )}
                    {connectionState === 'pending_received' && (
                      <button
                        onClick={async () => {
                          try {
                            const res = await fetch('/api/member/connect', {
                              method: 'POST',
                              headers: { 'Content-Type': 'application/json' },
                              body: JSON.stringify({ action: 'accept', from_username: username }),
                            });
                            if (res.ok) { setConnectionState('connected'); openToast(`You are now connected with ${name}!`); }
                          } catch { /* ignore */ }
                        }}
                        className="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold uppercase tracking-wider"
                        style={{ background: '#166534', border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                      >
                        Accept Request ✓
                      </button>
                    )}
                    {connectionState === 'connected' && (
                      <>
                        <button
                          disabled
                          className="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold uppercase tracking-wider"
                          style={{ background: '#166534', border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                        >
                          Connected ✓
                        </button>
                        <button
                          onClick={() => setShowMessage(true)}
                          className="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold uppercase tracking-wider"
                          style={{ background: TERRA, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                        >
                          ✉ Message
                        </button>
                      </>
                    )}
                    {m.mentorship_status === 'Accepting Mentees' && (
                      <Link
                        href={`/paired/mentors/${m.id}`}
                        className="px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider flex items-center gap-1.5"
                        style={{ background: PAPER, color: TERRA, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                      >
                        Book Mentorship
                        <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
                          <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                          <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                        </svg>
                      </Link>
                    )}
                  </>
                )}
                {isOwner && (
                  <>
                    {completionPercent >= 100 ? (
                    <button
                      onClick={() => downloadPassport(m)}
                      className="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold uppercase tracking-wider"
                      style={{ background: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                    >
                      ↓ Passport
                    </button>
                    ) : (
                    <Link
                      href="/profile"
                      className="px-5 py-2.5 rounded-xl text-xs font-extrabold uppercase tracking-wider flex items-center gap-1.5"
                      style={{ background: '#e5e7eb', color: '#6b7280', border: `2px solid #d1d5db`, boxShadow: `2px 2px 0 #d1d5db`, cursor: 'not-allowed', pointerEvents: 'none', opacity: 0.6 }}
                      title={`Complete your profile to unlock (${completionPercent}%)`}
                    >
                      🔒 Passport
                    </Link>
                    )}
                    <Link
                      href="/profile"
                      className="px-4 py-2.5 rounded-xl text-xs font-bold uppercase tracking-wider"
                      style={{ background: PAPER, color: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                    >
                      ✏ Edit
                    </Link>
                  </>
                )}
                {/* Share button */}
                <button
                  onClick={() => setShowShare(true)}
                  className="p-2.5 rounded-xl"
                  title="Share Profile"
                  style={{ background: PAPER, color: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                >
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth={2.2} viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </section>

        {/* ════════════════════════════════════════════
            12-COL BENTO GRID
        ════════════════════════════════════════════ */}
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

          {/* ══ LEFT MAIN COLUMN (8 cols) ══ */}
          <div className="lg:col-span-8 flex flex-col gap-6">

            {/* ABOUT & EXECUTIVE SUMMARY */}
            {m.user_bio && (
              <section style={{ ...brutalCard, padding: '20px 24px' }}>
                <div className="flex items-center justify-between gap-2 pb-3 mb-4" style={{ borderBottom: `2px solid ${DARK}` }}>
                  <h2 className="text-xs font-black uppercase tracking-widest flex items-center gap-2" style={{ color: DARK }}>
                    <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                    About &amp; Executive Summary
                  </h2>
                  <div className="flex items-center gap-2">
                    {m.years_of_experience && (
                      <span className="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider"
                        style={{ background: '#FFEDD5', color: '#9A3412' }}>
                        ⏱ {m.years_of_experience} Yrs Exp
                      </span>
                    )}
                    {location && (
                      <span className="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider hidden sm:inline-block"
                        style={{ background: '#DCFCE7', color: '#166534' }}>
                        {location}
                      </span>
                    )}
                  </div>
                </div>

                <p className="text-sm leading-relaxed text-neutral-800" style={{ fontSize: 15 }}>{m.user_bio}</p>

                {/* Focus highlights */}
                <div className="mt-4 pt-4 grid grid-cols-2 sm:grid-cols-4 gap-3" style={{ borderTop: '1px solid #e5e7eb' }}>
                  {[
                    { label: 'Primary Craft', val: m.job_title },
                    { label: 'Operating Style', val: industry },
                    { label: 'Region', val: [m.where_in_the_uk, m.country_location !== 'United Kingdom' ? m.country_location : undefined].filter(Boolean).join(' · ') || m.location_city },
                    { label: 'Availability', val: m.open_to_opportunities && m.open_to_opportunities !== 'No' ? m.open_to_opportunities : undefined },
                  ].map(({ label, val }) => val ? (
                    <div key={label} className="p-2.5 rounded-lg" style={{ background: BG, border: '1px solid #d1d5db' }}>
                      <div className="text-[10px] font-bold uppercase text-neutral-500">{label}</div>
                      <div className="text-xs font-extrabold mt-0.5" style={{ color: label === 'Availability' ? TERRA : DARK }}>{val}</div>
                    </div>
                  ) : null)}
                </div>
              </section>
            )}

            {/* VERIFIED BADGES & SKILLS */}
            {skills.length > 0 && (
              <section style={{ ...brutalCard, padding: '20px 24px' }}>
                <div className="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4" style={{ borderBottom: `2px solid ${DARK}` }}>
                  <h2 className="text-xs font-black uppercase tracking-widest flex items-center gap-2" style={{ color: DARK }}>
                    <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                    Verified Badges &amp; Skills
                  </h2>
                  <span className="text-[11px] font-mono font-bold text-neutral-500">{skills.length} CAPABILITIES</span>
                </div>

                {/* Skill pills */}
                <div className="flex flex-wrap gap-2 mb-6">
                  {skills.map(s => (
                    <span key={s} style={{ ...brutalPill, padding: '6px 12px', fontSize: 12, fontWeight: 700, color: DARK }}>
                      {s}
                    </span>
                  ))}
                </div>

                {/* Endorsement grid */}
                {endorsements.length > 0 && (
                  <div style={{ borderTop: '1px solid #e5e7eb', paddingTop: 16 }}>
                    <div className="flex items-center justify-between mb-3">
                      <h3 className="text-[11px] font-black uppercase tracking-wider text-neutral-600">Top Endorsed Competencies</h3>
                      <span className="text-[11px] font-mono font-bold" style={{ color: TERRA }}>PEER VOTING</span>
                    </div>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                      {endorsements.slice(0, 6).map(e => (
                        <div key={e.skill} className="flex items-center justify-between p-3 rounded-xl"
                          style={{ background: BG, border: '1px solid #e5e7eb' }}>
                          <span className="text-[11px] font-black uppercase" style={{ color: DARK }}>{e.skill}</span>
                          <div className="flex items-center gap-2">
                            <span className="text-xs font-mono font-bold" style={{ color: TERRA }}>{e.count}</span>
                            {viewer && !isOwner && (
                              <button
                                onClick={() => handleEndorse(e.skill)}
                                className="px-2 py-0.5 rounded text-[10px] font-extrabold"
                                style={{
                                  background: endorsedSkills.has(e.skill) ? TERRA : PAPER,
                                  color: endorsedSkills.has(e.skill) ? '#fff' : DARK,
                                  border: `1px solid ${endorsedSkills.has(e.skill) ? TERRA : DARK}`,
                                }}
                              >
                                {endorsedSkills.has(e.skill) ? '✓ Endorsed' : '+Endorse'}
                              </button>
                            )}
                          </div>
                        </div>
                      ))}
                    </div>
                    {/* Also show top-skills from skills_separate that have no endorsement yet */}
                    {topSkills.filter(s => !endorsements.find(e => e.skill.toLowerCase() === s.toLowerCase())).length > 0 && viewer && !isOwner && (
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-3.5 mt-3.5">
                        {topSkills.filter(s => !endorsements.find(e => e.skill.toLowerCase() === s.toLowerCase())).map(s => (
                          <div key={s} className="flex items-center justify-between p-3 rounded-xl"
                            style={{ background: BG, border: '1px solid #e5e7eb' }}>
                            <span className="text-[11px] font-black uppercase" style={{ color: DARK }}>{s}</span>
                            <div className="flex items-center gap-2">
                              <span className="text-xs font-mono font-bold" style={{ color: TERRA }}>0</span>
                              <button
                                onClick={() => handleEndorse(s)}
                                className="px-2 py-0.5 rounded text-[10px] font-extrabold"
                                style={{ background: PAPER, color: DARK, border: `1px solid ${DARK}` }}
                              >
                                +Endorse
                              </button>
                            </div>
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                )}
              </section>
            )}

            {/* WORK EXPERIENCE */}
            {(m.experiences?.length ?? 0) > 0 && (
              <section style={{ ...brutalCard, padding: '20px 24px' }}>
                <div className="flex items-center justify-between gap-2 pb-3 mb-4" style={{ borderBottom: `2px solid ${DARK}` }}>
                  <h2 className="text-xs font-black uppercase tracking-widest flex items-center gap-2" style={{ color: DARK }}>
                    <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                    Work Experience
                  </h2>
                  <span className="text-[11px] font-mono font-bold text-neutral-500">{m.experiences!.length} ROLE{m.experiences!.length !== 1 ? 'S' : ''}</span>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  {m.experiences!.map((exp, i) => (
                    <div key={i} className="p-4 rounded-xl" style={{ border: `2px solid ${DARK}`, background: BG }}>
                      <div className="flex items-center justify-between gap-2 mb-2">
                        <span className="text-[10px] font-mono font-bold uppercase" style={{ color: TERRA }}>
                          {exp.start_date || ''}{exp.start_date && (exp.end_date || exp.is_current) ? ' – ' : ''}{exp.is_current ? 'Present' : exp.end_date || ''}
                        </span>
                        <span
                          className="w-6 h-6 rounded-full flex items-center justify-center text-white text-[11px] font-black"
                          style={{ background: TERRA, border: `1px solid ${DARK}` }}
                        >
                          {i + 1}
                        </span>
                      </div>
                      <h3 className="text-base font-black uppercase tracking-tight" style={{ color: DARK }}>{exp.title}</h3>
                      <div className="text-xs font-bold text-neutral-700 mb-2">{exp.company}</div>
                      {exp.description && <p className="text-xs text-neutral-600 leading-relaxed">{exp.description}</p>}
                    </div>
                  ))}
                </div>
              </section>
            )}

            {/* EDUCATION */}
            {(m.educations?.length ?? 0) > 0 && (
              <section style={{ ...brutalCard, padding: '20px 24px' }}>
                <div className="flex items-center justify-between gap-2 pb-3 mb-4" style={{ borderBottom: `2px solid ${DARK}` }}>
                  <h2 className="text-xs font-black uppercase tracking-widest flex items-center gap-2" style={{ color: DARK }}>
                    <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                    Education
                  </h2>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  {m.educations!.map((edu, i) => (
                    <div key={i} className="p-4 rounded-xl" style={{ border: `2px solid ${DARK}`, background: BG }}>
                      <span className="text-[10px] font-mono font-bold uppercase block mb-1" style={{ color: TERRA }}>
                        {edu.start_year || ''}{edu.start_year && edu.end_year ? ' – ' : ''}{edu.end_year || ''}
                      </span>
                      <h3 className="text-sm font-black uppercase tracking-tight" style={{ color: DARK }}>
                        {[edu.degree, edu.field_of_study].filter(Boolean).join(', ')}
                      </h3>
                      <div className="text-xs font-bold text-neutral-600">{edu.institution}</div>
                    </div>
                  ))}
                </div>
                {(m.certifications?.length ?? 0) > 0 && (
                  <div className="mt-4 pt-4 space-y-2" style={{ borderTop: '1px solid #e5e7eb' }}>
                    <span className="text-[10px] font-bold uppercase font-mono text-neutral-500 block">Certifications</span>
                    {m.certifications!.map((cert, i) => (
                      <div key={i} className="flex items-start gap-2 text-sm">
                        <span style={{ color: TERRA }} className="mt-0.5">✓</span>
                        <span>
                          <span className="font-bold">{cert.name}</span>
                          {cert.issuer && <span className="text-gray-500"> — {cert.issuer}</span>}
                          {cert.year && <span className="text-gray-400"> ({cert.year})</span>}
                        </span>
                      </div>
                    ))}
                  </div>
                )}
              </section>
            )}

            {/* RECOMMENDATIONS */}
            <section style={{ ...brutalCard, padding: '20px 24px' }}>
              <div className="flex items-center justify-between gap-2 pb-3 mb-4" style={{ borderBottom: `2px solid ${DARK}` }}>
                <h2 className="text-xs font-black uppercase tracking-widest flex items-center gap-2" style={{ color: DARK }}>
                  <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                  Recommendations
                </h2>
                <div className="flex items-center gap-2">
                  <span className="px-2 py-0.5 rounded font-mono text-[10px] font-bold"
                    style={{ background: '#f5f5f5', border: `1px solid ${DARK}` }}>
                    {testimonials.length}
                  </span>
                  {viewer && !isOwner && connectionState === 'connected' && (
                    <button
                      onClick={() => setShowRecommendation(true)}
                      className="font-mono font-extrabold text-[10px] uppercase px-3 py-1"
                      style={{ border: `1.5px solid ${TERRA}`, color: TERRA, background: 'transparent', borderRadius: 6 }}
                    >
                      + Write
                    </button>
                  )}
                </div>
              </div>
              {testimonials.length === 0 ? (
                <div className="py-8 text-center space-y-3">
                  <p className="font-mono text-xs text-gray-500 uppercase">No recommendations yet.</p>
                  {viewer && !isOwner && connectionState === 'connected' && (
                    <button
                      onClick={() => setShowRecommendation(true)}
                      className="font-black text-xs uppercase px-4 py-2 rounded text-white mt-2"
                      style={{ background: TERRA, border: `2px solid ${DARK}`, boxShadow: `3px 3px 0 ${DARK}` }}
                    >
                      Be the first to recommend {name.split(' ')[0]}
                    </button>
                  )}
                  {viewer && !isOwner && connectionState !== 'connected' && (
                    <button
                      onClick={() => setShowConnect(true)}
                      className="font-black text-xs uppercase px-4 py-2 rounded mt-2"
                      style={{ background: PAPER, border: `2px solid ${DARK}`, boxShadow: `3px 3px 0 ${DARK}`, color: DARK }}
                    >
                      Connect to write a recommendation
                    </button>
                  )}
                </div>
              ) : (
                <div className="space-y-4">
                  {testimonials.map((t, i) => (
                    <div key={i} className="p-5 rounded-xl relative space-y-2"
                      style={{ background: BG, border: `1px solid #e5e7eb` }}>
                      <span className="absolute top-3 right-4 font-black text-3xl opacity-25" style={{ color: TERRA }}>&ldquo;</span>
                      <p className="text-sm font-medium text-gray-800 italic leading-relaxed">&ldquo;{t.quote}&rdquo;</p>
                      <div className="flex items-center gap-2 pt-2" style={{ borderTop: '1px solid #e5e7eb' }}>
                        <div className="w-7 h-7 flex items-center justify-center font-black text-xs text-white rounded"
                          style={{ background: DARK, border: `1px solid ${DARK}` }}>
                          {t.author.charAt(0)}
                        </div>
                        <div>
                          <span className="font-black text-xs uppercase block">{t.author}</span>
                          <span className="font-mono text-[9px] font-bold text-gray-500 uppercase block">{t.role}</span>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              )}
            </section>

          </div>{/* end left col */}

          {/* ══ RIGHT STICKY SIDEBAR (4 cols) ══ */}
          <aside className="lg:col-span-4 flex flex-col gap-6 lg:sticky lg:top-20">

            {/* BPU DIGITAL PASSPORT */}
            <section style={{ borderRadius: 16, background: DARK, color: PAPER, border: `2px solid ${DARK}`, boxShadow: `4px 4px 0 0 ${DARK}`, padding: 20 }}>
              <div className="flex items-start justify-between gap-2 mb-4 pb-4" style={{ borderBottom: '1px solid rgba(255,255,255,0.15)' }}>
                <div>
                  <div className="text-[10px] font-extrabold uppercase tracking-widest" style={{ color: TERRA }}>BPU Identity System</div>
                  <h2 className="text-base font-black uppercase tracking-tight text-white mt-0.5">Digital Passport Pass</h2>
                </div>
                <div className="w-8 h-8 rounded-lg flex items-center justify-center" style={{ background: 'rgba(255,255,255,0.1)', border: '1px solid rgba(255,255,255,0.15)', color: TERRA }}>
                  <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fillRule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clipRule="evenodd"/>
                  </svg>
                </div>
              </div>
              <div className="p-4 rounded-xl text-center space-y-2" style={{ background: PAPER, color: DARK, border: `2px solid ${DARK}` }}>
                <div className="w-28 h-28 mx-auto p-1.5 flex items-center justify-center" style={{ border: `2px solid ${DARK}`, borderRadius: 8, background: '#fff' }}>
                  <QRCode value={profileUrl} size={100} fgColor={DARK} bgColor="#ffffff" />
                </div>
                <div className="font-mono text-xs font-black tracking-wider" style={{ color: TERRA }}>{pNo}</div>
                <div className="text-[9px] font-bold uppercase tracking-widest text-neutral-500">Scan with mobile camera to verify</div>
              </div>
              <button
                onClick={() => setShowPassport(true)}
                className="mt-4 w-full py-2.5 px-4 rounded-xl text-white text-xs font-black uppercase tracking-wider flex items-center justify-center gap-2"
                style={{ background: TERRA, border: `1px solid #000`, boxShadow: `2px 2px 0 ${DARK}` }}
              >
                <span>Expand Official Passport Card</span>
                <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" strokeWidth={2.5} viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
              </button>
              {isOwner && (
                completionPercent >= 100 ? (
                <button
                  onClick={() => downloadPassport(m)}
                  className="mt-2 w-full py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider"
                  style={{ background: PAPER, color: DARK, border: `1px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
                >
                  ↓ Download Passport PNG
                </button>
                ) : (
                <Link
                  href="/profile"
                  className="mt-2 w-full py-2.5 px-4 rounded-xl text-xs font-black uppercase tracking-wider flex items-center justify-center gap-1.5"
                  style={{ background: '#f3f4f6', color: '#9ca3af', border: `1px solid #d1d5db`, boxShadow: `2px 2px 0 #d1d5db` }}
                  title="Complete your profile to unlock passport download"
                >
                  🔒 Complete profile to download ({completionPercent}%)
                </Link>
                )
              )}
            </section>

            {/* VERIFICATION & ENGAGEMENT */}
            <section style={{ ...brutalCard, padding: 20 }}>
              <div className="flex items-center justify-between pb-2.5 mb-3" style={{ borderBottom: `2px solid ${DARK}` }}>
                <h2 className="text-xs font-black uppercase tracking-widest" style={{ color: DARK }}>Verification &amp; Engagement</h2>
                <span className="w-2 h-2 rounded-full" style={{ background: '#22c55e' }} />
              </div>
              <dl className="space-y-2.5 text-xs">
                <div className="flex items-center justify-between py-1" style={{ borderBottom: '1px solid #e5e7eb' }}>
                  <dt className="font-bold text-neutral-500 uppercase text-[10px]">Membership Tier</dt>
                  <dd className="font-extrabold" style={{ color: DARK }}>{status}</dd>
                </div>
                {m.member_since && (
                  <div className="flex items-center justify-between py-1" style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <dt className="font-bold text-neutral-500 uppercase text-[10px]">Member Since</dt>
                    <dd className="font-mono font-bold" style={{ color: DARK }}>{m.member_since}</dd>
                  </div>
                )}
                {industry && (
                  <div className="flex items-center justify-between py-1" style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <dt className="font-bold text-neutral-500 uppercase text-[10px]">Primary Sector</dt>
                    <dd className="font-extrabold text-right" style={{ color: DARK, maxWidth: '55%' }}>{industry}</dd>
                  </div>
                )}
                {m.mentorship_status && (
                  <div className="flex items-center justify-between py-1" style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <dt className="font-bold text-neutral-500 uppercase text-[10px]">Mentorship</dt>
                    <dd>
                      <span className="px-2 py-0.5 rounded text-[10px] font-extrabold"
                        style={{
                          background: m.mentorship_status === 'Accepting Mentees' ? '#dcfce7' : m.mentorship_status === 'Active Mentor' ? '#dbeafe' : BG,
                          color: m.mentorship_status === 'Accepting Mentees' ? '#166534' : m.mentorship_status === 'Active Mentor' ? '#1e40af' : DARK,
                          border: `1px solid ${m.mentorship_status === 'Accepting Mentees' ? '#86efac' : m.mentorship_status === 'Active Mentor' ? '#93c5fd' : DARK}`,
                        }}>
                        {m.mentorship_status}
                      </span>
                    </dd>
                  </div>
                )}
                {m.placement_scheme && (
                  <div className="flex items-center justify-between py-1" style={{ borderBottom: '1px solid #e5e7eb' }}>
                    <dt className="font-bold text-neutral-500 uppercase text-[10px]">Placement</dt>
                    <dd className="font-extrabold" style={{ color: TERRA }}>{m.placement_scheme}</dd>
                  </div>
                )}
                {m.open_to_opportunities && m.open_to_opportunities !== 'No' && (
                  <div className="flex items-center justify-between py-1">
                    <dt className="font-bold text-neutral-500 uppercase text-[10px]">Open To</dt>
                    <dd className="font-extrabold" style={{ color: TERRA }}>{m.open_to_opportunities}</dd>
                  </div>
                )}
              </dl>
            </section>

            {/* LinkedIn */}
            {m.linkedin_url && (
              <section style={{ ...brutalCard, padding: 20 }}>
                <h3 className="font-black text-sm uppercase mb-3" style={{ color: DARK }}>Connect Elsewhere</h3>
                <a
                  href={m.linkedin_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="flex items-center gap-3 p-3 rounded-xl font-bold text-sm"
                  style={{ background: BG, border: `1.5px solid ${DARK}` }}
                >
                  <span className="w-8 h-8 flex items-center justify-center rounded text-white font-black text-xs" style={{ background: '#0077B5' }}>in</span>
                  LinkedIn Profile
                  <svg style={{ marginLeft: 'auto' }} width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    <polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>
                  </svg>
                </a>
              </section>
            )}

          </aside>
        </div>
      </main>



      {/* ── Modals ── */}

      {/* Message modal */}
      <Modal id="modal-message" open={showMessage} onClose={() => { setShowMessage(false); setMsgError(null); }}>
        <ModalHeader title="Direct BPU Network Message" onClose={() => { setShowMessage(false); setMsgError(null); }} />
        <form
          onSubmit={async e => {
            e.preventDefault();
            setMsgSending(true);
            setMsgError(null);
            try {
              const res = await fetch('/api/member/message', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ to_username: username, subject: msgSubject, message: msgText }),
              });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Message could not be sent.');
              setShowMessage(false);
              setMsgText('');
              setMsgSubject('');
              openToast(`Message sent to ${name}!`);
            } catch (err: unknown) {
              setMsgError(err instanceof Error ? err.message : 'Could not send message.');
            } finally {
              setMsgSending(false);
            }
          }}
          className="p-6 space-y-4"
        >
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Recipient</label>
            <input readOnly value={name} className="w-full p-2.5 rounded font-bold text-xs" style={{ border: `3px solid ${BORDER}`, background: `${PAPER}80` }} />
          </div>
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Subject <span style={{ color: OCHRE }}>*</span></label>
            <input required value={msgSubject} onChange={e => setMsgSubject(e.target.value)} placeholder="e.g. Collaboration Opportunity" className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
          </div>
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Message <span style={{ color: OCHRE }}>*</span></label>
            <textarea required rows={4} value={msgText} onChange={e => setMsgText(e.target.value)} placeholder="Type your message…" className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
          </div>
          {msgError && <p className="text-xs font-bold text-red-600">{msgError}</p>}
          <div className="flex justify-end gap-2 pt-2">
            <button type="button" onClick={() => { setShowMessage(false); setMsgError(null); }} className="px-4 py-2 rounded font-black text-xs uppercase" style={{ border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>Cancel</button>
            <button type="submit" disabled={msgSending} className="px-6 py-2 rounded font-black text-xs uppercase text-white" style={{ background: OCHRE, border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif', opacity: msgSending ? 0.7 : 1 }}>
              {msgSending ? 'Sending…' : 'Send'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Passport verify modal */}
      <Modal id="modal-passport" open={showPassport} onClose={() => setShowPassport(false)}>
        <ModalHeader title="Verified Credential Scanner" onClose={() => setShowPassport(false)} />
        <div className="p-4 space-y-4">
          <div className="rounded-xl overflow-hidden" style={{ background: PAPER, color: SLATE, border: `4px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>
            <div className="flex justify-between items-center px-5 py-3" style={{ borderBottom: `2px solid ${BORDER}` }}>
              <div className="flex items-center gap-2.5">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src="/images/bpu-logo.png" alt="Black Professionals UK" className="h-7 w-auto" />
                <span className="font-mono font-bold text-[10px] uppercase tracking-widest" style={{ color: `${SLATE}88` }}>VERIFIED DIGITAL PASSPORT</span>
              </div>
              <span className="font-mono font-extrabold text-[11px] px-2.5 py-1 rounded text-white" style={{ background: OCHRE, border: `1px solid ${BORDER}` }}>{pNo}</span>
            </div>
            <div className="p-5 grid grid-cols-12 gap-4 items-center">
              <div className="col-span-4">
                <div className="aspect-square rounded overflow-hidden" style={{ border: `2px solid ${BORDER}` }}>
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={avatarUrl(member, username)} alt={name} className="w-full h-full object-cover" />
                </div>
              </div>
              <div className="col-span-8 space-y-1.5">
                <span className="inline-block font-mono font-extrabold text-[10px] uppercase px-2 py-0.5 rounded text-white" style={{ background: OCHRE, border: `1px solid ${BORDER}` }}>{status}</span>
                <h2 className="font-black text-xl uppercase tracking-tight leading-none">{name}</h2>
                <p className="font-bold text-sm leading-snug" style={{ color: `${SLATE}88` }}>
                  {m.job_title}{m.current_employer ? <span> · {m.current_employer}</span> : null}
                </p>
                {m.profile_headline && (
                  <p className="text-xs italic leading-snug" style={{ color: `${SLATE}88` }}>&ldquo;{m.profile_headline}&rdquo;</p>
                )}
                <div className="pt-1.5 text-[11px] space-y-0.5" style={{ borderTop: `1px solid ${BORDER}40`, fontFamily: 'monospace' }}>
                  {location && <div><span style={{ color: `${SLATE}66` }}>LOC: </span><strong>{location}</strong></div>}
                  {industry && <div><span style={{ color: `${SLATE}66` }}>SEC: </span><strong>{industry}</strong></div>}
                </div>
              </div>
            </div>
            {topSkills.length > 0 && (
              <div className="px-5 pb-4 space-y-1.5">
                <span className="font-mono text-[9px] font-bold uppercase block" style={{ color: `${SLATE}66` }}>VERIFIED SKILLS & ROLES:</span>
                <div className="flex flex-wrap gap-1.5">
                  {topSkills.slice(0, 4).map(b => (
                    <span key={b} className="font-mono text-[10px] font-bold px-2 py-0.5 rounded" style={{ border: `1px solid ${BORDER}`, background: 'rgba(0,0,0,0.05)' }}>{b}</span>
                  ))}
                </div>
              </div>
            )}
            <div className="px-5 pt-4 pb-5 flex justify-between items-end gap-4" style={{ borderTop: `2px solid ${BORDER}` }}>
              <div className="space-y-1">
                {(m.years_of_experience || (m.certifications?.length ?? 0) > 0) && (
                  <>
                    <span className="font-mono text-[9px] font-bold uppercase block" style={{ color: `${SLATE}66` }}>VERIFIED IMPACT:</span>
                    <p className="font-black text-xs leading-tight">
                      {[
                        m.years_of_experience ? `${m.years_of_experience} Yr${Number(m.years_of_experience) !== 1 ? 's' : ''} Exp` : null,
                        (m.certifications?.length ?? 0) > 0 ? `${m.certifications!.length} Cert${m.certifications!.length !== 1 ? 's' : ''}` : null,
                      ].filter(Boolean).join(' • ')}
                    </p>
                  </>
                )}
                <div className="flex items-center gap-1 font-mono text-[9px] font-bold pt-1" style={{ color: '#166534' }}>✓ AUTHENTICATED BPU UNITED KINGDOM RECORD</div>
              </div>
              <div className="flex-shrink-0 text-center">
                <div className="w-14 h-14 p-1 flex items-center justify-center" style={{ background: '#fff', border: `1px solid ${BORDER}` }}>
                  <QRCode value={profileUrl} size={48} fgColor={SLATE} bgColor="#ffffff" />
                </div>
                <span className="font-mono text-[8px] font-bold uppercase block mt-0.5" style={{ color: `${SLATE}66` }}>VERIFY</span>
              </div>
            </div>
          </div>
          <div className="flex gap-2">
            <button onClick={() => { navigator.clipboard?.writeText(profileUrl); openToast('Profile link copied!'); setShowPassport(false); }}
              className="flex-1 py-2.5 rounded font-black text-xs uppercase" style={{ background: '#fff', border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>
              Copy Profile Link
            </button>
            <button onClick={() => setShowPassport(false)}
              className="flex-1 py-2.5 rounded font-black text-xs uppercase text-white" style={{ background: SLATE, border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>
              Close
            </button>
          </div>
        </div>
      </Modal>

      {/* Share modal */}
      <Modal id="modal-share" open={showShare} onClose={() => setShowShare(false)}>
        <ModalHeader title="Share Member Profile" onClose={() => setShowShare(false)} />
        <div className="p-6 space-y-4">
          <p className="text-xs font-medium text-gray-600">Share this verified BPU member profile across professional networks.</p>
          <div className="p-3 rounded flex justify-between items-center" style={{ background: PAPER, border: `3px solid ${BORDER}`, fontFamily: 'monospace', fontSize: '12px' }}>
            <span className="truncate pr-2">{profileUrl}</span>
            <button onClick={() => { navigator.clipboard?.writeText(profileUrl); openToast('Copied!'); setShowShare(false); }}
              className="px-3 py-1 rounded text-[10px] uppercase font-bold text-white flex-shrink-0" style={{ background: SLATE }}>Copy</button>
          </div>
          <div className="flex justify-end">
            <button onClick={() => setShowShare(false)} className="px-4 py-2 rounded font-black text-xs uppercase" style={{ border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>Close</button>
          </div>
        </div>
      </Modal>

      {/* Connect modal */}
      <Modal id="modal-connect" open={showConnect} onClose={() => setShowConnect(false)}>
        <ModalHeader title="BPU Network Connection Request" onClose={() => setShowConnect(false)} />
        <form
          onSubmit={async e => {
            e.preventDefault();
            setConnectSubmitting(true);
            try {
              const res = await fetch('/api/member/connect', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'send', to_username: username, context: connectContext, note: connectNote }),
              });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Could not send connection request.');
              setShowConnect(false);
              setConnectContext('Peer Professional');
              setConnectNote('');
              setConnectionState('pending');
              openToast(`Connection request sent to ${name}!`);
            } catch (err: unknown) {
              openToast(err instanceof Error ? err.message : 'Could not send connection request.');
            } finally {
              setConnectSubmitting(false);
            }
          }}
          className="p-6 space-y-4"
        >
          <div className="p-3 rounded flex items-center gap-3 text-xs font-medium" style={{ background: `${PAPER}80`, border: `1px solid ${BORDER}` }}>
            <div className="w-10 h-10 rounded-xl overflow-hidden flex-shrink-0" style={{ border: `2px solid ${BORDER}` }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={avatarUrl(member, username)} alt={name} className="w-full h-full object-cover" />
            </div>
            <div>
              <span className="font-black text-xs uppercase block">{name}</span>
              <span className="text-gray-600 block leading-tight">{m.job_title || industry || 'BPU Member'}</span>
            </div>
          </div>
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>How do you know each other? <span style={{ color: OCHRE }}>*</span></label>
            <select required value={connectContext} onChange={e => setConnectContext(e.target.value)} className="w-full p-2.5 rounded font-medium text-xs bg-white focus:outline-none" style={{ border: `3px solid ${BORDER}` }}>
              <option value="Peer Professional">Peer / Industry Professional</option>
              <option value="Seeking Mentorship">Seeking Career Guidance / Mentorship</option>
              <option value="Recruiter / Hiring Lead">Recruiter / Employer Representative</option>
              <option value="Colleague / Placement Alumni">Colleague / Placement Alumni</option>
            </select>
          </div>
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Personal Note <span className="text-gray-400 normal-case font-medium">(optional but recommended)</span></label>
            <textarea rows={3} value={connectNote} onChange={e => setConnectNote(e.target.value)}
              placeholder={`Hi ${name.split(' ')[0]}, I'd love to connect with you on BPU…`}
              className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <button type="button" onClick={() => setShowConnect(false)} className="px-4 py-2 rounded font-black text-xs uppercase" style={{ border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>Cancel</button>
            <button type="submit" disabled={connectSubmitting} className="px-6 py-2 rounded font-black text-xs uppercase text-white"
              style={{ background: SLATE, border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif', opacity: connectSubmitting ? 0.7 : 1 }}>
              {connectSubmitting ? 'Sending…' : 'Send Invitation'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Recommendation modal */}
      <Modal id="modal-recommendation" open={showRecommendation} onClose={() => { setShowRecommendation(false); setRecError(null); }}>
        <ModalHeader title="Write a Recommendation" onClose={() => { setShowRecommendation(false); setRecError(null); }} />
        <form
          onSubmit={async e => {
            e.preventDefault();
            setRecSubmitting(true);
            setRecError(null);
            try {
              const res = await fetch('/api/member/testimonial', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ to_username: username, quote: recText, author_name: recAuthor, role: recRole }),
              });
              const data = await res.json();
              if (!res.ok) throw new Error(data.error || 'Could not save recommendation.');
              setTestimonials(prev => [...prev, { quote: recText, author: recAuthor, role: recRole }]);
              setShowRecommendation(false);
              setRecText('');
              setRecRole('');
              openToast('Your recommendation has been published!');
            } catch (err: unknown) {
              setRecError(err instanceof Error ? err.message : 'Could not submit recommendation.');
            } finally {
              setRecSubmitting(false);
            }
          }}
          className="p-6 space-y-4"
        >
          <div className="p-3 rounded text-xs font-medium" style={{ background: `${PAPER}80`, border: `1px solid ${BORDER}` }}>
            You are writing a recommendation for <strong>{name}</strong>. It will appear on their public profile immediately.
          </div>
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Your name <span style={{ color: OCHRE }}>*</span></label>
              <input required value={recAuthor} onChange={e => setRecAuthor(e.target.value)} placeholder="Your full name" className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
            </div>
            <div>
              <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Your title &amp; org</label>
              <input value={recRole} onChange={e => setRecRole(e.target.value)} placeholder="e.g. Senior Engineer at HSBC" className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
            </div>
          </div>
          <div>
            <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Inter, sans-serif' }}>Recommendation <span style={{ color: OCHRE }}>*</span></label>
            <textarea required rows={5} value={recText} onChange={e => setRecText(e.target.value)}
              placeholder={`Share how you know ${name.split(' ')[0]} and what makes them stand out professionally…`}
              className="w-full p-2.5 rounded font-medium text-xs focus:outline-none" style={{ border: `3px solid ${BORDER}` }} />
            <p className="text-[10px] text-gray-500 mt-1 font-mono uppercase">Minimum 50 characters. Be specific — great recommendations mention impact.</p>
          </div>
          {recError && <p className="text-xs font-bold text-red-600">{recError}</p>}
          <div className="flex justify-end gap-2 pt-2">
            <button type="button" onClick={() => { setShowRecommendation(false); setRecError(null); }} className="px-4 py-2 rounded font-black text-xs uppercase" style={{ border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif' }}>Cancel</button>
            <button type="submit" disabled={recSubmitting || recText.length < 50} className="px-6 py-2 rounded font-black text-xs uppercase text-white"
              style={{ background: OCHRE, border: `3px solid ${BORDER}`, fontFamily: 'Inter, sans-serif', opacity: (recSubmitting || recText.length < 50) ? 0.6 : 1 }}>
              {recSubmitting ? 'Publishing…' : 'Publish Recommendation'}
            </button>
          </div>
        </form>
      </Modal>

      {/* Toast */}
      {toast && <Toast msg={toast} onClose={() => setToast(null)} />}
    </div>
  );
}
