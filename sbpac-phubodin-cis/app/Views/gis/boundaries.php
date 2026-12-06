<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/leaflet/leaflet.css') ?>">
<style>
    .bd-vertex { width: 14px; height: 14px; margin: -7px 0 0 -7px; border-radius: 50%; background: #fff; border: 2.5px solid var(--brand, #1e3a8a); box-shadow: 0 1px 3px rgba(0,0,0,.35); cursor: grab; }
    .bd-vertex.first { background: var(--brand, #1e3a8a); }
    .bd-mid { width: 10px; height: 10px; margin: -5px 0 0 -5px; border-radius: 50%; background: rgba(255,255,255,.75); border: 1.5px dashed var(--brand, #1e3a8a); cursor: copy; }
    #bd-map.drawing { cursor: crosshair; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$SRC = ['drawn' => ['วาดบนแผนที่', 'var(--good)'], 'import' => ['นำเข้าไฟล์', 'var(--good)'], 'auto' => ['ประมาณจากหมุด', 'var(--warn)']];
$has = count(array_filter($subs, static fn ($s) => $s['geom']));
?>
<div x-data="boundaryEditor()">
    <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
        <div>
            <a href="<?= site_url('gis-map') ?>" class="text-xs muted underline">← แผนที่ GIS</a>
            <h2 class="text-xl sm:text-2xl font-semibold mt-1">ขอบเขตแปลงกลุ่มบ้าน</h2>
            <p class="text-sm muted mt-1 max-w-3xl">มีขอบเขตแล้ว <b class="num"><?= $has ?></b> จาก <?= count($subs) ?> กลุ่มบ้าน · แผนที่ตัวชี้วัดจะระบายสีทั้งแปลงแทนวงกลม · พิกัดต้องเป็น WGS84 (ละติจูด/ลองจิจูด)</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($has): ?><a href="<?= site_url('gis-map/boundaries/export') ?>" class="btn-ghost"><?= icon('download', 'w-4 h-4') ?>ดาวน์โหลด GeoJSON</a><?php endif ?>
        </div>
    </div>

    <?php if ($failed = session('import_failed')): ?>
        <div class="card p-4 mt-4 text-sm" style="border-color:var(--warn)">
            <div class="font-semibold mb-1" style="color:var(--warn)">รายการที่นำเข้าไม่ได้ <?= count($failed) ?> รายการ</div>
            <ul class="list-disc pl-5 space-y-0.5"><?php foreach ($failed as $f): ?><li><?= esc($f) ?></li><?php endforeach ?></ul>
        </div>
    <?php endif ?>

    <div class="mt-5 grid lg:grid-cols-[minmax(0,22rem)_1fr] gap-4">
        <!-- รายการกลุ่มบ้าน + เครื่องมือ -->
        <div class="space-y-3 order-2 lg:order-1">
            <div class="card divide-y hairline overflow-hidden">
                <?php foreach ($subs as $s): [$sl, $sc] = $SRC[$s['boundary_source']] ?? ['ยังไม่มี', 'var(--text-3)']; ?>
                    <div class="p-3" :class="sel === <?= (int) $s['id'] ?> && 'bg-black/5 dark:bg-white/5'">
                        <div class="flex items-start gap-2">
                            <button class="flex-1 min-w-0 text-left" @click="focus(<?= (int) $s['id'] ?>)">
                                <div class="text-sm font-medium truncate"><?= esc($s['subvillage_name_th']) ?> <span class="muted font-normal">· ม.<?= $s['moo_no'] ?></span></div>
                                <div class="text-[11px] mt-0.5" style="color:<?= $sc ?>">● <?= $sl ?><?php if ($s['geom']): ?> <span class="muted">· <?= nf((float) $s['boundary_area_rai'], 1) ?> ไร่ · ครัวเรือนในแปลง <?= $s['hh_in'] ?>/<?= $s['hh_total'] ?></span><?php endif ?></div>
                                <?php if ($s['geom'] && $s['hh_in'] < $s['hh_total']): ?><div class="text-[11px] mt-0.5" style="color:var(--warn)">มีหมุดครัวเรือนอยู่นอกแปลง <?= $s['hh_total'] - $s['hh_in'] ?> หลัง</div><?php endif ?>
                                <?php if ($s['boundary_updated_at']): ?><div class="text-[10.5px] muted mt-0.5">แก้ไข <?= thdate(substr($s['boundary_updated_at'], 0, 10)) ?><?= $s['updated_by_name'] ? ' · ' . esc($s['updated_by_name']) : '' ?></div><?php endif ?>
                            </button>
                            <div class="flex flex-col gap-1 shrink-0">
                                <button class="chip justify-center" @click="edit(<?= (int) $s['id'] ?>)" :disabled="drawing"><?= $s['geom'] ? 'แก้แนว' : 'วาด' ?></button>
                                <?php if ($s['geom']): ?><button class="chip justify-center" style="color:var(--crit)" @click="remove(<?= (int) $s['id'] ?>)" :disabled="drawing">ลบ</button><?php endif ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <form method="post" action="<?= site_url('gis-map/boundaries/import') ?>" enctype="multipart/form-data" class="card p-4 space-y-2">
                <?= csrf_field() ?>
                <div class="font-semibold text-sm">นำเข้าไฟล์ GeoJSON</div>
                <p class="text-[11.5px] muted leading-relaxed">ไฟล์ FeatureCollection หลายรูปได้ ระบบจับคู่กลุ่มบ้านจาก <code>properties.subvillage_id</code> หรือชื่อกลุ่มบ้าน หรือรูปที่ครอบจุดกลางกลุ่มบ้าน · ไฟล์ Shapefile/KML แปลงเป็น GeoJSON (WGS84) ด้วย QGIS หรือ mapshaper.org ก่อน</p>
                <input type="file" name="file" accept=".geojson,.json,application/geo+json,application/json" required class="input !py-1.5 text-sm">
                <button class="btn-primary w-full justify-center"><?= icon('download', 'w-4 h-4') ?>นำเข้า</button>
            </form>

            <form method="post" action="<?= site_url('gis-map/boundaries/auto') ?>" class="card p-4 space-y-2" onsubmit="return confirm('สร้างขอบเขตโดยประมาณจากหมุดครัวเรือน?')">
                <?= csrf_field() ?>
                <div class="font-semibold text-sm">ประมาณจากหมุดครัวเรือน</div>
                <p class="text-[11.5px] muted leading-relaxed">ลากเส้นล้อมหมุดครัวเรือนของแต่ละกลุ่มบ้าน (เปลือกนูน) แล้วขยายออกตามระยะเผื่อ ใช้เป็นจุดตั้งต้นก่อนได้แนวเขตจริง · ไม่ทับขอบเขตที่วาดหรือนำเข้าเอง</p>
                <label class="flex items-center gap-2 text-sm">ระยะเผื่อ <input type="number" name="buffer" value="150" min="50" max="500" step="10" class="input !py-1 !w-24 text-sm"> ม.</label>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="overwrite" value="1" class="w-4 h-4"> สร้างใหม่ทับขอบเขตที่ประมาณไว้เดิม</label>
                <button class="btn-ghost w-full justify-center"><?= icon('sparkles', 'w-4 h-4') ?>สร้างขอบเขตโดยประมาณ</button>
            </form>
        </div>

        <!-- แผนที่ -->
        <div class="order-1 lg:order-2 relative">
            <div id="bd-map" class="card overflow-hidden h-[60dvh] lg:h-[calc(100dvh-210px)] min-h-[360px]" :class="drawing && 'drawing'"></div>
            <div x-show="drawing" x-cloak class="absolute z-[500] top-3 left-3 right-3 card p-3 text-sm">
                <div class="font-semibold" x-text="'กำลังวาดขอบเขต: ' + (cur ? cur.subvillage_name_th : '')"></div>
                <div class="text-[11.5px] muted mt-0.5">คลิกบนแผนที่เพื่อเพิ่มจุด · ลากจุดเพื่อย้าย · คลิกจุดกลางเส้นเพื่อแทรกจุด · ดับเบิลคลิกจุดเพื่อลบ · <span class="num" x-text="n + ' จุด'"></span><span x-show="area" x-text="' · ประมาณ ' + area + ' ไร่'"></span></div>
                <div class="flex flex-wrap gap-2 mt-2">
                    <button class="btn-primary !py-1.5" @click="save()" :disabled="n < 3 || busy"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
                    <button class="btn-ghost !py-1.5" @click="undo()" :disabled="!n">ย้อนจุดล่าสุด</button>
                    <button class="btn-ghost !py-1.5" @click="clearPts()" :disabled="!n">ล้างทั้งหมด</button>
                    <button class="btn-ghost !py-1.5" @click="cancel()">ยกเลิก</button>
                </div>
            </div>
            <div class="absolute z-[400] bottom-3 left-3 card px-3 py-1.5 text-[11px] flex flex-wrap gap-x-3 gap-y-1">
                <span><span style="color:#1e3a8a">━</span> วาด/นำเข้า</span><span><span style="color:#475569">┅</span> ประมาณจากหมุด</span><span><span style="color:#0aac23">●</span> ครัวเรือน</span>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/leaflet/leaflet.js') ?>"></script>
<script src="<?= base_url('assets/js/map.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/map.js') ?>"></script>
<script>
const BD_SUBS = <?= json_encode(array_map(static fn ($s) => ['id' => (int) $s['id'], 'subvillage_name_th' => $s['subvillage_name_th'], 'moo_no' => (int) $s['moo_no'], 'lat' => (float) $s['base_lat'], 'lng' => (float) $s['base_lng'], 'geom' => $s['geom'], 'source' => $s['boundary_source']], $subs), JSON_UNESCAPED_UNICODE) ?>;

function boundaryEditor() {
    // อ็อบเจ็กต์ Leaflet เก็บนอก Alpine (กัน Proxy ทำให้เลเยอร์เพี้ยน)
    let map, shapes = {}, pts = [], vLayer;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const ringArea = (latlngs) => { // ไร่ (equirectangular รอบจุดกลาง)
        if (latlngs.length < 3) return 0;
        const R = 6371008.8, lat0 = latlngs.reduce((a, p) => a + p.lat, 0) / latlngs.length * Math.PI / 180;
        let a = 0;
        latlngs.forEach((p, i) => { const q = latlngs[(i + 1) % latlngs.length]; a += (p.lng * q.lat - q.lng * p.lat); });
        return Math.abs(a / 2) * (Math.PI / 180) ** 2 * R * R * Math.cos(lat0) / 1600;
    };

    return {
        sel: null, cur: null, drawing: false, busy: false, n: 0, area: 0,

        init() {
            map = L.map('bd-map', { zoomControl: true }).setView([15.39, 98.59], 12);
            const bases = { 'ถนน': SbMap.tiles.street(), 'ดาวเทียม': SbMap.tiles.satellite() };
            bases['ดาวเทียม'].addTo(map);
            L.control.layers(bases, null, { position: 'topright' }).addTo(map);
            L.control.scale({ imperial: false }).addTo(map);
            vLayer = L.layerGroup().addTo(map);

            App.api('api/v1/gis-layers').then((d) => {
                d.households.forEach((h) => L.circleMarker([h.lat, h.lng], { radius: 3, weight: 0, fillColor: SbMap.TIER[h.tier], fillOpacity: 0.85, interactive: false }).addTo(map));
            }).catch(() => {});
            BD_SUBS.forEach((s) => this.drawShape(s));
            const all = Object.values(shapes).filter(Boolean);
            const b = all.length ? L.featureGroup(all).getBounds() : L.latLngBounds(BD_SUBS.map((s) => [s.lat, s.lng]));
            if (b.isValid()) map.fitBounds(b.pad(0.15));

            map.on('click', (e) => { if (this.drawing) { pts.push(e.latlng); this.redraw(); } });
        },

        drawShape(s) {
            if (shapes[s.id]) map.removeLayer(shapes[s.id]);
            shapes[s.id] = null;
            L.marker([s.lat, s.lng], { interactive: false, icon: L.divIcon({ className: '', iconSize: [0, 0], html: `<div style="transform:translate(-50%,-50%);white-space:nowrap;font:600 11px 'IBM Plex Sans Thai',sans-serif;color:#111;text-shadow:0 0 3px #fff,0 0 3px #fff,0 0 3px #fff">${esc(s.subvillage_name_th)}</div>` }) }).addTo(map);
            if (!s.geom) return;
            const auto = s.source === 'auto';
            shapes[s.id] = L.geoJSON(s.geom, { style: { color: auto ? '#475569' : '#1e3a8a', weight: 2.5, dashArray: auto ? '6 6' : null, fillColor: auto ? '#94a3b8' : '#3b82f6', fillOpacity: 0.12 } })
                .on('click', () => { if (!this.drawing) this.focus(s.id); }).addTo(map);
        },

        focus(id) {
            this.sel = id;
            const s = BD_SUBS.find((x) => x.id === id);
            if (shapes[id]) map.flyToBounds(shapes[id].getBounds().pad(0.2), { duration: 0.8 });
            else map.flyTo([s.lat, s.lng], 15, { duration: 0.8 });
        },

        edit(id) {
            const s = BD_SUBS.find((x) => x.id === id);
            this.cur = s; this.sel = id; this.drawing = true;
            map.doubleClickZoom.disable();
            pts = [];
            if (s.geom) {
                // แก้ไขวงนอกของรูปแรก (รูปหลายส่วน/มีรู ให้แก้ใน QGIS แล้วนำเข้า)
                const ring = (s.geom.type === 'Polygon' ? s.geom.coordinates : s.geom.coordinates[0])[0];
                pts = ring.slice(0, -1).map(([lng, lat]) => L.latLng(lat, lng));
                if (s.geom.type === 'MultiPolygon' || s.geom.coordinates.length > 1) App.toast('แก้ไขได้เฉพาะวงนอกของรูปแรก — ส่วนอื่นจะถูกแทนที่เมื่อบันทึก', 'info');
                if (shapes[id]) shapes[id].setStyle({ opacity: 0.25, fillOpacity: 0.03 });
            }
            this.focus(id);
            this.redraw();
        },

        redraw() {
            vLayer.clearLayers();
            this.n = pts.length;
            this.area = pts.length >= 3 ? ringArea(pts).toFixed(1) : 0;
            if (!pts.length) return;
            const style = { color: '#e11d48', weight: 2.5 };
            if (pts.length >= 3) L.polygon(pts, Object.assign({ fillOpacity: 0.15, interactive: false }, style)).addTo(vLayer);
            else L.polyline(pts, Object.assign({ interactive: false }, style)).addTo(vLayer);
            // จุดกลางเส้น: คลิกเพื่อแทรกจุด
            if (pts.length >= 2) {
                pts.forEach((p, i) => {
                    if (pts.length < 3 && i === pts.length - 1) return;
                    const q = pts[(i + 1) % pts.length];
                    L.marker([(p.lat + q.lat) / 2, (p.lng + q.lng) / 2], { icon: L.divIcon({ className: '', html: '<div class="bd-mid"></div>', iconSize: [0, 0] }) })
                        .on('click', (e) => { L.DomEvent.stop(e); pts.splice(i + 1, 0, e.latlng); this.redraw(); }).addTo(vLayer);
                });
            }
            pts.forEach((p, i) => {
                L.marker(p, { draggable: true, icon: L.divIcon({ className: '', html: `<div class="bd-vertex${i === 0 ? ' first' : ''}"></div>`, iconSize: [0, 0] }) })
                    .on('drag', (e) => { pts[i] = e.target.getLatLng(); })
                    .on('dragend', () => this.redraw())
                    .on('click', (e) => L.DomEvent.stop(e))
                    .on('dblclick', (e) => { L.DomEvent.stop(e); pts.splice(i, 1); this.redraw(); })
                    .addTo(vLayer);
            });
        },

        undo() { pts.pop(); this.redraw(); },
        clearPts() { pts = []; this.redraw(); },

        cancel() {
            this.drawing = false; pts = []; this.redraw();
            map.doubleClickZoom.enable();
            if (this.cur) this.drawShape(this.cur);
            this.cur = null;
        },

        async save() {
            if (pts.length < 3 || this.busy) return;
            this.busy = true;
            const ring = pts.map((p) => [+p.lng.toFixed(6), +p.lat.toFixed(6)]);
            ring.push(ring[0]);
            try {
                await App.api('gis-map/boundaries/' + this.cur.id, { method: 'POST', json: { source: 'drawn', geometry: { type: 'Polygon', coordinates: [ring] } } });
                App.toast('บันทึกขอบเขต “' + this.cur.subvillage_name_th + '” แล้ว', 'success');
                location.reload();
            } catch (e) { App.toast(e.message, 'error'); this.busy = false; }
        },

        async remove(id) {
            const s = BD_SUBS.find((x) => x.id === id);
            if (!confirm('ลบขอบเขต “' + s.subvillage_name_th + '”? แผนที่ตัวชี้วัดจะกลับไปใช้วงกลม')) return;
            try {
                await App.api('gis-map/boundaries/' + id + '/delete', { method: 'POST' });
                location.reload();
            } catch (e) { App.toast(e.message, 'error'); }
        },
    };
}
</script>
<?= $this->endSection() ?>
