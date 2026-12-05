<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?= view('settings/_tabs', ['tab' => 'registry']) ?>
<?php $hasKey = \App\Libraries\Branding::hasSecret('registry_api_key'); ?>
<div class="grid xl:grid-cols-[minmax(0,1fr)_420px] gap-5 items-start" x-data="{ mode: '<?= esc(old('registry_mode', $b['registry_mode']), 'js') ?>' }">
    <form method="post" action="<?= site_url('settings/registry') ?>" class="space-y-5">
        <?= csrf_field() ?>
        <section class="card card-pad reveal">
            <h3 class="card-title flex items-center gap-2"><?= icon('link', 'w-5 h-5 text-sbpac-500') ?>การเชื่อมต่อระบบทะเบียนราษฎร (ส่วนกลาง)</h3>
            <p class="card-sub">ตรวจสอบสถานะบุคคลกับฐานข้อมูลทะเบียนราษฎรผ่าน Gateway ที่ได้รับอนุญาต</p>
            <div class="mt-5 grid sm:grid-cols-3 gap-3">
                <?php foreach ([
                    'off'     => ['ปิดการเชื่อมต่อ', 'ไม่มีปุ่มตรวจสอบ'],
                    'sandbox' => ['โหมดจำลอง (Sandbox)', 'สาธิต/ฝึกอบรม — ไม่ติดต่อระบบภายนอก'],
                    'api'     => ['เชื่อมต่อจริง (API)', 'ต้องได้รับอนุญาตจากกรมการปกครอง'],
                ] as $k => [$l, $d]): ?>
                    <label class="rounded-lg border-2 p-4 cursor-pointer transition" :class="mode === '<?= $k ?>' ? 'border-sbpac-500 bg-sbpac-500/5' : 'hairline'">
                        <input type="radio" name="registry_mode" value="<?= $k ?>" x-model="mode" class="sr-only">
                        <span class="font-semibold text-sm block"><?= $l ?></span><span class="text-xs muted"><?= $d ?></span>
                    </label>
                <?php endforeach ?>
            </div>
            <div x-show="mode === 'api'" x-cloak class="mt-5 grid sm:grid-cols-6 gap-4">
                <div class="sm:col-span-6"><label class="label">Endpoint (HTTPS)</label><input name="registry_endpoint" value="<?= esc(old('registry_endpoint', $b['registry_endpoint'])) ?>" class="input num" placeholder="https://gateway.example.go.th/civil-registry/v1"></div>
                <div class="sm:col-span-2"><label class="label">รหัสหน่วยงาน</label><input name="registry_agency" value="<?= esc(old('registry_agency', $b['registry_agency'])) ?>" class="input num"></div>
                <div class="sm:col-span-3"><label class="label">API Key / Token</label><input type="password" name="registry_api_key" class="input" autocomplete="new-password" placeholder="<?= $hasKey ? '•••••••• (บันทึกแล้ว)' : 'ยังไม่ได้ตั้ง' ?>">
                    <?php if ($hasKey): ?><label class="flex items-center gap-2 text-xs mt-1.5 muted"><input type="checkbox" name="clear_key" value="1" class="rounded"> ลบ Key ที่บันทึกไว้</label><?php endif ?></div>
                <div class="sm:col-span-1"><label class="label">Timeout (วิ)</label><input type="number" name="registry_timeout" min="3" max="60" value="<?= (int) $b['registry_timeout'] ?>" class="input num"></div>
            </div>
            <div x-show="mode === 'sandbox'" class="mt-5 rounded-xl p-3 text-xs leading-relaxed bg-amber-500/10 text-amber-800 dark:text-amber-200">
                <b>โหมดจำลอง:</b> ผลการตรวจสอบสร้างจากข้อมูลในระบบนี้เอง เพื่อสาธิตขั้นตอนการทำงาน (ปุ่มตรวจสอบ ประวัติ สถิติ) — <u>ไม่ใช่ผลจากฐานข้อมูลทะเบียนราษฎรจริง</u> ทุกผลลัพธ์จะติดป้าย “จำลอง”
            </div>
        </section>
        <button class="btn-primary !px-8 !py-3"><?= icon('save', 'w-4 h-4') ?>บันทึกและทดสอบการเชื่อมต่อ</button>
    </form>

    <aside class="space-y-4">
        <div class="card card-pad text-xs leading-relaxed">
            <div class="font-semibold text-sm mb-2">ขั้นตอนเปิดใช้การเชื่อมต่อจริง</div>
            <ol class="list-decimal pl-5 space-y-1 muted">
                <li>ทำหนังสือขอใช้ข้อมูลทะเบียนราษฎรถึงกรมการปกครอง (สำนักบริหารการทะเบียน) ระบุวัตถุประสงค์และฐานกฎหมายตาม PDPA</li>
                <li>จัดทำข้อตกลงการเชื่อมโยงข้อมูล (Data Sharing Agreement) และได้รับรหัสหน่วยงาน/สิทธิ์เข้าถึง</li>
                <li>เชื่อมผ่านเครือข่ายภาครัฐ/Gateway ที่กำหนด (เช่น ศูนย์ Linkage Center หรือ GDX) และตั้งค่า Endpoint + Key ที่หน้านี้</li>
                <li>ทดสอบด้วยปุ่ม “บันทึกและทดสอบ” (เรียก <code>GET /health</code>)</li>
            </ol>
        </div>
        <details class="card card-pad text-xs">
            <summary class="text-sm font-semibold cursor-pointer">สัญญาข้อมูล (JSON contract) สำหรับ Gateway</summary>
            <pre class="mt-3 whitespace-pre-wrap surface-2 rounded-xl p-3 leading-relaxed">POST {endpoint}/verify
Authorization: Bearer {api_key}
X-Agency-Code: {agency}

{ "pid": "1234567890123",
  "first_name": "…", "last_name": "…",
  "birth_year_be": 2530, "request_id": "…" }

→ 200
{ "found": true,
  "status": "alive|deceased|moved_out|unknown",
  "name_match": true,
  "card_type": "…", "nationality": "…",
  "house_registration": "…", "address": "…",
  "message": "…" }

GET {endpoint}/health → 200</pre>
        </details>
    </aside>
</div>
<?= $this->endSection() ?>
