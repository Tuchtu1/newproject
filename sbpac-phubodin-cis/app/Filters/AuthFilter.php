<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');
        if ($user) {
            // ตรวจบัญชีทุกคำขอ: ถูกระงับ → ออกจากระบบทันที / เปลี่ยนบทบาท → มีผลทันที
            $row = db_connect()->table('users')->select('role, assigned_moo, full_name, agency_code, is_active')->where('id', $user['id'])->get()->getRowArray();
            if (! $row || ! (int) $row['is_active']) {
                session()->remove('user');
                $user = null;
            } else {
                unset($row['is_active']);
                $row['assigned_moo'] = $row['assigned_moo'] === null ? null : (int) $row['assigned_moo'];
                if (array_intersect_key($user, $row) != $row) {
                    session()->set('user', array_merge($user, $row));
                }
            }
        }
        if (! $user) {
            if (str_starts_with($request->getUri()->getPath(), 'api/') || $request->isAJAX()) {
                return service('response')->setStatusCode(401)->setJSON(['error' => 'กรุณาเข้าสู่ระบบ']);
            }
            session()->set('redirect_after_login', current_url());

            return redirect()->to(site_url('login'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
