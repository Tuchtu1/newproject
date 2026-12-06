<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $o = $options; ?>
<div x-data="fieldMode()" class="space-y-5">

    <!-- status hero -->
    <section class="hero p-5 sm:p-7">
        <div class="blob w-72 h-72 -top-24 -right-16" :class="online ? 'bg-forest-500/40' : 'bg-red-500/40'"></div>
        <div class="relative z-10 flex flex-col md:flex-row md:items-center gap-5">
            <div class="grid place-items-center w-16 h-16 rounded-lg shrink-0" :class="online ? 'bg-forest-500/25' : 'bg-red-500/25'">
                <span x-show="online"><?= icon('sync', 'w-8 h-8 text-forest-400') ?></span>
                <span x-show="!online" x-cloak><?= icon('wifi-off', 'w-8 h-8 text-red-300') ?></span>
            </div>
            <div class="flex-1">
                <div class="text-xs text-slate-300">โหมดสำรวจภาคสนาม (Offline-First · IndexedDB)</div>
                <h2 class="text-xl sm:text-2xl font-semibold" x-text="online ? 'เชื่อมต่ออินเทอร์เน็ตแล้ว — พร้อมซิงก์ข้อมูล' : 'อยู่ในพื้นที่อับสัญญาณ — บันทึกลงเครื่องได้ไม่จำกัด'"></h2>
                <p class="text-sm text-slate-300 mt-1 font-body">ข้อมูลจะเก็บในเครื่องอย่างปลอดภัย และส่งเข้าฐานข้อมูลกลางเมื่อมีสัญญาณ Wi-Fi ดาวเทียม (โรงเรียน/สุขศาลา) หรือที่ตัวอำเภอ</p>
            </div>
            <div class="flex md:flex-col gap-3 shrink-0">
                <div class="glass rounded-lg px-5 py-3 text-center flex-1">
                    <div class="text-3xl font-semibold num" x-text="queue.length"></div>
                    <div class="text-[11px] text-slate-300">รายการรอซิงก์</div>
                </div>
                <button @click="sync()" :disabled="!online || !queue.length || syncing" class="btn-gold flex-1">
                    <span :class="syncing && 'animate-spin'"><?= icon('sync', 'w-4 h-4') ?></span>
                    <span x-text="syncing ? 'กำลังซิงก์…' : 'ซิงก์ขึ้นฐานข้อมูลกลาง'"></span>
                </button>
            </div>
        </div>
    </section>

    <div class="grid xl:grid-cols-[minmax(0,1fr)_400px] gap-5 items-start">
        <!-- form -->
        <form @submit.prevent="save()" class="card card-pad space-y-5" x-ref="form">
            <div class="flex items-center justify-between">
                <h3 class="card-title">แบบสำรวจภาคสนาม (ฉบับย่อสำหรับมือถือ/iPad)</h3>
                <span class="text-xs muted">ช่อง * จำเป็น</span>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="label">กลุ่มบ้าน *</label>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($subvillages as $sv): if (session('user')['assigned_moo'] && (int) session('user')['assigned_moo'] !== (int) $sv['moo_no']) continue; ?>
                            <label class="chip !py-2" :class="m.subvillage_id == <?= $sv['id'] ?> && 'active'">
                                <input type="radio" class="sr-only" value="<?= $sv['id'] ?>" x-model="m.subvillage_id">ม.<?= $sv['moo_no'] ?> <?= esc($sv['subvillage_name_th']) ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-2 sm:col-span-2">
                    <div><label class="label">คำนำหน้า *</label><select x-model="m.prefix" class="input" required><?php foreach ($o['prefix'] as $p): ?><option><?= $p ?></option><?php endforeach ?></select></div>
                    <div><label class="label">ชื่อ *</label><input x-model="m.first_name" required class="input"></div>
                </div>
                <div><label class="label">นามสกุล</label><input x-model="m.last_name" class="input"></div>
                <div><label class="label">บ้านเลขที่</label><input x-model="m.house_no" class="input"></div>
                <div>
                    <label class="label">เพศ *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <?php foreach (['ชาย', 'หญิง'] as $g): ?><label class="chip justify-center !py-2.5 !text-sm" :class="m.gender === '<?= $g ?>' && 'active'"><input type="radio" class="sr-only" value="<?= $g ?>" x-model="m.gender"><?= $g ?></label><?php endforeach ?>
                    </div>
                </div>
                <div><label class="label">อายุ *</label><input type="number" inputmode="numeric" min="0" max="120" x-model.number="m.age" required class="input num"></div>
                <?php
                $fields = [
                    ['legal_card_type', 'เอกสารทะเบียนราษฎร *', true, 2], ['occupation', 'อาชีพหลัก *', true, 1], ['health_right', 'สิทธิรักษาพยาบาล *', true, 1],
                    ['chronic_disease', 'โรคประจำตัว', false, 1], ['vulnerability_group', 'กลุ่มเปราะบาง', false, 1],
                    ['electricity_source', 'แหล่งไฟฟ้า *', true, 1], ['water_source', 'แหล่งน้ำ *', true, 1],
                    ['road_access', 'การสัญจร', false, 1], ['telecom_signal', 'สัญญาณสื่อสาร', false, 1],
                ];
                foreach ($fields as [$k, $l, $req, $span]): ?>
                    <div class="<?= $span === 2 ? 'sm:col-span-2' : '' ?>"><label class="label"><?= $l ?></label>
                        <select x-model="m.<?= $k ?>" class="input" <?= $req ? 'required' : '' ?>><option value="">— เลือก —</option><?php foreach ($o[$k] as $opt): ?><option><?= esc($opt) ?></option><?php endforeach ?></select>
                    </div>
                <?php endforeach ?>
                <div><label class="label">รายได้ต่อเดือน (บาท)</label><input type="number" inputmode="numeric" min="0" step="1" x-model.number="m.monthly_income_thb" class="input num"></div>
                <div class="sm:col-span-2"><label class="label">ความต้องการเร่งด่วนหลัก *</label>
                    <select x-model="m.primary_urgent_need" class="input" required><option value="">— เลือก —</option><?php foreach (array_keys($o['primary_urgent_need']) as $nd): ?><option><?= esc($nd) ?></option><?php endforeach ?></select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 rounded-lg surface-2 border hairline p-3">
                <button type="button" @click="gps()" class="btn-ghost"><span :class="locating && 'animate-spin'"><?= icon('gps', 'w-4 h-4') ?></span>บันทึกพิกัด GPS</button>
                <span class="text-xs muted num" x-text="m.latitude ? ('📍 ' + (+m.latitude).toFixed(5) + ', ' + (+m.longitude).toFixed(5) + (acc ? ' (±' + acc + ' ม.)' : '')) : 'GPS ทำงานได้แม้ไม่มีสัญญาณโทรศัพท์'"></span>
            </div>

            <div class="grid sm:grid-cols-2 gap-3">
                <div class="rounded-lg surface-2 border hairline p-3">
                    <div class="text-sm font-medium mb-2">ความยินยอม PDPA *</div>
                    <div class="grid grid-cols-3 gap-1.5">
                        <?php foreach (['given' => 'ยินยอม', 'refused' => 'ปฏิเสธ', 'pending' => 'ยังไม่ได้ขอ'] as $ck => $cl): ?>
                            <label class="chip justify-center !py-2 !text-xs" :class="m.consent_status === '<?= $ck ?>' && 'active'"><input type="radio" class="sr-only" value="<?= $ck ?>" x-model="m.consent_status"><?= $cl ?></label>
                        <?php endforeach ?>
                    </div>
                </div>
                <div class="rounded-lg surface-2 border hairline p-3 flex items-center gap-3">
                    <template x-if="m.photo"><img :src="m.photo" alt="รูปบ้าน" class="w-16 h-16 object-cover rounded-md"></template>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium">รูปบ้าน (ไม่บังคับ)</div>
                        <div class="text-[11px] muted" x-text="m.photo ? 'ย่อขนาดแล้ว ~' + Math.round(m.photo.length * 0.75 / 1024) + ' KB · อัปโหลดตอนซิงก์' : 'ถ่ายได้แม้ไม่มีสัญญาณ'"></div>
                    </div>
                    <label class="btn-ghost !py-2 cursor-pointer"><input type="file" accept="image/*" capture="environment" class="sr-only" @change="photo($event)"><span x-text="m.photo ? 'ถ่ายใหม่' : 'ถ่ายรูป'"></span></label>
                    <button type="button" x-show="m.photo" class="chip !px-1.5" @click="m.photo = ''" aria-label="ลบรูป"><?= icon('x', 'w-3.5 h-3.5') ?></button>
                </div>
            </div>

            <!-- live score -->
            <div class="flex items-center gap-4 rounded-lg p-4 text-white" :style="'background:' + tc()">
                <div class="text-4xl font-semibold num w-16 text-center" x-text="sc.score"></div>
                <div class="flex-1 text-sm">
                    <div class="font-semibold" x-text="{red:'แดง · วิกฤต/เร่งด่วนพิเศษ',yellow:'เหลือง · เฝ้าระวัง',green:'เขียว · ปกติ'}[sc.tier]"></div>
                    <div class="text-xs text-white/70" x-text="sc.breakdown.map(b => b[0] + ' +' + b[1]).join(' · ') || 'ยังไม่พบปัจจัยเสี่ยง'"></div>
                </div>
            </div>

            <button class="btn-primary w-full !py-3 text-base"><?= icon('save', 'w-5 h-5') ?>บันทึกลงเครื่อง (ออฟไลน์)</button>
        </form>

        <!-- queue -->
        <aside class="card card-pad xl:sticky xl:top-24">
            <div class="flex items-center justify-between mb-3">
                <h3 class="card-title">คิวรอซิงก์ในเครื่องนี้</h3>
                <span class="badge badge-synced num" x-text="queue.length + ' รายการ'"></span>
            </div>
            <div class="space-y-2 max-h-[60vh] overflow-y-auto">
                <template x-for="q in queue" :key="q.local_uuid">
                    <div class="flex items-center gap-3 rounded-xl surface-2 p-3" :class="'stripe-' + scoreOffline(q).tier">
                        <span class="grid place-items-center w-10 h-10 rounded-xl text-white font-semibold num" :style="'background:' + tcOf(scoreOffline(q).tier)" x-text="scoreOffline(q).score"></span>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-medium truncate" x-text="q.prefix + q.first_name + ' ' + (q.last_name || '')"></div>
                            <div class="text-[11px] muted" x-text="new Date(q.captured_at).toLocaleString('th-TH') + (q.latitude ? ' · GPS' : '') + (q.photo ? ' · มีรูปบ้าน' : '')"></div>
                        </div>
                        <button @click="remove(q.local_uuid)" class="muted hover:text-red-500" title="ลบ"><?= icon('x', 'w-4 h-4') ?></button>
                    </div>
                </template>
                <div x-show="!queue.length" class="text-center py-10 muted text-sm">
                    <?= icon('check', 'w-8 h-8 mx-auto mb-2 text-forest-500') ?>ไม่มีข้อมูลค้างซิงก์
                </div>
            </div>
            <div x-show="last" x-cloak class="mt-4 rounded-xl p-3 text-sm bg-forest-500/10 text-forest-700 dark:text-forest-400" x-text="last"></div>
            <p class="mt-4 text-[11px] muted leading-relaxed">ข้อมูลที่ซิงก์แล้วจะเข้าสู่สถานะ “ซิงก์จากโหมดออฟไลน์” และรอนักวิเคราะห์/หัวหน้างานอนุมัติก่อนขึ้น Dashboard ผู้บริหาร</p>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/offline-survey.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/offline-survey.js') ?>"></script>
