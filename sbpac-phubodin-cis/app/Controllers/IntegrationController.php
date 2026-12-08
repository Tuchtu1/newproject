<?php

namespace App\Controllers;

use App\Libraries\Branding;
use App\Libraries\CivilRegistry;
use App\Libraries\Gemini;
use App\Libraries\Notifier;
use App\Libraries\Pdpa;
use App\Libraries\NavMenu;
use App\Libraries\UiTheme;

/**
 * ตั้งค่าการเชื่อมต่อ: อีเมลแจ้งเตือน · AI (Gemini) · ทะเบียนราษฎร  (super_admin)
 */
class IntegrationController extends BaseController
{
    private function page(string $tab, array $extra = [])
    {
        return view('settings/' . $tab, $extra + ['b' => Branding::all(), 'tab' => $tab, 'nav' => 'settings', 'title' => 'ตั้งค่าระบบ']);
    }

    // ---------------------------------------------------------------- history (ประวัติการแก้ไข)
    public function history()
    {
        $f    = ['area' => (string) $this->request->getGet('area'), 'q' => trim((string) $this->request->getGet('q'))];
        $per  = 40;
        $page = max(1, (int) $this->request->getGet('page'));
        $all  = [];
        foreach (\App\Libraries\DisplayPrefs::catalog() as $p) {
            foreach ($p['groups'] as $items) {
                foreach ($items as $k => $l) {
                    $all[$k] = $p['label'] . ' › ' . $l;
                }
            }
        }

        return $this->page('history', [
            'rows' => \App\Libraries\ChangeLog::list($f, $per, ($page - 1) * $per), 'total' => \App\Libraries\ChangeLog::count($f),
            'f' => $f, 'pg' => $page, 'per' => $per, 'dispLabels' => $all,
        ]);
    }

    public function restoreHistory(int $id)
    {
        [$ok, $msg] = \App\Libraries\ChangeLog::restore($id);
        Pdpa::audit('UPDATE_SETTINGS');

        return redirect()->back()->with($ok ? 'success' : 'error', $msg);
    }

    // ---------------------------------------------------------------- appearance
    public function access()
    {
        return $this->page('access');
    }

    public function saveAccess()
    {
        $p    = $this->request->getPost();
        $open = ($p['site_open'] ?? '') === '1' ? '1' : '0';
        $was  = Branding::get('site_open');
        $vals = [
            'site_open'           => $open,
            'site_closed_title'   => mb_substr(trim((string) ($p['site_closed_title'] ?? '')), 0, 120) ?: Branding::DEFAULTS['site_closed_title'],
            'site_closed_message' => mb_substr(trim((string) ($p['site_closed_message'] ?? '')), 0, 600),
            'site_closed_until'   => mb_substr(trim((string) ($p['site_closed_until'] ?? '')), 0, 80),
            'login_show_demo'     => ($p['login_show_demo'] ?? '') === '1' ? '1' : '0',
        ];
        if ($open !== $was) {
            $vals['site_closed_at'] = $open === '0' ? date('Y-m-d H:i:s') : '';
            $vals['site_closed_by'] = $open === '0' ? (session('user')['full_name'] ?? '') : '';
            \App\Libraries\Pdpa::audit($open === '0' ? 'SITE_CLOSE' : 'SITE_OPEN');
        }
        Branding::save($vals);

        return redirect()->to('settings/access')->with('success', $open === '1' ? 'บันทึกแล้ว — ระบบเปิดให้ใช้งานตามปกติ' : 'บันทึกแล้ว — ระบบปิดอยู่ ผู้ใช้อื่นจะเห็นหน้าปิดปรับปรุง (ท่านยังใช้งานได้)');
    }

    public function appearance()
    {
        return $this->page('appearance', ['org' => UiTheme::org()]);
    }

