<?php

namespace App\Controllers;

use App\Libraries\Branding;
use App\Libraries\Notifier;

/**
 * ตัวอย่างอีเมลแจ้งเตือนทุกแบบ (สำหรับนำเสนอผู้บริหาร)
 * สร้างจากแม่แบบเดียวกับที่ระบบใช้ส่งจริงและข้อมูลจริง ณ ขณะนั้น — ไม่ส่ง ไม่เปลี่ยนสถานะการแจ้งเตือน และไม่เรียก AI
 */
class EmailSampleController extends BaseController
{
    public function index()
    {
        $order   = array_flip(['red', 'pop', 'daily', 'weekly', 'pending', 'rules', 'monthly', 'test']);
        $samples = Notifier::samples();
        usort($samples, static fn ($a, $b) => ($order[$a['key']] ?? 99) <=> ($order[$b['key']] ?? 99));
        foreach ($samples as &$s) {
            $s['doc'] = Notifier::render($s['subject'], $s['html']);
            unset($s['html']);
        }
        unset($s);

        return view('reports/emails', [
            'title'      => 'ตัวอย่างอีเมลแจ้งเตือน',
            'samples'    => $samples,
            'enabled'    => Notifier::enabled(),
            'recipients' => count(Notifier::recipients()),
            'from'       => (Branding::get('mail_from_name') ?: Branding::get('site_short')) . (Branding::get('mail_from') ? ' <' . Branding::get('mail_from') . '>' : ''),
            'print'      => $this->request->getGet('print') === '1',
        ]);
    }

    /** ผู้ดูแล: ส่งตัวอย่างหนึ่งแบบไปยังอีเมลที่ระบุ (หัวเรื่องขึ้นต้น [ตัวอย่าง]) */
    public function send()
    {
        $key = (string) $this->request->getPost('key');
        $to  = trim((string) $this->request->getPost('to'));
        $s   = current(array_filter(Notifier::samples(), static fn ($x) => $x['key'] === $key));
        $res = ! $s ? ['ok' => false, 'error' => 'ไม่พบแบบอีเมล']
            : (! filter_var($to, FILTER_VALIDATE_EMAIL) ? ['ok' => false, 'error' => 'อีเมลผู้รับไม่ถูกต้อง']
            : Notifier::send('SAMPLE_' . $s['event'], '[ตัวอย่าง] ' . $s['subject'], $s['html'], [$to], $key === 'monthly' ? Notifier::monthlyAttachment() : []));

        return redirect()->to(site_url('reports/emails') . '#' . $key)->with($res['ok'] ? 'success' : 'error', $res['ok'] ? 'ส่งตัวอย่าง “' . ($s['name'] ?? '') . '” ถึง ' . $to . ' แล้ว' : 'ส่งไม่สำเร็จ: ' . $res['error']);
    }
}
