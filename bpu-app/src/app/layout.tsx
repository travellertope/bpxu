import type { Metadata, Viewport } from "next";
import { Inter } from "next/font/google";
import Script from "next/script";
import "./globals.css";
import PWABootstrap from "@/components/PWABootstrap";
import InstallNudge from "@/components/InstallNudge";

const GA_ID = 'G-5KTDMHZL2D';

const inter = Inter({ subsets: ["latin"], variable: "--font-sans" });

export const viewport: Viewport = {
  themeColor: '#C8102E',
  width: 'device-width',
  initialScale: 1,
  viewportFit: 'cover',
};

export const metadata: Metadata = {
  title: {
    template: '%s | Black Professionals United',
    default: "Black Professionals United — The UK's Home for Black Professional Growth",
  },
  description: "Exclusive member portal for UK-based Black professionals. Access personalised job recommendations, AI CV Clinic, accredited courses, and PAIRED mentorship.",
  manifest: '/manifest.json',
  appleWebApp: {
    capable: true,
    statusBarStyle: 'black-translucent',
    title: 'BPU',
  },
  icons: {
    apple: '/apple-touch-icon.png',
    icon: [
      { url: '/favicon-32x32.png', sizes: '32x32', type: 'image/png' },
      { url: '/icons/bpu-192.png', sizes: '192x192', type: 'image/png' },
      { url: '/icons/bpu-512.png', sizes: '512x512', type: 'image/png' },
    ],
  },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className={inter.variable}>
      <body className="min-h-screen flex flex-col bg-bg text-text antialiased">
        <Script src={`https://www.googletagmanager.com/gtag/js?id=${GA_ID}`} strategy="afterInteractive" />
        <Script id="ga-init" strategy="afterInteractive">{`
          window.dataLayer = window.dataLayer || [];
          function gtag(){dataLayer.push(arguments);}
          gtag('js', new Date());
          gtag('config', '${GA_ID}');
        `}</Script>
        <PWABootstrap />
        {children}
        <InstallNudge platform="bpu" />
      </body>
    </html>
  );
}
