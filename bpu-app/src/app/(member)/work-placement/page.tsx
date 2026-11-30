import { redirect } from 'next/navigation';

export const metadata = { title: 'Work Placement Programme' };

export default function WorkPlacementPage() {
    redirect('/dashboard');
}
