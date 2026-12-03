'use client';

import React, { useState, useEffect, useCallback, useRef } from 'react';
import Link from 'next/link';
import { BPUUser } from '@/lib/auth';

/* ── colour tokens ── */
const OCHRE  = '#C5491F';
const SLATE  = '#111317';
const PAPER  = '#ffffff';
const BORDER = '#1E2229';

/* ── types ── */
export interface FeedPost {
  id: number;
  author_id: number;
  author_username: string;
  author_name: string;
  author_title: string;
  author_photo: string | null;
  timestamp: string;
  created_at: string;
  category: string;
  content: string;
  hashtags: string[];
  reactions: { celebrate: number; insightful: number; support: number };
  user_reaction: 'celebrate' | 'insightful' | 'support' | null;
  poll: {
    options: { text: string; votes: number }[];
    total_votes: number;
    user_voted_index: number | null;
  } | null;
  comments: { author_id: number; author_name: string; author_photo: string | null; text: string; created_at: string }[];
  is_bookmarked: boolean;
  is_own: boolean;
}

type FeedFilter = 'connections' | 'all' | 'mine' | 'saved';
type CategoryFilter = 'ALL' | 'Placement News' | 'Milestone' | 'Technical Insight' | 'Mentorship' | 'Interactive Poll';
type SortOption = 'recent' | 'top';

interface Props {
  viewer: BPUUser;
  initialPosts: FeedPost[];
}

/* ── helpers ── */
function avatar(photo: string | null, name: string) {
  return photo || `https://www.gravatar.com/avatar/${encodeURIComponent(name)}?s=200&d=mp`;
}

function formatContent(text: string) {
  return text
    .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
    .replace(/@([A-Z][a-z]+\s[A-Z][a-z]+)/g, '<span style="color:' + OCHRE + ';font-weight:700">@$1</span>')
    .replace(/\n/g, '<br />');
}

/* ── Toast ── */
function Toast({ msg, onClose }: { msg: string; onClose: () => void }) {
  useEffect(() => { const t = setTimeout(onClose, 3200); return () => clearTimeout(t); }, [onClose]);
  return (
    <div className="fixed bottom-6 right-6 z-50 flex items-center gap-3 p-4 rounded-lg max-w-sm"
      style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `8px 8px 0 ${BORDER}`, color: PAPER }}>
      <span style={{ color: OCHRE, fontSize: '1.4rem' }}>✓</span>
      <p className="text-xs font-bold" style={{ color: '#d1d5db' }}>{msg}</p>
    </div>
  );
}

/* ── Poll bar ── */
function PollBox({ post, onVote }: { post: FeedPost; onVote: (idx: number) => void }) {
  const p = post.poll!;
  return (
    <div className="rounded-xl p-4 space-y-2 my-2"
      style={{ background: `${PAPER}80`, border: `2px solid ${BORDER}` }}>
      <div className="flex justify-between items-center text-xs font-black uppercase" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
        <span>Community Poll</span>
        <span className="font-mono text-gray-500">{p.total_votes} votes</span>
      </div>
      {p.options.map((opt, i) => {
        const pct = p.total_votes > 0 ? Math.round((opt.votes / p.total_votes) * 100) : 0;
        const voted = p.user_voted_index === i;
        const hasVoted = p.user_voted_index !== null;
        return (
          <button key={i} onClick={() => !hasVoted && onVote(i)} disabled={hasVoted}
            className="w-full text-left p-2.5 rounded-lg text-xs font-bold relative overflow-hidden"
            style={{
              border: `2px solid ${BORDER}`,
              background: voted ? SLATE : '#fff',
              color: voted ? '#fff' : SLATE,
              cursor: hasVoted ? 'default' : 'pointer',
            }}>
            {hasVoted && (
              <div className="absolute inset-y-0 left-0 opacity-20" style={{ width: `${pct}%`, background: OCHRE }} />
            )}
            <div className="relative flex justify-between">
              <span>{opt.text}{voted ? ' ✓' : ''}</span>
              {hasVoted && <span className="font-mono font-bold">{pct}%</span>}
            </div>
          </button>
        );
      })}
    </div>
  );
}