<script>
function fieldMode() {
    const blank = () => ({ subvillage_id: '', prefix: 'นาย', first_name: '', last_name: '', house_no: '', gender: '', age: '', legal_card_type: '', occupation: '', health_right: '',
        chronic_disease: 'ไม่มีโรคประจำตัว', vulnerability_group: 'กลุ่มทั่วไป', electricity_source: '', water_source: '', road_access: '', telecom_signal: 'ไม่มีสัญญาณโทรศัพท์',
        monthly_income_thb: 0, primary_urgent_need: '', latitude: '', longitude: '', consent_status: '', photo: '' });
    return {
        m: blank(), queue: [], online: navigator.onLine, syncing: false, locating: false, acc: null, last: '',
        get sc() { return scoreOffline(this.m); },
        tcOf: (t) => ({ red: '#dc3c3d', yellow: '#d28e05', green: '#0aac23' }[t]),
        tc() { return this.tcOf(this.sc.tier); },
        async init() {
            await this.refresh();
            window.addEventListener('online', () => { this.online = true; if (this.queue.length) this.sync(); });
            window.addEventListener('offline', () => (this.online = false));
        },
        async refresh() { this.queue = await listOfflineQueue(); },
        async save() {
            if (!this.m.subvillage_id) return App.toast('กรุณาเลือกกลุ่มบ้าน', 'error');
            if (!this.m.gender) return App.toast('กรุณาเลือกเพศ', 'error');
            if (!this.m.consent_status) return App.toast('กรุณาบันทึกผลการขอความยินยอม PDPA', 'error');
            const same = this.queue.find((q) => q.first_name.trim() === this.m.first_name.trim() && (q.last_name || '').trim() === (this.m.last_name || '').trim() && q.subvillage_id == this.m.subvillage_id);
            if (same && !confirm('มีชื่อนี้ในคิวของเครื่องนี้แล้ว (บันทึกเมื่อ ' + new Date(same.captured_at).toLocaleString('th-TH') + ') — บันทึกซ้ำหรือไม่?')) return;
            await saveSurveyOffline(JSON.parse(JSON.stringify(this.m)));
            App.toast('บันทึกลงเครื่องแล้ว — คะแนน ' + this.sc.score, 'success');
            const keep = this.m.subvillage_id;
            this.m = blank(); this.m.subvillage_id = keep; this.acc = null;
            await this.refresh();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        async photo(e) {
            const f = e.target.files[0];
            e.target.value = '';
            if (!f) return;
            try { this.m.photo = await compressPhoto(f); } catch (err) { App.toast(err.message, 'error'); }
        },
        async remove(id) { if (confirm('ลบรายการนี้ออกจากเครื่อง?')) { await deleteOffline([id]); await this.refresh(); } },
        async sync() {
            this.syncing = true;
            try {
                const r = await syncOfflineQueueToServer();
                const dups = (r.records || []).filter((x) => x.possible_duplicates && x.possible_duplicates.length);
                const pics = (r.records || []).filter((x) => x.photo).length;
                this.last = r.message + (r.records && r.records.length ? ' → ' + r.records.map((x) => x.code).join(', ') : '') + (pics ? ' · อัปโหลดรูปบ้าน ' + pics + ' รูป' : '')
                    + (dups.length ? ' · ⚠ อาจซ้ำกับข้อมูลเดิม: ' + dups.map((x) => x.code + ' ≈ ' + x.possible_duplicates.map((d) => d.code + (d.match && d.match !== 'exact' ? ' (' + d.why + ')' : '')).join('/')).join(', ') + ' (นักวิเคราะห์จะตรวจในหน้าคุณภาพข้อมูล)' : '');
                App.toast(r.message, r.failed && r.failed.length ? 'warn' : 'success');
            } catch (e) { App.toast(e.message, 'error'); }
            this.syncing = false;
            await this.refresh();
        },
        gps() {
            if (!navigator.geolocation) return App.toast('อุปกรณ์ไม่รองรับ GPS', 'error');
            this.locating = true;
            navigator.geolocation.getCurrentPosition((p) => {
                this.m.latitude = p.coords.latitude.toFixed(6); this.m.longitude = p.coords.longitude.toFixed(6); this.acc = Math.round(p.coords.accuracy); this.locating = false;
            }, (e) => { App.toast('อ่านพิกัดไม่สำเร็จ: ' + e.message, 'error'); this.locating = false; }, { enableHighAccuracy: true, timeout: 20000 });
        },
    };
}
</script>
<?= $this->endSection() ?>