    public function saveAppearance()
    {
        $in = $this->request->getPost();
        // สีที่เพิ่มเอง (ชื่อ + รหัสสี) ไม่ซ้ำ ไม่เกิน MAX_COLORS
        $colors = [];
        foreach ((array) ($in['ui_colors_c'] ?? []) as $i => $c) {
            $c = strtolower(trim((string) $c));
            if (UiTheme::isHex($c) && ! isset($colors[$c]) && count($colors) < UiTheme::MAX_COLORS) {
                $colors[$c] = ['n' => mb_substr(trim(strip_tags((string) ($in['ui_colors_n'][$i] ?? ''))), 0, 30) ?: $c, 'c' => $c];
            }
        }
        $accent = (string) ($in['ui_accent'] ?? '');
        if (UiTheme::isHex($accent)) {
            $accent = isset($colors[strtolower($accent)]) ? strtolower($accent) : '';
        } elseif (! in_array($accent, UiTheme::ACCENTS, true)) {
            $accent = '';
        }
        Branding::save([
            'ui_preset' => isset(UiTheme::PRESETS[$in['ui_preset'] ?? '']) ? $in['ui_preset'] : 'civic',
            'ui_motion' => isset(UiTheme::MOTIONS[$in['ui_motion'] ?? '']) ? $in['ui_motion'] : 'lively',
            'ui_accent' => $accent,
            'ui_colors' => json_encode(array_values($colors), JSON_UNESCAPED_UNICODE),
            'ui_lock'   => isset($in['ui_lock']) ? '1' : '0',
        ]);
        Pdpa::audit('UPDATE_SETTINGS');

        return redirect()->to('settings/appearance')->with('success', 'บันทึกรูปแบบหน้าตาแล้ว — ผู้ใช้ทุกคนจะเห็นเมื่อเปิดหน้าถัดไป');
    }

    // ---------------------------------------------------------------- menu
    // ---------------------------------------------------------------- display (ซ่อนส่วน/คอลัมน์/ช่องข้อมูล)
    public function display()
    {
        $role = (string) $this->request->getGet('role');
        $role = isset(NavMenu::ROLES[$role]) ? $role : '';
        $sets = \App\Libraries\DisplayPrefs::roleSets();

        return $this->page('display', [
            'catalog' => \App\Libraries\DisplayPrefs::catalog(), 'role' => $role, 'sets' => $sets,
            'own'     => $role !== '' && isset($sets[$role]),
            'hidden'  => array_fill_keys(\App\Libraries\DisplayPrefs::listFor($role), true),
        ]);
    }

    /** ฟอร์มส่งคีย์ที่ “แสดง” (ติ๊กไว้) → ที่เหลือคือซ่อน */
    private function postedHidden(): array
    {
        $shown = array_fill_keys((array) $this->request->getPost('show'), true);
        $hide  = [];
        foreach (\App\Libraries\DisplayPrefs::catalog() as $p) {
            foreach ($p['groups'] as $items) {
                foreach (array_keys($items) as $k) {
                    if (! isset($shown[$k])) {
                        $hide[] = $k;
                    }
                }
            }
        }

        return $hide;
    }

    public function saveDisplay()
    {
        $role = (string) $this->request->getPost('role');
        $role = isset(NavMenu::ROLES[$role]) ? $role : '';
        $own  = $role === '' || $this->request->getPost('own') === '1';
        $n    = \App\Libraries\DisplayPrefs::save($this->postedHidden(), $role, $own);
        Pdpa::audit('UPDATE_DISPLAY', 'hidden=' . $n . ($role ? ' role=' . $role : ''));
        $who = $role ? NavMenu::ROLES[$role] : 'ทุกบทบาท';

        return redirect()->to(site_url('settings/display') . ($role ? '?role=' . $role : '') . '#' . preg_replace('/[^a-z]/', '', (string) $this->request->getPost('page')))
            ->with('success', ! $own ? $who . ' กลับไปใช้ชุดเดียวกับทุกบทบาทแล้ว' : ('บันทึกแล้ว (' . $who . ') · ' . ($n ? 'ซ่อนอยู่ ' . $n . ' รายการ' : 'แสดงทุกรายการ')));
    }

    /** ดูตัวอย่างก่อนบันทึก: เก็บชุดที่ติ๊กไว้ในเซสชัน แล้วเปิดหน้านั้นด้วย ?dp_preview=1 */
    public function previewDisplay()
    {
        $page = (string) $this->request->getPost('preview_page');
        if (! isset(\App\Libraries\DisplayPrefs::PAGES[$page])) {
            return redirect()->back();
        }
        $role = (string) $this->request->getPost('role');
        $own  = $role === '' || $this->request->getPost('own') === '1';
        $keys = $own ? \App\Libraries\DisplayPrefs::clean($this->postedHidden()) : \App\Libraries\DisplayPrefs::baseList();
        session()->set('dp_preview', ['keys' => $keys, 'role' => isset(NavMenu::ROLES[$role]) ? $role : '', 'page' => $page]);

        return redirect()->to(site_url($page === 'dashboard' ? '/' : $page) . '?dp_preview=1');
    }

