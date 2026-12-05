<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = session()->get('user');
        if (! $user || ($arguments && ! in_array($user['role'], $arguments, true))) {
            if (str_contains($request->getUri()->getPath(), 'api/') || $request->isAJAX()) {
                return service('response')->setStatusCode(403)->setJSON(['error' => 'สิทธิ์ของท่านไม่สามารถใช้งานฟังก์ชันนี้ได้']);
            }
            session()->setFlashdata('error', 'สิทธิ์ของท่านไม่สามารถเข้าถึงหน้านี้ได้');

            return redirect()->to(site_url('/'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
