import Link from 'next/link';
import SiteHeader from '@/components/SiteHeader';
import SiteFooter from '@/components/SiteFooter';

export const metadata = {
    title: 'Members & Partners Stories | BPU',
    description: 'Catch up on the latest updates, insights, and conversations from Black Professionals UK and our partners.',
};

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

interface WpPost {
    id: number;
    slug: string;
    date: string;
    title: { rendered: string };
    excerpt: { rendered: string };
    _embedded?: {
        'wp:featuredmedia'?: Array<{ source_url: string; alt_text?: string }>;
        'wp:term'?: Array<Array<{ id: number; name: string }>>;
    };
}

function decodeHtml(html: string): string {
    return html
        .replace(/&amp;/g, '&')
        .replace(/&#8217;/g, "'")
        .replace(/&#8216;/g, "'")
        .replace(/&#8211;/g, '–')
        .replace(/&#8212;/g, '—')
        .replace(/&nbsp;/g, ' ')
        .replace(/<[^>]+>/g, '');
}

function formatDate(iso: string): string {
    try {
        return new Date(iso).toLocaleDateString('en-GB', {
            day: 'numeric', month: 'short', year: 'numeric',
        });
    } catch {
        return iso;
    }
}

async function fetchPosts(page = 1, perPage = 12): Promise<{ posts: WpPost[]; total: number; totalPages: number }> {
    try {
        const res = await fetch(
            `${WP_URL}/wp-json/wp/v2/posts?per_page=${perPage}&page=${page}&_embed=1`,
            { cache: 'no-store' },
        );
        if (!res.ok) return { posts: [], total: 0, totalPages: 0 };
        const posts: WpPost[] = await res.json();
        const total = parseInt(res.headers.get('X-WP-Total') ?? '0', 10);
        const totalPages = parseInt(res.headers.get('X-WP-TotalPages') ?? '1', 10);
        return { posts, total, totalPages };
    } catch {
        return { posts: [], total: 0, totalPages: 0 };
    }
}

export default async function ArticlesPage({
    searchParams,
}: {
    searchParams: Promise<{ page?: string }>;
}) {
    const params = await searchParams;
    const page = Math.max(1, parseInt(params.page ?? '1', 10));
    const { posts, totalPages } = await fetchPosts(page);

    return (
        <div className="min-h-screen flex flex-col" style={{ background: 'var(--bg)', color: 'var(--text)' }}>
            <SiteHeader />

            <main className="flex-1 pt-28 pb-20">
                <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

                    {/* Page header */}
                    <div className="mb-12">
                        <div
                            className="inline-block text-xs font-black uppercase tracking-widest px-4 py-2 rounded-full border-2 mb-4"
                            style={{ borderColor: 'var(--brand)', color: 'var(--brand)', background: 'var(--brand-bg)' }}
                        >
                            Stories
                        </div>
                        <h1 className="text-4xl sm:text-5xl font-black uppercase tracking-tight leading-none mb-4">
                            Members &amp; Partners Stories
                        </h1>
                        <p className="text-lg font-medium max-w-2xl" style={{ color: 'var(--text-2)' }}>
                            Updates, insights, and conversations from Black Professionals UK and our community partners.
                        </p>
                    </div>

                    {/* Articles grid */}
                    {posts.length === 0 ? (
                        <p style={{ color: 'var(--text-3)' }}>No articles found.</p>
                    ) : (
                        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                            {posts.map(post => {
                                const title = decodeHtml(post.title.rendered);
                                const excerpt = decodeHtml(post.excerpt.rendered).replace(/…$/, '').trim();
                                const image = post._embedded?.['wp:featuredmedia']?.[0];
                                const category = post._embedded?.['wp:term']?.[0]?.[0]?.name ?? 'Article';
                                const date = formatDate(post.date);

                                return (
                                    <article key={post.id} className="flex flex-col group">
                                        <Link
                                            href={`/articles/${post.slug}`}
                                            className="block w-full aspect-[4/3] rounded-2xl border-2 border-black overflow-hidden relative mb-5"
                                            style={{
                                                background: 'var(--surface)',
                                                boxShadow: '4px 4px 0 0 #000',
                                            }}
                                        >
                                            <div
                                                className="absolute top-3 left-3 text-xs font-black uppercase tracking-widest px-3 py-1 rounded-full border-2 border-black z-10"
                                                style={{ background: '#fff', color: '#000' }}
                                            >
                                                {category}
                                            </div>
                                            {image?.source_url ? (
                                                /* eslint-disable-next-line @next/next/no-img-element */
                                                <img
                                                    src={image.source_url}
                                                    alt={image.alt_text || title}
                                                    className="w-full h-full object-cover object-top grayscale group-hover:grayscale-0 group-hover:scale-105 transition-all duration-500"
                                                />
                                            ) : (
                                                <div className="w-full h-full flex items-end p-6" style={{ background: 'var(--hp-dark, #001478)' }}>
                                                    <span className="font-black text-4xl leading-none uppercase" style={{ color: 'rgba(255,255,255,0.3)' }}>BPU</span>
                                                </div>
                                            )}
                                        </Link>

                                        <p className="text-xs font-semibold uppercase tracking-widest mb-2" style={{ color: 'var(--text-3)' }}>
                                            {date}
                                        </p>
                                        <h2 className="font-black text-xl leading-tight mb-2 group-hover:opacity-70 transition-opacity">
                                            <Link href={`/articles/${post.slug}`}>{title}</Link>
                                        </h2>
                                        {excerpt && (
                                            <p className="text-sm mb-4 line-clamp-2 flex-grow" style={{ color: 'var(--text-2)' }}>
                                                {excerpt}
                                            </p>
                                        )}
                                        <Link
                                            href={`/articles/${post.slug}`}
                                            className="font-bold uppercase text-sm border-b-2 w-max hover:opacity-60 transition-opacity mt-auto"
                                            style={{ borderColor: 'currentColor' }}
                                        >
                                            Read More →
                                        </Link>
                                    </article>
                                );
                            })}
                        </div>
                    )}

                    {/* Pagination */}
                    {totalPages > 1 && (
                        <div className="flex justify-center gap-3 mt-16">
                            {page > 1 && (
                                <Link
                                    href={`/articles?page=${page - 1}`}
                                    className="px-5 py-2.5 font-black uppercase text-sm border-2 rounded-xl hover:opacity-70 transition-opacity"
                                    style={{ borderColor: 'var(--border)' }}
                                >
                                    ← Newer
                                </Link>
                            )}
                            <span
                                className="px-5 py-2.5 text-sm font-semibold"
                                style={{ color: 'var(--text-2)' }}
                            >
                                Page {page} of {totalPages}
                            </span>
                            {page < totalPages && (
                                <Link
                                    href={`/articles?page=${page + 1}`}
                                    className="px-5 py-2.5 font-black uppercase text-sm border-2 rounded-xl hover:opacity-70 transition-opacity"
                                    style={{ borderColor: 'var(--border)' }}
                                >
                                    Older →
                                </Link>
                            )}
                        </div>
                    )}
                </div>
            </main>

            <SiteFooter />
        </div>
    );
}
