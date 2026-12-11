'use client';

import React, { useState } from 'react';
import {
  Robot, Star, FilePdf, Briefcase, Microphone, Target,
  GraduationCap, Lightbulb, Rocket, Globe, Buildings,
  UsersThree, Handshake, ChatCircleDots,
  UserCircle, Lock, Lightning,
} from '@phosphor-icons/react';
import { BPUUser, ACFProfile } from '@/lib/auth';
import { JobListing, CourseItem, CVReview, EventItem } from '@/lib/api';
import { SupportTicket } from '@/app/(member)/support/support-types';

interface ServiceRequest { id: number; type: string; status: string; created_at: string }

interface Props {
  user: BPUUser;
  jobs: JobListing[];
  courses: CourseItem[];
  reviews: CVReview[];
  events: EventItem[];
  tickets: SupportTicket[];
  serviceRequests: ServiceRequest[];
}

const NAV_SECTIONS = [
  {
    label: 'Career Tools',
    items: [
      { label: 'AI CV Review',      href: '/cv-clinic',                icon: Robot },
      { label: 'Expert Review',     href: '/cv-clinic/review',         icon: Star },
      { label: 'Upload CV',         href: '/cv-clinic/upload',         icon: FilePdf },
      { label: 'Job Matches',       href: '/job-matches',              icon: Briefcase },
      { label: 'Mock Interview',    href: '/interview-prep',           icon: Microphone },
      { label: 'Interview Prep',    href: '/cv-clinic/interview-prep', icon: Target },
    ],
  },
  {
    label: 'Programmes',
    items: [
      { label: 'Black Interns',     href: '/programmes/black-interns',      icon: GraduationCap },
      { label: 'Exp. Talent',       href: '/programmes/experienced-talent', icon: Lightbulb },
      { label: '#NextGen',          href: '/programmes/nextgen',            icon: Rocket },
      { label: 'Talent Pool',       href: '/talent-pool',                   icon: Globe },
      { label: 'Work Placement',    href: '/work-placement',                icon: Buildings },
    ],
  },
  {
    label: 'Community',
    items: [
      { label: 'Members',           href: '/members',         icon: UsersThree },
      { label: 'Ambassadors',       href: '/ambassadorship',  icon: Handshake },
      { label: 'Support',           href: '/support',         icon: ChatCircleDots },
    ],
  },
  {
    label: 'Account',
    items: [
      { label: 'My Profile',        href: '/profile',          icon: UserCircle },
      { label: 'Change Password',   href: '/change-password',  icon: Lock },
      { label: 'Upgrade to Pro',    href: '/upgrade',          icon: Lightning },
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
              {sec.items.map(item => {
                const Icon = item.icon;
                return (
                  <a key={item.href} href={item.href}
                    className="flex flex-col items-center gap-1.5 p-2 rounded-xl border border-border hover:border-brand hover:bg-brand/5 transition-colors text-center"
                    style={{ textDecoration: 'none', color: 'inherit' }}>
                    <Icon size={22} weight="duotone" style={{ color: 'var(--brand-dark)' }} />
                    <span className="text-[10px] font-bold leading-tight">{item.label}</span>
                  </a>
                );
              })}
            </div>
          )}
        </div>
      ))}
    </div>
  );
}

export default function DashboardOverview({ user, jobs, courses, reviews, events, tickets, serviceRequests }: Props) {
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
    <div className="space-y-3 fade-up">
      {/* Compact welcome + stats row */}
      <div className="card px-4 py-3 flex items-center justify-between gap-3">
        <div className="min-w-0">
          <p className="font-black text-base leading-tight truncate">Welcome back, {firstName} {isPro && <span className="badge badge-green ml-1">Pro</span>}</p>
          <p className="text-xs text-text-2 truncate">
            {profile.industryfield_of_expertise
              ? `${profile.industryfield_of_expertise}${profile.years_of_experience ? ` · ${profile.years_of_experience} yrs exp` : ''}`
              : 'Complete your profile'}
          </p>
        </div>
        <a href="/profile" className="btn btn-outline btn-sm shrink-0" style={{ fontSize: 11 }}>Edit</a>
      </div>

      {/* Slim stats strip */}
      <div className="grid grid-cols-3 gap-2">
        {stats.map(s => (
          <a key={s.sub} href={s.href}
            className="card text-center py-2 px-1 hover:border-brand transition-colors"
            style={{ textDecoration: 'none', color: 'inherit', display: 'block' }}>
            <div className="font-black text-lg leading-none">{s.val}</div>
            <div className="text-[10px] uppercase tracking-wide text-text-3 mt-0.5">{s.sub}</div>
          </a>
        ))}
      </div>

      {/* Slim upgrade banner for free members */}
      {!isPro && (
        <div className="flex items-center justify-between gap-3 px-3 py-2 rounded-xl" style={{ background: '#fff7ed', border: '1px solid #fed7aa' }}>
          <p className="text-xs font-semibold" style={{ color: '#92400e' }}>⚡ Unlock AI-powered career tools</p>
          <a href="/upgrade" className="text-xs font-black px-3 py-1 rounded-lg shrink-0" style={{ background: '#b45309', color: '#fff' }}>Upgrade →</a>
        </div>
      )}

      {/* Pending requests banner */}
      {(tickets.some(t => t.status === 'open' || t.status === 'in_progress') || serviceRequests.length > 0) && (
        <div className="card card-p space-y-2">
          <p className="section-title">Pending requests</p>
          {tickets.filter(t => t.status === 'open' || t.status === 'in_progress').map(t => (
            <a key={t.id} href="/support" className="flex items-center justify-between gap-3 py-2 border-b border-border last:border-0 hover:bg-black/5 rounded px-1 -mx-1" style={{ textDecoration: 'none', color: 'inherit' }}>
              <div className="min-w-0">
                <p className="text-sm font-semibold truncate">{t.subject}</p>
                <p className="text-xs text-text-2 mt-0.5">Support · {t.category}</p>
              </div>
              <span className={`badge shrink-0 ${t.status === 'in_progress' ? 'badge-amber' : 'badge-gray'}`}>
                {t.status === 'in_progress' ? 'In progress' : 'Open'}
              </span>
            </a>
          ))}
          {serviceRequests.map(r => (
            <a key={r.id} href="/cv-clinic/interview-prep" className="flex items-center justify-between gap-3 py-2 border-b border-border last:border-0 hover:bg-black/5 rounded px-1 -mx-1" style={{ textDecoration: 'none', color: 'inherit' }}>
              <div className="min-w-0">
                <p className="text-sm font-semibold truncate capitalize">{r.type.replace(/_/g, ' ')}</p>
                <p className="text-xs text-text-2 mt-0.5">Career request</p>
              </div>
              <span className="badge badge-amber shrink-0">
                {r.status === 'in_progress' ? 'In progress' : 'Pending'}
              </span>
            </a>
          ))}
        </div>
      )}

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

      </div>
    </div>
  );
}
