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
        $logo = Branding::get('logo_path');
        $icon = $logo !== '' && is_file(FCPATH . $logo)
            ? ['src' => base_url($logo), 'sizes' => '512x512', 'type' => 'image/' . (str_ends_with($logo, '.jpg') ? 'jpeg' : pathinfo($logo, PATHINFO_EXTENSION))]
            : ['src' => base_url('assets/img/emblem.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml'];

        return $this->response->setContentType('application/manifest+json')->setJSON([
            'name'             => Branding::get('site_name'),
            'short_name'       => mb_substr(Branding::get('site_short'), 0, 24),
            'start_url'        => site_url('field-offline'),
            'scope'            => base_url(),
            'display'          => 'standalone',
            'background_color' => '#0a1022',
            'theme_color'      => '#0a1022',
            'lang'             => 'th',
            'icons'            => [$icon + ['purpose' => 'any']],
        ]);
    }
}
