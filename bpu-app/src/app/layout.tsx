import type { Metadata } from "next";
import { Inter } from "next/font/google";
import "./globals.css";

const inter = Inter({ subsets: ["latin"], variable: "--font-sans" });

export const metadata: Metadata = {
  title: {
    template: '%s | Black Professionals United',
    default: 'Black Professionals United — The UK\'s Home for Black Professional Growth',
  },
  description: "Exclusive member portal for UK-based Black professionals. Access personalised job recommendations, AI CV Clinic, accredited courses, and PAIRED mentorship.",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className={inter.variable}>
      <body className="min-h-screen flex flex-col bg-bg text-text antialiased">
        {children}
      </body>
    </html>
  );
}
