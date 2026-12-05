<?php

namespace App\Controllers;

use App\Libraries\ImageUpload;
use App\Libraries\Pdpa;

class GalleryController extends BaseController
{
    public const CATEGORIES = ['กิจกรรมพระราชทาน', 'กิจกรรมพัฒนา', 'สาธารณสุข/สุขศาลา', 'การศึกษา/ศศช.', 'วนเกษตร/อาชีพ', 'ลงพื้นที่สำรวจ', 'ภัยพิบัติ/ช่วยเหลือ'];

    public function index()
    {
        $db = db_connect();

        return view('gallery/index', [
            'items'      => $db->table('gallery_items g')->select('g.*, v.moo_no, u.full_name')
                ->join('villages v', 'v.id = g.village_id', 'left')->join('users u', 'u.id = g.created_by', 'left')
                ->orderBy('g.event_date', 'DESC')->orderBy('g.id', 'DESC')->get()->getResultArray(),
            'villages'   => $db->table('villages')->orderBy('moo_no')->get()->getResultArray(),
            'categories' => self::CATEGORIES,
            'nav'        => 'gallery',
            'title'      => 'แกลเลอรีกิจกรรม',
        ]);
    }

    public function upload()
    {
        $title = trim((string) $this->request->getPost('title'));
        $cat   = (string) $this->request->getPost('category');
        if ($title === '' || ! in_array($cat, self::CATEGORIES, true)) {
            return redirect()->back()->withInput()->with('error', 'กรุณาระบุชื่อกิจกรรมและหมวดหมู่');
        }
        $files = $this->request->getFileMultiple('images') ?: [];
        $files = array_values(array_filter($files, static fn ($f) => $f && $f->getError() !== UPLOAD_ERR_NO_FILE));
        if (! $files) {
            return redirect()->back()->withInput()->with('error', 'กรุณาเลือกรูปภาพอย่างน้อย 1 รูป');
        }
        if (count($files) > 12) {
            return redirect()->back()->withInput()->with('error', 'อัปโหลดได้ครั้งละไม่เกิน 12 รูป');
        }
        $date    = $this->request->getPost('event_date');
        $village = (int) $this->request->getPost('village_id') ?: null;
        $saved   = 0;
        $db      = db_connect();
        try {
            foreach ($files as $f) {
                $path = ImageUpload::store($f, 'gallery', 8);
                $db->table('gallery_items')->insert([
                    'title'       => mb_substr($title, 0, 200),
                    'description' => mb_substr(trim((string) $this->request->getPost('description')), 0, 2000) ?: null,
                    'event_date'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) ? $date : null,
                    'village_id'  => $village,
                    'category'    => $cat,
                    'image_path'  => $path,
                    'created_by'  => session('user')['id'],
                ]);
                $saved++;
            }
        } catch (\RuntimeException $e) {
            return redirect()->to(site_url('gallery'))->with('error', ($saved ? "อัปโหลดสำเร็จ {$saved} รูป แต่ " : '') . $e->getMessage());
        }
        Pdpa::audit('GALLERY_UPLOAD', 'images=' . $saved);

        return redirect()->to(site_url('gallery'))->with('success', "เพิ่มภาพกิจกรรม {$saved} รูปเรียบร้อยแล้ว");
    }

    public function delete(int $id)
    {
        $db  = db_connect();
        $row = $db->table('gallery_items')->where('id', $id)->get()->getRowArray();
        if ($row) {
            ImageUpload::delete($row['image_path']);
            $db->table('gallery_items')->where('id', $id)->delete();
            Pdpa::audit('GALLERY_DELETE', 'id=' . $id);
        }

        return redirect()->to(site_url('gallery'))->with('success', 'ลบภาพแล้ว');
    }
}
