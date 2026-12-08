'use client';

import React, { useRef } from 'react';
import { BPUUser } from '@/lib/auth';
import QRCode from '@/components/QRCode';

interface Props {
  user: BPUUser;
  completionPercent: number;
  missingFields: string[];
}

type Theme = 'paper' | 'dark' | 'emerald' | 'ochre';

const THEMES: Record<Theme, { bg: string; text: string; border: string; sub: string }> = {
  paper:   { bg: '#F3ECE0', text: '#111317', border: '#1E2229', sub: 'rgba(17,19,23,0.55)' },
  dark:    { bg: '#111317', text: '#F3ECE0', border: '#F3ECE0', sub: 'rgba(243,236,224,0.55)' },
  emerald: { bg: '#0A3925', text: '#F3ECE0', border: '#F3ECE0', sub: 'rgba(243,236,224,0.55)' },
  ochre:   { bg: '#C5491F', text: '#FFFFFF', border: '#1E2229', sub: 'rgba(255,255,255,0.65)' },
};

const ACCENT = '#C8102E';   // BPU red

function derivePassportStatus(user: BPUUser): string {
  if (user.roles?.includes('bpu_mentor') || user.roles?.includes('mentor')) return 'ALUMNI MENTOR';
  if (user.is_pro) return 'PRO MEMBER';
  return 'VERIFIED MEMBER';
}


