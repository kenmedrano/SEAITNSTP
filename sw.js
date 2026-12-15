/**
 * SEAIT NSTP — Root Progressive Web App Service Worker
 * Provides root-scope PWA installability on login.php, app/instructor/*, and app/student/*
 */

const CACHE_NAME = 'seait-nstp-shell-v16';
const SHELL_ASSETS = [
    './assets/css/style.css',
    './assets/js/main.js',
    './assets/js/qr_helper.js',
    './assets/images/seait_logo.png',
    './assets/images/crimson_bg.jpg',
    './assets/vendor/html5-qrcode.min.js',
    './assets/vendor/qrcode.min.js'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(SHELL_ASSETS).catch(() => {});
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.map((k) => (k !== CACHE_NAME ? caches.delete(k) : null)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;
    event.respondWith(
        fetch(event.request).catch(() => caches.match(event.request))
    );
});
