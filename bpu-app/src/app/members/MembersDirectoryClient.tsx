'use client';

import { useEffect, useRef, useState, useCallback } from 'react';
import { useSearchParams } from 'next/navigation';
import { PublicMemberProfile } from './[username]/types';
import { BPUUser } from '@/lib/auth';

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';
const PER_PAGE = 12;

const SECTORS = [
  'Technology', 'Engineering', 'Finance & Banking', 'Healthcare',
  'Legal', 'Leadership', 'Marketing', 'Education', 'Early Career',
  'HR & People', 'Creative & Media', 'Science & Research',
  'Property & Construction', 'Retail & Consumer', 'Public Sector',
  'Charity & NGO', 'Consulting', 'Supply Chain & Logistics',
];

const UK_CITIES = [
  'London', 'Birmingham', 'Manchester', 'Leeds', 'Edinburgh',
  'Glasgow', 'Bristol', 'Cardiff', 'Liverpool', 'Nottingham',
  'Sheffield', 'Leicester', 'Newcastle', 'Brighton', 'Oxford',
  'Cambridge', 'Southampton', 'Reading', 'Aberdeen', 'Dundee',
  'Coventry', 'Hull', 'Derby', 'Stoke-on-Trent', 'Wolverhampton',
];

function gravatarUrl(username: string) {
  return `https://www.gravatar.com/avatar/${encodeURIComponent(username)}?s=128&d=mp`;
}

function passportNo(id: number) {
  return `BPU-${String(id).padStart(5, '0')}`;
}

function deriveStatus(m: PublicMemberProfile) {
  if (m.roles?.includes('bpu_mentor')) return 'ALUMNI MENTOR';
  if (m.is_pro) return 'PRO MEMBER';
  return 'MEMBER';
}

function topSkills(m: PublicMemberProfile, max = 3): string[] {
  if (!m.skills_separate) return [];
  return m.skills_separate
    .split(',')
    .map(s => s.trim())
    .filter(Boolean)
    .slice(0, max);
}

interface Props {
  viewer: BPUUser | null;
  isAuthenticated: boolean;
}

