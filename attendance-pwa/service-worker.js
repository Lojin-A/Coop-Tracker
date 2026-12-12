// Minimal service worker: caches the app shell (HTML/CSS/JS) so the page
// still loads when offline. It does NOT cache API responses — attendance
// data always comes fresh from the network, since offline check-in/out
// would need a sync queue, which isn't something the course has covered.
const CACHE_NAME = "attendance-shell-v2";
const SHELL_FILES = [
  "./index.html",
  "./css/style.css",
  "./js/app.js",
  "./manifest.json",
  "./icons/icon-192.png",
  "./icons/icon-512.png",
];

self.addEventListener("install", (event) => {
  // Take over immediately instead of waiting for every open tab/window to
  // close first — otherwise a code update doesn't actually apply until the
  // installed app has been fully closed and reopened, sometimes twice.
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL_FILES))
  );
});

self.addEventListener("activate", (event) => {
  event.waitUntil(
    Promise.all([
      caches.keys().then((keys) =>
        Promise.all(
          keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
        )
      ),
      self.clients.claim(),
    ])
  );
});

self.addEventListener("fetch", (event) => {
  const url = new URL(event.request.url);

  // Never intercept API calls — only the static shell files above.
  if (url.pathname.startsWith("/api")) {
    return;
  }

  // A navigation (typing the URL, reloading) requests "/", not "/index.html",
  // so match it to the cached shell page explicitly instead of by exact URL.
  if (event.request.mode === "navigate") {
    event.respondWith(
      caches.match("./index.html").then((cached) => cached || fetch(event.request))
    );
    return;
  }

  event.respondWith(
    caches.match(event.request).then((cached) => cached || fetch(event.request))
  );
});
