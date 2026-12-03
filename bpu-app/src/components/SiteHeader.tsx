'use client';

import { useState, useEffect, useRef } from 'react';
import { List, CaretDown, User } from '@phosphor-icons/react';

function NavIcon({ href, label, children }: { href: string; label: string; children: React.ReactNode }) {
  return (
    <a
      href={href}
      title={label}
      aria-label={label}
      className="relative flex items-center justify-center w-9 h-9 rounded-lg border-2 border-hp-dark/20 bg-white hover:border-hp-dark hover:bg-hp-dark hover:text-white transition-colors group"
    >
      {children}
      <span className="pointer-events-none absolute top-full mt-1.5 left-1/2 -translate-x-1/2 whitespace-nowrap text-[10px] font-bold uppercase tracking-wide bg-hp-dark text-white px-2 py-0.5 rounded opacity-0 group-hover:opacity-100 transition-opacity z-50">
        {label}
      </span>
    </a>
  );
}

interface AuthUser {
  id: number;
  display_name: string;
  photo_url?: string;
  is_pro?: boolean;
}

export default function SiteHeader() {
  const [menuOpen, setMenuOpen]       = useState(false);
  const [navUp, setNavUp]             = useState(false);
  const [authUser, setAuthUser]       = useState<AuthUser | null | undefined>(undefined); // undefined = loading
  const [dropOpen, setDropOpen]       = useState(false);
  const dropRef                       = useRef<HTMLDivElement>(null);
  const lastY                         = useRef(0);

  useEffect(() => {
    function onScroll() {
      const y = window.scrollY;
      setNavUp(y > lastY.current && y > 100);
      lastY.current = y;
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    return () => window.removeEventListener('scroll', onScroll);
  }, []);

  useEffect(() => {
    fetch('/api/auth/me', { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : null)
      .then(data => setAuthUser(data?.authenticated ? data.user : null))
      .catch(() => setAuthUser(null));
  }, []);

  // Close dropdown on outside click
  useEffect(() => {
    function onClickOutside(e: MouseEvent) {
      if (dropRef.current && !dropRef.current.contains(e.target as Node)) {
        setDropOpen(false);
      }
    }
    document.addEventListener('mousedown', onClickOutside);
    return () => document.removeEventListener('mousedown', onClickOutside);
  }, []);

  const initials = authUser
    ? authUser.display_name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
    : '';

  return (
    <nav
      className={`fixed w-full top-0 z-50 bg-hp-bg border-brutal-b transition-transform duration-300 ${
        navUp ? '-translate-y-full' : 'translate-y-0'
      }`}
      style={{ paddingTop: 'env(safe-area-inset-top)' }}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-20 items-center">

          {/* Logo */}
          <div className="flex-shrink-0">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <a href="/">
              <img src="/images/bpu-logo.png" alt="Black Professionals UK" className="h-12 w-auto" />
            </a>
          </div>

          {/* Desktop nav */}
          <div className="hidden lg:flex items-center gap-5 font-bold text-sm uppercase tracking-wide">
            <a href="/membership"                className="hover:text-hp-accent transition-colors">Membership</a>
            <a href="/partnership"               className="hover:text-hp-accent transition-colors">Partnership</a>
            <a href="/membership/work-placement" className="hover:text-hp-accent transition-colors">Work Placement</a>
            <a href="/jobs"                      className="hover:text-hp-accent transition-colors">Jobs</a>
            <a href="/events"                    className="hover:text-hp-accent transition-colors">Events</a>

            {/* Divider */}
            <span className="w-px h-5 bg-hp-dark/30 flex-shrink-0" aria-hidden="true" />

            {/* Featured projects */}
            <a
              href="/reports/harnessing-talent-2026"
              className="px-3 py-1.5 rounded-lg border-2 border-hp-dark text-hp-dark hover:bg-hp-dark hover:text-white transition-colors text-xs font-black tracking-wider"
            >
              Report
            </a>
            <a
              href="/safe-space"
              className="px-3 py-1.5 rounded-lg border-2 border-hp-accent text-hp-accent hover:bg-hp-accent hover:text-white transition-colors text-xs font-black tracking-wider"
            >
              Safe Space
            </a>

            {/* Quick-access icons for logged-in users */}
            {authUser && (
              <>
                <span className="w-px h-5 bg-hp-dark/30 flex-shrink-0" aria-hidden="true" />
                <div className="flex items-center gap-1.5">
                  <NavIcon href="/dashboard" label="Dashboard">
                    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                      <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                    </svg>
                  </NavIcon>
                  <NavIcon href="/feed" label="Feed">
                    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                      <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                    </svg>
                  </NavIcon>
                  <NavIcon href="/members" label="Members">
                    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                      <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                  </NavIcon>
                  <NavIcon href="/profile" label="My Profile">
                    <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                      <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                  </NavIcon>
                </div>
              </>
            )}

            {/* Auth CTA */}
            {authUser === undefined ? (
              /* loading — invisible placeholder keeps layout stable */
              <span className="w-36 h-10" aria-hidden="true" />
            ) : authUser ? (
              /* Logged-in: avatar + dropdown */
              <div ref={dropRef} className="relative">
                <button
                  onClick={() => setDropOpen(o => !o)}
                  className="flex items-center gap-2 border-brutal rounded-xl px-3 py-2 shadow-brutal-sm bg-white hover:shadow-brutal transition-shadow"
                  aria-label="Account menu"
                >
                  {authUser.photo_url ? (
                    /* eslint-disable-next-line @next/next/no-img-element */
                    <img src={authUser.photo_url} alt={authUser.display_name} className="w-7 h-7 rounded-full object-cover border border-hp-dark/20" />
                  ) : (
                    <span className="w-7 h-7 rounded-full bg-hp-dark text-white text-xs font-black flex items-center justify-center">
                      {initials || <User size={14} weight="bold" />}
                    </span>
                  )}
                  <span className="font-bold text-sm max-w-[110px] truncate">{authUser.display_name.split(' ')[0]}</span>
                  <CaretDown size={12} weight="bold" className={`transition-transform ${dropOpen ? 'rotate-180' : ''}`} />
                </button>

                {dropOpen && (
                  <div className="absolute right-0 top-full mt-2 w-48 bg-hp-bg border-brutal rounded-xl shadow-brutal overflow-hidden z-50">
                    <a href="/dashboard" className="block px-4 py-3 font-bold text-sm hover:bg-hp-dark hover:text-white transition-colors">
                      Dashboard
                    </a>
                    <a href="/paired/profile" className="block px-4 py-3 font-bold text-sm hover:bg-hp-dark hover:text-white transition-colors border-t-2 border-hp-dark/10">
                      My Profile
                    </a>
                    <a href="/api/auth/logout" className="block px-4 py-3 font-bold text-sm text-red-600 hover:bg-red-600 hover:text-white transition-colors border-t-2 border-hp-dark/10">
                      Log Out
                    </a>
                  </div>
                )}
              </div>
            ) : (
              /* Logged-out */
              <div className="flex items-center gap-2">
                <a
                  href="/login"
                  className="px-5 py-3 rounded-xl border-brutal shadow-brutal-sm bg-white hover:shadow-brutal transition-shadow uppercase font-black text-sm"
                >
                  Sign In
                </a>
                <a
                  href="/register"
                  className="bg-hp-dark text-white px-6 py-3 rounded-xl border-brutal shadow-brutal interactive-card uppercase font-black text-sm"
                >
                  Become a Member
                </a>
              </div>
            )}
          </div>

          {/* Mobile: quick icons + hamburger */}
          <div className="lg:hidden flex items-center gap-2">
            {authUser && (
              <>
                <a href="/dashboard" aria-label="Dashboard" className="flex items-center justify-center w-9 h-9 rounded-lg border-2 border-hp-dark/20 bg-white hover:bg-hp-dark hover:text-white hover:border-hp-dark transition-colors">
                  <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                    <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
                  </svg>
                </a>
                <a href="/feed" aria-label="Feed" className="flex items-center justify-center w-9 h-9 rounded-lg border-2 border-hp-dark/20 bg-white hover:bg-hp-dark hover:text-white hover:border-hp-dark transition-colors">
                  <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                    <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                  </svg>
                </a>
                <a href="/members" aria-label="Members" className="flex items-center justify-center w-9 h-9 rounded-lg border-2 border-hp-dark/20 bg-white hover:bg-hp-dark hover:text-white hover:border-hp-dark transition-colors">
                  <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round">
                    <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>
                  </svg>
                </a>
              </>
            )}
            <button
              onClick={() => setMenuOpen(o => !o)}
              className="p-2 border-brutal rounded-xl shadow-brutal-sm bg-white"
              aria-label="Toggle menu"
            >
              <List size={24} />
            </button>
          </div>
        </div>
      </div>

      {/* Mobile dropdown */}
      {menuOpen && (
        <div className="lg:hidden bg-hp-bg border-brutal-b font-bold uppercase text-center flex flex-col">
          <a href="/membership"                className="block py-4 border-b-2 border-hp-dark">Membership</a>
          <a href="/partnership"               className="block py-4 border-b-2 border-hp-dark">Partnership</a>
          <a href="/membership/work-placement" className="block py-4 border-b-2 border-hp-dark">Work Placement</a>
          <a href="/jobs"                      className="block py-4 border-b-2 border-hp-dark">Jobs</a>
          <a href="/events"                    className="block py-4 border-b-2 border-hp-dark">Events</a>
          <div className="flex gap-3 justify-center px-4 py-4 border-b-2 border-hp-dark bg-hp-bg">
            <a
              href="/reports/harnessing-talent-2026"
              className="flex-1 py-3 rounded-lg border-2 border-hp-dark text-hp-dark text-xs font-black tracking-wider text-center"
            >
              Report
            </a>
            <a
              href="/safe-space"
              className="flex-1 py-3 rounded-lg border-2 border-hp-accent text-hp-accent text-xs font-black tracking-wider text-center"
            >
              Safe Space
            </a>
          </div>

          {/* Mobile auth CTA */}
          {authUser ? (
            <div className="flex flex-col">
              <a href="/dashboard" className="block py-4 border-b-2 border-hp-dark">Dashboard</a>
              <a href="/paired/profile"   className="block py-4 border-b-2 border-hp-dark">My Profile</a>
              <div className="p-4">
                <a
                  href="/api/auth/logout"
                  className="block w-full bg-red-600 text-white px-6 py-4 rounded-xl border-brutal shadow-brutal uppercase font-black text-sm text-center"
                >
                  Log Out
                </a>
              </div>
            </div>
          ) : (
            <div className="flex flex-col gap-2 p-4">
              <a
                href="/login"
                className="block w-full bg-white text-hp-dark px-6 py-4 rounded-xl border-brutal shadow-brutal uppercase font-black text-sm text-center"
              >
                Sign In
              </a>
              <a
                href="/register"
                className="block w-full bg-hp-dark text-white px-6 py-4 rounded-xl border-brutal shadow-brutal uppercase font-black text-sm text-center"
              >
                Become a Member
              </a>
            </div>
          )}
        </div>
      )}
    </nav>
  );
}
