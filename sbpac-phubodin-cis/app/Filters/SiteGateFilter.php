<?php

namespace App\Filters;

use App\Libraries\Branding;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * เปิด-ปิดเว็บไซต์ (ตั้งค่าระบบ → การเข้าถึงระบบ)
 * เมื่อปิด: ผู้ดูแลระบบ (super_admin) ยังใช้งานได้ตามปกติ · ผู้ใช้อื่นและผู้เยี่ยมชมเห็นหน้า “ปิดปรับปรุง” (HTTP 503)
 * หน้าเข้าสู่ระบบ/ออกจากระบบเปิดเสมอ เพื่อให้ผู้ดูแลเข้ามาเปิดระบบได้ (AuthController ปฏิเสธบทบาทอื่นเอง)
 */
class SiteGateFilter implements FilterInterface
{
    private const ALWAYS = ['login', 'logout', 'manifest.json'];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_cli() || Branding::siteOpen()) {
            return null;
        }
        $user = session()->get('user');
        if ($user && $user['role'] === 'super_admin') {
            return null;
        }
        if (in_array(trim(uri_string(), '/'), self::ALWAYS, true) || str_starts_with(trim(uri_string(), '/'), 'app-icon/')) {
            return null;
        }

        $res = service('response')->setStatusCode(503)->setHeader('Retry-After', '3600')->setHeader('Cache-Control', 'no-store');
        $path = trim(uri_string(), '/');
        if (str_starts_with($path, 'api/') || $request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            // แอปออฟไลน์จะเก็บข้อมูลไว้ในเครื่องต่อ (ลบเฉพาะรายการที่เซิร์ฟเวอร์รับแล้ว)
            return $res->setJSON(['error' => Branding::get('site_closed_title') . ' — ข้อมูลที่ยังไม่ซิงก์จะเก็บไว้ในเครื่อง', 'closed' => true]);
        }

        helper(['url', 'ui']);

        return $res->setBody(view('auth/closed', ['user' => $user]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
