import type { Metadata } from 'next';
export const metadata: Metadata = { title: 'Partnership Enquiry' };
export default function Layout({ children }: { children: React.ReactNode }) {
  return <>{children}</>;
}
