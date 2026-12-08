import { getBPUSession } from '@/lib/auth';
import { redirect } from 'next/navigation';
import SiteHeader from '@/components/SiteHeader';
import MemberDashboardShell from './MemberDashboardShell';

export default async function MemberLayout({ children }: { children: React.ReactNode }) {
  const session = await getBPUSession();

  if (!session.authenticated || !session.user) {
    redirect('/login?returnTo=/feed');
  }

  const user = session.user;

  if (!user.roles.includes('administrator') && user.roles.includes('bpu_employer')) {
    redirect('/employer/jobs');
  }

  return (
    <>
      <SiteHeader />
      <MemberDashboardShell>
        {children}
      </MemberDashboardShell>
    </>
  );
}