/* ── Single Post Card ── */
function PostCard({
  post, viewerId, onReact, onComment, onBookmark, onVote,
}: {
  post: FeedPost;
  viewerId: number;
  onReact: (id: number, type: 'celebrate' | 'insightful' | 'support') => void;
  onComment: (id: number, text: string) => void;
  onBookmark: (id: number) => void;
  onVote: (id: number, idx: number) => void;
}) {
  const [showComments, setShowComments] = useState(false);
  const [commentText, setCommentText] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const reactions = [
    {
      key: 'celebrate' as const, label: 'Celebrate',
      icon: (active: boolean) => (
        <svg width="14" height="14" viewBox="0 0 24 24" fill={active ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14z"/>
          <path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/>
        </svg>
      ),
    },
    {
      key: 'insightful' as const, label: 'Insightful',
      icon: (active: boolean) => (
        <svg width="14" height="14" viewBox="0 0 24 24" fill={active ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <line x1="9" y1="18" x2="15" y2="18"/><line x1="10" y1="22" x2="14" y2="22"/>
          <path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"/>
        </svg>
      ),
    },
    {
      key: 'support' as const, label: 'Support',
      icon: (active: boolean) => (
        <svg width="14" height="14" viewBox="0 0 24 24" fill={active ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
          <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
        </svg>
      ),
    },
  ];

  return (
    <article className="rounded-2xl p-6 space-y-4"
      style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>

      {/* Author header */}
      <div className="flex items-start justify-between gap-3 pb-3 border-b-2" style={{ borderColor: `${BORDER}30` }}>
        <div className="flex items-center gap-2">
          <Link href={`/members/${post.author_username}`}
            className="w-9 h-9 rounded-lg overflow-hidden flex-shrink-0 block"
            style={{ border: `1.5px solid ${BORDER}` }}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={avatar(post.author_photo, post.author_name)} alt={post.author_name} className="w-full h-full object-cover" />
          </Link>
          <div>
            <div className="flex items-center gap-1.5 flex-wrap">
              <Link href={`/members/${post.author_username}`}
                className="font-black text-sm hover:underline leading-tight"
                style={{ fontFamily: 'Plus Jakarta Sans, sans-serif', color: SLATE }}>
                {post.author_name}
              </Link>
              {post.is_own && (
                <span className="font-mono text-[9px] px-1.5 py-0.5 rounded uppercase" style={{ background: SLATE, color: PAPER }}>You</span>
              )}
            </div>
            <div className="flex flex-col leading-tight" style={{ gap: 1 }}>
              <span className="font-mono text-[9px] font-bold" style={{ color: '#9CA3AF' }}>@{post.author_username}</span>
              <span className="font-mono text-[9px] font-bold" style={{ color: OCHRE }}>{post.timestamp}</span>
            </div>
          </div>
        </div>
        <span className="font-black text-[9px] uppercase px-1.5 py-0.5 rounded flex-shrink-0"
          style={{ border: `1px solid ${SLATE}80`, color: SLATE, background: '#F3F4F6', letterSpacing: '0.03em', fontFamily: 'Plus Jakarta Sans, sans-serif', lineHeight: '1.4', maxWidth: 72, textOverflow: 'ellipsis', overflow: 'hidden', whiteSpace: 'nowrap' }}>
          {post.category === 'Interactive Poll' ? 'Poll' : post.category === 'Placement News' ? 'Career' : post.category === 'Technical Insight' ? 'Tech' : post.category}
        </span>
      </div>

      {/* Content */}
      <div className="text-sm font-medium text-gray-800 leading-relaxed"
        dangerouslySetInnerHTML={{ __html: formatContent(post.content) }} />

      {/* Poll */}
      {post.poll && <PollBox post={post} onVote={idx => onVote(post.id, idx)} />}

      {/* Hashtags */}
      {post.hashtags.length > 0 && (
        <div className="flex flex-wrap gap-1.5">
          {post.hashtags.map(h => (
            <span key={h} className="font-mono text-[11px] font-bold" style={{ color: OCHRE }}>{h}</span>
          ))}
        </div>
      )}

      {/* Reaction + action bar */}
      <div className="pt-3 border-t-2 flex flex-wrap items-center justify-between gap-2" style={{ borderColor: `${BORDER}20` }}>
        <div className="flex items-center gap-1.5 flex-wrap">
          {reactions.map(r => (
            <button key={r.key}
              onClick={() => onReact(post.id, r.key)}
              className="px-2.5 py-1.5 rounded-lg text-xs font-black uppercase flex items-center gap-1.5"
              style={{
                border: `2px solid ${BORDER}`,
                background: post.user_reaction === r.key ? (r.key === 'celebrate' ? OCHRE : r.key === 'insightful' ? SLATE : '#166534') : `${PAPER}80`,
                color: post.user_reaction === r.key ? '#fff' : SLATE,
                fontFamily: 'Plus Jakarta Sans, sans-serif',
              }}>
              {r.icon(post.user_reaction === r.key)} <span>{post.reactions[r.key]}</span>
            </button>
          ))}
        </div>
        <div className="flex items-center gap-2">
          <button onClick={() => setShowComments(s => !s)}
            className="px-3 py-1.5 rounded-lg text-xs font-bold uppercase flex items-center gap-1.5"
            style={{ border: `2px solid ${BORDER}`, background: showComments ? PAPER : '#fff', fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            {post.comments.length}
          </button>
          <button onClick={() => onBookmark(post.id)}
            className="p-1.5 rounded-lg"
            style={{ border: `2px solid ${BORDER}`, background: post.is_bookmarked ? OCHRE : '#fff', color: post.is_bookmarked ? '#fff' : SLATE }}
            title="Bookmark">
            <svg width="14" height="14" viewBox="0 0 24 24" fill={post.is_bookmarked ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
          </button>
        </div>
      </div>

      {/* Comments section */}
      {showComments && (
        <div className="pt-3 border-t space-y-3 p-3 rounded-xl" style={{ background: `${PAPER}50`, border: `2px solid ${BORDER}` }}>
          {post.comments.map((c, i) => (
            <div key={i} className="p-2.5 rounded-lg text-xs" style={{ background: '#fff', border: `1px solid ${BORDER}` }}>
              <span className="font-black uppercase block" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>{c.author_name}</span>
              <p className="font-medium text-gray-700 mt-0.5">{c.text}</p>
            </div>
          ))}
          <form onSubmit={async e => {
            e.preventDefault();
            if (!commentText.trim()) return;
            setSubmitting(true);
            await onComment(post.id, commentText.trim());
            setCommentText('');
            setSubmitting(false);
          }} className="flex gap-2">
            <input
              value={commentText} onChange={e => setCommentText(e.target.value)}
              placeholder="Write a reply…" required
              className="flex-grow p-2 rounded-lg text-xs font-medium focus:outline-none"
              style={{ border: `2px solid ${BORDER}` }} />
            <button type="submit" disabled={submitting}
              className="px-3 py-2 rounded-lg text-xs font-black uppercase text-white"
              style={{ background: SLATE, border: `2px solid ${BORDER}`, opacity: submitting ? 0.7 : 1, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              Reply
            </button>
          </form>
        </div>
      )}
    </article>
  );
}

/* ── Feed Topbar (removed — now handled by AppNav in layout) ── */
// eslint-disable-next-line @typescript-eslint/no-unused-vars
function _FeedTopbar_DELETED({
  viewer,
  search,
  onSearch,
}: {
  viewer: BPUUser;
  search: string;
  onSearch: (v: string) => void;
}) {
  const [drawerOpen,   setDrawerOpen]   = React.useState(false);
  const [dropOpen,     setDropOpen]     = React.useState(false);
  const [searchOpen,   setSearchOpen]   = React.useState(false);
  const dropRef                         = useRef<HTMLDivElement>(null);
  const mobileSearchRef                 = useRef<HTMLInputElement>(null);

  // Close avatar dropdown on outside click
  useEffect(() => {
    function handler(e: MouseEvent) {
      if (dropRef.current && !dropRef.current.contains(e.target as Node)) setDropOpen(false);
    }
    document.addEventListener('mousedown', handler);
    return () => document.removeEventListener('mousedown', handler);
  }, []);

  // Close drawer on resize to desktop
  useEffect(() => {
    function onResize() { if (window.innerWidth >= 768) setDrawerOpen(false); }
    window.addEventListener('resize', onResize);
    return () => window.removeEventListener('resize', onResize);
  }, []);

  const initials = viewer.display_name
    ? viewer.display_name.split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase()
    : viewer.username?.[0]?.toUpperCase() || '?';

  const avatarUrl = viewer.photo_url;

  const NAV_LINKS = [
    { href: '/dashboard', label: 'Dashboard' },
    { href: '/members',   label: 'Directory' },
    { href: '/passport',  label: 'Passports' },
    { href: '/jobs',      label: 'Jobs' },
    { href: '/events',    label: 'Events' },
  ];

  return (
    <>
      <header style={{
        position: 'sticky', top: 0, zIndex: 100,
        background: '#fff',
        borderBottom: `2px solid ${BORDER}`,
      }}>
        <div style={{
          maxWidth: 1280, margin: '0 auto',
          padding: '0 16px',
          height: 60,
          display: 'flex', alignItems: 'center', gap: 12,
        }}>
          {/* Logo */}
          <a href="/" style={{ flexShrink: 0, display: 'flex', alignItems: 'center' }}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/images/bpu-logo.png" alt="Black Professionals UK" style={{ height: 36, width: 'auto' }} />
          </a>

          {/* Desktop search */}
          <div className="hidden md:flex" style={{ position: 'relative', marginLeft: 8 }}>
            <svg style={{ position: 'absolute', left: 10, top: '50%', transform: 'translateY(-50%)', color: '#888' }}
              width={13} height={13} fill="none" stroke="currentColor" strokeWidth={2} viewBox="0 0 24 24">
              <circle cx={11} cy={11} r={8}/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input
              value={search} onChange={e => onSearch(e.target.value)}
              placeholder="Search posts, tags…"
              style={{
                paddingLeft: 32, paddingRight: 12, paddingTop: 7, paddingBottom: 7,
                borderRadius: 8, fontSize: 12, fontWeight: 500,
                border: `2px solid ${BORDER}`, background: '#f9f9f9', width: 200,
                outline: 'none',
              }}
            />
          </div>

          {/* Spacer */}
          <div style={{ flex: 1 }} />

          {/* Desktop nav links */}
          <nav className="hidden md:flex" style={{ alignItems: 'center', gap: 4 }}>
            {NAV_LINKS.map(l => (
              <a key={l.href} href={l.href}
                style={{
                  padding: '6px 10px', borderRadius: 8,
                  fontWeight: 700, fontSize: 13, color: SLATE,
                  textDecoration: 'none',
                }}
                onMouseEnter={e => (e.currentTarget.style.background = '#f4f4f4')}
                onMouseLeave={e => (e.currentTarget.style.background = 'transparent')}
              >
                {l.label}
              </a>
            ))}
          </nav>

          {/* Avatar + dropdown */}
          <div ref={dropRef} style={{ position: 'relative', flexShrink: 0 }}>
            <button
              onClick={() => setDropOpen(o => !o)}
              aria-label="Account menu"
              style={{
                display: 'flex', alignItems: 'center', gap: 7,
                background: '#fff',
                border: `2px solid ${BORDER}`,
                borderRadius: 999,
                padding: '4px 10px 4px 4px',
                cursor: 'pointer',
                boxShadow: dropOpen ? `3px 3px 0 ${BORDER}` : '1px 1px 0 rgba(0,0,0,0.12)',
                transition: 'box-shadow 0.15s',
              }}
            >
              {/* Avatar */}
              <div style={{
                width: 32, height: 32, borderRadius: '50%',
                overflow: 'hidden', flexShrink: 0,
                border: `2px solid ${BORDER}`,
                background: SLATE,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
              }}>
                {avatarUrl ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={avatarUrl} alt={viewer.display_name || ''} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                ) : (
                  <span style={{ color: '#fff', fontSize: 12, fontWeight: 900 }}>{initials}</span>
                )}
              </div>
              {/* Name — hidden on mobile */}
              <span className="hidden sm:block" style={{ fontWeight: 800, fontSize: 13, color: SLATE, maxWidth: 100, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                {viewer.display_name?.split(' ')[0] || viewer.username}
              </span>
              {/* Caret */}
              <svg width={10} height={10} viewBox="0 0 24 24" fill="none" stroke={SLATE} strokeWidth={3} strokeLinecap="round" strokeLinejoin="round"
                style={{ transform: dropOpen ? 'rotate(180deg)' : 'none', transition: 'transform 0.15s', flexShrink: 0 }}>
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </button>

            {dropOpen && (
              <div style={{
                position: 'absolute', right: 0, top: 'calc(100% + 8px)',
                width: 220,
                background: '#fff',
                border: `2px solid ${BORDER}`,
                borderRadius: 14,
                boxShadow: `5px 5px 0 ${BORDER}`,
                overflow: 'hidden',
                zIndex: 200,
              }}>
                {/* Profile header */}
                <div style={{ padding: '14px 16px 12px', borderBottom: `2px solid ${BORDER}`, display: 'flex', alignItems: 'center', gap: 10 }}>
                  <div style={{
                    width: 40, height: 40, borderRadius: '50%', overflow: 'hidden', flexShrink: 0,
                    border: `2px solid ${BORDER}`, background: SLATE,
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                  }}>
                    {avatarUrl ? (
                      // eslint-disable-next-line @next/next/no-img-element
                      <img src={avatarUrl} alt="" style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                    ) : (
                      <span style={{ color: '#fff', fontSize: 14, fontWeight: 900 }}>{initials}</span>
                    )}
                  </div>
                  <div style={{ overflow: 'hidden' }}>
                    <p style={{ margin: 0, fontWeight: 800, fontSize: 13, color: SLATE, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                      {viewer.display_name}
                    </p>
                    <p style={{ margin: 0, fontSize: 11, color: '#888', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
                      {viewer.email}
                    </p>
                  </div>
                </div>

                {[
                  { href: '/dashboard', label: 'Dashboard' },
                  { href: `/members/${encodeURIComponent(viewer.username)}`, label: 'My Public Profile' },
                  { href: '/profile', label: 'Edit Profile' },
                  { href: '/cv-clinic', label: 'AI CV Review' },
                ].map(item => (
                  <a key={item.href} href={item.href}
                    style={{
                      display: 'block', padding: '10px 16px',
                      fontWeight: 700, fontSize: 13, color: SLATE,
                      textDecoration: 'none',
                      borderBottom: `1px solid rgba(30,34,41,0.08)`,
                    }}
                    onMouseEnter={e => (e.currentTarget.style.background = '#f4f4f4')}
                    onMouseLeave={e => (e.currentTarget.style.background = 'transparent')}
                  >
                    {item.label}
                  </a>
                ))}
                <a href="/api/auth/logout"
                  style={{
                    display: 'block', padding: '10px 16px',
                    fontWeight: 700, fontSize: 13, color: '#dc2626',
                    textDecoration: 'none',
                  }}
                  onMouseEnter={e => { e.currentTarget.style.background = '#dc2626'; e.currentTarget.style.color = '#fff'; }}
                  onMouseLeave={e => { e.currentTarget.style.background = 'transparent'; e.currentTarget.style.color = '#dc2626'; }}
                >
                  Sign out
                </a>
              </div>
            )}
          </div>

          {/* Mobile search icon */}
          <button
            className="md:hidden"
            onClick={() => {
              setSearchOpen(o => !o);
              if (!searchOpen) setTimeout(() => mobileSearchRef.current?.focus(), 50);
            }}
            aria-label="Search"
            style={{
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              width: 40, height: 40, borderRadius: 10,
              border: `2px solid ${searchOpen ? SLATE : BORDER}`,
              background: searchOpen ? SLATE : '#fff',
              cursor: 'pointer', flexShrink: 0,
            }}
          >
            <svg width={16} height={16} viewBox="0 0 24 24" fill="none" stroke={searchOpen ? '#fff' : SLATE} strokeWidth={2.5} strokeLinecap="round">
              <circle cx={11} cy={11} r={8}/><path d="m21 21-4.35-4.35"/>
            </svg>
          </button>

          {/* Mobile hamburger */}
          <button
            className="md:hidden"
            onClick={() => setDrawerOpen(o => !o)}
            aria-label="Open menu"
            style={{
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              width: 40, height: 40, borderRadius: 10,
              border: `2px solid ${BORDER}`,
              background: '#fff',
              cursor: 'pointer',
              flexShrink: 0,
            }}
          >
            {drawerOpen ? (
              <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke={SLATE} strokeWidth={2.5} strokeLinecap="round">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
              </svg>
            ) : (
              <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke={SLATE} strokeWidth={2.5} strokeLinecap="round">
                <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
              </svg>
            )}
          </button>
        </div>

        {/* Mobile search expand row */}
        {searchOpen && (
          <div className="md:hidden" style={{ padding: '0 16px 10px' }}>
            <div style={{ position: 'relative' }}>
              <svg style={{ position: 'absolute', left: 10, top: '50%', transform: 'translateY(-50%)', color: '#888' }}
                width={13} height={13} fill="none" stroke="currentColor" strokeWidth={2} viewBox="0 0 24 24">
                <circle cx={11} cy={11} r={8}/><path d="m21 21-4.35-4.35"/>
              </svg>
              <input
                ref={mobileSearchRef}
                value={search} onChange={e => onSearch(e.target.value)}
                placeholder="Search posts, tags…"
                style={{
                  width: '100%', paddingLeft: 32, paddingRight: 12, paddingTop: 8, paddingBottom: 8,
                  borderRadius: 8, fontSize: 13, fontWeight: 500,
                  border: `2px solid ${BORDER}`, background: '#f9f9f9',
                  outline: 'none', boxSizing: 'border-box',
                }}
              />
            </div>
          </div>
        )}
      </header>

      {/* Mobile drawer */}
      {drawerOpen && (
        <>
          <div
            style={{ position: 'fixed', inset: 0, zIndex: 90, background: 'rgba(0,0,0,0.4)' }}
            onClick={() => setDrawerOpen(false)}
            aria-hidden
          />
          <div style={{
            position: 'fixed', top: 0, right: 0, bottom: 0,
            width: 280, zIndex: 95,
            background: '#fff',
            borderLeft: `2px solid ${BORDER}`,
            boxShadow: `-6px 0 24px rgba(0,0,0,0.15)`,
            display: 'flex', flexDirection: 'column',
            overflowY: 'auto',
          }}>
            {/* Drawer header */}
            <div style={{
              padding: '16px', borderBottom: `2px solid ${BORDER}`,
              display: 'flex', alignItems: 'center', gap: 12,
            }}>
              <div style={{
                width: 44, height: 44, borderRadius: '50%', overflow: 'hidden', flexShrink: 0,
                border: `2px solid ${BORDER}`, background: SLATE,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
              }}>
                {avatarUrl ? (
                  // eslint-disable-next-line @next/next/no-img-element
                  <img src={avatarUrl} alt="" style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                ) : (
                  <span style={{ color: '#fff', fontSize: 16, fontWeight: 900 }}>{initials}</span>
                )}
              </div>
              <div style={{ flex: 1, overflow: 'hidden' }}>
                <p style={{ margin: 0, fontWeight: 800, fontSize: 14, color: SLATE, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                  {viewer.display_name}
                </p>
                <p style={{ margin: 0, fontSize: 11, color: '#888' }}>
                  {viewer.is_pro ? 'Pro Member' : 'Verified Member'}
                </p>
              </div>
              <button onClick={() => setDrawerOpen(false)}
                style={{ background: 'none', border: 'none', cursor: 'pointer', padding: 4, color: '#888' }}>
                <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round">
                  <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
              </button>
            </div>

            {/* Nav links */}
            <nav style={{ flex: 1 }}>
              {([
                { href: '/dashboard', label: 'Dashboard', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> },
                { href: '/feed',      label: 'Community Feed', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg> },
                { href: '/members',   label: 'Directory', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg> },
                { href: '/passport',  label: 'Passports', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 10a3 3 0 1 0 6 0 3 3 0 0 0-6 0"/><path d="M6 20v-1a6 6 0 0 1 12 0v1"/></svg> },
                { href: '/jobs',      label: 'Jobs', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><line x1="12" y1="12" x2="12" y2="17"/><line x1="9" y1="14.5" x2="15" y2="14.5"/></svg> },
                { href: '/events',    label: 'Events', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg> },
                { href: '/cv-clinic', label: 'AI CV Review', svg: <svg width={18} height={18} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg> },
              ] as { href: string; label: string; svg: React.ReactNode }[]).map(item => (
                <a key={item.href} href={item.href}
                  style={{
                    display: 'flex', alignItems: 'center', gap: 12,
                    padding: '14px 20px',
                    fontWeight: 700, fontSize: 14, color: SLATE,
                    textDecoration: 'none',
                    borderBottom: `1px solid rgba(30,34,41,0.08)`,
                  }}
                  onMouseEnter={e => (e.currentTarget.style.background = '#f4f4f4')}
                  onMouseLeave={e => (e.currentTarget.style.background = 'transparent')}
                >
                  <span style={{ display: 'flex', alignItems: 'center', opacity: 0.75 }}>{item.svg}</span>
                  {item.label}
                </a>
              ))}
            </nav>

            {/* Drawer footer */}
            <div style={{ padding: 16, borderTop: `2px solid ${BORDER}`, display: 'flex', flexDirection: 'column', gap: 8 }}>
              <a href={`/members/${encodeURIComponent(viewer.username)}`}
                style={{
                  display: 'block', textAlign: 'center', padding: '11px 16px',
                  fontWeight: 800, fontSize: 13, color: SLATE,
                  border: `2px solid ${BORDER}`, borderRadius: 10,
                  textDecoration: 'none',
                  boxShadow: `3px 3px 0 ${BORDER}`,
                }}
              >
                View My Profile
              </a>
              <a href="/api/auth/logout"
                style={{
                  display: 'block', textAlign: 'center', padding: '11px 16px',
                  fontWeight: 800, fontSize: 13, color: '#dc2626',
                  border: `2px solid #dc2626`, borderRadius: 10,
                  textDecoration: 'none',
                }}
              >
                Sign out
              </a>
            </div>
          </div>
        </>
      )}
    </>
  );
}

/* ════════════════════════════════════════════════════════════ */
export default function FeedClient({ viewer, initialPosts }: Props) {
  const [posts, setPosts] = useState<FeedPost[]>(initialPosts);
  const [filter, setFilter] = useState<FeedFilter>('all');
  const [category, setCategory] = useState<CategoryFilter>('ALL');
  const [sort, setSort] = useState<SortOption>('recent');
  const [search, setSearch] = useState('');
  const [hashtag, setHashtag] = useState('');
  const [loading, setLoading] = useState(false);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [toast, setToast] = useState<string | null>(null);

  /* Composer */
  const [showComposer, setShowComposer] = useState(false);
  const [postContent, setPostContent] = useState('');
  const [postCategory, setPostCategory] = useState<string>('Placement News');
  const [postHashtags, setPostHashtags] = useState('');
  const [pollOptions, setPollOptions] = useState(['', '']);
  const [postSubmitting, setPostSubmitting] = useState(false);

  const searchDebounce = useRef<ReturnType<typeof setTimeout> | null>(null);

  const openToast = (msg: string) => setToast(msg);

  const fetchPosts = useCallback(async (
    f: FeedFilter, cat: CategoryFilter, s: SortOption, q: string, htag: string, pg: number, append = false
  ) => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ filter: f, sort: s, page: String(pg), per_page: '10' });
      if (cat !== 'ALL') params.set('category', cat);
      if (q) params.set('search', q);
      if (htag) params.set('hashtag', htag);
      const res = await fetch(`/api/feed?${params}`);
      const data = await res.json();
      if (res.ok) {
        const fetched: FeedPost[] = data.posts ?? [];
        setPosts(prev => append ? [...prev, ...fetched] : fetched);
        setHasMore(pg < (data.pages ?? 1));
      }
    } finally {
      setLoading(false);
    }
  }, []);

  // Re-fetch when filter/sort/category/hashtag changes (not search — debounced separately)
  useEffect(() => {
    setPage(1);
    setHashtag('');
    fetchPosts(filter, category, sort, search, '', 1);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [filter, category, sort]);

  const handleSearch = (val: string) => {
    setSearch(val);
    if (searchDebounce.current) clearTimeout(searchDebounce.current);
    searchDebounce.current = setTimeout(() => {
      setPage(1);
      fetchPosts(filter, category, sort, val, hashtag, 1);
    }, 400);
  };

  const handleHashtagClick = (htag: string) => {
    setHashtag(htag);
    setPage(1);
    fetchPosts(filter, category, sort, search, htag, 1);
  };

  const loadMore = () => {
    const next = page + 1;
    setPage(next);
    fetchPosts(filter, category, sort, search, hashtag, next, true);
  };

  /* ── Interactions ── */
  const handleReact = async (postId: number, type: 'celebrate' | 'insightful' | 'support') => {
    // Optimistic update
    setPosts(prev => prev.map(p => {
      if (p.id !== postId) return p;
      const reactions = { ...p.reactions };
      const prev_reaction = p.user_reaction;
      if (prev_reaction) reactions[prev_reaction] = Math.max(0, reactions[prev_reaction] - 1);
      const new_reaction = prev_reaction === type ? null : type;
      if (new_reaction) reactions[new_reaction] = reactions[new_reaction] + 1;
      return { ...p, reactions, user_reaction: new_reaction };
    }));
    try {
      await fetch(`/api/feed/${postId}?action=react`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type }),
      });
    } catch { /* optimistic stays */ }
  };

  const handleComment = async (postId: number, text: string) => {
    try {
      const res = await fetch(`/api/feed/${postId}?action=comment`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ text }),
      });
      const data = await res.json();
      if (res.ok && data.comment) {
        setPosts(prev => prev.map(p =>
          p.id === postId ? { ...p, comments: [...p.comments, data.comment] } : p
        ));
        openToast('Comment posted!');
      }
    } catch { /* ignore */ }
  };

  const handleBookmark = async (postId: number) => {
    setPosts(prev => prev.map(p =>
      p.id === postId ? { ...p, is_bookmarked: !p.is_bookmarked } : p
    ));
    try {
      const res = await fetch(`/api/feed/${postId}?action=bookmark`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: '{}' });
      const data = await res.json();
      if (res.ok) openToast(data.action === 'added' ? 'Post saved!' : 'Post removed from saved.');
    } catch { /* optimistic stays */ }
  };

  const handleVote = async (postId: number, optionIndex: number) => {
    try {
      const res = await fetch(`/api/feed/${postId}?action=vote`, {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ option_index: optionIndex }),
      });
      const data = await res.json();
      if (res.ok && data.poll) {
        setPosts(prev => prev.map(p =>
          p.id === postId ? { ...p, poll: data.poll } : p
        ));
        openToast('Vote recorded!');
      }
    } catch { /* ignore */ }
  };

  /* ── Create Post ── */
  const handleCreatePost = async (e: React.FormEvent) => {
    e.preventDefault();
    if (postContent.trim().length < 10) { openToast('Post must be at least 10 characters.'); return; }
    setPostSubmitting(true);
    try {
      const hashtags = postHashtags.split(/\s+/).filter(h => h.startsWith('#'));
      const poll = postCategory === 'Interactive Poll'
        ? { options: pollOptions.filter(o => o.trim()).map(o => ({ text: o.trim() })) }
        : null;
      if (poll && poll.options.length < 2) { openToast('Add at least 2 poll options.'); setPostSubmitting(false); return; }
      const res = await fetch('/api/feed', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ content: postContent.trim(), category: postCategory, hashtags, poll }),
      });
      const data = await res.json();
      if (res.ok) {
        setPosts(prev => [data, ...prev]);
        setShowComposer(false);
        setPostContent('');
        setPostHashtags('');
        setPollOptions(['', '']);
        openToast('Update shared with your network!');
      } else {
        openToast(data.error || 'Could not post.');
      }
    } finally {
      setPostSubmitting(false);
    }
  };

  const CATEGORIES: CategoryFilter[] = ['ALL', 'Placement News', 'Milestone', 'Technical Insight', 'Mentorship', 'Interactive Poll'];

  const FILTER_TABS: { key: FeedFilter; label: string; svg: React.ReactNode }[] = [
    {
      key: 'connections', label: 'Connections',
      svg: <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>,
    },
    {
      key: 'all', label: 'All Community',
      svg: <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>,
    },
    {
      key: 'mine', label: 'My Updates',
      svg: <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>,
    },
    {
      key: 'saved', label: 'Saved',
      svg: <svg width={14} height={14} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>,
    },
  ];

  const TRENDING = ['#ScotlandTech2026', '#ExperiencedTalent', '#BPUInternSpotlight', '#CloudArchitecture', '#DEIStrategy'];

  return (
    <div className="min-h-screen" style={{ background: PAPER, fontFamily: '"DM Sans", sans-serif', color: SLATE }}>

      {/* ── Main content ── */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {/* LEFT sidebar */}
        <aside className="order-2 lg:order-1 lg:col-span-3 space-y-5">

          {/* Viewer card */}
          <div className="rounded-2xl p-5 space-y-4" style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
            <div className="flex items-center gap-3 pb-3 border-b-2" style={{ borderColor: BORDER }}>
              <div className="w-12 h-12 rounded-xl overflow-hidden flex-shrink-0" style={{ border: `2px solid ${BORDER}` }}>
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={avatar(null, viewer.display_name || viewer.username || 'User')} alt={viewer.display_name || ''} className="w-full h-full object-cover" />
              </div>
              <div className="overflow-hidden">
                <h3 className="font-black text-sm uppercase truncate" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
                  {viewer.display_name || viewer.username}
                </h3>
                <p className="text-xs font-bold text-gray-500 truncate">{viewer.email}</p>
              </div>
            </div>
            <Link href="/profile" className="flex items-center justify-center gap-1.5 w-full text-center py-2 rounded-xl font-black text-xs uppercase text-white"
              style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `3px 3px 0 ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              View My Profile
              <svg width={11} height={11} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </Link>
          </div>

          {/* Feed tabs — desktop sidebar only */}
          <div className="hidden lg:block rounded-2xl p-4 space-y-2" style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
            <span className="block text-[10px] text-gray-500 font-mono font-bold uppercase tracking-wider px-2 mb-1">Feed Views</span>
            {FILTER_TABS.map(t => (
              <button key={t.key} onClick={() => setFilter(t.key)}
                className="w-full text-left p-3 rounded-xl flex items-center gap-2 text-xs font-black uppercase"
                style={{
                  border: `2px solid ${BORDER}`,
                  background: filter === t.key ? SLATE : '#fff',
                  color: filter === t.key ? PAPER : SLATE,
                  fontFamily: 'Plus Jakarta Sans, sans-serif',
                }}>
                <span style={{ display: 'flex', alignItems: 'center' }}>{t.svg}</span> {t.label}
              </button>
            ))}
          </div>

          {/* Trending */}
          <div className="rounded-2xl p-5 space-y-3" style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
            <h4 className="font-black text-xs uppercase pb-2 border-b-2 flex items-center gap-1.5" style={{ borderColor: BORDER, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              # Trending Topics
            </h4>
            <div className="space-y-2">
              {TRENDING.map(h => (
                <button key={h} onClick={() => handleHashtagClick(h)}
                  className="block text-left w-full text-xs font-bold font-mono hover:underline"
                  style={{ color: hashtag === h ? OCHRE : SLATE }}>
                  {h}
                </button>
              ))}
              {hashtag && (
                <button onClick={() => { setHashtag(''); fetchPosts(filter, category, sort, search, '', 1); }}
                  className="text-[10px] font-mono font-bold uppercase" style={{ color: OCHRE }}>
                  ✕ Clear filter
                </button>
              )}
            </div>
          </div>
        </aside>

        {/* CENTER feed */}
        <div className="order-1 lg:order-2 lg:col-span-6 space-y-5">

          {/* Quick composer */}
          <div className="flex items-center gap-2" style={{ background: '#fff', border: `2px solid ${BORDER}`, borderRadius: 12, padding: '7px 10px', boxShadow: `3px 3px 0 ${BORDER}` }}>
            <div className="w-7 h-7 rounded-full overflow-hidden flex-shrink-0" style={{ border: `1.5px solid ${BORDER}` }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={avatar(null, viewer.display_name || 'User')} alt="" className="w-full h-full object-cover" />
            </div>
            <button onClick={() => setShowComposer(true)}
              className="flex-grow text-left rounded-lg text-xs font-semibold transition-colors"
              style={{ padding: '6px 10px', color: '#888', border: `1.5px solid ${BORDER}`, background: '#f9f9f9' }}>
              Share a milestone, update or insight…
            </button>
          </div>

          {/* Filter bar — single row */}
          <div style={{
            display: 'flex', alignItems: 'center', gap: 6,
            background: '#fff', border: `2px solid ${BORDER}`,
            borderRadius: 14, padding: '5px 8px',
            boxShadow: `3px 3px 0 ${BORDER}`,
            overflowX: 'auto', scrollbarWidth: 'none',
          }}>
            {/* Scope pills */}
            {FILTER_TABS.map(t => {
              const active = filter === t.key;
              return (
                <button
                  key={t.key}
                  onClick={() => setFilter(t.key)}
                  title={t.label}
                  style={{
                    flexShrink: 0,
                    display: 'flex', alignItems: 'center', gap: 5,
                    padding: '5px 10px',
                    borderRadius: 8,
                    border: 'none',
                    background: active ? SLATE : 'transparent',
                    color: active ? '#fff' : '#6B7280',
                    fontWeight: 700, fontSize: 12,
                    cursor: 'pointer',
                    transition: 'background 0.12s, color 0.12s',
                    whiteSpace: 'nowrap',
                  }}
                >
                  <span style={{ display: 'flex', alignItems: 'center' }}>{t.svg}</span>
                  <span className="hidden sm:inline">{t.label}</span>
                </button>
              );
            })}

            {/* Divider */}
            <span style={{ width: 1, height: 20, background: '#E5E7EB', flexShrink: 0 }} />

            {/* Category select — icon only */}
            <div style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', flexShrink: 0 }} title="Filter by category">
              <svg style={{ position: 'absolute', left: 6, pointerEvents: 'none', color: category !== 'ALL' ? OCHRE : '#9CA3AF' }}
                width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
                <path d="M4 6h16M4 12h8M4 18h4"/>
              </svg>
              <select
                value={category}
                onChange={e => setCategory(e.target.value as CategoryFilter)}
                style={{
                  appearance: 'none', WebkitAppearance: 'none',
                  border: `1.5px solid ${category !== 'ALL' ? OCHRE : '#E5E7EB'}`,
                  borderRadius: 8, padding: '5px 18px 5px 22px',
                  fontSize: 11, fontWeight: 700,
                  color: category !== 'ALL' ? OCHRE : '#9CA3AF',
                  background: category !== 'ALL' ? '#fff7f0' : '#fff',
                  cursor: 'pointer', outline: 'none',
                  width: 68,
                }}
              >
                <option value="ALL">Type</option>
                <option value="Placement News">Career</option>
                <option value="Milestone">Win</option>
                <option value="Technical Insight">Tech</option>
                <option value="Mentorship">Mentor</option>
                <option value="Interactive Poll">Poll</option>
              </select>
              <svg style={{ position: 'absolute', right: 4, pointerEvents: 'none', color: '#9CA3AF' }}
                width={9} height={9} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}>
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </div>

            {/* Sort select — icon only */}
            <div style={{ position: 'relative', display: 'inline-flex', alignItems: 'center', flexShrink: 0 }} title="Sort order">
              <svg style={{ position: 'absolute', left: 6, pointerEvents: 'none', color: '#9CA3AF' }}
                width={13} height={13} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2}>
                <path d="M3 6h18M6 12h12M9 18h6"/>
              </svg>
              <select
                value={sort}
                onChange={e => setSort(e.target.value as SortOption)}
                style={{
                  appearance: 'none', WebkitAppearance: 'none',
                  border: `1.5px solid #E5E7EB`,
                  borderRadius: 8, padding: '5px 18px 5px 22px',
                  fontSize: 11, fontWeight: 700, color: SLATE,
                  background: '#fff',
                  cursor: 'pointer', outline: 'none',
                  width: 60,
                }}
              >
                <option value="recent">New</option>
                <option value="top">Top</option>
              </select>
              <svg style={{ position: 'absolute', right: 4, pointerEvents: 'none', color: '#9CA3AF' }}
                width={9} height={9} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}>
                <polyline points="6 9 12 15 18 9"/>
              </svg>
            </div>

            {/* Clear active filters */}
            {(category !== 'ALL' || filter !== 'connections') && (
              <button
                onClick={() => { setCategory('ALL'); setFilter('connections'); }}
                title="Clear filters"
                style={{
                  flexShrink: 0,
                  display: 'flex', alignItems: 'center', justifyContent: 'center',
                  width: 28, height: 28, borderRadius: 7,
                  border: `1.5px solid #E5E7EB`,
                  background: 'transparent', cursor: 'pointer', color: '#9CA3AF',
                }}
              >
                <svg width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round">
                  <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
              </button>
            )}
          </div>

          {/* Feed label */}
          <div className="flex items-center justify-between border-b-2 pb-2" style={{ borderColor: BORDER }}>
            <span className="font-black text-sm uppercase flex items-center gap-2" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              {hashtag ? `# ${hashtag}` : search ? `Search: "${search}"` : FILTER_TABS.find(t => t.key === filter)?.label + ' Feed'}
            </span>
            <button onClick={() => { setFilter('connections'); setCategory('ALL'); setSearch(''); setHashtag(''); fetchPosts('connections', 'ALL', sort, '', '', 1); }}
              className="text-[10px] font-mono font-bold uppercase" style={{ color: OCHRE }}>
              Refresh ↺
            </button>
          </div>

          {/* Posts */}
          {loading && posts.length === 0 ? (
            <div className="text-center py-12">
              <div className="inline-block w-8 h-8 rounded-full border-4 border-t-transparent animate-spin" style={{ borderColor: `${OCHRE} transparent ${OCHRE} ${OCHRE}` }} />
            </div>
          ) : posts.length === 0 ? (
            <div className="rounded-2xl p-8 text-center space-y-3" style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
              <p className="font-black text-xl uppercase" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>No updates yet</p>
              <p className="text-xs font-bold text-gray-500">
                {filter === 'connections' ? 'Connect with peers to see their updates here.' :
                 filter === 'saved' ? 'Bookmark posts to save them here.' :
                 'No posts match your current filters.'}
              </p>
              {filter === 'connections' && (
                <button onClick={() => setFilter('all')}
                  className="px-5 py-2 rounded-xl font-black text-xs uppercase text-white"
                  style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `3px 3px 0 ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
                  Browse All Community →
                </button>
              )}
            </div>
          ) : (
            <div className="space-y-5">
              {posts.map(post => (
                <PostCard key={post.id} post={post} viewerId={viewer.id}
                  onReact={handleReact} onComment={handleComment}
                  onBookmark={handleBookmark} onVote={handleVote} />
              ))}
              {hasMore && (
                <button onClick={loadMore} disabled={loading}
                  className="w-full py-3 rounded-xl font-black text-xs uppercase"
                  style={{ border: `3px solid ${BORDER}`, background: '#fff', boxShadow: `3px 3px 0 ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif', opacity: loading ? 0.6 : 1 }}>
                  {loading ? 'Loading…' : 'Load more ↓'}
                </button>
              )}
            </div>
          )}
        </div>

        {/* RIGHT sidebar */}
        <aside className="order-3 lg:col-span-3 space-y-5">

          {/* BPU Members Directory link */}
          <div className="rounded-2xl p-5 space-y-3" style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
            <div className="pb-2 border-b-2" style={{ borderColor: 'rgba(255,255,255,0.15)' }}>
              <span className="font-black text-[10px] uppercase block" style={{ color: OCHRE, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>BPU Network</span>
              <h4 className="font-black text-sm uppercase text-white" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Find Professionals</h4>
            </div>
            <p className="text-xs font-medium text-gray-400">Discover and connect with 7,000+ verified Black professionals across the UK.</p>
            <Link href="/members"
              className="flex items-center justify-center gap-1.5 w-full text-center py-2.5 rounded-xl font-black text-xs uppercase text-white"
              style={{ background: OCHRE, border: `3px solid ${BORDER}`, boxShadow: `3px 3px 0 ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              Browse Directory
              <svg width={11} height={11} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </Link>
          </div>

          {/* Placement spotlight */}
          <div className="rounded-2xl p-5 space-y-3" style={{ background: '#fff', border: `3px solid ${BORDER}`, boxShadow: `5px 5px 0 ${BORDER}` }}>
            <div className="pb-2 border-b-2" style={{ borderColor: BORDER }}>
              <span className="font-black text-[10px] uppercase block" style={{ color: OCHRE, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>BPU Placement Spotlight</span>
              <h4 className="font-black text-sm uppercase" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Experienced Talent Scheme</h4>
            </div>
            <p className="text-xs font-medium text-gray-600 leading-relaxed">Connecting mid-career Black professionals across Scotland with senior UK placement vacancies.</p>
            <Link href="/jobs"
              className="flex items-center justify-center gap-1.5 w-full text-center py-2.5 rounded-xl font-black text-xs uppercase text-white"
              style={{ background: SLATE, border: `3px solid ${BORDER}`, boxShadow: `3px 3px 0 ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
              Explore Placements
              <svg width={11} height={11} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5} strokeLinecap="round" strokeLinejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            </Link>
          </div>

        </aside>
      </div>


      {/* Create Post Modal */}
      {showComposer && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div className="absolute inset-0" style={{ background: 'rgba(17,19,23,0.85)', backdropFilter: 'blur(4px)' }}
            onClick={() => setShowComposer(false)} />
          <div className="relative z-10 bg-white rounded-2xl max-w-lg w-full overflow-hidden"
            style={{ border: `4px solid ${BORDER}`, boxShadow: `12px 12px 0 ${BORDER}` }}>
            <div className="flex justify-between items-center p-5 border-b-2" style={{ background: SLATE, borderColor: BORDER }}>
              <span className="font-black text-xs uppercase tracking-wider" style={{ color: OCHRE, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>
                Share Network Update
              </span>
              <button onClick={() => setShowComposer(false)}
                className="w-8 h-8 flex items-center justify-center rounded text-white"
                style={{ background: OCHRE, border: `2px solid ${BORDER}` }}>✕</button>
            </div>
            <form onSubmit={handleCreatePost} className="p-6 space-y-4">
              <div className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl overflow-hidden flex-shrink-0" style={{ border: `2px solid ${BORDER}` }}>
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={avatar(null, viewer.display_name || 'User')} alt="" className="w-full h-full object-cover" />
                </div>
                <div>
                  <span className="font-black text-xs uppercase block" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>{viewer.display_name || viewer.username}</span>
                </div>
              </div>
              <div>
                <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Category <span style={{ color: OCHRE }}>*</span></label>
                <select value={postCategory} onChange={e => setPostCategory(e.target.value)} required
                  className="w-full p-2.5 rounded-xl font-medium text-xs bg-white focus:outline-none"
                  style={{ border: `3px solid ${BORDER}` }}>
                  <option value="Placement News">Placement News & Career Move</option>
                  <option value="Milestone">Milestone & Recognition</option>
                  <option value="Technical Insight">Technical Insight & Engineering</option>
                  <option value="Mentorship">Mentorship Story or Offer</option>
                  <option value="Interactive Poll">Interactive Community Poll</option>
                </select>
              </div>
              <div>
                <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Update <span style={{ color: OCHRE }}>*</span></label>
                <textarea required rows={4} value={postContent} onChange={e => setPostContent(e.target.value)}
                  placeholder="What professional insight, placement milestone, or connection update are you sharing?"
                  className="w-full p-2.5 rounded-xl font-medium text-xs focus:outline-none"
                  style={{ border: `3px solid ${BORDER}` }} />
              </div>
              {postCategory === 'Interactive Poll' && (
                <div className="p-3 rounded-xl space-y-2" style={{ background: `${PAPER}80`, border: `2px solid ${BORDER}` }}>
                  <label className="block font-black text-xs uppercase" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Poll Options</label>
                  {pollOptions.map((opt, i) => (
                    <input key={i} value={opt} onChange={e => setPollOptions(prev => prev.map((o, j) => j === i ? e.target.value : o))}
                      placeholder={`Option ${i + 1}`}
                      className="w-full p-2 rounded text-xs font-medium bg-white focus:outline-none"
                      style={{ border: `2px solid ${BORDER}` }} />
                  ))}
                  {pollOptions.length < 4 && (
                    <button type="button" onClick={() => setPollOptions(p => [...p, ''])}
                      className="text-xs font-bold" style={{ color: OCHRE }}>+ Add Option</button>
                  )}
                </div>
              )}
              <div>
                <label className="block font-black text-xs uppercase mb-1" style={{ fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Hashtags</label>
                <input value={postHashtags} onChange={e => setPostHashtags(e.target.value)}
                  placeholder="#ScotlandTech2026 #ExperiencedTalent"
                  className="w-full p-2.5 rounded-xl font-medium text-xs focus:outline-none"
                  style={{ border: `3px solid ${BORDER}`, background: `${PAPER}50` }} />
              </div>
              <div className="flex justify-end gap-2 pt-2">
                <button type="button" onClick={() => setShowComposer(false)}
                  className="px-4 py-2 rounded-xl font-black text-xs uppercase"
                  style={{ border: `3px solid ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif' }}>Cancel</button>
                <button type="submit" disabled={postSubmitting}
                  className="px-6 py-2 rounded-xl font-black text-xs uppercase text-white"
                  style={{ background: OCHRE, border: `3px solid ${BORDER}`, fontFamily: 'Plus Jakarta Sans, sans-serif', opacity: postSubmitting ? 0.7 : 1 }}>
                  {postSubmitting ? 'Posting…' : 'Post to Network'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {toast && <Toast msg={toast} onClose={() => setToast(null)} />}

      </div>{/* end max-w container */}
    </div>
  );
}
