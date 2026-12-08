'use client';

import { useState, useEffect, useRef } from 'react';
import { usePathname } from 'next/navigation';

interface AppNavUser {
  display_name: string;
  username: string;
  photo_url?: string;
  is_pro?: boolean;
}

const NAV = '#171717';
const NAVY = '#1B3664';
const BPU_RED = '#C8102E';

/* ── Icons ──────────────────────────────────────────────────── */
const Icon = {
  feed: (
    <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
    </svg>
  ),
  network: (
    <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
      <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
    </svg>
  ),
  caret: (
    <svg width={11} height={11} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
      <polyline points="6 9 12 15 18 9"/>
    </svg>
  ),
  search: (
    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <circle cx={11} cy={11} r={8}/><path d="m21 21-4.35-4.35"/>
    </svg>
  ),
  profile: (
    <svg width={15} height={15} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
    </svg>
  ),
  members: (
    <svg width={15} height={15} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
      <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
    </svg>
  ),
  password: (
    <svg width={15} height={15} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
    </svg>
  ),
  upgrade: (
    <svg width={15} height={15} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
    </svg>
  ),
  signout: (
    <svg width={15} height={15} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
  ),
};

/* ── Desktop nav links ──────────────────────────────────────── */
const DESKTOP_LINKS = [
  { href: '/feed',      label: 'Feed'      },
  { href: '/members',   label: 'Members'   },
  { href: '/jobs',      label: 'Jobs'      },
  { href: '/dashboard', label: 'Dashboard' },
];

/* ── Mobile bottom tab links ────────────────────────────────── */
const BOTTOM_TABS = [
  { href: '/feed',      label: 'Feed',      icon: 'feed'    },
  { href: '/members',   label: 'Members',   icon: 'network' },
  { href: '/jobs',      label: 'Jobs',      icon: 'search'  },
  { href: '/dashboard', label: 'Dashboard', icon: 'profile' },
  { href: '/profile',   label: 'Profile',   icon: 'profile' },
] as const;

function isActive(href: string, pathname: string) {
  if (href === '/feed') return pathname === '/feed';
  if (href === '/dashboard') return pathname === '/dashboard';
  return pathname.startsWith(href);
}

