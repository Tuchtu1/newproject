<?php

namespace App\Libraries;

/**
 * แจ้งเตือนผู้บริหารทางอีเมล (SMTP ตั้งค่าผ่านหน้าเว็บ)
 *  - กรณีวิกฤตใหม่ (สีแดง) — รวมเป็นอีเมลเดียวต่อคำขอ ส่งหลังตอบกลับผู้ใช้แล้ว
 *  - ข้อมูลรออนุมัติค้างเกินกำหนด
 *  - เหตุการณ์ประชากร (เสียชีวิต/ย้ายออก)
 *  - สรุปรายวัน / รายสัปดาห์ (พร้อมบทสรุป AI ถ้าเปิดใช้)
 * ทุกการส่งบันทึกใน notification_logs · ไม่ส่งชื่อ-สกุลหรือเลขประจำตัวทางอีเมล (PDPA)
 */
class Notifier
{
    private static array $redQueue = [];
    private static array $popQueue = [];

    public static function enabled(): bool
    {
        return Branding::get('mail_enabled') === '1' && Branding::get('smtp_host') !== '';
    }

    /** รายชื่อผู้รับ: อีเมลที่ระบุ + ผู้ใช้ที่เปิดรับแจ้งเตือน */
    public static function recipients(): array
    {
        $list = preg_split('/[\s,;]+/', Branding::get('mail_recipients'), -1, PREG_SPLIT_NO_EMPTY);
        if (Branding::get('mail_to_users') === '1') {
            foreach (db_connect()->table('users')->select('email')->where(['notify_email' => 1, 'is_active' => 1])->where('email IS NOT NULL')->get()->getResultArray() as $u) {
                $list[] = $u['email'];
            }
        }

        return array_values(array_unique(array_filter(array_map('trim', $list), static fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }

    /**
     * @return array{ok:bool, error?:string}
     */
    public static function send(string $event, string $subject, string $html, ?array $to = null): array
    {
        $to ??= self::recipients();
        $db   = db_connect();
        $log  = static fn (string $status, ?string $err = null) => $db->table('notification_logs')->insert(['event' => $event, 'recipients' => implode(', ', $to), 'subject' => mb_substr($subject, 0, 250), 'status' => $status, 'error' => $err]);
        if (! self::enabled()) {
            $log('skipped', 'ยังไม่ได้เปิดใช้งาน/ตั้งค่า SMTP');

            return ['ok' => false, 'error' => 'ยังไม่ได้เปิดใช้งานอีเมล หรือยังไม่ได้ตั้งค่า SMTP'];
        }
        if (! $to) {
            $log('skipped', 'ไม่มีผู้รับ');

            return ['ok' => false, 'error' => 'ยังไม่ได้กำหนดผู้รับอีเมล'];
        }
        try {
            $email = \Config\Services::email([
                'protocol'    => 'smtp',
                'SMTPHost'    => Branding::get('smtp_host'),
                'SMTPPort'    => (int) Branding::get('smtp_port'),
                'SMTPUser'    => Branding::get('smtp_user'),
                'SMTPPass'    => Branding::secret('smtp_pass'),
                'SMTPCrypto'  => in_array(Branding::get('smtp_crypto'), ['tls', 'ssl'], true) ? Branding::get('smtp_crypto') : '',
                'SMTPTimeout' => 15,
                'mailType'    => 'html',
                'charset'     => 'UTF-8',
                'newline'     => "\r\n",
                'CRLF'        => "\r\n",
            ], false);
            $from = Branding::get('mail_from') ?: Branding::get('smtp_user');
            $email->setFrom($from, Branding::get('mail_from_name') ?: Branding::get('site_short'));
            $email->setTo(array_shift($to));
            if ($to) {
                $email->setBCC($to); // ผู้รับไม่เห็นอีเมลของกันและกัน
            }
            $email->setSubject($subject);
            $email->setMessage(self::layout($subject, $html));
            if (! $email->send(false)) {
                $err = trim(strip_tags($email->printDebugger(['headers'])));
                $log('failed', mb_substr($err, 0, 2000));

                return ['ok' => false, 'error' => mb_substr($err, 0, 300)];
            }
        } catch (\Throwable $e) {
            $log('failed', $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
        $log('sent');

        return ['ok' => true];
    }

    // ================================================================ events
    public static function queueRedCase(array $r): void
    {
        if (Branding::get('notify_new_red') === '1') {
            self::$redQueue[$r['sample_code']] = $r;
        }
    }

    public static function queuePopEvent(string $type, array $r): void
    {
        if (Branding::get('notify_pop_event') === '1' && in_array($type, ['death', 'move_out'], true)) {
            self::$popQueue[] = [$type, $r];
        }
    }

    /** เรียกจาก post_system (หลังส่งหน้าเว็บให้ผู้ใช้แล้ว) */
    public static function flush(): void
    {
        try {
            if (self::$redQueue && self::enabled()) {
                $rows = self::$redQueue;
                self::$redQueue = [];
                $n    = count($rows);
                $html = '<p style="margin:0 0 14px">ระบบตรวจพบ <b style="color:#dc3c3d">กรณีวิกฤต (สีแดง) ใหม่ ' . $n . ' ราย</b> ที่ต้องได้รับการช่วยเหลือเร่งด่วน</p>' . self::table(
                    ['รหัส', 'พื้นที่', 'คะแนน', 'ปัจจัยหลัก', 'ความต้องการ → หน่วยงาน'],
                    array_map(static fn ($r) => [
                        esc($r['sample_code']), 'ม.' . esc((string) ($r['moo_no'] ?? '')) . ' ' . esc($r['subvillage_name_th'] ?? ''),
                        '<b style="color:#dc3c3d">' . (int) $r['vuln_score'] . '</b>',
                        esc(implode(', ', array_slice(array_column(VulnerabilityScorer::evaluate($r)['breakdown'], 'label'), 0, 3))),
                        esc(preg_replace('/\s*\(.*$/u', '', $r['primary_urgent_need'])) . ' → ' . esc($r['lead_agency']),
                    ], array_values($rows))
                ) . self::button('residents?tier=red', 'เปิดรายชื่อกลุ่มวิกฤต');
                self::send('NEW_RED', '[แจ้งเตือนด่วน] กรณีวิกฤตใหม่ ' . $n . ' ราย · ' . Branding::get('site_short'), $html);
            }
            if (self::$popQueue && self::enabled()) {
                $rows = self::$popQueue;
                self::$popQueue = [];
                $html = '<p style="margin:0 0 14px">มีการบันทึกการเปลี่ยนแปลงประชากร ' . count($rows) . ' รายการ</p>' . self::table(['เหตุการณ์', 'รหัส', 'เพศ/อายุ', 'พื้นที่'], array_map(static fn ($x) => [
                    $x[0] === 'death' ? 'เสียชีวิต' : 'ย้ายออก', esc($x[1]['sample_code']), esc($x[1]['gender']) . ' ' . (int) $x[1]['age'] . ' ปี', 'ม.' . esc((string) ($x[1]['moo_no'] ?? '')),
                ], $rows)) . self::button('population', 'ดูการเปลี่ยนแปลงประชากร');
                self::send('POP_EVENT', 'การเปลี่ยนแปลงประชากร · ' . Branding::get('site_short'), $html);
            }
            self::runScheduled();
        } catch (\Throwable $e) {
            log_message('error', 'Notifier flush: ' . $e->getMessage());
        }
    }

    /**
     * งานตามรอบ (สรุปรายวัน/รายสัปดาห์, ข้อมูลค้างอนุมัติ) — เรียกจาก spark notify:run หรือ pseudo-cron ทุก 30 นาที
     *
     * @return list<string> งานที่ส่ง
     */
    public static function runScheduled(bool $force = false): array
    {
        if (! self::enabled()) {
            return [];
        }
        $now  = time();
        $last = strtotime(Branding::get('notify_last_check') ?: '2000-01-01');
        if (! $force && $now - $last < 1800) {
            return [];
        }
        Branding::save(['notify_last_check' => date('Y-m-d H:i:s', $now)]);
        $done = [];
        $hour = (int) Branding::get('notify_hour');
        $due  = (int) date('G', $now) >= $hour;

        if (Branding::get('notify_daily') === '1' && $due && substr(Branding::get('notify_last_daily'), 0, 10) !== date('Y-m-d', $now)) {
            Branding::save(['notify_last_daily' => date('Y-m-d H:i:s', $now)]);
            self::sendDigest('daily');
            $done[] = 'daily';
        }
        if (Branding::get('notify_weekly') === '1' && $due && date('N', $now) === '1' && substr(Branding::get('notify_last_weekly'), 0, 10) !== date('Y-m-d', $now)) {
            Branding::save(['notify_last_weekly' => date('Y-m-d H:i:s', $now)]);
            self::sendDigest('weekly');
            $done[] = 'weekly';
        }
        if (Branding::get('notify_pending') === '1' && $due && substr(Branding::get('notify_last_pending'), 0, 10) !== date('Y-m-d', $now)) {
            $n = db_connect()->table('sample_residents')->where('resident_status', 'active')->like('workflow_status', 'Pending')->countAllResults();
            if ($n >= max(1, (int) Branding::get('notify_pending_min'))) {
                Branding::save(['notify_last_pending' => date('Y-m-d H:i:s', $now)]);
                self::send('PENDING', 'ข้อมูลรออนุมัติ ' . $n . ' รายการ · ' . Branding::get('site_short'),
                    '<p>มีข้อมูลประชากร <b>' . $n . ' รายการ</b> อยู่ในสถานะ “รอตรวจสอบ” ซึ่งยังไม่ถูกนำขึ้นแดชบอร์ดผู้บริหาร</p>' . self::button('residents?status=pending', 'ตรวจสอบและอนุมัติ'));
                $done[] = 'pending';
            }
        }

        // กฎเตือนภัย: ส่งเมื่อจำนวนคนที่เข้าเงื่อนไขเปลี่ยนจากครั้งก่อน (วันละครั้ง)
        if (Branding::get('notify_alert_rules') === '1' && $due && substr(Branding::get('notify_last_rules'), 0, 10) !== date('Y-m-d', $now)) {
            Branding::save(['notify_last_rules' => date('Y-m-d H:i:s', $now)]);
            if (self::sendAlertRules()['ok'] ?? false) {
                $done[] = 'rules';
            }
        }
        // รายงานประจำเดือน: วันที่ 1 ของเดือน
        if (Branding::get('notify_monthly') === '1' && $due && date('j', $now) === '1' && substr(Branding::get('notify_last_monthly'), 0, 7) !== date('Y-m', $now)) {
            Branding::save(['notify_last_monthly' => date('Y-m-d H:i:s', $now)]);
            self::sendMonthly();
            $done[] = 'monthly';
        }

        return $done;
    }

    /** อีเมลกฎเตือนภัย (เฉพาะกฎที่เปิด “ส่งอีเมล” และจำนวนเปลี่ยน) — มีเฉพาะจำนวน ไม่มีชื่อ/รหัส */
    public static function sendAlertRules(bool $force = false): array
    {
        $db   = db_connect();
        $rows = [];
        foreach (AlertRules::all(true) as $r) {
            if (! (int) $r['notify']) {
                continue;
            }
            $n    = count(AlertRules::match($r['cond']));
            $prev = $r['last_count'] === null ? null : (int) $r['last_count'];
            $db->table('alert_rules')->where('id', $r['id'])->update(['last_count' => $n]);
            if ($force || $prev === null || $prev !== $n) {
                $d      = $prev === null ? '—' : (($n - $prev > 0 ? '+' : '') . ($n - $prev));
                $rows[] = [esc($r['name']), AlertRules::SEVERITY[$r['severity']][0], '<b>' . $n . '</b>', $d];
                $db->table('alert_rules')->where('id', $r['id'])->update(['last_notified_at' => date('Y-m-d H:i:s')]);
            }
        }
        if (! $rows) {
            return ['ok' => false, 'error' => 'ไม่มีการเปลี่ยนแปลง'];
        }

        return self::send('ALERT_RULES', 'สัญญาณเตือนตามกฎ ' . count($rows) . ' รายการ · ' . Branding::get('site_short'),
            '<p>จำนวนผู้ที่เข้าเงื่อนไขกฎเตือนภัยเปลี่ยนแปลงจากการตรวจครั้งก่อน</p>' . self::table(['กฎ', 'ความรุนแรง', 'จำนวน (คน)', 'เปลี่ยนแปลง'], $rows)
            . '<p style="font-size:12px;color:#64748b">อีเมลนี้มีเฉพาะจำนวน — ดูรายชื่อได้ในระบบตามสิทธิ์ของท่าน</p>' . self::button('/', 'เปิดแดชบอร์ด'));
    }

    /** รายงานประจำเดือน: สรุปตัวเลข + ลิงก์หน้ารายงาน A4 */
    public static function sendMonthly(?string $ym = null): array
    {
        $m  = \App\Controllers\MonitoringController::monthlyData($ym);
        $mo = $m['month'];
        $t  = $m['s']['tier'];
        $tot = end($m['card']) ?: ['v' => []];
        $th = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        [$y, $mn] = array_map('intval', explode('-', $m['ym']));
        $name = $th[$mn] . ' ' . ($y + 543);
        $rows = [
            ['ทะเบียนรายบุคคล', number_format($m['s']['sample']) . ' คน'],
            ['กลุ่มวิกฤต (แดง)', number_format($t['red']) . ' คน (' . round($t['red'] / max(1, $m['s']['sample']) * 100, 1) . '%)'],
            ['สำรวจ/ยืนยันข้อมูลในเดือน', number_format($mo['surveyed']) . ' คน'],
            ['บันทึกการช่วยเหลือ / ปิดเคส', $mo['actions'] . ' ครั้ง / ' . $mo['closed'] . ' คน'],
            ['ครัวเรือนสำรวจแล้วในรอบปัจจุบัน', ($tot['v']['coverage'] ?? '—') . '%'],
            ['มีบันทึกความยินยอม PDPA', ($tot['v']['consent'] ?? '—') . '%'],
            ['คะแนนคุณภาพข้อมูล', $m['dq']['score'] . '%'],
        ];

        return self::send('MONTHLY', 'รายงานประจำเดือน' . $name . ' · ' . Branding::get('site_short'),
            '<p>สรุปสถานการณ์ประจำเดือน<b>' . $name . '</b> (ข้อมูลสรุป ไม่มีข้อมูลรายบุคคล)</p>' . self::table(['รายการ', 'ค่า'], $rows)
            . self::button('reports/monthly?m=' . $m['ym'], 'เปิดรายงานฉบับเต็ม (พิมพ์ A4 / บันทึกเป็น PDF)'));
    }

    /** สรุปผู้บริหาร (รายวัน/รายสัปดาห์) */
    public static function sendDigest(string $type = 'weekly'): array
    {
        $s    = (new Analytics())->summary();
        $days = $type === 'daily' ? 1 : 7;
        $from = date('Y-m-d', strtotime("-{$days} days"));
        $db   = db_connect();
        $ev   = array_column($db->query('SELECT event_type t, COUNT(*) n FROM population_events WHERE event_date >= ? GROUP BY t', [$from])->getResultArray(), 'n', 't');
        $newR = $db->table('sample_residents')->where('created_at >=', $from)->countAllResults();
        $acts = $db->table('assistance_actions')->where('action_date >=', $from)->countAllResults();
        $asr  = Assistance::summary((new Analytics())->residents()->select('r.id, r.alert_tier')->get()->getResultArray())['red'];
        $t    = $s['tier'];

        $kpi = static fn ($v, $l, $c = '#0f1e46') => '<td style="padding:10px;border:1px solid #e5e9f3;border-radius:10px;text-align:center"><div style="font-size:22px;font-weight:700;color:' . $c . '">' . $v . '</div><div style="font-size:12px;color:#64748b">' . $l . '</div></td>';
        $html = '<p style="margin:0 0 12px">สรุปสถานการณ์' . ($type === 'daily' ? 'ประจำวัน' : 'ประจำสัปดาห์') . ' ณ ' . thdate(date('Y-m-d'), true) . '</p>'
            . '<table role="presentation" cellspacing="6" style="width:100%;border-collapse:separate"><tr>'
            . $kpi(nf($s['sample']), 'ประชากรในระบบ') . $kpi(nf($t['red']), 'กลุ่มวิกฤต', '#dc3c3d') . $kpi(nf($t['yellow']), 'เฝ้าระวัง', '#b07800') . $kpi($asr['done'] . '/' . $asr['total'], 'วิกฤตช่วยเหลือแล้ว', '#0aac23')
            . '</tr></table>'
            . '<h3 style="font-size:15px;margin:18px 0 6px">ความเคลื่อนไหวในรอบ ' . $days . ' วัน</h3><ul style="margin:0;padding-left:18px;line-height:1.8">'
            . '<li>บันทึกข้อมูลประชากรใหม่ ' . nf($newR) . ' ราย · การช่วยเหลือ ' . nf($acts) . ' ครั้ง</li>'
            . '<li>เกิด ' . (int) ($ev['birth'] ?? 0) . ' · ตาย ' . (int) ($ev['death'] ?? 0) . ' · ย้ายเข้า ' . (int) ($ev['move_in'] ?? 0) . ' · ย้ายออก ' . (int) ($ev['move_out'] ?? 0) . ' คน</li>'
            . '<li>กลุ่มวิกฤตที่ยังไม่ได้รับการช่วยเหลือ <b style="color:#dc3c3d">' . nf($asr['none']) . '</b> ราย</li>'
            . '<li>งบประมาณบูรณาการเบิกจ่ายแล้ว ' . nf($s['budget']['rate'], 1) . '%</li></ul>'
            . '<h3 style="font-size:15px;margin:18px 0 6px">ประเด็นสำคัญ</h3><ul style="margin:0;padding-left:18px;line-height:1.7">'
            . implode('', array_map(static fn ($i) => '<li><b>' . esc($i['title']) . '</b> — ' . esc($i['text']) . '</li>', array_slice($s['insights'], 0, 4))) . '</ul>';

        if (Branding::get('notify_include_ai') === '1' && Gemini::ready()) {
            try {
                $ai   = Gemini::summary('overview', null, false);
                $html .= '<h3 style="font-size:15px;margin:18px 0 6px">บทสรุปโดย AI (' . esc($ai['model']) . ')</h3><div style="background:#f6f8fc;border-radius:12px;padding:12px 14px;font-size:13.5px;line-height:1.7">' . $ai['html'] . '</div><p style="font-size:11px;color:#94a3b8">สร้างโดย AI จากสถิติรวม (ไม่มีข้อมูลระบุตัวบุคคล) โปรดตรวจสอบก่อนใช้อ้างอิง</p>';
            } catch (\Throwable $e) {
                log_message('warning', 'digest AI: ' . $e->getMessage());
            }
        }
        $html .= self::button('', 'เปิด War-Room Dashboard');

        return self::send($type === 'daily' ? 'DIGEST_DAILY' : 'DIGEST_WEEKLY', ($type === 'daily' ? 'สรุปประจำวัน' : 'สรุปประจำสัปดาห์') . ' · ' . Branding::get('site_short'), $html);
    }

    // ================================================================ html helpers
    private static function table(array $head, array $rows): string
    {
        $h = '<table style="width:100%;border-collapse:collapse;font-size:13px"><tr>';
        foreach ($head as $c) {
            $h .= '<th style="text-align:left;padding:8px;background:#f1f4fa;border-bottom:1px solid #e5e9f3">' . $c . '</th>';
        }
        $h .= '</tr>';
        foreach ($rows as $r) {
            $h .= '<tr>' . implode('', array_map(static fn ($c) => '<td style="padding:8px;border-bottom:1px solid #eef1f6;vertical-align:top">' . $c . '</td>', $r)) . '</tr>';
        }

        return $h . '</table>';
    }

    private static function button(string $path, string $label): string
    {
        return '<p style="margin:20px 0 0"><a href="' . esc(site_url($path), 'attr') . '" style="display:inline-block;background:#1e3a8a;color:#fff;text-decoration:none;padding:10px 18px;border-radius:10px;font-weight:600">' . esc($label) . ' →</a></p>';
    }

    private static function layout(string $title, string $body): string
    {
        return '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>'
            . '<body style="margin:0;background:#eef1f6;font-family:Tahoma,Sarabun,sans-serif;color:#0f172a">'
            . '<div style="max-width:640px;margin:0 auto;padding:20px">'
            . '<div style="background:linear-gradient(120deg,#0a1022,#1e3a8a);color:#fff;border-radius:16px 16px 0 0;padding:18px 22px">'
            . '<div style="font-size:12px;color:#e2c056">' . esc(Branding::get('site_short')) . '</div>'
            . '<div style="font-size:18px;font-weight:700;margin-top:4px">' . esc($title) . '</div></div>'
            . '<div style="background:#fff;border-radius:0 0 16px 16px;padding:20px 22px;font-size:14px;line-height:1.6">' . $body . '</div>'
            . '<p style="font-size:11px;color:#94a3b8;text-align:center;margin-top:14px">อีเมลอัตโนมัติจาก ' . esc(Branding::get('site_name')) . ' · ไม่มีข้อมูลระบุตัวบุคคลตาม พ.ร.บ.คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562</p>'
            . '</div></body></html>';
    }
}
