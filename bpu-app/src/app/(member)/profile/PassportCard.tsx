'use client';

import React, { useState, useEffect } from 'react';
import QRCode from 'qrcode';
import { BPUUser } from '@/lib/auth';

export type PassportThemeKey = 'heritageCream' | 'obsidianGold' | 'royalNavy';

interface PassportTheme {
  label: string;
  cardBg: string;
  textPrimary: string;
  textMuted: string;
  borderDivider: string;
  badgeBg: string;
  badgeText: string;
  accentText: string;
  canvasBg: string;
  canvasText: string;
  canvasMuted: string;
  canvasAccent: string;
  swatch: string;
}

const THEMES: Record<PassportThemeKey, PassportTheme> = {
  heritageCream: {
    label: 'Heritage Cream',
    cardBg: 'bg-[#FBF3E4]',
    textPrimary: 'text-[#171717]',
    textMuted: 'text-neutral-600',
    borderDivider: 'border-[#171717]/15',
    badgeBg: 'bg-[#C82333]',
    badgeText: 'text-white',
    accentText: 'text-[#D15435]',
    canvasBg: '#FBF3E4',
    canvasText: '#171717',
    canvasMuted: '#525252',
    canvasAccent: '#D15435',
    swatch: '#FBF3E4',
  },
  obsidianGold: {
    label: 'Obsidian Gold',
    cardBg: 'bg-[#171717]',
    textPrimary: 'text-white',
    textMuted: 'text-neutral-300',
    borderDivider: 'border-white/15',
    badgeBg: 'bg-[#D15435]',
    badgeText: 'text-white',
    accentText: 'text-amber-400',
    canvasBg: '#171717',
    canvasText: '#FFFFFF',
    canvasMuted: '#D4D4D4',
    canvasAccent: '#FBBF24',
    swatch: '#171717',
  },
  royalNavy: {
    label: 'Royal Navy',
    cardBg: 'bg-[#1B3664]',
    textPrimary: 'text-white',
    textMuted: 'text-blue-100',
    borderDivider: 'border-white/15',
    badgeBg: 'bg-[#D15435]',
    badgeText: 'text-white',
    accentText: 'text-amber-300',
    canvasBg: '#1B3664',
    canvasText: '#FFFFFF',
    canvasMuted: '#DBEAFE',
    canvasAccent: '#FCD34D',
    swatch: '#1B3664',
  },
};

export interface PassportExportData {
  memberId: string;
  fullName: string;
  jobTitle?: string;
  sector: string;
  employer?: string;
  location: string;
  experienceYears: string;
  avatarUrl?: string | null;
  profileUrl?: string;
}

