/* SBPAC × Phubodin CIS — shared client runtime */
(function () {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const App = {
    url(path = "") {
      return window.APP.base + String(path).replace(/^\//, "");
    },

    csrf() {
      return {
        name: $('meta[name="csrf-name"]')?.content,
        hash: $('meta[name="csrf-hash"]')?.content,
      };
    },

    async api(path, opts = {}) {
      const headers = Object.assign({ "X-Requested-With": "XMLHttpRequest", Accept: "application/json" }, opts.headers || {});
      if (opts.method && opts.method !== "GET") headers["X-CSRF-TOKEN"] = App.csrf().hash;
      if (opts.json !== undefined) {
        headers["Content-Type"] = "application/json";
        opts.body = JSON.stringify(opts.json);
      }
      const res = await fetch(App.url(path), Object.assign({}, opts, { headers, credentials: "same-origin" }));
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.error || data.message || "เกิดข้อผิดพลาด (" + res.status + ")");
      return data;
    },

    /* จำนวนแบบสำรวจที่ค้างซิงก์ในเครื่องนี้ (IndexedDB ของโหมดออฟไลน์) */
    offlineCount() {
      return new Promise((resolve) => {
        if (!window.indexedDB) return resolve(0);
        const req = indexedDB.open("sbpac_offline_cis", 1);
        req.onupgradeneeded = (e) => { const db = e.target.result; if (!db.objectStoreNames.contains("pending_surveys")) db.createObjectStore("pending_surveys", { keyPath: "local_uuid" }); };
        req.onerror = () => resolve(0);
        req.onsuccess = () => {
          try { const c = req.result.transaction("pending_surveys", "readonly").objectStore("pending_surveys").count(); c.onsuccess = () => resolve(c.result); c.onerror = () => resolve(0); }
          catch (_e) { resolve(0); }
        };
      });
    },

    nf(n, d = 0) {
      return Number(n || 0).toLocaleString("th-TH", { minimumFractionDigits: d, maximumFractionDigits: d });
    },

    /* ---------- theme / layout ---------- */
    isDark() {
      return document.documentElement.classList.contains("dark");
    },
    toggleTheme() {
      App.setUI({ mode: App.isDark() ? "light" : "dark" });
    },

    /* ---------- ธีมที่ผู้ใช้ปรับเอง (เก็บในเครื่องนี้) ---------- */
    /* ค่าตั้งต้นมาจากองค์กร (ผู้ดูแลเลือก) — ผู้ใช้เก็บเฉพาะค่าที่ตนเปลี่ยนเอง ใน 'ui-pref'
       จึงเห็นชุดดีไซน์ใหม่ทันทีเมื่อผู้ดูแลเปลี่ยน */
    org() {
      return window.UI_ORG || { preset: "civic", motion: "subtle", lock: false, bar: "brand", defaults: { mode: "auto", accent: "navy", custom: "#1f3c88", tone: "warm", side: "brand", radius: "normal", size: "md", motion: "" } };
    },
    getPref() {
      let p = {};
      try { p = JSON.parse(localStorage.getItem("ui-pref") || "{}"); } catch (e) {}
      if (!p.mode && localStorage.getItem("theme")) p.mode = localStorage.getItem("theme");
      if (App.org().lock) p = { mode: p.mode, motion: p.motion };
      return p;
    },
    getUI() {
      const u = Object.assign({}, App.org().defaults);
      Object.entries(App.getPref()).forEach(([k, v]) => { if (v) u[k] = v; });
      return u;
    },
    applyUI(u) {
      const d = document.documentElement;
      const wasDark = d.classList.contains("dark");
      const prevSig = (wasDark ? "d" : "l") + (d.dataset.tone || "warm");
      const dark = u.mode === "dark" || (u.mode === "auto" && matchMedia("(prefers-color-scheme: dark)").matches);
      d.classList.toggle("dark", dark);
      d.dataset.accent = u.accent; d.dataset.tone = u.tone; d.dataset.side = u.side; d.dataset.radius = u.radius; d.dataset.size = u.size;
      const om = App.org().motion;
      d.dataset.motion = u.motion === "off" || (om !== "off" && matchMedia("(prefers-reduced-motion: reduce)").matches) ? "off" : om;
      if (u.accent === "custom" && /^#[0-9a-f]{6}$/i.test(u.custom)) {
        d.style.setProperty("--accent-base", u.custom);
        d.style.setProperty("--ink-custom", App.inkFor(u.custom));
        d.dataset.ink = App.inkFor(u.custom) === "#ffffff" ? "light" : "dark";
      } else {
        d.style.removeProperty("--accent-base");
        d.style.removeProperty("--ink-custom");
        delete d.dataset.ink;
      }
      const meta = document.querySelector('meta[name="theme-color"]:not([media])');
      if (meta) meta.content = getComputedStyle(d).getPropertyValue("--bg").trim();
      // วาดกราฟ/แผนที่ใหม่เฉพาะเมื่อโหมดหรือโทนพื้นหลังเปลี่ยน (สีหลักไม่กระทบกราฟ) — ลดอาการหน้าค้าง
      if ((dark ? "d" : "l") + u.tone === prevSig) return;

      clearTimeout(App._tc);
      App._tc = setTimeout(() => document.dispatchEvent(new CustomEvent("themechange", { detail: { dark, changed: dark !== wasDark } })), 120);
    },
    setUI(patch) {
      const p = Object.assign(App.getPref(), patch);
      localStorage.setItem("ui-pref", JSON.stringify(p));
      if (p.mode) localStorage.setItem("theme", p.mode === "auto" ? "" : p.mode);
      const u = App.getUI();
      App.applyUI(u);
      return u;
    },
    /* สีพื้นอ่อนเกินไป → ใช้ตัวอักษรเข้มบนปุ่ม เพื่อให้ยังอ่านออก */
    inkFor(hex) {
      const n = parseInt(hex.slice(1), 16);
      const ch = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map((c) => { c /= 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); });
      const L = 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
      return (1.05 / (L + 0.05)) >= 4.5 ? "#ffffff" : "#111318";
    },
    toggleRail() {
      const on = document.documentElement.classList.toggle("rail");
      localStorage.setItem("rail", on ? "1" : "0");
      setTimeout(() => window.dispatchEvent(new Event("resize")), 320);
    },
    toggleWarRoom() {
      const on = document.documentElement.classList.toggle("warroom");
      if (on) {
        if (!App.isDark()) { App.toggleTheme(); App._wrLight = true; }
        document.documentElement.requestFullscreen?.().catch(() => {});
        App.toast("เข้าสู่โหมด War-Room — กด Esc หรือปุ่มด้านล่างเพื่อออก", "info");
      } else {
        if (App._wrLight) { App.toggleTheme(); App._wrLight = false; }
        if (document.fullscreenElement) document.exitFullscreen?.();
      }
      setTimeout(() => window.dispatchEvent(new Event("resize")), 350);
    },

    /* ---------- toast ---------- */
    toast(msg, type = "info", ms = 4200) {
      const wrap = $("#toasts");
      if (!wrap) return;
      const color = { success: "#0aac23", error: "#dc3c3d", info: "#d4af37", warn: "#fbb315" }[type] || "#d4af37";
      const el = document.createElement("div");
      el.className = "toast pointer-events-auto animate-fade-up";
      el.innerHTML = `<span class="mt-1 w-2.5 h-2.5 rounded-full shrink-0" style="background:${color};box-shadow:0 0 0 4px ${color}33"></span><div class="flex-1"></div>`;
      el.lastChild.textContent = msg;
      wrap.appendChild(el);
      setTimeout(() => {
        el.style.transition = "opacity .4s, transform .4s";
        el.style.opacity = "0";
        el.style.transform = "translateY(-8px)";
        setTimeout(() => el.remove(), 400);
      }, ms);
    },

    /* ---------- animated numbers ---------- */
    countUp(el) {
      const target = parseFloat(el.dataset.count);
      const dec = parseInt(el.dataset.dec || "0", 10);
      const suffix = el.dataset.suffix || "";
      const mo = App.motionLevel();
      const dur = mo === "off" ? 1 : parseInt(el.dataset.dur || (mo === "lively" ? "2000" : "1600"), 10);
      const start = performance.now();
      const ease = (t) => 1 - Math.pow(1 - t, 4);
      const tick = (now) => {
        const p = Math.min(1, (now - start) / dur);
        el.textContent = App.nf(target * ease(p), dec) + suffix;
        if (p < 1) requestAnimationFrame(tick);
      };
      requestAnimationFrame(tick);
    },

    /* scroll reveal + count up + progress bars when visible */
    observe(root = document) {
      const io = new IntersectionObserver(
        (entries) => {
          let k = 0;
          entries.forEach((e) => {
            if (!e.isIntersecting) return;
            const el = e.target;
            // ชิ้นที่โผล่พร้อมกันค่อย ๆ ปรากฏต่อกัน (stagger) แล้วล้างดีเลย์ เพื่อไม่ให้หน่วง hover
            if (el.classList.contains("reveal") && App.motionLevel() !== "off") {
              const delay = Math.min(k++, 8) * (App.motionLevel() === "lively" ? 90 : 70);
              if (delay) {
                el.style.transitionDelay = delay + "ms";
                setTimeout(() => { el.style.transitionDelay = ""; }, delay + 700);
              }
            }
            el.classList.add("in");
            if (el.dataset.count !== undefined) App.countUp(el);
            if (el.dataset.width !== undefined) el.style.width = el.dataset.width;
            if (el.dataset.height !== undefined) el.style.height = el.dataset.height;
            io.unobserve(el);
          });
        },
        { threshold: 0.12 }
      );
      $$(".reveal, [data-count], [data-width], [data-height]", root).forEach((el) => io.observe(el));
    },

    /* ---------- network status ---------- */
    renderNet() {
      $$(".net-pill").forEach((p) => {
        const on = navigator.onLine;
        p.innerHTML = on
          ? '<span class="live-dot inline-block w-2 h-2 rounded-full" style="background:#12a32b"></span> ออนไลน์'
          : '<span class="inline-block w-2 h-2 rounded-full" style="background:#dc3c3d"></span> ออฟไลน์';
      });
    },

    clock() {
      const el = $("#live-clock");
      if (!el) return;
      const f = () => {
        el.textContent = new Date().toLocaleString("th-TH", { dateStyle: "medium", timeStyle: "medium" });
      };
      f();
      setInterval(f, 1000);
    },
  };

  window.App = App;

  /* โหมด "ตามระบบ": เปลี่ยนตามเครื่องทันที */
  matchMedia("(prefers-color-scheme: dark)").addEventListener?.("change", () => { if (App.getUI().mode === "auto") App.applyUI(App.getUI()); });

  /* แผงปรับแต่งหน้าตา (Alpine) */
  window.themePanel = () => ({
    open: false,
    ui: App.getUI(),
    set(k, v) { this.ui = App.setUI({ [k]: v }); },
    pickCustom(v) { this.ui = App.setUI({ accent: "custom", custom: v }); },
    reset() { localStorage.removeItem("ui-pref"); localStorage.removeItem("ui"); localStorage.removeItem("theme"); this.ui = App.setUI({}); App.toast("คืนค่าตามที่ผู้ดูแลระบบกำหนดแล้ว", "success"); },
    locked: App.org().lock,
  });
  window.$q = $;
  window.$qa = $$;

  /* ---------- อนิเมชันระดับ "เต็มที่" (ผู้ดูแลเลือกใน ตั้งค่า → รูปแบบหน้าตา) ---------- */
  App.motionLevel = () => document.documentElement.dataset.motion || "subtle";
  App.initMotion = () => {
    const d = document.documentElement;
    // ลำดับเมนูสำหรับอนิเมชันเลื่อนเข้า
    $$("#sidebar .nav-link").forEach((a, i) => a.style.setProperty("--i", i));
    if (App.motionLevel() !== "lively") return;

    // ระลอกคลื่นเมื่อกดปุ่ม
    document.addEventListener("pointerdown", (e) => {
      const t = e.target.closest(".btn,.btn-primary,.btn-ghost,.btn-gold,.btn-forest,.chip,.nav-link,.bottom-link,.lg-item,.tp-opt");
      if (!t || App.motionLevel() !== "lively") return;
      const r = t.getBoundingClientRect(), size = Math.max(r.width, r.height) * 2.2;
      const s = document.createElement("span");
      s.className = "ripple";
      s.style.cssText = `width:${size}px;height:${size}px;left:${e.clientX - r.left - size / 2}px;top:${e.clientY - r.top - size / 2}px`;
      t.appendChild(s);
      setTimeout(() => t.contains(s) && t.removeChild(s), 650);
    }, { passive: true });

    // เปลี่ยนหน้าแบบเฟด
    document.addEventListener("click", (e) => {
      const a = e.target.closest("a[href]");
      if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      if (a.target && a.target !== "_self") return;
      if (a.hasAttribute("download") || a.dataset.noFade !== undefined) return;
      const url = new URL(a.href, location.href);
      if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
      if (/export|csv|print|logout|\.(pdf|xlsx?|zip)$/i.test(url.pathname + url.search)) return;
      e.preventDefault();
      d.classList.add("leaving", "navigating"); // + หน้าโหลด (partials/page_loader)
      setTimeout(() => { location.href = a.href; }, 180);
      setTimeout(() => d.classList.toggle("leaving", false), 1500);
    });
    window.addEventListener("pageshow", (e) => { if (e.persisted) d.classList.remove("leaving", "navigating"); });

    // แถบความคืบหน้าการเลื่อน + ปุ่มกลับขึ้นบน
    const bar = document.createElement("div");
    bar.id = "scroll-progress";
    const top = document.createElement("button");
    top.id = "to-top"; top.type = "button"; top.setAttribute("aria-label", "กลับขึ้นด้านบน");
    top.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><path d="m18 15-6-6-6 6"/></svg>';
    top.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
    document.body.append(bar, top);
    let raf = 0;
    const onScroll = () => {
      raf = 0;
      const h = document.documentElement.scrollHeight - innerHeight;
      bar.style.setProperty("--p", h > 0 ? Math.min(1, scrollY / h) : 0);
      top.classList.toggle("show", scrollY > 600);
    };
    window.addEventListener("scroll", () => { if (!raf) raf = requestAnimationFrame(onScroll); }, { passive: true });
    onScroll();
  };

  /* ---------- คอลัมน์ที่ผู้ดูแลซ่อน (ตั้งค่า → การแสดงผล) ----------
     หัวตาราง <th data-col data-off> ถูกซ่อนด้วย CSS · ที่นี่ซ่อนช่องในแถวตามตำแหน่งเดียวกัน
     นับ colspan (แถวรวมที่ผสานช่อง จะลด colspan แทนการซ่อน) และเฝ้าแถวที่ Alpine วาดใหม่ */
  /** บ้านเลขที่: “80/ม.4” → “80 ม.4” (คง / ไว้เฉพาะเลขแบบ 80/1) */
  App.houseNo = (no) => String(no ?? "").replace(/\s*\/\s*(ม\.\s*\d+)\s*$/u, " $1").trim();

  App.hideCols = () => {
    document.querySelectorAll("table[data-tbl]").forEach((t) => {
      const head = t.tHead && t.tHead.rows[0];
      if (!head) return;
      const off = new Set();
      let pos = 0;
      [...head.cells].forEach((th) => {
        const span = th.colSpan || 1;
        if (th.hasAttribute("data-off")) for (let i = 0; i < span; i++) off.add(pos + i);
        pos += span;
      });
      if (!off.size) return;
      const fix = () => {
        [...t.querySelectorAll(":scope > tbody > tr, :scope > tfoot > tr")].forEach((tr) => {
          let p = 0;
          [...tr.cells].forEach((td) => {
            const span = +(td.dataset.span || td.colSpan || 1);
            let hit = 0;
            for (let i = 0; i < span; i++) if (off.has(p + i)) hit++;
            if (span === 1) td.toggleAttribute("data-off", hit === 1);
            else if (hit) { td.dataset.span = span; td.colSpan = Math.max(1, span - hit); if (hit === span) td.setAttribute("data-off", ""); }
            p += span;
          });
        });
      };
      fix();
      new MutationObserver(fix).observe(t, { childList: true, subtree: true });
    });
    // ผู้ดูแล: บอกว่าหน้านี้มีส่วนที่ซ่อนไว้
    const note = document.getElementById("admin-hidden-note");
    if (note) {
      const n = new Set([...document.querySelectorAll("[data-hide][data-off], th[data-col][data-off]")].map((e) => e.dataset.hide || e.dataset.col)).size;
      if (n) { note.querySelector("b").textContent = n; note.hidden = false; }
    }
  };

  /* ---------- จัดหน้าอัตโนมัติ เมื่อส่วน/กราฟถูกซ่อนหรือมีจำนวนน้อย ----------
     1) กล่องที่ทุกอย่างข้างในถูกซ่อน → ซ่อนกล่องนั้นด้วย (ไม่เหลือกรอบว่าง/ระยะห่างค้าง)
     2) หัวข้อหมวด (.sec-head, [data-auto-head]) ที่เนื้อหาถัดไปถูกซ่อนหมด → ซ่อนหัวข้อ
     3) ตารางกริดที่แถวไม่เต็ม (เช่น เหลือกราฟ 1 จาก 2 ช่อง หรือ 2 จาก 3 ช่อง) → ขยายชิ้นสุดท้ายของแถวให้เต็มความกว้าง
     ทำเฉพาะกริดที่มีส่วนถูกซ่อน หรือกริดของการ์ดกราฟ (.chart-card) · คำนวณใหม่เมื่อเปลี่ยนขนาดจอ */
  App.autoLayout = () => {
    const root = document.querySelector("main") || document.body;
    root.querySelectorAll("[data-auto-span]").forEach((e) => { e.style.gridColumn = ""; e.removeAttribute("data-auto-span"); });
    root.querySelectorAll("[data-auto-off]").forEach((e) => e.removeAttribute("data-auto-off"));
    const hidden = [...root.querySelectorAll("[data-off]")];
    const charts = [...root.querySelectorAll(".chart-card")];
    if (!hidden.length && !charts.length) return;
    const gone = (e) => e.hasAttribute("data-off") || e.hasAttribute("data-auto-off") || e.tagName === "SCRIPT" || e.tagName === "STYLE";
    const depth = (e) => { let n = 0; while ((e = e.parentElement)) n++; return n; };

    // 1) กล่องว่าง (ไล่จากชั้นในสุดออกมา)
    const cand = new Set();
    hidden.forEach((h) => { for (let p = h.parentElement; p && p !== root; p = p.parentElement) cand.add(p); });
    [...cand].sort((a, b) => depth(b) - depth(a)).forEach((el) => {
      if (!el.children.length || [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim())) return;
      if ([...el.children].every(gone)) el.setAttribute("data-auto-off", "");
    });
    // 2) หัวข้อหมวดที่ไม่มีเนื้อหาเหลือ
    root.querySelectorAll(".sec-head, [data-auto-head]").forEach((h) => {
      const body = [];
      for (let s = h.nextElementSibling; s && !s.matches(".sec-head, [data-auto-head]"); s = s.nextElementSibling) if (s.tagName !== "SCRIPT") body.push(s);
      if (body.length && body.every((s) => gone(s) || getComputedStyle(s).display === "none")) h.setAttribute("data-auto-off", "");
    });
    // 3) เติมแถวที่ไม่เต็มในกริด
    const grids = new Set();
    cand.forEach((el) => grids.add(el));
    charts.forEach((c) => c.parentElement && grids.add(c.parentElement));
    grids.forEach((g) => {
      if (g.hasAttribute("data-auto-off")) return;
      const cs = getComputedStyle(g);
      if (cs.display !== "grid") return;
      const tracks = cs.gridTemplateColumns.split(" ").map(parseFloat).filter((x) => x > 0);
      if (tracks.length < 2) return;
      const gap = parseFloat(cs.columnGap) || 0;
      for (let guard = 0; guard < 12; guard++) {
        const gl = g.getBoundingClientRect().left + parseFloat(cs.paddingLeft || 0);
        const starts = []; let x = gl;
        tracks.forEach((w) => { starts.push(x); x += w + gap; });
        const items = [...g.children].filter((c) => !gone(c) && getComputedStyle(c).display !== "none" && getComputedStyle(c).position !== "absolute");
        if (!items.length) break;
        const rows = new Map();
        items.forEach((c) => { const t = Math.round(c.getBoundingClientRect().top); (rows.get(t) || rows.set(t, []).get(t)).push(c); });
        let fixed = false;
        for (const row of rows.values()) {
          const last = row.reduce((a, b) => (b.getBoundingClientRect().right > a.getBoundingClientRect().right ? b : a));
          const r = last.getBoundingClientRect();
          const free = starts.filter((s) => s >= r.right - 1).length;
          if (!free) continue;
          const span = starts.filter((s) => s >= r.left - 1 && s < r.right - 1).length || 1;
          last.style.gridColumn = "span " + Math.min(tracks.length, span + free);
          last.setAttribute("data-auto-span", "");
          fixed = true;
          break;
        }
        if (!fixed) break;
      }
    });
    // แผนที่ (Leaflet) ปรับขนาดตามเมื่อกล่องถูกขยาย
    if (root.querySelector("[data-auto-span]")) setTimeout(() => window.dispatchEvent(new Event("resize")), 50);
  };
  let autoT, autoW = innerWidth;
  window.addEventListener("resize", () => { if (innerWidth === autoW) return; autoW = innerWidth; clearTimeout(autoT); autoT = setTimeout(App.autoLayout, 200); });
  window.addEventListener("load", () => App.autoLayout());

  /* ---------- ติดตั้งเป็นแอป (PWA) ----------
     Android/Chrome/Edge: ใช้ beforeinstallprompt · iPhone/iPad (Safari): ไม่มี prompt → บอกวิธีกด “เพิ่มไปยังหน้าจอโฮม”
     ปุ่ม/แถบที่มี data-install จะแสดงเมื่อติดตั้งได้ และซ่อนเมื่อเปิดจากแอปที่ติดตั้งแล้ว */
  App.isStandalone = () => matchMedia("(display-mode: standalone)").matches || navigator.standalone === true;
  App.isIOS = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
  App.showInstall = (on) => on && App.isStandalone() ? null : document.querySelectorAll("[data-install]").forEach((e) => { e.hidden = !on || (e.hasAttribute("data-install-dismiss") && localStorage.getItem("install-dismiss") === "1"); });
  // ไม่เรียก preventDefault() — ให้ Chrome แสดงแถบติดตั้งของตัวเองได้ (มือถือ) และเก็บ event ไว้ใช้กับปุ่ม “ติดตั้งแอป” ของระบบด้วย
  window.addEventListener("beforeinstallprompt", (e) => { App._bip = e; App.showInstall(true); });
  window.addEventListener("appinstalled", () => { App._bip = null; App.showInstall(false); App.toast("ติดตั้งแอปแล้ว — เปิดได้จากไอคอนบนหน้าจอ", "success"); });
  App.install = async () => {
    if (App._bip) {
      App._bip.prompt();
      const r = await App._bip.userChoice.catch(() => ({}));
      App._bip = null;
      if (r.outcome === "accepted") App.showInstall(false);
      return;
    }
    App.installHelp();
  };
  /* หน้าต่างวิธีติดตั้ง (เมื่อเบราว์เซอร์ไม่มีปุ่มติดตั้งอัตโนมัติ) — แสดงวิธีของเครื่องที่ใช้อยู่ก่อน */
  App.installHelp = () => {
    const ua = navigator.userAgent;
    const os = App.isIOS() ? "ios" : /android/i.test(ua) ? "android" : "desktop";
    const nm = (document.querySelector('meta[name="apple-mobile-web-app-title"]') || {}).content || document.title;
    const icon = App.url("app-icon/192");
    const S = {
      ios: ["iPhone / iPad (Safari)", ["เปิดเว็บนี้ด้วย <b>Safari</b> (ถ้าเปิดจาก LINE/Facebook ให้กด “เปิดใน Safari” ก่อน)", "แตะปุ่ม <b>แชร์</b> <span class='ih-k'>⬆︎</span> ที่แถบด้านล่าง (iPad อยู่ด้านบนขวา)", "เลื่อนลงแล้วแตะ <b>“เพิ่มไปยังหน้าจอโฮม”</b>", "แตะ <b>“เพิ่ม”</b> — ไอคอนแอปจะอยู่บนหน้าจอโฮม"]],
      android: ["มือถือ Android (Chrome)", ["เปิดเว็บนี้ด้วย <b>Chrome</b> (ถ้าเปิดจาก LINE ให้กด ⋮ → “เปิดในเบราว์เซอร์” ก่อน)", "แตะเมนู <span class='ih-k'>⋮</span> มุมบนขวา", "แตะ <b>“ติดตั้งแอป”</b> หรือ <b>“เพิ่มลงในหน้าจอหลัก”</b>", "แตะ <b>“ติดตั้ง”</b> — ไอคอนแอปจะอยู่บนหน้าจอหลัก"]],
      desktop: ["คอมพิวเตอร์ (Chrome / Edge)", ["ดูที่ช่องที่อยู่เว็บ (URL) ด้านบน — คลิกไอคอน <b>ติดตั้ง</b> <span class='ih-k'>⊕</span> ทางขวาของช่อง", "หรือคลิกเมนู <span class='ih-k'>⋮</span> / <span class='ih-k'>…</span> → <b>“ติดตั้ง " + nm + "”</b> (Edge: แอป → ติดตั้งไซต์นี้เป็นแอป)", "คลิก <b>“ติดตั้ง”</b> — แอปจะเปิดเป็นหน้าต่างของตัวเองและมีไอคอนบนเดสก์ท็อป/แถบงาน"]],
    };
    const block = (k, open) => `<details class="ih-sec" ${open ? "open" : ""}><summary>${S[k][0]}${open ? " <span class='ih-tag'>เครื่องนี้</span>" : ""}</summary><ol>${S[k][1].map((t) => `<li>${t}</li>`).join("")}</ol></details>`;
    let el = document.getElementById("install-help");
    if (el) el.remove();
    el = document.createElement("div");
    el.id = "install-help";
    el.setAttribute("role", "dialog");
    el.setAttribute("aria-modal", "true");
    el.setAttribute("aria-label", "วิธีติดตั้งแอป");
    el.innerHTML = `<div class="ih-back"></div><div class="ih-card">
      <div class="ih-head"><img src="${icon}" alt=""><div><div class="ih-title">ติดตั้งเป็นแอปบนเครื่องนี้</div><div class="ih-sub">เปิดจากไอคอนบนหน้าจอได้ทันที เต็มจอ ใช้สำรวจแบบออฟไลน์ได้</div></div><button type="button" class="ih-x" aria-label="ปิด">✕</button></div>
      <div class="ih-body">${block(os, true)}${["android", "ios", "desktop"].filter((k) => k !== os).map((k) => block(k, false)).join("")}
      <p class="ih-note">ติดตั้งครั้งเดียว ข้อมูลและการเข้าสู่ระบบใช้ร่วมกับเว็บนี้ · ถ้าไม่เห็นเมนูติดตั้ง แสดงว่าเบราว์เซอร์นี้ไม่รองรับ ให้เปิดด้วย Chrome / Edge / Safari</p></div>
      <div class="ih-foot"><button type="button" class="btn-primary ih-ok">เข้าใจแล้ว</button></div></div>`;
    const close = () => el.remove();
    el.querySelector(".ih-back").onclick = close;
    el.querySelector(".ih-x").onclick = close;
    el.querySelector(".ih-ok").onclick = close;
    document.addEventListener("keydown", function esc(e) { if (e.key === "Escape") { close(); document.removeEventListener("keydown", esc); } });
    document.body.appendChild(el);
    el.querySelector(".ih-ok").focus();
  };
  App.dismissInstall = () => { localStorage.setItem("install-dismiss", "1"); document.querySelectorAll("[data-install-dismiss]").forEach((e) => (e.hidden = true)); };

  document.addEventListener("DOMContentLoaded", () => {
    App.showInstall(!App.isStandalone()); // ปุ่มติดตั้งแสดงเสมอ (ยกเว้นเปิดจากแอปที่ติดตั้งแล้ว) — กดแล้วติดตั้งทันทีหรือบอกวิธี
    App.hideCols();
    App.autoLayout();
    App.initMotion();
    App.observe();
    App.renderNet();
    App.clock();
  });
  window.addEventListener("online", () => { App.renderNet(); App.toast("กลับมาออนไลน์แล้ว", "success"); });
  window.addEventListener("offline", () => { App.renderNet(); App.toast("ขาดการเชื่อมต่อ — ระบบสำรวจออฟไลน์ยังใช้งานได้", "warn"); });
  document.addEventListener("fullscreenchange", () => {
    if (!document.fullscreenElement && document.documentElement.classList.contains("warroom")) App.toggleWarRoom();
  });

  if ("serviceWorker" in navigator) {
    window.addEventListener("load", () => navigator.serviceWorker.register(App.url("sw.js"), { updateViaCache: "none" }).catch(() => {}));
  }
})();
