import { NextRequest, NextResponse } from 'next/server';

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

export const dynamic = 'force-dynamic';

export async function GET(request: NextRequest) {
    const { searchParams } = new URL(request.url);
    const params = new URLSearchParams();
    ['per_page', 'page', '_embed', 'categories', 'tags', 'slug'].forEach(k => {
        const v = searchParams.get(k);
        if (v) params.set(k, v);
    });

    try {
        const res = await fetch(`${WP_URL}/wp-json/wp/v2/posts?${params}`, {
            cache: 'no-store',
        });
        const data = await res.json();
        return NextResponse.json(data, {
            status: res.status,
            headers: { 'Cache-Control': 'no-store, must-revalidate' },
        });
    } catch {
        return NextResponse.json([], { status: 500 });
    }
}
