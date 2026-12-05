<?php

namespace App\Controllers;

use App\Libraries\Pdpa;

class UserController extends BaseController
{
    private const ROLES = ['super_admin', 'registrar_analyst', 'field_officer', 'executive_viewer'];

    public function index()
    {
        $db = db_connect();

        return view('users/index', [
            'users'    => $db->table('users u')
                ->select('u.id, u.username, u.full_name, u.role, u.agency_code, u.assigned_moo, u.is_active, u.created_at, MAX(l.created_at) AS last_seen')
                ->join('pdpa_audit_logs l', "l.user_id = u.id AND l.action_type = 'LOGIN'", 'left')
                ->groupBy('u.id')->orderBy('u.role')->orderBy('u.username')->get()->getResultArray(),
            'agencies' => $db->table('partner_agencies')->select('agency_code, agency_name_th')->get()->getResultArray(),
            'roles'    => self::ROLES,
            'nav'      => 'users',
            'title'    => 'จัดการผู้ใช้งาน',
        ]);
    }

    public function save()
    {
        $in   = $this->request->getPost();
        $id   = (int) ($in['id'] ?? 0);
        $db   = db_connect();
        $user = $in['username'] ?? '';
        if (! preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', (string) $user)) {
            return redirect()->back()->with('error', 'ชื่อผู้ใช้ต้องเป็นภาษาอังกฤษ/ตัวเลข 3–60 ตัวอักษร');
        }
        if (! in_array($in['role'] ?? '', self::ROLES, true) || trim((string) ($in['full_name'] ?? '')) === '') {
            return redirect()->back()->with('error', 'กรุณากรอกชื่อ-สกุล และเลือกบทบาท');
        }
        if ($db->table('users')->where('username', $user)->where('id !=', $id)->countAllResults()) {
            return redirect()->back()->with('error', 'ชื่อผู้ใช้นี้ถูกใช้แล้ว');
        }
        $moo = in_array((int) ($in['assigned_moo'] ?? 0), [4, 5, 6], true) ? (int) $in['assigned_moo'] : null;
        $row = [
            'username'     => $user,
            'full_name'    => mb_substr(trim($in['full_name']), 0, 150),
            'role'         => $in['role'],
            'agency_code'  => mb_substr((string) ($in['agency_code'] ?? 'SBPAC'), 0, 30),
            'assigned_moo' => $moo,
            'is_active'    => isset($in['is_active']) ? 1 : 0,
        ];
        $pw = (string) ($in['password'] ?? '');
        if ($pw !== '' || ! $id) {
            if (! self::strong($pw)) {
                return redirect()->back()->with('error', 'รหัสผ่านต้องยาวอย่างน้อย 8 ตัว มีทั้งตัวอักษรและตัวเลข');
            }
            $row['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        if ($id === (int) session('user')['id'] && ($row['role'] !== 'super_admin' || ! $row['is_active'])) {
            return redirect()->back()->with('error', 'ไม่สามารถลดสิทธิ์หรือปิดบัญชีของตนเองได้');
        }
        if ($id) {
            $db->table('users')->where('id', $id)->update($row);
            Pdpa::audit('USER_UPDATE', $user);
        } else {
            $db->table('users')->insert($row);
            Pdpa::audit('USER_CREATE', $user);
        }

        return redirect()->to(site_url('users'))->with('success', 'บันทึกผู้ใช้ ' . $user . ' เรียบร้อยแล้ว');
    }

    public function profile()
    {
        return view('profile/index', ['nav' => 'profile', 'title' => 'บัญชีของฉัน']);
    }

    public function changePassword()
    {
        $uid  = (int) session('user')['id'];
        $db   = db_connect();
        $hash = $db->table('users')->select('password_hash')->where('id', $uid)->get()->getRow('password_hash');
        $cur  = (string) $this->request->getPost('current_password');
        $new  = (string) $this->request->getPost('new_password');
        if (! password_verify($cur, (string) $hash)) {
            return redirect()->back()->with('error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        }
        if (! self::strong($new) || $new !== $this->request->getPost('confirm_password')) {
            return redirect()->back()->with('error', 'รหัสผ่านใหม่ต้องยาว 8 ตัวขึ้นไป มีตัวอักษรและตัวเลข และพิมพ์ยืนยันให้ตรงกัน');
        }
        $db->table('users')->where('id', $uid)->update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);
        Pdpa::audit('CHANGE_PASSWORD');

        return redirect()->to(site_url('profile'))->with('success', 'เปลี่ยนรหัสผ่านเรียบร้อยแล้ว');
    }

    private static function strong(string $pw): bool
    {
        return mb_strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
    }
}