export default function MembersDirectoryClient({ viewer, isAuthenticated }: Props) {
  const searchParams = useSearchParams();
  const urlSearch = searchParams?.get('search') ?? '';
  const [members, setMembers] = useState<PublicMemberProfile[]>([]);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(true);
  const [search, setSearch] = useState(urlSearch);
  const [inputVal, setInputVal] = useState(urlSearch);
  const [sector, setSector] = useState('');
  const [city, setCity] = useState('');
  const [totalCount, setTotalCount] = useState<number | null>(null);
  const searchTimeout = useRef<ReturnType<typeof setTimeout> | null>(null);

  // Sync search state when header search bar updates the URL
  useEffect(() => {
    setSearch(urlSearch);
    setInputVal(urlSearch);
  }, [urlSearch]);

  const fetchMembers = useCallback(async (
    pageNum: number,
    searchVal: string,
    sectorVal: string,
    cityVal: string,
    replace: boolean,
  ) => {
    const params = new URLSearchParams({
      page: String(pageNum),
      per_page: String(PER_PAGE),
    });
    if (searchVal) params.set('search', searchVal);
    if (sectorVal) params.set('sector', sectorVal);
    if (cityVal) params.set('city', cityVal);

    try {
      const res = await fetch(
        `${WP_URL}/wp-json/bpu/v1/members?${params.toString()}`,
        { cache: 'no-store' },
      );
      if (!res.ok) return;
      const data: PublicMemberProfile[] = await res.json();
      const total = parseInt(res.headers.get('X-WP-Total') ?? '0', 10);
      if (total) setTotalCount(total);
      setHasMore(data.length === PER_PAGE);
      setMembers(prev => replace ? data : [...prev, ...data]);
    } catch {
      // silently ignore
    }
  }, []);

  // Initial load + filter changes
  useEffect(() => {
    setLoading(true);
    setPage(1);
    fetchMembers(1, search, sector, city, true).finally(() => setLoading(false));
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [search, sector, city]);

  const handleSearch = (val: string) => {
    setInputVal(val);
    if (searchTimeout.current) clearTimeout(searchTimeout.current);
    searchTimeout.current = setTimeout(() => setSearch(val), 300);
  };

  const loadMore = async () => {
    const next = page + 1;
    setLoadingMore(true);
    await fetchMembers(next, search, sector, city, false);
    setPage(next);
    setLoadingMore(false);
  };

  return (
    <div style={{ minHeight: '100vh', background: '#ffffff', fontFamily: "'Plus Jakarta Sans', sans-serif" }}>
      {/* Slim header bar — title left, filters right */}
      <div style={{
        background: '#111317',
        borderBottom: '4px solid #1E2229',
        padding: '0 24px',
        position: 'sticky',
        top: 0,
        zIndex: 40,
        boxShadow: '0 4px 0 #1E2229',
      }}>
        {/* Single non-wrapping row */}
        <div style={{ maxWidth: 1200, margin: '0 auto', display: 'flex', alignItems: 'center', gap: 8, minHeight: 52, overflowX: 'auto' }}>

          {/* Title */}
          <span style={{ fontFamily: 'JetBrains Mono, monospace', fontSize: 12, fontWeight: 900, letterSpacing: '0.12em', color: '#fff', textTransform: 'uppercase', whiteSpace: 'nowrap', flexShrink: 0 }}>
            Browse
          </span>

          {/* Search input */}
          <div style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', flex: '1 1 180px', minWidth: 140, maxWidth: 280 }}>
            <span style={{ position: 'absolute', left: 9, pointerEvents: 'none', display: 'flex', color: inputVal ? '#C5491F' : '#6B7280' }}>
              <svg width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.4} strokeLinecap="round" strokeLinejoin="round">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
            </span>
            <input
              type="text"
              value={inputVal}
              onChange={e => handleSearch(e.target.value)}
              placeholder="Search by name…"
              style={{
                width: '100%',
                appearance: 'none',
                border: `2px solid ${inputVal ? '#C5491F' : '#374151'}`,
                borderRadius: 8,
                padding: '6px 10px 6px 28px',
                fontSize: 11, fontWeight: 700,
                color: inputVal ? '#fff' : '#D1D5DB',
                background: inputVal ? 'rgba(197,73,31,0.18)' : 'rgba(255,255,255,0.07)',
                outline: 'none',
                letterSpacing: '0.03em',
                fontFamily: 'JetBrains Mono, monospace',
              }}
            />
          </div>

          {/* Industry select */}
          <div style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', flexShrink: 0 }}>
            <span style={{ position: 'absolute', left: 8, pointerEvents: 'none', display: 'flex', color: sector ? '#C5491F' : '#6B7280' }}>
              <svg width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                <rect x="2" y="3" width="6" height="6"/><rect x="9" y="3" width="6" height="6"/><rect x="16" y="3" width="6" height="6"/>
                <rect x="2" y="10" width="6" height="6"/><rect x="9" y="10" width="6" height="6"/>
              </svg>
            </span>
            <select
              value={sector}
              onChange={e => setSector(e.target.value)}
              style={{
                appearance: 'none', WebkitAppearance: 'none',
                border: `2px solid ${sector ? '#C5491F' : '#374151'}`,
                borderRadius: 8, padding: '6px 28px 6px 26px',
                fontSize: 11, fontWeight: 700,
                color: sector ? '#fff' : '#D1D5DB',
                background: sector ? 'rgba(197,73,31,0.18)' : 'rgba(255,255,255,0.07)',
                cursor: 'pointer', outline: 'none',
                letterSpacing: '0.04em',
                fontFamily: 'JetBrains Mono, monospace',
                maxWidth: 140,
              }}
            >
              <option value="">Industry</option>
              {SECTORS.map(s => <option key={s} value={s}>{s}</option>)}
            </select>
            <span style={{ position: 'absolute', right: 7, pointerEvents: 'none', display: 'flex', color: '#6B7280' }}>
              <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}><polyline points="6 9 12 15 18 9"/></svg>
            </span>
          </div>

          {/* City select */}
          <div style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', flexShrink: 0 }}>
            <span style={{ position: 'absolute', left: 8, pointerEvents: 'none', display: 'flex', color: city ? '#C5491F' : '#6B7280' }}>
              <svg width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
              </svg>
            </span>
            <select
              value={city}
              onChange={e => setCity(e.target.value)}
              style={{
                appearance: 'none', WebkitAppearance: 'none',
                border: `2px solid ${city ? '#C5491F' : '#374151'}`,
                borderRadius: 8, padding: '6px 28px 6px 26px',
                fontSize: 11, fontWeight: 700,
                color: city ? '#fff' : '#D1D5DB',
                background: city ? 'rgba(197,73,31,0.18)' : 'rgba(255,255,255,0.07)',
                cursor: 'pointer', outline: 'none',
                letterSpacing: '0.04em',
                fontFamily: 'JetBrains Mono, monospace',
                maxWidth: 120,
              }}
            >
              <option value="">City</option>
              {UK_CITIES.map(c => <option key={c} value={c}>{c}</option>)}
            </select>
            <span style={{ position: 'absolute', right: 7, pointerEvents: 'none', display: 'flex', color: '#6B7280' }}>
              <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}><polyline points="6 9 12 15 18 9"/></svg>
            </span>
          </div>

          {/* Clear × */}
          {(sector || city || inputVal) && (
            <button
              onClick={() => { setSector(''); setCity(''); handleSearch(''); }}
              aria-label="Clear filters"
              style={{
                flexShrink: 0,
                width: 28, height: 28,
                border: '2px solid #374151', borderRadius: 6,
                fontSize: 11, fontWeight: 700, cursor: 'pointer',
                background: 'transparent', color: '#9CA3AF',
                display: 'flex', alignItems: 'center', justifyContent: 'center',
              }}
            >
              <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
          )}

        </div>
      </div>

      {/* Grid */}
      <div style={{ maxWidth: 1200, margin: '0 auto', padding: '40px 24px' }}>
        {loading ? (
          <div className="members-grid">
            {Array.from({ length: 8 }).map((_, i) => (
              <div key={i} style={{
                background: '#fff',
                border: '2px solid #1E2229',
                borderRadius: 10,
                overflow: 'hidden',
                opacity: 0.5,
                animation: 'pulse 1.5s ease-in-out infinite',
              }}>
                <div style={{ aspectRatio: '1', background: '#E5E7EB' }} />
                <div style={{ padding: '10px 12px 14px', display: 'flex', flexDirection: 'column', gap: 6 }}>
                  <div style={{ height: 10, background: '#E5E7EB', borderRadius: 4, width: '70%' }} />
                  <div style={{ height: 8, background: '#E5E7EB', borderRadius: 4, width: '50%' }} />
                </div>
              </div>
            ))}
          </div>
        ) : members.length === 0 ? (
          <div style={{
            textAlign: 'center',
            padding: '80px 24px',
            background: '#fff',
            border: '3px solid #1E2229',
            borderRadius: 12,
            boxShadow: '5px 5px 0 #1E2229',
          }}>
            <p style={{ fontSize: 40, marginBottom: 12 }}>🔍</p>
            <h3 style={{ fontWeight: 900, textTransform: 'uppercase', fontSize: 20, margin: 0 }}>No Members Found</h3>
            <p style={{ color: '#6B7280', marginTop: 8, fontSize: 14 }}>Try adjusting your search, sector, or city filter.</p>
          </div>
        ) : (
          <>
            <div className="members-grid">
              {members.map(m => (
                <MemberCard key={m.id} member={m} />
              ))}
            </div>

            {hasMore && (
              <div style={{ textAlign: 'center', marginTop: 48 }}>
                <button
                  onClick={loadMore}
                  disabled={loadingMore}
                  style={{
                    padding: '14px 40px',
                    background: loadingMore ? '#E5E7EB' : '#111317',
                    color: loadingMore ? '#9CA3AF' : '#F3ECE0',
                    border: '3px solid #1E2229',
                    borderRadius: 8,
                    fontWeight: 900,
                    fontSize: 13,
                    textTransform: 'uppercase',
                    letterSpacing: '0.08em',
                    cursor: loadingMore ? 'not-allowed' : 'pointer',
                    boxShadow: loadingMore ? 'none' : '4px 4px 0 #1E2229',
                    fontFamily: 'inherit',
                  }}
                >
                  {loadingMore ? 'Loading...' : 'Load More Members'}
                </button>
              </div>
            )}
          </>
        )}

        {/* CTA for non-authenticated */}
        {!isAuthenticated && (
          <div style={{
            marginTop: 64,
            background: '#001478',
            color: '#fff',
            border: '3px solid #1E2229',
            borderRadius: 12,
            padding: '40px 32px',
            boxShadow: '6px 6px 0 #1E2229',
            display: 'flex',
            flexWrap: 'wrap',
            gap: 24,
            alignItems: 'center',
            justifyContent: 'space-between',
          }}>
            <div>
              <h3 style={{ fontWeight: 900, fontSize: 24, textTransform: 'uppercase', margin: 0 }}>Join The Network</h3>
              <p style={{ marginTop: 8, color: '#93C5FD', fontSize: 14 }}>Create your BPU Digital Passport and get discovered by top employers.</p>
            </div>
            <a
              href="/register"
              style={{
                padding: '14px 32px',
                background: '#C8102E',
                color: '#fff',
                border: '3px solid #fff',
                borderRadius: 8,
                fontWeight: 900,
                fontSize: 13,
                textTransform: 'uppercase',
                textDecoration: 'none',
                whiteSpace: 'nowrap',
                boxShadow: '4px 4px 0 rgba(0,0,0,0.3)',
              }}
            >
              Get Your Passport →
            </a>
          </div>
        )}
      </div>

      <style>{`
        @keyframes pulse { 0%,100%{opacity:.5} 50%{opacity:.25} }
        .members-grid {
          display: grid;
          grid-template-columns: repeat(2, 1fr);
          gap: 12px;
        }
        @media (min-width: 480px) {
          .members-grid { grid-template-columns: repeat(3, 1fr); gap: 14px; }
        }
        @media (min-width: 768px) {
          .members-grid { grid-template-columns: repeat(4, 1fr); gap: 16px; }
        }
        @media (min-width: 1100px) {
          .members-grid { grid-template-columns: repeat(5, 1fr); gap: 18px; }
        }
        .member-card { transition: transform 0.15s, box-shadow 0.15s; }
        .member-card:hover { transform: translate(-2px,-2px); box-shadow: 5px 5px 0 #1E2229 !important; }
      `}</style>
    </div>
  );
}

