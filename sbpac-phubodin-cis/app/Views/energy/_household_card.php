<?php
use App\Libraries\Energy;

// ไม่มีแถวพลังงาน: ใช้แหล่งไฟฟ้าจากทะเบียนสมาชิกเป็นค่าเริ่มต้น
$src  = $en['power_source'] ?? Energy::sourceKey($members[0]['electricity_source'] ?? '');
$st   = $en['system_status'] ?? ($src === 'none' ? 'none' : 'working');
$uses = array_filter(explode(',', (string) ($en['uses'] ?? '')));
$col  = ['working' => 'var(--good)', 'partial' => 'var(--warn)', 'broken' => 'var(--crit)', 'none' => 'var(--crit)'][$st];
$init = [
    'src' => $src, 'st' => $st === 'none' ? 'working' : $st, 'hrs' => $en['hours_per_day'] ?? '', 'watt' => $en['panel_watt'] ?? '', 'bat' => $en['battery_status'] ?? '',
    'year' => $en['installed_year'] ?? '', 'fund' => $en['funded_by'] ?? '', 'uses' => array_values($uses), 'backup' => $en['backup'] ?? '', 'note' => $en['note'] ?? '',
];
?>
<section<?= hide_attr('households.d_energy', 'หน้ารายบ้าน › ไฟฟ้าและพลังงานของบ้าน') ?> id="energy" class="card card-pad mt-4 reveal" x-data='{ ed: false, f: <?= json_encode($init, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS) ?> }'>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="chart-tag">ข้อมูลรายครอบครัว</div>
            <h3 class="card-title flex items-center gap-2"><?= icon('bolt', 'w-5 h-5') ?>ไฟฟ้าและพลังงาน</h3>
            <p class="card-sub">พื้นที่ไม่มีไฟฟ้า กฟภ. · บันทึกแหล่งไฟฟ้าและสภาพระบบโซลาร์ของบ้านนี้<?= ! empty($en['is_synthetic']) ? ' · <span style="color:var(--warn)">รายละเอียดเป็นข้อมูลตัวอย่าง</span>' : '' ?></p>
        </div>
        <?php if ($canEdit): ?><button type="button" class="chip" @click="ed = !ed" x-text="ed ? 'ยกเลิก' : 'แก้ไข'"></button><?php endif ?>
    </div>

    <div x-show="!ed" class="mt-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
        <div class="rounded-lg border hairline p-3"><div class="text-xs muted">แหล่งไฟฟ้าหลัก</div><div class="mt-0.5 font-medium"><?= esc(Energy::SOURCES[$src][0]) ?></div></div>
        <div class="rounded-lg border hairline p-3"><div class="text-xs muted">สภาพระบบ</div><div class="mt-0.5 font-medium" style="color:<?= $col ?>"><?= esc(Energy::STATUS[$st]) ?></div></div>
        <div class="rounded-lg border hairline p-3"><div class="text-xs muted">มีไฟใช้ได้</div><div class="mt-0.5 font-medium num"><?= isset($en['hours_per_day']) ? (int) $en['hours_per_day'] . ' ชม./วัน' : '—' ?></div></div>
        <div class="rounded-lg border hairline p-3"><div class="text-xs muted">ไฟสำรอง</div><div class="mt-0.5 font-medium"><?= esc($en['backup'] ?? '—') ?></div></div>
        <?php if ($src !== 'none'): ?>
            <dl class="sm:col-span-2 lg:col-span-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-1.5 pt-1">
                <?php foreach ([
                    ['แผงโซลาร์', $src === 'solar_home' && ! empty($en['panel_watt']) ? nf($en['panel_watt']) . ' วัตต์' : ($src === 'microgrid' ? 'ใช้ไมโครกริดชุมชน' : '—')],
                    ['แบตเตอรี่', $en['battery_status'] ?? null ? Energy::BATTERY[$en['battery_status']] : '—'],
                    ['ปีที่ติดตั้ง', $en['installed_year'] ?? '—'],
                    ['ผู้สนับสนุน', $en['funded_by'] ?? '—'],
                ] as [$l, $v]): ?>
                    <div class="flex justify-between gap-3"><dt class="muted"><?= $l ?></dt><dd class="text-right"><?= esc((string) $v) ?></dd></div>
                <?php endforeach ?>
                <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap gap-1.5 pt-1"><span class="muted mr-1">ใช้ไฟกับ:</span>
                    <?php foreach ($uses as $u): ?><span class="text-xs px-2 py-0.5 rounded surface-2"><?= esc(Energy::USES[$u] ?? $u) ?></span><?php endforeach ?>
                    <?php if (! $uses): ?><span class="muted">—</span><?php endif ?>
                </div>
            </dl>
        <?php endif ?>
        <?php if (! empty($en['note'])): ?><p class="sm:col-span-2 lg:col-span-4 text-xs muted">หมายเหตุ: <?= esc($en['note']) ?></p><?php endif ?>
    </div>

    <?php if ($canEdit): ?>
    <form x-show="ed" x-cloak method="post" action="<?= site_url('households/' . $h['id'] . '/energy') ?>" class="mt-4 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <?= csrf_field() ?>
        <div class="sm:col-span-2"><label class="label">แหล่งไฟฟ้าหลัก</label>
            <div class="grid grid-cols-3 gap-2"><?php foreach (Energy::SOURCES as $sk => [$sl]): ?><label class="chip justify-center !py-2 text-center" :class="f.src === '<?= $sk ?>' && 'active'"><input type="radio" name="power_source" value="<?= $sk ?>" x-model="f.src" class="sr-only"><?= esc(preg_replace('/\s*\(.*\)$/u', '', $sl)) ?></label><?php endforeach ?></div>
        </div>
        <div x-show="f.src !== 'none'"><label class="label">สภาพระบบ</label><select name="system_status" x-model="f.st" class="input"><?php foreach (Energy::STATUS as $sk => $sl): if ($sk === 'none') continue; ?><option value="<?= $sk ?>"><?= $sl ?></option><?php endforeach ?></select></div>
        <div x-show="f.src !== 'none' && f.st !== 'broken'"><label class="label">มีไฟใช้ได้ (ชม./วัน)</label><input name="hours_per_day" type="number" min="0" max="24" x-model="f.hrs" class="input num"></div>
        <div x-show="f.src === 'solar_home'"><label class="label">ขนาดแผง (วัตต์)</label><input name="panel_watt" type="number" min="0" step="10" x-model="f.watt" class="input num"></div>
        <div x-show="f.src === 'solar_home'"><label class="label">แบตเตอรี่</label><select name="battery_status" x-model="f.bat" class="input"><option value="">— ไม่ระบุ —</option><?php foreach (Energy::BATTERY as $bk => $bl): ?><option value="<?= $bk ?>"><?= $bl ?></option><?php endforeach ?></select></div>
        <div x-show="f.src !== 'none'"><label class="label">ปีที่ติดตั้ง (พ.ศ.)</label><input name="installed_year" type="number" min="2500" max="2700" x-model="f.year" class="input num" placeholder="<?= date('Y') + 543 ?>"></div>
        <div x-show="f.src !== 'none'"><label class="label">ผู้สนับสนุน</label><select name="funded_by" x-model="f.fund" class="input"><option value="">— ไม่ระบุ —</option><?php foreach (Energy::FUNDERS as $fu): ?><option><?= $fu ?></option><?php endforeach ?></select></div>
        <div><label class="label">ไฟสำรอง</label><select name="backup" x-model="f.backup" class="input"><option value="">— ไม่ระบุ —</option><?php foreach (Energy::BACKUP as $bu): ?><option><?= $bu ?></option><?php endforeach ?></select></div>
        <div x-show="f.src !== 'none'" class="sm:col-span-2 lg:col-span-4"><span class="label">ใช้ไฟฟ้ากับ</span>
            <div class="flex flex-wrap gap-2"><?php foreach (Energy::USES as $uk => $ul): ?><label class="chip" :class="f.uses.includes('<?= $uk ?>') && 'active'"><input type="checkbox" name="uses[]" value="<?= $uk ?>" x-model="f.uses" class="sr-only"><?= $ul ?></label><?php endforeach ?></div>
        </div>
        <div class="sm:col-span-2 lg:col-span-4"><label class="label">หมายเหตุ</label><input name="note" x-model="f.note" maxlength="300" class="input" placeholder="เช่น แบตเตอรี่บวม รอเปลี่ยน"></div>
        <p class="sm:col-span-2 lg:col-span-3 text-[11px] muted self-center">แหล่งไฟฟ้าของบ้านจะปรับให้สมาชิกทุกคนตรงกัน และคำนวณคะแนนเปราะบางใหม่ (ไม่มีไฟฟ้า = ปัจจัยเสี่ยง)</p>
        <div class="flex justify-end"><button class="btn-primary w-full sm:w-auto"><?= icon('save', 'w-4 h-4') ?>บันทึก</button></div>
    </form>
    <?php endif ?>
</section>
