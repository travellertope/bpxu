'use client';

import React, { useState } from 'react';
import { BPUUser, ACFProfile } from '@/lib/auth';
import { JobListing, CourseItem, CVReview, EventItem } from '@/lib/api';

interface Props {
  user: BPUUser;
  jobs: JobListing[];
  courses: CourseItem[];
  reviews: CVReview[];
  events: EventItem[];
}

const NAV_SECTIONS = [
  {
    label: 'Career Tools',
    items: [
      { label: 'AI CV Review',      href: '/cv-clinic',              icon: '🤖' },
      { label: 'Expert Review',     href: '/cv-clinic/review',       icon: '⭐' },
      { label: 'Upload CV',         href: '/cv-clinic/upload',       icon: '📄' },
      { label: 'Job Matches',       href: '/job-matches',            icon: '💼' },
      { label: 'Mock Interview',    href: '/interview-prep',         icon: '🎤' },
      { label: 'Interview Prep',    href: '/cv-clinic/interview-prep', icon: '🎯' },
    ],
  },
  {
    label: 'Programmes',
    items: [
      { label: 'Black Interns',     href: '/programmes/black-interns',      icon: '🎓' },
      { label: 'Exp. Talent',       href: '/programmes/experienced-talent', icon: '💡' },
      { label: '#NextGen',          href: '/programmes/nextgen',            icon: '🚀' },
      { label: 'Talent Pool',       href: '/talent-pool',                   icon: '🌍' },
      { label: 'Work Placement',    href: '/work-placement',                icon: '🏢' },
    ],
  },
  {
    label: 'Community',
    items: [
      { label: 'Members',           href: '/members',         icon: '👥' },
      { label: 'Ambassadors',       href: '/ambassadorship',  icon: '🤝' },
      { label: 'Support',           href: '/support',         icon: '💬' },
    ],
  },
  {
    label: 'Account',
    items: [
      { label: 'My Profile',        href: '/profile',          icon: '👤' },
      { label: 'Change Password',   href: '/change-password',  icon: '🔒' },
      { label: 'Upgrade to Pro',    href: '/upgrade',          icon: '⚡' },
    ],
  },
];

function QuickAccess() {
  const [open, setOpen] = useState<Record<string, boolean>>(
    Object.fromEntries(NAV_SECTIONS.map(s => [s.label, true]))
  );
  const toggle = (label: string) => setOpen(o => ({ ...o, [label]: !o[label] }));

  return (
    <div className="card card-p space-y-3">
      <p className="section-title">Quick Access</p>
      {NAV_SECTIONS.map(sec => (
        <div key={sec.label} className="border border-border rounded-xl overflow-hidden">
          <button
            onClick={() => toggle(sec.label)}
            className="w-full flex items-center justify-between px-3 py-2 bg-transparent hover:bg-black/5 transition-colors"
          >
            <span className="text-[10px] font-black uppercase tracking-widest text-text-3">{sec.label}</span>
            <svg width={12} height={12} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2.5}
              strokeLinecap="round" strokeLinejoin="round"
              style={{ transform: open[sec.label] ? 'rotate(180deg)' : 'none', transition: 'transform 0.2s', color: 'var(--text-3)' }}>
              <polyline points="6 9 12 15 18 9"/>
            </svg>
          </button>
          {open[sec.label] && (
            <div className="grid grid-cols-3 sm:grid-cols-4 lg:grid-cols-6 gap-2 p-2 pt-1">
              {sec.items.map(item => (
                <a key={item.href} href={item.href}
                  className="flex flex-col items-center gap-1 p-2 rounded-xl border border-border hover:border-brand hover:bg-brand/5 transition-colors text-center"
                  style={{ textDecoration: 'none', color: 'inherit' }}>
                  <span className="text-xl leading-none">{item.icon}</span>
                  <span className="text-[10px] font-bold leading-tight">{item.label}</span>
                </a>
              ))}
            </div>
          )}
        </div>
      ))}
    </div>
  );
}

