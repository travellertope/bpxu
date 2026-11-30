import type { Metadata } from 'next';
export const metadata: Metadata = { title: 'Post a New Job' };
export default function Layout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
