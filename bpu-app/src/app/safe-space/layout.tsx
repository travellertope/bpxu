import type { Metadata } from 'next';
export const metadata: Metadata = { title: 'Safe Space Support' };
export default function Layout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
