<?php

namespace App\Controllers;

use App\Libraries\Branding;
use App\Libraries\ImageUpload;
use App\Libraries\Pdpa;

class SettingsController extends BaseController
{
    public function index()
    {
        return view('settings/index', ['b' => Branding::all(), 'nav' => 'settings', 'title' => 'ตั้งค่าระบบ']);
    }

    public function save()
    {
        $in   = $this->request->getPost();
        $vals = [];
        foreach (['site_name', 'site_short', 'site_subtitle', 'org_line', 'motto', 'royal_caption', 'royal_subcaption'] as $k) {
            $v = trim((string) ($in[$k] ?? ''));
            $vals[$k] = $v !== '' ? mb_substr($v, 0, 250) : Branding::DEFAULTS[$k];
        }
        foreach (['royal_on_login', 'royal_on_dashboard', 'royal_on_about', 'royal_on_briefing'] as $k) {
            $vals[$k] = isset($in[$k]) ? '1' : '0';
        }

        try {
            foreach (['logo' => ['logo_path', 3], 'royal_photo' => ['royal_photo_path', 8]] as $field => [$key, $mb]) {
                $file = $this->request->getFile($field);
                if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                    $vals[$key] = ImageUpload::store($file, 'branding', $mb);
                    ImageUpload::delete(Branding::get($key));
                }
                if (! empty($in['reset_' . $field])) {
                    ImageUpload::delete(Branding::get($key));
                    $vals[$key] = '';
                }
            }
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        Branding::save($vals);
        Pdpa::audit('UPDATE_SETTINGS');

        return redirect()->to(site_url('settings'))->with('success', 'บันทึกการตั้งค่าเรียบร้อยแล้ว');
    }

    /** Web App Manifest แบบไดนามิก (ชื่อ/ไอคอนตามการตั้งค่า) */
    public function manifest()
    {
        $ic = static fn ($size, $purpose) => ['src' => site_url('app-icon/' . $size . ($purpose === 'maskable' ? '?m=1' : '')) . (($purpose === 'maskable' ? '&' : '?') . 'v=' . self::iconVersion()), 'sizes' => $size . 'x' . $size, 'type' => 'image/png', 'purpose' => $purpose];

        return $this->response->setContentType('application/manifest+json')->setHeader('Cache-Control', 'no-cache')->setJSON([
            'id'               => base_url(),
            'name'             => Branding::get('site_name'),
            'short_name'       => mb_substr(Branding::get('site_short'), 0, 24),
            'description'      => Branding::get('site_subtitle'),
            'start_url'        => site_url('/') . '?source=pwa',
            'scope'            => base_url(),
            'display'          => 'standalone',
            'orientation'      => 'any',
            'background_color' => '#f3f3ef',
            'theme_color'      => '#1f3c88',
            'lang'             => 'th',
            'icons'            => [$ic(192, 'any'), $ic(512, 'any'), $ic(512, 'maskable')],
            'shortcuts'        => [
                ['name' => 'สำรวจภาคสนาม (ออฟไลน์)', 'short_name' => 'สำรวจ', 'url' => site_url('field-offline'), 'icons' => [$ic(192, 'any')]],
                ['name' => 'แดชบอร์ดสถานการณ์', 'short_name' => 'ภาพรวม', 'url' => site_url('/'), 'icons' => [$ic(192, 'any')]],
                ['name' => 'ข้อมูลประชากร', 'short_name' => 'ประชากร', 'url' => site_url('residents'), 'icons' => [$ic(192, 'any')]],
            ],
        ]);
    }

    private static function iconVersion(): string
    {
        $logo = Branding::get('logo_path');

        return substr(md5($logo . '|' . (is_file(FCPATH . $logo) ? filemtime(FCPATH . $logo) : 0)), 0, 8);
    }

    /**
     * ไอคอนแอป (PNG สี่เหลี่ยม) จากโลโก้ที่อัปโหลด — 180 / 192 / 512 · ?m=1 = maskable (เว้นขอบ 20% พื้นขาว)
     * โลโก้เป็น SVG หรือเซิร์ฟเวอร์ไม่มี GD → ใช้ไอคอนตราสัญลักษณ์สำเร็จรูป (assets/img/icon-*.png)
     */
    public function appIcon(int $size = 192)
    {
        $size = in_array($size, [180, 192, 512], true) ? $size : 192;
        $mask = $this->request->getGet('m') === '1' || $size === 180;
        $logo = Branding::get('logo_path');
        $src  = $logo !== '' && is_file(FCPATH . $logo) ? FCPATH . $logo : null;
        $ext  = $src ? strtolower(pathinfo($src, PATHINFO_EXTENSION)) : '';
        $load = ['png' => 'imagecreatefrompng', 'jpg' => 'imagecreatefromjpeg', 'jpeg' => 'imagecreatefromjpeg', 'webp' => 'imagecreatefromwebp'][$ext] ?? null;
        $out  = $this->response->setContentType('image/png')->setHeader('Cache-Control', 'public, max-age=604800');
        if (! $load || ! function_exists($load) || ! function_exists('imagecreatetruecolor')) {
            $f = FCPATH . 'assets/img/' . ($size === 180 ? 'apple-touch-icon' : ($mask ? 'icon-maskable-512' : 'icon-' . $size)) . '.png';

            return $out->setBody((string) file_get_contents($f));
        }
        $cache = WRITEPATH . 'cache/appicon-' . self::iconVersion() . '-' . $size . ($mask ? 'm' : '') . '.png';
        if (! is_file($cache)) {
            $im  = @$load($src);
            if (! $im) {
                return $out->setBody((string) file_get_contents(FCPATH . 'assets/img/icon-192.png'));
            }
            $dst = imagecreatetruecolor($size, $size);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, $mask ? imagecolorallocate($dst, 255, 255, 255) : imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagealphablending($dst, true);
            $box = (int) round($size * ($mask ? 0.62 : 0.9));
            $w   = imagesx($im);
            $h   = imagesy($im);
            $k   = min($box / $w, $box / $h);
            $nw  = (int) round($w * $k);
            $nh  = (int) round($h * $k);
            imagecopyresampled($dst, $im, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
            imagepng($dst, $cache);
            imagedestroy($im);
            imagedestroy($dst);
        }

        return $out->setBody((string) file_get_contents($cache));
    }
}
