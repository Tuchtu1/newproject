<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div x-data="residents()" @keydown.escape.window="close()">

    <!-- header -->
    <div class="flex flex-col lg:flex-row lg:items-end gap-4 justify-between">
        <div>
            <h2 class="text-xl sm:text-2xl font-semibold">ข้อมูลประชากรรายบุคคล <span class="muted font-normal text-base">(<span x-text="nf(all.length)"></span> คน · สำรวจเชิงลึก <span x-text="nf(all.filter(r => r.is_sample).length)"></span> คน)</span></h2>
            <p class="text-sm muted mt-1">คลิกรายชื่อเพื่อเปิดโปรไฟล์ 360° · ข้อมูลเลขประจำตัวถูกซ่อนตามมาตรฐาน PDPA</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if (can('super_admin', 'field_officer', 'registrar_analyst')): ?>
                <a href="<?= site_url('residents/create') ?>" class="btn-primary"><?= icon('plus', 'w-4 h-4') ?>บันทึกข้อมูลใหม่</a>
            <?php endif ?>
            <?php if (can('super_admin', 'registrar_analyst', 'executive_viewer')): ?>
                <a :href="exportUrl()" class="btn-ghost"><?= icon('download', 'w-4 h-4') ?>Export CSV <span class="muted text-xs" x-text="'(' + filtered.length + ')'"></span></a>
            <?php endif ?>
            <a href="<?= site_url('residents/print-report') ?>" target="_blank" class="btn-ghost"><?= icon('printer', 'w-4 h-4') ?>รายงาน A4</a>
        </div>
    </div>

    <!-- tier summary chips -->
    <div class="mt-5 grid grid-cols-2 sm:grid-cols-4 gap-3"<?= hide_attr('residents.tiers', 'การ์ดสรุปจำนวนตามระดับ (ทั้งหมด/แดง/เหลือง/เขียว)') ?>>
        <template x-for="t in tierCards" :key="t.key">
            <button @click="f.tier = (f.tier === t.key ? '' : t.key)" class="card p-3.5 text-left transition"
                    :class="f.tier === t.key ? 'ring-2 ring-offset-2 ring-offset-transparent' : ''" :style="f.tier === t.key ? '--tw-ring-color:' + t.color : ''">
                <div class="flex items-center justify-between">
                    <span class="text-xs muted" x-text="t.label"></span>
                    <span class="w-2.5 h-2.5 rounded-full" :class="t.key === 'red' ? '' : ''" :style="'background:' + t.color"></span>
                </div>
                <div class="text-2xl font-semibold num mt-1" x-text="count(t.key)"></div>
            </button>
        </template>
    </div>

    <!-- ตัวเลขสรุปที่แปรผันตามตัวกรอง -->
    <section class="card card-pad mt-5"<?= hide_attr('residents.summary', 'ตัวเลขสรุปตามเงื่อนไขที่เลือก (หมู่/กลุ่มบ้าน/สัญชาติ/เพศ/อายุ)') ?>>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="text-xs muted" x-text="stats.scope"></div>
                <div class="text-3xl font-semibold num leading-tight"><span x-text="nf(stats.total)"></span> <span class="text-base font-normal muted">คน</span></div>
            </div>
            <p class="text-[11px] muted">ตัวเลขเปลี่ยนตามเงื่อนไขที่เลือก · คลิกรายการเพื่อกรอง</p>
        </div>
        <div class="mt-4 grid md:grid-cols-2 xl:grid-cols-4 gap-4">
            <div>
                <div class="text-xs font-semibold mb-1.5" x-text="f.moo ? 'แยกตามกลุ่มบ้าน' : 'แยกตามหมู่บ้าน'"></div>
                <template x-for="g in stats.areas" :key="g.key">
                    <button type="button" @click="f.moo ? (f.subvillage = f.subvillage == g.key ? '' : g.key) : (f.moo = String(g.key))" class="w-full flex justify-between text-sm py-1 border-b hairline hover:text-[var(--accent)]">
                        <span x-text="g.label"></span><b class="num" x-text="nf(g.n)"></b>
                    </button>
                </template>
            </div>
            <div>
                <div class="text-xs font-semibold mb-1.5">สัญชาติ</div>
                <button type="button" @click="f.nationality = f.nationality === 'thai' ? '' : 'thai'" class="w-full flex justify-between text-sm py-1 border-b hairline hover:text-[var(--accent)]"><span>สัญชาติไทย</span><b class="num" x-text="nf(stats.thai)"></b></button>
                <button type="button" @click="f.nationality = f.nationality === 'non' ? '' : 'non'" class="w-full flex justify-between text-sm py-1 border-b hairline hover:text-[var(--accent)]"><span>ไม่มีสัญชาติไทย</span><b class="num" x-text="nf(stats.non)"></b></button>
                <div class="text-xs font-semibold mt-3 mb-1.5">เพศ</div>
                <button type="button" @click="f.gender = f.gender === 'ชาย' ? '' : 'ชาย'" class="w-full flex justify-between text-sm py-1 border-b hairline hover:text-[var(--accent)]"><span>ชาย</span><b class="num" x-text="nf(stats.male)"></b></button>
                <button type="button" @click="f.gender = f.gender === 'หญิง' ? '' : 'หญิง'" class="w-full flex justify-between text-sm py-1 border-b hairline hover:text-[var(--accent)]"><span>หญิง</span><b class="num" x-text="nf(stats.female)"></b></button>
            </div>
            <div class="xl:col-span-2">
                <div class="text-xs font-semibold mb-1.5">ช่วงอายุ</div>
                <div class="grid grid-cols-2 gap-x-4">
                    <template x-for="b in stats.ages" :key="b.band">
                        <button type="button" @click="f.age = f.age === b.band ? '' : b.band" class="flex items-center gap-2 text-sm py-1 border-b hairline hover:text-[var(--accent)]" :class="f.age === b.band ? 'font-semibold' : ''">
                            <span class="w-20 text-left" x-text="b.label"></span>
                            <span class="flex-1 h-1.5 rounded-full surface-2 overflow-hidden"><span class="block h-full" :style="{ background: 'var(--accent)', width: (stats.total ? b.n / stats.total * 100 : 0) + '%' }"></span></span>
                            <b class="num w-12 text-right" x-text="nf(b.n)"></b>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </section>

    <!-- filters -->
    <div class="card p-3 sm:p-4 mt-4 md:sticky md:top-16 z-10 sticky-filter">
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)] gap-2.5">
            <label class="search-field col-span-2 md:col-span-3 xl:col-span-1">
                <?= icon('search', 'w-4 h-4') ?>
                <input x-model.debounce.200ms="f.q" type="search" placeholder="ค้นหา รหัส / ชื่อ / นามสกุล / บ้านเลขที่" aria-label="ค้นหาประชากร">
                <button type="button" class="search-clear" x-show="f.q" x-cloak @click="f.q = ''" aria-label="ล้างคำค้น"><?= icon('x', 'w-3.5 h-3.5') ?></button>
            </label>

            <select x-model="f.moo" class="input" aria-label="หมู่บ้าน">
                <option value="">ทุกหมู่บ้าน</option>
                <?php foreach ($villages as $v): ?><option value="<?= $v['moo_no'] ?>">หมู่ที่ <?= $v['moo_no'] ?></option><?php endforeach ?>
            </select>
            <select x-model="f.subvillage" class="input" aria-label="กลุ่มบ้าน">
                <option value="">ทุกกลุ่มบ้าน</option>
                <?php foreach ($subvillages as $sv): ?><option value="<?= $sv['id'] ?>" x-show="!f.moo || f.moo == '<?= $sv['moo_no'] ?>'"><?= esc($sv['subvillage_name_th']) ?> (ม.<?= $sv['moo_no'] ?>)</option><?php endforeach ?>
            </select>
            <select x-model="f.status" class="input" aria-label="สถานะ">
                <option value="">ทุกสถานะ</option><option value="approved">อนุมัติแล้ว</option><option value="pending">รอตรวจสอบ</option><option value="synced">ซิงก์ออฟไลน์</option>
                <optgroup label="การติดตามช่วยเหลือ"><option value="assist:none">ยังไม่ได้รับการช่วยเหลือ</option><option value="assist:planned">วางแผนแล้ว</option><option value="assist:progress">กำลังดำเนินการ</option><option value="assist:done">ช่วยเหลือแล้ว</option></optgroup>
            </select>
            <select x-model="f.nationality" class="input" aria-label="สัญชาติ">
                <option value="">ทุกสัญชาติ</option><option value="thai">สัญชาติไทย</option><option value="non">ไม่ใช่สัญชาติไทย</option>
            </select>
            <select x-model="f.need" class="input col-span-2 md:col-span-1" aria-label="ความต้องการ">
                <option value="">ทุกความต้องการ</option>
                <?php foreach ($needs as $nd): ?><option value="<?= esc(mb_substr($nd, 0, 8)) ?>"><?= esc(preg_replace('/\s*\(.*$/u', '', $nd)) ?></option><?php endforeach ?>
            </select>
            <!-- อาชีพ 2 ระดับ: ประเภทอาชีพ → อาชีพ (รวมอาชีพรอง) -->
            <select x-model="f.occ_cat" @change="f.occ_name = ''" class="input" aria-label="ประเภทอาชีพ">
                <option value="">ทุกประเภทอาชีพ</option>
                <?php foreach (array_keys(\App\Libraries\Occupations::CATALOG) as $oc): ?><option value="<?= esc($oc) ?>"><?= esc($oc) ?></option><?php endforeach ?>
            </select>
            <select x-model="f.occ_name" class="input" aria-label="อาชีพ" :disabled="!f.occ_cat">
                <option value="">ทุกอาชีพในประเภทนี้</option>
                <template x-for="n in occNames" :key="n"><option :value="n" x-text="n" :selected="n === f.occ_name"></option></template>
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-2 mt-3 text-xs">
            <span class="muted">เรียงตาม:</span>
            <template x-for="o in sorts" :key="o.k">
                <button class="chip" :class="sort === o.k && 'active'" @click="sort = o.k" x-text="o.l"></button>
            </template>
            <template x-for="d in drillChips()" :key="d.k">
                <button type="button" class="chip active" @click="clearDrill(d.k)" :title="'เอาตัวกรอง ' + d.l + ' ออก'"><span class="muted" x-text="d.src"></span><span x-text="d.l"></span><?= icon('x', 'w-3 h-3') ?></button>
            </template>
            <span class="ml-auto muted">พบ <b class="num" style="color:var(--text)" x-text="filtered.length"></b> ราย</span>
            <button x-show="active()" x-cloak @click="reset()" class="chip"><?= icon('x', 'w-3.5 h-3.5') ?>ล้างตัวกรอง</button>
        </div>
    </div>

    <!-- loading skeleton -->
    <div x-show="loading" class="mt-4 space-y-2">
        <template x-for="i in 8"><div class="skeleton h-14"></div></template>
    </div>

    <!-- desktop / tablet table -->
    <div x-show="!loading" x-cloak class="hidden md:block card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table" data-tbl="residents">
                <thead><tr>
                    <th>รหัส</th><th>ชื่อ-นามสกุล</th><th<?= col_attr('residents.col_area', 'ตารางรายชื่อ › หมู่ / กลุ่มบ้าน') ?>>หมู่ / กลุ่มบ้าน</th><th class="hidden xl:table-cell"<?= col_attr('residents.col_age', 'ตารางรายชื่อ › อายุ · เพศ') ?>>อายุ</th>
                    <th class="hidden lg:table-cell"<?= col_attr('residents.col_nat', 'ตารางรายชื่อ › สัญชาติ') ?>>สัญชาติ</th><th class="hidden 2xl:table-cell"<?= col_attr('residents.col_occ', 'ตารางรายชื่อ › อาชีพ') ?>>อาชีพ</th><th class="text-right hidden xl:table-cell"<?= col_attr('residents.col_income', 'ตารางรายชื่อ › รายได้/เดือน') ?>>รายได้/ด.</th>
                    <th<?= col_attr('residents.col_score', 'ตารางรายชื่อ › คะแนนเปราะบาง') ?>>คะแนนเปราะบาง</th><th<?= col_attr('residents.col_status', 'ตารางรายชื่อ › สถานะการตรวจสอบ') ?>>สถานะ</th>
                </tr></thead>
                <tbody>
                <template x-for="r in page" :key="r.code">
                    <tr @click="open(r)" :class="[highlight === r.code ? 'bg-royal-500/10' : '', 'stripe-' + r.tier]">
                        <td class="font-medium num whitespace-nowrap" x-text="r.code"></td>
                        <td><div class="font-medium" x-text="r.name"></div><div class="text-[11px] muted num" x-text="r.cid"></div></td>
                        <td><span x-text="'ม.' + r.moo"></span> <span class="muted" x-text="r.subvillage"></span></td>
                        <td class="hidden xl:table-cell num" x-text="r.age + ' · ' + r.gender"></td>
                        <td class="hidden lg:table-cell text-xs" x-text="r.nationality"></td>
                        <td class="hidden 2xl:table-cell text-xs max-w-[220px]"><div class="truncate font-medium" x-text="occMain(r)"></div><div class="truncate muted text-[11px]" x-show="r.occs && r.occs.length > 1" x-text="'+ ' + r.occs.slice(1).map((o) => o.n).join(', ')"></div></td>
                        <td class="hidden xl:table-cell text-right num" x-text="nf(r.income)"></td>
                        <td>
                            <div class="flex items-center gap-2 min-w-[150px]">
                                <span class="w-8 text-right font-semibold num" x-text="r.score"></span>
                                <div class="bar-track flex-1"><div class="bar-fill" :style="'width:' + r.score + '%;background:' + color(r.tier)"></div></div>
                                <span class="badge" :class="'badge-' + r.tier"><span class="dot"></span><span x-text="tierLabel(r.tier)"></span></span>
                            </div>
                        </td>
                        <td><span class="badge" :class="'badge-' + r.status" x-text="statusLabel(r.status)"></span></td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- mobile cards -->
    <div x-show="!loading" x-cloak class="md:hidden mt-4 space-y-2.5">
        <template x-for="r in page" :key="r.code">
            <button @click="open(r)" class="card w-full text-left p-3.5 flex items-center gap-3 active:scale-[.99] transition" :class="'stripe-' + r.tier">
                <span class="grid place-items-center w-12 h-12 rounded-lg text-white font-semibold num shrink-0" :style="'background:' + color(r.tier)" x-text="r.score"></span>
                <span class="min-w-0 flex-1">
                    <span class="flex items-center gap-2"><span class="font-medium truncate" x-text="r.name"></span></span>
                    <span class="block text-xs muted truncate" x-text="[r.code, r.moo != null ? 'ม.' + r.moo + ' ' + r.subvillage : '', r.age != null ? r.age + ' ปี' : ''].filter(Boolean).join(' · ')"></span>
                    <span class="mt-1 flex gap-1.5"><span class="badge" :class="'badge-' + r.tier"><span class="dot"></span><span x-text="tierLabel(r.tier)"></span></span><span class="badge" :class="'badge-' + r.status" x-text="statusLabel(r.status)"></span></span>
                </span>
                <span class="muted"><?= icon('arrow-right', 'w-4 h-4') ?></span>
            </button>
        </template>
    </div>

    <!-- empty -->
    <div x-show="!loading && !filtered.length" x-cloak class="card mt-4 p-10 text-center muted">ไม่พบข้อมูลตามเงื่อนไขที่เลือก</div>

    <!-- pagination -->
    <div x-show="pages > 1" x-cloak class="flex items-center justify-center gap-2 mt-5">
        <button class="btn-icon" @click="p = Math.max(1, p - 1)" :disabled="p === 1">‹</button>
        <span class="text-sm muted">หน้า <b class="num" style="color:var(--text)" x-text="p"></b> / <span class="num" x-text="pages"></span></span>
        <button class="btn-icon" @click="p = Math.min(pages, p + 1)" :disabled="p === pages">›</button>
    </div>

    <!-- ============ 360° PROFILE DRAWER ============ -->
    <div x-show="sel" x-cloak class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" x-show="sel" x-transition.opacity @click="close()"></div>
        <aside x-show="sel"
               x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full md:translate-y-0 md:translate-x-full" x-transition:enter-end="translate-y-0 md:translate-x-0"
               x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0 md:translate-x-0" x-transition:leave-end="translate-y-full md:translate-y-0 md:translate-x-full"
               class="absolute bottom-0 inset-x-0 max-h-[92vh] rounded-t-3xl md:rounded-none md:inset-y-0 md:left-auto md:right-0 md:max-h-none md:w-[560px] xl:w-[620px] flex flex-col shadow-2xl"
               style="background:var(--surface)">
            <div class="md:hidden shrink-0 flex justify-center pt-2.5"><span class="w-10 h-1.5 rounded-full bg-slate-400/40"></span></div>
            <template x-if="sel">
                <div class="flex flex-col min-h-0 flex-1">
                    <!-- header -->
                    <div class="flat relative shrink-0 overflow-hidden px-5 sm:px-6 pt-5 pb-5 border-b">
                        <div class="relative flex items-start gap-4">
                            <div class="relative w-20 h-20 shrink-0">
                                <svg viewBox="0 0 80 80" class="w-20 h-20 -rotate-90">
                                    <circle cx="40" cy="40" r="34" fill="none" stroke="var(--surface-3)" stroke-width="8"/>
                                    <circle cx="40" cy="40" r="34" fill="none" :stroke="color(sel.tier)" stroke-width="8" stroke-linecap="round"
                                            :stroke-dasharray="(213.6 * sel.score / 100) + ' 213.6'" style="transition:stroke-dasharray 1s"/>
                                </svg>
                                <div class="absolute inset-0 grid place-items-center text-center leading-none"><div><div class="text-xl font-semibold num" x-text="sel.score"></div><div class="text-[9px] text-slate-300">/100</div></div></div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-xs text-royal-300 num" x-text="sel.code + ' · หมู่ ' + sel.moo + ' ' + sel.subvillage"></div>
                                <h3 class="text-lg sm:text-xl font-semibold leading-snug" x-text="sel.name"></h3>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <span class="badge bg-white/15 text-white"><span class="dot" :style="'background:' + color(sel.tier)"></span><span x-text="tierLabel(sel.tier)"></span></span>
                                    <span class="badge bg-white/15 text-white" x-text="statusLabel(sel.status)"></span>
                                    <span class="badge bg-white/15 text-white" x-show="sel.age != null || sel.gender" x-text="[sel.age != null ? sel.age + ' ปี' : '', sel.gender].filter(Boolean).join(' · ')"></span>
                                </div>
                            </div>
                            <button @click="close()" class="grid place-items-center w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 shrink-0" aria-label="ปิด"><?= icon('x', 'w-4 h-4') ?></button>
                        </div>
                        <!-- PDPA CID -->
                        <div class="relative mt-4 flex items-center gap-3 rounded-lg bg-white/10 px-4 py-3">
                            <?= icon('lock', 'w-4 h-4 text-royal-300 shrink-0') ?>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] text-slate-300">เลขประจำตัว 13 หลัก (PDPA)</div>
                                <div class="font-semibold tracking-wider num whitespace-nowrap text-sm sm:text-base" x-text="cid || sel.cid"></div>
                            </div>
                            <button x-show="detail && detail.can_reveal && !cid" @click="reveal()" class="btn !py-1.5 !px-3 text-xs bg-royal-500 text-sbpac-950 hover:bg-royal-400"><?= icon('eye', 'w-3.5 h-3.5') ?>ขอดูข้อมูล</button>
                            <span x-show="cid" class="text-[10px] text-royal-300">บันทึก Audit Log แล้ว</span>
                        </div>
                    </div>

                    <!-- body -->
                    <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-5 space-y-5">
                        <div x-show="!detail" class="space-y-2" role="status"><div class="flex items-center gap-2 text-sm muted py-1"><span class="w-4 h-4 rounded-full border-2 border-current border-t-transparent animate-spin"></span>กำลังโหลดข้อมูลรายบุคคล…</div><div class="skeleton h-20"></div><div class="skeleton h-40"></div></div>
                        <template x-if="detail">
                            <div class="space-y-5">
                                <!-- score breakdown -->
                                <section<?= hide_attr('residents.p_score', 'โปรไฟล์ › องค์ประกอบคะแนนความเปราะบาง') ?>>
                                    <h4 class="text-sm font-semibold mb-2 flex items-center gap-2"><?= icon('target', 'w-4 h-4 text-red-500') ?>องค์ประกอบคะแนนความเปราะบาง</h4>
                                    <div class="space-y-1.5">
                                        <template x-for="b in detail.breakdown" :key="b.label">
                                            <div class="flex items-center gap-3 text-sm">
                                                <span class="flex-1 min-w-0 truncate" x-text="b.label"></span>
                                                <div class="w-24 bar-track"><div class="bar-fill" :style="'width:' + (b.points / 25 * 100) + '%;background:' + color(sel.tier)"></div></div>
                                                <span class="w-10 text-right font-semibold num" x-text="'+' + b.points"></span>
                                            </div>
                                        </template>
                                        <p x-show="!detail.breakdown.length" class="text-sm muted">ไม่มีปัจจัยเสี่ยง — พึ่งพาตนเองได้</p>
                                    </div>
                                </section>
                                <!-- action: need -->
                                <section class="rounded-lg p-4 surface-2 border hairline"<?= hide_attr('residents.p_need', 'โปรไฟล์ › ความต้องการเร่งด่วน → หน่วยงาน') ?>>
                                    <div class="text-[11px] muted">ความต้องการเร่งด่วนหลัก → หน่วยงานเจ้าภาพ</div>
                                    <div class="font-semibold mt-0.5" x-text="sel.need"></div>
                                    <div class="text-sm text-sbpac-600 dark:text-sbpac-400 mt-1 flex items-center gap-1.5"><?= icon('flag', 'w-3.5 h-3.5') ?><span x-text="sel.agency"></span></div>
                                </section>
                                <!-- household -->
                                <section x-show="detail.household" class="rounded-lg border hairline overflow-hidden"<?= hide_attr('residents.p_household', 'โปรไฟล์ › สมาชิกในครอบครัว') ?>>
                                    <div class="flex items-center gap-2 px-4 py-3 surface-2">
                                        <?= icon('home', 'w-4 h-4 text-sbpac-600') ?>
                                        <h4 class="text-sm font-semibold flex-1">ครอบครัวนี้มี <span class="text-sbpac-600" x-text="detail.household?.members.length"></span> คน <span class="muted font-normal text-xs" x-text="'· ' + (detail.household?.house_code || '') + ' · บ้านเลขที่ ' + (detail.household?.house_no || '')"></span></h4>
                                        <a :href="'<?= site_url('households') ?>/' + detail.household?.id" class="btn-ghost !py-1.5 !px-3 text-xs">ดูบ้าน →</a>
                                    </div>
                                    <ul class="divide-y" style="border-color:var(--border)">
                                        <template x-for="m in detail.household?.members || []" :key="m.code">
                                            <li class="flex items-center gap-3 px-4 py-2 text-sm" :class="m.code === sel.code && 'bg-sbpac-500/5'">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + color(m.tier)"></span>
                                                <span class="flex-1 min-w-0 truncate"><span x-text="m.name"></span> <span class="muted text-xs" x-text="'· ' + m.rel + ' · ' + m.age + ' ปี'"></span></span>
                                                <span class="num text-xs font-semibold" x-text="m.score"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </section>
                                <!-- score history + consent -->
                                <section class="grid sm:grid-cols-2 gap-3"<?= hide_attr('residents.p_history', 'โปรไฟล์ › ประวัติคะแนนและความยินยอม PDPA') ?>>
                                    <div class="rounded-lg border hairline p-4">
                                        <div class="text-[11px] muted">ประวัติคะแนนเปราะบาง (<span x-text="(detail.history || []).length"></span> ครั้ง)</div>
                                        <svg x-show="(detail.history || []).length > 1" viewBox="0 0 200 56" class="w-full h-14 mt-2" role="img" aria-label="กราฟคะแนนตามเวลา" x-html="sparkSvg(detail.history || [])"></svg>
                                        <div class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] muted">
                                            <template x-for="h in (detail.history || []).slice(-4)" :key="h.recorded_at"><span><span x-text="h.round_code || '—'"></span>: <b class="num" :style="'color:' + color(h.tier)" x-text="h.score"></b></span></template>
                                        </div>
                                        <div class="text-[11px] muted mt-1" x-text="'สำรวจล่าสุด ' + (detail.last_surveyed ? new Date(detail.last_surveyed.replace(' ', 'T')).toLocaleDateString('th-TH', { dateStyle: 'medium' }) : '—')"></div>
                                    </div>
                                    <div class="rounded-lg border hairline p-4">
                                        <div class="text-[11px] muted">ความยินยอม PDPA</div>
                                        <div class="text-sm font-semibold mt-0.5" :style="'color:' + ({ given: 'var(--good)', pending: 'var(--warn)', refused: 'var(--crit)', withdrawn: 'var(--crit)' })[detail.consent?.status]" x-text="detail.consent?.label"></div>
                                        <div class="text-[11px] muted" x-show="detail.consent?.date" x-text="(detail.consent?.method || '') + ' · ' + (detail.consent?.date || '')"></div>
                                        <?php if (can('super_admin', 'registrar_analyst', 'field_officer')): ?>
                                            <div class="mt-2 flex flex-wrap gap-1">
                                                <template x-for="o in [['given','บันทึกว่ายินยอม'],['refused','ปฏิเสธ'],['withdrawn','ถอนความยินยอม']]" :key="o[0]">
                                                    <button type="button" class="chip !text-[11px]" x-show="detail.consent?.status !== o[0]" @click="setConsent(o[0])" x-text="o[1]"></button>
                                                </template>
                                            </div>
                                        <?php endif ?>
                                    </div>
                                </section>
                                <!-- change log -->
                                <section x-show="detail.changes && detail.changes.length" class="rounded-lg border hairline overflow-hidden"<?= hide_attr('residents.p_changes', 'โปรไฟล์ › ประวัติการแก้ไขรายช่อง') ?>>
                                    <details>
                                        <summary class="px-4 py-3 surface-2 text-sm font-semibold cursor-pointer flex items-center gap-2"><?= icon('clock', 'w-4 h-4 text-sbpac-500') ?>ประวัติการแก้ไขข้อมูล <span class="muted font-normal text-xs" x-text="'(' + (detail.changes || []).length + ' รายการล่าสุด)'"></span></summary>
                                        <ul class="divide-y hairline text-xs">
                                            <template x-for="(c, i) in detail.changes || []" :key="i">
                                                <li class="px-4 py-2"><b x-text="c.label"></b>: <span class="muted line-through" x-text="c.old_value ?? '—'"></span> → <span x-text="c.new_value ?? '—'"></span><span class="block muted" x-text="(c.full_name || 'ระบบ') + ' · ' + c.changed_at"></span></li>
                                            </template>
                                        </ul>
                                    </details>
                                </section>
                                <!-- civil registry -->
                                <section x-show="detail.registry && detail.registry.mode !== 'off'" class="rounded-lg border hairline p-4 flex flex-wrap items-center gap-3"<?= hide_attr('residents.p_registry', 'โปรไฟล์ › ตรวจสอบทะเบียนราษฎร') ?>>
                                    <?= icon('link', 'w-5 h-5 text-royal-500') ?>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-[11px] muted">ทะเบียนราษฎรส่วนกลาง <span x-show="detail.registry?.mode === 'sandbox'" class="badge badge-yellow ml-1">โหมดจำลอง</span></div>
                                        <div class="text-sm font-semibold" x-text="detail.registry?.label || 'ยังไม่เคยตรวจสอบ'"></div>
                                        <div class="text-[11px] muted" x-show="reg.msg" x-text="reg.msg"></div>
                                    </div>
                                    <?php if (can('super_admin', 'registrar_analyst')): ?>
                                        <button @click="checkRegistry()" :disabled="reg.busy" class="btn-ghost !py-1.5 !px-3 text-xs"><span x-text="reg.busy ? 'กำลังตรวจสอบ…' : 'ตรวจสอบกับทะเบียนราษฎร'"></span></button>
                                    <?php endif ?>
                                </section>
                                <!-- assistance log -->
                                <section class="rounded-lg border hairline overflow-hidden"<?= hide_attr('residents.p_assist', 'โปรไฟล์ › การติดตามช่วยเหลือ') ?>>
                                    <div class="flex items-center gap-2 px-4 py-3 surface-2">
                                        <?= icon('heart', 'w-4 h-4 text-forest-600') ?>
                                        <h4 class="text-sm font-semibold flex-1">การติดตามช่วยเหลือ <span class="muted font-normal" x-text="assist.items ? '(' + assist.items.length + ')' : ''"></span></h4>
                                        <?php if (can('super_admin', 'registrar_analyst', 'field_officer')): ?>
                                            <button @click="assist.form = !assist.form" class="btn-ghost !py-1.5 !px-3 text-xs"><?= icon('plus', 'w-3.5 h-3.5') ?>บันทึกการช่วยเหลือ</button>
                                        <?php endif ?>
                                    </div>
                                    <form x-show="assist.form" x-transition @submit.prevent="addAssist()" class="p-4 grid grid-cols-2 gap-3 border-t hairline">
                                        <div><label class="label">วันที่</label><input type="date" x-model="assist.f.action_date" required class="input"></div>
                                        <div><label class="label">สถานะ</label><select x-model="assist.f.status" class="input"><template x-for="s in assist.statuses"><option :value="s" x-text="s"></option></template></select></div>
                                        <div class="col-span-2"><label class="label">ประเภทการช่วยเหลือ</label><select x-model="assist.f.action_type" class="input"><template x-for="s in assist.types"><option :value="s" x-text="s"></option></template></select></div>
                                        <div class="col-span-2"><label class="label">หน่วยงานที่ดำเนินการ</label><input x-model="assist.f.agency" list="agency-list" required class="input"><datalist id="agency-list"><template x-for="a in assist.agencies"><option :value="a"></option></template></datalist></div>
                                        <div class="col-span-2"><label class="label">รายละเอียด / ผลการดำเนินงาน</label><textarea x-model="assist.f.detail" rows="2" class="input"></textarea></div>
                                        <button class="btn-forest col-span-2" :disabled="busy"><?= icon('save', 'w-4 h-4') ?>บันทึก</button>
                                    </form>
                                    <ol class="p-4 space-y-3 border-t hairline">
                                        <template x-for="a in assist.items || []" :key="a.id">
                                            <li class="flex gap-3">
                                                <span class="mt-1.5 w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + assistColor(a.status)"></span>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-medium"><span x-text="a.action_type"></span> <span class="badge ml-1" :style="'background:' + assistColor(a.status) + '1c;color:' + assistColor(a.status)" x-text="a.status"></span></div>
                                                    <div class="text-[11px] muted" x-text="a.action_date + ' · ' + a.agency + (a.full_name ? ' · ' + a.full_name : '')"></div>
                                                    <p x-show="a.detail" class="text-xs mt-0.5" x-text="a.detail"></p>
                                                </div>
                                            </li>
                                        </template>
                                        <li x-show="assist.items && !assist.items.length" class="text-sm muted">ยังไม่มีการบันทึกการช่วยเหลือ</li>
                                    </ol>
                                </section>
                                <!-- field groups -->
                                <template x-for="g in groups" :key="g.t">
                                    <section>
                                        <h4 class="text-sm font-semibold mb-2" x-text="g.t"></h4>
                                        <dl class="grid grid-cols-2 gap-px rounded-lg overflow-hidden border hairline" style="background:var(--border)">
                                            <template x-for="k in g.k" :key="k">
                                                <div class="p-3" style="background:var(--surface)">
                                                    <dt class="text-[11px] muted" x-text="labels[k] || k"></dt>
                                                    <dd class="text-sm font-medium mt-0.5 break-words" x-text="fmt(k, detail.fields[k])"></dd>
                                                </div>
                                            </template>
                                        </dl>
                                    </section>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- footer actions -->
                    <div class="shrink-0 border-t hairline px-5 sm:px-6 py-3.5 flex flex-wrap gap-2 pb-safe">
                        <?php if (can('super_admin', 'registrar_analyst')): ?>
                            <button x-show="sel.status !== 'approved'" @click="approve()" :disabled="busy" class="btn-forest flex-1"><?= icon('check', 'w-4 h-4') ?>อนุมัติขึ้นแดชบอร์ด</button>
                        <?php endif ?>
                        <a x-show="detail && detail.can_edit" :href="'<?= site_url('residents/edit') ?>/' + sel.code" class="btn-ghost flex-1"><?= icon('save', 'w-4 h-4') ?>แก้ไขข้อมูล</a>
                        <a :href="'<?= site_url('gis-map') ?>?focus=' + sel.code" class="btn-ghost flex-1"><?= icon('map', 'w-4 h-4') ?>ดูบนแผนที่</a>
                        <button @click="close()" class="btn-ghost">ปิด</button>
                    </div>
                </div>
            </template>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function residents() {
    const COLORS = { red: '#dc3c3d', yellow: '#fbb315', green: '#0aac23' };
    const qs = new URLSearchParams(location.search);
    return {
        all: [], loading: true, p: 1, per: 30, sort: 'score', sel: null, detail: null, cid: null, busy: false, reg: { busy: false, msg: '' },
        highlight: qs.get('highlight'),
        f: { q: qs.get('q') || qs.get('highlight') || '', moo: qs.get('moo') || '', subvillage: qs.get('subvillage') || '', tier: qs.get('tier') || '', status: qs.get('status') || '', nationality: qs.get('nationality') || '', need: qs.get('need') || '',
            gender: qs.get('gender') || '', age: qs.get('age') || '', legal: qs.get('legal') || '', occupation: qs.get('occupation') || '', occ_cat: qs.get('occ_cat') || '', occ_name: qs.get('occ_name') || '', lack: qs.get('lack') || '', vgroup: qs.get('vgroup') || '', consent: qs.get('consent') || '', codes: <?= json_encode($codes !== null ? true : '') ?> },
        codeSet: new Set(<?= json_encode($codes ?? [], JSON_UNESCAPED_UNICODE) ?>), codesLabel: <?= json_encode($codesLabel ?? '', JSON_UNESCAPED_UNICODE) ?>,
        LACK: { power: 'ไม่มีไฟฟ้า', water: 'ใช้น้ำลำห้วย', road: 'ทางเดินเท้าเท่านั้น', health: 'ไม่มีสิทธิรักษา', income: 'รายได้ต่ำกว่าเกณฑ์', signal: 'ไม่มีสัญญาณ' },
        CONSENT: { given: 'ยินยอมแล้ว', pending: 'ยังไม่บันทึกความยินยอม', refused: 'ปฏิเสธ', withdrawn: 'ถอนความยินยอม' },
        sorts: [{ k: 'score', l: 'คะแนนสูงสุด' }, { k: 'code', l: 'รหัส' }, { k: 'income', l: 'รายได้ต่ำสุด' }, { k: 'age', l: 'อายุมากสุด' }],
        tierCards: [
            { key: '', label: 'ทั้งหมด', color: '#257de0' },
            { key: 'red', label: 'วิกฤต (แดง)', color: COLORS.red },
            { key: 'yellow', label: 'เฝ้าระวัง (เหลือง)', color: COLORS.yellow },
            { key: 'green', label: 'ปกติ (เขียว)', color: COLORS.green },
        ],
        labels: <?= json_encode(\App\Libraries\DisplayPrefs::PROFILE_LABELS, JSON_UNESCAPED_UNICODE) ?>,
        // ช่องที่ผู้ดูแลซ่อน (ตั้งค่า → การแสดงผล) ถูกตัดออกตั้งแต่ฝั่งเซิร์ฟเวอร์
        groups: <?= json_encode(\App\Libraries\DisplayPrefs::profileGroups(), JSON_UNESCAPED_UNICODE) ?>,

        async init() {
            // หน้าโหลด ระหว่างดึงรายชื่อประชากรทั้งหมด (แสดงเมื่อช้ากว่า ~0.45 วินาที)
            window.PageLoader && PageLoader.show('กำลังโหลดข้อมูลประชากร');
            try {
                const res = await App.api('api/v1/residents');
                this.all = res.data;
            } catch (e) { App.toast(e.message, 'error'); }
            this.loading = false;
            window.PageLoader && PageLoader.hide();
            this.$watch('f', () => (this.p = 1), { deep: true });
            if (this.highlight) {
                const r = this.all.find((x) => x.code === this.highlight);
                if (r) this.open(r);
            } else if (qs.get('q') && this.filtered.length === 1) {
                this.open(this.filtered[0]);
            }
        },
        get filtered() {
            const f = this.f, q = f.q.trim().toLowerCase();
            let out = this.all.filter((r) =>
                (!q || (r.code + ' ' + r.name + ' ' + r.house_no).toLowerCase().includes(q)) &&
                (!f.moo || r.moo == f.moo) && (!f.subvillage || r.subvillage_id == f.subvillage) &&
                (!f.tier || r.tier === f.tier) && (!f.status || (f.status.startsWith('assist:') ? (r.assist || 'none') === f.status.slice(7) : r.status === f.status)) &&
                (!f.nationality || (f.nationality === 'thai') === (r.nationality === 'ไทย')) &&
                (!f.need || r.need.startsWith(f.need)) && this.drillOk(r));
            const s = { score: (a, b) => b.score - a.score, code: (a, b) => a.code.localeCompare(b.code), income: (a, b) => a.income - b.income, age: (a, b) => b.age - a.age }[this.sort];
            return out.sort(s);
        },
        // ตัวเลขสรุปตามเงื่อนไขที่เลือก (ช่วงอายุปรับได้ที่ AGE_BANDS)
        get stats() {
            const rows = this.filtered, f = this.f, AGE_BANDS = [['0-2', '0–2 ปี'], ['3-5', '3–5 ปี'], ['6-11', '6–11 ปี'], ['12-14', '12–14 ปี'], ['15-17', '15–17 ปี'], ['18-24', '18–24 ปี'], ['25-59', '25–59 ปี'], ['60-', '60 ปีขึ้นไป']];
            const areas = {};
            rows.forEach((r) => {
                const key = f.moo ? r.subvillage_id : r.moo, label = f.moo ? r.subvillage : 'หมู่ที่ ' + r.moo;
                if (key == null) return;
                (areas[key] ??= { key, label, n: 0 }).n++;
            });
            return {
                scope: f.subvillage ? 'กลุ่มบ้านที่เลือก' : (f.moo ? 'หมู่ที่ ' + f.moo + ' ทั้งหมด' : 'ทุกหมู่บ้าน'),
                total: rows.length,
                areas: Object.values(areas).sort((a, b) => String(a.key).localeCompare(String(b.key), undefined, { numeric: true })),
                thai: rows.filter((r) => r.nationality === 'ไทย').length, non: rows.filter((r) => r.nationality && r.nationality !== 'ไทย').length,
                male: rows.filter((r) => r.gender === 'ชาย').length, female: rows.filter((r) => r.gender === 'หญิง').length,
                ages: AGE_BANDS.map(([band, label]) => ({ band, label, n: rows.filter((r) => r.age != null && this.ageIn(r.age, band)).length })),
            };
        },
        get pages() { return Math.max(1, Math.ceil(this.filtered.length / this.per)); },
        get page() { return this.filtered.slice((this.p - 1) * this.per, this.p * this.per); },
        count(t) {
            const f = Object.assign({}, this.f, { tier: '' });
            return this.all.filter((r) => (!t || r.tier === t) && (!f.moo || r.moo == f.moo) && (!f.subvillage || r.subvillage_id == f.subvillage)).length;
        },
        ageIn(a, band) { const m = /^(\d+)-(\d*)$/.exec(band); return !m || (a >= +m[1] && (m[2] === '' || a <= +m[2])); },
        drillOk(r) {
            const f = this.f;
            return (!f.gender || r.gender === f.gender) && (!f.age || this.ageIn(r.age, f.age)) &&
                (!f.legal || (r.legal || '').startsWith(f.legal)) && (!f.occupation || (r.occupation || '').startsWith(f.occupation)) &&
                (!f.occ_cat || (r.occs || []).some((o) => o.c === f.occ_cat)) && (!f.occ_name || (r.occs || []).some((o) => o.n === f.occ_name)) &&
                (!f.lack || (r.lack || '').split(',').includes(f.lack)) && (!f.vgroup || r.vgroup === f.vgroup) &&
                (!f.consent || r.consent === f.consent) && (!f.codes || this.codeSet.has(r.code));
        },
        // อาชีพในประเภทที่เลือก: รายการมาตรฐาน + อาชีพที่ระบุเอง (อื่น ๆ) ที่พบในข้อมูล
        OCC_TREE: <?= json_encode(\App\Libraries\Occupations::tree(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
        get occNames() {
            const c = this.f.occ_cat;
            if (!c) return [];
            const base = this.OCC_TREE[c] || [], extra = new Set();
            this.all.forEach((r) => (r.occs || []).forEach((o) => { if (o.c === c && !base.includes(o.n)) extra.add(o.n); }));
            return base.concat([...extra].sort());
        },
        occMain(r) { return r.occs && r.occs.length ? r.occs[0].n : (r.occupation || '—'); },
        drillChips() {
            const f = this.f, out = [];
            const strip = (s) => String(s).replace(/\s*\(.*$/, '');
            if (f.gender) out.push({ k: 'gender', src: 'เพศ', l: f.gender });
            if (f.age) out.push({ k: 'age', src: 'อายุ', l: f.age.endsWith('-') ? f.age.slice(0, -1) + ' ปีขึ้นไป' : f.age + ' ปี' });
            if (f.legal) out.push({ k: 'legal', src: 'เอกสาร', l: strip(f.legal) });
            if (f.occupation) out.push({ k: 'occupation', src: 'อาชีพ', l: strip(f.occupation) });
            if (f.lack) out.push({ k: 'lack', src: 'ขาด', l: this.LACK[f.lack] || f.lack });
            if (f.vgroup) out.push({ k: 'vgroup', src: 'กลุ่ม', l: f.vgroup });
            if (f.consent) out.push({ k: 'consent', src: 'PDPA', l: this.CONSENT[f.consent] || f.consent });
            if (f.codes) out.push({ k: 'codes', src: '', l: this.codesLabel + ' (' + this.codeSet.size + ')' });
            return out;
        },
        clearDrill(k) { this.f[k] = ''; },
        active() { return Object.values(this.f).some(Boolean); },
        reset() { Object.keys(this.f).forEach((k) => (this.f[k] = '')); },
        exportUrl() {
            const p = new URLSearchParams();
            Object.entries(this.f).forEach(([k, v]) => v && p.set(k === 'nationality' ? 'nationality' : k, v));
            return App.url('residents/export-csv') + '?' + p.toString();
        },
        color(t) { return COLORS[t]; },
        tierLabel(t) { return { red: 'วิกฤต', yellow: 'เฝ้าระวัง', green: 'ปกติ' }[t]; },
        statusLabel(s) { return { approved: 'อนุมัติแล้ว', pending: 'รอตรวจสอบ', synced: 'ซิงก์ออฟไลน์' }[s]; },
        nf: (n) => App.nf(n),
        fmt(k, v) {
            if (v === null || v === undefined || v === '') return '—';
            if (k === 'monthly_income_thb') return App.nf(v) + ' บาท';
            if (k === 'jpt_income_pass') return v == 1 ? 'ผ่านเกณฑ์' : 'ต่ำกว่าเกณฑ์';
            if (k === 'household_size') return v + ' คน';
            if (k === 'age') return v + ' ปี';
            if (k === 'travel_minutes') return v + ' นาที';
            if (k === 'edu_support') return String(v).split(',').join(' · ');
            return v;
        },
        assist: { items: null, form: false, types: [], statuses: [], agencies: [], f: {} },
        assistColor(s) { return { 'วางแผน': '#f47230', 'กำลังดำเนินการ': '#257de0', 'ช่วยเหลือแล้ว': '#0aac23' }[s] || '#8a94a6'; },
        async loadAssist(code) {
            this.assist.items = null; this.assist.form = false;
            try {
                const r = await App.api('api/v1/residents/' + code + '/assistance');
                Object.assign(this.assist, { items: r.actions, types: r.types, statuses: r.statuses, agencies: r.agencies });
                this.assist.f = { action_date: new Date().toISOString().slice(0, 10), status: r.statuses[2], action_type: r.types[0], agency: r.default_agency || '', detail: '' };
            } catch (e) { this.assist.items = []; }
        },
        async addAssist() {
            this.busy = true;
            try {
                const res = await App.api('api/v1/residents/' + this.sel.code + '/assistance', { method: 'POST', json: this.assist.f });
                this.assist.items = res.actions; this.assist.form = false; this.assist.f.detail = '';
                const lvl = res.actions.reduce((m, a) => Math.max(m, { 'วางแผน': 1, 'กำลังดำเนินการ': 2, 'ช่วยเหลือแล้ว': 3 }[a.status]), 0);
                this.sel.assist = ['none', 'planned', 'progress', 'done'][lvl];
                App.toast(res.message, 'success');
            } catch (e) { App.toast(e.message, 'error'); }
            this.busy = false;
        },
        async open(r) {
            this.sel = r; this.detail = null; this.cid = null; this.reg.msg = ''; this.loadAssist(r.code);
            document.body.style.overflow = 'hidden';
            try { this.detail = await App.api('api/v1/residents/' + r.code); } catch (e) { App.toast(e.message, 'error'); }
        },
        close() { this.sel = null; document.body.style.overflow = ''; },
        sparkPts(h) {
            const n = h.length;
            return h.map((x, i) => [n > 1 ? 6 + (i * 188) / (n - 1) : 100, 52 - (x.score / 100) * 48, x.tier, (x.round_code || '') + ' · ' + x.score + ' คะแนน · ' + x.recorded_at.slice(0, 10)]);
        },
        sparkSvg(h) {
            if (h.length < 2) return '';
            const pts = this.sparkPts(h), esc = (t) => String(t).replace(/[&<>"]/g, '');
            const y55 = (52 - 0.55 * 48).toFixed(1);
            return `<line x1="0" x2="200" y1="${y55}" y2="${y55}" stroke="var(--crit)" stroke-dasharray="3 3" stroke-width="1" opacity=".5"/>`
                + `<polyline fill="none" stroke="var(--brand)" stroke-width="2" stroke-linejoin="round" points="${pts.map((p) => p[0].toFixed(1) + ',' + p[1].toFixed(1)).join(' ')}"/>`
                + pts.map((p) => `<circle cx="${p[0].toFixed(1)}" cy="${p[1].toFixed(1)}" r="3" fill="${this.color(p[2])}" stroke="var(--surface)" stroke-width="1.5"><title>${esc(p[3])}</title></circle>`).join('');
        },
        async setConsent(st) {
            const label = { given: 'ยินยอม', refused: 'ปฏิเสธ', withdrawn: 'ถอนความยินยอม' }[st];
            if (!confirm('บันทึกความยินยอม PDPA: ' + label + ' ?')) return;
            try {
                const r = await App.api('api/v1/residents/' + this.sel.code + '/consent', { method: 'POST', json: { status: st } });
                this.detail.consent = { status: st, label: r.consent.label, date: r.consent.consent_date, method: r.consent.consent_method };
                this.sel.consent = st;
                App.toast('บันทึกความยินยอมแล้ว', 'success');
            } catch (e) { App.toast(e.message, 'error'); }
        },
        async checkRegistry() {
            this.reg.busy = true; this.reg.msg = '';
            try {
                const r = await App.api('api/v1/residents/' + this.sel.code + '/registry-check', { method: 'POST' });
                this.detail.registry = { ...this.detail.registry, status: r.status, label: r.label };
                this.reg.msg = r.message;
                App.toast(r.label, r.status === 'verified' ? 'success' : 'warn');
            } catch (e) { App.toast(e.message, 'error'); }
            this.reg.busy = false;
        },
        async reveal() {
            try { this.cid = (await App.api('api/v1/residents/' + this.sel.code + '/reveal-cid', { method: 'POST' })).cid; App.toast('แสดงเลขเต็มแล้ว — ระบบบันทึก Audit Log', 'warn'); }
            catch (e) { App.toast(e.message, 'error'); }
        },
        async approve() {
            this.busy = true;
            try {
                const res = await App.api('residents/approve/' + this.sel.id, { method: 'POST' });
                this.sel.status = 'approved';
                if (this.detail) this.detail.fields.workflow_status = 'อนุมัติขึ้นแดชบอร์ดแล้ว (Approved)';
                App.toast(res.message, 'success');
            } catch (e) { App.toast(e.message, 'error'); }
            this.busy = false;
        },
    };
}
</script>
<?= $this->endSection() ?>