    public function menu()
    {
        return $this->page('menu', ['cfg' => NavMenu::config()]);
    }

    public function saveMenu()
    {
        $data = json_decode((string) $this->request->getPost('nav_json'), true);
        if (! is_array($data)) {
            return redirect()->back()->with('error', 'ข้อมูลเมนูไม่ถูกต้อง กรุณาลองใหม่');
        }
        NavMenu::save($data);
        Pdpa::audit('UPDATE_SETTINGS');

        return redirect()->to('settings/menu')->with('success', 'บันทึกเมนูแล้ว — ผู้ใช้ทุกคนจะเห็นเมื่อเปิดหน้าถัดไป');
    }

    public function resetMenu()
    {
        NavMenu::reset();
        Pdpa::audit('UPDATE_SETTINGS');

        return redirect()->to('settings/menu')->with('success', 'คืนค่าเมนูเริ่มต้นแล้ว');
    }

    // ---------------------------------------------------------------- email
    public function notify()
    {
        $db = db_connect();

        return $this->page('notify', [
            'logs'  => $db->table('notification_logs')->orderBy('id', 'DESC')->limit(15)->get()->getResultArray(),
            'users' => $db->table('users')->select('id, username, full_name, role, email, notify_email')->where('is_active', 1)->orderBy('role')->get()->getResultArray(),
            'resolved' => Notifier::recipients(),
        ]);
    }

    public function saveNotify()
    {
        $in   = $this->request->getPost();
        $port = (int) ($in['smtp_port'] ?? 587);
        $bad  = array_filter(preg_split('/[\s,;]+/', (string) ($in['mail_recipients'] ?? ''), -1, PREG_SPLIT_NO_EMPTY), static fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL));
        if ($bad) {
            return redirect()->back()->withInput()->with('error', 'อีเมลไม่ถูกต้อง: ' . implode(', ', array_slice($bad, 0, 3)));
        }
        if (($in['mail_from'] ?? '') !== '' && ! filter_var($in['mail_from'], FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'อีเมลผู้ส่งไม่ถูกต้อง');
        }
        $vals = [
            'smtp_host'          => mb_substr(trim((string) ($in['smtp_host'] ?? '')), 0, 150),
            'smtp_port'          => (string) ($port > 0 && $port < 65536 ? $port : 587),
            'smtp_crypto'        => in_array($in['smtp_crypto'] ?? '', ['tls', 'ssl', 'none'], true) ? $in['smtp_crypto'] : 'tls',
            'smtp_user'          => mb_substr(trim((string) ($in['smtp_user'] ?? '')), 0, 150),
            'mail_from'          => trim((string) ($in['mail_from'] ?? '')),
            'mail_from_name'     => mb_substr(trim((string) ($in['mail_from_name'] ?? '')), 0, 150),
            'mail_recipients'    => mb_substr(trim((string) ($in['mail_recipients'] ?? '')), 0, 2000),
            'notify_pending_min' => (string) max(1, min(999, (int) ($in['notify_pending_min'] ?? 10))),
            'notify_hour'        => sprintf('%02d', max(0, min(23, (int) ($in['notify_hour'] ?? 7)))),
        ];
        foreach (['mail_enabled', 'mail_to_users', 'notify_new_red', 'notify_pending', 'notify_pop_event', 'notify_daily', 'notify_weekly', 'notify_monthly', 'notify_alert_rules', 'notify_include_ai'] as $k) {
            $vals[$k] = isset($in[$k]) ? '1' : '0';
        }
        Branding::save($vals);
        Branding::saveSecret('smtp_pass', ! empty($in['clear_smtp_pass']) ? null : (string) ($in['smtp_pass'] ?? ''));

        // อีเมลผู้ใช้ที่รับแจ้งเตือน
        $db = db_connect();
        foreach ((array) ($in['user_email'] ?? []) as $uid => $email) {
            $email = trim((string) $email);
            $db->table('users')->where('id', (int) $uid)->update([
                'email'        => filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null,
                'notify_email' => isset($in['user_notify'][$uid]) && filter_var($email, FILTER_VALIDATE_EMAIL) ? 1 : 0,
            ]);
        }
        Pdpa::audit('UPDATE_SETTINGS', 'notify');