export async function exportPortraitPassportPng(
  data: PassportExportData,
  options: { themeKey?: PassportThemeKey; compact?: boolean } = {}
): Promise<void> {
  const themeKey = options.themeKey ?? 'heritageCream';
  const compact = options.compact ?? false;
  const theme = THEMES[themeKey];

  const scale = 2;
  const width = 420;
  const pad = 36;

  const cleanName = (data.fullName || 'VERIFIED MEMBER').trim();
  const cleanSector = (data.sector || 'Professional').trim();
  const cleanLocation = (data.location || 'United Kingdom').trim();
  const cleanExp = (data.experienceYears || '1').trim();
  const memberId = (data.memberId || 'BPU-0001').trim();

  const wrapText = (ctx: CanvasRenderingContext2D, text: string, maxWidth: number): string[] => {
    const words = text.split(' ');
    const lines: string[] = [];
    let current = '';
    for (const word of words) {
      const test = current ? `${current} ${word}` : word;
      if (ctx.measureText(test).width > maxWidth && current) {
        lines.push(current);
        current = word;
      } else {
        current = test;
      }
    }
    if (current) lines.push(current);
    return lines.length ? lines : [''];
  };

  const measureCanvas = document.createElement('canvas');
  const mCtx = measureCanvas.getContext('2d');
  if (!mCtx) return;

  const textAreaWidth = width - pad * 2;
  mCtx.font = '900 34px Inter, sans-serif';
  const nameLines = wrapText(mCtx, cleanName.toUpperCase(), textAreaWidth);

  const roleDisplay = `${data.jobTitle?.trim() || 'Verified Member'} · ${cleanSector}`;
  mCtx.font = '700 19px Inter, sans-serif';
  const roleLines = wrapText(mCtx, roleDisplay, textAreaWidth);

  const employerDisplay = data.employer?.trim() || 'Black Professionals UK Network';
  mCtx.font = '600 17px Inter, sans-serif';
  const employerLines = wrapText(mCtx, employerDisplay, textAreaWidth);

  const headerHeight = 96;
  const photoSectionHeight = 250;
  const textSectionHeight =
    36 + nameLines.length * 40 + roleLines.length * 26 + employerLines.length * 24 + 34;
  const footerHeight = compact ? 24 : 118;
  const totalHeight = pad + headerHeight + photoSectionHeight + textSectionHeight + footerHeight + pad;

  const canvas = document.createElement('canvas');
  canvas.width = width * scale;
  canvas.height = totalHeight * scale;
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  ctx.scale(scale, scale);

  const roundRect = (x: number, y: number, w: number, h: number, r: number) => {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
  };

  // Card base
  roundRect(4, 4, width - 8, totalHeight - 8, 28);
  ctx.fillStyle = theme.canvasBg;
  ctx.fill();
  ctx.lineWidth = 5;
  ctx.strokeStyle = '#171717';
  ctx.stroke();

  // Brand logo (top-left) — full logo image, no text overlay
  const logoBoxH = 48;
  const logoBoxW = 160;
  await new Promise<void>((resolve) => {
    const logoImg = new Image();
    logoImg.onload = () => {
      ctx.save();
      roundRect(pad, pad, logoBoxW, logoBoxH, 10);
      ctx.clip();
      if (themeKey !== 'heritageCream') {
        ctx.filter = 'brightness(0) invert(1)';
      }
      // maintain aspect ratio, fit inside box with padding
      const lPad = 6;
      ctx.drawImage(logoImg, pad + lPad, pad + lPad, logoBoxW - lPad * 2, logoBoxH - lPad * 2);
      ctx.filter = 'none';
      ctx.restore();
      resolve();
    };
    logoImg.onerror = () => resolve();
    logoImg.src = '/images/bpu-logo.png';
  });

  // Passport ID pill (top-right)
  const idBoxW = 138;
  roundRect(width - pad - idBoxW, pad + 4, idBoxW, 40, 10);
  ctx.fillStyle = '#C82333';
  ctx.fill();
  ctx.strokeStyle = '#171717';
  ctx.lineWidth = 2.5;
  ctx.stroke();
  ctx.fillStyle = '#FFFFFF';
  ctx.font = '700 17px "Space Mono", monospace';
  ctx.fillText(memberId, width - pad - idBoxW + 25, pad + 30);

  // Divider
  const div1Y = pad + 72;
  ctx.beginPath();
  ctx.moveTo(pad, div1Y);
  ctx.lineTo(width - pad, div1Y);
  ctx.strokeStyle = themeKey === 'heritageCream' ? 'rgba(23,23,23,0.16)' : 'rgba(255,255,255,0.18)';
  ctx.lineWidth = 2;
  ctx.stroke();

  // Portrait photo frame
  const photoW = 184;
  const photoH = 216;
  const photoX = (width - photoW) / 2;
  const photoY = div1Y + 26;
  roundRect(photoX, photoY, photoW, photoH, 20);
  ctx.fillStyle = '#D4D4D4';
  ctx.fill();
  ctx.lineWidth = 3.5;
  ctx.strokeStyle = '#171717';
  ctx.stroke();

  if (data.avatarUrl) {
    // Proxy through Next.js to avoid canvas CORS taint
    const proxiedUrl = `/api/proxy-image?url=${encodeURIComponent(data.avatarUrl)}`;
    await new Promise<void>((resolve) => {
      const img = new Image();
      img.onload = () => {
        ctx.save();
        roundRect(photoX, photoY, photoW, photoH, 20);
        ctx.clip();
        // Cover-fit: crop the source image to fill the destination rectangle
        const natW = img.naturalWidth;
        const natH = img.naturalHeight;
        const natRatio = natW / natH;
        const dstRatio = photoW / photoH;
        let sx: number, sy: number, sw: number, sh: number;
        if (natRatio > dstRatio) {
          sh = natH;
          sw = natH * dstRatio;
          sx = (natW - sw) / 2;
          sy = 0;
        } else {
          sw = natW;
          sh = natW / dstRatio;
          sx = 0;
          sy = (natH - sh) / 2;
        }
        ctx.drawImage(img, sx, sy, sw, sh, photoX, photoY, photoW, photoH);
        ctx.restore();
        resolve();
      };
      img.onerror = () => resolve();
      img.src = proxiedUrl;
    });
  } else {
    ctx.fillStyle = '#171717';
    ctx.font = '900 72px Inter, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(cleanName.charAt(0).toUpperCase(), width / 2, photoY + 130);
    ctx.textAlign = 'left';
  }

  // Identity details (centered)
  ctx.textAlign = 'center';
  const centerX = width / 2;
  let cursorY = photoY + photoH + 24;

  // "VERIFIED MEMBER" badge
  const badgeW = 160;
  roundRect(centerX - badgeW / 2, cursorY, badgeW, 26, 6);
  ctx.fillStyle = '#C82333';
  ctx.fill();
  ctx.fillStyle = '#FFFFFF';
  ctx.font = '800 11px Inter, sans-serif';
  ctx.fillText('VERIFIED MEMBER', centerX, cursorY + 17);

  cursorY += 62;
  ctx.fillStyle = theme.canvasText;
  ctx.font = '900 34px Inter, sans-serif';
  for (const line of nameLines) {
    ctx.fillText(line, centerX, cursorY);
    cursorY += 40;
  }

  ctx.fillStyle = theme.canvasAccent;
  ctx.font = '700 19px Inter, sans-serif';
  for (const line of roleLines) {
    ctx.fillText(line, centerX, cursorY);
    cursorY += 26;
  }

  ctx.fillStyle = theme.canvasMuted;
  ctx.font = '600 17px Inter, sans-serif';
  for (const line of employerLines) {
    ctx.fillText(line, centerX, cursorY);
    cursorY += 24;
  }

  cursorY += 6;
  ctx.fillStyle = theme.canvasMuted;
  ctx.font = '600 15px "Space Mono", monospace';
  ctx.fillText(`📍 ${cleanLocation}`, centerX, cursorY);
  ctx.textAlign = 'left';

  // Verification footer + QR (full mode only)
  if (!compact) {
    const div2Y = cursorY + 26;
    ctx.beginPath();
    ctx.moveTo(pad, div2Y);
    ctx.lineTo(width - pad, div2Y);
    ctx.strokeStyle = themeKey === 'heritageCream' ? 'rgba(23,23,23,0.16)' : 'rgba(255,255,255,0.18)';
    ctx.lineWidth = 2;
    ctx.stroke();

    const metaY = div2Y + 30;
    ctx.font = '700 13px "Space Mono", monospace';
    ctx.fillStyle = theme.canvasMuted;
    ctx.fillText(`EXPERIENCE: ${cleanExp} YEARS`, pad, metaY);
    ctx.fillText('STATUS: ACTIVE DIRECTORY', pad, metaY + 24);
    ctx.fillText('REGISTRY: UK-BPU-2026', pad, metaY + 48);

    const qrSize = 76;
    const qrX = width - pad - qrSize;
    const qrY = div2Y + 14;
    // Draw white rounded background
    roundRect(qrX, qrY, qrSize, qrSize, 10);
    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.strokeStyle = '#171717';
    ctx.lineWidth = 2.5;
    ctx.stroke();
    // Generate and draw real QR code
    const qrUrl = data.profileUrl || `https://web.blackprofessionals.uk/members/${data.memberId}`;
    try {
      const qrCanvas = document.createElement('canvas');
      await QRCode.toCanvas(qrCanvas, qrUrl, {
        width: qrSize * scale,
        margin: 1,
        color: { dark: '#171717', light: '#FFFFFF' },
      });
      ctx.save();
      roundRect(qrX + 4, qrY + 4, qrSize - 8, qrSize - 8, 7);
      ctx.clip();
      ctx.drawImage(qrCanvas, qrX + 4, qrY + 4, qrSize - 8, qrSize - 8);
      ctx.restore();
    } catch { /* fall through — white square remains */ }
  }

  const dataUrl = canvas.toDataURL('image/png');
  const link = document.createElement('a');
  link.download = `BPU-Passport-${cleanName.replace(/\s+/g, '-')}-${memberId}.png`;
  link.href = dataUrl;
  link.click();
}

