<?php
/**
 * หน้าโหลด: แสดงเมื่อหน้าเว็บโหลดช้ากว่า ~0.3 วินาที (หน้าที่โหลดเร็วจะไม่เห็น) และระหว่างเปลี่ยนหน้า/ส่งฟอร์ม
 * html.ready = โหลดเสร็จ · html.navigating = กำลังไปหน้าถัดไป (ตั้งจาก app.js และสคริปต์ด้านล่าง)
 */
$plText = $plText ?? 'กำลังโหลดข้อมูล';
?>
<div id="nav-progress" aria-hidden="true"></div>
<div id="page-loader" role="status" aria-live="polite">
    <div class="pl-card">
        <img src="<?= brand_logo() ?>" alt="" class="pl-logo">
        <div class="pl-name"><?= esc(brand('site_short')) ?></div>
        <div class="pl-bar"><span></span></div>
        <div class="pl-text"><span data-pl-text><?= esc($plText) ?></span><span class="pl-dots"><i>.</i><i>.</i><i>.</i></span></div>
    </div>
</div>
<script>
(function () {
    var d = document.documentElement, done = function () { d.classList.add('ready'); };
    if (document.readyState === 'complete') done(); else window.addEventListener('load', done);
    setTimeout(done, 8000); // ไม่ค้างหน้าโหลด แม้รูป/แผนที่บางส่วนยังโหลดไม่เสร็จ
    window.addEventListener('pageshow', function (e) { if (e.persisted) { d.classList.remove('navigating'); done(); } });
    // เรียกใช้จากที่อื่นได้: PageLoader.show('กำลังบันทึก') / PageLoader.hide()
    window.PageLoader = {
        show: function (t) { var el = document.querySelector('[data-pl-text]'); if (el && t) el.textContent = t; d.classList.add('navigating'); clearTimeout(this._t); this._t = setTimeout(this.hide, 15000); },
        hide: function () { d.classList.remove('navigating'); },
    };
    // ส่งฟอร์มแบบเปลี่ยนหน้า (ฟอร์มที่ใช้ JS ส่งเองจะถูก preventDefault ไปก่อนแล้ว จึงไม่แสดง)
    document.addEventListener('submit', function (e) {
        var f = e.target;
        var st = e.submitter && e.submitter.getAttribute('formtarget');
        if (e.defaultPrevented || f.hasAttribute('data-no-loader') || (f.target && f.target !== '_self') || (st && st !== '_self')) return;
        if (/export|csv|print|download|\.(pdf|xlsx?|zip)$/i.test(f.getAttribute('action') || '')) return;
        window.PageLoader.show(f.dataset.loaderText || ((f.getAttribute('method') || 'get').toLowerCase() === 'post' ? 'กำลังบันทึก' : 'กำลังโหลดข้อมูล'));
    });
})();
</script>
