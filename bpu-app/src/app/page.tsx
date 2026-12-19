'use client';

import { useState, useEffect, useRef } from 'react';
import SiteHeader from '@/components/SiteHeader';
import MilestonesSection from './MilestonesSection';

interface AuthUser { id: number; display_name: string; photo_url?: string; is_pro?: boolean; }
import {
  ArrowRight,
  UsersThree, Buildings, Briefcase, MagnifyingGlass,
  ListMagnifyingGlass, MicrophoneStage, FileText, Users,
  GraduationCap, CalendarStar, Lifebuoy, ChartBar,
  LinkedinLogo, InstagramLogo, TiktokLogo,
} from '@phosphor-icons/react';

/* ─── WordPress post shape (minimal) ─── */
interface WpPost {
  id: number;
  slug: string;
  link: string;
  title: { rendered: string };
  excerpt: { rendered: string };
  _embedded?: {
    'wp:featuredmedia'?: Array<{ source_url: string }>;
    'wp:term'?: Array<Array<{ name: string }>>;
  };
}

/* ─── cycling cities ─── */
const CITIES = [
  'Glasgow', 'London', 'Birmingham', 'Manchester', 'Leeds',
  'Edinburgh', 'Bristol', 'Cardiff', 'Liverpool', 'Nottingham',
  'Sheffield', 'Leicester', 'Newcastle', 'Brighton', 'Oxford',
];

