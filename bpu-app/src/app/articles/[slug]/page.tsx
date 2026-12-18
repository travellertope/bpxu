import { notFound } from 'next/navigation';
import Link from 'next/link';
import SiteHeader from '@/components/SiteHeader';
import SiteFooter from '@/components/SiteFooter';

const WP_URL = process.env.NEXT_PUBLIC_WP_URL || 'https://blackprofessionals.uk';

interface WpPost {
    id: number;
    slug: string;
    date: string;
    title: { rendered: string };
    content: { rendered: string };
    excerpt: { rendered: string };
    _embedded?: {
        'wp:featuredmedia'?: Array<{
            source_url: string;
            alt_text?: string;
            media_details?: { width?: number; height?: number };
        }>;
        'wp:term'?: Array<Array<{ id: number; name: string; slug: string }>>;
        author?: Array<{ name: string; avatar_urls?: Record<string, string> }>;
    };
}

function decodeHtml(html: string): string {
    return html
        .replace(/&amp;/g, '&')
        .replace(/&#8217;/g, "'")
        .replace(/&#8216;/g, "'")
        .replace(/&#8211;/g, '–')
        .replace(/&#8212;/g, '—')
        .replace(/&#8220;/g, '"')
        .replace(/&#8221;/g, '"')
        .replace(/&ldquo;/g, '"')
        .replace(/&rdquo;/g, '"')
        .replace(/&lsquo;/g, "'")
        .replace(/&rsquo;/g, "'")
        .replace(/&nbsp;/g, ' ')
        .replace(/<[^>]+>/g, '');
}

function formatDate(iso: string): string {
    try {
        return new Date(iso).toLocaleDateString('en-GB', {
            day: 'numeric', month: 'long', year: 'numeric',
        });
    } catch {
        return iso;
    }
}

async function fetchPostBySlug(slug: string): Promise<WpPost | null> {
    try {
        const res = await fetch(
            `${WP_URL}/wp-json/wp/v2/posts?slug=${encodeURIComponent(slug)}&_embed=1`,
            { cache: 'no-store' },
        );
        if (!res.ok) return null;
        const posts: WpPost[] = await res.json();
        return posts[0] ?? null;
    } catch {
        return null;
    }
}

export async function generateMetadata({ params }: { params: Promise<{ slug: string }> }) {
    const { slug } = await params;
    const post = await fetchPostBySlug(slug);
    if (!post) return { title: 'Article not found | BPU' };
    const title = decodeHtml(post.title.rendered);
    const description = decodeHtml(post.excerpt.rendered).replace(/…$/, '').trim();
    const image = post._embedded?.['wp:featuredmedia']?.[0]?.source_url;
    return {
        title: `${title} | BPU`,
        description: description.slice(0, 160),
        openGraph: image ? { images: [{ url: image }] } : undefined,
    };
}

export default async function ArticlePage({ params }: { params: Promise<{ slug: string }> }) {
    const { slug } = await params;
    // eslint-disable-next-line @typescript-eslint/no-non-null-assertion
    const post = (await fetchPostBySlug(slug))!;
    if (!post) notFound();

    const title = decodeHtml(post.title.rendered);
    const image = post._embedded?.['wp:featuredmedia']?.[0];
    const categories = post._embedded?.['wp:term']?.[0] ?? [];
    const author = post._embedded?.author?.[0];
    const publishDate = formatDate(post.date);

    return (
        <div className="min-h-screen flex flex-col" style={{ background: 'var(--bg)', color: 'var(--text)' }}>
            <SiteHeader />

            <main className="flex-1 pt-24 pb-20">

                {/* ── Hero image ── */}
                {image?.source_url && (
                    <div className="w-full" style={{ maxHeight: 480, overflow: 'hidden' }}>
                        {/* eslint-disable-next-line @next/next/no-img-element */}
                        <img
                            src={image.source_url}
                            alt={image.alt_text || title}
                            className="w-full object-cover object-top"
                            style={{ maxHeight: 480 }}
                        />
                    </div>
                )}

                <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

                    {/* Back link */}
                    <div className="mt-8 mb-6">
                        <Link
                            href="/articles"
                            className="inline-flex items-center gap-1.5 text-sm font-medium hover:underline"
                            style={{ color: 'var(--text-2)' }}
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                                <path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>
                            </svg>
                            Members &amp; Partners Stories
                        </Link>
                    </div>

                    {/* Category tags */}
                    {categories.length > 0 && (
                        <div className="flex flex-wrap gap-2 mb-4">
                            {categories.map(cat => (
                                <span
                                    key={cat.id}
                                    className="text-xs font-black uppercase tracking-widest px-3 py-1 rounded-full border-2"
                                    style={{
                                        borderColor: 'var(--brand)',
                                        color: 'var(--brand)',
                                        background: 'var(--brand-bg)',
                                    }}
                                >
                                    {cat.name}
                                </span>
                            ))}
                        </div>
                    )}

                    {/* Title */}
                    <h1 className="font-black uppercase tracking-tight leading-tight mb-6" style={{ fontSize: 'clamp(2rem, 5vw, 3rem)' }}>
                        {title}
                    </h1>

                    {/* Meta row: author + date */}
                    <div className="flex items-center gap-3 mb-10 pb-8" style={{ borderBottom: '2px solid var(--border)' }}>
                        {author?.avatar_urls?.['48'] && (
                            /* eslint-disable-next-line @next/next/no-img-element */
                            <img
                                src={author.avatar_urls['48']}
                                alt={author.name}
                                width={36}
                                height={36}
                                className="rounded-full border-2"
                                style={{ borderColor: 'var(--border)' }}
                            />
                        )}
                        <div className="text-sm" style={{ color: 'var(--text-2)' }}>
                            {author?.name && <span className="font-semibold">{author.name} · </span>}
                            {publishDate}
                        </div>
                    </div>

                    {/* Article body */}
                    <div
                        className="article-body"
                        dangerouslySetInnerHTML={{ __html: post.content.rendered }}
                    />

                    {/* ── Share / Back footer ── */}
                    <div className="mt-16 pt-8 flex flex-wrap gap-4 items-center justify-between" style={{ borderTop: '2px solid var(--border)' }}>
                        <Link
                            href="/articles"
                            className="inline-flex items-center gap-2 font-black uppercase text-sm border-b-2 hover:opacity-70 transition-opacity"
                            style={{ borderColor: 'currentColor' }}
                        >
                            ← More stories
                        </Link>
                        <button
                            id="share-btn"
                            className="inline-flex items-center gap-2 font-black uppercase text-sm border-b-2 hover:opacity-70 transition-opacity"
                            style={{ borderColor: 'currentColor' }}
                        >
                            Share this article
                        </button>
                    </div>
                    <script dangerouslySetInnerHTML={{ __html: `
                        document.getElementById('share-btn')?.addEventListener('click', function() {
                            if (navigator.share) {
                                navigator.share({ title: document.title, url: window.location.href });
                            } else {
                                navigator.clipboard?.writeText(window.location.href).then(function() {
                                    var btn = document.getElementById('share-btn');
                                    if (btn) { btn.textContent = 'Link copied!'; setTimeout(function(){ btn.textContent = 'Share this article'; }, 2000); }
                                });
                            }
                        });
                    ` }} />
                </div>
            </main>

            <SiteFooter />

            {/* Article body prose styles */}
            <style>{`
                .article-body { font-size: 1.0625rem; line-height: 1.8; }
                .article-body p  { margin-bottom: 1.4em; }
                .article-body h2 { font-size: 1.5rem; font-weight: 900; text-transform: uppercase; letter-spacing: -0.02em; margin: 2em 0 0.6em; }
                .article-body h3 { font-size: 1.2rem; font-weight: 800; margin: 1.6em 0 0.4em; }
                .article-body a  { color: var(--brand); text-decoration: underline; }
                .article-body a:hover { opacity: 0.75; }
                .article-body blockquote {
                    margin: 2em 0; padding: 1.2em 1.5em;
                    border-left: 4px solid var(--brand);
                    background: var(--surface);
                    font-style: italic;
                    border-radius: 0 8px 8px 0;
                }
                .article-body img { max-width: 100%; border-radius: 8px; margin: 1.5em 0; }
                .article-body ul, .article-body ol { margin: 1em 0 1.4em 1.5em; }
                .article-body li { margin-bottom: 0.4em; }
                .article-body figure { margin: 1.5em 0; }
                .article-body figcaption { font-size: 0.85rem; color: var(--text-3); text-align: center; margin-top: 0.5em; }
                .article-body .wp-block-image, .article-body .aligncenter { text-align: center; }
                .article-body .wp-block-pullquote { border-left: none; border-top: 4px solid var(--brand); border-bottom: 4px solid var(--brand); text-align: center; padding: 1.5em; }
                .article-body iframe { max-width: 100%; border-radius: 8px; }
            `}</style>
        </div>
    );
}