export default function PassportCard({ user, completionPercent, missingFields }: Props) {
  const [theme, setTheme] = React.useState<Theme>('paper');
  const [copied, setCopied] = React.useState(false);
  const cardRef = useRef<HTMLDivElement>(null);

  const p = user.profile;
  const t = THEMES[theme];
  const status = derivePassportStatus(user);
  const name = [p.first_name, p.last_name].filter(Boolean).join(' ') || user.display_name || 'Your Name';
  const title = p.job_title || 'Add your job title';
  const employer = p.current_employer ? `at ${p.current_employer}` : '';
  const location = [p.location_city, p.where_in_the_uk].filter(Boolean).join(', ') || 'Location';
  const sector = p.industry || 'Industry';
  const badges = (p.skills_separate || '').split(',').map(s => s.trim()).filter(Boolean).slice(0, 4);
  const topCert = user.certifications?.[0]?.name;
  if (topCert && badges.length < 4 && !badges.includes(topCert)) badges.push(topCert);

  const yoe = p.years_of_experience;
  const certCount = user.certifications?.length ?? 0;
  const impact = [
    yoe ? `${yoe} Yr${Number(yoe) !== 1 ? 's' : ''} Experience` : null,
    certCount > 0 ? `${certCount} Certification${certCount > 1 ? 's' : ''}` : null,
  ].filter(Boolean).join(' • ') || 'Add experience details';

  const passportNo = `BPU-${String(user.id).slice(-4).padStart(4, '0')}`;
  const profileUrl = `https://web.blackprofessionals.uk/members/${user.username}`;
  const gravatarUrl = user.photo_url || `https://www.gravatar.com/avatar/${encodeURIComponent(user.email)}?s=300&d=mp`;

  const copyLink = async () => {
    await navigator.clipboard.writeText(profileUrl).catch(() => {});
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  const isLocked = completionPercent < 100;

  return (
    <div className="space-y-4">
      {/* Passport card render — blurred/locked when profile incomplete */}
      <div className="relative">
      <div
        ref={cardRef}
        className={`rounded-xl overflow-hidden transition-all${isLocked ? ' blur-sm pointer-events-none select-none' : ''}`}
        style={{
          background: t.bg,
          color: t.text,
          border: `4px solid ${t.border}`,
          boxShadow: `6px 6px 0px ${t.border}`,
          fontFamily: '"Plus Jakarta Sans", "Inter", sans-serif',
        }}
      >
        {/* Card header */}
        <div
          className="flex justify-between items-start px-6 py-4"
          style={{ borderBottom: `2px solid ${t.border}` }}
        >
          <div className="flex items-center gap-2.5">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/images/bpu-logo.png" alt="Black Professionals UK" className="h-8 w-auto" style={{ filter: t.bg === '#111317' || t.bg === '#0A3925' || t.bg === '#C5491F' ? 'brightness(0) invert(1)' : 'none' }} />
            <span className="text-[10px] font-bold block" style={{ color: t.sub, fontFamily: 'monospace', letterSpacing: '0.1em' }}>DIGITAL PASSPORT</span>
          </div>
          <span className="font-mono font-extrabold text-[11px] px-2.5 py-1 rounded text-white whitespace-nowrap" style={{ background: ACCENT, border: `1px solid ${t.border}` }}>
            {passportNo}
          </span>
        </div>

        {/* Card body */}
        <div className="p-6 grid grid-cols-12 gap-5 items-center">
          <div className="col-span-4">
            <div className="aspect-square rounded overflow-hidden" style={{ border: `2px solid ${t.border}` }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={gravatarUrl} alt={name} className="w-full h-full object-cover" />
            </div>
          </div>
          <div className="col-span-8 space-y-1.5">
            <span className="inline-block font-mono font-extrabold text-[10px] uppercase px-2 py-0.5 rounded text-white" style={{ background: ACCENT, border: `1px solid ${t.border}` }}>
              {status}
            </span>
            <h2 className="font-black text-2xl uppercase tracking-tight leading-none" style={{ color: t.text }}>{name}</h2>
            <p className="font-bold text-sm leading-snug" style={{ color: t.sub }}>
              {title}{employer ? <span> <span style={{ color: ACCENT }}>·</span> {employer}</span> : null}
            </p>
            {p.profile_headline && (
              <p className="text-xs italic leading-snug" style={{ color: t.sub }}>&ldquo;{p.profile_headline}&rdquo;</p>
            )}
            <div className="pt-1.5 text-[11px] space-y-0.5" style={{ borderTop: `1px solid ${t.border}40`, fontFamily: 'monospace' }}>
              <div><span style={{ color: t.sub }}>LOC: </span><strong>{location}</strong></div>
              <div><span style={{ color: t.sub }}>SEC: </span><strong>{sector}</strong></div>
            </div>
          </div>
        </div>

        {/* Badges */}
        {badges.length > 0 && (
          <div className="px-6 pb-4 space-y-1.5">
            <span className="font-mono text-[9px] font-bold uppercase block" style={{ color: t.sub }}>VERIFIED SKILLS & ROLES:</span>
            <div className="flex flex-wrap gap-1.5">
              {badges.map(b => (
                <span key={b} className="font-mono text-[10px] font-bold px-2 py-0.5 rounded" style={{ border: `1px solid ${t.border}`, background: 'rgba(255,255,255,0.12)' }}>
                  {b}
                </span>
              ))}
            </div>
          </div>
        )}

        {/* Footer */}
        <div className="px-6 pt-4 pb-6 flex justify-between items-end gap-4" style={{ borderTop: `2px solid ${t.border}` }}>
          <div className="space-y-0.5">
            <span className="font-mono text-[9px] font-bold uppercase block" style={{ color: t.sub }}>VERIFIED IMPACT:</span>
            <p className="font-black text-xs leading-tight">{impact}</p>
            {p.open_to_opportunities === 'Yes' && (
              <span className="inline-block mt-1 font-mono text-[9px] font-bold uppercase px-2 py-0.5 rounded text-white" style={{ background: '#16a34a' }}>
                ✓ Open to Opportunities
              </span>
            )}
          </div>
          {/* QR code — links to profile URL */}
          <a href={profileUrl} target="_blank" rel="noopener noreferrer" className="flex-shrink-0 text-center">
            <div className="w-12 h-12 p-0.5 flex items-center justify-center" style={{ background: '#fff', border: `1px solid ${t.border}` }}>
              <QRCode value={profileUrl} size={44} fgColor={t.text} bgColor="#ffffff" />
            </div>
            <span className="font-mono text-[8px] font-bold uppercase block mt-0.5" style={{ color: t.sub }}>VERIFY</span>
          </a>
        </div>
      </div>

      {/* Locked overlay */}
      {isLocked && (
        <div className="absolute inset-0 rounded-xl flex flex-col items-center justify-center gap-3 px-4 text-center"
          style={{ background: 'rgba(23,23,23,0.82)', backdropFilter: 'blur(2px)' }}>
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#F3ECE0" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
          </svg>
          <p className="text-white font-black text-xs uppercase tracking-widest">Passport Locked</p>
          <p className="text-neutral-300 text-[11px] leading-snug max-w-[200px]">
            Complete your profile to unlock your Digital Passport.
          </p>
          <div className="w-full max-w-[180px] rounded-full overflow-hidden" style={{ height: 6, background: 'rgba(255,255,255,0.15)' }}>
            <div className="h-full rounded-full" style={{ width: `${completionPercent}%`, background: '#D15435', transition: 'width 0.4s' }} />
          </div>
          <p className="text-neutral-400 text-[10px] font-bold">{completionPercent}% complete · {missingFields.length} field{missingFields.length !== 1 ? 's' : ''} remaining</p>
          <div className="flex flex-wrap gap-1 justify-center max-w-[220px]">
            {missingFields.slice(0, 6).map(f => (
              <span key={f} className="text-[9px] font-bold px-1.5 py-0.5 rounded" style={{ background: 'rgba(255,255,255,0.1)', color: '#fbbf24' }}>{f}</span>
            ))}
            {missingFields.length > 6 && (
              <span className="text-[9px] font-bold px-1.5 py-0.5 rounded" style={{ background: 'rgba(255,255,255,0.1)', color: '#9ca3af' }}>+{missingFields.length - 6} more</span>
            )}
          </div>
        </div>
      )}
      </div>

      {/* Theme picker + actions — hidden while locked */}
      {!isLocked && (
        <div className="flex items-center justify-between gap-3 flex-wrap">
          <div className="flex items-center gap-2">
            <span className="text-[11px] font-bold text-text-3 uppercase tracking-wide">Theme:</span>
            {(['paper', 'dark', 'emerald', 'ochre'] as Theme[]).map(th => (
              <button
                key={th}
                onClick={() => setTheme(th)}
                title={th}
                className="w-5 h-5 rounded-full border-2 transition-transform hover:scale-110"
                style={{
                  background: THEMES[th].bg,
                  borderColor: theme === th ? ACCENT : '#ccc',
                  boxShadow: theme === th ? `0 0 0 2px ${ACCENT}` : 'none',
                }}
              />
            ))}
          </div>
          <div className="flex gap-2">
            <button onClick={copyLink} className="btn btn-outline btn-sm">
              {copied ? '✓ Copied' : '🔗 Copy link'}
            </button>
            <a href={profileUrl} target="_blank" rel="noopener noreferrer" className="btn btn-amber btn-sm flex items-center gap-1.5">
              View public profile
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                <polyline points="15 3 21 3 21 9"/>
                <line x1="10" y1="14" x2="21" y2="3"/>
              </svg>
            </a>
          </div>
        </div>
      )}
    </div>
  );
}
