<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$errors = session('errors') ?? [];
$sel = static function (string $name, array $opts, string $label, bool $req = false, ?string $default = null) use ($errors) {
    $cur = old($name, $default);
    $h   = '<div><label class="label">' . $label . ($req ? ' <span class="text-red-500">*</span>' : '') . '</label><select name="' . $name . '" x-model="m.' . $name . '" class="input' . (isset($errors[$name]) ? ' !border-red-500' : '') . '"' . ($req ? ' required' : '') . '>';
    $h .= '<option value="">— เลือก —</option>';
    foreach ($opts as $o) {
        $h .= '<option' . ($cur === $o ? ' selected' : '') . '>' . esc($o) . '</option>';
    }
    $h .= '</select>' . (isset($errors[$name]) ? '<p class="text-xs text-red-500 mt-1">' . esc($errors[$name]) . '</p>' : '') . '</div>';

    return $h;
};
$o = $options;
?>
<?php $editing = isset($rec); ?>
<form method="post" action="<?= $editing ? site_url('residents/update/' . $rec['sample_code']) : site_url('residents/store') ?>" x-data="surveyForm()" class="grid xl:grid-cols-[minmax(0,1fr)_380px] gap-5 items-start">
    <?= csrf_field() ?>
    <div class="space-y-5">
        <div class="">
            <h2 class="text-xl sm:text-2xl font-semibold"><?= $editing ? 'แก้ไขข้อมูล ' . esc($rec['sample_code']) : 'แบบสำรวจมาตรฐาน จปฐ. รายบุคคล' ?></h2>
            <?php if ($editing): ?><input type="hidden" name="base_updated_at" value="<?= esc(old('base_updated_at', $rec['updated_at'])) ?>"><?php endif ?>
            <p class="text-sm muted mt-1">ระบบคำนวณดัชนีความเปราะบางให้อัตโนมัติขณะกรอก · <?= $editing ? (can('field_officer') ? 'เมื่อบันทึก ระเบียนจะกลับไปสถานะ “รอตรวจสอบ” เพื่อให้หัวหน้างานอนุมัติอีกครั้ง' : 'คะแนนและระดับแจ้งเตือนจะคำนวณใหม่ทันทีเมื่อบันทึก') : 'ข้อมูลใหม่จะอยู่ในสถานะ “รอตรวจสอบ” จนกว่าหัวหน้างานอนุมัติ' ?></p>
        </div>

        <?php if ($dups = session('dups')): ?>
            <section class="rounded-lg border p-4" style="border-color:color-mix(in srgb,var(--warn) 45%,var(--border));background:color-mix(in srgb,var(--warn) 8%,var(--surface))" role="alert">
                <div class="font-semibold flex items-center gap-2"><?= icon('alert', 'w-4 h-4') ?>พบรายชื่อที่อาจเป็นคนเดียวกัน <?= count($dups) ?> รายการ</div>
                <ul class="mt-2 text-sm space-y-1">
                    <?php foreach ($dups as $d): ?><li><a class="underline" target="_blank" href="<?= site_url('residents') ?>?highlight=<?= esc($d['code']) ?>"><?= esc($d['code']) ?></a> · <?= esc($d['name']) ?> · อายุ <?= $d['age'] ?> ปี · ม.<?= $d['moo'] ?> บ้านเลขที่ <?= esc($d['house']) ?><?php if (! empty($d['why'])): ?> <span class="chip !py-0 text-[11px]"><?= esc($d['why']) ?></span><?php endif ?></li><?php endforeach ?>
                </ul>
                <label class="mt-3 flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="confirm_duplicate" value="1" class="w-4 h-4"> ตรวจสอบแล้ว ยืนยันว่าเป็นคนละคน</label>
            </section>
        <?php endif ?>
        <?php if (($conf = session('conflict')) !== null && $editing): ?>
            <section class="rounded-lg border p-4" style="border-color:color-mix(in srgb,var(--crit) 40%,var(--border));background:color-mix(in srgb,var(--crit) 6%,var(--surface))" role="alert">
                <div class="font-semibold flex items-center gap-2"><?= icon('alert', 'w-4 h-4') ?>ระเบียนนี้ถูกแก้ไขโดยผู้อื่นหลังจากที่ท่านเปิดฟอร์ม</div>
                <?php if ($conf): ?>
                    <ul class="mt-2 text-sm space-y-1"><?php foreach ($conf as $c): ?><li><?= esc(\App\Libraries\Monitoring::TRACKED[$c['field']] ?? $c['field']) ?> → <b><?= esc((string) $c['new_value']) ?></b> <span class="muted">โดย <?= esc($c['full_name'] ?? '—') ?> · <?= esc($c['changed_at']) ?></span></li><?php endforeach ?></ul>
                <?php endif ?>
                <p class="text-sm mt-2">แนะนำ: <a class="underline" href="<?= site_url('residents/edit/' . $rec['sample_code']) ?>">โหลดข้อมูลล่าสุด</a> แล้วแก้ไขใหม่ หรือยืนยันบันทึกทับด้านล่าง</p>
                <label class="mt-2 flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="force_overwrite" value="1" class="w-4 h-4"> บันทึกทับข้อมูลของผู้อื่น</label>
            </section>
        <?php endif ?>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><span class="grid place-items-center w-7 h-7 rounded-lg bg-sbpac-600 text-white text-xs">1</span>ที่ตั้งและข้อมูลบุคคล</h3>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="label">กลุ่มบ้าน <span class="text-red-500">*</span></label>
                    <select name="subvillage_id" class="input" required x-model="m.subvillage_id">
                        <option value="">— เลือก —</option>
                        <?php foreach ($subvillages as $sv): ?>
                            <option value="<?= $sv['id'] ?>" <?= old('subvillage_id') == $sv['id'] ? 'selected' : '' ?>>หมู่ <?= $sv['moo_no'] ?> · <?= esc($sv['subvillage_name_th']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <?php if (isset($errors['subvillage_id'])): ?><p class="text-xs text-red-500 mt-1"><?= esc($errors['subvillage_id']) ?></p><?php endif ?>
                </div>
                <div><label class="label">บ้านเลขที่</label><input name="house_no" value="<?= esc(old('house_no')) ?>" class="input" placeholder="เช่น 125/ม.6"></div>
                <div><label class="label">ความสัมพันธ์กับหัวหน้าครัวเรือน</label><select name="relation_to_head" class="input"><?php foreach (\App\Libraries\ResidentService::RELATIONS as $rl): ?><option <?= old('relation_to_head', 'หัวหน้าครัวเรือน') === $rl ? 'selected' : '' ?>><?= $rl ?></option><?php endforeach ?></select><p class="text-[11px] muted mt-1">บ้านเลขที่เดียวกันในกลุ่มบ้านเดียวกัน = ครอบครัวเดียวกัน (ระบบนับจำนวนสมาชิกให้อัตโนมัติ)</p></div>
                <div><label class="label">เลขประจำตัว 13 หลัก (เข้ารหัส AES-256)<?= $editing ? ' · เว้นว่าง = ใช้เลขเดิม' : '' ?></label><input name="cid" inputmode="numeric" maxlength="17" class="input num" placeholder="x-xxxx-xxxxx-xx-x" autocomplete="off"></div>
                <?= $sel('prefix', $o['prefix'], 'คำนำหน้า', true) ?>
                <div><label class="label">ชื่อ <span class="text-red-500">*</span></label><input name="first_name" value="<?= esc(old('first_name')) ?>" required class="input"></div>
                <div><label class="label">นามสกุล</label><input name="last_name" value="<?= esc(old('last_name')) ?>" class="input" placeholder="เว้นว่างได้หากไม่มีนามสกุล"></div>
                <div>
                    <label class="label">เพศ <span class="text-red-500">*</span></label>
                    <div class="grid grid-cols-2 gap-2">
                        <?php foreach (['ชาย', 'หญิง'] as $g): ?>
                            <label class="chip justify-center !py-2.5 !text-sm" :class="m.gender === '<?= $g ?>' && 'active'">
                                <input type="radio" name="gender" value="<?= $g ?>" x-model="m.gender" class="sr-only" required><?= $g ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                </div>
                <div><label class="label">อายุ (ปี) <span class="text-red-500">*</span></label><input type="number" name="age" min="0" max="120" required x-model.number="m.age" class="input num"></div>
                <?= $sel('ethnicity', $o['ethnicity'], 'ชาติพันธุ์', false, $o['ethnicity'][0]) ?>
                <div class="sm:col-span-2 lg:col-span-3"><?= $sel('legal_card_type', $o['legal_card_type'], 'เอกสารทะเบียนราษฎร', true) ?></div>
            </div>
        </section>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><span class="grid place-items-center w-7 h-7 rounded-lg bg-sbpac-600 text-white text-xs">2</span>การศึกษา อาชีพ และรายได้</h3>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?= $sel('education_level', $o['education_level'], 'ระดับการศึกษา', false, $o['education_level'][0]) ?>
                <?= $sel('thai_literacy', $o['thai_literacy'], 'การใช้ภาษาไทย', false, $o['thai_literacy'][0]) ?>
                <?php
                $occInit = json_decode((string) old('occ_rows', ''), true);
                if (! is_array($occInit)) {
                    $occInit = $editing ? \App\Libraries\Occupations::of((int) $rec['id']) : [];
                } else {
                    $mi = (int) old('occ_main', 0);
                    $occInit = array_map(static fn ($r, $i) => $r + ['m' => $i === $mi], $occInit, array_keys($occInit));
                }
                ?>
                <div class="sm:col-span-2 lg:col-span-3 rounded-lg surface-2 border hairline p-3" x-data="occPicker(<?= esc(json_encode($occInit, JSON_UNESCAPED_UNICODE), 'attr') ?>)" x-effect="const b = broadOf(); if (b) m.occupation = b">
                    <input type="hidden" name="occupations_sent" value="1">
                    <input type="hidden" name="occ_rows" :value="JSON.stringify(out())">
                    <input type="hidden" name="occ_main" :value="mainOut()">
                    <div class="label !mb-1">อาชีพ — เลือกประเภทอาชีพ แล้วเลือกอาชีพ (ไม่มีในรายการเลือก “อื่น ๆ (ระบุ)”) · หนึ่งคนเพิ่มได้หลายอาชีพ</div>
                    <p class="text-[11px] muted mb-2">“กลุ่มอาชีพมาตรฐาน” ด้านล่างเลือกให้อัตโนมัติจากอาชีพหลัก (ใช้คำนวณคะแนนและรายงาน)</p>
                    <?= view('partials/occ_picker', ['withScript' => true]) ?>
                </div>
                <?= $sel('occupation', $o['occupation'], 'กลุ่มอาชีพมาตรฐาน (อัตโนมัติ)', true) ?>
                <div>
                    <label class="label">รายได้ต่อเดือน (บาท)</label>
                    <input type="number" name="monthly_income_thb" min="0" step="1" x-model.number="m.monthly_income_thb" class="input num">
                    <p class="text-[11px] mt-1" :class="m.age >= 18 && m.monthly_income_thb < 3167 ? 'text-red-500' : 'muted'">เกณฑ์ จปฐ. ชนบท 3,167 บาท/เดือน (38,000 บาท/ปี)</p>
                </div>
                <div><label class="label">จำนวนสมาชิกครัวเรือน</label><input type="number" name="household_size" min="1" max="30" value="<?= esc(old('household_size', '4')) ?>" class="input num"></div>
            </div>
            <?php
            $E      = \App\Libraries\Education::class;
            $oldSup = old('edu_support');
            $oldSup = is_array($oldSup) ? $oldSup : array_filter(explode(',', (string) $oldSup));
            $plain  = static function (string $name, array $opts, string $label, string $hint = '', bool $assoc = false) {
                $cur = (string) old($name);
                $h   = '<div><label class="label">' . $label . '</label><select name="' . $name . '" class="input"><option value="">— ไม่ระบุ —</option>';
                foreach ($opts as $v => $l) {
                    $v  = $assoc ? $v : $l;
                    $h .= '<option value="' . esc($v, 'attr') . '"' . ($cur === (string) $v ? ' selected' : '') . '>' . esc($l) . '</option>';
                }

                return $h . '</select>' . ($hint ? '<p class="text-[11px] muted mt-1">' . $hint . '</p>' : '') . '</div>';
            };
            ?>
            <div class="mt-5 pt-4 border-t hairline">
                <div class="text-sm font-semibold mb-3 flex items-center gap-2"><?= icon('book', 'w-4 h-4 text-sbpac-500') ?>สถานะการเรียน <span class="text-xs font-normal muted">(สำหรับเด็ก เยาวชน และผู้ที่กำลังเรียน กศน.)</span></div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?= $plain('school_status', $E::STATUSES, 'สถานะการเรียน', 'อายุ 0–2 ปี ระบบตั้งเป็น “ยังไม่ถึงวัยเรียน” อัตโนมัติ') ?>
                    <?= $plain('school_id', array_column($schools ?? [], 'school_name', 'id'), 'สถานศึกษา', '', true) ?>
                    <div><label class="label">ชั้นที่เรียน</label><input name="grade_level" value="<?= esc(old('grade_level')) ?>" maxlength="30" class="input" placeholder="เช่น ป.4, ม.2, ปวช.1, กศน. ม.ปลาย"></div>
                    <?= $plain('travel_mode', $E::MODES, 'การเดินทางไปเรียน') ?>
                    <div><label class="label">เวลาเดินทางเที่ยวเดียว (นาที)</label><input type="number" name="travel_minutes" min="0" max="600" value="<?= esc(old('travel_minutes')) ?>" class="input num"></div>
                    <?= $plain('dropout_reason', $E::REASONS, 'สาเหตุที่ไม่ได้เรียน', 'กรอกเมื่อสถานะเป็น “ออกกลางคัน” หรือ “ไม่เคยเข้าเรียน”') ?>
                </div>
                <div class="mt-3"><label class="label">การสนับสนุนที่ได้รับ</label>
                    <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm">
                        <?php foreach ($E::SUPPORTS as $sp): ?><label class="flex items-center gap-2"><input type="checkbox" name="edu_support[]" value="<?= esc($sp, 'attr') ?>" class="rounded" <?= in_array($sp, $oldSup, true) ? 'checked' : '' ?>><?= esc($sp) ?></label><?php endforeach ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><span class="grid place-items-center w-7 h-7 rounded-lg bg-sbpac-600 text-white text-xs">3</span>สุขภาพและความเปราะบาง</h3>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?= $sel('health_right', $o['health_right'], 'สิทธิการรักษาพยาบาล', true) ?>
                <?= $sel('chronic_disease', $o['chronic_disease'], 'โรคประจำตัว', false, 'ไม่มีโรคประจำตัว') ?>
                <?= $sel('vulnerability_group', $o['vulnerability_group'], 'กลุ่มเปราะบาง', false, 'กลุ่มทั่วไป') ?>
            </div>
        </section>

        <section class="card card-pad reveal">
            <h3 class="card-title mb-4 flex items-center gap-2"><span class="grid place-items-center w-7 h-7 rounded-lg bg-sbpac-600 text-white text-xs">4</span>สาธารณูปโภค และความต้องการ</h3>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?= $sel('electricity_source', $o['electricity_source'], 'แหล่งไฟฟ้า', true) ?>
                <?= $sel('water_source', $o['water_source'], 'แหล่งน้ำ', true) ?>
                <?= $sel('road_access', $o['road_access'], 'การสัญจร', false, $o['road_access'][0]) ?>
                <?= $sel('telecom_signal', $o['telecom_signal'], 'สัญญาณสื่อสาร', false, $o['telecom_signal'][1]) ?>
                <?= $sel('foundation_project', $o['foundation_project'], 'โครงการมูลนิธิฯ ที่เข้าร่วม', false, 'สำรวจเตรียมเข้าร่วมระยะถัดไป') ?>
                <?= $sel('primary_urgent_need', array_keys($o['primary_urgent_need']), 'ความต้องการเร่งด่วนหลัก', true) ?>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <input type="hidden" name="latitude" x-model="m.latitude"><input type="hidden" name="longitude" x-model="m.longitude">
                <button type="button" @click="gps()" class="btn-ghost"><?= icon('gps', 'w-4 h-4') ?>บันทึกพิกัด GPS</button>
                <span class="text-xs muted num" x-text="m.latitude ? ('📍 ' + (+m.latitude).toFixed(5) + ', ' + (+m.longitude).toFixed(5)) : 'ไม่ระบุ — ระบบจะใช้พิกัดกลางของกลุ่มบ้าน'"></span>
            </div>
        </section>

        <?php $cs = old('consent_status', $editing ? '' : ''); $M = \App\Libraries\Monitoring::class; ?>
        <section class="card card-pad reveal" x-data="{ c: <?= esc(json_encode($cs), 'attr') ?> }">
            <h3 class="card-title mb-1 flex items-center gap-2"><span class="grid place-items-center w-7 h-7 rounded-lg bg-sbpac-600 text-white text-xs">5</span>ความยินยอมตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล <span class="text-red-500">*</span></h3>
            <p class="text-xs muted mb-4">แจ้งวัตถุประสงค์การเก็บข้อมูลให้ผู้ให้ข้อมูลทราบ แล้วบันทึกผลการขอความยินยอม (เก็บหลักฐานกระดาษไว้ที่หน่วยงาน)</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <?php foreach ($M::CONSENT as $k => $l): ?>
                    <label class="chip justify-center !py-2.5 !text-sm" :class="c === '<?= $k ?>' && 'active'"><input type="radio" name="consent_status" value="<?= $k ?>" x-model="c" class="sr-only" required><?= $l ?></label>
                <?php endforeach ?>
            </div>
            <div class="grid sm:grid-cols-2 gap-4 mt-4" x-show="c === 'given'" x-cloak>
                <div><label class="label">วิธีให้ความยินยอม</label><select name="consent_method" class="input"><?php foreach ($M::CONSENT_METHODS as $mt): ?><option <?= old('consent_method') === $mt ? 'selected' : '' ?>><?= $mt ?></option><?php endforeach ?></select></div>
                <div><label class="label">วันที่ให้ความยินยอม</label><input type="date" name="consent_date" max="<?= date('Y-m-d') ?>" value="<?= esc(old('consent_date') ?: date('Y-m-d')) ?>" class="input num"></div>
            </div>
            <p x-show="c === 'refused' || c === 'withdrawn'" x-cloak class="text-xs mt-3" style="color:var(--crit)">ระบบจะเก็บเฉพาะข้อมูลที่จำเป็นตามกฎหมาย และแสดงรายการนี้ในหน้าคุณภาพข้อมูลเพื่อพิจารณาดำเนินการต่อ</p>
        </section>
    </div>

    <!-- live score panel -->
    <aside class="xl:sticky xl:top-24 space-y-4">
        <div class="card overflow-hidden">
            <div class="flat p-5 relative overflow-hidden border-b">
                <div class="relative text-xs text-slate-300">ดัชนีความเปราะบาง (คำนวณอัตโนมัติ)</div>
                <div class="relative flex items-end gap-3 mt-1">
                    <span class="text-5xl font-semibold num" x-text="score.score ?? 0"></span><span class="text-slate-400 mb-2">/ 100</span>
                </div>
                <div class="relative mt-3 h-2 rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full transition-all duration-700" :style="'width:' + (score.score || 0) + '%;background:' + tierColor()"></div></div>
                <div class="relative mt-3 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-sm"><span class="w-2 h-2 rounded-full" :style="'background:' + tierColor()"></span><span x-text="score.tier || 'กรอกข้อมูลเพื่อคำนวณ'"></span></div>
            </div>
            <div class="p-5 space-y-2">
                <template x-for="b in score.breakdown || []" :key="b.label">
                    <div class="flex justify-between text-sm"><span class="muted" x-text="b.label"></span><span class="font-semibold num" x-text="'+' + b.points"></span></div>
                </template>
                <p x-show="!(score.breakdown || []).length" class="text-sm muted">ยังไม่พบปัจจัยเสี่ยง</p>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?= site_url('residents') . ($editing ? '?q=' . $rec['sample_code'] : '') ?>" class="btn-ghost flex-1">ยกเลิก</a>
            <button class="btn-primary flex-[2]"><?= icon('save', 'w-4 h-4') ?><?= $editing ? 'บันทึกการแก้ไข' : 'บันทึกข้อมูล' ?></button>
        </div>
        <p class="text-[11px] muted leading-relaxed">เลขประจำตัวจะถูกเข้ารหัส AES-256 ก่อนจัดเก็บ ระบบแสดงผลแบบซ่อนตามมาตรฐาน PDPA และบันทึก Audit Log ทุกครั้งที่มีการบันทึก</p>
    </aside>
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function surveyForm() {
    return {
        m: {
            subvillage_id: <?= json_encode(old('subvillage_id', '')) ?>, gender: <?= json_encode(old('gender', '')) ?>, age: <?= json_encode(old('age', '')) ?>,
            monthly_income_thb: <?= json_encode(old('monthly_income_thb', 0)) ?>, latitude: '', longitude: '',
            <?php foreach (['prefix', 'ethnicity', 'legal_card_type', 'education_level', 'thai_literacy', 'occupation', 'health_right', 'chronic_disease', 'vulnerability_group', 'electricity_source', 'water_source', 'road_access', 'telecom_signal', 'foundation_project', 'primary_urgent_need'] as $k): ?>
            <?= $k ?>: <?= json_encode(old($k, ['ethnicity' => $o['ethnicity'][0], 'education_level' => $o['education_level'][0], 'thai_literacy' => $o['thai_literacy'][0], 'chronic_disease' => 'ไม่มีโรคประจำตัว', 'vulnerability_group' => 'กลุ่มทั่วไป', 'road_access' => $o['road_access'][0], 'telecom_signal' => $o['telecom_signal'][1], 'foundation_project' => 'สำรวจเตรียมเข้าร่วมระยะถัดไป'][$k] ?? ''), JSON_UNESCAPED_UNICODE) ?>,
            <?php endforeach ?>
        },
        score: {},
        t: null,
        init() { this.$watch('m', () => { clearTimeout(this.t); this.t = setTimeout(() => this.calc(), 250); }, { deep: true }); this.calc(); },
        async calc() {
            try {
                const d = Object.assign({}, this.m, { nationality: this.m.legal_card_type && !this.m.legal_card_type.includes('ไทย (13') ? 'ไม่ใช่สัญชาติไทย' : 'ไทย' });
                this.score = await App.api('api/v1/score-preview', { method: 'POST', json: d });
            } catch (e) { /* offline: keep last */ }
        },
        tierColor() { const t = this.score.tier || ''; return t.startsWith('แดง') ? '#dc3c3d' : t.startsWith('เหลือง') ? '#fbb315' : '#0aac23'; },
        gps() {
            if (!navigator.geolocation) return App.toast('อุปกรณ์ไม่รองรับ GPS', 'error');
            App.toast('กำลังอ่านพิกัดจากชิป GPS…', 'info', 2000);
            navigator.geolocation.getCurrentPosition(
                (p) => { this.m.latitude = p.coords.latitude.toFixed(6); this.m.longitude = p.coords.longitude.toFixed(6); App.toast('บันทึกพิกัดแล้ว (±' + Math.round(p.coords.accuracy) + ' ม.)', 'success'); },
                (e) => App.toast('อ่านพิกัดไม่สำเร็จ: ' + e.message, 'error'), { enableHighAccuracy: true, timeout: 15000 });
        },
    };
}
</script>
<?= $this->endSection() ?>
