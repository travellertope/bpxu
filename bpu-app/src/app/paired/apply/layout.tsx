import type { Metadata } from 'next';
export const metadata: Metadata = { title: 'Apply to PAIRED' };
export default function Layout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
