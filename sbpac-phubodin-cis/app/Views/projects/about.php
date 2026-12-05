<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="hero p-7 sm:p-10">
    <div class="blob w-[420px] h-[420px] -top-40 -right-24 bg-royal-500/30"></div>
    <div class="blob w-80 h-80 -bottom-40 left-10 bg-forest-500/30" style="animation-delay:-4s"></div>
    <div class="relative z-10 grid lg:grid-cols-[minmax(0,1fr)_auto] gap-10 items-center">
        <div class="max-w-3xl">
        <div class="text-sm text-royal-300">โครงการพัฒนาชุมชนในเขตรักษาพันธุ์สัตว์ป่า และอุทยานแห่งชาติ จังหวัดกาญจนบุรี</div>
        <h2 class="text-2xl sm:text-4xl font-semibold mt-2 leading-snug">“คนอยู่กับป่า<br><span class="gold-text">อย่างสมดุลและยั่งยืน”</span></h2>
        <p class="mt-4 text-slate-300 font-body leading-relaxed">ภายใต้มูลนิธิภูบดินทร์ ในพระบรมราชูปถัมภ์ โดยมีสมเด็จพระเจ้าลูกเธอ เจ้าฟ้าพัชรกิติยาภา นเรนทิราเทพยวดี กรมหลวงราชสาริณีสิริพัชร มหาวัชรราชธิดา ทรงเป็นองค์ประธานมูลนิธิฯ สืบสานพระราชปณิธานการพัฒนาชุมชนชาวกะเหรี่ยงดั้งเดิมที่อาศัยอยู่ก่อนการประกาศพื้นที่มรดกโลก ใน อ.สังขละบุรี ติดชายแดนเมียนมา</p>
        </div>
        <?php if (\App\Libraries\Branding::showRoyal('about')): ?>
            <div class="flex justify-center pt-6 lg:pt-0 delay-2"><?= view('partials/royal_portrait', ['size' => 'lg']) ?></div>
        <?php endif ?>
    </div>
</section>

<h3 class="mt-8 mb-3 text-lg font-semibold">โจทย์การพัฒนา 5 มิติหลัก</h3>
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
    <?php foreach ([['road', 'คมนาคม', 'ทางขาดฤดูฝน ส่งต่อผู้ป่วยลำบาก', '#257de0'], ['heart', 'สาธารณสุข', 'สุขศาลาพระราชทาน · Telemedicine', '#dc3c3d'], ['bolt', 'สาธารณูปโภค', 'โซลาร์ · ประปาภูเขา', '#f2a600'], ['id', 'การศึกษา/สถานะบุคคล', 'พิสูจน์สิทธิ บัตรเลข 0/6/7', '#6a4ce2'], ['leaf', 'เศรษฐกิจ', 'วนเกษตร กาแฟ-บุก ผ้าทอ', '#047857']] as $i => [$ic, $t, $d, $c]): ?>
        <div class="card p-4 reveal delay-<?= $i + 1 ?>">
            <span class="grid place-items-center w-11 h-11 rounded-lg" style="background:<?= $c ?>1c;color:<?= $c ?>"><?= icon($ic, 'w-5 h-5') ?></span>
            <div class="mt-3 font-semibold"><?= $t ?></div>
            <div class="text-xs muted mt-0.5"><?= $d ?></div>
        </div>
    <?php endforeach ?>
</div>

<h3 class="mt-8 mb-3 text-lg font-semibold">ความสามารถของระบบ 6 ด้าน</h3>
<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php foreach ([
        ['target', 'ดัชนีความเปราะบางอัตโนมัติ', 'คำนวณ vuln_score 0–100 จากเกณฑ์ จปฐ. แบ่งไฟจราจร แดง/เหลือง/เขียว ทุกครั้งที่บันทึกหรือแก้ไข'],
        ['map', 'GIS หลายชั้นข้อมูล', 'หมุดประชากร ' . nf($s['sample']) . ' ราย · สถานที่สำคัญ ' . $s['landmarks'] . ' จุด · จุดเสี่ยงภัยและแนวกันไฟ ' . count($s['hazards']) . ' โซน'],
        ['wallet', 'ติดตามงบประมาณบูรณาการ', count($s['projects']) . ' โครงการ หลายหน่วยงานภาคี เปรียบเทียบงบจัดสรร/เบิกจ่าย/ผลผลิต'],
        ['wifi-off', 'Offline-First ภาคสนาม', 'บันทึกในจุดอับสัญญาณด้วย IndexedDB + Service Worker ซิงก์อัตโนมัติเมื่อมีสัญญาณ'],
        ['printer', 'รายงานราชการ A4 และ Export', 'สรุปผู้บริหาร พิมพ์ได้ทันที ส่งออก CSV ตามตัวกรอง พร้อมโหมดนำเสนอ'],
        ['shield', 'PDPA & RBAC 4 ระดับ', 'ซ่อนเลข 13 หลัก เข้ารหัส AES-256 บันทึก Audit Log ทุกการเข้าถึงข้อมูลส่วนบุคคล'],
    ] as $i => [$ic, $t, $d]): ?>
        <div class="card card-pad reveal delay-<?= $i % 5 + 1 ?> flex gap-4">
            <span class="grid place-items-center w-11 h-11 rounded-lg bg-sbpac-600 text-white shrink-0"><?= icon($ic, 'w-5 h-5') ?></span>
            <div><div class="font-semibold">ด้านที่ <?= $i + 1 ?> · <?= $t ?></div><p class="text-sm muted mt-1 font-body"><?= esc($d) ?></p></div>
        </div>
    <?php endforeach ?>
</div>

<section class="card card-pad mt-6 reveal">
    <h3 class="card-title">ระเบียบวิธีการเก็บข้อมูล</h3>
    <div class="mt-4 grid md:grid-cols-3 gap-4 text-sm">
        <div class="rounded-lg surface-2 p-4"><div class="text-3xl font-semibold num">4,200</div><div class="muted">ประชากรจริง 3 หมู่บ้าน 8 กลุ่มบ้าน (2,050 หลังคาเรือน)</div></div>
        <div class="rounded-lg surface-2 p-4"><div class="text-3xl font-semibold num">365.22 → 400</div><div class="muted">Taro Yamane ที่ความเชื่อมั่น 95% (e = 0.05) ปรับเป็น 400 คน ±4.66%</div></div>
        <div class="rounded-lg surface-2 p-4"><div class="text-3xl font-semibold num">Stratified</div><div class="muted">สุ่มแบบแบ่งชั้นภูมิตามสัดส่วนหมู่บ้าน กลุ่มบ้าน สัญชาติ และเพศ</div></div>
    </div>
</section>
<?= $this->endSection() ?>
