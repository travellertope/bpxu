import { NextResponse } from 'next/server';
import { cookies } from 'next/headers';

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

export async function POST() {
  const cookieStore = await cookies();
  const jwt = cookieStore.get('bpu_session')?.value;
  if (!jwt) return NextResponse.json({ error: 'Not authenticated' }, { status: 401 });

  try {
    await fetch(`${WP_URL}/wp-json/bpu/v1/member/passport-unlocked`, {
      method: 'POST',
      headers: { 'Authorization': `Bearer ${jwt}` },
      cache: 'no-store',
    });
  } catch {
    // Fire-and-forget — email failure must not break the save flow
  }

  return NextResponse.json({ ok: true });
}