        return redirect()->to(site_url('settings/notify'))->with('success', 'บันทึกการตั้งค่าอีเมลแล้ว');
    }

    public function testNotify()
    {
        $to  = trim((string) $this->request->getPost('test_to')) ?: (Notifier::recipients()[0] ?? '');
        $res = filter_var($to, FILTER_VALIDATE_EMAIL)
            ? Notifier::send('TEST', Notifier::buildTest()[0], Notifier::buildTest()[1], [$to])
            : ['ok' => false, 'error' => 'กรุณาระบุอีเมลผู้รับทดสอบ'];

        return redirect()->to(site_url('settings/notify'))->with($res['ok'] ? 'success' : 'error', $res['ok'] ? 'ส่งอีเมลทดสอบถึง ' . $to . ' แล้ว' : 'ส่งไม่สำเร็จ: ' . $res['error']);
    }

    public function sendDigest()
    {
        $type = $this->request->getPost('type') === 'daily' ? 'daily' : 'weekly';
        $res  = Notifier::sendDigest($type);

        return redirect()->to(site_url('settings/notify'))->with($res['ok'] ? 'success' : 'error', $res['ok'] ? 'ส่งสรุป' . ($type === 'daily' ? 'รายวัน' : 'รายสัปดาห์') . 'ถึงผู้บริหารแล้ว (' . count(Notifier::recipients()) . ' คน)' : 'ส่งไม่สำเร็จ: ' . $res['error']);
    }

    // ---------------------------------------------------------------- AI
    public function ai()
    {
        return $this->page('ai', [
            'history' => db_connect()->table('ai_summaries')->select('id, scope, scope_moo, model, created_at')->orderBy('id', 'DESC')->limit(10)->get()->getResultArray(),
            'preview' => Gemini::prompt('overview', null),
        ]);
    }

    public function saveAi()
    {
        $in    = $this->request->getPost();
        $model = trim((string) ($in['gemini_model'] ?? ''));
        if (! preg_match('/^[a-z0-9.\-]{3,80}$/i', $model)) {
            return redirect()->back()->withInput()->with('error', 'ชื่อโมเดลไม่ถูกต้อง');
        }
        Branding::save([
            'ai_enabled'     => isset($in['ai_enabled']) ? '1' : '0',
            'gemini_model'   => $model,
            'ai_cache_hours' => (string) max(1, min(168, (int) ($in['ai_cache_hours'] ?? 12))),
        ]);
        Branding::saveSecret('gemini_api_key', ! empty($in['clear_key']) ? null : trim((string) ($in['gemini_api_key'] ?? '')));
        Pdpa::audit('UPDATE_SETTINGS', 'ai');

        return redirect()->to(site_url('settings/ai'))->with('success', 'บันทึกการตั้งค่า AI แล้ว');
    }

    public function aiModels()
    {
        try {
            if (! Branding::hasSecret('gemini_api_key')) {
                throw new \RuntimeException('กรุณาบันทึก API Key ก่อน');
            }

            return $this->response->setJSON(['models' => Gemini::listModels()]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(502)->setJSON(['error' => $e->getMessage()]);
        }
    }

    // ---------------------------------------------------------------- registry
    public function registry()
    {
        return $this->page('registry');
    }

    public function saveRegistry()
    {
        $in  = $this->request->getPost();
        $url = trim((string) ($in['registry_endpoint'] ?? ''));
        $mode = in_array($in['registry_mode'] ?? '', ['off', 'sandbox', 'api'], true) ? $in['registry_mode'] : 'sandbox';
        if ($mode === 'api' && ! preg_match('#^https://[^\s]+$#i', $url)) {
            return redirect()->back()->withInput()->with('error', 'โหมดเชื่อมต่อจริงต้องใช้ Endpoint แบบ HTTPS');
        }
        Branding::save([
            'registry_mode'     => $mode,
            'registry_endpoint' => mb_substr($url, 0, 250),
            'registry_agency'   => mb_substr(trim((string) ($in['registry_agency'] ?? '')), 0, 50),
            'registry_timeout'  => (string) max(3, min(60, (int) ($in['registry_timeout'] ?? 15))),
        ]);
        Branding::saveSecret('registry_api_key', ! empty($in['clear_key']) ? null : trim((string) ($in['registry_api_key'] ?? '')));
        Pdpa::audit('UPDATE_SETTINGS', 'registry');
        $t = CivilRegistry::test();

        return redirect()->to(site_url('settings/registry'))->with($t['ok'] ? 'success' : 'error', 'บันทึกแล้ว · ทดสอบการเชื่อมต่อ: ' . $t['message']);
    }
}
