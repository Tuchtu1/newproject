<?php
/**
 * ภาพรวมการศึกษา (ปรับแก้ครั้งที่ 1): เลือกดูทั้งสามหมู่บ้าน หรือรายหมู่บ้าน
 * $ov = Education::overview()  ·  แต่ละช่องนับเป็น “คน” แยกเพศ / สัญชาติ
 */
$cols = ['total' => 'รวม', 'male' => 'ชาย', 'female' => 'หญิง', 'thai' => 'สัญชาติไทย', 'non' => 'ไม่ใช่สัญชาติไทย'];
$row  = static function (string $label, array $c, string $cls = '') use ($cols): string {
    $h = '<tr class="' . $cls . '"><td>' . $label . '</td>';
    foreach (array_keys($cols) as $k) {
        $h .= '<td class="text-right num' . ($k === 'total' ? ' font-semibold' : '') . '">' . nf($c[$k]) . '</td>';
    }

    return $h . '</tr>';
};
$head = '<thead><tr><th>กลุ่ม</th>' . implode('', array_map(static fn ($l) => '<th class="text-right">' . $l . '</th>', $cols)) . '</tr></thead>';
$first = array_key_first($ov);
?>
<section class="mt-5" x-data="{ tab: '<?= $first ?>' }"<?= hide_attr('education.overview', 'ภาพรวมการศึกษา (ทั้งพื้นที่ / รายหมู่บ้าน)') ?>>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold">ภาพรวมการศึกษา</h3>
            <p class="text-xs muted">เด็กวัยเรียน 3–18 ปี (ศูนย์พัฒนาเด็กเล็ก ถึง มัธยมปลาย) · นับจากทะเบียนประชากรรายบุคคล</p>
        </div>
        <div class="flex flex-wrap gap-1.5" role="tablist">
            <?php foreach ($ov as $key => $o): ?>
                <button type="button" role="tab" @click="tab = '<?= $key ?>'" class="chip" :class="tab === '<?= $key ?>' ? '!bg-[var(--accent)] !text-white !border-transparent' : ''"><?= $key === 'all' ? 'ทั้งสามหมู่บ้าน' : 'หมู่ที่ ' . $key ?></button>
            <?php endforeach ?>
        </div>
    </div>

    <?php foreach ($ov as $key => $o): ?>
        <div x-show="tab === '<?= $key ?>'" <?= $key === $first ? '' : 'x-cloak' ?> class="mt-3 space-y-4">
            <div class="text-sm font-medium" style="color:var(--accent)"><?= esc($o['label']) ?></div>

            <!-- 3 ตัวเลขหลัก -->
            <div class="grid sm:grid-cols-3 gap-3"<?= hide_attr('education.ov_main', 'ภาพรวม › เด็กวัยเรียนทั้งหมด / อยู่ในสถานศึกษา / ยังไม่เข้าสถานศึกษา') ?>>
                <?php foreach ([['school_age', 'เด็กวัยเรียนทั้งหมด (3–18 ปี)', 'var(--text)'], ['in', 'อยู่ในสถานศึกษาแล้ว', 'var(--good)'], ['out', 'ยังไม่เข้าสู่สถานศึกษา / อยู่นอกระบบ', 'var(--crit)']] as [$k, $l, $c]): ?>
                    <div class="card card-pad">
                        <div class="text-xs muted"><?= $l ?></div>
                        <div class="text-3xl font-semibold num mt-1" style="color:<?= $c ?>"><?= nf($o[$k]['total']) ?> <span class="text-sm font-normal muted">คน</span></div>
                        <div class="text-[11px] muted mt-1 num">ชาย <?= nf($o[$k]['male']) ?> · หญิง <?= nf($o[$k]['female']) ?> · ไทย <?= nf($o[$k]['thai']) ?> · ไม่ใช่ไทย <?= nf($o[$k]['non']) ?></div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="grid xl:grid-cols-2 gap-4">
                <!-- ข้อมูลเด็กในระบบการศึกษา -->
                <section class="card overflow-hidden"<?= hide_attr('education.ov_children', 'ภาพรวม › ตารางข้อมูลเด็ก (ทั้งหมด/ในระบบ/นอกระบบ/ต่ำกว่า 3 ปี/อุดมศึกษา)') ?>>
                    <div class="card-pad pb-3"><h4 class="card-title">ข้อมูลของเด็กในระบบการศึกษา</h4><p class="card-sub">แยกเพศ / สัญชาติ</p></div>
                    <div class="overflow-x-auto"><table class="table">
                        <?= $head ?>
                        <tbody>
                            <?= $row('1) เด็กทั้งหมด (3–18 ปี)', $o['school_age'], 'font-medium') ?>
                            <?= $row('2) เด็กในระบบการศึกษา', $o['in']) ?>
                            <?= $row('3) เด็กที่อยู่นอกระบบการศึกษา', $o['out']) ?>
                            <?= $row('เด็กอายุต่ำกว่า 3 ปี ยังไม่เข้าโรงเรียน', $o['under3']) ?>
                            <?= $row('กำลังเรียนระดับอุดมศึกษา', $o['higher']) ?>
                        </tbody>
                    </table></div>
                </section>

                <!-- จำนวนเด็กแต่ละระดับชั้น -->
                <section class="card overflow-hidden"<?= hide_attr('education.ov_grades', 'ภาพรวม › จำนวนเด็กแต่ละระดับชั้น') ?>>
                    <div class="card-pad pb-3"><h4 class="card-title">จำนวนเด็กในแต่ละระดับชั้น</h4><p class="card-sub">ผู้ที่กำลังเรียน · แยกเพศ / สัญชาติ</p></div>
                    <div class="overflow-x-auto"><table class="table">
                        <?= $head ?>
                        <tbody>
                            <?php foreach ($o['grades'] as $g => $c): ?><?= $row($g, $c) ?><?php endforeach ?>
                        </tbody>
                    </table></div>
                </section>
            </div>

            <!-- สถานศึกษา -->
            <section class="card overflow-hidden"<?= hide_attr('education.ov_schools', 'ภาพรวม › สถานศึกษาในหมู่บ้านและจำนวนนักเรียน') ?>>
                <div class="card-pad pb-3 flex flex-wrap items-end justify-between gap-2">
                    <div><h4 class="card-title">สถานศึกษาในพื้นที่ <?= count($o['schools']) ?> แห่ง</h4><p class="card-sub">จำนวนนักเรียนนับจากผู้ที่บันทึกว่ากำลังเรียนที่สถานศึกษานั้น</p></div>
                    <div class="text-sm">นักเรียนรวม <b class="num"><?= nf($o['students']['total']) ?></b> คน</div>
                </div>
                <div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>สถานศึกษา</th><th>ประเภท / ระดับ</th><?php foreach ($cols as $l): ?><th class="text-right"><?= $l ?></th><?php endforeach ?></tr></thead>
                    <tbody>
                        <?php foreach ($o['schools'] as $sc): ?>
                            <tr><td class="font-medium"><?= esc($sc['school_name']) ?><?= $sc['moo_no'] ? ' <span class="muted text-xs">ม.' . (int) $sc['moo_no'] . '</span>' : '' ?></td><td class="text-xs muted"><?= esc($sc['school_type']) ?> · <?= esc($sc['levels']) ?></td>
                                <?php foreach (array_keys($cols) as $k): ?><td class="text-right num<?= $k === 'total' ? ' font-semibold' : '' ?>"><?= nf($sc['n'][$k]) ?></td><?php endforeach ?></tr>
                        <?php endforeach ?>
                        <?php if (! $o['schools']): ?><tr><td colspan="7" class="text-center muted">ยังไม่มีสถานศึกษาที่ตั้งอยู่ในหมู่บ้านนี้</td></tr><?php endif ?>
                    </tbody>
                </table></div>
            </section>
        </div>
    <?php endforeach ?>
</section>