function MemberCard({ member: m }: { member: PublicMemberProfile }) {
  const photo = m.photo_url || gravatarUrl(m.username);
  const status = deriveStatus(m);
  const location = m.location_city || m.where_in_the_uk || '';
  const cleanIndustry = (v?: string | null) => (!v || /^others?$/i.test(v.trim()) || /others?\s*\(input below\)/i.test(v) ? '' : v);
  const industry =
    (/others?\s*\(input below\)/i.test(m.industryfield_of_expertise || '') && m.expertise_not_listed)
      ? m.expertise_not_listed
      : cleanIndustry(m.industryfield_of_expertise) || cleanIndustry(m.industry);
  const subtitle = m.job_title || industry || '';
  const statusShort = status === 'MEMBER' ? 'MEMBER' : status === 'PRO MEMBER' ? 'PRO' : 'MENTOR';
  const statusBg = status === 'PRO MEMBER' ? '#001478' : status === 'ALUMNI MENTOR' ? '#C5491F' : '#F3ECE0';
  const statusColor = status === 'MEMBER' ? '#111317' : '#fff';

  return (
    <a href={`/members/${m.username}`} style={{ textDecoration: 'none', color: 'inherit', display: 'block' }}>
      <div
        className="member-card"
        style={{
          background: '#fff',
          border: '2px solid #1E2229',
          borderRadius: 10,
          overflow: 'hidden',
          boxShadow: '3px 3px 0 #1E2229',
          cursor: 'pointer',
          height: '100%',
          display: 'flex',
          flexDirection: 'column',
        }}
      >
        {/* Square photo */}
        <div style={{ position: 'relative', aspectRatio: '1', background: '#111317', flexShrink: 0 }}>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={photo} alt={m.display_name} style={{ width: '100%', height: '100%', objectFit: 'cover', display: 'block' }}
            onError={e => { (e.currentTarget as HTMLImageElement).src = `https://ui-avatars.com/api/?name=${encodeURIComponent(m.display_name)}&background=111317&color=F3ECE0&bold=true&size=200`; }} />
          {/* Status pill overlay */}
          <span style={{
            position: 'absolute', bottom: 6, left: 6,
            fontFamily: 'JetBrains Mono, monospace',
            fontSize: 7, fontWeight: 700,
            padding: '2px 5px',
            borderRadius: 3,
            background: statusBg,
            color: statusColor,
            textTransform: 'uppercase',
            letterSpacing: '0.08em',
            border: '1px solid rgba(255,255,255,0.3)',
          }}>
            {statusShort}
          </span>
        </div>

        {/* Info */}
        <div style={{ padding: '10px 10px 12px', flexGrow: 1, display: 'flex', flexDirection: 'column', gap: 2 }}>
          <span style={{ fontFamily: 'JetBrains Mono, monospace', fontSize: 8, fontWeight: 700, color: '#C5491F', letterSpacing: '0.08em' }}>
            {passportNo(m.id)}
          </span>
          <h3 style={{
            fontWeight: 900, fontSize: 13, lineHeight: 1.25, margin: 0, color: '#111317',
            overflow: 'hidden', display: '-webkit-box', WebkitLineClamp: 2, WebkitBoxOrient: 'vertical',
          }}>
            {m.display_name}
          </h3>
          {subtitle && (
            <p style={{
              fontSize: 10, fontWeight: 600, color: '#6B7280', margin: 0, lineHeight: 1.3,
              overflow: 'hidden', whiteSpace: 'nowrap', textOverflow: 'ellipsis',
            }}>
              {subtitle}
            </p>
          )}
          {location && (
            <p style={{ fontFamily: 'JetBrains Mono, monospace', fontSize: 9, color: '#9CA3AF', margin: 0, marginTop: 2 }}>
              📍 {location}
            </p>
          )}
        </div>
      </div>
    </a>
  );
}
