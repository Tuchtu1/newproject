<?php $org = \App\Libraries\UiTheme::org(); ?>
<script>
    /* ค่าองค์กร (ผู้ดูแลเลือก) + ค่าส่วนตัวของผู้ใช้ → ใส่ที่ <html> ก่อนวาดหน้า (กันหน้ากระพริบ)
       ต้องตรงกับ App.applyUI ใน app.js */
    window.UI_ORG = <?= json_encode($org, JSON_UNESCAPED_UNICODE) ?>;
    (function () {
        var d = document.documentElement, O = window.UI_ORG, p = {};
        try { p = JSON.parse(localStorage.getItem('ui-pref') || '{}'); } catch (e) {}
        if (!p.mode && localStorage.getItem('theme')) p.mode = localStorage.getItem('theme');
        if (O.lock) p = { mode: p.mode, motion: p.motion };
        var u = {}, k;
        for (k in O.defaults) u[k] = O.defaults[k];
        for (k in p) if (p[k]) u[k] = p[k];
        var m = u.mode;
        if (m === 'dark' || (m === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches)) d.classList.add('dark');
        d.dataset.preset = O.preset;
        d.dataset.bar = O.bar;
        d.dataset.motion = u.motion === 'off' || (O.motion !== 'off' && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ? 'off' : O.motion;
        d.dataset.accent = u.accent; d.dataset.tone = u.tone; d.dataset.side = u.side; d.dataset.radius = u.radius; d.dataset.size = u.size;
        if (O.lock) d.dataset.lock = '1';
        if (u.accent === 'custom' && /^#[0-9a-f]{6}$/i.test(u.custom || '')) {
            d.style.setProperty('--accent-base', u.custom);
            var n = parseInt(u.custom.slice(1), 16), c = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map(function (x) { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); });
            var dark = (1.05 / (.2126 * c[0] + .7152 * c[1] + .0722 * c[2] + .05)) < 4.5;
            d.style.setProperty('--ink-custom', dark ? '#111318' : '#ffffff');
            d.dataset.ink = dark ? 'dark' : 'light';
        }
        if (localStorage.getItem('rail') === '1') d.classList.add('rail');
        /* อนิเมชันเมนูเลื่อนเข้า เฉพาะการเปิดครั้งแรกของรอบการใช้งาน */
        if (!sessionStorage.getItem('ui-intro')) { d.classList.add('intro'); sessionStorage.setItem('ui-intro', '1'); }
    })();
</script>
<script>
    /* เมื่อ Service Worker เวอร์ชันใหม่เข้าควบคุมหน้า → โหลดหน้าใหม่ 1 ครั้ง เพื่อให้ได้ไฟล์ CSS/JS ล่าสุดทันที (ไม่ต้องกด Ctrl+F5) */
    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) {
        navigator.serviceWorker.addEventListener('controllerchange', function () {
            if (sessionStorage.getItem('sw-reloaded') === '1') return;
            sessionStorage.setItem('sw-reloaded', '1');
            location.reload();
        });
    }
</script>
