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

const THEMES: Record<Theme, { bg: string; text: string; accent: string; sub: string; headerBg: string; headerText: string; chipBg: string }> = {
  paper:   { bg: '#F3ECE0', text: '#111317', accent: '#C8102E', sub: 'rgba(17,19,23,0.5)',  headerBg: '#111317', headerText: '#F3ECE0', chipBg: 'rgba(17,19,23,0.08)' },
  dark:    { bg: '#111317', text: '#F3ECE0', accent: '#C8102E', sub: 'rgba(243,236,224,0.5)', headerBg: '#000000', headerText: '#F3ECE0', chipBg: 'rgba(255,255,255,0.1)' },
  emerald: { bg: '#0A3925', text: '#F3ECE0', accent: '#86efac', sub: 'rgba(243,236,224,0.5)', headerBg: '#062618', headerText: '#F3ECE0', chipBg: 'rgba(255,255,255,0.1)' },
  ochre:   { bg: '#C5491F', text: '#FFFFFF', accent: '#FFEDD5', sub: 'rgba(255,255,255,0.6)', headerBg: '#7c2d12', headerText: '#FFFFFF', chipBg: 'rgba(255,255,255,0.15)' },
};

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
  const title = p.job_title || '';
  const employer = p.current_employer ? `at ${p.current_employer}` : '';
  const location = [p.location_city, p.where_in_the_uk].filter(Boolean).join(', ') || [p.location_city, p.country_location].filter(Boolean).join(', ') || '';
  const sector = p.industry || p.industryfield_of_expertise || '';
  const skills = (p.skills_separate || '').split(',').map(s => s.trim()).filter(Boolean).slice(0, 5);
  const certCount = user.certifications?.length ?? 0;
  const yoe = p.years_of_experience;

  const passportNo = `BPU-${String(user.id).slice(-4).padStart(4, '0')}`;
  const profileUrl = `https://web.blackprofessionals.uk/members/${user.username}`;
  const avatarSrc = user.photo_url || `https://www.gravatar.com/avatar/${encodeURIComponent(user.email)}?s=300&d=mp`;

  const isLocked = completionPercent < 100;

  const copyLink = async () => {
    await navigator.clipboard.writeText(profileUrl).catch(() => {});
    setCopied(true);
    setTimeout(() => setCopied(false), 2000);
  };

  return (
    <div className="space-y-3">
      {/* Card */}
      <div className="relative">
        <div
          ref={cardRef}
          className={`rounded-xl overflow-hidden transition-all${isLocked ? ' blur-sm pointer-events-none select-none' : ''}`}
          style={{
            background: t.bg,
            border: `3px solid ${t.text}`,
            boxShadow: `5px 5px 0 ${t.text}`,
            fontFamily: '"Inter", "Plus Jakarta Sans", sans-serif',
          }}
        >
          {/* ── Header strip ── */}
          <div
            className="flex items-center justify-between px-4 py-2.5"
            style={{ background: t.headerBg, borderBottom: `2px solid ${t.text}` }}
          >
            <div className="flex items-center gap-2">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src="/images/bpu-logo.png"
                alt="BPU"
                className="h-5 w-auto"
                style={{ filter: 'brightness(0) invert(1)' }}
              />
              <span className="font-mono text-[9px] font-bold uppercase tracking-widest" style={{ color: 'rgba(255,255,255,0.5)' }}>
                Digital Passport
              </span>
            </div>
            <div className="flex items-center gap-2">
              <span className="font-mono text-[9px] font-extrabold px-1.5 py-0.5 rounded text-white" style={{ background: t.accent }}>
                {status}
              </span>
              <span className="font-mono text-[10px] font-black" style={{ color: t.accent }}>{passportNo}</span>
            </div>
          </div>

          {/* ── Identity row ── */}
          <div className="flex items-start gap-3 px-4 pt-4 pb-3">
            {/* Avatar */}
            <div
              className="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden"
              style={{ border: `2px solid ${t.text}` }}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={avatarSrc} alt={name} className="w-full h-full object-cover" />
            </div>

            {/* Name block */}
            <div className="flex-1 min-w-0">
              <h2
                className="font-black text-lg uppercase tracking-tight leading-none truncate"
                style={{ color: t.text }}
              >
                {name}
              </h2>
              {(title || employer) && (
                <p className="text-[11px] font-bold mt-0.5 truncate" style={{ color: t.sub }}>
                  {[title, employer].filter(Boolean).join(' ')}
                </p>
              )}
              {p.profile_headline && (
                <p className="text-[10px] italic mt-0.5 leading-snug line-clamp-2" style={{ color: t.sub }}>
                  &ldquo;{p.profile_headline}&rdquo;
                </p>
              )}
            </div>
          </div>

          {/* ── Data row ── */}
          <div
            className="grid px-4 py-2.5 gap-3"
            style={{
              borderTop: `1.5px solid ${t.text}20`,
              borderBottom: `1.5px solid ${t.text}20`,
              gridTemplateColumns: location && sector ? '1fr 1fr' : '1fr',
            }}
          >
            {location && (
              <div>
                <div className="font-mono text-[8px] font-bold uppercase tracking-widest" style={{ color: t.sub }}>Location</div>
                <div className="font-black text-[11px] mt-0.5 truncate" style={{ color: t.text }}>{location}</div>
              </div>
            )}
            {sector && (
              <div>
                <div className="font-mono text-[8px] font-bold uppercase tracking-widest" style={{ color: t.sub }}>Sector</div>
                <div className="font-black text-[11px] mt-0.5 truncate" style={{ color: t.text }}>{sector}</div>
              </div>
            )}
          </div>

          {/* ── Skills chips ── */}
          {skills.length > 0 && (
            <div className="px-4 py-2.5" style={{ borderBottom: `1.5px solid ${t.text}20` }}>
              <div className="font-mono text-[8px] font-bold uppercase tracking-widest mb-1.5" style={{ color: t.sub }}>Skills</div>
              <div className="flex flex-wrap gap-1">
                {skills.map(s => (
                  <span
                    key={s}
                    className="font-mono text-[9px] font-bold px-1.5 py-0.5 rounded"
                    style={{ background: t.chipBg, color: t.text, border: `1px solid ${t.text}30` }}
                  >
                    {s}
                  </span>
                ))}
              </div>
            </div>
          )}

          {/* ── Footer: QR + impact ── */}
          <div className="flex items-center justify-between px-4 py-3 gap-3">
            <div className="space-y-1 flex-1 min-w-0">
              {(yoe || certCount > 0 || p.open_to_opportunities === 'Yes') && (
                <>
                  <div className="font-mono text-[8px] font-bold uppercase tracking-widest" style={{ color: t.sub }}>Verified Impact</div>
                  <div className="font-black text-[10px] truncate" style={{ color: t.text }}>
                    {[
                      yoe ? `${yoe} Yrs Exp` : null,
                      certCount > 0 ? `${certCount} Cert${certCount > 1 ? 's' : ''}` : null,
                    ].filter(Boolean).join(' · ') || ''}
                  </div>
                </>
              )}
              {p.open_to_opportunities === 'Yes' && (
                <span
                  className="inline-block font-mono text-[8px] font-bold uppercase px-1.5 py-0.5 rounded mt-0.5"
                  style={{ background: '#16a34a', color: '#fff' }}
                >
                  ✓ Open to Opps
                </span>
              )}
            </div>

            {/* QR */}
            <a href={profileUrl} target="_blank" rel="noopener noreferrer" className="flex-shrink-0 text-center">
              <div
                className="w-10 h-10 p-0.5 flex items-center justify-center"
                style={{ background: '#fff', border: `1.5px solid ${t.text}` }}
              >
                <QRCode value={profileUrl} size={36} fgColor={t.text === '#F3ECE0' ? '#111317' : t.text} bgColor="#ffffff" />
              </div>
              <span className="font-mono text-[7px] font-bold uppercase block mt-0.5" style={{ color: t.sub }}>Verify</span>
            </a>
          </div>
        </div>

        {/* ── Locked overlay ── */}
        {isLocked && (
          <div
            className="absolute inset-0 rounded-xl flex flex-col items-center justify-center gap-3 px-4 text-center"
            style={{ background: 'rgba(23,23,23,0.85)', backdropFilter: 'blur(2px)' }}
          >
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#F3ECE0" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
            <p className="text-white font-black text-xs uppercase tracking-widest">Passport Locked</p>
            <p className="text-neutral-300 text-[11px] leading-snug max-w-[200px]">
              Complete your profile to unlock your Digital Passport.
            </p>
            <div className="w-full max-w-[180px] rounded-full overflow-hidden" style={{ height: 5, background: 'rgba(255,255,255,0.15)' }}>
              <div
                className="h-full rounded-full"
                style={{ width: `${completionPercent}%`, background: '#D15435', transition: 'width 0.4s' }}
              />
            </div>
            <p className="text-neutral-400 text-[10px] font-bold">
              {completionPercent}% · {missingFields.length} field{missingFields.length !== 1 ? 's' : ''} remaining
            </p>
            <div className="flex flex-wrap gap-1 justify-center max-w-[220px]">
              {missingFields.slice(0, 5).map(f => (
                <span key={f} className="text-[9px] font-bold px-1.5 py-0.5 rounded" style={{ background: 'rgba(255,255,255,0.1)', color: '#fbbf24' }}>{f}</span>
              ))}
              {missingFields.length > 5 && (
                <span className="text-[9px] font-bold px-1.5 py-0.5 rounded" style={{ background: 'rgba(255,255,255,0.1)', color: '#9ca3af' }}>+{missingFields.length - 5} more</span>
              )}
            </div>
          </div>
        )}
      </div>

      {/* ── Controls — only when unlocked ── */}
      {!isLocked && (
        <div className="flex items-center justify-between gap-3">
          <div className="flex items-center gap-1.5">
            <span className="text-[10px] font-bold uppercase tracking-wide text-neutral-400">Theme:</span>
            {(['paper', 'dark', 'emerald', 'ochre'] as Theme[]).map(th => (
              <button
                key={th}
                onClick={() => setTheme(th)}
                title={th}
                className="w-4 h-4 rounded-full border-2 transition-transform hover:scale-110"
                style={{
                  background: THEMES[th].bg,
                  borderColor: theme === th ? '#D15435' : '#ccc',
                  boxShadow: theme === th ? '0 0 0 2px #D15435' : 'none',
                }}
              />
            ))}
          </div>
          <div className="flex gap-2">
            <button onClick={copyLink} className="btn btn-outline btn-sm">
              {copied ? '✓ Copied' : '🔗 Copy link'}
            </button>
            <a href={profileUrl} target="_blank" rel="noopener noreferrer" className="btn btn-amber btn-sm flex items-center gap-1.5">
              View profile
              <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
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
