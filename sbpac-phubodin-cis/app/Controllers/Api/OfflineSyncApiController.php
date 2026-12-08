<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Pdpa;
use App\Libraries\ResidentService;

class OfflineSyncApiController extends BaseController
{
    /** โทเคน CSRF ใหม่ก่อนซิงก์ (หน้าออฟไลน์อาจเปิดค้างไว้นานหลายวัน) */
    public function csrf()
    {
        return $this->response->setJSON(['name' => csrf_token(), 'hash' => csrf_hash()]);
    }

    public function syncBatch()
    {
        $payload = $this->input();
        $records = $payload['records'] ?? [];
        if (! is_array($records) || count($records) > 500) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'รูปแบบข้อมูลไม่ถูกต้อง']);
        }
        $ok = [];
        $failed = [];
        foreach ($records as $rec) {
            $uuid = isset($rec['local_uuid']) ? substr(preg_replace('/[^a-f0-9-]/i', '', (string) $rec['local_uuid']), 0, 40) : null;
            $photo = is_string($rec['photo'] ?? null) ? $rec['photo'] : null;
            unset($rec['photo']);
            // อาชีพละเอียด (ประเภท → อาชีพ) จากตัวเลือกในโหมดภาคสนาม
            $occ     = is_array($rec['occ_rows'] ?? null) ? array_slice($rec['occ_rows'], 0, 10) : null;
            $occMain = (int) ($rec['occ_main'] ?? 0);
            unset($rec['occ_rows'], $rec['occ_main']);
            $code = isset($rec['resident_code']) ? preg_replace('/[^A-Z0-9-]/', '', (string) $rec['resident_code']) : '';
            if ($code !== '') {
                // ระเบียนเดิมที่ค้นหาแล้วแก้ไขในโหมดภาคสนาม → อัปเดตระเบียนเดิม (ไม่สร้างซ้ำ)
                $old = \App\Libraries\Analytics::forCurrentUser()->residents()->select('r.*')->where('r.sample_code', $code)->get()->getRowArray();
                if (! $old || (can('field_officer') && (int) $old['created_by'] !== (int) (session('user')['id'] ?? 0))) {
                    $failed[] = ['local_uuid' => $uuid, 'errors' => ['_auth' => 'ไม่มีสิทธิ์แก้ไขระเบียน ' . $code]];

                    continue;
                }
                $res = ResidentService::update($old, $rec, can('field_officer') ? ResidentService::STATUS_SYNCED : null);
                if ($res['ok']) {
                    if ($occ) {
                        \App\Libraries\Occupations::sync((int) $res['id'], $occ, $occMain);
                    }
                    $photoSaved = $photo ? $this->savePhoto((int) $res['id'], $photo) : false;
                    $ok[] = ['local_uuid' => $uuid, 'code' => $res['code'], 'score' => $res['score'], 'tier' => $res['tier'], 'photo' => $photoSaved, 'updated' => true];
                    Pdpa::audit('OFFLINE_SYNC_UPDATE', $res['code']);
                } else {
                    $failed[] = ['local_uuid' => $uuid, 'errors' => $res['errors']];
                }

                continue;
            }
            $res  = ResidentService::create($rec, ResidentService::STATUS_SYNCED, $uuid ?: null);
            if ($res['ok']) {
                if ($occ && empty($res['duplicate'])) {
                    \App\Libraries\Occupations::sync((int) $res['id'], $occ, $occMain);
                }
                $photoSaved = $photo && empty($res['duplicate']) ? $this->savePhoto((int) $res['id'], $photo) : false;
                $ok[] = ['local_uuid' => $uuid, 'code' => $res['code'], 'score' => $res['score'], 'tier' => $res['tier'], 'photo' => $photoSaved, 'possible_duplicates' => $res['possible_duplicates'] ?? []];
                if (empty($res['duplicate'])) {
                    Pdpa::audit('OFFLINE_SYNC', $res['code']);
                }
            } else {
                $failed[] = ['local_uuid' => $uuid, 'errors' => $res['errors']];
            }
        }

        return $this->response->setJSON([
            'synced'  => count($ok),
            'failed'  => $failed,
            'records' => $ok,
            'message' => sprintf('ซิงก์สำเร็จ %d รายการ%s', count($ok), $failed ? ' (ไม่สำเร็จ ' . count($failed) . ' รายการ)' : ''),
        ]);
    }

    /** รูปบ้านที่ถ่ายในโหมดออฟไลน์ (data URL, ย่อขนาดแล้วจากเครื่อง) → household_photos */
    private function savePhoto(int $residentId, string $dataUrl): bool
    {
        if (! preg_match('#^data:image/(jpeg|png|webp);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            return false;
        }
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 4 * 1024 * 1024 || ! ($info = @getimagesizefromstring($bin)) || ! in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return false;
        }
        $hh = db_connect()->table('sample_residents')->select('household_id, house_no')->where('id', $residentId)->get()->getRowArray();
        if (! $hh || ! $hh['household_id']) {
            return false;
        }
        $dir = FCPATH . 'uploads/houses';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(10)) . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']];
        file_put_contents($dir . '/' . $name, $bin);
        db_connect()->table('household_photos')->insert([
            'household_id' => $hh['household_id'], 'image_path' => 'uploads/houses/' . $name,
            'caption' => 'ถ่ายจากโหมดออฟไลน์', 'created_by' => session('user')['id'] ?? null,
        ]);

        return true;
    }
}