export default function AppNav({ user }: { user: AppNavUser }) {
  const pathname = usePathname();
  const [dropOpen, setDropOpen]     = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [searchVal, setSearchVal]   = useState('');
  const dropRef                     = useRef<HTMLDivElement>(null);
  const searchInputRef              = useRef<HTMLInputElement>(null);

  const initials = user.display_name
    .split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();

  useEffect(() => {
    function h(e: MouseEvent) {
      if (dropRef.current && !dropRef.current.contains(e.target as Node)) setDropOpen(false);
    }
    document.addEventListener('mousedown', h);
    return () => document.removeEventListener('mousedown', h);
  }, []);

  function toggleSearch() {
    setSearchOpen(o => {
      if (!o) setTimeout(() => searchInputRef.current?.focus(), 40);
      return !o;
    });
  }

  function handleSearchSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (searchVal.trim()) {
      window.location.href = `/members?q=${encodeURIComponent(searchVal.trim())}`;
    }
  }

  return (
    <>
      {/* ── Top bar ──────────────────────────────────────────── */}
      <header
        style={{
          position: 'fixed', top: 0, left: 0, right: 0, zIndex: 100,
          background: '#fff',
          borderBottom: `2px solid ${NAV}`,
          paddingTop: 'env(safe-area-inset-top)',
        }}
      >
        <div
          style={{
            maxWidth: 1380, margin: '0 auto',
            height: 64,
            padding: '0 16px',
            display: 'flex', alignItems: 'center', gap: 8,
          }}
        >
          {/* ── BPU Logo pill ──────────────────────────────── */}
          <a
            href="/feed"
            style={{
              display: 'flex', alignItems: 'center', gap: 8,
              textDecoration: 'none', flexShrink: 0, marginRight: 8,
            }}
          >
            {/* BP box with red corner */}
            <div style={{ position: 'relative', width: 36, height: 36, flexShrink: 0 }}>
              <div style={{
                width: 36, height: 36, borderRadius: 8,
                background: NAVY,
                border: `2px solid ${NAV}`,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                overflow: 'hidden',
              }}>
                <span style={{
                  fontFamily: 'Plus Jakarta Sans, sans-serif',
                  fontWeight: 900, fontSize: 13, color: '#fff',
                  letterSpacing: '-0.03em',
                }}>BP</span>
              </div>
              {/* Red corner square */}
              <div style={{
                position: 'absolute', bottom: -1, right: -1,
                width: 11, height: 11, background: BPU_RED,
                border: `1.5px solid ${NAV}`,
                borderRadius: '0 0 6px 0',
              }} />
            </div>
            {/* Stacked text */}
            <div style={{
              display: 'none', flexDirection: 'column', lineHeight: 1.1, gap: 1,
            }} className="bpu-logo-text">
              <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.08em', color: NAVY }}>Black</span>
              <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.08em', color: NAVY }}>Professionals</span>
              <span style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 9, textTransform: 'uppercase', letterSpacing: '0.08em', color: BPU_RED }}>United Kingdom</span>
            </div>
          </a>

          {/* ── Desktop nav links ──────────────────────────── */}
          <nav style={{ display: 'none', alignItems: 'center', gap: 2, flex: 1 }} className="bpu-desktop-nav">
            {DESKTOP_LINKS.map(link => {
              const active = isActive(link.href, pathname);
              return (
                <a
                  key={link.href}
                  href={link.href}
                  style={{
                    padding: '6px 12px',
                    borderRadius: 8,
                    fontFamily: 'Plus Jakarta Sans, sans-serif',
                    fontWeight: 700,
                    fontSize: 12,
                    textTransform: 'uppercase',
                    letterSpacing: '0.06em',
                    textDecoration: 'none',
                    whiteSpace: 'nowrap',
                    border: `2px solid ${active ? NAV : 'transparent'}`,
                    background: active ? NAV : 'transparent',
                    color: active ? '#fff' : '#555',
                    transition: 'all 0.12s',
                  }}
                >
                  {link.label}
                </a>
              );
            })}
          </nav>

          {/* ── Right side ─────────────────────────────────── */}
          <div style={{ marginLeft: 'auto', display: 'flex', alignItems: 'center', gap: 6 }}>

            {/* Search icon */}
            <button
              onClick={toggleSearch}
              aria-label="Search members"
              style={{
                width: 36, height: 36, borderRadius: 8,
                border: `2px solid ${NAV}`,
                background: searchOpen ? NAV : '#fff',
                color: searchOpen ? '#fff' : '#555',
                cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center',
                transition: 'all 0.12s',
              }}
            >
              {Icon.search}
            </button>

            {/* Feed icon */}
            <a
              href="/feed"
              aria-label="Feed"
              style={{
                width: 36, height: 36, borderRadius: 8,
                border: `2px solid ${NAV}`,
                background: pathname === '/feed' ? NAVY : '#fff',
                color: pathname === '/feed' ? '#fff' : NAVY,
                cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center',
                textDecoration: 'none',
                transition: 'all 0.12s',
              }}
            >
              {Icon.feed}
            </a>

            {/* Network icon */}
            <a
              href="/members"
              aria-label="Members"
              style={{
                width: 36, height: 36, borderRadius: 8,
                border: `2px solid ${NAV}`,
                background: '#fff',
                color: NAVY,
                cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center',
                textDecoration: 'none',
                transition: 'all 0.12s',
              }}
            >
              {Icon.network}
            </a>

            {/* Divider */}
            <div style={{ width: 1, height: 24, background: '#e5e7eb', margin: '0 2px' }} />

            {/* User dropdown pill */}
            <div ref={dropRef} style={{ position: 'relative' }}>
              <button
                onClick={() => setDropOpen(o => !o)}
                aria-label="Account menu"
                style={{
                  display: 'flex', alignItems: 'center', gap: 7,
                  padding: '4px 10px 4px 4px',
                  borderRadius: 999,
                  border: `2px solid ${NAV}`,
                  background: '#fff',
                  cursor: 'pointer',
                  boxShadow: dropOpen ? `2px 2px 0 ${NAV}` : 'none',
                  transition: 'box-shadow 0.12s',
                }}
              >
                {/* Avatar circle */}
                {user.photo_url ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img
                    src={user.photo_url}
                    alt={user.display_name}
                    style={{ width: 28, height: 28, borderRadius: '50%', objectFit: 'cover', border: `1.5px solid ${NAV}` }}
                  />
                ) : (
                  <div style={{
                    width: 28, height: 28, borderRadius: '50%',
                    background: NAVY, color: '#fff',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    fontFamily: 'Plus Jakarta Sans, sans-serif', fontWeight: 900, fontSize: 10,
                    border: `1.5px solid ${NAV}`,
                    flexShrink: 0,
                  }}>
                    {initials}
                  </div>
                )}
                <span style={{
                  fontFamily: 'Plus Jakarta Sans, sans-serif',
                  fontWeight: 700, fontSize: 12, color: NAV,
                  maxWidth: 80, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap',
                  display: 'none',
                }} className="bpu-avatar-name">
                  {user.display_name.split(' ')[0]}
                </span>
                <span style={{
                  display: 'flex', transition: 'transform 0.15s',
                  transform: dropOpen ? 'rotate(180deg)' : 'none',
                  color: NAV,
                }}>
                  {Icon.caret}
                </span>
              </button>

              {dropOpen && (
                <div style={{
                  position: 'absolute', right: 0, top: 'calc(100% + 8px)',
                  width: 220, background: '#fff',
                  border: `2px solid ${NAV}`,
                  borderRadius: 14,
                  boxShadow: `6px 6px 0 ${NAV}`,
                  overflow: 'hidden', zIndex: 200,
                }}>
                  <div style={{ padding: '12px 14px 10px', borderBottom: `1px solid #e5e7eb`, display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
                    <span style={{ fontSize: 12, fontWeight: 700, color: NAV, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
                      {user.display_name}
                    </span>
                    {user.is_pro && (
                      <span style={{ fontSize: 9, fontWeight: 900, letterSpacing: '0.08em', textTransform: 'uppercase', color: BPU_RED, background: '#fee2e2', padding: '2px 7px', borderRadius: 999, flexShrink: 0, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
                        Pro
                      </span>
                    )}
                  </div>
                  {[
                    { href: '/profile', icon: Icon.profile, label: 'My Profile' },
                    { href: `/members/${user.username}`, icon: Icon.members, label: 'Public Passport' },
                    { href: '/change-password', icon: Icon.password, label: 'Change Password' },
                  ].map(item => (
                    <a
                      key={item.href}
                      href={item.href}
                      onClick={() => setDropOpen(false)}
                      style={{
                        display: 'flex', alignItems: 'center', gap: 10,
                        padding: '10px 14px', fontSize: 12, fontWeight: 600,
                        color: NAV, textDecoration: 'none',
                        borderTop: '1px solid #f3f4f6',
                        fontFamily: 'Plus Jakarta Sans, sans-serif',
                      }}
                    >
                      {item.icon} {item.label}
                    </a>
                  ))}
                  {!user.is_pro && (
                    <a
                      href="/upgrade"
                      onClick={() => setDropOpen(false)}
                      style={{
                        display: 'flex', alignItems: 'center', gap: 10,
                        padding: '10px 14px', fontSize: 12, fontWeight: 700,
                        color: BPU_RED, textDecoration: 'none',
                        borderTop: '1px solid #f3f4f6',
                        fontFamily: 'Plus Jakarta Sans, sans-serif',
                      }}
                    >
                      {Icon.upgrade} Upgrade to Pro
                    </a>
                  )}
                  <a
                    href="/api/auth/logout"
                    style={{
                      display: 'flex', alignItems: 'center', gap: 10,
                      padding: '10px 14px', fontSize: 12, fontWeight: 700,
                      color: '#dc2626', textDecoration: 'none',
                      borderTop: `2px solid #e5e7eb`,
                      fontFamily: 'Plus Jakarta Sans, sans-serif',
                    }}
                  >
                    {Icon.signout} Sign out
                  </a>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Search expand row */}
        {searchOpen && (
          <div style={{ borderTop: `2px solid ${NAV}`, padding: '10px 16px', background: '#fff' }}>
            <form onSubmit={handleSearchSubmit} style={{ display: 'flex', alignItems: 'center', gap: 10, maxWidth: 600, margin: '0 auto', background: '#f9fafb', border: `2px solid ${NAV}`, borderRadius: 10, padding: '8px 14px' }}>
              {Icon.search}
              <input
                ref={searchInputRef}
                value={searchVal}
                onChange={e => setSearchVal(e.target.value)}
                placeholder="Search members, skills…"
                style={{ flex: 1, border: 'none', background: 'none', outline: 'none', fontSize: 13, fontWeight: 500, color: NAV }}
              />
            </form>
          </div>
        )}
      </header>

      {/* ── Responsive desktop nav / avatar name via style tag ── */}
      <style>{`
        @media (min-width: 640px) {
          .bpu-logo-text { display: flex !important; }
          .bpu-avatar-name { display: block !important; }
        }
        @media (min-width: 768px) {
          .bpu-desktop-nav { display: flex !important; }
        }
      `}</style>

      {/* ── Mobile bottom tab bar ───────────────────────────── */}
      <nav style={{
        display: 'flex',
        position: 'fixed', bottom: 0, left: 0, right: 0, zIndex: 100,
        background: '#fff', borderTop: `2px solid ${NAV}`,
        paddingBottom: 'env(safe-area-inset-bottom)',
      }} className="bpu-bottombar">
        {BOTTOM_TABS.map(tab => {
          const active = isActive(tab.href, pathname);
          return (
            <a
              key={tab.href}
              href={tab.href}
              aria-label={tab.label}
              style={{
                flex: 1, display: 'flex', flexDirection: 'column',
                alignItems: 'center', justifyContent: 'center',
                gap: 3, padding: '8px 4px',
                fontSize: 9, fontWeight: 700, letterSpacing: '0.06em', textTransform: 'uppercase',
                color: active ? NAVY : '#9ca3af', textDecoration: 'none',
                fontFamily: 'Plus Jakarta Sans, sans-serif',
                transition: 'color 0.1s',
              }}
            >
              {Icon[tab.icon as keyof typeof Icon]}
              <span>{tab.label}</span>
            </a>
          );
        })}
      </nav>
      <style>{`@media (min-width: 768px) { .bpu-bottombar { display: none !important; } }`}</style>
    </>
  );
}
