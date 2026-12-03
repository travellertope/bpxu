'use client';

import React, { useEffect, useState, useCallback } from 'react';

type Platform = 'bpu' | 'paired';

interface Props {
  platform?: Platform;
}

interface BeforeInstallPromptEvent extends Event {
  prompt(): Promise<void>;
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

const CONFIG = {
  bpu: {
    name: 'Black Professionals UK',
    short: 'BPU',
    icon: '/icons/bpu-192.png',
    accent: '#C8102E',
    bg: '#111317',
    text: '#F3ECE0',
    sub: 'rgba(243,236,224,0.65)',
  },
  paired: {
    name: 'PAIRED by BPU',
    short: 'PAIRED',
    icon: '/icons/paired-192.png',
    accent: '#7c3aed',
    bg: '#0f0e17',
    text: '#f5f3ff',
    sub: 'rgba(245,243,255,0.65)',
  },
};

function getIOSInstructions(platform: Platform) {
  const cfg = CONFIG[platform];
  return (
    <p style={{ color: cfg.sub, fontSize: 13, lineHeight: 1.6, margin: 0 }}>
      Tap the{' '}
      <span style={{ display: 'inline-flex', alignItems: 'center', gap: 3, verticalAlign: 'middle' }}>
        <ShareIcon />
      </span>{' '}
      Share button, then <strong style={{ color: cfg.text }}>&quot;Add to Home Screen&quot;</strong>
    </p>
  );
}

function ShareIcon() {
  return (
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
      <path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>
      <polyline points="16 6 12 2 8 6"/>
      <line x1="12" y1="2" x2="12" y2="15"/>
    </svg>
  );
}

function ChevronRight() {
  return (
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
      <polyline points="9 18 15 12 9 6"/>
    </svg>
  );
}

function XIcon() {
  return (
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
      <line x1="18" y1="6" x2="6" y2="18"/>
      <line x1="6" y1="6" x2="18" y2="18"/>
    </svg>
  );
}

export default function InstallNudge({ platform = 'bpu' }: Props) {
  const cfg = CONFIG[platform];

  const [show, setShow]           = useState(false);
  const [isIOS, setIsIOS]         = useState(false);
  const [isInstalled, setInstalled] = useState(false);
  const [deferredPrompt, setDeferredPrompt] = useState<BeforeInstallPromptEvent | null>(null);

  useEffect(() => {
    // Already installed as PWA
    if (window.matchMedia('(display-mode: standalone)').matches) {
      setInstalled(true);
      return;
    }
    // Dismissed recently (24-hour cooldown)
    const dismissed = localStorage.getItem(`pwa-nudge-dismissed-${platform}`);
    if (dismissed && Date.now() - Number(dismissed) < 86_400_000) return;

    const ios =
      /iphone|ipad|ipod/i.test(navigator.userAgent) &&
      !('MSStream' in window);

    setIsIOS(ios);

    if (ios) {
      // Delay 4 s on iOS so page has settled
      const t = setTimeout(() => setShow(true), 4000);
      return () => clearTimeout(t);
    }

    const handler = (e: Event) => {
      e.preventDefault();
      setDeferredPrompt(e as BeforeInstallPromptEvent);
      const t2 = setTimeout(() => setShow(true), 3000);
      return () => clearTimeout(t2);
    };
    window.addEventListener('beforeinstallprompt', handler);
    return () => window.removeEventListener('beforeinstallprompt', handler);
  }, [platform]);

  const dismiss = useCallback(() => {
    localStorage.setItem(`pwa-nudge-dismissed-${platform}`, String(Date.now()));
    setShow(false);
  }, [platform]);

  const install = useCallback(async () => {
    if (!deferredPrompt) return;
    await deferredPrompt.prompt();
    const { outcome } = await deferredPrompt.userChoice;
    if (outcome === 'accepted') setInstalled(true);
    setShow(false);
  }, [deferredPrompt]);

  if (!show || isInstalled) return null;

  return (
    <>
      {/* Backdrop blur on mobile */}
      <div
        style={{
          position: 'fixed', inset: 0, zIndex: 9998,
          background: 'rgba(0,0,0,0.45)',
          backdropFilter: 'blur(2px)',
          WebkitBackdropFilter: 'blur(2px)',
        }}
        onClick={dismiss}
        aria-hidden
      />

      {/* Nudge card — anchored to bottom on mobile, bottom-right on desktop */}
      <div
        role="dialog"
        aria-label={`Install ${cfg.name}`}
        style={{
          position: 'fixed',
          bottom: 0,
          left: 0,
          right: 0,
          zIndex: 9999,

          // Desktop override via media — handled with inline style + JS trick
          margin: 0,
          padding: 0,
        }}
        className="pwa-nudge-wrapper"
      >
        <div
          style={{
            margin: '0 auto',
            maxWidth: 480,
            background: cfg.bg,
            borderRadius: '20px 20px 0 0',
            border: `2px solid rgba(255,255,255,0.12)`,
            borderBottom: 'none',
            boxShadow: '0 -8px 48px rgba(0,0,0,0.6)',
            overflow: 'hidden',
            fontFamily: '"Plus Jakarta Sans", "Inter", sans-serif',
          }}
          className="pwa-nudge-card"
        >
          {/* Pull handle */}
          <div style={{ display: 'flex', justifyContent: 'center', paddingTop: 12, paddingBottom: 4 }}>
            <div style={{ width: 36, height: 4, borderRadius: 99, background: 'rgba(255,255,255,0.18)' }} />
          </div>

          <div style={{ padding: '16px 20px 28px' }}>
            {/* Header row */}
            <div style={{ display: 'flex', alignItems: 'flex-start', justifyContent: 'space-between', marginBottom: 16 }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
                {/* App icon */}
                <div style={{
                  width: 56, height: 56, borderRadius: 14,
                  overflow: 'hidden',
                  border: '2px solid rgba(255,255,255,0.15)',
                  flexShrink: 0,
                  boxShadow: `0 4px 20px ${cfg.accent}66`,
                }}>
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={cfg.icon} alt={cfg.name} style={{ width: '100%', height: '100%', objectFit: 'cover' }} />
                </div>
                <div>
                  <p style={{ margin: 0, fontWeight: 800, fontSize: 16, color: cfg.text, lineHeight: 1.2 }}>
                    Add to Home Screen
                  </p>
                  <p style={{ margin: '3px 0 0', fontWeight: 600, fontSize: 12, color: cfg.sub }}>
                    {cfg.name}
                  </p>
                </div>
              </div>
              <button
                onClick={dismiss}
                aria-label="Dismiss"
                style={{
                  background: 'rgba(255,255,255,0.1)',
                  border: 'none',
                  borderRadius: 999,
                  width: 28, height: 28,
                  display: 'flex', alignItems: 'center', justifyContent: 'center',
                  cursor: 'pointer',
                  color: cfg.sub,
                  flexShrink: 0,
                }}
              >
                <XIcon />
              </button>
            </div>

            {/* Benefits row */}
            <div style={{ display: 'flex', gap: 8, marginBottom: 20, overflowX: 'auto', paddingBottom: 2 }}>
              {([
                {
                  label: 'Faster loading',
                  svg: <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke={cfg.accent} strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>,
                },
                {
                  label: 'Works offline',
                  svg: <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke={cfg.accent} strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>,
                },
                {
                  label: 'Notifications',
                  svg: <svg width={20} height={20} viewBox="0 0 24 24" fill="none" stroke={cfg.accent} strokeWidth={2} strokeLinecap="round" strokeLinejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>,
                },
              ] as { label: string; svg: React.ReactNode }[]).map(b => (
                <div
                  key={b.label}
                  style={{
                    flexShrink: 0,
                    background: 'rgba(255,255,255,0.07)',
                    border: '1px solid rgba(255,255,255,0.1)',
                    borderRadius: 10,
                    padding: '10px 12px',
                    textAlign: 'center',
                    minWidth: 90,
                    display: 'flex',
                    flexDirection: 'column',
                    alignItems: 'center',
                    gap: 5,
                  }}
                >
                  {b.svg}
                  <p style={{ margin: 0, fontSize: 11, fontWeight: 700, color: cfg.sub }}>{b.label}</p>
                </div>
              ))}
            </div>

            {/* CTA or iOS instructions */}
            {isIOS ? (
              <div style={{
                background: 'rgba(255,255,255,0.07)',
                border: '1px solid rgba(255,255,255,0.12)',
                borderRadius: 12,
                padding: '12px 14px',
              }}>
                {getIOSInstructions(platform)}
              </div>
            ) : (
              <button
                onClick={install}
                style={{
                  width: '100%',
                  padding: '14px 20px',
                  borderRadius: 12,
                  border: 'none',
                  background: cfg.accent,
                  color: '#fff',
                  fontWeight: 800,
                  fontSize: 15,
                  cursor: 'pointer',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'center',
                  gap: 6,
                  letterSpacing: '0.01em',
                  boxShadow: `0 4px 24px ${cfg.accent}88`,
                }}
              >
                Install App
                <ChevronRight />
              </button>
            )}

            <p style={{ margin: '10px 0 0', textAlign: 'center', fontSize: 11, color: cfg.sub }}>
              Free · No app store required
            </p>
          </div>
        </div>
      </div>

      <style>{`
        @media (min-width: 640px) {
          .pwa-nudge-wrapper {
            bottom: 24px !important;
            left: auto !important;
            right: 24px !important;
            width: 360px;
          }
          .pwa-nudge-card {
            border-radius: 20px !important;
            border-bottom: 2px solid rgba(255,255,255,0.12) !important;
          }
        }
      `}</style>
    </>
  );
}
