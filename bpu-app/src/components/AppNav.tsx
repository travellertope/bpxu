'use client';

import { useState, useEffect, useRef } from 'react';
import { usePathname } from 'next/navigation';

interface AppNavUser {
  display_name: string;
  username: string;
  photo_url?: string;
  is_pro?: boolean;
}

/* ── SVG icons ──────────────────────────────────────────────── */
const Icon = {
  feed: (
    <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
    </svg>
  ),
  members: (
    <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
      <path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
    </svg>
  ),
  jobs: (
    <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2"/>
    </svg>
  ),
  dashboard: (
    <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
      <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
    </svg>
  ),
  profile: (
    <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
    </svg>
  ),
  search: (
    <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <circle cx={11} cy={11} r={8}/><path d="m21 21-4.35-4.35"/>
    </svg>
  ),
  caret: (
    <svg width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round">
      <polyline points="6 9 12 15 18 9"/>
    </svg>
  ),
  password: (
    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/>
    </svg>
  ),
  upgrade: (
    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
    </svg>
  ),
  signout: (
    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
      <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
    </svg>
  ),
};

/* ── Tab config ─────────────────────────────────────────────── */
const TABS = [
  { key: 'feed',      href: '/feed',      label: 'Feed',      icon: 'feed'      },
  { key: 'members',   href: '/members',   label: 'Members',   icon: 'members'   },
  { key: 'jobs',      href: '/jobs',      label: 'Jobs',      icon: 'jobs'      },
  { key: 'dashboard', href: '/dashboard', label: 'Dashboard', icon: 'dashboard' },
  { key: 'profile',   href: '/profile',   label: 'Profile',   icon: 'profile'   },
] as const;

function isActive(href: string, pathname: string) {
  if (href === '/feed') return pathname === '/feed';
  if (href === '/dashboard') return pathname === '/dashboard';
  return pathname.startsWith(href);
}

export default function AppNav({ user }: { user: AppNavUser }) {
  const pathname = usePathname();
  const [dropOpen, setDropOpen]       = useState(false);
  const [searchOpen, setSearchOpen]   = useState(false);
  const [searchVal, setSearchVal]     = useState('');
  const dropRef                       = useRef<HTMLDivElement>(null);
  const searchInputRef                = useRef<HTMLInputElement>(null);

  const initials = user.display_name
    .split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();

  // Close dropdown on outside click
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
      {/* ── Top bar ─────────────────────────────────────────── */}
      <header className="app-topbar">
        <div className="app-topbar-inner">

          {/* Logo */}
          <a href="/feed" className="app-topbar-logo">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/images/bpu-logo.png" alt="Black Professionals UK" />
          </a>

          {/* Desktop tabs */}
          <nav className="app-topbar-tabs">
            {TABS.filter(t => t.key !== 'profile').map(tab => {
              const active = isActive(tab.href, pathname);
              return (
                <a key={tab.key} href={tab.href} className={`app-tab ${active ? 'active' : ''}`}>
                  {Icon[tab.icon as keyof typeof Icon]}
                  <span>{tab.label}</span>
                </a>
              );
            })}
          </nav>

          {/* Right: search + avatar */}
          <div className="app-topbar-right">
            {/* Search toggle */}
            <button onClick={toggleSearch} aria-label="Search" className={`app-icon-btn ${searchOpen ? 'active' : ''}`}>
              {Icon.search}
            </button>

            {/* Avatar dropdown */}
            <div ref={dropRef} style={{ position: 'relative' }}>
              <button
                onClick={() => setDropOpen(o => !o)}
                aria-label="Account menu"
                className="app-avatar-btn"
              >
                {user.photo_url ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={user.photo_url} alt={user.display_name} className="app-avatar-img" />
                ) : (
                  <span className="app-avatar-initials">{initials}</span>
                )}
                <span className="app-avatar-name">{user.display_name.split(' ')[0]}</span>
                <span style={{ transition: 'transform 0.15s', transform: dropOpen ? 'rotate(180deg)' : 'none', display: 'flex' }}>
                  {Icon.caret}
                </span>
              </button>

              {dropOpen && (
                <div className="app-dropdown">
                  <div className="app-dropdown-header">
                    <div className="app-dropdown-name">{user.display_name}</div>
                    {user.is_pro && <span className="app-dropdown-pro">Pro</span>}
                  </div>
                  <a href="/profile" className="app-dropdown-item" onClick={() => setDropOpen(false)}>
                    {Icon.profile} My Profile
                  </a>
                  <a href={`/members/${user.username}`} className="app-dropdown-item" onClick={() => setDropOpen(false)}>
                    {Icon.members} Public Passport
                  </a>
                  <a href="/change-password" className="app-dropdown-item" onClick={() => setDropOpen(false)}>
                    {Icon.password} Change Password
                  </a>
                  {!user.is_pro && (
                    <a href="/upgrade" className="app-dropdown-item app-dropdown-upgrade" onClick={() => setDropOpen(false)}>
                      {Icon.upgrade} Upgrade to Pro
                    </a>
                  )}
                  <a href="/api/auth/logout" className="app-dropdown-item app-dropdown-signout">
                    {Icon.signout} Sign out
                  </a>
                </div>
              )}
            </div>
          </div>
        </div>

        {/* Search expand row */}
        {searchOpen && (
          <div className="app-search-row">
            <form onSubmit={handleSearchSubmit} className="app-search-form">
              {Icon.search}
              <input
                ref={searchInputRef}
                value={searchVal}
                onChange={e => setSearchVal(e.target.value)}
                placeholder="Search members, posts, skills…"
                className="app-search-input"
              />
            </form>
          </div>
        )}
      </header>

      {/* ── Mobile bottom tab bar ───────────────────────────── */}
      <nav className="app-bottombar">
        {TABS.map(tab => {
          const active = isActive(tab.href, pathname);
          return (
            <a key={tab.key} href={tab.href} className={`app-bottomtab ${active ? 'active' : ''}`} aria-label={tab.label}>
              {Icon[tab.icon as keyof typeof Icon]}
              <span>{tab.label}</span>
            </a>
          );
        })}
      </nav>
    </>
  );
}
