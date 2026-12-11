'use client';

import React, { useState, useMemo, useRef } from 'react';
import { BPUUser, ACFProfile, WorkExperience, Education, Certification } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import PassportCard from './PassportCard';

/* ── colour tokens ── */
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
  overflow: 'hidden',
};

/* cover themes */
const COVER_THEMES = [
  {
    style: { backgroundColor: DARK, backgroundImage: 'radial-gradient(rgba(255,255,255,0.14) 1px, transparent 1px)', backgroundSize: '10px 10px' } as React.CSSProperties,
  },
  {
    style: { background: `linear-gradient(to right, ${DARK}, ${NAVY}, ${DARK})` } as React.CSSProperties,
  },
  {
    style: { background: `linear-gradient(to right, ${DARK}, #3A1D16, ${DARK})` } as React.CSSProperties,
  },
];

interface Props {
  user: BPUUser;
}

/* ── CV upload bar ── */
function InlineCVUpload({ cvUrl, cvParsedAt, onParsed }: { cvUrl?: string; cvParsedAt: string; onParsed: () => void }) {
  const [uploading, setUploading] = useState(false);
  const [msg, setMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
  const inputRef = React.useRef<HTMLInputElement>(null);

  const handleFile = async (file: File) => {
    if (!file) return;
    setUploading(true);
    setMsg(null);
    try {
      const form = new FormData();
      form.append('cv', file);
      const res = await fetch('/api/member/cv-upload', { method: 'POST', body: form });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Upload failed.');
      setMsg({ type: 'ok', text: 'CV uploaded — profile fields updated.' });
      setTimeout(onParsed, 1200);
    } catch (err) {
      setMsg({ type: 'err', text: err instanceof Error ? err.message : 'Upload failed.' });
    } finally {
      setUploading(false);
    }
  };

  return (
    <section style={{ ...brutalCard, padding: '14px 18px' }}
      className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div className="flex items-center gap-3">
        <div className="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
          style={{ background: BG, border: `2px solid ${DARK}`, color: TERRA }}>
          <svg className="w-5 h-5" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
          </svg>
        </div>
        <div>
          <div className="text-xs font-black uppercase tracking-wider" style={{ color: DARK }}>CV / Résumé Smart Auto-Fill</div>
          <p className="text-[11px] font-medium" style={{ color: '#6b7280' }}>
            {cvParsedAt ? `Last parsed ${cvParsedAt}. Upload a new PDF to refresh.` : 'Upload a PDF CV to auto-fill missing passport fields.'}
          </p>
          {msg && <p className={`text-[11px] font-bold mt-0.5 ${msg.type === 'ok' ? 'text-green-700' : 'text-red-600'}`}>{msg.text}</p>}
        </div>
      </div>
      <div className="flex items-center gap-2 shrink-0">
        {cvUrl && <a href={cvUrl} target="_blank" rel="noopener noreferrer" className="text-[11px] font-semibold underline" style={{ color: TERRA }}>View CV</a>}
        <label className="cursor-pointer px-3.5 py-2 rounded-xl text-xs font-extrabold flex items-center gap-1.5"
          style={{ background: PAPER, color: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}>
          <svg className="w-3.5 h-3.5" style={{ color: TERRA }} fill="none" stroke="currentColor" strokeWidth="2.4" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
          </svg>
          <span>{uploading ? 'Parsing…' : cvUrl ? 'Replace & re-parse' : 'Upload & parse CV'}</span>
          <input ref={inputRef} type="file" accept=".pdf" className="hidden"
            onChange={e => { const f = e.target.files?.[0]; if (f) handleFile(f); (e.target as HTMLInputElement).value = ''; }} />
        </label>
      </div>
    </section>
  );
}

/* ── Username editor ── */
function UsernameEditor({ currentUsername }: { currentUsername: string }) {
  const [value, setValue] = useState(currentUsername);
  const [status, setStatus] = useState<'idle' | 'saving' | 'ok' | 'err'>('idle');
  const [msg, setMsg] = useState('');

  const validate = (v: string) => /^[a-zA-Z0-9._\-]{3,30}$/.test(v);
  const changed = value !== currentUsername;
  const valid = validate(value);

  const handleSave = async () => {
    if (!changed || !valid) return;
    setStatus('saving');
    setMsg('');
    try {
      const res = await fetch('/api/member/username', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ username: value }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Failed to update');
      setStatus('ok');
      setMsg('Username updated. Your profile URL has changed — you may need to log in again.');
    } catch (err) {
      setStatus('err');
      setMsg(err instanceof Error ? err.message : 'Failed to update username');
    }
  };

  return (
    <div className="mt-3 pt-3" style={{ borderTop: '1px solid #e5e7eb' }}>
      <label className="block text-[11px] font-semibold uppercase tracking-wider mb-1" style={{ color: '#6b7280' }}>Username</label>
      <div className="flex items-center gap-2">
        <div className="flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-mono" style={{ background: '#f3f4f6', border: '1.5px solid #e5e7eb', color: '#6b7280', whiteSpace: 'nowrap' }}>
          /members/
        </div>
        <input
          className="flex-1 min-w-0 text-xs font-mono px-2.5 py-1.5 rounded-xl"
          style={{ border: `1.5px solid ${!changed ? '#e5e7eb' : !valid ? '#ef4444' : '#22c55e'}`, outline: 'none', background: '#fafafa' }}
          value={value}
          onChange={e => { setValue(e.target.value); setStatus('idle'); setMsg(''); }}
          placeholder="yourname"
          maxLength={30}
          spellCheck={false}
        />
        {changed && (
          <button
            onClick={handleSave}
            disabled={!valid || status === 'saving'}
            className="px-3 py-1.5 rounded-xl text-xs font-extrabold shrink-0"
            style={{ background: valid ? DARK : '#e5e7eb', color: valid ? '#fff' : '#9ca3af', border: `2px solid ${valid ? DARK : '#e5e7eb'}`, cursor: valid ? 'pointer' : 'not-allowed' }}
          >
            {status === 'saving' ? 'Saving…' : 'Save'}
          </button>
        )}
      </div>
      {!valid && value.length > 0 && (
        <p className="text-[11px] mt-1" style={{ color: '#ef4444' }}>3–30 characters: letters, numbers, dots, hyphens, underscores only.</p>
      )}
      {msg && (
        <p className={`text-[11px] mt-1 font-medium ${status === 'ok' ? 'text-green-700' : 'text-red-600'}`}>{msg}</p>
      )}
    </div>
  );
}

/* ── Accordion ── brutal card style with independent state ── */
function Accordion({
  label,
  hint,
  badge,
  accentBorder,
  fullWidth,
  defaultOpen,
  children,
}: {
  label: string;
  hint?: string;
  badge?: React.ReactNode;
  accentBorder?: boolean;
  fullWidth?: boolean;
  defaultOpen?: boolean;
  children: React.ReactNode;
}) {
  const [open, setOpen] = useState(defaultOpen ?? false);
  return (
    <div
      className={fullWidth ? '[column-span:all]' : 'break-inside-avoid'}
      style={{ ...brutalCard, border: `2px solid ${accentBorder ? TERRA : DARK}` }}
    >
      <button
        type="button"
        onClick={() => setOpen(o => !o)}
        className="w-full px-4 py-3 flex items-center justify-between text-left hover:bg-neutral-50 transition-colors"
      >
        <div className="flex items-center gap-1.5 min-w-0 pr-2">
          <span className="text-xs font-black" style={{ color: DARK }}>{label}</span>
          {badge}
          {hint && !open && <span className="text-[11px] truncate" style={{ color: '#9ca3af' }}>{hint}</span>}
        </div>
        <svg
          className="w-4 h-4 shrink-0 transition-transform"
          style={{ color: '#9ca3af', transform: open ? 'rotate(180deg)' : 'none' }}
          fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24"
        >
          <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
      </button>
      {open && (
        <div className="border-t px-4 py-4 space-y-1" style={{ borderColor: '#e5e7eb', background: BG }}>
          {children}
        </div>
      )}
    </div>
  );
}

/* ── Toast ── */
function Toast({ msg, onClose }: { msg: string; onClose: () => void }) {
  React.useEffect(() => {
    const t = setTimeout(onClose, 3000);
    return () => clearTimeout(t);
  }, [onClose]);
  return (
    <div className="fixed bottom-5 right-5 z-50 flex items-center gap-2.5 px-4 py-3 rounded-xl text-xs font-bold"
      style={{ background: DARK, color: PAPER, border: `2px solid ${TERRA}`, boxShadow: `4px 4px 0 ${DARK}` }}>
      <span className="w-2 h-2 rounded-full" style={{ background: TERRA }} />
      <span>{msg}</span>
    </div>
  );
}

/* ═══════════════════════════════════════════════════════════ */
export default function ProfileClient({ user }: Props) {
  const isPro = user.is_pro;

  const [profile, setProfile] = useState<ACFProfile>(user.profile);
  const [editForm, setEditForm] = useState<Partial<ACFProfile>>(profile);
  const [photoUrl, setPhotoUrl] = useState<string | null>(user.photo_url ?? null);
  const [photoUploading, setPhotoUploading] = useState(false);
  const [photoMsg, setPhotoMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
  const [photoDragOver, setPhotoDragOver] = useState(false);
  const photoInputRef = React.useRef<HTMLInputElement>(null);
  const [coverUrl, setCoverUrl] = useState<string | null>(user.cover_photo_url ?? null);
  const [coverUploading, setCoverUploading] = useState(false);
  const [coverMsg, setCoverMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
  const [coverDragOver, setCoverDragOver] = useState(false);
  const coverInputRef = React.useRef<HTMLInputElement>(null);
  const [saving, setSaving] = useState(false);
  const [saveMsg, setSaveMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
  const prevCompletionRef = useRef<number | null>(null);
  const [coverThemeIdx, setCoverThemeIdx] = useState(0);
  const [toast, setToast] = useState<string | null>(null);

  const [weeklyEmails, setWeeklyEmails] = useState(false);
  const [prefSaving, setPrefSaving] = useState(false);
  const [prefMsg, setPrefMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

  const [smsNotifications, setSmsNotifications] = useState(false);
  const [smsPrefSaving, setSmsPrefSaving] = useState(false);
  const [smsPrefMsg, setSmsPrefMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

  const normalizeEducation = (e: Education): Education => ({
    institution:    (e as unknown as Record<string, string>).institution ?? (e as unknown as Record<string, string>).institute ?? '',
    degree:         e.degree ?? '',
    field_of_study: (e as unknown as Record<string, string>).field_of_study ?? (e as unknown as Record<string, string>).field ?? '',
    start_year:     e.start_year ?? '',
    end_year:       e.end_year ?? '',
  });

  const [experiences, setExperiences] = useState<WorkExperience[]>((user.experiences || []).map(e => ({ ...e })));
  const [educations, setEducations] = useState<Education[]>((user.educations || []).map(normalizeEducation));
  const [certifications, setCertifications] = useState<Certification[]>((user.certifications || []).map(c => ({ ...c })));
  const [cvLanguages] = useState<string>(user.languages || '');
  const [cvParsedAt] = useState<string>(user.cv_parsed_at || '');
  const [historySaving, setHistorySaving] = useState(false);
  const [historyMsg, setHistoryMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);
  const [mentorshipNote, setMentorshipNote] = useState<{ type: 'ok' | 'warn'; text: string; link?: string } | null>(null);

  const openToast = (msg: string) => setToast(msg);

  /* ── completion meter ── */
  const { missingFields, completionPercent } = useMemo(() => {
    const missing: string[] = [];
    // Identity
    if (!photoUrl) missing.push('Profile photo');
    if (!(editForm.first_name as string)?.trim()) missing.push('First name');
    if (!(editForm.last_name as string)?.trim()) missing.push('Last name');
    // Location
    if (!(editForm.country_location as string)?.trim()) missing.push('Country');
    if (!(editForm.location_city as string)?.trim()) missing.push('City');
    // Professional
    if (!(editForm.job_title as string)?.trim()) missing.push('Job title');
    if (!(editForm.current_employer as string)?.trim()) missing.push('Current employer');
    if (!(editForm.profile_headline as string)?.trim()) missing.push('Professional headline');
    if (!(editForm.linkedin_url as string)?.trim()) missing.push('LinkedIn URL');
    // Career
    if (!(editForm.industry as string)?.trim()) missing.push('Industry');
    if (!(editForm.industryfield_of_expertise as string)?.trim()) missing.push('Field of expertise');
    if (!(editForm.years_of_experience as string)?.trim()) missing.push('Years of experience');
    if (!(editForm.skills_separate as string)?.trim()) missing.push('Skills');
    // Bio
    if (!(editForm.user_bio as string)?.trim()) missing.push('Professional bio');
    const total = 14;
    const pct = Math.round(((total - missing.length) / total) * 100);
    return { missingFields: missing, completionPercent: pct };
  }, [
    photoUrl,
    editForm.first_name, editForm.last_name,
    editForm.country_location, editForm.location_city,
    editForm.job_title, editForm.current_employer, editForm.profile_headline, editForm.linkedin_url,
    editForm.industry, editForm.industryfield_of_expertise, editForm.years_of_experience, editForm.skills_separate,
    editForm.user_bio,
  ]);

  const handleProfileSave = async () => {
    const prevPct = prevCompletionRef.current ?? completionPercent;
    prevCompletionRef.current = completionPercent;
    setSaving(true);
    setSaveMsg(null);
    try {
      const res = await fetch('/api/member/profile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(editForm),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Save failed.');
      setProfile({ ...profile, ...editForm });
      setSaveMsg({ type: 'ok', text: 'Profile saved successfully.' });
      openToast('Profile saved & synced with Digital Passport!');
      if (prevPct < 100 && completionPercent >= 100) {
        fetch('/api/member/passport-unlocked', { method: 'POST' }).catch(() => {});
      }
    } catch (err: unknown) {
      setSaveMsg({ type: 'err', text: err instanceof Error ? err.message : 'Could not save profile.' });
    } finally {
      setSaving(false);
    }
  };

  const handlePrefSave = async () => {
    setPrefSaving(true);
    const ok = await BPUApi.updatePreferences({ weekly_emails: weeklyEmails });
    setPrefMsg(ok
      ? { type: 'ok', text: 'Preferences saved.' }
      : { type: 'err', text: 'Could not save preferences.' }
    );
    setPrefSaving(false);
  };

  const handleSmsPrefSave = async () => {
    setSmsPrefSaving(true);
    const ok = await BPUApi.updatePreferences({ sms_notifications: smsNotifications });
    setSmsPrefMsg(ok
      ? { type: 'ok', text: 'Preferences saved.' }
      : { type: 'err', text: 'Could not save preferences.' }
    );
    setSmsPrefSaving(false);
  };

  const handleHistorySave = async () => {
    setHistorySaving(true);
    setHistoryMsg(null);
    try {
      const res = await fetch('/api/member/history', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ experiences, educations, certifications }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Save failed.');
      setHistoryMsg({ type: 'ok', text: 'History saved successfully.' });
      openToast('Work history saved!');
    } catch (err: unknown) {
      setHistoryMsg({ type: 'err', text: err instanceof Error ? err.message : 'Could not save history.' });
    } finally {
      setHistorySaving(false);
    }
  };

  const handlePhotoUpload = async (file: File) => {
    if (!file.type.startsWith('image/')) {
      setPhotoMsg({ type: 'err', text: 'Please select an image file (JPEG, PNG, WebP).' });
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      setPhotoMsg({ type: 'err', text: 'Photo must be under 5 MB.' });
      return;
    }
    const localPreview = URL.createObjectURL(file);
    setPhotoUrl(localPreview);
    setPhotoUploading(true);
    setPhotoMsg(null);
    try {
      const fd = new FormData();
      fd.append('photo', file);
      const res = await fetch('/api/member/photo', { method: 'POST', body: fd });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Upload failed.');
      setPhotoUrl(data.photo_url);
      setPhotoMsg({ type: 'ok', text: 'Profile photo updated.' });
    } catch (err: unknown) {
      setPhotoUrl(user.photo_url ?? null);
      setPhotoMsg({ type: 'err', text: err instanceof Error ? err.message : 'Could not upload photo.' });
    } finally {
      setPhotoUploading(false);
      URL.revokeObjectURL(localPreview);
    }
  };

  const handleCoverUpload = async (file: File) => {
    if (!file.type.startsWith('image/')) {
      setCoverMsg({ type: 'err', text: 'Please select an image file (JPEG, PNG, WebP).' });
      return;
    }
    if (file.size > 8 * 1024 * 1024) {
      setCoverMsg({ type: 'err', text: 'Cover photo must be under 8 MB.' });
      return;
    }
    const localPreview = URL.createObjectURL(file);
    setCoverUrl(localPreview);
    setCoverUploading(true);
    setCoverMsg(null);
    try {
      const fd = new FormData();
      fd.append('cover_photo', file);
      const res = await fetch('/api/member/cover-photo', { method: 'POST', body: fd });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Upload failed.');
      setCoverUrl(data.cover_photo_url);
      setCoverMsg({ type: 'ok', text: 'Cover photo updated.' });
    } catch (err: unknown) {
      setCoverUrl(user.cover_photo_url ?? null);
      setCoverMsg({ type: 'err', text: err instanceof Error ? err.message : 'Could not upload cover photo.' });
    } finally {
      setCoverUploading(false);
      URL.revokeObjectURL(localPreview);
    }
  };

  const liveUser: BPUUser = { ...user, profile: { ...user.profile, ...editForm }, photo_url: photoUrl ?? undefined };
  const passportNo = `BPU-${String(user.id).slice(-4).padStart(4, '0')}`;
  const heroName = [(editForm.first_name as string), (editForm.last_name as string)].filter(Boolean).join(' ') || user.display_name || 'Your Name';
  const heroTitle = (editForm.job_title as string) || '';
  const heroEmployer = (editForm.current_employer as string) || '';
  const heroLocation = [(editForm.location_city as string), (editForm.country_location as string)].filter(Boolean).join(', ');

  const [heroCopied, setHeroCopied] = React.useState(false);
  const profileUrl = `https://web.blackprofessionals.uk/members/${user.username}`;
  const copyProfileLink = async () => {
    await navigator.clipboard.writeText(profileUrl).catch(() => {});
    setHeroCopied(true);
    openToast('Profile link copied!');
    setTimeout(() => setHeroCopied(false), 2000);
  };

  const activeCoverStyle: React.CSSProperties = coverUrl
    ? { backgroundImage: `url(${coverUrl})`, backgroundSize: 'cover', backgroundPosition: 'center' }
    : COVER_THEMES[coverThemeIdx].style;

  const btnSave: React.CSSProperties = {
    padding: '7px 20px', borderRadius: 10, background: TERRA, color: PAPER,
    border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`,
    fontSize: 11, fontWeight: 800, letterSpacing: '0.06em', textTransform: 'uppercase' as const,
    cursor: 'pointer', opacity: saving ? 0.7 : 1,
  };
  const btnHistSave: React.CSSProperties = { ...btnSave, opacity: historySaving ? 0.7 : 1 };

  /* ── field helpers (unchanged) ── */
  const F = 'w-full px-2.5 py-1.5 text-xs border-2 rounded-lg bg-white font-medium focus:outline-none';
  const FL = 'block text-[10px] font-extrabold uppercase mb-1' as const;
  const fstyle: React.CSSProperties = { borderColor: DARK };

  return (
    <div style={{ maxWidth: 1380, margin: '0 auto', padding: '0 20px 24px', fontFamily: '"Inter", sans-serif' }}>

      {/* ═══════════════════════════════════════
          HERO IDENTITY BANNER
      ═══════════════════════════════════════ */}
      <section style={{ ...brutalCard, marginBottom: 20 }}>
        {/* Dark strip */}
        <div
          style={{
            ...activeCoverStyle,
            position: 'relative',
            cursor: 'default',
            outline: coverDragOver ? `2px dashed ${TERRA}` : undefined,
          }}
          className="px-5 sm:px-7 py-5 sm:py-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 transition-all"
        >
          {/* cover overlay dimmer */}
          {coverUrl && <div style={{ position: 'absolute', inset: 0, background: 'rgba(0,0,0,0.55)' }} />}
          {coverUploading ? (
            <div style={{ position: 'absolute', inset: 0, display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 2, background: 'rgba(0,0,0,0.6)' }}>
              <svg className="animate-spin w-5 h-5 text-white" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
            </div>
          ) : (
            /* centered cover-photo CTA — always visible, clickable */
            <button
              type="button"
              onClick={e => { e.stopPropagation(); coverInputRef.current?.click(); }}
              style={{ position: 'absolute', top: '50%', left: '50%', transform: 'translate(-50%,-50%)', zIndex: 2, display: 'flex', flexDirection: 'column', alignItems: 'center', gap: 4, background: 'rgba(0,0,0,0.45)', border: '1.5px dashed rgba(255,255,255,0.4)', borderRadius: 10, padding: '8px 16px', cursor: 'pointer', backdropFilter: 'blur(2px)', transition: 'background 0.15s' }}
              onMouseEnter={e => (e.currentTarget.style.background = 'rgba(0,0,0,0.65)')}
              onMouseLeave={e => (e.currentTarget.style.background = 'rgba(0,0,0,0.45)')}
            >
              <svg style={{ width: 18, height: 18, color: TERRA }} fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
              </svg>
              <span style={{ fontSize: 9, fontWeight: 800, letterSpacing: '0.1em', textTransform: 'uppercase', color: 'rgba(255,255,255,0.85)', whiteSpace: 'nowrap' }}>
                {coverUrl ? 'Change cover photo' : 'Add cover photo'}
              </span>
            </button>
          )}

          {/* Left: avatar + name */}
          <div className="flex items-center gap-4 relative z-10">
            {/* Avatar */}
            <div
              onClick={e => { e.stopPropagation(); photoInputRef.current?.click(); }}
              title="Click to change photo"
              className="group"
              style={{ position: 'relative', width: 72, height: 72, borderRadius: 14, border: '2px solid rgba(255,255,255,0.3)', overflow: 'hidden', background: '#1F242D', cursor: 'pointer', flexShrink: 0 }}
            >
              {photoUrl ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={photoUrl} alt={heroName} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
              ) : (
                <div style={{ width: '100%', height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: 26, fontWeight: 900, color: '#fff' }}>
                  {(heroName[0] ?? '?').toUpperCase()}
                </div>
              )}
              {photoUploading && (
                <div style={{ position: 'absolute', inset: 0, background: 'rgba(0,0,0,0.6)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  <svg className="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                </div>
              )}
              {/* Always-visible camera badge */}
              <span style={{ position: 'absolute', bottom: 4, right: 4, width: 20, height: 20, borderRadius: '50%', background: TERRA, border: `2px solid #fff`, display: 'flex', alignItems: 'center', justifyContent: 'center', pointerEvents: 'none' }}>
                <svg style={{ width: 10, height: 10, color: '#fff' }} fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><circle cx="12" cy="13" r="3"/>
                </svg>
              </span>
            </div>

            {/* Name + badges + meta */}
            <div>
              <div className="flex flex-wrap items-center gap-2 mb-1">
                <span className="px-2 py-0.5 rounded text-white text-[9px] font-extrabold uppercase tracking-wider border border-black"
                  style={{ background: TERRA }}>Official BPU UK Profile</span>
                <span className="px-2 py-0.5 rounded text-[9px] font-extrabold uppercase tracking-wider"
                  style={{ background: '#DCFCE7', color: '#166534', border: '1px solid rgba(22,101,52,0.25)' }}>✓ BPU Verified</span>
              </div>
              <h1 className="text-xl sm:text-2xl font-black tracking-tight text-white uppercase leading-tight">{heroName.toUpperCase()}</h1>
              {(heroTitle || heroEmployer) && (
                <p className="text-xs font-bold mt-0.5" style={{ color: 'rgba(255,255,255,0.75)' }}>
                  {heroTitle}{heroEmployer ? <span style={{ color: 'rgba(255,255,255,0.5)' }}> · {heroEmployer}</span> : null}
                </p>
              )}
              {heroLocation && (
                <p className="text-xs font-mono mt-0.5 flex items-center gap-1" style={{ color: 'rgba(255,255,255,0.6)' }}>
                  <svg style={{ width: 12, height: 12, color: TERRA, flexShrink: 0 }} fill="currentColor" viewBox="0 0 20 20"><path fillRule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clipRule="evenodd"/></svg>
                  {heroLocation}
                </p>
              )}
              {(photoMsg || coverMsg) && (
                <p className="text-[10px] font-bold mt-1" style={{ color: (photoMsg || coverMsg)?.type === 'ok' ? '#86efac' : '#fca5a5' }}>
                  {photoMsg?.text || coverMsg?.text}
                </p>
              )}
            </div>
          </div>

          {/* Right: stat strip + share */}
          <div className="flex flex-col sm:flex-row lg:flex-col items-start sm:items-center lg:items-end justify-between gap-2.5 relative z-10">

            {/* Stat strip + share */}
            <div className="flex flex-wrap items-center gap-2.5">
              <div
                className="grid text-center overflow-hidden"
                style={{
                  gridTemplateColumns: `repeat(${(editForm.years_of_experience as string) ? 3 : 2}, 1fr)`,
                  border: `2px solid ${DARK}`, borderRadius: 10, background: PAPER,
                  boxShadow: `2px 2px 0 ${DARK}`,
                }}
              >
                {(editForm.years_of_experience as string) && (
                  <div style={{ padding: '5px 10px', borderRight: `2px solid ${DARK}` }}>
                    <div style={{ fontSize: 8, fontWeight: 800, textTransform: 'uppercase', letterSpacing: '0.07em', color: '#9ca3af' }}>Exp</div>
                    <div style={{ fontSize: 11, fontWeight: 900, fontFamily: 'monospace', color: TERRA }}>{(editForm.years_of_experience as string)} YRS</div>
                  </div>
                )}
                <div style={{ padding: '5px 10px', borderRight: `2px solid ${DARK}` }}>
                  <div style={{ fontSize: 8, fontWeight: 800, textTransform: 'uppercase', letterSpacing: '0.07em', color: '#9ca3af' }}>Sector</div>
                  <div style={{ fontSize: 10, fontWeight: 900, fontFamily: 'monospace', color: DARK, maxWidth: 80, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{(editForm.industry as string) || '—'}</div>
                </div>
                <div style={{ padding: '5px 10px' }}>
                  <div style={{ fontSize: 8, fontWeight: 800, textTransform: 'uppercase', letterSpacing: '0.07em', color: '#9ca3af' }}>ID</div>
                  <div style={{ fontSize: 11, fontWeight: 900, fontFamily: 'monospace', color: TERRA }}>{passportNo}</div>
                </div>
              </div>

              {/* Share button */}
              <button
                onClick={copyProfileLink}
                className="flex items-center gap-1.5 transition-all"
                style={{
                  padding: '8px 14px', borderRadius: 10,
                  background: heroCopied ? DARK : PAPER, color: heroCopied ? PAPER : DARK,
                  border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`,
                  fontSize: 11, fontWeight: 800, letterSpacing: '0.06em', textTransform: 'uppercase',
                }}
              >
                <svg style={{ width: 12, height: 12 }} fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                </svg>
                {heroCopied ? 'Copied!' : 'Share'}
              </button>
            </div>
          </div>

          {/* Hidden cover file input */}
          <input ref={coverInputRef} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only"
            onChange={e => { const f = e.target.files?.[0]; if (f) handleCoverUpload(f); (e.target as HTMLInputElement).value = ''; }} />
          {/* Hidden photo file input */}
          <input ref={photoInputRef} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only"
            onChange={e => { const f = e.target.files?.[0]; if (f) handlePhotoUpload(f); (e.target as HTMLInputElement).value = ''; }} />
        </div>
      </section>

      {/* ═══════════════════════════════════════
          12-COL WORKSPACE
      ═══════════════════════════════════════ */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {/* ══ LEFT (7 cols): form accordions ══ */}
        <div className="lg:col-span-7 flex flex-col gap-5 min-w-0">

          {/* CV upload bar */}
          <InlineCVUpload cvUrl={user.cv_url} cvParsedAt={cvParsedAt} onParsed={() => window.location.reload()} />

          {/* ── MY PROFILE section ── */}
          <div>
            <div className="flex items-center justify-between mb-2.5">
              <h2 className="text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5" style={{ color: TERRA }}>
                <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                My Profile
              </h2>
            </div>
            {saveMsg && (
              <div className={`text-xs font-bold mb-2 px-3 py-2 rounded-lg ${saveMsg.type === 'ok' ? 'text-green-700 bg-green-50' : 'text-red-600 bg-red-50'}`}
                style={{ border: `1.5px solid ${saveMsg.type === 'ok' ? '#86efac' : '#fca5a5'}` }}>
                {saveMsg.text}
              </div>
            )}

            <div className="columns-1 md:columns-2 gap-3">
              {/* Account */}
              <Accordion label="Account" hint={[profile.first_name, profile.last_name].filter(Boolean).join(' ') || user.display_name}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Display name</label>
                    <input className={F} style={fstyle} value={[profile.first_name, profile.last_name].filter(Boolean).join(' ') || user.display_name} disabled readOnly />
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Email</label>
                    <input className={F} style={fstyle} value={user.email} disabled readOnly />
                  </div>
                </div>
                <UsernameEditor currentUsername={user.username} />
              </Accordion>

              {/* Personal Details */}
              <Accordion label="Personal Details" hint={[profile.first_name, profile.last_name].filter(Boolean).join(' ') || undefined}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  {([
                    ['First name',  'first_name'],
                    ['Last name',   'last_name'],
                    ['Phone',       'phone_number'],
                  ] as [string, keyof ACFProfile][]).map(([lbl, key]) => (
                    <div key={key}>
                      <label className={FL} style={{ color: '#6b7280' }}>{lbl}</label>
                      <input className={F} style={fstyle} value={(editForm[key] as string) || ''} onChange={e => setEditForm(f => ({ ...f, [key]: e.target.value }))} />
                    </div>
                  ))}
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Date of birth</label>
                    <input type="date" className={F} style={fstyle} value={(editForm.birthday as string) || ''} onChange={e => setEditForm(f => ({ ...f, birthday: e.target.value }))} />
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Gender</label>
                    <select className={F} style={fstyle} value={(editForm.what_is_your_gender as string) || ''} onChange={e => setEditForm(f => ({ ...f, what_is_your_gender: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Male', 'Female', 'Prefer Not to Say', 'Others'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Sexuality</label>
                    <select className={F} style={fstyle} value={(editForm.your_sexuality as string) || ''} onChange={e => setEditForm(f => ({ ...f, your_sexuality: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Asexual', 'Bisexual', 'Gay', 'Intersex', 'Lesbian', 'Queer', 'Straight', 'Transgender', 'Prefer not to say'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

              {/* Location */}
              <Accordion label="Location" hint={[profile.location_city, profile.country_location].filter(Boolean).join(', ') || undefined}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div className="sm:col-span-2">
                    <label className={FL} style={{ color: '#6b7280' }}>Country</label>
                    <select className={F} style={fstyle} value={(editForm.country_location as string) || ''} onChange={e => setEditForm(f => ({ ...f, country_location: e.target.value }))}>
                      <option value="">Select…</option>
                      {[
                        'United Kingdom',
                        'Afghanistan','Albania','Algeria','Andorra','Angola','Antigua and Barbuda','Argentina','Armenia','Australia','Austria','Azerbaijan','Bahamas','Bahrain','Bangladesh','Barbados','Belarus','Belgium','Belize','Benin','Bhutan','Bolivia','Bosnia and Herzegovina','Botswana','Brazil','Brunei','Bulgaria','Burkina Faso','Burundi','Cabo Verde','Cambodia','Cameroon','Canada','Central African Republic','Chad','Chile','China','Colombia','Comoros','Congo','Costa Rica','Croatia','Cuba','Cyprus','Czech Republic','Denmark','Djibouti','Dominica','Dominican Republic','Ecuador','Egypt','El Salvador','Equatorial Guinea','Eritrea','Estonia','Eswatini','Ethiopia','Fiji','Finland','France','Gabon','Gambia','Georgia','Germany','Ghana','Greece','Grenada','Guatemala','Guinea','Guinea-Bissau','Guyana','Haiti','Honduras','Hungary','Iceland','India','Indonesia','Iran','Iraq','Ireland','Israel','Italy','Jamaica','Japan','Jordan','Kazakhstan','Kenya','Kiribati','Kuwait','Kyrgyzstan','Laos','Latvia','Lebanon','Lesotho','Liberia','Libya','Liechtenstein','Lithuania','Luxembourg','Madagascar','Malawi','Malaysia','Maldives','Mali','Malta','Marshall Islands','Mauritania','Mauritius','Mexico','Micronesia','Moldova','Monaco','Mongolia','Montenegro','Morocco','Mozambique','Myanmar','Namibia','Nauru','Nepal','Netherlands','New Zealand','Nicaragua','Niger','Nigeria','North Korea','North Macedonia','Norway','Oman','Pakistan','Palau','Palestine','Panama','Papua New Guinea','Paraguay','Peru','Philippines','Poland','Portugal','Qatar','Romania','Russia','Rwanda','Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Samoa','San Marino','Sao Tome and Principe','Saudi Arabia','Senegal','Serbia','Seychelles','Sierra Leone','Singapore','Slovakia','Slovenia','Solomon Islands','Somalia','South Africa','South Korea','South Sudan','Spain','Sri Lanka','Sudan','Suriname','Sweden','Switzerland','Syria','Taiwan','Tajikistan','Tanzania','Thailand','Timor-Leste','Togo','Tonga','Trinidad and Tobago','Tunisia','Turkey','Turkmenistan','Tuvalu','Uganda','Ukraine','United Arab Emirates','United States','Uruguay','Uzbekistan','Vanuatu','Vatican City','Venezuela','Vietnam','Yemen','Zambia','Zimbabwe',
                      ].map(c => <option key={c} value={c}>{c}</option>)}
                    </select>
                  </div>
                  {editForm.country_location === 'United Kingdom' && (
                    <div>
                      <label className={FL} style={{ color: '#6b7280' }}>Where in the UK?</label>
                      <select className={F} style={fstyle} value={(editForm.where_in_the_uk as string) || ''} onChange={e => setEditForm(f => ({ ...f, where_in_the_uk: e.target.value }))}>
                        <option value="">Select…</option>
                        {['England', 'Scotland', 'Wales', 'Northern Ireland'].map(o => <option key={o} value={o}>{o}</option>)}
                      </select>
                    </div>
                  )}
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>City</label>
                    <input className={F} style={fstyle} value={(editForm.location_city as string) || ''} onChange={e => setEditForm(f => ({ ...f, location_city: e.target.value }))} />
                  </div>
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

              {/* Background */}
              <Accordion label="Background" hint={profile.level_of_education || undefined}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Education level</label>
                    <select className={F} style={fstyle} value={(editForm.level_of_education as string) || ''} onChange={e => setEditForm(f => ({ ...f, level_of_education: e.target.value }))}>
                      <option value="">Select…</option>
                      {["High School","Bachelor's Degree","Professional Qualification","Masters Degree","PhD","Other","Prefer Not to Answer"].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Ethnicity</label>
                    <select className={F} style={fstyle} value={(editForm.how_would_you_best_describe_your_ethnicity as string) || ''} onChange={e => setEditForm(f => ({ ...f, how_would_you_best_describe_your_ethnicity: e.target.value }))}>
                      <option value="">Select…</option>
                      {['African','Asian','Black British','Black Caribbean','Gypsy or Irish Traveller','Hispanic','Mixed Ethnic Group','Other Black Background','White'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>First-gen immigrant?</label>
                    <select className={F} style={fstyle} value={(editForm['first-generation_immigrant'] as string) || ''} onChange={e => setEditForm(f => ({ ...f, 'first-generation_immigrant': e.target.value }))}>
                      <option value="">Select…</option>
                      <option value="Yes">Yes</option>
                      <option value="No">No</option>
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Disability</label>
                    <select className={F} style={fstyle} value={(editForm.do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of as string) || ''} onChange={e => setEditForm(f => ({ ...f, do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of: e.target.value }))}>
                      <option value="">Select…</option>
                      {['No Disability','Cognitive or learning disability','Hearing impairment','Mobility impairment','Visual impairment','Others (Input below)'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  {editForm.do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of === 'Others (Input below)' && (
                    <div className="sm:col-span-2">
                      <label className={FL} style={{ color: '#6b7280' }}>Describe disability</label>
                      <input className={F} style={fstyle} placeholder="Describe…" value={(editForm.other_disability as string) || ''} onChange={e => setEditForm(f => ({ ...f, other_disability: e.target.value }))} />
                    </div>
                  )}
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

              {/* Career */}
              <Accordion label="Career" hint={profile.industryfield_of_expertise || undefined}>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Employment status</label>
                    <select className={F} style={fstyle} value={(editForm.current_employment_status as string) || ''} onChange={e => setEditForm(f => ({ ...f, current_employment_status: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Employed Full-Time','Employed Part-Time','Self-employed','Not employed but looking for work','Not employed and not looking for work','Retired','Student','Prefer Not to Answer'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Industry</label>
                    <select className={F} style={fstyle} value={(editForm.industry as string) || ''} onChange={e => setEditForm(f => ({ ...f, industry: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Accounting','Administration & Office Support','Advertising, Arts & Media','Banking & Financial Services','Call Centre & Customer Service','Community Services & Development','Construction','Consulting & Strategy','Education & Training','Engineering','Farming, Animals & Conservation','Government & Defence','Healthcare & Medical','Hospitality & Tourism','Human Resources & Recruitment','Information & Communication Technology','Insurance & Superannuation','Legal','Manufacturing, Transport & Logistics','Marketing & Communications','Mining, Resources & Energy','Real Estate & Property','Retail & Consumer Products','Sales','Science & Technology','Self Employment','Sport & Recreation','Trades & Services','Other'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Field of expertise</label>
                    <select className={F} style={fstyle} value={(editForm.industryfield_of_expertise as string) || ''} onChange={e => setEditForm(f => ({ ...f, industryfield_of_expertise: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Accounting & Finance','Administration','Arts & Design','Business Development','Consulting','Customer Service','Data & Analytics','Education','Engineering','Healthcare','HR & Recruitment','IT & Software','Law & Legal Services','Logistics & Supply Chain','Management','Marketing & Communications','Media & Journalism','Operations','Policy & Government','Project Management','Property & Real Estate','Research & Science','Sales','Social Work & Community','Sport & Fitness','Other'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Years of experience</label>
                    <select className={F} style={fstyle} value={(editForm.years_of_experience as string) || ''} onChange={e => setEditForm(f => ({ ...f, years_of_experience: e.target.value }))}>
                      <option value="">Select…</option>
                      {[...Array.from({ length: 40 }, (_, i) => String(i + 1)), '40+'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                  </div>
                  {editForm.industryfield_of_expertise === 'Other' && (
                    <div className="sm:col-span-2">
                      <label className={FL} style={{ color: '#6b7280' }}>Specify field</label>
                      <input className={F} style={fstyle} placeholder="Your field…" value={(editForm.expertise_not_listed as string) || ''} onChange={e => setEditForm(f => ({ ...f, expertise_not_listed: e.target.value }))} />
                    </div>
                  )}
                  <div className="sm:col-span-2">
                    <label className={FL} style={{ color: '#6b7280' }}>Skills (comma-separated)</label>
                    <input className={F} style={fstyle} placeholder="e.g. React, Product Strategy, SQL" value={(editForm.skills_separate as string) || ''} onChange={e => setEditForm(f => ({ ...f, skills_separate: e.target.value }))} />
                  </div>
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

              {/* Bio */}
              <Accordion
                label="Bio"
                badge={profile.user_bio ? <span className="px-1.5 py-0.5 rounded text-[9px] font-extrabold" style={{ background: '#dcfce7', color: '#166534' }}>Added</span> : undefined}
              >
                <div>
                  <label className={FL} style={{ color: '#6b7280' }}>Professional biography</label>
                  <textarea
                    className={F}
                    style={{ ...fstyle, minHeight: 80, resize: 'vertical' }}
                    placeholder="Write a short professional bio…"
                    value={(editForm.user_bio as string) || ''}
                    onChange={e => setEditForm(f => ({ ...f, user_bio: e.target.value }))}
                  />
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

              {/* Passport Details — accent border, default open only when incomplete */}
              <Accordion
                label="Passport Details"
                accentBorder
                defaultOpen={completionPercent < 100}
                badge={
                  missingFields.length === 0
                    ? <span className="px-1.5 py-0.5 rounded text-[9px] font-extrabold" style={{ background: '#dcfce7', color: '#166534' }}>Complete</span>
                    : <span className="px-1.5 py-0.5 rounded text-[9px] font-extrabold" style={{ background: '#fef9c3', color: '#92400e' }}>{missingFields.length} missing</span>
                }
              >
                <span className="inline-block text-[10px] font-bold uppercase px-1.5 py-0.5 rounded mb-2"
                  style={{ background: '#fef9c3', color: '#92400e' }}>Powers your public passport card</span>

                {/* Profile + cover photos */}
                <div className="mb-3">
                  <div className="flex items-start gap-3 flex-wrap mb-1">
                    <div>
                      <label className={FL} style={{ color: '#6b7280' }}>Profile photo</label>
                      <div
                        className="relative flex-shrink-0 w-20 h-20 rounded-xl overflow-hidden cursor-pointer group"
                        style={{ border: `2px solid ${DARK}`, background: DARK }}
                        onClick={() => photoInputRef.current?.click()}
                      >
                        {photoUrl ? (
                          // eslint-disable-next-line @next/next/no-img-element
                          <img src={photoUrl} alt="Profile" className="w-full h-full object-cover" />
                        ) : (
                          <div className="w-full h-full flex items-center justify-center text-2xl font-black text-white select-none">{(user.display_name?.[0] ?? '?').toUpperCase()}</div>
                        )}
                        <div className="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                          <span className="text-white text-[10px] font-bold text-center leading-tight px-1">Change<br/>Photo</span>
                        </div>
                        {photoUploading && (
                          <div className="absolute inset-0 bg-black/60 flex items-center justify-center">
                            <svg className="animate-spin w-5 h-5 text-white" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                          </div>
                        )}
                      </div>
                      {photoMsg && <div className={`mt-1 text-[10px] font-bold ${photoMsg.type === 'ok' ? 'text-green-700' : 'text-red-600'}`}>{photoMsg.text}</div>}
                    </div>
                    <div className="flex-1 min-w-[140px]">
                      <label className={FL} style={{ color: '#6b7280' }}>Cover photo</label>
                      <div
                        className={`relative w-full rounded-xl overflow-hidden border-2 border-dashed cursor-pointer transition-colors ${coverDragOver ? 'bg-orange-50' : 'bg-white hover:bg-neutral-50'}`}
                        style={{ height: 80, borderColor: coverDragOver ? TERRA : '#d1d5db' }}
                        onClick={() => coverInputRef.current?.click()}
                        onDragOver={e => { e.preventDefault(); setCoverDragOver(true); }}
                        onDragLeave={() => setCoverDragOver(false)}
                        onDrop={e => { e.preventDefault(); setCoverDragOver(false); const f = e.dataTransfer.files[0]; if (f) handleCoverUpload(f); }}
                      >
                        {coverUrl ? (
                          // eslint-disable-next-line @next/next/no-img-element
                          <img src={coverUrl} alt="Cover" className="w-full h-full object-cover" />
                        ) : (
                          <div className="absolute inset-0 flex flex-col items-center justify-center gap-1 text-center p-2" style={{ background: DARK }}>
                            <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            <p className="text-[10px] font-bold text-neutral-500">Cover photo</p>
                            <p className="text-[9px] text-neutral-600">1200×300 · max 8 MB</p>
                          </div>
                        )}
                        {coverUrl && <div className="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity"><span className="text-white text-xs font-bold">Change Cover</span></div>}
                        {coverUploading && <div className="absolute inset-0 bg-black/60 flex items-center justify-center"><svg className="animate-spin w-5 h-5 text-white" fill="none" viewBox="0 0 24 24"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg></div>}
                      </div>
                      {coverMsg && <div className={`mt-1 text-[10px] font-bold ${coverMsg.type === 'ok' ? 'text-green-700' : 'text-red-600'}`}>{coverMsg.text}</div>}
                    </div>
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Job title <span style={{ color: TERRA }}>*</span></label>
                    <input className={F} style={fstyle} placeholder="e.g. Senior Product Manager" value={(editForm.job_title as string) || ''} onChange={e => setEditForm(f => ({ ...f, job_title: e.target.value }))} />
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Current employer</label>
                    <input className={F} style={fstyle} placeholder="e.g. NatWest, BlackRock" value={(editForm.current_employer as string) || ''} onChange={e => setEditForm(f => ({ ...f, current_employer: e.target.value }))} />
                  </div>
                  <div className="sm:col-span-2">
                    <label className={FL} style={{ color: '#6b7280' }}>Professional headline</label>
                    <input className={F} style={fstyle} placeholder="e.g. Fintech leader. Board-ready. Scotland-based." value={(editForm.profile_headline as string) || ''} onChange={e => setEditForm(f => ({ ...f, profile_headline: e.target.value }))} />
                    <p className="text-[10px] mt-1" style={{ color: '#9ca3af' }}>One punchy line shown on your passport and public profile.</p>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>LinkedIn URL</label>
                    <input className={F} style={fstyle} placeholder="https://linkedin.com/in/…" value={(editForm.linkedin_url as string) || ''} onChange={e => setEditForm(f => ({ ...f, linkedin_url: e.target.value }))} />
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Open to opportunities?</label>
                    <select className={F} style={fstyle} value={(editForm.open_to_opportunities as string) || ''} onChange={e => setEditForm(f => ({ ...f, open_to_opportunities: e.target.value }))}>
                      <option value="">Select…</option>
                      <option value="Yes">Yes — actively looking</option>
                      <option value="Passive">Passive — open to right role</option>
                      <option value="No">No — not looking</option>
                    </select>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Placement scheme</label>
                    <select className={F} style={fstyle} value={(editForm.placement_scheme as string) || ''} onChange={e => setEditForm(f => ({ ...f, placement_scheme: e.target.value }))}>
                      <option value="">Select…</option>
                      {['Experienced Talent','Graduate Scheme','Early Career','Executive Track','Returnship','Apprenticeship'].map(o => <option key={o} value={o}>{o}</option>)}
                    </select>
                    <p className="text-[10px] mt-1" style={{ color: '#9ca3af' }}>Shown on your profile to highlight career stage to employers.</p>
                  </div>
                  <div>
                    <label className={FL} style={{ color: '#6b7280' }}>Mentorship status</label>
                    <select className={F} style={fstyle} defaultValue={user.mentorship_status || ''} onChange={async e => {
                      const val = e.target.value;
                      setMentorshipNote(null);
                      if (val === 'Accepting Mentees') {
                        const check = await fetch('/api/paired/mentor/profile');
                        if (check.status === 401 || check.status === 403) {
                          setMentorshipNote({ type: 'warn', text: 'Complete your Paired mentor profile first.', link: '/paired/apply' });
                          (e.target as HTMLSelectElement).value = user.mentorship_status || '';
                          return;
                        }
                      }
                      const res = await fetch('/api/member/profile', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ mentorship_status: val }) });
                      if (res.ok) {
                        setMentorshipNote({ type: 'ok', text: 'Mentorship status saved.' });
                      } else {
                        const data = await res.json().catch(() => ({}));
                        if (data.requires_paired) {
                          setMentorshipNote({ type: 'warn', text: data.error || 'Complete Paired mentor profile first.', link: '/paired/apply' });
                          (e.target as HTMLSelectElement).value = user.mentorship_status || '';
                        }
                      }
                    }}>
                      <option value="">Not set</option>
                      <option value="Accepting Mentees">Accepting Mentees</option>
                      <option value="On Pause">On Pause</option>
                      <option value="Not Accepting">Not Accepting</option>
                    </select>
                    {mentorshipNote && (
                      <p className={`text-[10px] mt-1 font-medium ${mentorshipNote.type === 'warn' ? 'text-amber-700' : 'text-green-700'}`}>
                        {mentorshipNote.text}
                        {mentorshipNote.link && <a href={mentorshipNote.link} className="ml-1 underline font-bold">Set up Paired →</a>}
                      </p>
                    )}
                    {!mentorshipNote && <p className="text-[10px] mt-1" style={{ color: '#9ca3af' }}>Saves on change. &ldquo;Accepting Mentees&rdquo; requires a Paired mentor profile.</p>}
                  </div>
                </div>
                <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                  <button onClick={handleProfileSave} disabled={saving} style={btnSave}>{saving ? 'Saving…' : 'Save changes'}</button>
                </div>
              </Accordion>

            </div>
          </div>

          {/* ── WORK HISTORY & CREDENTIALS section ── */}
          <div className="columns-1 md:columns-2 gap-5">

            <div className="break-inside-avoid flex flex-col gap-3">
              <h2 className="text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5" style={{ color: TERRA }}>
                <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                Work History &amp; Credentials
              </h2>
              {historyMsg && (
                <div className={`text-xs font-bold px-3 py-2 rounded-lg ${historyMsg.type === 'ok' ? 'text-green-700 bg-green-50' : 'text-red-600 bg-red-50'}`}
                  style={{ border: `1.5px solid ${historyMsg.type === 'ok' ? '#86efac' : '#fca5a5'}` }}>
                  {historyMsg.text}
                </div>
              )}
              {cvParsedAt && <p className="text-[10px]" style={{ color: '#9ca3af' }}>Populated from your CV on {cvParsedAt}. Edit freely below.</p>}

              <Accordion label="Work Experience" hint={experiences.length > 0 ? `${experiences.length} role${experiences.length !== 1 ? 's' : ''}` : undefined}>
                <div className="space-y-3">
                  <div className="flex justify-end">
                    <button type="button" className="text-xs font-extrabold uppercase px-3 py-1.5 rounded-lg" style={{ background: DARK, color: PAPER, border: `1px solid ${DARK}` }}
                      onClick={() => setExperiences(prev => [...prev, { title: '', company: '', start_date: '', end_date: '', is_current: false, description: '' }])}>
                      + Add role
                    </button>
                  </div>
                  {experiences.length === 0 && <p className="text-xs italic" style={{ color: '#9ca3af' }}>No work experience added yet.</p>}
                  {experiences.map((exp, i) => (
                    <div key={i} className="relative p-3 space-y-2 rounded-lg" style={{ border: '1px solid #e5e7eb' }}>
                      <button type="button" className="absolute top-2 right-2 text-lg leading-none" style={{ color: '#d1d5db' }}
                        onMouseEnter={e => (e.currentTarget.style.color = '#dc2626')} onMouseLeave={e => (e.currentTarget.style.color = '#d1d5db')}
                        onClick={() => setExperiences(prev => prev.filter((_, idx) => idx !== i))}>&times;</button>
                      <div className="grid grid-cols-2 gap-2">
                        <div><label className={FL} style={{ color: '#6b7280' }}>Job title</label><input className={F} style={fstyle} placeholder="Senior Engineer" value={exp.title || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, title: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Company</label><input className={F} style={fstyle} placeholder="NatWest" value={exp.company || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, company: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Start</label><input className={F} style={fstyle} placeholder="Jan 2021" value={exp.start_date || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, start_date: e.target.value } : x))} /></div>
                        <div>
                          <label className={FL} style={{ color: '#6b7280' }}>End</label>
                          <input className={F} style={fstyle} placeholder="Mar 2024" value={exp.end_date || ''} disabled={!!exp.is_current} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, end_date: e.target.value } : x))} />
                          <label className="flex items-center gap-1.5 mt-1 cursor-pointer">
                            <input type="checkbox" checked={!!exp.is_current} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, is_current: e.target.checked, end_date: e.target.checked ? '' : x.end_date } : x))} className="w-3 h-3" />
                            <span className="text-[10px]" style={{ color: '#6b7280' }}>Currently here</span>
                          </label>
                        </div>
                        <div className="col-span-2"><label className={FL} style={{ color: '#6b7280' }}>Description</label><textarea className={F} style={{ ...fstyle, resize: 'vertical' }} rows={2} placeholder="Brief responsibilities…" value={exp.description || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, description: e.target.value } : x))} /></div>
                      </div>
                    </div>
                  ))}
                  <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                    <button onClick={handleHistorySave} disabled={historySaving} style={btnHistSave}>{historySaving ? 'Saving…' : 'Save changes'}</button>
                  </div>
                </div>
              </Accordion>

              <Accordion label="Education" hint={educations.length > 0 ? `${educations.length} entr${educations.length !== 1 ? 'ies' : 'y'}` : undefined}>
                <div className="space-y-3">
                  <div className="flex justify-end">
                    <button type="button" className="text-xs font-extrabold uppercase px-3 py-1.5 rounded-lg" style={{ background: DARK, color: PAPER, border: `1px solid ${DARK}` }}
                      onClick={() => setEducations(prev => [...prev, { institution: '', degree: '', field_of_study: '', start_year: '', end_year: '' }])}>
                      + Add education
                    </button>
                  </div>
                  {educations.length === 0 && <p className="text-xs italic" style={{ color: '#9ca3af' }}>No education added yet.</p>}
                  {educations.map((edu, i) => (
                    <div key={i} className="relative p-3 space-y-2 rounded-lg" style={{ border: '1px solid #e5e7eb' }}>
                      <button type="button" className="absolute top-2 right-2 text-lg leading-none" style={{ color: '#d1d5db' }}
                        onMouseEnter={e => (e.currentTarget.style.color = '#dc2626')} onMouseLeave={e => (e.currentTarget.style.color = '#d1d5db')}
                        onClick={() => setEducations(prev => prev.filter((_, idx) => idx !== i))}>&times;</button>
                      <div className="grid grid-cols-2 gap-2">
                        <div className="col-span-2"><label className={FL} style={{ color: '#6b7280' }}>Institution</label><input className={F} style={fstyle} placeholder="University of Edinburgh" value={edu.institution || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, institution: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Degree</label><input className={F} style={fstyle} placeholder="BSc, MBA" value={edu.degree || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, degree: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Field</label><input className={F} style={fstyle} placeholder="Computer Science" value={edu.field_of_study || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, field_of_study: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Start year</label><input className={F} style={fstyle} placeholder="2016" value={edu.start_year || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, start_year: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>End year</label><input className={F} style={fstyle} placeholder="2020" value={edu.end_year || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, end_year: e.target.value } : x))} /></div>
                      </div>
                    </div>
                  ))}
                  <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                    <button onClick={handleHistorySave} disabled={historySaving} style={btnHistSave}>{historySaving ? 'Saving…' : 'Save changes'}</button>
                  </div>
                </div>
              </Accordion>

              <Accordion label="Certifications" hint={certifications.length > 0 ? `${certifications.length} cert${certifications.length !== 1 ? 's' : ''}` : undefined}>
                <div className="space-y-3">
                  <div className="flex justify-end">
                    <button type="button" className="text-xs font-extrabold uppercase px-3 py-1.5 rounded-lg" style={{ background: DARK, color: PAPER, border: `1px solid ${DARK}` }}
                      onClick={() => setCertifications(prev => [...prev, { name: '', issuer: '', year: '' }])}>
                      + Add certification
                    </button>
                  </div>
                  {certifications.length === 0 && <p className="text-xs italic" style={{ color: '#9ca3af' }}>No certifications added yet.</p>}
                  {certifications.map((cert, i) => (
                    <div key={i} className="relative p-3 rounded-lg" style={{ border: '1px solid #e5e7eb' }}>
                      <button type="button" className="absolute top-2 right-2 text-lg leading-none" style={{ color: '#d1d5db' }}
                        onMouseEnter={e => (e.currentTarget.style.color = '#dc2626')} onMouseLeave={e => (e.currentTarget.style.color = '#d1d5db')}
                        onClick={() => setCertifications(prev => prev.filter((_, idx) => idx !== i))}>&times;</button>
                      <div className="grid grid-cols-3 gap-2">
                        <div className="col-span-2"><label className={FL} style={{ color: '#6b7280' }}>Certification name</label><input className={F} style={fstyle} placeholder="AWS Solutions Architect" value={cert.name || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, name: e.target.value } : x))} /></div>
                        <div><label className={FL} style={{ color: '#6b7280' }}>Year</label><input className={F} style={fstyle} placeholder="2023" value={cert.year || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, year: e.target.value } : x))} /></div>
                        <div className="col-span-3"><label className={FL} style={{ color: '#6b7280' }}>Issuer</label><input className={F} style={fstyle} placeholder="Amazon Web Services" value={cert.issuer || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, issuer: e.target.value } : x))} /></div>
                      </div>
                    </div>
                  ))}
                  <div className="flex justify-end pt-3 mt-1" style={{ borderTop: '1px solid #e5e7eb' }}>
                    <button onClick={handleHistorySave} disabled={historySaving} style={btnHistSave}>{historySaving ? 'Saving…' : 'Save changes'}</button>
                  </div>
                </div>
              </Accordion>

              {cvLanguages && (
                <Accordion label="Languages (from CV)">
                  <p className="text-sm">{cvLanguages}</p>
                </Accordion>
              )}
            </div>

            {/* ── PREFERENCES column ── */}
            <div className="break-inside-avoid flex flex-col gap-3">
              <h2 className="text-[11px] font-black uppercase tracking-widest flex items-center gap-1.5" style={{ color: TERRA }}>
                <span className="w-2 h-2 rounded-sm inline-block" style={{ background: TERRA }} />
                Preferences
              </h2>

              <Accordion label="Email Preferences" hint={!isPro ? 'Pro only' : undefined}>
                {isPro ? (
                  <div className="space-y-3">
                    <label className="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" checked={weeklyEmails} onChange={e => setWeeklyEmails(e.target.checked)} className="w-4 h-4" style={{ accentColor: TERRA }} />
                      <span className="text-xs font-semibold">Weekly job &amp; event digest — every Monday</span>
                    </label>
                    {prefMsg && <div className={`text-[10px] font-bold px-2 py-1 rounded ${prefMsg.type === 'ok' ? 'text-green-700 bg-green-50' : 'text-red-600 bg-red-50'}`}>{prefMsg.text}</div>}
                    <button onClick={handlePrefSave} disabled={prefSaving} style={{ ...btnSave, background: PAPER, color: DARK, opacity: prefSaving ? 0.7 : 1 }}>{prefSaving ? 'Saving…' : 'Save preferences'}</button>
                  </div>
                ) : (
                  <div className="flex items-center justify-between gap-3">
                    <p className="text-xs" style={{ color: '#6b7280' }}>Weekly job digest and notification controls are available with Pro.</p>
                    <a href="/upgrade" className="shrink-0 px-3 py-1.5 rounded text-xs font-black uppercase text-white" style={{ background: TERRA, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}>Upgrade →</a>
                  </div>
                )}
              </Accordion>

              <Accordion label="SMS Notifications">
                {profile.phone_number ? (
                  <div className="space-y-3">
                    <label className="flex items-center gap-2.5 cursor-pointer">
                      <input type="checkbox" checked={smsNotifications} onChange={e => setSmsNotifications(e.target.checked)} className="w-4 h-4" style={{ accentColor: TERRA }} />
                      <span className="text-xs font-semibold">Instant event pass &amp; security alerts via SMS</span>
                    </label>
                    {smsPrefMsg && <div className={`text-[10px] font-bold px-2 py-1 rounded ${smsPrefMsg.type === 'ok' ? 'text-green-700 bg-green-50' : 'text-red-600 bg-red-50'}`}>{smsPrefMsg.text}</div>}
                    <button onClick={handleSmsPrefSave} disabled={smsPrefSaving} style={{ ...btnSave, background: PAPER, color: DARK, opacity: smsPrefSaving ? 0.7 : 1 }}>{smsPrefSaving ? 'Saving…' : 'Save preferences'}</button>
                  </div>
                ) : (
                  <p className="text-xs" style={{ color: '#6b7280' }}>Add a phone number in Personal Details to enable SMS notifications.</p>
                )}
              </Accordion>

              {/* Save primary CTA */}
              <div className="pt-1">
                <button
                  onClick={handleProfileSave}
                  disabled={saving}
                  className="w-full py-3 px-4 rounded-xl text-white text-xs font-black uppercase tracking-wider transition-all"
                  style={{ background: TERRA, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}`, opacity: saving ? 0.7 : 1 }}
                >
                  Save &amp; Sync Digital Passport
                </button>
              </div>
            </div>
          </div>

        </div>{/* end LEFT col */}

        {/* ══ RIGHT (5 cols): sticky passport sidebar ══ */}
        <aside className="hidden lg:flex flex-col gap-4 lg:col-span-5 min-w-0" style={{ position: 'sticky', top: '4.5rem' }}>
          <div className="flex items-center justify-between">
            <h2 className="text-xs font-black uppercase tracking-widest" style={{ color: DARK }}>My Digital Passport</h2>
            <span className="text-[11px]" style={{ color: '#9ca3af' }}>Shareable identity card</span>
          </div>

          {/* Completion meter — hidden once fully complete */}
          {completionPercent < 100 && <section style={{ ...brutalCard, padding: '14px 18px' }}>
            <div className="flex items-center justify-between gap-2 mb-1.5">
              <div>
                <div className="text-[10px] font-extrabold uppercase tracking-wider" style={{ color: '#9ca3af' }}>Passport Completion</div>
                <div className="text-sm font-black mt-0.5" style={{ color: DARK }}>{completionPercent}% complete</div>
              </div>
              {missingFields.length === 0 ? (
                <span className="px-2.5 py-1 rounded text-[11px] font-extrabold" style={{ background: '#dcfce7', color: '#166534', border: '1px solid rgba(22,101,52,0.25)' }}>
                  100% Verified
                </span>
              ) : (
                <span className="px-2.5 py-1 rounded text-[11px] font-extrabold" style={{ background: '#fef9c3', color: '#92400e', border: '1px solid rgba(146,64,14,0.25)' }}>
                  {missingFields.length} field{missingFields.length !== 1 ? 's' : ''} missing
                </span>
              )}
            </div>
            <div className="w-full h-2.5 rounded-full overflow-hidden my-2.5" style={{ background: '#e5e7eb', border: '1px solid rgba(23,23,23,0.1)' }}>
              <div className="h-full transition-all duration-300" style={{ width: `${completionPercent}%`, background: TERRA }} />
            </div>
            {missingFields.length === 0 ? (
              <p className="text-[11px]" style={{ color: '#6b7280' }}>
                <strong style={{ color: '#166534' }}>All passport fields complete!</strong> Ready to share.
              </p>
            ) : (
              <p className="text-[11px]" style={{ color: '#6b7280' }}>
                Missing: <strong style={{ color: DARK }}>{missingFields.join(', ')}</strong> — fill in the form to reach 100%.
              </p>
            )}
          </section>}

          {/* PassportCard */}
          <PassportCard user={liveUser} completionPercent={completionPercent} missingFields={missingFields} />

        </aside>

      </div>

      {/* Mobile passport (below forms) */}
      <div className="lg:hidden mt-6 flex flex-col gap-4">
        <div className="flex items-center justify-between">
          <h2 className="text-xs font-black uppercase tracking-widest" style={{ color: DARK }}>My Digital Passport</h2>
          <span className="text-[11px]" style={{ color: '#9ca3af' }}>Shareable identity card</span>
        </div>
        <PassportCard user={liveUser} completionPercent={completionPercent} missingFields={missingFields} />
        <button
          onClick={copyProfileLink}
          className="py-3 px-4 rounded-xl text-white text-xs font-black uppercase tracking-wider"
          style={{ background: DARK, border: `2px solid ${DARK}`, boxShadow: `2px 2px 0 ${DARK}` }}
        >
          {heroCopied ? 'Copied!' : 'Copy Passport Link'}
        </button>
      </div>

      {/* Toast */}
      {toast && <Toast msg={toast} onClose={() => setToast(null)} />}
    </div>
  );
}
