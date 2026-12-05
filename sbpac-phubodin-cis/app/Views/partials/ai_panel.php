<?php
/** @var string $scope  @var string $title */
$scope = $scope ?? 'overview';
$aiTitle = $ai_title ?? 'AI สรุปสถานการณ์';
$isAdmin = (session('user')['role'] ?? '') === 'super_admin';
?>
<section class="card card-pad reveal relative overflow-hidden ai-panel" x-data="aiPanel('<?= esc($scope, 'js') ?>')">
    <div class="relative flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="tint-ico !w-10 !h-10" style="--k:var(--brand)"><?= icon('sparkles', 'w-5 h-5') ?></div>
            <div>
                <h3 class="card-title"><?= esc($aiTitle) ?></h3>
                <p class="card-sub" x-show="sum" x-cloak>สร้างโดย <span class="num" x-text="sum?.model"></span> · <span x-text="when"></span></p>
                <p class="card-sub" x-show="!sum && ready" x-cloak>Google Gemini · วิเคราะห์จากสถิติรวม ไม่มีข้อมูลระบุตัวบุคคล</p>
                <p class="card-sub" x-show="!ready && loaded" x-cloak>ยังไม่ได้เปิดใช้ AI<?php if ($isAdmin): ?> — <a href="<?= site_url('settings/ai') ?>" class="text-sbpac-600 underline">ตั้งค่า Gemini API Key</a><?php else: ?> (ติดต่อผู้ดูแลระบบ)<?php endif ?></p>
            </div>
        </div>
        <button type="button" @click="generate()" :disabled="busy || !ready" class="btn-primary !py-2 disabled:opacity-50">
            <svg x-show="busy" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <span x-show="!busy"><?= icon('sparkles', 'w-4 h-4') ?></span>
            <span x-text="busy ? 'AI กำลังวิเคราะห์…' : (sum ? 'สรุปใหม่' : 'สรุปด้วย AI')"></span>
        </button>
    </div>

    <div class="relative mt-4">
        <template x-if="busy && !sum">
            <div class="space-y-2.5 animate-pulse"><div class="h-3 rounded bg-slate-200 dark:bg-white/10 w-1/3"></div><div class="h-3 rounded bg-slate-200 dark:bg-white/10"></div><div class="h-3 rounded bg-slate-200 dark:bg-white/10 w-5/6"></div><div class="h-3 rounded bg-slate-200 dark:bg-white/10 w-2/3"></div></div>
        </template>
        <div x-show="sum" x-cloak :class="open ? '' : 'max-h-56 overflow-hidden ai-fade'" class="ai-body text-sm leading-relaxed font-body transition-all" x-html="sum?.html"></div>
        <div x-show="sum" x-cloak class="mt-3 flex flex-wrap items-center justify-between gap-2">
            <button type="button" @click="open = !open" class="text-xs font-medium text-sbpac-600" x-text="open ? 'ย่อ ▲' : 'อ่านทั้งหมด ▼'"></button>
            <div class="flex gap-2">
                <button type="button" @click="copy()" class="btn-ghost !py-1.5 !text-xs">คัดลอก</button>
            </div>
        </div>
        <p x-show="sum" x-cloak class="mt-2 text-[11px] muted">⚠ บทสรุปโดย AI จากสถิติรวม อาจคลาดเคลื่อน โปรดตรวจสอบกับตัวเลขบนแดชบอร์ดก่อนใช้อ้างอิง</p>
        <p x-show="err" x-cloak class="mt-2 text-xs text-rose-600" x-text="err"></p>
    </div>
</section>
<?php if (! defined('AI_PANEL_JS')): define('AI_PANEL_JS', 1); ?>
<style>
    .ai-body .ai-h { font-weight: 600; font-size: .95rem; margin: .9rem 0 .35rem; color: var(--text, inherit); }
    .ai-body .ai-h:first-child { margin-top: 0; }
    .ai-body .ai-ul, .ai-body .ai-ol { padding-left: 1.2rem; margin: .25rem 0; }
    .ai-body .ai-ul { list-style: disc; } .ai-body .ai-ol { list-style: decimal; }
    .ai-body li { margin: .2rem 0; } .ai-body p { margin: .35rem 0; }
    .ai-fade { -webkit-mask-image: linear-gradient(#000 70%, transparent); mask-image: linear-gradient(#000 70%, transparent); }
</style>
<script>
    function aiPanel(scope) {
        return {
            scope, sum: null, ready: false, loaded: false, busy: false, open: false, err: '',
            get when() {
                if (!this.sum) return '';
                const d = new Date(this.sum.created_at.replace(' ', 'T'));
                return d.toLocaleString('th-TH', { dateStyle: 'medium', timeStyle: 'short' });
            },
            async init() {
                try { const r = await App.api('api/v1/ai/summary?scope=' + this.scope); this.ready = r.ready; this.sum = r.summary; } catch (e) {}
                this.loaded = true;
            },
            async generate() {
                this.busy = true; this.err = '';
                try {
                    const r = await App.api('api/v1/ai/summary', { method: 'POST', json: { scope: this.scope } });
                    this.sum = r.summary; this.open = true;
                    App.toast(r.summary.cached ? 'แสดงบทสรุปล่าสุด (เพิ่งสร้างไม่ถึง 1 นาที)' : 'AI สรุปเสร็จแล้ว', 'success');
                } catch (e) { this.err = e.message; App.toast(e.message, 'error'); }
                this.busy = false;
            },
            copy() {
                navigator.clipboard?.writeText(this.sum.content).then(() => App.toast('คัดลอกแล้ว', 'success'));
            },
        };
    }
</script>
<?php endif ?>
