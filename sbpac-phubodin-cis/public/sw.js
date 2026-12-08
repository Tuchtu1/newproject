/* Service Worker — caches the app shell so /field-offline works in no-signal zones (Moo 4–6) */
/* v3: ไฟล์ CSS/JS แคชตาม URL เต็ม (รวม ?v=) — ไฟล์ใหม่ไม่ถูกบังด้วยของเก่าอีก */
const VERSION = "sbpac-cis-v15";
const SCOPE = self.registration.scope; // e.g. http://host/.../public/
const SHELL = [
  "field-offline",
  "assets/css/app.css",
  "assets/js/app.js",
  "assets/js/offline-survey.js",
  "assets/vendor/alpine/alpine.min.js",
  "assets/vendor/fonts/fonts.css",
  "assets/vendor/fonts/plex/ibm-plex-sans-thai-thai-400-normal.woff2",
  "assets/vendor/fonts/plex/ibm-plex-sans-thai-thai-500-normal.woff2",
  "assets/vendor/fonts/plex/ibm-plex-sans-thai-thai-600-normal.woff2",
  "assets/vendor/fonts/plex/ibm-plex-sans-thai-latin-400-normal.woff2",
  "assets/img/emblem.svg",
  "manifest.json",
].map((p) => new URL(p, SCOPE).href);

self.addEventListener("install", (e) => {
  e.waitUntil(
    caches.open(VERSION).then((c) => Promise.all(SHELL.map((u) => c.add(new Request(u, { credentials: "same-origin" })).catch(() => null))))
  );
  self.skipWaiting();
});

self.addEventListener("activate", (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))));
  self.clients.claim();
});

self.addEventListener("fetch", (e) => {
  const req = e.request;
  if (req.method !== "GET" || !req.url.startsWith(SCOPE)) return;
  const url = new URL(req.url);

  // static assets: แคชตาม URL เต็ม (รวม ?v=filemtime) → เมื่อไฟล์บนเซิร์ฟเวอร์เปลี่ยน URL จะเปลี่ยนและโหลดใหม่ทันที
  // ออฟไลน์ค่อยใช้สำเนาเดิมที่ชื่อไฟล์ตรงกัน (ไม่สนใจ ?v=)
  if (url.pathname.includes("/assets/") || url.pathname.includes("/uploads/branding/")) {
    e.respondWith(
      caches.open(VERSION).then(async (c) => {
        const hit = await c.match(req);
        if (hit) return hit;
        try {
          const res = await fetch(req);
          if (res.ok) {
            await c.put(req, res.clone());
            // ลบสำเนาเวอร์ชันเก่าของไฟล์เดียวกัน
            (await c.keys()).forEach((k) => { const ku = new URL(k.url); if (ku.pathname === url.pathname && k.url !== req.url) c.delete(k); });
          }
          return res;
        } catch (err) {
          return (await c.match(req, { ignoreSearch: true })) || Response.error();
        }
      })
    );
    return;
  }

  // the field page: network-first, fall back to the cached copy when offline
  if (req.mode === "navigate" && url.pathname.endsWith("/field-offline")) {
    e.respondWith(
      fetch(req).then((res) => {
        if (res.ok && !res.redirected) caches.open(VERSION).then((c) => c.put(url.origin + url.pathname, res.clone()));
        return res;
      }).catch(() => caches.match(url.origin + url.pathname))
    );
    return;
  }

  // any other page while offline → send the officer to the offline survey
  if (req.mode === "navigate") {
    e.respondWith(fetch(req).catch(() => caches.match(new URL("field-offline", SCOPE).href)));
  }
});
