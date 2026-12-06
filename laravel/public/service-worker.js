/**
 * SmartEdge Tech Academy — Production Progressive Web App Service Worker
 * Version: smartedge-pwa-v3
 */

const CACHE_NAME = 'smartedge-pwa-v3';
const STATIC_ASSETS = [
  '/offline.html',
  '/manifest.webmanifest',
  '/assets/images/smartedge-logo.png',
  '/assets/images/campus-exterior.webp'
];

// Public informational pages eligible for offline fallback caching
const PUBLIC_CACHEABLE_PATHS = new Set([
  '/',
  '/programs',
  '/courses',
  '/policies',
  '/contact',
  '/portals'
]);

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => {
      return cache.addAll(STATIC_ASSETS).catch((err) => {
        console.warn('[SmartEdge PWA] Precache notice:', err);
      });
    })
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => {
      return Promise.all(
        keys
          .filter((key) => key !== CACHE_NAME)
          .map((key) => caches.delete(key))
      );
    })
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.includes('@vite') || url.pathname.includes('__vite') || url.port === '5173') return;

  // Never intercept API, auth, portal workspaces, status lookups, or binary file downloads
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/storage/') ||
    url.pathname.startsWith('/admissions') ||
    url.pathname.startsWith('/track') ||
    url.pathname.startsWith('/student') ||
    url.pathname.startsWith('/instructor') ||
    url.pathname.startsWith('/workspace') ||
    url.pathname.startsWith('/dashboard') ||
    url.pathname.startsWith('/super-admin') ||
    url.pathname.startsWith('/academy-director') ||
    url.pathname.startsWith('/finance') ||
    url.pathname.startsWith('/department') ||
    url.pathname.startsWith('/lms') ||
    url.pathname.startsWith('/receipt') ||
    url.pathname.startsWith('/verify') ||
    url.pathname.startsWith('/login') ||
    url.pathname.startsWith('/logout') ||
    url.pathname.startsWith('/forgot-password') ||
    url.pathname.startsWith('/reset-password') ||
    url.pathname.startsWith('/change-password') ||
    url.pathname.startsWith('/mfa-challenge') ||
    url.pathname.includes('/download')
  ) {
    return;
  }

  // 1. Public informational page navigation -> Network-First with Offline Fallback
  if (request.mode === 'navigate' && PUBLIC_CACHEABLE_PATHS.has(url.pathname)) {
    event.respondWith(
      fetch(request)
        .then((response) => {
          if (response && response.status === 200) {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
          }
          return response;
        })
        .catch(() => {
          return caches.match(request).then((cachedResponse) => {
            return cachedResponse || caches.match('/offline.html');
          });
        })
    );
    return;
  }

  // 2. Immutable / Static assets -> Stale-While-Revalidate
  const isStaticAsset =
    url.pathname.startsWith('/assets/') ||
    url.pathname.startsWith('/build/') ||
    url.pathname.endsWith('.css') ||
    url.pathname.endsWith('.js') ||
    url.pathname.endsWith('.webp') ||
    url.pathname.endsWith('.png') ||
    url.pathname.endsWith('.jpg') ||
    url.pathname.endsWith('.woff2');

  if (isStaticAsset) {
    event.respondWith(
      caches.match(request).then((cachedResponse) => {
        const fetchPromise = fetch(request)
          .then((networkResponse) => {
            if (networkResponse && networkResponse.status === 200) {
              const clone = networkResponse.clone();
              caches.open(CACHE_NAME).then((cache) => cache.put(request, clone));
            }
            return networkResponse;
          })
          .catch(() => cachedResponse);

        return cachedResponse || fetchPromise;
      })
    );
  }
});
