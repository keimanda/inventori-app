const CACHE_NAME = 'stockify-pos-v1';

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    event.respondWith(
        fetch(event.request).catch(() => {
            return new Response(
                '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline - Stockify POS</title></head><body style="font-family:sans-serif;text-align:center;padding:48px 20px;background:#f4f7fc;color:#17243d;"><h2>Sedang Offline</h2><p>Periksa koneksi internet Anda lalu muat ulang halaman.</p><button onclick="location.reload()" style="padding:10px 20px;background:#3478f6;color:#fff;border:none;border-radius:10px;font-weight:bold;">Muat Ulang</button></body></html>',
                { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
            );
        })
    );
});