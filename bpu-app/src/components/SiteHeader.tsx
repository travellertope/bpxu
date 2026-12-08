'use client';

import { useState, useEffect, useRef } from 'react';

interface AuthUser {
  id: number;
  display_name: string;
  photo_url?: string;
  is_pro?: boolean;
}

export default function SiteHeader() {
  const [menuOpen, setMenuOpen]   = useState(false);
  const [navUp,    setNavUp]      = useState(false);
  const [authUser, setAuthUser]   = useState<AuthUser | null | undefined>(undefined);
  const [dropOpen, setDropOpen]   = useState(false);
  const dropRef                   = useRef<HTMLDivElement>(null);
  const lastY                     = useRef(0);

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

  const firstName = authUser?.display_name.split(' ')[0] ?? '';

  return (
    <nav
      className={`fixed w-full top-0 z-50 bg-white border-b-2 border-[#171717] transition-transform duration-300 ${
        navUp ? '-translate-y-full' : 'translate-y-0'
      }`}
      style={{ paddingTop: 'env(safe-area-inset-top)' }}
    >
      <div className="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex justify-between h-16 items-center gap-4">

          {/* ── Logo ── */}
          <a href="/" className="flex items-center shrink-0">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/images/bpu-logo.png" alt="Black Professionals UK" className="h-12 w-auto" />
          </a>

          {/* ── Desktop nav ── */}
          <div className="hidden lg:flex items-center gap-5">
            {/* Primary links */}
            <nav className="flex items-center gap-5 text-[11px] font-extrabold tracking-wider text-[#171717] uppercase">
              <a href="/membership"                className="hover:text-[#D15435] transition-colors whitespace-nowrap">Membership</a>
              <a href="/partnership"               className="hover:text-[#D15435] transition-colors whitespace-nowrap">Partnership</a>
              <a href="/membership/work-placement" className="hover:text-[#D15435] transition-colors whitespace-nowrap">Work Placement</a>
              <a href="/jobs"                      className="hover:text-[#D15435] transition-colors whitespace-nowrap">Jobs</a>
              <a href="/events"                    className="hover:text-[#D15435] transition-colors whitespace-nowrap">Events</a>
            </nav>

            {/* Divider */}
            <span className="w-px h-5 bg-[#171717]/20 flex-shrink-0" aria-hidden="true" />

            {/* Featured CTAs */}
            <a
              href="/reports/harnessing-talent-2026"
              className="px-3.5 py-2 rounded-xl bg-white border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] text-[11px] font-extrabold tracking-wider uppercase whitespace-nowrap hover:bg-[#171717] hover:text-white transition-colors"
            >
              Report
            </a>
            <a
              href="/safe-space"
              className="px-3.5 py-2 rounded-xl border-2 border-[#D15435] text-[#D15435] text-[11px] font-extrabold tracking-wider uppercase whitespace-nowrap hover:bg-[#D15435] hover:text-white transition-colors"
            >
              Safe Space
            </a>

            {/* Logged-in quick-access icon buttons */}
            {authUser && (
              <>
                <span className="w-px h-5 bg-[#171717]/20 flex-shrink-0" aria-hidden="true" />
                <div className="flex items-center gap-1.5">
                  <a href="/feed" title="Feed" aria-label="Feed"
                    className="w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 flex items-center justify-center text-[#171717] transition-colors">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                    </svg>
                  </a>
                  <a href="/members" title="Members Directory" aria-label="Members Directory"
                    className="w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 flex items-center justify-center text-[#171717] transition-colors">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path strokeLinecap="round" strokeLinejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                    </svg>
                  </a>
                  <a href="/profile" title="My Profile" aria-label="My Profile"
                    className="w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 flex items-center justify-center text-[#171717] transition-colors">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>
                    </svg>
                  </a>
                </div>
              </>
            )}

            {/* Auth pill */}
            {authUser === undefined ? (
              <span className="w-28 h-9" aria-hidden="true" />
            ) : authUser ? (
              <div ref={dropRef} className="relative">
                <button
                  onClick={() => setDropOpen(o => !o)}
                  className="flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-full border-2 border-[#171717] bg-white text-[#171717] text-xs font-extrabold shadow-[2px_2px_0px_0px_#171717] hover:shadow-[3px_3px_0px_0px_#171717] transition-shadow"
                  aria-label="Account menu"
                >
                  {authUser.photo_url ? (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={authUser.photo_url} alt={authUser.display_name} className="w-6 h-6 rounded-full object-cover border border-[#171717]/20" />
                  ) : (
                    <span className="w-6 h-6 rounded-full bg-[#1B3664] text-white text-[10px] flex items-center justify-center font-bold shrink-0">
                      {initials}
                    </span>
                  )}
                  <span className="max-w-[100px] truncate">{firstName}</span>
                  <svg
                    className={`w-3 h-3 transition-transform ${dropOpen ? 'rotate-180' : ''}`}
                    fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24"
                  >
                    <path strokeLinecap="round" strokeLinejoin="round" d="M19 9l-7 7-7-7"/>
                  </svg>
                </button>

                {dropOpen && (
                  <div className="absolute right-0 top-full mt-2 w-48 bg-white border-2 border-[#171717] rounded-xl shadow-[4px_4px_0px_0px_#171717] overflow-hidden z-50">
                    <a href="/dashboard" className="block px-4 py-3 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] hover:bg-[#171717] hover:text-white transition-colors">
                      Dashboard
                    </a>
                    <a href="/profile" className="block px-4 py-3 text-[11px] font-extrabold uppercase tracking-wider text-[#171717] hover:bg-[#171717] hover:text-white transition-colors border-t-2 border-[#171717]/10">
                      My Profile
                    </a>
                    <a href="/api/auth/logout" className="block px-4 py-3 text-[11px] font-extrabold uppercase tracking-wider text-red-600 hover:bg-red-600 hover:text-white transition-colors border-t-2 border-[#171717]/10">
                      Log Out
                    </a>
                  </div>
                )}
              </div>
            ) : (
              <div className="flex items-center gap-2">
                <a
                  href="/login"
                  className="px-3.5 py-2 rounded-xl bg-white border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] text-[11px] font-extrabold tracking-wider uppercase whitespace-nowrap hover:bg-neutral-100 transition-colors"
                >
                  Sign In
                </a>
                <a
                  href="/register"
                  className="px-3.5 py-2 rounded-xl bg-[#171717] text-white border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] text-[11px] font-extrabold tracking-wider uppercase whitespace-nowrap hover:bg-[#D15435] hover:border-[#D15435] transition-colors"
                >
                  Become a Member
                </a>
              </div>
            )}
          </div>

          {/* ── Mobile: quick icons + hamburger ── */}
          <div className="lg:hidden flex items-center gap-2">
            {authUser && (
              <>
                <a href="/feed" aria-label="Feed"
                  className="w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 flex items-center justify-center text-[#171717] transition-colors">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                  </svg>
                </a>
                <a href="/members" aria-label="Members"
                  className="hidden sm:flex w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 items-center justify-center text-[#171717] transition-colors">
                  <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path strokeLinecap="round" strokeLinejoin="round" d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
                  </svg>
                </a>
              </>
            )}
            <button
              onClick={() => setMenuOpen(o => !o)}
              className="w-9 h-9 rounded-lg border-2 border-[#171717] bg-white hover:bg-neutral-100 flex items-center justify-center transition-colors"
              aria-label="Toggle menu"
            >
              {menuOpen ? (
                <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
              ) : (
                <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
              )}
            </button>
          </div>

        </div>
      </div>

      {/* ── Mobile dropdown ── */}
      {menuOpen && (
        <div className="lg:hidden bg-white border-t-2 border-[#171717] text-[11px] font-extrabold uppercase tracking-wider text-center flex flex-col">
          <a href="/membership"                className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Membership</a>
          <a href="/partnership"               className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Partnership</a>
          <a href="/membership/work-placement" className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Work Placement</a>
          <a href="/jobs"                      className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Jobs</a>
          <a href="/events"                    className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Events</a>

          <div className="flex gap-3 justify-center px-4 py-4 border-b-2 border-[#171717]/10">
            <a
              href="/reports/harnessing-talent-2026"
              className="flex-1 py-3 rounded-xl border-2 border-[#171717] text-[#171717] text-[11px] font-extrabold tracking-wider text-center hover:bg-[#171717] hover:text-white transition-colors"
            >
              Report
            </a>
            <a
              href="/safe-space"
              className="flex-1 py-3 rounded-xl border-2 border-[#D15435] text-[#D15435] text-[11px] font-extrabold tracking-wider text-center hover:bg-[#D15435] hover:text-white transition-colors"
            >
              Safe Space
            </a>
          </div>

          {authUser ? (
            <div className="flex flex-col">
              <a href="/dashboard" className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">Dashboard</a>
              <a href="/profile"   className="block py-4 border-b-2 border-[#171717]/10 hover:bg-neutral-50 hover:text-[#D15435] transition-colors">My Profile</a>
              <div className="p-4">
                <a
                  href="/api/auth/logout"
                  className="block w-full bg-red-600 text-white px-6 py-4 rounded-xl border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] uppercase font-black text-sm text-center hover:bg-red-700 transition-colors"
                >
                  Log Out
                </a>
              </div>
            </div>
          ) : (
            <div className="flex flex-col gap-2 p-4">
              <a
                href="/login"
                className="block w-full bg-white text-[#171717] px-6 py-4 rounded-xl border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] uppercase font-black text-sm text-center hover:bg-neutral-100 transition-colors"
              >
                Sign In
              </a>
              <a
                href="/register"
                className="block w-full bg-[#171717] text-white px-6 py-4 rounded-xl border-2 border-[#171717] shadow-[2px_2px_0px_0px_#171717] uppercase font-black text-sm text-center hover:bg-[#D15435] hover:border-[#D15435] transition-colors"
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
