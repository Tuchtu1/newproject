<?php

namespace App\Controllers;

use App\Libraries\Pdpa;

class AuthController extends BaseController
{
    public function login()
    {
        if (session()->get('user')) {
            return redirect()->to(site_url('/'));
        }

        return view('auth/login');
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $user     = db_connect()->table('users')->where(['username' => $username, 'is_active' => 1])->get()->getRowArray();

        if (! $user || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
        }
        if (! \App\Libraries\Branding::siteOpen() && $user['role'] !== 'super_admin') {
            return redirect()->back()->withInput()->with('error', 'ระบบปิดอยู่ชั่วคราว — เข้าสู่ระบบได้เฉพาะผู้ดูแลระบบ');
        }
        session()->regenerate();
        session()->set('user', [
            'id'           => (int) $user['id'],
            'username'     => $user['username'],
            'full_name'    => $user['full_name'],
            'role'         => $user['role'],
            'agency_code'  => $user['agency_code'],
            'assigned_moo' => $user['assigned_moo'] === null ? null : (int) $user['assigned_moo'],
        ]);
        Pdpa::audit('LOGIN');
        $to = session()->get('redirect_after_login') ?: site_url('/');
        session()->remove('redirect_after_login');

        return redirect()->to($to)->with('welcome', true);
    }

    public function logout()
    {
        if (session()->get('user')) {
            Pdpa::audit('LOGOUT');
        }
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
