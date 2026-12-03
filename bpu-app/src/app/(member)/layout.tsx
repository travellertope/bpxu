import { getBPUSession } from '@/lib/auth';
import { redirect } from 'next/navigation';
import AppNav from '@/components/AppNav';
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
      <AppNav user={{
        display_name: user.display_name,
        username:     user.username,
        photo_url:    user.photo_url,
        is_pro:       user.is_pro,
      }} />
      <MemberDashboardShell>
        {children}
      </MemberDashboardShell>
    </>
  );
}
