<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * บีบอัด gzip สำหรับ HTML/JSON ขนาดใหญ่ (ทะเบียน 4,200 คน ~3 MB → ~0.3 MB)
 * ใช้แทน mod_deflate ซึ่ง XAMPP ปิดไว้เป็นค่าเริ่มต้น
 */
class CompressFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $body = $response->getBody();
        // development: Debug Toolbar ต่อท้าย HTML หลังตัวกรองนี้ จึงไม่บีบอัด
        if (ENVIRONMENT === 'development' || ! is_string($body) || strlen($body) < 2048 || ! function_exists('gzencode')
            || $response->hasHeader('Content-Encoding')
            || ! str_contains((string) $request->getHeaderLine('Accept-Encoding'), 'gzip')) {
            return;
        }
        $type = $response->getHeaderLine('Content-Type');
        if ($type !== '' && ! preg_match('#(text/html|application/json|manifest\+json|text/csv)#', $type)) {
            return;
        }
        if (str_contains($type, 'text/csv')) {
            return; // ไฟล์ดาวน์โหลด ไม่บีบอัด
        }

        return $response->setBody(gzencode($body, 5))->setHeader('Content-Encoding', 'gzip')->appendHeader('Vary', 'Accept-Encoding');
    }
}