/* ─── partners ─── */
const PARTNERS = [
  { name: 'Codebase',                        href: 'https://www.codebase.com/',            logo: 'https://blackprofessionals.uk/wp-content/uploads/2025/03/Codebase.jpg' },
  { name: 'M&G',                             href: 'https://www.mandg.com/',               logo: 'https://blackprofessionals.uk/wp-content/uploads/2026/02/m-and-g.png' },
  { name: 'RSPB',                            href: 'https://www.rspb.org.uk/',             logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/RSPB.jpg' },
  { name: 'Cairngorms',                      href: 'https://cairngorms.co.uk/',            logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/Cairngorms.jpg' },
  { name: 'Scottish National Investment Bank', href: 'https://www.thebank.scot/',          logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/Scottish-National-Investment-Bank.jpg' },
  { name: 'Barclays',                        href: 'https://www.barclays.co.uk/',          logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/Barclays-1.jpg' },
  { name: 'The Skills Network',              href: 'https://theskillsnetwork.com/',        logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/The-Skills-Network.jpg' },
  { name: 'BlackRock',                       href: 'https://www.blackrock.com/',           logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/blackrock-1.jpg' },
  { name: 'Charles River',                   href: 'https://www.criver.com/',              logo: 'https://blackprofessionals.uk/wp-content/uploads/2023/11/charles_river-1.jpg' },
  { name: 'BNY',                             href: 'https://www.bny.com/',                 logo: 'https://blackprofessionals.uk/wp-content/uploads/2020/08/bny-log.png' },
  { name: 'FreeAgent',                       href: 'https://www.freeagent.com/en/',        logo: 'https://blackprofessionals.uk/wp-content/uploads/2026/05/free-agent-.png' },
  { name: 'NatWest',                         href: 'https://www.natwest.com/',             logo: 'https://blackprofessionals.uk/wp-content/uploads/2025/07/Natwest.png' },
  { name: 'Addleshaw Goddard',               href: 'https://www.addleshawgoddard.com/en/', logo: 'https://blackprofessionals.uk/wp-content/uploads/2026/05/Addleshaw-Goddard-logo-1-768x512-1.jpg' },
  { name: 'Capco',                           href: 'https://www.capco.com/',               logo: 'https://blackprofessionals.uk/wp-content/uploads/2026/08/capco.png' },
  { name: "People's Postcode Lottery",       href: 'https://www.postcodelottery.co.uk/',   logo: '/images/postcode-lottery-logo.png' },
];

/* ─── hero photo data ─── */
const HERO_PHOTOS = [
  { src: '/images/hero/bcc26-keynote-full-room.jpg',     alt: 'BCC2026 keynote speaker with packed auditorium', tall: true  },
  { src: '/images/hero/bcc26-group-backdrop-wide.jpg',   alt: 'BCC2026 group at sponsor backdrop',              tall: false },
  { src: '/images/hero/bcc26-audience-diverse.jpg',      alt: 'Diverse BCC2026 audience',                       tall: true  },
  { src: '/images/hero/bcc26-networking-laugh.jpg',      alt: 'Professionals networking at BCC2026',            tall: false },
  { src: '/images/hero/bcc26-group-backdrop-portrait.jpg', alt: 'BCC2026 delegates at sponsor wall',            tall: true  },
  { src: '/images/hero/bcc26-auditorium-wide.jpg',       alt: 'BCC2026 full auditorium',                        tall: false },
  { src: '/images/hero/bcc26-attendee-portrait.jpg',     alt: 'Engaged BCC2026 attendee',                       tall: true  },
  { src: '/images/hero/bcc26-atrium-networking.jpg',     alt: 'BCC2026 atrium networking',                      tall: false },
  { src: '/images/hero/bcc26-two-women-audience.jpg',    alt: 'BCC2026 delegates listening intently',           tall: true  },
  { src: '/images/hero/bcc26-expo-hall.jpg',             alt: 'BCC2026 expo and networking hall',               tall: false },
  { src: '/images/hero/bcc26-blue-suit-smile.jpg',       alt: 'BCC2026 professional delegate',                  tall: true  },
  { src: '/images/hero/bcc26-speaker-behind.jpg',        alt: 'BCC2026 speaker addressing the room',            tall: false },
  { src: '/images/hero/bcc26-three-pros-seated.jpg',     alt: 'BCC2026 well-dressed delegates',                 tall: true  },
  { src: '/images/hero/bcc26-audience-from-stage.jpg',   alt: 'BCC2026 audience from stage view',               tall: false },
  { src: '/images/hero/bcc26-focused-attendees.jpg',     alt: 'BCC2026 focused attendees',                      tall: true  },
  { src: '/images/hero/bcc26-audience-side.jpg',         alt: 'BCC2026 audience side view',                     tall: false },
  { src: '/images/hero/bcc26-keynote-charge.jpg',        alt: 'BCC2026 keynote and charge session',             tall: true  },
  { src: '/images/hero/bcc26-front-row-audience.jpg',    alt: 'BCC2026 front row delegates',                    tall: false },
  { src: '/images/hero/bcc26-women-audience.jpg',        alt: 'BCC2026 women delegates',                        tall: true  },
  { src: '/images/hero/bcc26-speaker-podium.jpg',        alt: 'BCC2026 speaker at podium',                      tall: false },
];
const heroLeft  = HERO_PHOTOS.filter((_, i) => i % 2 === 0); // starts tall
const heroRight = HERO_PHOTOS.filter((_, i) => i % 2 === 1); // starts short

/* ─── counter hook ─── */
function useCounter(target: number, active: boolean) {
  const [val, setVal] = useState(0);
  useEffect(() => {
    if (!active) return;
    const duration = 1800;
    const startTime = performance.now();
    let raf: number;
    const tick = (now: number) => {
      const progress = Math.min((now - startTime) / duration, 1);
      // ease-out cubic: fast start, smooth landing
      const eased = 1 - Math.pow(1 - progress, 3);
      setVal(Math.ceil(eased * target));
      if (progress < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [target, active]);
  return val;
}

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

/* Score how well a display_name matches a search name — count shared tokens */
function nameMatchScore(displayName: string, searchName: string): number {
  const clean = (s: string) => s.toLowerCase().replace(/\bdr\.?\b/g, '').trim();
  const tokens = clean(searchName).split(/\s+/).filter(t => t.length > 2);
  const haystack = clean(displayName);
  return tokens.filter(t => haystack.includes(t)).length;
}

/* ─── Static showcase members ─── */
const STATIC_MEMBERS = [
  { name: 'Wosilat Zachariah',       role: 'Mental Health Nurse',                  img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/e85e2496-aefb-48ec-9092-25cd3f3316b8-Wosilat-Zachariah.jpeg' },
  { name: 'Edward Enejoh',            role: 'Project Manager / Business Analyst',   img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_1918-Edward-Enejoh-scaled.jpeg' },
  { name: 'Bukola Osuntuyi',          role: 'Tech Business Operations',             img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/photo-output-Olubukola-Osuntuyi.jpeg' },
  { name: 'Nafisat Ogijo',            role: 'Data Analyst',                         img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_8373-Nafisat-olamide-Ogijo.jpg' },
  { name: 'Dr Elizabeth Wuyep',       role: 'Sales and Operations Coordinator',     img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_3097-Elizabeth-scaled.jpeg' },
  { name: 'Oluwasegun Odumoye',       role: 'Risk Management',                      img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/Segun-Landscape-2-Oluwasegun-Odumoye-scaled.jpg' },
  { name: 'Uchenna Chukwu',           role: 'Product Manager',                      img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/DSCF2795-Prince-Uchenna-Chukwu-scaled.jpg' },
  { name: 'Chibuikem Ugwu',           role: 'Support Worker',                       img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/Snapchat-123564268-ugwu-chibuikem.jpg' },
  { name: 'Lawrence Dada',            role: 'Process and Flow Assurance Engineer',  img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_8144-Lawrence-DADA-e1761234517311.jpeg' },
  { name: 'Olamide Kosile',           role: 'Cloud Infrastructure Engineer',        img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/Generated-Image-September-25-2025-6_28PM-Olamide-Kosile.png' },
  { name: 'Augustine Ologun',         role: 'Cloud Infrastructure Engineer',        img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_2487-Augustine-Ologun.jpeg' },
  { name: 'Michael David',            role: 'Tech Support',                         img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/Michael-David-Headshot-David-Michael.png' },
  { name: 'Ifeanyi Moses A',          role: 'HR – People Engagement Administrator', img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_6336-Moses-Ifeanyi.jpeg' },
  { name: 'Kelechi Elizabeth Origa',  role: 'Product / Project Manager',            img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG_0388-Kelechi-Origa.jpeg' },
  { name: 'Dr. Ikenna Light Nkwocha', role: 'Volunteer Research Associate',         img: 'https://blackprofessionals.uk/wp-content/uploads/2025/10/IMG-20250106-WA0002-Ikenna-Nkwocha-e1761239259922.jpg' },
];

interface HomeJob {
  id: number;
  title: string;
  company: string;
  location: string;
  employment_type: string;
  salary_min?: number;
  salary_max?: number;
  remote?: boolean;
  employer?: { logo_url?: string } | null;
}

export default function HomePageClient() {
  const [posts, setPosts] = useState<WpPost[]>([]);
  const [jobs, setJobs] = useState<HomeJob[]>([]);
  /* name → resolved WP username (populated async after mount) */
  const [resolvedIds, setResolvedIds] = useState<Record<string, string>>({});
  const [counting, setCounting] = useState(false);
  const [authUser, setAuthUser] = useState<AuthUser | null>(null);

  useEffect(() => {
    fetch('/api/auth/me', { credentials: 'same-origin' })
      .then(r => r.ok ? r.json() : null)
      .then(data => setAuthUser(data?.authenticated ? data.user : null))
      .catch(() => {});
  }, []);
  const [cityIndex, setCityIndex] = useState(0);
  const [cityVisible, setCityVisible] = useState(true);
  const marqueeRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    fetch('https://blackprofessionals.uk/wp-json/wp/v2/posts?per_page=3&_embed=1')
      .then(r => r.ok ? r.json() : [])
      .then(setPosts)
      .catch(() => {});
  }, []);

  useEffect(() => {
    fetch(`${WP_URL}/wp-json/bpu/v1/jobs?per_page=8&status=published`)
      .then(r => r.ok ? r.json() : [])
      .then((data: HomeJob[] | { jobs: HomeJob[] }) => setJobs(Array.isArray(data) ? data : (Array.isArray((data as { jobs: HomeJob[] }).jobs) ? (data as { jobs: HomeJob[] }).jobs : [])))
      .catch(() => {});
  }, []);

  /* Resolve each hardcoded member to a WP numeric ID via name search */
  useEffect(() => {
    const results: Record<string, string> = {};
    Promise.allSettled(
      STATIC_MEMBERS.map(({ name }) =>
        fetch(`${WP_URL}/wp-json/bpu/v1/members?search=${encodeURIComponent(name)}&per_page=5`)
          .then(r => r.ok ? r.json() : [])
          .then((candidates: Array<{ id: number; username: string; display_name: string }>) => {
            /* Pick candidate with highest name token overlap, require ≥2 matching tokens */
            const best = candidates
              .map(c => ({ username: c.username, score: nameMatchScore(c.display_name, name) }))
              .filter(c => c.score >= 2)
              .sort((a, b) => b.score - a.score)[0];
            if (best) results[name] = best.username;
          })
          .catch(() => {}),
      ),
    ).then(() => {
      if (Object.keys(results).length > 0) setResolvedIds(results);
    });
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);


  useEffect(() => {
    const id = setInterval(() => {
      setCityVisible(false);
      setTimeout(() => {
        setCityIndex(i => (i + 1) % CITIES.length);
        setCityVisible(true);
      }, 280);
    }, 2200);
    return () => clearInterval(id);
  }, []);

  useEffect(() => {
    const el = marqueeRef.current;
    if (!el) return;
    const obs = new IntersectionObserver(
      ([e]) => { if (e.isIntersecting) { setCounting(true); obs.disconnect(); } },
      { threshold: 0.1 },
    );
    obs.observe(el);
    return () => obs.disconnect();
  }, []);

  const members    = useCounter(7000, counting);
  const partners   = useCounter(100,  counting);
  const placements = useCounter(1000, counting);
  const vacancies  = useCounter(2000, counting);

  return (
    <div className="bg-hp-bg text-hp-dark antialiased overflow-x-hidden flex-1">

      <SiteHeader />

      {/* ── Hero ── */}
      <header className="pt-24 pb-0 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">

          {/* Text */}
          <div className="space-y-5 z-10 pb-8">
            <div className="inline-flex items-center gap-2 border-brutal rounded-full px-4 py-2 bg-white shadow-brutal-sm">
              <div className="w-3 h-3 bg-hp-accent rounded-full animate-pulse" />
              <span className="font-bold text-sm uppercase tracking-wider flex items-center gap-1">
                <span style={{
                  display: 'inline-block',
                  transition: 'opacity 0.28s ease, transform 0.28s ease',
                  opacity: cityVisible ? 1 : 0,
                  transform: cityVisible ? 'translateY(0)' : 'translateY(-6px)',
                }}>
                  {CITIES[cityIndex]}
                </span>
                <span>• UK Wide</span>
              </span>
            </div>

            <h1 className="text-4xl sm:text-5xl lg:text-6xl font-black leading-[0.9] tracking-tighter">
              A DECADE OF<br />
              <span className="text-hp-accent">INCLUSION.</span><br />
              GROWTH.
            </h1>

            <p className="text-base sm:text-lg font-medium max-w-lg leading-snug border-l-4 border-hp-accent pl-4">
              For 10 years, Black Professionals UK has empowered 7,000+ professionals
              across Scotland and the UK with skills, placements, and mentorship to
              thrive in their careers.
            </p>

            <div className="flex flex-col sm:flex-row flex-wrap gap-3">
              {authUser ? (
                <a
                  href="/paired/dashboard"
                  className="bg-hp-accent text-white px-8 py-4 rounded-xl border-brutal shadow-brutal interactive-card uppercase font-black text-lg text-center w-full sm:w-auto"
                >
                  Go to Dashboard
                </a>
              ) : (
                <a
                  href="/register"
                  className="bg-hp-accent text-white px-8 py-4 rounded-xl border-brutal shadow-brutal interactive-card uppercase font-black text-lg text-center w-full sm:w-auto"
                >
                  Become a Member
                </a>
              )}
              <a
                href="/partnership"
                className="bg-white text-hp-dark px-8 py-4 rounded-xl border-brutal shadow-brutal interactive-card uppercase font-black text-lg flex items-center justify-center gap-2 w-full sm:w-auto"
              >
                Partner With Us <ArrowRight weight="bold" />
              </a>
            </div>
          </div>

          {/* Portrait carousel – fills viewport height so images meet the stats bar */}
          <div className="relative grid grid-cols-2 gap-4 h-[calc(100vh-8rem)] min-h-[500px]">
            {/* Left column */}
            <div className="overflow-hidden photo-carousel-col">
              <div className="photo-col-inner">
                {[...heroLeft, ...heroLeft].map((p, i) => (
                  <div
                    key={i}
                    className={`flex-shrink-0 ${p.tall ? 'aspect-[2/3]' : 'aspect-[3/2]'} bg-gray-200 rounded-2xl border-brutal shadow-brutal overflow-hidden group`}
                  >
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src={p.src} alt={p.alt} className="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all duration-500" />
                  </div>
                ))}
              </div>
            </div>
            {/* Right column – offset + slightly slower */}
            <div className="overflow-hidden photo-carousel-col pt-12">
              <div className="photo-col-inner photo-col-inner-slow">
                {[...heroRight, ...heroRight].map((p, i) => (
                  <div
                    key={i}
                    className={`flex-shrink-0 ${p.tall ? 'aspect-[2/3]' : 'aspect-[3/2]'} bg-gray-200 rounded-2xl border-brutal shadow-brutal overflow-hidden group`}
                  >
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src={p.src} alt={p.alt} className="w-full h-full object-cover grayscale group-hover:grayscale-0 transition-all duration-500" />
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </header>

      {/* ── Metrics bar – static single row ── */}
      <section ref={marqueeRef} className="bg-hp-dark text-white border-brutal-b py-8">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex flex-wrap lg:flex-nowrap items-center justify-between gap-y-6 gap-x-4">
            <div className="flex items-center gap-3">
              <UsersThree weight="fill" className="text-hp-accent flex-shrink-0" size={28} />
              <div className="flex flex-col leading-none">
                <span className="font-black text-3xl sm:text-4xl uppercase tracking-tighter tabular-nums">{members.toLocaleString()}+</span>
                <span className="font-bold text-xs sm:text-sm uppercase tracking-widest text-gray-300 mt-1">Members</span>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <Buildings weight="fill" className="text-hp-accent flex-shrink-0" size={28} />
              <div className="flex flex-col leading-none">
                <span className="font-black text-3xl sm:text-4xl uppercase tracking-tighter tabular-nums">{partners.toLocaleString()}+</span>
                <span className="font-bold text-xs sm:text-sm uppercase tracking-widest text-gray-300 mt-1">Corporate Partners</span>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <Briefcase weight="fill" className="text-hp-accent flex-shrink-0" size={28} />
              <div className="flex flex-col leading-none">
                <span className="font-black text-3xl sm:text-4xl uppercase tracking-tighter tabular-nums">{placements.toLocaleString()}+</span>
                <span className="font-bold text-xs sm:text-sm uppercase tracking-widest text-gray-300 mt-1">Work Placements</span>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <MagnifyingGlass weight="fill" className="text-hp-accent flex-shrink-0" size={28} />
              <div className="flex flex-col leading-none">
                <span className="font-black text-3xl sm:text-4xl uppercase tracking-tighter tabular-nums">{vacancies.toLocaleString()}+</span>
                <span className="font-bold text-xs sm:text-sm uppercase tracking-widest text-gray-300 mt-1">Vacancies</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* ── Partners & Press ── */}
      <section className="py-20 bg-white">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
          <h2 className="text-3xl font-black uppercase tracking-tight mb-4">
            Organisations Championing Diversity &amp; Inclusion
          </h2>
          <p className="text-lg font-medium text-gray-600 mb-12">
            Proudly partnering with industry leaders to create actionable change.
          </p>

          {/* Auto-scrolling partner logo marquee */}
          <div className="marquee-container mb-16">
            <div className="marquee-content">
              {[...PARTNERS, ...PARTNERS].map((p, i) => (
                <a
                  key={i}
                  href={p.href}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center justify-center px-8 whitespace-nowrap"
                >
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={p.logo}
                    alt={p.name}
                    className="h-16 max-w-[140px] w-auto object-contain opacity-70 hover:opacity-100 transition-opacity"
                  />
                </a>
              ))}
            </div>
          </div>

          <a
            href="/partnership"
            className="inline-block bg-hp-bg text-black px-6 py-3 rounded-xl border-brutal shadow-brutal-sm hover:shadow-brutal interactive-card uppercase font-black text-sm mb-24"
          >
            Learn More About Partnering
          </a>

          <div className="border-t-4 border-black pt-12">
            <h3 className="text-xl font-black uppercase tracking-tight mb-8">Press Mentions</h3>
            <div className="flex justify-center items-center gap-10 flex-wrap">
              {[
                { name: 'Insider',               href: 'https://www.insider.co.uk/news/diversity-advocate-calls-out-subtle-23722129',                                                                                        logo: 'https://blackprofessionals.uk/wp-content/uploads/2024/01/Insider.png' },
                { name: 'Accounting & Business', href: 'https://abmagazine.accaglobal.com/global/articles/2021/jan/interviews/diversity-is-everyone-s-business.html',                                                         logo: 'https://blackprofessionals.uk/wp-content/uploads/2024/01/Accounting-Business.png' },
                { name: 'Scottish Business News', href: 'https://scottishbusiness.news/black-professionals-uk-strengthens-scotlands-workforce-diversity-with-2025-black-interns-and-black-talents-programmes/',               logo: 'https://blackprofessionals.uk/wp-content/uploads/2024/01/Scottish-Business-News.png' },
                { name: 'The Scotsman',           href: 'https://www.scotsman.com/business/call-for-scots-financial-firms-to-step-up-support-of-black-workers-3164616',                                                        logo: 'https://blackprofessionals.uk/wp-content/uploads/2024/01/scotsman-logo-1.png' },
              ].map(({ name, href, logo }) => (
                <a
                  key={name}
                  href={href}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center justify-center"
                >
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img
                    src={logo}
                    alt={name}
                    className="h-8 w-auto object-contain grayscale hover:grayscale-0 transition-all opacity-60 hover:opacity-100"
                  />
                </a>
              ))}
            </div>
          </div>
        </div>
      </section>

      <MilestonesSection />

      {/* ── Featured Members ── */}
      <section className="py-20 border-brutal-b">
        <div className="px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
          <div>
            <h2 className="text-4xl lg:text-5xl font-black uppercase tracking-tight">The Network</h2>
            <p className="text-xl mt-2 font-medium">Highlighting the talent driving the UK forward.</p>
          </div>
          <div className="flex items-center gap-3">
            <button
              onClick={() => {
                document.getElementById('members-carousel')?.scrollBy({ left: -320, behavior: 'smooth' });
              }}
              className="w-12 h-12 rounded-xl border-brutal shadow-brutal-sm bg-white flex items-center justify-center hover:bg-hp-dark hover:text-white transition-colors font-black text-xl interactive-card"
              aria-label="Previous members"
            >
              ←
            </button>
            <button
              onClick={() => {
                document.getElementById('members-carousel')?.scrollBy({ left: 320, behavior: 'smooth' });
              }}
              className="w-12 h-12 rounded-xl border-brutal shadow-brutal-sm bg-white flex items-center justify-center hover:bg-hp-dark hover:text-white transition-colors font-black text-xl interactive-card"
              aria-label="Next members"
            >
              →
            </button>
            <a
              href="/members"
              className="bg-white text-hp-dark px-6 py-3 rounded-xl border-brutal shadow-brutal-sm hover:shadow-brutal transition-all font-bold uppercase text-sm interactive-card"
            >
              View All Members
            </a>
          </div>
        </div>

        <div className="max-w-7xl mx-auto overflow-hidden">
        <div
          id="members-carousel"
          className="flex gap-6 overflow-x-auto pl-4 sm:pl-6 lg:pl-8 pr-4 pb-4 members-carousel"
        >
          {STATIC_MEMBERS.map(({ name, role, img }) => {
            const memberId = resolvedIds[name];
            const href = memberId
              ? `/members/${memberId}`
              : `/members?search=${encodeURIComponent(name)}`;
            return (
            <a
              key={name}
              href={href}
              className="flex-shrink-0 w-72 bg-white rounded-2xl border-brutal shadow-brutal p-4 flex flex-col interactive-card scroll-snap-align-start"
              style={{ textDecoration: 'none', color: 'inherit' }}
            >
              <div className="aspect-square w-full bg-hp-dark rounded-xl mb-4 overflow-hidden border-2 border-hp-dark">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={img} alt={name} className="w-full h-full object-cover" />
              </div>
              <h3 className="font-black text-xl leading-tight flex-grow">{name}</h3>
              <p className="text-sm font-bold text-gray-500 uppercase mt-1 mb-3">{role}</p>
              <span className="inline-block bg-hp-dark text-white text-xs font-black uppercase tracking-wider px-3 py-1.5 rounded-lg border-2 border-hp-dark w-max">
                View Profile →
              </span>
            </a>
            );
          })}
          {/* end padding so last card doesn't sit against the edge */}
          <div className="flex-shrink-0 w-4" />
        </div>
        </div>
      </section>

      {/* ── Jobs Carousel ── */}
      {jobs.length > 0 && (
      <section className="py-20 border-brutal-b" style={{ background: '#F3ECE0' }}>
        <div className="px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-end mb-12 gap-6">
          <div>
            <div className="inline-flex items-center gap-2 bg-hp-dark text-white text-xs font-black uppercase tracking-widest px-3 py-1.5 rounded-full mb-4">
              <span className="w-2 h-2 rounded-full bg-green-400 animate-pulse" />
              Live Opportunities
            </div>
            <h2 className="text-4xl lg:text-5xl font-black uppercase tracking-tight">Latest Jobs</h2>
            <p className="text-xl mt-2 font-medium">Exclusive roles from organisations committed to inclusion.</p>
          </div>
          <div className="flex items-center gap-3">
            <button
              onClick={() => document.getElementById('jobs-carousel')?.scrollBy({ left: -360, behavior: 'smooth' })}
              className="w-12 h-12 rounded-xl border-brutal shadow-brutal-sm bg-white flex items-center justify-center hover:bg-hp-dark hover:text-white transition-colors font-black text-xl interactive-card"
              aria-label="Previous jobs"
            >←</button>
            <button
              onClick={() => document.getElementById('jobs-carousel')?.scrollBy({ left: 360, behavior: 'smooth' })}
              className="w-12 h-12 rounded-xl border-brutal shadow-brutal-sm bg-white flex items-center justify-center hover:bg-hp-dark hover:text-white transition-colors font-black text-xl interactive-card"
              aria-label="Next jobs"
            >→</button>
            <a href="/jobs" className="bg-hp-dark text-white px-6 py-3 rounded-xl border-brutal shadow-brutal-sm hover:shadow-brutal transition-all font-bold uppercase text-sm interactive-card">
              View All Jobs
            </a>
          </div>
        </div>

        <div className="max-w-7xl mx-auto overflow-hidden">
          <div
            id="jobs-carousel"
            className="flex gap-5 overflow-x-auto pl-4 sm:pl-6 lg:pl-8 pr-4 pb-4"
            style={{ scrollSnapType: 'x mandatory' }}
          >
            {jobs.map(job => {
              const salary = (() => {
                if (!job.salary_min && !job.salary_max) return null;
                const fmt = (n: number) => n >= 1000 ? `£${(n/1000).toFixed(0)}k` : `£${n}`;
                if (job.salary_min && job.salary_max) return `${fmt(job.salary_min)} – ${fmt(job.salary_max)}`;
                if (job.salary_min) return `From ${fmt(job.salary_min)}`;
                return `Up to ${fmt(job.salary_max!)}`;
              })();
              const initials = job.company.split(/\s+/).slice(0,2).map(w => w[0]?.toUpperCase() ?? '').join('');
              return (
                <a
                  key={job.id}
                  href={`/jobs/${job.id}`}
                  className="flex-shrink-0 bg-white rounded-2xl border-brutal shadow-brutal p-5 flex flex-col gap-3 interactive-card"
                  style={{ width: 'clamp(260px, 70vw, 320px)', scrollSnapAlign: 'start', textDecoration: 'none', color: 'inherit' }}
                >
                  {/* Company row */}
                  <div className="flex items-center gap-3">
                    {job.employer?.logo_url ? (
                      /* eslint-disable-next-line @next/next/no-img-element */
                      <img src={job.employer.logo_url} alt={job.company} className="w-10 h-10 rounded-lg border-2 border-hp-dark object-contain bg-white flex-shrink-0" />
                    ) : (
                      <div className="w-10 h-10 rounded-lg border-2 border-hp-dark bg-hp-dark text-white flex items-center justify-center font-black text-sm flex-shrink-0">{initials}</div>
                    )}
                    <span className="text-xs font-black uppercase tracking-wide text-gray-500 truncate">{job.company}</span>
                  </div>

                  {/* Title */}
                  <h3 className="font-black text-lg leading-tight line-clamp-2 flex-grow">{job.title}</h3>

                  {/* Meta pills */}
                  <div className="flex flex-wrap gap-1.5">
                    {job.location && (
                      <span className="text-xs font-bold bg-gray-100 text-gray-600 px-2 py-1 rounded-md">📍 {job.location}</span>
                    )}
                    {job.remote && (
                      <span className="text-xs font-bold bg-blue-50 text-blue-700 px-2 py-1 rounded-md">Remote</span>
                    )}
                    {job.employment_type && (
                      <span className="text-xs font-bold bg-gray-100 text-gray-600 px-2 py-1 rounded-md capitalize">{job.employment_type}</span>
                    )}
                  </div>

                  {/* Salary + CTA */}
                  <div className="flex items-center justify-between mt-auto pt-2 border-t-2 border-gray-100">
                    <span className="text-sm font-black text-hp-accent">{salary ?? 'Competitive'}</span>
                    <span className="text-xs font-black uppercase bg-hp-dark text-white px-3 py-1.5 rounded-lg">View →</span>
                  </div>
                </a>
              );
            })}
            <div className="flex-shrink-0 w-4" />
          </div>
        </div>
      </section>
      )}

      {/* ── Support Initiatives ── */}
      <section className="py-20 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
        <h2 className="text-4xl lg:text-5xl font-black uppercase tracking-tight mb-12 max-w-2xl">
          Providing a number of support initiatives for you
        </h2>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">

          {/* Work Placements */}
          <div className="bg-[#EAEAEA] rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card col-span-1 md:col-span-2 lg:col-span-1">
            <div className="bg-white w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <Briefcase weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Work Placements</h3>
            <p className="font-medium mb-8 flex-grow">Designed to be the catalyst for your career growth in the UK.</p>
            <a href="/membership/work-placement" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Explore Opportunities
            </a>
          </div>

          {/* Job Board */}
          <div className="bg-hp-dark text-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-hp-accent w-12 h-12 rounded-full border-2 border-white flex items-center justify-center mb-6">
              <ListMagnifyingGlass weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Job Board</h3>
            <p className="font-medium mb-8 text-gray-300 flex-grow">
              Find exclusive job opportunities from organisations that prioritise DE&amp;I.
            </p>
            <a href="/jobs" className="inline-block border-b-4 border-white font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Browse Jobs
            </a>
          </div>

          {/* Interview Prep */}
          <div className="bg-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-hp-bg w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <MicrophoneStage weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Interview Prep</h3>
            <p className="font-medium mb-8 flex-grow">
              A personalised approach to cater to your specific needs and career aspirations.
            </p>
            <a href="/interview-prep" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Start Preparing
            </a>
          </div>

          {/* CV Clinic — spans 2 */}
          <div className="bg-hp-accent text-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col md:flex-row items-start md:items-center gap-8 interactive-card md:col-span-2">
            <div className="flex-grow">
              <div className="bg-white text-hp-dark w-12 h-12 rounded-full border-2 border-white flex items-center justify-center mb-6">
                <FileText weight="fill" size={20} />
              </div>
              <h3 className="font-black text-2xl uppercase mb-3">CV Clinic</h3>
              <p className="font-medium mb-6 text-white max-w-md">
                Get personalised feedback and guidance from our professionals to create a standout
                resume highlighting your skills.
              </p>
            </div>
            <a
              href="/cv-clinic"
              className="bg-white text-hp-dark px-8 py-4 rounded-xl border-2 border-white shadow-brutal-sm uppercase font-black text-sm whitespace-nowrap hover:bg-hp-bg transition-colors"
            >
              Request Feedback
            </a>
          </div>

          {/* Mentorship */}
          <div className="bg-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-hp-bg w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <Users weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Mentorship</h3>
            <p className="font-medium mb-8 flex-grow">Connect with mentors who actively support your growth and development.</p>
            <a href="https://pairedbybpu.uk" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Join Programme
            </a>
          </div>

          {/* Courses */}
          <div className="bg-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-hp-bg w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <GraduationCap weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">UK Courses</h3>
            <p className="font-medium mb-8 flex-grow">Propel your career to new heights with these UK accredited courses.</p>
            <a href="/courses" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Start Learning
            </a>
          </div>

          {/* Events */}
          <div className="bg-white rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-hp-bg w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <CalendarStar weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Events</h3>
            <p className="font-medium mb-8 flex-grow">Attend our engaging workshops, seminars, and networking events.</p>
            <a href="/events" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              See Upcoming
            </a>
          </div>

          {/* Support */}
          <div className="bg-[#EAEAEA] rounded-2xl border-brutal shadow-brutal p-8 flex flex-col interactive-card">
            <div className="bg-white w-12 h-12 rounded-full border-brutal flex items-center justify-center mb-6">
              <Lifebuoy weight="fill" size={20} />
            </div>
            <h3 className="font-black text-2xl uppercase mb-3">Support</h3>
            <p className="font-medium mb-8 flex-grow">Get expert advice on your membership, career, and employability.</p>
            <a href="/support" className="inline-block border-b-4 border-hp-dark font-black uppercase text-sm w-max hover:text-hp-accent hover:border-hp-accent transition-colors">
              Access Support
            </a>
          </div>

        </div>
      </section>

      {/* ── Report ── */}
      <section id="report" className="bg-hp-dark text-white py-24 border-brutal-b">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">
            <div>
              <div className="inline-block bg-hp-accent text-white px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider mb-6 border-2 border-white">
                Exclusive Publication
              </div>
              <h2 className="text-5xl sm:text-6xl font-black uppercase tracking-tight leading-none mb-6">
                Harnessing<br />Talent Report<br />2026
              </h2>
              <p className="text-xl font-medium text-gray-300 mb-8 max-w-lg border-l-4 border-hp-accent pl-4">
                This report presents findings from the Black Professionals UK Big Survey, offering a
                snapshot of the lived realities of Black professionals in Scotland. It builds on
                BPU&apos;s mission to dismantle systemic barriers and empower Scotland to unlock its
                competitive edge.
              </p>
              <a
                href="/reports/harnessing-talent-2026"
                className="inline-block bg-white text-hp-dark px-8 py-4 rounded-xl border-2 border-white shadow-[6px_6px_0px_0px_rgba(217,56,30,1)] hover:shadow-[8px_8px_0px_0px_rgba(217,56,30,1)] transition-all uppercase font-black text-lg"
              >
                View the Report
              </a>
            </div>

            {/* Report cover photo */}
            <div className="relative w-full aspect-[3/2] rounded-2xl border-2 border-gray-700 overflow-hidden">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img
                src="https://blackprofessionals.uk/wp-content/uploads/2026/04/TBCC2026-103-scaled.jpg"
                alt="Harnessing Talent Report 2026 – BPU event"
                className="w-full h-full object-cover"
              />
            </div>
          </div>
        </div>
      </section>

      {/* ── Recent Engagements ── */}
      <section className="py-20 border-brutal-b overflow-hidden">
        <div className="px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto">
          <div className="flex justify-between items-end mb-12">
            <div>
              <h2 className="text-4xl lg:text-5xl font-black uppercase tracking-tight">Members & Partners Stories</h2>
              <p className="text-xl mt-2 font-medium">Catch up on our most recent updates and conversations.</p>
            </div>
            <a href="/articles" className="hidden sm:inline-block font-black uppercase text-sm border-b-2 border-black hover:text-hp-accent hover:border-hp-accent transition-colors whitespace-nowrap ml-6">
              View all →
            </a>
          </div>
        </div>

        {/* Carousel — full-bleed scroll, cards peek on edges */}
        <div
          className="flex gap-6 overflow-x-auto snap-x snap-mandatory pb-4 px-4 sm:px-6 lg:px-8"
          style={{ scrollbarWidth: 'none', msOverflowStyle: 'none' }}
        >
          {posts.map((post) => {
            const title = post.title.rendered.replace(/&amp;/g, '&').replace(/&#8217;/g, "'").replace(/&#8211;/g, '–').replace(/<[^>]+>/g, '');
            const excerpt = post.excerpt.rendered.replace(/<[^>]+>/g, '').replace(/\[&hellip;\]|\[…\]/g, '…').trim();
            const rawCategory = post._embedded?.['wp:term']?.[0]?.[0]?.name ?? 'Article';
            const category = rawCategory.replace(/&amp;/g, '&').replace(/&#8217;/g, "'").replace(/&#8211;/g, '–').replace(/&[a-z]+;/gi, '');
            const image = post._embedded?.['wp:featuredmedia']?.[0]?.source_url;
            return (
              <article
                key={post.id}
                className="flex flex-col group cursor-pointer snap-start flex-shrink-0"
                style={{ width: 'clamp(280px, 80vw, 360px)' }}
              >
                <a href={`/articles/${post.slug}`} className="block w-full aspect-[4/3] bg-hp-dark rounded-2xl border-brutal shadow-brutal mb-6 overflow-hidden relative">
                  <div className="absolute top-4 left-4 bg-white text-black text-xs font-black uppercase px-3 py-1 rounded-full border-2 border-black z-10">
                    {category}
                  </div>
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  {image ? (
                    <img
                      src={image}
                      alt={title}
                      className="w-full h-full object-top object-cover grayscale group-hover:grayscale-0 group-hover:scale-105 transition-all duration-500"
                    />
                  ) : (
                    <div className="w-full h-full flex items-end p-6">
                      <span className="text-white/40 font-black text-4xl leading-none uppercase">BPU</span>
                    </div>
                  )}
                </a>
                <h3 className="font-black text-xl leading-tight mb-2 group-hover:text-hp-accent transition-colors">
                  {title}
                </h3>
                {excerpt && <p className="text-sm text-gray-600 font-medium mb-4 line-clamp-2">{excerpt}</p>}
                <a href={`/articles/${post.slug}`} className="font-bold uppercase text-sm border-b-2 border-black w-max mt-auto hover:text-hp-accent hover:border-hp-accent transition-colors">
                  Read More →
                </a>
              </article>
            );
          })}
        </div>
      </section>

      {/* ── Footer ── */}
      <footer className="bg-hp-dark text-white pt-20 pb-10 border-t-[8px] border-hp-accent">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-16">

            {/* Brand */}
            <div className="lg:col-span-1">
              <div className="mb-6">
                <div className="inline-block bg-white rounded-xl px-3 py-2">
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src="/images/bpu-logo.png" alt="Black Professionals UK" className="h-10 w-auto" />
                </div>
              </div>
              <p className="text-gray-400 font-medium text-sm mb-6">
                Equipping professionals. Meeting inclusion ambitions. Dismantling barriers.
              </p>
              <div className="flex gap-4">
                <a href="https://linkedin.com/company/blackprofessionalsuk" className="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-hp-accent transition-colors">
                  <LinkedinLogo weight="fill" size={20} />
                </a>
                <a href="https://instagram.com/blackprofessionalsuk" className="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-hp-accent transition-colors">
                  <InstagramLogo weight="fill" size={20} />
                </a>
                <a href="https://www.tiktok.com/@blackprofessionalsunited" target="_blank" rel="noreferrer" className="w-10 h-10 bg-gray-800 rounded-full flex items-center justify-center hover:bg-hp-accent transition-colors">
                  <TiktokLogo weight="fill" size={20} />
                </a>
              </div>
            </div>

            {/* Platform links */}
            <div>
              <h4 className="font-black uppercase tracking-wider mb-6 text-hp-accent">Platform</h4>
              <ul className="space-y-3 font-bold text-sm text-gray-300">
                {[
                  ['Work Placements', '/membership/work-placement'],
                  ['Job Board', '/jobs'],
                  ['CV Clinic & Interview Prep', '/cv-clinic'],
                  ['Free Courses', '/courses'],
                  ['Mentorship Programme', 'https://pairedbybpu.uk'],
                  ['Membership Support', '/support'],
                ].map(([label, href]) => (
                  <li key={label}><a href={href} className="hover:text-white transition-colors">{label}</a></li>
                ))}
              </ul>
            </div>

            {/* Network links */}
            <div>
              <h4 className="font-black uppercase tracking-wider mb-6 text-hp-accent">Network</h4>
              <ul className="space-y-3 font-bold text-sm text-gray-300">
                {[
                  ['Our Partners', '/partnership'],
                  ['Become a Partner', '/partnership#enquiry'],
                  ['Post a Job', '/employer/jobs'],
                  ['Member Network', '/members'],
                  ['Events', '/events'],
                ].map(([label, href]) => (
                  <li key={label}><a href={href} className="hover:text-white transition-colors">{label}</a></li>
                ))}
              </ul>
            </div>

            {/* Company links */}
            <div>
              <h4 className="font-black uppercase tracking-wider mb-6 text-hp-accent">Company</h4>
              <ul className="space-y-3 font-bold text-sm text-gray-300">
                {[
                  ['About Us', '/about'],
                  ['Contact Us', '/contact'],
                  ['Partnership Enquiry', '/partnership'],
                  ['Reports & Insights', '/reports/harnessing-talent-2026'],
                ].map(([label, href]) => (
                  <li key={label}><a href={href} className="hover:text-white transition-colors">{label}</a></li>
                ))}
              </ul>
            </div>
          </div>

          {/* Bottom bar */}
          <div className="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-xs font-bold text-gray-500 uppercase tracking-wide">
            <p>&copy; {new Date().getFullYear()} Black Professionals United Kingdom. All rights reserved.</p>
            <div className="flex gap-6">
              <a href="/terms"   className="hover:text-white transition-colors">Usage Terms</a>
              <a href="/cookies" className="hover:text-white transition-colors">Cookie Policy</a>
              <a href="/privacy" className="hover:text-white transition-colors">Privacy Policy</a>
            </div>
          </div>
        </div>
      </footer>

    </div>
  );
}