interface Props {
  user: BPUUser;
  completionPercent: number;
  missingFields: string[];
}

export default function PassportCard({ user, completionPercent, missingFields }: Props) {
  const [themeKey, setThemeKey] = useState<PassportThemeKey>('heritageCream');
  const [compact, setCompact] = useState(false);
  const [isExporting, setIsExporting] = useState(false);
  const [qrDataUrl, setQrDataUrl] = useState<string>('');

  const p = user.profile;
  const t = THEMES[themeKey];
  const isLocked = completionPercent < 100;

  const fullName = [p.first_name, p.last_name].filter(Boolean).join(' ') || user.display_name || 'Your Name';
  const memberId = `BPU-${String(user.id).slice(-4).padStart(4, '0')}`;
  const sector = p.industryfield_of_expertise || p.industry || '';
  const location = [p.location_city, p.where_in_the_uk].filter(Boolean).join(', ') || p.country_location || 'United Kingdom';
  const profileUrl = `https://web.blackprofessionals.uk/members/${user.username}`;

  useEffect(() => {
    QRCode.toDataURL(profileUrl, {
      width: 128,
      margin: 1,
      color: { dark: '#171717', light: '#FFFFFF' },
    })
      .then(setQrDataUrl)
      .catch(() => {});
  }, [profileUrl]);

  const handleDownload = async () => {
    setIsExporting(true);
    try {
      await exportPortraitPassportPng(
        {
          memberId,
          fullName,
          jobTitle: p.job_title,
          sector,
          employer: p.current_employer,
          location,
          experienceYears: p.years_of_experience || '0',
          avatarUrl: user.photo_url || null,
          profileUrl,
        },
        { themeKey, compact }
      );
    } finally {
      setIsExporting(false);
    }
  };

  return (
    <div className="max-w-[360px]">
      {/* Passport card */}
      <div className="relative">
        <div
          className={`w-full rounded-[22px] ${t.cardBg} ${t.textPrimary} border-[2.5px] border-[#171717] shadow-[6px_6px_0px_0px_#171717] p-5 relative transition-colors duration-200`}
        >
          {/* Subtle micro-controls strip — inside the card, top */}
          <div className={`flex items-center justify-between gap-2 mb-3 pb-2.5 border-b border-current/10 opacity-80 hover:opacity-100 transition-opacity${isLocked ? ' pointer-events-none' : ''}`}>
            <div className="flex items-center gap-1.5">
              {(Object.keys(THEMES) as PassportThemeKey[]).map((key) => (
                <button
                  key={key}
                  type="button"
                  title={THEMES[key].label}
                  onClick={() => setThemeKey(key)}
                  className={`w-4 h-4 rounded-full border border-current/40 transition-transform ${
                    themeKey === key ? 'scale-125 ring-1 ring-[#D15435]' : 'opacity-70 hover:opacity-100'
                  }`}
                  style={{ background: THEMES[key].swatch }}
                />
              ))}
            </div>
            <div className="flex items-center gap-1.5">
              <button
                type="button"
                onClick={() => setCompact((prev) => !prev)}
                className="px-2 py-0.5 rounded-md border border-current/20 hover:border-current/50 text-[9px] font-mono font-bold uppercase tracking-wider transition-colors"
              >
                {compact ? 'Full' : 'Compact'}
              </button>
              {!isLocked && (
                <button
                  type="button"
                  disabled={isExporting}
                  onClick={handleDownload}
                  title="Download Portrait PNG"
                  className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-current/20 hover:bg-[#D15435] hover:text-white hover:border-[#D15435] text-[9px] font-mono font-bold uppercase tracking-wider transition-colors disabled:opacity-50"
                >
                  <svg className="w-3 h-3" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                  </svg>
                  <span>{isExporting ? '…' : 'PNG'}</span>
                </button>
              )}
            </div>
          </div>

          {/* Header */}
          <div className={`flex items-center justify-between gap-2 pb-3.5 mb-5 border-b-2 ${t.borderDivider}`}>
            <div className="flex items-center">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src="/images/bpu-logo.png"
                alt="Black Professionals UK"
                className="h-9 w-auto object-contain"
                style={{ filter: themeKey === 'heritageCream' ? 'none' : 'brightness(0) invert(1)' }}
              />
            </div>
            <span className={`px-2.5 py-1 rounded ${t.badgeBg} ${t.badgeText} font-mono text-xs font-black border border-[#171717]`}>
              {memberId}
            </span>
          </div>

          {/* Portrait body */}
          <div className="flex flex-col items-center text-center">
            <div className={`text-[9px] font-mono font-bold uppercase tracking-[0.2em] ${t.textMuted} mb-3`}>
              Official Digital Passport
            </div>

            {/* Avatar */}
            <div className="w-28 h-32 rounded-2xl bg-[#D4D4D4] border-[2.5px] border-[#171717] shadow-[3px_3px_0px_0px_#171717] flex items-center justify-center overflow-hidden mb-4">
              {user.photo_url ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={user.photo_url} alt={fullName} className="w-full h-full object-cover" />
              ) : (
                <svg className="w-20 h-20 text-white mt-4" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v3h20v-3c0-3.33-6.67-5-10-5z" />
                </svg>
              )}
            </div>

            <span className="inline-block px-2.5 py-0.5 rounded bg-[#C82333] text-white text-[9px] font-extrabold uppercase tracking-wider mb-2">
              Verified Member
            </span>
            <h2 className="text-xl font-black uppercase tracking-tight leading-snug break-words w-full">
              {fullName}
            </h2>
            <div className={`text-xs font-bold ${t.accentText} mt-1 break-words w-full`}>
              {p.job_title || 'Verified Member'}{sector ? ` · ${sector}` : ''}
            </div>
            {p.current_employer && (
              <div className={`text-[11px] font-semibold ${t.textMuted} mt-0.5 w-full`}>
                {p.current_employer}
              </div>
            )}
            <div className={`text-[11px] font-mono ${t.textMuted} mt-2`}>
              📍 {location}
            </div>
          </div>

          {/* Footer (full mode) */}
          {!compact && (
            <div className={`mt-5 pt-4 border-t-2 ${t.borderDivider} flex items-center justify-between gap-3`}>
              <div className="space-y-1 text-[10px] font-mono">
                <div className={`${t.textMuted} uppercase`}>
                  Exp: <strong>{p.years_of_experience || '—'} YRS</strong>
                </div>
                <div className={`${t.textMuted} uppercase`}>
                  Status: <strong className={themeKey === 'heritageCream' ? 'text-[#166534]' : 'text-emerald-400'}>ACTIVE</strong>
                </div>
                <div className={`${t.textMuted} uppercase`}>UK-BPU-2026</div>
              </div>

              <a
                href={profileUrl}
                target="_blank"
                rel="noopener noreferrer"
                className="w-14 h-14 p-1 bg-white border-2 border-[#171717] rounded-lg shrink-0 flex items-center justify-center overflow-hidden"
                title="Scan to view public profile"
              >
                {qrDataUrl ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={qrDataUrl} alt="QR code — scan to view profile" className="w-full h-full" />
                ) : (
                  <div className="w-full h-full bg-[#e5e7eb] animate-pulse rounded" />
                )}
              </a>
            </div>
          )}
        </div>

        {/* Locked overlay */}
        {isLocked && (
          <div
            className="absolute inset-0 rounded-[22px] flex flex-col items-center justify-center gap-3 px-4 text-center"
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

    </div>
  );
}
