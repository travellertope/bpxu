const CACHE_VERSION = 'v1';
const BPU_CACHE    = `bpu-shell-${CACHE_VERSION}`;
const PAIRED_CACHE = `paired-shell-${CACHE_VERSION}`;

const BPU_SHELL = [
  '/',
  '/dashboard',
  '/manifest.json',
  '/icons/bpu-192.png',
  '/icons/bpu-512.png',
  '/apple-touch-icon.png',
  '/images/bpu-logo.png',
  '/favicon.ico',
];

const PAIRED_SHELL = [
  '/paired',
  '/paired/dashboard',
  '/paired-manifest.json',
  '/icons/paired-192.png',
  '/icons/paired-512.png',
];

self.addEventListener('install', e => {
  e.waitUntil(
    Promise.all([
      caches.open(BPU_CACHE).then(c => c.addAll(BPU_SHELL).catch(() => {})),
      caches.open(PAIRED_CACHE).then(c => c.addAll(PAIRED_SHELL).catch(() => {})),
    ]).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', e => {
  e.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys
          .filter(k => k !== BPU_CACHE && k !== PAIRED_CACHE)
          .map(k => caches.delete(k))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', e => {
  const { request } = e;
  const url = new URL(request.url);

  // Only handle same-origin GET requests; skip API and Next.js internals
  if (
    request.method !== 'GET' ||
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/_next/')
  ) return;

  const cacheName = url.pathname.startsWith('/paired') ? PAIRED_CACHE : BPU_CACHE;

  e.respondWith(
    caches.match(request).then(cached => {
      const network = fetch(request).then(res => {
        if (res.ok && res.type === 'basic') {
          const clone = res.clone();
          caches.open(cacheName).then(c => c.put(request, clone));
        }
        return res;
      });
      return cached || network;
    })
  );
});
