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

    <!-- ติดตั้งเป็นแอป -->
    <section data-install data-install-dismiss hidden class="card card-pad flex flex-wrap items-center gap-3" style="border-color:color-mix(in srgb,var(--accent) 40%,var(--border))">
        <img src="<?= site_url('app-icon/192') ?>" alt="" class="w-11 h-11 rounded-lg">
        <div class="flex-1 min-w-[12rem]">
            <div class="font-medium">ติดตั้งเป็นแอปบนมือถือเครื่องนี้</div>
            <div class="text-xs muted">เปิดจากไอคอนบนหน้าจอได้ทันที เต็มจอ และใช้สำรวจแบบออฟไลน์ได้เหมือนเดิม</div>
        </div>
        <button type="button" class="btn-primary" onclick="App.install()"><?= icon('download', 'w-4 h-4') ?>ติดตั้งแอป</button>
        <button type="button" class="chip" onclick="App.dismissInstall()">ไว้ทีหลัง</button>
    </section>

    <!-- ค้นหาข้อมูลเดิม (ใช้ได้แม้ไม่มีสัญญาณ เมื่อดาวน์โหลดรายชื่อไว้แล้ว) -->
    <section class="card card-pad">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h3 class="card-title">ค้นหาข้อมูลประชากรเดิม</h3>
                <p class="card-sub" x-text="roster.length ? 'รายชื่อในเครื่อง ' + nf(roster.length) + ' คน · อัปเดต ' + (rosterAt ? new Date(rosterAt).toLocaleString('th-TH') : '—') + ' · ค้นหาได้แม้ไม่มีสัญญาณ' : (online ? 'กำลังดาวน์โหลดรายชื่อ…' : 'ยังไม่มีรายชื่อในเครื่อง — ต่ออินเทอร์เน็ตครั้งแรกเพื่อดาวน์โหลด')"></p>
            </div>
            <button type="button" class="btn-ghost !py-1.5 text-sm" @click="loadOnline(true)" :disabled="!online || rosterBusy"><span :class="rosterBusy && 'animate-spin'"><?= icon('sync', 'w-4 h-4') ?></span>อัปเดตรายชื่อ</button>
        </div>
        <label class="search-field mt-3 !w-full"><?= icon('search', 'w-4 h-4') ?><input x-model="q" type="search" placeholder="พิมพ์รหัส (SP-…) / ชื่อ / นามสกุล / บ้านเลขที่ / HH-…" aria-label="ค้นหาข้อมูลประชากร" @keydown.escape="q = ''"></label>

        <div x-show="q.trim()" x-cloak class="mt-3">
            <div class="text-xs muted mb-2" x-text="'พบ ' + nf(hits.length) + ' คน' + (hits.length > 40 ? ' (แสดง 40 รายการแรก — พิมพ์เพิ่มเพื่อจำกัดผล)' : '')"></div>
            <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-2 max-h-[26rem] overflow-y-auto">
                <template x-for="r in hits.slice(0, 40)" :key="r.sample_code">
                    <button type="button" @click="sel = r" class="text-left rounded-lg border hairline p-3 hover:bg-[var(--surface-2)] flex gap-3 items-start" :class="sel && sel.sample_code === r.sample_code ? 'ring-2 ring-[var(--accent)]' : ''">
                        <span class="grid place-items-center w-9 h-9 rounded-lg text-white text-sm font-semibold num shrink-0" :style="'background:' + tcOf(r.alert_tier)" x-text="r.vuln_score"></span>
                        <span class="min-w-0">
                            <span class="block text-sm font-medium truncate" x-text="r.prefix + r.first_name + ' ' + (r.last_name || '')"></span>
                            <span class="block text-[11px] muted" x-text="r.sample_code + ' · ' + r.age + ' ปี · ' + r.gender + ' · ม.' + r.moo_no + ' ' + r.subvillage_name_th"></span>
                            <span class="block text-[11px] muted" x-text="'บ้านเลขที่ ' + (App.houseNo ? App.houseNo(r.house_no) : r.house_no || '—') + (r.house_code ? ' · ' + r.house_code : '') + ' · ' + (r.relation_to_head || '')"></span>
                        </span>
                    </button>
                </template>
            </div>
        </div>

        <!-- ข้อมูลทั้งหมดของคนที่เลือก -->
        <div x-show="sel" x-cloak class="mt-4 rounded-lg border hairline overflow-hidden">
            <template x-if="sel">
                <div>
                    <div class="flex flex-wrap items-center gap-3 p-4 surface-2">
                        <span class="grid place-items-center w-12 h-12 rounded-lg text-white text-lg font-semibold num" :style="'background:' + tcOf(sel.alert_tier)" x-text="sel.vuln_score"></span>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold" x-text="sel.prefix + sel.first_name + ' ' + (sel.last_name || '')"></div>
                            <div class="text-xs muted" x-text="sel.sample_code + ' · ' + sel.masked_cid + ' · สำรวจล่าสุด ' + (sel.last_surveyed_at ? new Date(sel.last_surveyed_at.replace(' ', 'T')).toLocaleDateString('th-TH') : '—')"></div>
                        </div>
                        <button type="button" class="btn-primary !py-2" x-show="sel.can_edit" @click="useRecord(sel)"><?= icon('pencil', 'w-4 h-4') ?>สำรวจซ้ำ / แก้ไขในแบบฟอร์ม</button>
                        <span class="text-xs muted" x-show="!sel.can_edit">ดูได้อย่างเดียว (แก้ไขได้เฉพาะข้อมูลที่ท่านบันทึก)</span>
                        <button type="button" class="chip" @click="sel = null" aria-label="ปิด"><?= icon('x', 'w-4 h-4') ?></button>
                    </div>
                    <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-3 p-4 text-sm">
                        <template x-for="[k, l] in detailFields" :key="k">
                            <div><dt class="text-[11px] muted" x-text="l"></dt><dd class="font-medium" x-text="fmt(k, sel[k])"></dd></div>
                        </template>
                    </dl>
                </div>
            </template>
        </div>
    </section>

    <div class="grid xl:grid-cols-[minmax(0,1fr)_400px] gap-5 items-start">
        <!-- form -->
        <form @submit.prevent="save()" class="card card-pad space-y-5" x-ref="form">
            <div class="flex items-center justify-between">
                <h3 class="card-title">แบบสำรวจภาคสนาม (ฉบับย่อสำหรับมือถือ/iPad)</h3>
                <span class="text-xs muted">ช่อง * จำเป็น</span>
            </div>
            <div x-show="m.resident_code" x-cloak class="flex flex-wrap items-center gap-2 rounded-lg p-3 text-sm" style="background:color-mix(in srgb, var(--accent) 12%, transparent)">
                <?= icon('pencil', 'w-4 h-4') ?><span class="flex-1">กำลังสำรวจซ้ำ/แก้ไขระเบียนเดิม <b x-text="m.resident_code"></b> — เมื่อซิงก์จะอัปเดตระเบียนนี้ ไม่สร้างรายชื่อใหม่</span>
                <button type="button" class="underline text-xs" @click="m = blank(); formKey++">ยกเลิก (บันทึกคนใหม่)</button>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="label">กลุ่มบ้าน *</label>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($subvillages as $sv): if (session('user')['assigned_moo'] && (int) session('user')['assigned_moo'] !== (int) $sv['moo_no']) continue; ?>
                            <label class="chip !py-2" :class="m.subvillage_id == <?= $sv['id'] ?> && 'active'">
                                <input type="radio" class="sr-only" value="<?= $sv['id'] ?>" x-model="m.subvillage_id" @change="houseNew = false">ม.<?= $sv['moo_no'] ?> <?= esc($sv['subvillage_name_th']) ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                </div>
                <!-- บ้าน: เลือกจากบ้านที่มีในระบบ แล้วเติมข้อมูลระดับบ้านให้อัตโนมัติ -->
                <div class="sm:col-span-2 rounded-lg surface-2 border hairline p-3" x-show="m.subvillage_id" x-cloak>
                    <label class="label">บ้านเลขที่ <span class="muted font-normal" x-show="houses.length">— เลือกจากบ้านที่มีในระบบ (<span class="num" x-text="houses.length"></span> หลัง) ระบบจะเติมนามสกุล ไฟฟ้า น้ำ การสัญจร สัญญาณ และพิกัดให้</span></label>
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] gap-2">
                        <select x-show="!houseNew && houses.length" class="input" @change="pickHouse($event.target.value)" aria-label="เลือกบ้าน">
                            <option value="">— เลือกบ้าน —</option>
                            <template x-for="h in houses" :key="h.no"><option :value="h.no" :selected="h.no === m.house_no" x-text="h.no + ' · ' + h.label + ' (' + h.members.length + ' คน)'"></option></template>
                        </select>
                        <input x-show="houseNew || !houses.length" x-model="m.house_no" class="input" placeholder="พิมพ์บ้านเลขที่ (บ้านใหม่ที่ยังไม่มีในระบบ)" aria-label="บ้านเลขที่">
                        <button type="button" x-show="houses.length" class="btn-ghost !py-2 whitespace-nowrap" @click="houseNew = !houseNew; m.house_no = ''" x-text="houseNew ? 'เลือกจากรายการ' : '+ บ้านใหม่'"></button>
                    </div>
                    <div x-show="house" class="mt-2">
                        <div class="text-xs muted mb-1.5">สมาชิกที่มีในระบบ — แตะชื่อเพื่อดึงข้อมูลเดิมมาสำรวจซ้ำ (ไม่ต้องพิมพ์ใหม่)</div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="r in (house ? house.members : [])" :key="r.sample_code">
                                <button type="button" class="chip !py-1 !text-xs" :disabled="!r.can_edit" :class="m.resident_code === r.sample_code && 'active'" @click="useRecord(r)" :title="r.sample_code" x-text="r.first_name + (r.relation_to_head ? ' · ' + r.relation_to_head : '') + ' · ' + r.age + ' ปี'"></button>
                            </template>
                        </div>
                    </div>
                </div>
                <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-2 sm:col-span-2">
                    <div><label class="label">คำนำหน้า *</label><select x-model="m.prefix" class="input" required><?php foreach ($o['prefix'] as $p): ?><option><?= $p ?></option><?php endforeach ?></select></div>
                    <div><label class="label">ชื่อ *</label><input x-model="m.first_name" required class="input"></div>
                </div>
                <div class="sm:col-span-2"><label class="label">นามสกุล <span class="muted font-normal" x-show="surnames.length">— แตะเพื่อเลือกนามสกุลที่มีในกลุ่มบ้านนี้</span></label>
                    <input x-model="m.last_name" class="input" list="ln-list" autocomplete="off">
                    <datalist id="ln-list"><template x-for="s in surnames" :key="s"><option :value="s"></option></template></datalist>
                    <div x-show="surnames.length" class="flex flex-wrap gap-1.5 mt-2">
                        <template x-for="s in surnames.slice(0, 8)" :key="s"><button type="button" class="chip !py-1 !text-xs" :class="m.last_name === s && 'active'" @click="m.last_name = s" x-text="s"></button></template>
                    </div>
                </div>
                <!-- ชื่อซ้ำกับคนที่มีในระบบ -->
                <div x-show="dupe" x-cloak class="sm:col-span-2 flex flex-wrap items-center gap-2 rounded-lg p-3 text-sm" style="background:color-mix(in srgb, #d28e05 16%, transparent)">
                    <?= icon('alert', 'w-4 h-4') ?><span class="flex-1">มีชื่อนี้ในระบบแล้ว: <b x-text="dupe ? dupe.sample_code + ' ' + dupe.prefix + dupe.first_name + ' ' + (dupe.last_name || '') + ' · ม.' + dupe.moo_no + ' บ้าน ' + dupe.house_no + ' · อายุ ' + dupe.age : ''"></b> — ถ้าเป็นคนเดียวกัน ใช้ข้อมูลเดิมแทนการพิมพ์ใหม่ เพื่อไม่ให้เกิดรายชื่อซ้ำ</span>
                    <button type="button" class="btn-primary !py-1.5" x-show="dupe && dupe.can_edit" @click="useRecord(dupe)">ใช้ข้อมูลเดิม</button>
                </div>
                <div>
                    <label class="label">เพศ *</label>
                    <div class="grid grid-cols-2 gap-2">
                        <?php foreach (['ชาย', 'หญิง'] as $g): ?><label class="chip justify-center !py-2.5 !text-sm" :class="m.gender === '<?= $g ?>' && 'active'"><input type="radio" class="sr-only" value="<?= $g ?>" x-model="m.gender"><?= $g ?></label><?php endforeach ?>
                    </div>
                </div>
                <div><label class="label">อายุ *</label><input type="number" inputmode="numeric" min="0" max="120" x-model.number="m.age" required class="input num"></div>
                <?php
                // อาชีพ 2 ระดับ: ประเภทอาชีพ → อาชีพ (หลายอาชีพ เลือกอาชีพหลัก) — กลุ่มอาชีพมาตรฐานเติมอัตโนมัติจากอาชีพหลัก
                ?>
                <div class="sm:col-span-2 rounded-lg surface-2 border hairline p-3">
                    <label class="label">อาชีพ * <span class="muted font-normal">— เลือกประเภทอาชีพ แล้วเลือกอาชีพ (เพิ่มได้หลายอาชีพ · ไม่มีในรายการ เลือก “อื่น ๆ (ระบุ)”)</span></label>
                    <template x-for="k in [formKey]" :key="k">
                        <div x-data="occPicker(m.occ_rows || [])" x-effect="m.occ_rows = out(); m.occ_main = mainOut(); const b = broadOf(); if (b) m.occupation = b">
                            <?= view('partials/occ_picker') ?>
                        </div>
                    </template>
                </div>
                <?php
                $fields = [
                    ['legal_card_type', 'เอกสารทะเบียนราษฎร *', true, 2], ['occupation', 'กลุ่มอาชีพมาตรฐาน * (อัตโนมัติจากอาชีพหลัก)', true, 1], ['health_right', 'สิทธิรักษาพยาบาล *', true, 1],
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

            <div x-show="warns.length" x-cloak class="rounded-lg border p-3 text-sm" style="border-color:color-mix(in srgb,var(--warn) 45%,transparent);background:color-mix(in srgb,var(--warn) 8%,var(--surface))" role="status">
                <div class="font-medium flex items-center gap-1.5" style="color:var(--warn)"><?= icon('alert', 'w-4 h-4') ?>ข้อควรตรวจ (<span x-text="warns.length"></span>) — ตรวจอีกครั้งก่อนบันทึก</div>
                <ul class="mt-1 list-disc pl-5 space-y-0.5"><template x-for="w in warns" :key="w"><li x-text="w"></li></template></ul>
            </div>
            <button class="btn-primary w-full !py-3 text-base"><?= icon('save', 'w-5 h-5') ?><span x-text="m.local_uuid ? 'บันทึกแทนรายการเดิมในคิว' : 'บันทึกลงเครื่อง (ออฟไลน์)'"></span></button>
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
                            <div class="text-sm font-medium truncate"><span x-text="q.prefix + q.first_name + ' ' + (q.last_name || '')"></span> <span x-show="q.resident_code" class="badge text-[10px]" style="background:var(--surface)" x-text="'อัปเดต ' + q.resident_code"></span></div>
                            <div class="text-[11px] muted" x-text="new Date(q.captured_at).toLocaleString('th-TH') + (q.latitude ? ' · GPS' : '') + (q.photo ? ' · มีรูปบ้าน' : '')"></div>
                            <div x-show="failOf(q)" class="text-[11px] mt-0.5" style="color:var(--crit)" x-text="failOf(q) ? '✕ ซิงก์ไม่ผ่าน: ' + errText(failOf(q)) : ''"></div>
                            <div x-show="!failOf(q) && checks(q).length" class="text-[11px] mt-0.5" style="color:var(--warn)" x-text="'⚠ ' + checks(q).join(' · ')"></div>
                        </div>
                        <button @click="editQueued(q)" class="muted hover:text-[var(--accent)]" title="แก้ไขรายการนี้"><?= icon('pencil', 'w-4 h-4') ?></button>
                        <button @click="remove(q.local_uuid)" class="muted hover:text-red-500" title="ลบ"><?= icon('x', 'w-4 h-4') ?></button>
                    </div>
                </template>
                <div x-show="!queue.length" class="text-center py-10 muted text-sm">
                    <?= icon('check', 'w-8 h-8 mx-auto mb-2 text-forest-500') ?>ไม่มีข้อมูลค้างซิงก์
                </div>
            </div>
            <div x-show="last" x-cloak class="mt-4 rounded-xl p-3 text-sm bg-forest-500/10 text-forest-700 dark:text-forest-400" x-text="last"></div>
            <div x-show="report" x-cloak class="mt-4 rounded-xl border hairline p-3 text-sm" role="status" aria-live="polite">
                <template x-if="report">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold">ผลการซิงก์ล่าสุด</span>
                            <span class="text-[11px] muted" x-text="report.at.toLocaleString('th-TH')"></span>
                        </div>
                        <div x-show="report.error" class="mt-2" style="color:var(--crit)" x-text="'ซิงก์ไม่สำเร็จ: ' + report.error + ' — ข้อมูลยังอยู่ในเครื่องครบ'"></div>
                        <div x-show="!report.error" class="mt-2 grid grid-cols-2 gap-1.5 text-center">
                            <div class="rounded-lg p-2" style="background:color-mix(in srgb,var(--ok,#0aac23) 10%,transparent)"><div class="text-lg font-semibold num" style="color:var(--ok,#0aac23)" x-text="report.ok.length"></div><div class="text-[11px] muted">สำเร็จ<span x-show="report.updated" x-text="' (แก้ไขเดิม ' + report.updated + ')'"></span></div></div>
                            <div class="rounded-lg p-2" :style="report.failed.length ? 'background:color-mix(in srgb,var(--crit) 10%,transparent)' : 'background:var(--surface-2)'"><div class="text-lg font-semibold num" :style="report.failed.length && 'color:var(--crit)'" x-text="report.failed.length"></div><div class="text-[11px] muted">ไม่สำเร็จ (ยังอยู่ในคิว)</div></div>
                        </div>
                        <div x-show="report.failed.length" class="mt-2">
                            <div class="text-xs font-medium" style="color:var(--crit)">สาเหตุที่ไม่สำเร็จ — กดแก้ไขที่รายการในคิว แล้วซิงก์ใหม่</div>
                            <ul class="mt-1 space-y-1 text-xs"><template x-for="f in report.failed" :key="f.local_uuid"><li><b x-text="f.name"></b>: <span x-text="errText(f)"></span></li></template></ul>
                        </div>
                        <div x-show="report.ok.length" class="mt-2 text-xs">
                            <div class="font-medium">บันทึกเข้าฐานข้อมูลแล้ว</div>
                            <div class="muted mt-0.5" x-text="report.ok.map((x) => x.name.trim() + ' → ' + x.code).join(' · ')"></div>
                        </div>
                        <div x-show="report.pics" class="mt-1 text-xs muted" x-text="'อัปโหลดรูปบ้าน ' + report.pics + ' รูป'"></div>
                        <div x-show="report.dups.length" class="mt-2 text-xs" style="color:var(--warn)">
                            <div class="font-medium">อาจซ้ำกับข้อมูลเดิม (นักวิเคราะห์จะตรวจในหน้าคุณภาพข้อมูล)</div>
                            <template x-for="d in report.dups" :key="d.code"><div x-text="d.name.trim() + ' (' + d.code + ') ≈ ' + d.possible_duplicates.map((p) => p.code + (p.match && p.match !== 'exact' ? ' (' + p.why + ')' : '')).join(', ')"></div></template>
                        </div>
                    </div>
                </template>
            </div>
            <p class="mt-4 text-[11px] muted leading-relaxed">ข้อมูลที่ซิงก์แล้วจะเข้าสู่สถานะ “ซิงก์จากโหมดออฟไลน์” และรอนักวิเคราะห์/หัวหน้างานอนุมัติก่อนขึ้น Dashboard ผู้บริหาร</p>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= view('partials/occ_picker', ['withScript' => true, 'scriptOnly' => true]) ?>
<script src="<?= base_url('assets/js/offline-survey.js') ?>?v=<?= @filemtime(FCPATH . 'assets/js/offline-survey.js') ?>"></script>
<script>
function fieldMode() {
    const blank = () => ({ occ_rows: [], occ_main: 0, subvillage_id: '', prefix: 'นาย', first_name: '', last_name: '', house_no: '', gender: '', age: '', legal_card_type: '', occupation: '', health_right: '',
        chronic_disease: 'ไม่มีโรคประจำตัว', vulnerability_group: 'กลุ่มทั่วไป', electricity_source: '', water_source: '', road_access: '', telecom_signal: 'ไม่มีสัญญาณโทรศัพท์',
        monthly_income_thb: 0, primary_urgent_need: '', latitude: '', longitude: '', consent_status: '', photo: '' });
    const FIELDS = ['subvillage_id', 'prefix', 'first_name', 'last_name', 'house_no', 'gender', 'age', 'legal_card_type', 'occupation', 'health_right', 'chronic_disease', 'vulnerability_group',
        'electricity_source', 'water_source', 'road_access', 'telecom_signal', 'monthly_income_thb', 'primary_urgent_need', 'latitude', 'longitude', 'consent_status'];
    let hc = null; // แคชรายการบ้าน (ไม่ต้อง reactive)
    const LABEL = { subvillage_id: 'กลุ่มบ้าน', prefix: 'คำนำหน้า', first_name: 'ชื่อ', last_name: 'นามสกุล', house_no: 'บ้านเลขที่', gender: 'เพศ', age: 'อายุ',
        legal_card_type: 'เอกสารทะเบียนราษฎร', occupation: 'กลุ่มอาชีพมาตรฐาน', health_right: 'สิทธิการรักษา', chronic_disease: 'โรคประจำตัว', vulnerability_group: 'กลุ่มเปราะบาง',
        electricity_source: 'แหล่งไฟฟ้า', water_source: 'แหล่งน้ำ', road_access: 'การสัญจร', telecom_signal: 'สัญญาณสื่อสาร', monthly_income_thb: 'รายได้ต่อเดือน',
        primary_urgent_need: 'ความต้องการเร่งด่วน', latitude: 'พิกัด', longitude: 'พิกัด', consent_status: 'ความยินยอม PDPA', _auth: 'สิทธิ์', _dup: 'ข้อมูลซ้ำ' };
    // ตรวจความสอดคล้องของข้อมูล (เตือน ไม่บังคับ) — ใช้ทั้งตอนกรอก ตอนบันทึก และก่อนซิงก์
    const checks = (m) => {
        const w = [], age = m.age === '' || m.age === null || m.age === undefined ? null : +m.age;
        const occ = m.occ_rows || [], NW = 'ไม่ได้ประกอบอาชีพ';
        const has = (n) => occ.some((o) => o.n === n);
        const working = occ.filter((o) => o.c && o.c !== NW);
        if (m.prefix && m.gender) {
            if (['นาย', 'ด.ช.'].includes(m.prefix) && m.gender !== 'ชาย') w.push('คำนำหน้า “' + m.prefix + '” แต่เลือกเพศ' + m.gender);
            if (['นาง', 'น.ส.', 'ด.ญ.'].includes(m.prefix) && m.gender !== 'หญิง') w.push('คำนำหน้า “' + m.prefix + '” แต่เลือกเพศ' + m.gender);
        }
        if (age !== null) {
            if (age < 0 || age > 120) w.push('อายุ ' + age + ' ปี ไม่อยู่ในช่วง 0–120');
            if (['ด.ช.', 'ด.ญ.'].includes(m.prefix) && age >= 15) w.push('คำนำหน้า ' + m.prefix + ' แต่อายุ ' + age + ' ปี (เด็กควรอายุต่ำกว่า 15)');
            if (['นาย', 'นาง', 'น.ส.'].includes(m.prefix) && age < 15) w.push('คำนำหน้า ' + m.prefix + ' แต่อายุ ' + age + ' ปี (ควรเป็น ด.ช./ด.ญ.)');
            if (age < 15 && working.length) w.push('อายุ ' + age + ' ปี แต่มีอาชีพ “' + working.map((o) => o.n).join(', ') + '”');
            if (age >= 7 && has('เด็กเล็ก (ยังไม่ถึงวัยเรียน)')) w.push('อาชีพ “เด็กเล็ก (ยังไม่ถึงวัยเรียน)” แต่อายุ ' + age + ' ปี');
            if (age < 3 && has('นักเรียน/นักศึกษา')) w.push('อายุ ' + age + ' ปี แต่อาชีพ “นักเรียน/นักศึกษา”');
            if (age > 30 && has('นักเรียน/นักศึกษา')) w.push('อาชีพ “นักเรียน/นักศึกษา” แต่อายุ ' + age + ' ปี');
            if (age < 60 && has('ผู้สูงอายุ (ไม่ได้ทำงาน)')) w.push('อาชีพ “ผู้สูงอายุ (ไม่ได้ทำงาน)” แต่อายุ ' + age + ' ปี');
            if (age < 60 && /ผู้สูงอายุ/.test(m.vulnerability_group || '')) w.push('กลุ่มเปราะบาง “' + m.vulnerability_group + '” แต่อายุ ' + age + ' ปี');
            if (age < 15 && +m.monthly_income_thb > 5000) w.push('อายุ ' + age + ' ปี แต่รายได้ ' + App.nf(+m.monthly_income_thb) + ' บาท/เดือน');
            if (m.vulnerability_group === 'หญิงตั้งครรภ์/หลังคลอด' && (m.gender === 'ชาย' || age < 12 || age > 55)) w.push('กลุ่ม “หญิงตั้งครรภ์/หลังคลอด” ไม่สอดคล้องกับเพศ/อายุ');
        }
        if (+m.monthly_income_thb > 100000) w.push('รายได้ ' + App.nf(+m.monthly_income_thb) + ' บาท/เดือน สูงผิดปกติ (พิมพ์เลขเกินหรือไม่)');
        if (occ.length > 1 && occ.some((o) => o.c === NW) && working.length) w.push('เลือก “ไม่ได้ประกอบอาชีพ” พร้อมกับอาชีพอื่น');
        if (!String(m.house_no || '').trim()) w.push('ยังไม่ระบุบ้านเลขที่');
        return w;
    };
    const FAIL_KEY = 'sync-fail';
    const loadFail = () => { try { return JSON.parse(localStorage.getItem(FAIL_KEY) || '{}'); } catch (e) { return {}; } };
    return {
        blank, formKey: 0, roster: [], rosterAt: null, rosterBusy: false, q: '', sel: null, houseNew: false,
        // บ้านในกลุ่มบ้านที่เลือก (จากรายชื่อที่โหลดเก็บไว้ในเครื่อง ใช้ได้แม้ออฟไลน์)
        get houses() {
            const sv = String(this.m.subvillage_id || '');
            if (!sv) return [];
            if (hc && hc.sv === sv && hc.n === this.roster.length) return hc.list;
            const map = {};
            this.roster.forEach((r) => {
                if (String(r.subvillage_id) !== sv || !r.house_no) return;
                (map[r.house_no] ??= { no: r.house_no, members: [] }).members.push(r);
            });
            const list = Object.values(map).map((h) => {
                const head = h.members.find((r) => r.relation_to_head === 'หัวหน้าครัวเรือน') || h.members[0];
                return { ...h, head, label: 'บ้าน' + head.prefix + head.first_name + (head.last_name && head.last_name[0] !== '(' ? ' ' + head.last_name : '') };
            }).sort((a, b) => a.no.localeCompare(b.no, 'th', { numeric: true }));
            hc = { sv, n: this.roster.length, list };
            return list;
        },
        get house() { return this.houseNew ? null : (this.houses.find((h) => h.no === this.m.house_no) || null); },
        get surnames() {
            const c = {};
            const src = this.house ? this.house.members : this.houses.flatMap((h) => h.members);
            src.forEach((r) => { if (r.last_name) c[r.last_name] = (c[r.last_name] || 0) + 1; });
            return Object.keys(c).sort((a, b) => c[b] - c[a]);
        },
        get dupe() {
            const fn = (this.m.first_name || '').trim(), ln = (this.m.last_name || '').trim();
            if (this.m.resident_code || fn.length < 2) return null;
            return this.roster.find((r) => r.first_name === fn && (r.last_name || '') === ln) || null;
        },
        pickHouse(no, quiet) {
            this.m.house_no = no;
            const h = this.houses.find((x) => x.no === no);
            if (!h) return;
            const src = h.head;
            if (!this.m.last_name && src.last_name) this.m.last_name = src.last_name;
            ['electricity_source', 'water_source', 'road_access', 'telecom_signal'].forEach((k) => { if (src[k]) this.m[k] = src[k]; });
            if (!this.m.latitude && src.latitude) { this.m.latitude = String(src.latitude); this.m.longitude = String(src.longitude); this.acc = null; }
            if (!quiet) App.toast('เติมข้อมูลบ้านเลขที่ ' + no + ' แล้ว (ไฟฟ้า น้ำ การสัญจร สัญญาณ พิกัด) — ตรวจและแก้ได้', 'success');
        },
        detailFields: [['moo_no', 'หมู่ที่'], ['subvillage_name_th', 'กลุ่มบ้าน'], ['house_no', 'บ้านเลขที่'], ['house_code', 'รหัสครัวเรือน'], ['relation_to_head', 'ความสัมพันธ์กับหัวหน้าครัวเรือน'],
            ['gender', 'เพศ'], ['age', 'อายุ (ปี)'], ['nationality', 'สัญชาติ'], ['legal_card_type', 'เอกสารทะเบียนราษฎร'], ['education_level', 'ระดับการศึกษา'], ['school_status', 'สถานะการเรียน'],
            ['occ', 'อาชีพ (ละเอียด)'], ['occupation', 'กลุ่มอาชีพมาตรฐาน'], ['monthly_income_thb', 'รายได้ต่อเดือน (บาท)'], ['health_right', 'สิทธิรักษาพยาบาล'], ['chronic_disease', 'โรคประจำตัว'], ['vulnerability_group', 'กลุ่มเปราะบาง'],
            ['electricity_source', 'แหล่งไฟฟ้า'], ['water_source', 'แหล่งน้ำ'], ['road_access', 'การสัญจร'], ['telecom_signal', 'สัญญาณสื่อสาร'], ['primary_urgent_need', 'ความต้องการเร่งด่วน'],
            ['consent_status', 'ความยินยอม PDPA'], ['workflow_status', 'สถานะระเบียน'], ['latitude', 'พิกัด']],
        fmt(k, v) {
            if (v === null || v === undefined || v === '') return '—';
            if (k === 'monthly_income_thb') return App.nf(v);
            if (k === 'house_no') return App.houseNo ? App.houseNo(v) : v;
            if (k === 'occ') return Array.isArray(v) && v.length ? v.map((x) => x.n + (x.m ? ' (หลัก)' : '')).join(', ') : '—';
            if (k === 'consent_status') return { given: 'ยินยอม', refused: 'ปฏิเสธ', pending: 'ยังไม่ได้ขอ' }[v] || v;
            if (k === 'latitude') return (+v).toFixed(5) + ', ' + (+this.sel.longitude).toFixed(5);
            return v;
        },
        get hits() {
            const terms = this.q.trim().toLowerCase().split(/\s+/).filter(Boolean);
            if (!terms.length) return [];
            return this.roster.filter((r) => {
                const hay = (r._hay ??= [r.sample_code, r.prefix + r.first_name, r.first_name, r.last_name, r.house_no, r.house_code, r.subvillage_name_th].join(' ').toLowerCase());
                return terms.every((t) => hay.includes(t));
            });
        },
        async loadOnline(manual) {
            if (!navigator.onLine) return;
            this.rosterBusy = true;
            try { const d = await fetchRoster(); this.roster = d.rows; this.rosterAt = d.at; if (manual) App.toast('อัปเดตรายชื่อ ' + App.nf(d.rows.length) + ' คนแล้ว', 'success'); }
            catch (e) { if (manual) App.toast(e.message, 'error'); }
            this.rosterBusy = false;
        },
        useRecord(r) {
            const m = blank();
            FIELDS.forEach((k) => { if (r[k] !== null && r[k] !== undefined) m[k] = typeof m[k] === 'string' ? String(r[k]) : r[k]; });
            m.age = +r.age; m.monthly_income_thb = +r.monthly_income_thb || 0;
            m.resident_code = r.sample_code; m.base_updated_at = r.updated_at;
            m.occ_rows = Array.isArray(r.occ) ? r.occ.map((x) => ({ c: x.c, n: x.n, m: x.m })) : [];
            this.m = m; this.formKey++; this.sel = null; this.q = '';
            this.$nextTick(() => this.$refs.form.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            App.toast('ดึงข้อมูล ' + r.sample_code + ' ลงแบบฟอร์มแล้ว — แก้ไขแล้วกดบันทึก', 'success');
        },
        nf: (n) => App.nf(n),
        m: blank(), queue: [], online: navigator.onLine, syncing: false, locating: false, acc: null, last: '', report: null, fail: loadFail(),
        checks, LABEL,
        get warns() { return checks(this.m); },
        failOf(q) { return this.fail[q.local_uuid] || null; },
        errText(f) { return Object.entries(f.errors || {}).map(([k, v]) => (LABEL[k] || k) + ': ' + v).join(' · '); },
        // แก้ไขรายการในคิว (บันทึกทับรายการเดิม ไม่สร้างซ้ำ)
        editQueued(q) {
            this.m = Object.assign(blank(), JSON.parse(JSON.stringify(q)));
            this.formKey++; this.houseNew = !this.houses.some((h) => h.no === this.m.house_no);
            this.$nextTick(() => this.$refs.form.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            App.toast('เปิดรายการในคิวมาแก้ไข — กดบันทึกเพื่อแทนที่รายการเดิม', 'info');
        },
        get sc() { return scoreOffline(this.m); },
        tcOf: (t) => ({ red: '#dc3c3d', yellow: '#d28e05', green: '#0aac23' }[t] || (/^แดง/.test(t || '') ? '#dc3c3d' : /^เหลือง/.test(t || '') ? '#d28e05' : '#0aac23')),
        tc() { return this.tcOf(this.sc.tier); },
        async init() {
            await this.refresh();
            const cached = await loadRoster();
            if (cached) { this.roster = cached.rows; this.rosterAt = cached.at; }
            this.loadOnline(false);
            window.addEventListener('online', () => { this.online = true; if (this.queue.length) this.sync(); });
            window.addEventListener('offline', () => (this.online = false));
        },
        async refresh() { this.queue = await listOfflineQueue(); },
        async save() {
            if (!this.m.subvillage_id) return App.toast('กรุณาเลือกกลุ่มบ้าน', 'error');
            if (!this.m.gender) return App.toast('กรุณาเลือกเพศ', 'error');
            if (!this.m.occ_rows || !this.m.occ_rows.length) return App.toast('กรุณาเลือกประเภทอาชีพและอาชีพอย่างน้อย 1 รายการ', 'error');
            if (!this.m.consent_status) return App.toast('กรุณาบันทึกผลการขอความยินยอม PDPA', 'error');
            if (this.m.age === '' || this.m.age === null || +this.m.age < 0 || +this.m.age > 120) return App.toast('กรุณากรอกอายุ 0–120 ปี', 'error');
            const w = checks(this.m);
            if (w.length && !confirm('พบข้อควรตรวจ ' + w.length + ' ข้อ:\n• ' + w.join('\n• ') + '\n\nข้อมูลถูกต้องแล้ว บันทึกต่อหรือไม่?')) return;
            const same = !this.m.resident_code && this.queue.find((q) => q.first_name.trim() === this.m.first_name.trim() && (q.last_name || '').trim() === (this.m.last_name || '').trim() && q.subvillage_id == this.m.subvillage_id);
            if (same && !confirm('มีชื่อนี้ในคิวของเครื่องนี้แล้ว (บันทึกเมื่อ ' + new Date(same.captured_at).toLocaleString('th-TH') + ') — บันทึกซ้ำหรือไม่?')) return;
            const editing = this.m.local_uuid;
            await saveSurveyOffline(JSON.parse(JSON.stringify(this.m)));
            if (editing && this.fail[editing]) { delete this.fail[editing]; localStorage.setItem(FAIL_KEY, JSON.stringify(this.fail)); }
            App.toast('บันทึกลงเครื่องแล้ว — คะแนน ' + this.sc.score, 'success');
            const keep = this.m.subvillage_id;
            const keepHouse = this.houseNew ? '' : this.m.house_no;
            this.m = blank(); this.formKey++; this.m.subvillage_id = keep; this.acc = null;
            if (keepHouse) this.pickHouse(keepHouse, true); // บันทึกคนถัดไปในบ้านเดียวกันได้ทันที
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
            // เตือนก่อนซิงก์: รายการที่มีข้อควรตรวจ
            const flagged = this.queue.map((q) => [q, checks(q)]).filter(([, w]) => w.length);
            if (flagged.length && !confirm('มี ' + flagged.length + ' รายการที่มีข้อควรตรวจ:\n' + flagged.slice(0, 8).map(([q, w]) => '• ' + q.first_name + ' ' + (q.last_name || '') + ': ' + w[0] + (w.length > 1 ? ' (+' + (w.length - 1) + ')' : '')).join('\n') + (flagged.length > 8 ? '\n…' : '') + '\n\nซิงก์ทั้งหมดเลยหรือไม่? (กด “ยกเลิก” เพื่อกลับไปแก้ก่อน)')) return;
            this.syncing = true;
            const names = Object.fromEntries(this.queue.map((q) => [q.local_uuid, (q.prefix || '') + q.first_name + ' ' + (q.last_name || '')]));
            try {
                const r = await syncOfflineQueueToServer();
                if (r.synced) this.loadOnline(false);
                const ok = (r.records || []).map((x) => Object.assign({ name: names[x.local_uuid] || x.code }, x));
                const failed = (r.failed || []).map((x) => Object.assign({ name: names[x.local_uuid] || 'ไม่ทราบชื่อ' }, x));
                // จำรายการที่ไม่ผ่าน (แสดงในคิวจนกว่าจะแก้/ซิงก์ผ่าน)
                const fail = {};
                failed.forEach((x) => { if (x.local_uuid) fail[x.local_uuid] = { at: Date.now(), errors: x.errors }; });
                this.fail = fail; localStorage.setItem(FAIL_KEY, JSON.stringify(fail));
                this.report = { at: new Date(), ok, failed, dups: ok.filter((x) => x.possible_duplicates && x.possible_duplicates.length), pics: ok.filter((x) => x.photo).length, updated: ok.filter((x) => x.updated).length };
                this.last = '';
                App.toast(failed.length ? 'ซิงก์สำเร็จ ' + ok.length + ' · ไม่สำเร็จ ' + failed.length + ' รายการ — ดูสาเหตุด้านขวา' : 'ซิงก์สำเร็จ ' + ok.length + ' รายการ', failed.length ? 'warn' : 'success');
            } catch (e) {
                this.report = { at: new Date(), error: e.message, ok: [], failed: [], dups: [], pics: 0, updated: 0 };
                App.toast(e.message, 'error');
            }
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