export default function DashboardOverview({ user, jobs, courses, reviews, events }: Props) {
  const isPro = user.is_pro;
  const profile: ACFProfile = user.profile;
  const cvUrl = user.cv_url || '';
  const firstName = profile.first_name || user.display_name.split(' ')[0];

  const inProgress = courses.filter(c => c.status === 'In Progress').length;
  const completed  = courses.filter(c => c.status === 'Completed').length;
  const upcomingEvents = events.filter(ev => ev.start_date && new Date(ev.start_date) >= new Date()).length;

  const stats = [
    {
      val:   courses.length,
      label: courses.length === 0 ? 'Enrolled courses' : inProgress > 0 ? `${inProgress} in progress` : completed > 0 ? `${completed} completed` : 'Enrolled',
      sub:   'Courses',
      href:  '/courses',
    },
    {
      val:   upcomingEvents,
      label: upcomingEvents === 1 ? 'Upcoming event' : 'Upcoming events',
      sub:   'Events',
      href:  '/events',
    },
    {
      val:   reviews.length,
      label: reviews.length === 1 ? 'Review received' : 'Reviews received',
      sub:   'CV Clinic',
      href:  '/cv-clinic',
    },
  ];

  return (
    <div className="space-y-6 fade-up">
      {/* Welcome banner */}
      <div className="card card-p flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold">Welcome back, {firstName}</h1>
          <p className="text-sm text-text-2 mt-1">
            {profile.industryfield_of_expertise
              ? `${profile.industryfield_of_expertise}${profile.years_of_experience ? ` · ${profile.years_of_experience} yrs exp` : ''}`
              : 'Complete your profile to unlock personalised recommendations.'}
          </p>
        </div>
        <div className="flex items-center gap-2 shrink-0">
          {isPro && <span className="badge badge-green">Pro</span>}
          <a href="/profile" className="btn btn-outline btn-sm">Edit profile</a>
        </div>
      </div>

      {/* Pro upgrade prompt for free members */}
      {!isPro && (
        <div className="card card-p flex flex-col sm:flex-row sm:items-center justify-between gap-4" style={{ borderColor: 'var(--brand)' }}>
          <div>
            <p className="font-semibold">Unlock AI-powered career tools</p>
            <p className="text-sm text-text-2 mt-1">CV parsing, job matching, mentor compatibility scores, and weekly career digests.</p>
          </div>
          <a href="/upgrade" className="btn btn-amber btn-sm shrink-0">Upgrade to Pro →</a>
        </div>
      )}

      {/* Stats */}
      <div className="grid grid-cols-3 gap-4">
        {stats.map(s => (
          <a
            key={s.sub}
            href={s.href}
            className="card card-p text-center hover:border-brand transition-colors cursor-pointer"
            style={{ background: 'none', width: '100%', textDecoration: 'none', color: 'inherit', display: 'block' }}
          >
            <div className="stat-val">{s.val}</div>
            <div className="stat-label">{s.label}</div>
            <div className="text-xs text-text-3 mt-1">{s.sub}</div>
          </a>
        ))}
      </div>

      {/* Quick access grid */}
      <QuickAccess />

      {/* Quick previews */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Top jobs */}
        <div className="card card-p space-y-4">
          <div className="flex items-center justify-between">
            <p className="section-title">Top job matches</p>
            <a href="/job-matches" className="text-xs text-brand-dark font-semibold hover:underline">View all</a>
          </div>
          {jobs.length === 0
            ? <div className="empty">No matches today — check back tomorrow.</div>
            : jobs.slice(0, 3).map(j => (
              <div key={j.id} className="flex items-start justify-between gap-3 py-2 border-b border-border last:border-0">
                <div className="min-w-0">
                  <p className="text-sm font-semibold truncate">{j.title}</p>
                  <p className="text-xs text-text-2 mt-0.5">{j.company} · {j.location}</p>
                </div>
                {isPro && j.match_score && (
                  <span className="badge badge-amber shrink-0">{j.match_score}%</span>
                )}
              </div>
            ))
          }
        </div>

        {/* CV status */}
        <div className="card card-p space-y-4">
          <p className="section-title">CV Clinic</p>
          {cvUrl
            ? <div className="alert alert-green text-sm flex items-center justify-between gap-3">
                <span>CV on file</span>
                <div className="flex items-center gap-2">
                  <a href={cvUrl} target="_blank" rel="noopener noreferrer" className="underline font-semibold">Download</a>
                  <span className="text-text-3">·</span>
                  <a href="/cv-clinic" className="underline font-semibold">Replace</a>
                </div>
              </div>
            : <div className="alert alert-amber text-sm">No CV uploaded yet. Upload a PDF to auto-fill your profile.</div>
          }
          <a href="/cv-clinic" className="btn btn-outline btn-sm">
            Go to CV Clinic
          </a>
          {reviews.length > 0 && (
            <p className="text-sm text-text-2">You have <span className="font-bold text-text">{reviews.length}</span> professional review{reviews.length !== 1 ? 's' : ''}.</p>
          )}
        </div>
      </div>
    </div>
  );
}
