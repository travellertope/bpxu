'use client';

import React, { useState } from 'react';
import { BPUUser, ACFProfile, WorkExperience, Education, Certification } from '@/lib/auth';
import { BPUApi } from '@/lib/api';
import PassportCard from './PassportCard';

interface Props {
  user: BPUUser;
}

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
    <div className="card card-p space-y-2">
      <div className="flex items-center justify-between gap-2">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">CV / Résumé</p>
        {cvUrl && <a href={cvUrl} target="_blank" rel="noopener noreferrer" className="text-xs font-semibold underline" style={{ color: 'var(--brand)' }}>View current CV</a>}
      </div>
      {cvParsedAt
        ? <p className="text-xs text-text-2">Last parsed {cvParsedAt}. Upload a new PDF to refresh your profile.</p>
        : <p className="text-xs text-text-2">Upload a PDF CV to auto-fill the fields below.</p>
      }
      <div className="flex items-center gap-2">
        <button
          onClick={() => inputRef.current?.click()}
          disabled={uploading}
          className="btn btn-outline btn-sm inline-flex items-center gap-1.5"
        >
          <svg width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
          {uploading ? 'Parsing…' : cvUrl ? 'Replace & re-parse' : 'Upload & parse CV'}
        </button>
        <input ref={inputRef} type="file" accept=".pdf" className="sr-only"
          onChange={e => { const f = e.target.files?.[0]; if (f) handleFile(f); e.target.value = ''; }} />
      </div>
      {msg && <div className={`alert ${msg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>{msg.text}</div>}
    </div>
  );
}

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

  const [weeklyEmails, setWeeklyEmails] = useState(false);
  const [prefSaving, setPrefSaving] = useState(false);
  const [prefMsg, setPrefMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

  const [smsNotifications, setSmsNotifications] = useState(false);
  const [smsPrefSaving, setSmsPrefSaving] = useState(false);
  const [smsPrefMsg, setSmsPrefMsg] = useState<{ type: 'ok' | 'err'; text: string } | null>(null);

  // Normalize education keys — CV parser stores 'institute'/'field'; manual edits use 'institution'/'field_of_study'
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

  const handleProfileSave = async () => {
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
    // Show local preview immediately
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
      setPhotoUrl(user.photo_url ?? null); // revert preview on error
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

  // keep a live copy of the user object so PassportCard reflects unsaved edits
  const liveUser: BPUUser = { ...user, profile: { ...user.profile, ...editForm }, photo_url: photoUrl ?? undefined };

  return (
    <div className="wrap-sm fade-up" style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>

      {/* ── Digital Passport preview ── */}
      <div>
        <div className="flex items-center justify-between mb-2">
          <h2 className="text-base font-black">My Digital Passport</h2>
          <span className="text-[11px] text-text-3">Shareable identity card</span>
        </div>
        <PassportCard user={liveUser} />
      </div>

      <div className="divider" />

      {/* ── Inline CV upload & parse ── */}
      <InlineCVUpload cvUrl={user.cv_url} cvParsedAt={cvParsedAt} onParsed={() => window.location.reload()} />

      <div className="divider" />

      <div className="flex items-start justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold">My Profile</h2>
          <p className="section-sub">This information is used for job matching, mentor pairing, and your passport.</p>
        </div>
        <div className="flex items-center gap-2 shrink-0">
          <button
            onClick={handleProfileSave}
            disabled={saving}
            className="btn btn-amber btn-sm"
          >
            {saving ? 'Saving…' : 'Save changes'}
          </button>
        </div>
      </div>

      {saveMsg && (
        <div className={`alert ${saveMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>
          {saveMsg.text}
        </div>
      )}

      <div className="card card-p space-y-5">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Account</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="field-label">Display name</label>
            <input className="field-input bg-bg" value={user.display_name} disabled readOnly />
          </div>
          <div>
            <label className="field-label">Email</label>
            <input className="field-input bg-bg" value={user.email} disabled readOnly />
          </div>
        </div>
      </div>

      <div className="card card-p space-y-5">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Personal details</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          {([
            ['First name',  'first_name'],
            ['Last name',   'last_name'],
            ['Phone',       'phone_number'],
          ] as [string, keyof ACFProfile][]).map(([label, key]) => (
            <div key={key}>
              <label className="field-label">{label}</label>
              <input
                className="field-input"
                value={(editForm[key] as string) || ''}
                onChange={e => setEditForm(f => ({ ...f, [key]: e.target.value }))}
              />
            </div>
          ))}
          <div>
            <label className="field-label">Date of birth</label>
            <input
              type="date"
              className="field-input"
              value={(editForm.birthday as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, birthday: e.target.value }))}
            />
          </div>
          <div>
            <label className="field-label">Gender</label>
            <select
              className="field-input"
              value={(editForm.what_is_your_gender as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, what_is_your_gender: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Male', 'Female', 'Prefer Not to Say', 'Others'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">Sexuality</label>
            <select
              className="field-input"
              value={(editForm.your_sexuality as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, your_sexuality: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Asexual', 'Bisexual', 'Gay', 'Intersex', 'Lesbian', 'Queer', 'Straight', 'Transgender', 'Prefer not to say'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
        </div>
      </div>

      <div className="card card-p space-y-5">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Location</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="sm:col-span-2">
            <label className="field-label">Country</label>
            <select
              className="field-input"
              value={(editForm.country_location as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, country_location: e.target.value }))}
            >
              <option value="">Select…</option>
              {[
                'United Kingdom',
                'Afghanistan','Albania','Algeria','Andorra','Angola','Antigua and Barbuda','Argentina','Armenia','Australia','Austria','Azerbaijan','Bahamas','Bahrain','Bangladesh','Barbados','Belarus','Belgium','Belize','Benin','Bhutan','Bolivia','Bosnia and Herzegovina','Botswana','Brazil','Brunei','Bulgaria','Burkina Faso','Burundi','Cabo Verde','Cambodia','Cameroon','Canada','Central African Republic','Chad','Chile','China','Colombia','Comoros','Congo','Costa Rica','Croatia','Cuba','Cyprus','Czech Republic','Denmark','Djibouti','Dominica','Dominican Republic','Ecuador','Egypt','El Salvador','Equatorial Guinea','Eritrea','Estonia','Eswatini','Ethiopia','Fiji','Finland','France','Gabon','Gambia','Georgia','Germany','Ghana','Greece','Grenada','Guatemala','Guinea','Guinea-Bissau','Guyana','Haiti','Honduras','Hungary','Iceland','India','Indonesia','Iran','Iraq','Ireland','Israel','Italy','Jamaica','Japan','Jordan','Kazakhstan','Kenya','Kiribati','Kuwait','Kyrgyzstan','Laos','Latvia','Lebanon','Lesotho','Liberia','Libya','Liechtenstein','Lithuania','Luxembourg','Madagascar','Malawi','Malaysia','Maldives','Mali','Malta','Marshall Islands','Mauritania','Mauritius','Mexico','Micronesia','Moldova','Monaco','Mongolia','Montenegro','Morocco','Mozambique','Myanmar','Namibia','Nauru','Nepal','Netherlands','New Zealand','Nicaragua','Niger','Nigeria','North Korea','North Macedonia','Norway','Oman','Pakistan','Palau','Palestine','Panama','Papua New Guinea','Paraguay','Peru','Philippines','Poland','Portugal','Qatar','Romania','Russia','Rwanda','Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Samoa','San Marino','Sao Tome and Principe','Saudi Arabia','Senegal','Serbia','Seychelles','Sierra Leone','Singapore','Slovakia','Slovenia','Solomon Islands','Somalia','South Africa','South Korea','South Sudan','Spain','Sri Lanka','Sudan','Suriname','Sweden','Switzerland','Syria','Taiwan','Tajikistan','Tanzania','Thailand','Timor-Leste','Togo','Tonga','Trinidad and Tobago','Tunisia','Turkey','Turkmenistan','Tuvalu','Uganda','Ukraine','United Arab Emirates','United States','Uruguay','Uzbekistan','Vanuatu','Vatican City','Venezuela','Vietnam','Yemen','Zambia','Zimbabwe',
              ].map(c => <option key={c} value={c}>{c}</option>)}
            </select>
          </div>
          {editForm.country_location === 'United Kingdom' && (
            <div>
              <label className="field-label">Where in the UK?</label>
              <select
                className="field-input"
                value={(editForm.where_in_the_uk as string) || ''}
                onChange={e => setEditForm(f => ({ ...f, where_in_the_uk: e.target.value }))}
              >
                <option value="">Select…</option>
                {['England', 'Scotland', 'Wales', 'Northern Ireland'].map(o => <option key={o} value={o}>{o}</option>)}
              </select>
            </div>
          )}
          <div>
            <label className="field-label">City</label>
            <input
              className="field-input"
              value={(editForm.location_city as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, location_city: e.target.value }))}
            />
          </div>
        </div>
      </div>

      <div className="card card-p space-y-5">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Background</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="field-label">Education level</label>
            <select
              className="field-input"
              value={(editForm.level_of_education as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, level_of_education: e.target.value }))}
            >
              <option value="">Select…</option>
              {["High School","Bachelor's Degree","Professional Qualification","Masters Degree","PhD","Other","Prefer Not to Answer"].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">Ethnicity</label>
            <select
              className="field-input"
              value={(editForm.how_would_you_best_describe_your_ethnicity as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, how_would_you_best_describe_your_ethnicity: e.target.value }))}
            >
              <option value="">Select…</option>
              {['African','Asian','Black British','Black Caribbean','Gypsy or Irish Traveller','Hispanic','Mixed Ethnic Group','Other Black Background','White'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">First-generation immigrant?</label>
            <select
              className="field-input"
              value={(editForm['first-generation_immigrant'] as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, 'first-generation_immigrant': e.target.value }))}
            >
              <option value="">Select…</option>
              <option value="Yes">Yes</option>
              <option value="No">No</option>
            </select>
          </div>
          <div>
            <label className="field-label">Disability</label>
            <select
              className="field-input"
              value={(editForm.do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of: e.target.value }))}
            >
              <option value="">Select…</option>
              {['No Disability','Cognitive or learning disability','Hearing impairment','Mobility impairment','Visual impairment','Others (Input below)'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          {editForm.do_you_have_any_disabilities_or_accessibility_needs_we_should_be_aware_of === 'Others (Input below)' && (
            <div className="sm:col-span-2">
              <label className="field-label">Please describe your disability</label>
              <input
                className="field-input"
                placeholder="Describe your disability…"
                value={(editForm.other_disability as string) || ''}
                onChange={e => setEditForm(f => ({ ...f, other_disability: e.target.value }))}
              />
            </div>
          )}
        </div>
      </div>

      {/* ── Passport details ── */}
      <div className="card card-p space-y-5">
        <div className="flex items-center gap-2">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Passport Details</p>
          <span className="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">Powers your public passport card</span>
        </div>

        {/* ── Profile photo uploader ── */}
        <div>
          <label className="field-label mb-2">Profile photo</label>
          <div className="flex items-start gap-4 flex-wrap">
            {/* Avatar preview */}
            <div
              className="relative flex-shrink-0 w-24 h-24 rounded-xl border-2 border-hp-dark overflow-hidden bg-hp-dark cursor-pointer group"
              onClick={() => photoInputRef.current?.click()}
              title="Click to change photo"
            >
              {photoUrl ? (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={photoUrl} alt="Profile" className="w-full h-full object-cover" />
              ) : (
                <div className="w-full h-full flex items-center justify-center text-3xl font-black text-white select-none">
                  {(user.display_name?.[0] ?? '?').toUpperCase()}
                </div>
              )}
              <div className="absolute inset-0 bg-black/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                <span className="text-white text-xs font-bold text-center leading-tight px-1">Change<br/>Photo</span>
              </div>
              {photoUploading && (
                <div className="absolute inset-0 bg-black/60 flex items-center justify-center">
                  <svg className="animate-spin w-6 h-6 text-white" fill="none" viewBox="0 0 24 24">
                    <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/>
                    <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                </div>
              )}
            </div>

            {/* Drop zone */}
            <div
              className={`flex-1 min-w-[160px] border-2 border-dashed rounded-xl p-4 flex flex-col items-center justify-center gap-1 cursor-pointer transition-colors text-center ${
                photoDragOver ? 'border-hp-accent bg-amber-50' : 'border-gray-300 hover:border-hp-dark'
              }`}
              onClick={() => photoInputRef.current?.click()}
              onDragOver={e => { e.preventDefault(); setPhotoDragOver(true); }}
              onDragLeave={() => setPhotoDragOver(false)}
              onDrop={e => {
                e.preventDefault();
                setPhotoDragOver(false);
                const f = e.dataTransfer.files[0];
                if (f) handlePhotoUpload(f);
              }}
            >
              <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} className="text-gray-400">
                <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
              </svg>
              <p className="text-xs font-bold text-text-3">
                {photoUploading ? 'Uploading…' : 'Drop photo here or click to browse'}
              </p>
              <p className="text-[11px] text-text-3">JPEG, PNG or WebP · max 5 MB</p>
            </div>

            <input
              ref={photoInputRef}
              type="file"
              accept="image/jpeg,image/png,image/webp"
              className="sr-only"
              onChange={e => { const f = e.target.files?.[0]; if (f) handlePhotoUpload(f); e.target.value = ''; }}
            />
          </div>
          {photoMsg && (
            <div className={`mt-2 text-xs font-bold ${photoMsg.type === 'ok' ? 'text-green-700' : 'text-red-600'}`}>
              {photoMsg.text}
            </div>
          )}
        </div>

        {/* ── Cover photo uploader ── */}
        <div>
          <label className="field-label mb-2">Cover photo</label>
          <div
            className={`relative w-full rounded-xl overflow-hidden border-2 border-dashed cursor-pointer transition-colors ${
              coverDragOver ? 'border-hp-accent bg-amber-50' : 'border-gray-300 hover:border-hp-dark'
            }`}
            style={{ aspectRatio: '4/1', minHeight: 80 }}
            onClick={() => coverInputRef.current?.click()}
            onDragOver={e => { e.preventDefault(); setCoverDragOver(true); }}
            onDragLeave={() => setCoverDragOver(false)}
            onDrop={e => {
              e.preventDefault();
              setCoverDragOver(false);
              const f = e.dataTransfer.files[0];
              if (f) handleCoverUpload(f);
            }}
          >
            {coverUrl ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={coverUrl} alt="Cover" className="w-full h-full object-cover" />
            ) : (
              <div className="absolute inset-0 flex flex-col items-center justify-center gap-1 text-center p-4" style={{ background: '#111317' }}>
                <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="#F3ECE0" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                  <rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>
                </svg>
                <p className="text-xs font-bold text-gray-400">Drop cover photo or click to browse</p>
                <p className="text-[11px] text-gray-500">JPEG, PNG or WebP · max 8 MB · recommended 1200×300</p>
              </div>
            )}
            {coverUrl && (
              <div className="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity">
                <span className="text-white text-xs font-bold">Change Cover Photo</span>
              </div>
            )}
            {coverUploading && (
              <div className="absolute inset-0 bg-black/60 flex items-center justify-center">
                <svg className="animate-spin w-6 h-6 text-white" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/>
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
              </div>
            )}
          </div>
          <input
            ref={coverInputRef}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            className="sr-only"
            onChange={e => { const f = e.target.files?.[0]; if (f) handleCoverUpload(f); e.target.value = ''; }}
          />
          {coverMsg && (
            <div className={`mt-2 text-xs font-bold ${coverMsg.type === 'ok' ? 'text-green-700' : 'text-red-600'}`}>
              {coverMsg.text}
            </div>
          )}
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="field-label">Job title <span className="text-brand">*</span></label>
            <input
              className="field-input"
              placeholder="e.g. Senior Product Manager"
              value={(editForm.job_title as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, job_title: e.target.value }))}
            />
          </div>
          <div>
            <label className="field-label">Current employer</label>
            <input
              className="field-input"
              placeholder="e.g. NatWest, BlackRock, NHS"
              value={(editForm.current_employer as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, current_employer: e.target.value }))}
            />
          </div>
          <div className="sm:col-span-2">
            <label className="field-label">Professional headline</label>
            <input
              className="field-input"
              placeholder="e.g. Fintech leader. Board-ready. Scotland-based."
              value={(editForm.profile_headline as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, profile_headline: e.target.value }))}
            />
            <p className="text-[11px] text-text-3 mt-1">One punchy line that appears on your passport card and public profile.</p>
          </div>
          <div>
            <label className="field-label">LinkedIn profile URL</label>
            <input
              className="field-input"
              placeholder="https://linkedin.com/in/your-name"
              value={(editForm.linkedin_url as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, linkedin_url: e.target.value }))}
            />
          </div>
          <div>
            <label className="field-label">Open to opportunities?</label>
            <select
              className="field-input"
              value={(editForm.open_to_opportunities as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, open_to_opportunities: e.target.value }))}
            >
              <option value="">Select…</option>
              <option value="Yes">Yes — actively looking</option>
              <option value="Passive">Passive — open to the right role</option>
              <option value="No">No — not looking right now</option>
            </select>
          </div>
          <div>
            <label className="field-label">Placement scheme</label>
            <select
              className="field-input"
              value={(editForm.placement_scheme as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, placement_scheme: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Experienced Talent', 'Graduate Scheme', 'Early Career', 'Executive Track', 'Returnship', 'Apprenticeship'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
            <p className="text-[11px] text-text-3 mt-1">Shown on your public profile to highlight your career stage to employers.</p>
          </div>
          <div>
            <label className="field-label">Mentorship status</label>
            <select
              className="field-input"
              defaultValue={user.mentorship_status || ''}
              onChange={async e => {
                const val = e.target.value;
                setMentorshipNote(null);

                if (val === 'Accepting Mentees') {
                  // Require a completed Paired mentor profile
                  const check = await fetch('/api/paired/mentor/profile');
                  if (check.status === 401 || check.status === 403) {
                    setMentorshipNote({
                      type: 'warn',
                      text: 'To accept mentees you must first complete your Paired mentor profile.',
                      link: '/paired/apply',
                    });
                    // Reset select visually
                    (e.target as HTMLSelectElement).value = user.mentorship_status || '';
                    return;
                  }
                }

                const res = await fetch('/api/member/profile', {
                  method: 'POST',
                  headers: { 'Content-Type': 'application/json' },
                  body: JSON.stringify({ mentorship_status: val }),
                });
                if (res.ok) {
                  setMentorshipNote({ type: 'ok', text: 'Mentorship status saved.' });
                } else {
                  const data = await res.json().catch(() => ({}));
                  if (data.requires_paired) {
                    setMentorshipNote({
                      type: 'warn',
                      text: data.error || 'Complete your Paired mentor profile first.',
                      link: '/paired/apply',
                    });
                    (e.target as HTMLSelectElement).value = user.mentorship_status || '';
                  }
                }
              }}
            >
              <option value="">Not set</option>
              <option value="Accepting Mentees">Accepting Mentees</option>
              <option value="On Pause">On Pause</option>
              <option value="Not Accepting">Not Accepting</option>
            </select>
            {mentorshipNote && (
              <p className={`text-[11px] mt-1 font-medium ${mentorshipNote.type === 'warn' ? 'text-amber-700' : 'text-green-700'}`}>
                {mentorshipNote.text}
                {mentorshipNote.link && (
                  <a href={mentorshipNote.link} className="ml-1 underline font-bold">Set up Paired profile →</a>
                )}
              </p>
            )}
            {!mentorshipNote && (
              <p className="text-[11px] text-text-3 mt-1">Setting &quot;Accepting Mentees&quot; requires a completed Paired mentor profile. Saves on change.</p>
            )}
          </div>
        </div>
      </div>

      <div className="card card-p space-y-5">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Career</p>
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="field-label">Employment status</label>
            <select
              className="field-input"
              value={(editForm.current_employment_status as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, current_employment_status: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Employed Full-Time','Employed Part-Time','Self-employed','Not employed but looking for work','Not employed and not looking for work','Retired','Student','Prefer Not to Answer'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">Industry</label>
            <select
              className="field-input"
              value={(editForm.industry as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, industry: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Accounting','Administration & Office Support','Advertising, Arts & Media','Banking & Financial Services','Call Centre & Customer Service','Community Services & Development','Construction','Consulting & Strategy','Education & Training','Engineering','Farming, Animals & Conservation','Government & Defence','Healthcare & Medical','Hospitality & Tourism','Human Resources & Recruitment','Information & Communication Technology','Insurance & Superannuation','Legal','Manufacturing, Transport & Logistics','Marketing & Communications','Mining, Resources & Energy','Real Estate & Property','Retail & Consumer Products','Sales','Science & Technology','Self Employment','Sport & Recreation','Trades & Services','Other'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">Field of expertise</label>
            <select
              className="field-input"
              value={(editForm.industryfield_of_expertise as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, industryfield_of_expertise: e.target.value }))}
            >
              <option value="">Select…</option>
              {['Accounting & Finance','Administration','Arts & Design','Business Development','Consulting','Customer Service','Data & Analytics','Education','Engineering','Healthcare','HR & Recruitment','IT & Software','Law & Legal Services','Logistics & Supply Chain','Management','Marketing & Communications','Media & Journalism','Operations','Policy & Government','Project Management','Property & Real Estate','Research & Science','Sales','Social Work & Community','Sport & Fitness','Other'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          <div>
            <label className="field-label">Years of experience</label>
            <select
              className="field-input"
              value={(editForm.years_of_experience as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, years_of_experience: e.target.value }))}
            >
              <option value="">Select…</option>
              {[...Array.from({ length: 40 }, (_, i) => String(i + 1)), '40+'].map(o => <option key={o} value={o}>{o}</option>)}
            </select>
          </div>
          {editForm.industryfield_of_expertise === 'Other' && (
            <div className="sm:col-span-2">
              <label className="field-label">Please specify your field of expertise</label>
              <input
                className="field-input"
                placeholder="Your field…"
                value={(editForm.expertise_not_listed as string) || ''}
                onChange={e => setEditForm(f => ({ ...f, expertise_not_listed: e.target.value }))}
              />
            </div>
          )}
          <div className="sm:col-span-2">
            <label className="field-label">Skills (comma-separated)</label>
            <input
              className="field-input"
              placeholder="e.g. React, Product Strategy, SQL"
              value={(editForm.skills_separate as string) || ''}
              onChange={e => setEditForm(f => ({ ...f, skills_separate: e.target.value }))}
            />
          </div>
        </div>
      </div>

      <div className="card card-p space-y-4">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">Bio</p>
        <div>
          <label className="field-label">Professional biography</label>
          <textarea
            className="field-input field-textarea"
            placeholder="Write a short professional bio…"
            value={(editForm.user_bio as string) || ''}
            onChange={e => setEditForm(f => ({ ...f, user_bio: e.target.value }))}
          />
        </div>
      </div>

      <div className="flex justify-end">
        <button
          onClick={handleProfileSave}
          disabled={saving}
          className="btn btn-amber"
        >
          {saving ? 'Saving…' : 'Save changes'}
        </button>
      </div>

      {/* ── Work history, education & certifications ── */}
      <div className="divider" />
      <div className="flex items-start justify-between gap-4">
        <div>
          <h2 className="text-xl font-bold">Work History &amp; Credentials</h2>
          <p className="section-sub">
            {cvParsedAt
              ? `Populated from your CV on ${cvParsedAt}. Edit freely below.`
              : 'Add your experience, education, and certifications manually.'}
          </p>
        </div>
        <button
          onClick={handleHistorySave}
          disabled={historySaving}
          className="btn btn-amber btn-sm shrink-0"
        >
          {historySaving ? 'Saving…' : 'Save history'}
        </button>
      </div>
      {historyMsg && (
        <div className={`alert ${historyMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>
          {historyMsg.text}
        </div>
      )}

      {/* Work Experience repeater */}
      <div className="card card-p space-y-4">
        <div className="flex items-center justify-between">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Work Experience</p>
          <button
            type="button"
            className="btn btn-outline btn-sm"
            onClick={() => setExperiences(prev => [...prev, { title: '', company: '', start_date: '', end_date: '', is_current: false, description: '' }])}
          >
            + Add role
          </button>
        </div>
        {experiences.length === 0 && (
          <p className="text-xs text-text-3 italic">No work experience added yet.</p>
        )}
        <div className="space-y-5">
          {experiences.map((exp, i) => (
            <div key={i} className="relative border border-gray-200 rounded-lg p-4 space-y-3">
              <button
                type="button"
                className="absolute top-3 right-3 text-text-3 hover:text-red-600 text-lg leading-none"
                title="Remove"
                onClick={() => setExperiences(prev => prev.filter((_, idx) => idx !== i))}
              >
                &times;
              </button>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="field-label">Job title</label>
                  <input className="field-input" placeholder="e.g. Senior Engineer" value={exp.title || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, title: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Company</label>
                  <input className="field-input" placeholder="e.g. NatWest" value={exp.company || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, company: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Start date</label>
                  <input className="field-input" placeholder="e.g. Jan 2021" value={exp.start_date || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, start_date: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">End date</label>
                  <input className="field-input" placeholder="e.g. Mar 2024" value={exp.end_date || ''} disabled={!!exp.is_current} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, end_date: e.target.value } : x))} />
                  <label className="flex items-center gap-2 mt-1.5 cursor-pointer">
                    <input type="checkbox" checked={!!exp.is_current} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, is_current: e.target.checked, end_date: e.target.checked ? '' : x.end_date } : x))} className="w-3.5 h-3.5" />
                    <span className="text-xs text-text-2">I currently work here</span>
                  </label>
                </div>
                <div className="sm:col-span-2">
                  <label className="field-label">Description <span className="font-normal text-text-3">(optional)</span></label>
                  <textarea className="field-input field-textarea" placeholder="Brief summary of responsibilities…" rows={2} value={exp.description || ''} onChange={e => setExperiences(prev => prev.map((x, idx) => idx === i ? { ...x, description: e.target.value } : x))} />
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Education repeater */}
      <div className="card card-p space-y-4">
        <div className="flex items-center justify-between">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Education</p>
          <button
            type="button"
            className="btn btn-outline btn-sm"
            onClick={() => setEducations(prev => [...prev, { institution: '', degree: '', field_of_study: '', start_year: '', end_year: '' }])}
          >
            + Add education
          </button>
        </div>
        {educations.length === 0 && (
          <p className="text-xs text-text-3 italic">No education added yet.</p>
        )}
        <div className="space-y-5">
          {educations.map((edu, i) => (
            <div key={i} className="relative border border-gray-200 rounded-lg p-4 space-y-3">
              <button
                type="button"
                className="absolute top-3 right-3 text-text-3 hover:text-red-600 text-lg leading-none"
                title="Remove"
                onClick={() => setEducations(prev => prev.filter((_, idx) => idx !== i))}
              >
                &times;
              </button>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div className="sm:col-span-2">
                  <label className="field-label">Institution</label>
                  <input className="field-input" placeholder="e.g. University of Edinburgh" value={edu.institution || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, institution: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Degree</label>
                  <input className="field-input" placeholder="e.g. BSc, MBA" value={edu.degree || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, degree: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Field of study</label>
                  <input className="field-input" placeholder="e.g. Computer Science" value={edu.field_of_study || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, field_of_study: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Start year</label>
                  <input className="field-input" placeholder="e.g. 2016" value={edu.start_year || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, start_year: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">End year</label>
                  <input className="field-input" placeholder="e.g. 2020" value={edu.end_year || ''} onChange={e => setEducations(prev => prev.map((x, idx) => idx === i ? { ...x, end_year: e.target.value } : x))} />
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* Certifications repeater */}
      <div className="card card-p space-y-4">
        <div className="flex items-center justify-between">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Certifications</p>
          <button
            type="button"
            className="btn btn-outline btn-sm"
            onClick={() => setCertifications(prev => [...prev, { name: '', issuer: '', year: '' }])}
          >
            + Add certification
          </button>
        </div>
        {certifications.length === 0 && (
          <p className="text-xs text-text-3 italic">No certifications added yet.</p>
        )}
        <div className="space-y-4">
          {certifications.map((cert, i) => (
            <div key={i} className="relative border border-gray-200 rounded-lg p-4">
              <button
                type="button"
                className="absolute top-3 right-3 text-text-3 hover:text-red-600 text-lg leading-none"
                title="Remove"
                onClick={() => setCertifications(prev => prev.filter((_, idx) => idx !== i))}
              >
                &times;
              </button>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div className="sm:col-span-2">
                  <label className="field-label">Certification name</label>
                  <input className="field-input" placeholder="e.g. AWS Solutions Architect" value={cert.name || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, name: e.target.value } : x))} />
                </div>
                <div>
                  <label className="field-label">Year</label>
                  <input className="field-input" placeholder="e.g. 2023" value={cert.year || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, year: e.target.value } : x))} />
                </div>
                <div className="sm:col-span-3">
                  <label className="field-label">Issuer <span className="font-normal text-text-3">(optional)</span></label>
                  <input className="field-input" placeholder="e.g. Amazon Web Services" value={cert.issuer || ''} onChange={e => setCertifications(prev => prev.map((x, idx) => idx === i ? { ...x, issuer: e.target.value } : x))} />
                </div>
              </div>
            </div>
          ))}
        </div>
      </div>

      {cvLanguages && (
        <div className="card card-p space-y-3">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Languages (from CV)</p>
          <p className="text-sm">{cvLanguages}</p>
        </div>
      )}

      <div className="flex justify-end">
        <button onClick={handleHistorySave} disabled={historySaving} className="btn btn-amber">
          {historySaving ? 'Saving…' : 'Save history'}
        </button>
      </div>

      {/* Email preferences -- Pro only */}
      <div className="divider" />
      <div className="card card-p space-y-4">
        <div className="flex items-center justify-between">
          <p className="text-xs font-bold uppercase tracking-wide text-text-3">Email Preferences</p>
          {!isPro && <span className="badge badge-amber">Pro</span>}
        </div>
        {isPro ? (
          <>
            <label className="flex items-center gap-3 cursor-pointer">
              <input
                type="checkbox"
                checked={weeklyEmails}
                onChange={e => setWeeklyEmails(e.target.checked)}
                className="w-4 h-4"
              />
              <span className="text-sm">Weekly job digest &mdash; top matches every Monday</span>
            </label>
            {prefMsg && (
              <div className={`alert ${prefMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>
                {prefMsg.text}
              </div>
            )}
            <button onClick={handlePrefSave} disabled={prefSaving} className="btn btn-outline btn-sm">
              {prefSaving ? 'Saving…' : 'Save preferences'}
            </button>
          </>
        ) : (
          <div className="flex items-center justify-between gap-4">
            <p className="text-sm text-text-2">Weekly job digest and notification controls are available with Pro.</p>
            <a href="/upgrade" className="btn btn-amber btn-sm shrink-0">Upgrade &rarr;</a>
          </div>
        )}
      </div>

      {/* SMS preferences -- available to everyone with a phone number on file */}
      <div className="card card-p space-y-4">
        <p className="text-xs font-bold uppercase tracking-wide text-text-3">SMS Notifications</p>
        {profile.phone_number ? (
          <>
            <label className="flex items-center gap-3 cursor-pointer">
              <input
                type="checkbox"
                checked={smsNotifications}
                onChange={e => setSmsNotifications(e.target.checked)}
                className="w-4 h-4"
              />
              <span className="text-sm">Text me birthday wishes and account security codes</span>
            </label>
            {smsPrefMsg && (
              <div className={`alert ${smsPrefMsg.type === 'ok' ? 'alert-green' : 'alert-red'} text-sm`}>
                {smsPrefMsg.text}
              </div>
            )}
            <button onClick={handleSmsPrefSave} disabled={smsPrefSaving} className="btn btn-outline btn-sm">
              {smsPrefSaving ? 'Saving…' : 'Save preferences'}
            </button>
          </>
        ) : (
          <p className="text-sm text-text-2">Add a phone number above to enable SMS notifications.</p>
        )}
      </div>
    </div>
  );
}
