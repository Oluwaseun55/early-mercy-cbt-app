const SHELL_CACHE = 'emc-shell-v1';
const EXAM_CACHE = 'emc-exam-v1';
const SHELL_ASSETS = [
  'css/theme.css',
  'vendor/bootstrap/bootstrap.min.css',
  'images/icons.svg',
  'images/logo.svg',
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(SHELL_CACHE).then(cache =>
      cache.addAll(SHELL_ASSETS.map(path => new URL(path, self.registration.scope)))
    )
  );
  self.skipWaiting();
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(
      keys.filter(key => key.startsWith('emc-') && ![SHELL_CACHE, EXAM_CACHE].includes(key)).map(key => caches.delete(key))
    )).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const request = event.request;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  if (request.method === 'POST' && url.pathname.endsWith('/student/logout')) {
    event.waitUntil(caches.delete(EXAM_CACHE));
    return;
  }
  if (request.method !== 'GET') return;

  if (request.mode === 'navigate') {
    const examFallback = async () => {
      const cachedExamPage = await caches.open(EXAM_CACHE).then(cache => cache.match(request));
      if (cachedExamPage) return cachedExamPage;
      return Response.error();
    };
    event.respondWith(fetch(request).then(response => response.ok ? response : examFallback()).catch(examFallback));
    return;
  }

  const shellAsset = SHELL_ASSETS.some(path => url.pathname === new URL(path, self.registration.scope).pathname);
  if (shellAsset) {
    event.respondWith(caches.open(SHELL_CACHE).then(async cache => {
      const cached = await cache.match(request);
      const network = fetch(request).then(response => {
        if (response.ok) cache.put(request, response.clone());
        return response;
      }).catch(() => cached);
      return cached || network;
    }));
  }
});
