<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'ai']) ?>
<?php $hasKey = \App\Libraries\Branding::hasSecret('gemini_api_key'); ?>
<div class="grid xl:grid-cols-[minmax(0,1fr)_420px] gap-5 items-start" x-data="{ models: [], loading: false, model: '<?= esc(old('gemini_model', $b['gemini_model']), 'js') ?>',
    async load() { this.loading = true; try { this.models = (await App.api('settings/ai/models', { method: 'POST' })).models; App.toast('พบ ' + this.models.length + ' โมเดล', 'success'); } catch (e) { App.toast(e.message, 'error'); } this.loading = false; } }">
    <form method="post" action="<?= site_url('settings/ai') ?>" class="space-y-5">
        <?= csrf_field() ?>
        <section class="card card-pad reveal">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="card-title flex items-center gap-2"><?= icon('sparkles', 'w-5 h-5 text-royal-500') ?>AI สรุปข้อมูลด้วย Google Gemini</h3>
                    <p class="card-sub">ปุ่ม “สรุปด้วย AI” บนแดชบอร์ด หน้าประชากร ครัวเรือน และการช่วยเหลือ + แนบในอีเมลสรุปผู้บริหาร</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="ai_enabled" value="1" class="sr-only peer" <?= $b['ai_enabled'] === '1' ? 'checked' : '' ?>>
                    <span class="w-12 h-7 rounded-full bg-slate-300 dark:bg-white/15 peer-checked:bg-forest-600 transition"></span>
                    <span class="absolute left-1 top-1 w-5 h-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                </label>
            </div>
            <div class="mt-5 space-y-4">
                <div>
                    <label class="label">Gemini API Key</label>
                    <input type="password" name="gemini_api_key" class="input" autocomplete="new-password" placeholder="<?= $hasKey ? '•••••••• (บันทึกแล้ว — เว้นว่างเพื่อคงเดิม)' : 'วาง API Key จาก Google AI Studio' ?>">
                    <p class="text-[11px] muted mt-1">สร้างได้ที่ Google AI Studio → Get API key · ถูกเข้ารหัส AES-256 ก่อนจัดเก็บ และส่งผ่าน header เท่านั้น</p>
                    <?php if ($hasKey): ?><label class="flex items-center gap-2 text-xs mt-1.5 muted"><input type="checkbox" name="clear_key" value="1" class="rounded"> ลบ API Key ที่บันทึกไว้</label><?php endif ?>
                </div>
                <div class="grid sm:grid-cols-[minmax(0,1fr)_auto] gap-2 items-end">
                    <div><label class="label">โมเดล</label>
                        <input name="gemini_model" x-model="model" list="gm-list" class="input num" required>
                        <datalist id="gm-list"><template x-for="m in models" :key="m.id"><option :value="m.id" x-text="m.name"></option></template></datalist>
                    </div>
                    <button type="button" @click="load()" :disabled="loading" class="btn-ghost" <?= $hasKey ? '' : 'disabled title="บันทึก API Key ก่อน"' ?>><?= icon('sync', 'w-4 h-4') ?><span x-text="loading ? 'กำลังดึง…' : 'ดึงรายชื่อโมเดล'"></span></button>
                </div>
                <div x-show="models.length" class="flex flex-wrap gap-1.5"><template x-for="m in models.slice(0, 14)" :key="m.id"><button type="button" @click="model = m.id" class="chip" :class="model === m.id && 'active'" x-text="m.id"></button></template></div>
                <p class="text-[11px] muted">ค่าเริ่มต้น <code>gemini-3.8-flash</code> (เร็ว คุ้มค่า เหมาะกับงานสรุป) · กด “ดึงรายชื่อโมเดล” เพื่อดูโมเดลที่ API Key ของคุณใช้ได้จริง</p>
                <div class="w-48"><label class="label">เก็บแคชบทสรุป (ชั่วโมง)</label><input type="number" name="ai_cache_hours" min="1" max="168" value="<?= (int) $b['ai_cache_hours'] ?>" class="input num"></div>
            </div>
        </section>
        <button class="btn-primary !px-8 !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึกการตั้งค่า AI</button>
    </form>

    <aside class="space-y-4">
        <div class="card card-pad">
            <div class="flex items-center gap-2 text-sm font-semibold"><?= icon('lock', 'w-4 h-4 text-forest-600') ?>การคุ้มครองข้อมูลส่วนบุคคล</div>
            <ul class="mt-2 text-xs leading-relaxed list-disc pl-5 muted space-y-1">
                <li>ส่งไปยัง Gemini เฉพาะ <b>สถิติรวม</b> (จำนวน ร้อยละ อัตรา) — ไม่มีชื่อ เลขประจำตัว พิกัดบ้าน หรือรูปภาพ</li>
                <li>บทสรุปเก็บในระบบและบันทึก Audit Log ทุกครั้งที่สร้าง</li>
                <li>AI อาจสรุปคลาดเคลื่อน — ระบบกำหนดให้ใช้เฉพาะตัวเลขที่ส่งไป และแสดงคำเตือนให้ตรวจสอบก่อนอ้างอิง</li>
            </ul>
        </div>
        <details class="card card-pad">
            <summary class="text-sm font-semibold cursor-pointer">ดูข้อมูลที่จะส่งให้ AI (ตัวอย่าง: ภาพรวม)</summary>
            <pre class="mt-3 text-[11px] leading-relaxed whitespace-pre-wrap max-h-96 overflow-y-auto surface-2 rounded-xl p-3"><?= esc($preview) ?></pre>
        </details>
        <div class="card overflow-hidden">
            <div class="px-4 py-3 text-sm font-semibold border-b hairline">บทสรุปที่สร้างล่าสุด</div>
            <ul class="divide-y text-sm" style="border-color:var(--border)">
                <?php foreach ($history as $h): ?>
                    <li class="px-4 py-2.5 flex justify-between gap-2"><span><?= esc(\App\Libraries\Gemini::SCOPES[$h['scope']] ?? $h['scope']) ?><?= $h['scope_moo'] ? ' · ม.' . $h['scope_moo'] : '' ?></span><span class="text-[11px] muted text-right"><?= esc($h['model']) ?><br><?= thdate($h['created_at'], true) ?></span></li>
                <?php endforeach ?>
                <?php if (! $history): ?><li class="px-4 py-6 text-center muted">ยังไม่มี</li><?php endif ?>
            </ul>
        </div>
    </aside>
</div>
<?= $this->endSection() ?>
