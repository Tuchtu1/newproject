<?php

namespace App\Database\Seeds;

use App\Libraries\Energy;
use CodeIgniter\Database\Seeder;

/**
 * ข้อมูลตัวอย่างด้านพลังงาน (ติดธง is_synthetic = 1 ทุกแถว)
 * - แหล่งไฟฟ้าของครัวเรือน: มาจากข้อมูลสมาชิกในทะเบียน (ค่าส่วนใหญ่ของบ้าน)
 * - สภาพระบบ ชั่วโมงไฟ แบตเตอรี่ ปีติดตั้ง ผู้สนับสนุน การใช้งาน: สุ่มแบบกำหนดค่าเริ่มได้ (สังเคราะห์)
 * - รายกลุ่มบ้าน: ไม่มีไฟฟ้า กฟภ. ทุกกลุ่มบ้าน (ข้อมูลจากพื้นที่) · ระยะถึงสายส่ง/ขนาดไมโครกริดเป็นค่าตัวอย่าง
 * ไม่ทับแถวที่ผู้ใช้บันทึกเอง (is_synthetic = 0)
 */
class EnergySeeder extends Seeder
{
    public function run()
    {
        mt_srand(2569);
        $db   = $this->db;
        $pick = static function (array $w) {
            $r = mt_rand(1, array_sum($w));
            foreach ($w as $k => $v) {
                if (($r -= $v) <= 0) {
                    return $k;
                }
            }

            return array_key_first($w);
        };
        $real = array_flip(array_column($db->query('SELECT household_id FROM household_energy WHERE is_synthetic = 0')->getResultArray(), 'household_id'));

        // ---- รายกลุ่มบ้าน
        $subs = $db->query("SELECT s.id, s.subvillage_name_th, SUM(r.electricity_source LIKE '%ไมโครกริด%') mg FROM subvillages s
            LEFT JOIN sample_residents r ON r.subvillage_id = s.id AND r.resident_status = 'active' GROUP BY s.id ORDER BY s.id")->getResultArray();
        $mgStatus = [];
        foreach ($subs as $i => $s) {
            $has = (int) $s['mg'] > 20;
            $mgStatus[(int) $s['id']] = $has ? $pick(['working' => 6, 'partial' => 3, 'broken' => 1]) : 'none';
            $exists = $db->table('subvillage_energy')->where('subvillage_id', $s['id'])->get()->getRowArray();
            if ($exists && ! (int) $exists['is_synthetic']) {
                $mgStatus[(int) $s['id']] = $exists['microgrid_status'] ?: $mgStatus[(int) $s['id']];
                continue;
            }
            $db->table('subvillage_energy')->replace([
                'subvillage_id'    => $s['id'],
                'grid_status'      => 'none',
                'grid_distance_km' => round(mt_rand(80, 420) / 10, 1),
                'microgrid_kw'     => $has ? [5, 10, 15, 20][mt_rand(0, 3)] : null,
                'microgrid_status' => $mgStatus[(int) $s['id']],
                'constraint_note'  => 'อยู่ในพื้นที่ป่าทุ่งใหญ่นเรศวร การปักเสา/พาดสายส่งต้องได้รับอนุญาต' . ($has ? '' : ' · ยังไม่มีไมโครกริดชุมชน'),
                'is_synthetic'     => 1,
            ]);
        }

        // ---- รายครัวเรือน
        $hh = $db->query("SELECT h.id, h.subvillage_id, r.electricity_source src, COUNT(*) n FROM households h
            JOIN sample_residents r ON r.household_id = h.id AND r.resident_status = 'active'
            GROUP BY h.id, r.electricity_source ORDER BY h.id, n DESC")->getResultArray();
        $seen = [];
        $rows = [];
        foreach ($hh as $h) {
            $id = (int) $h['id'];
            if (isset($seen[$id]) || isset($real[$id])) {
                continue;
            }
            $seen[$id] = true;
            $src = Energy::sourceKey($h['src']);
            $row = ['household_id' => $id, 'power_source' => $src, 'is_synthetic' => 1, 'panel_watt' => null, 'battery_status' => null,
                'installed_year' => null, 'funded_by' => null, 'uses' => null, 'backup' => null, 'note' => null];
            if ($src === 'none') {
                $row += ['system_status' => 'none', 'hours_per_day' => 0];
                $row['backup'] = $pick(['ตะเกียง/เทียน' => 5, 'ไฟฉายใช้ถ่าน' => 4, 'ไม่มี' => 1]);
            } else {
                if ($src === 'solar_home') {
                    $st = $pick(['working' => 58, 'partial' => 27, 'broken' => 15]);
                    $row['panel_watt'] = $pick([80 => 2, 120 => 4, 150 => 3, 200 => 2, 300 => 1]);
                    $row['battery_status'] = $pick(['working' => ['good' => 7, 'weak' => 3], 'partial' => ['weak' => 7, 'dead' => 2, 'good' => 1], 'broken' => ['dead' => 6, 'weak' => 2, 'none' => 2]][$st]);
                    $row['installed_year'] = $st === 'broken' ? mt_rand(2553, 2561) : mt_rand(2557, 2567);
                    $row['funded_by'] = $pick(['หน่วยงานภาครัฐ' => 12, 'มูลนิธิ/องค์กรเอกชน' => 4, 'ซื้อเอง' => 3, 'ไม่ทราบ' => 1]);
                    $hrs = ['working' => mt_rand(5, 8), 'partial' => mt_rand(1, 4), 'broken' => 0][$st];
                } else {
                    $mg  = $mgStatus[(int) $h['subvillage_id']] ?? 'working';
                    $st  = $mg === 'none' ? 'working' : ($mg === 'broken' ? $pick(['broken' => 6, 'partial' => 4]) : ($mg === 'partial' ? $pick(['partial' => 7, 'working' => 3]) : $pick(['working' => 9, 'partial' => 1])));
                    $hrs = ['working' => mt_rand(8, 12), 'partial' => mt_rand(2, 5), 'broken' => 0][$st];
                    $row['installed_year'] = mt_rand(2560, 2566);
                    $row['funded_by'] = $pick(['หน่วยงานภาครัฐ' => 8, 'มูลนิธิ/องค์กรเอกชน' => 2]);
                }
                $row['system_status'] = $st;
                $row['hours_per_day'] = $hrs;
                $u = [];
                if ($st !== 'broken') {
                    $u[] = 'light';
                    foreach (['phone' => 90, 'radio' => 35, 'fridge' => $src === 'microgrid' ? 12 : 3, 'pump' => 6, 'tools' => 10, 'medical' => 2] as $k => $p) {
                        if (mt_rand(1, 100) <= $p) {
                            $u[] = $k;
                        }
                    }
                }
                $row['uses'] = $u ? implode(',', $u) : null;
                $row['backup'] = $st === 'working' ? $pick(['ไฟฉายใช้ถ่าน' => 6, 'ตะเกียง/เทียน' => 3, 'ไม่มี' => 1]) : $pick(['ตะเกียง/เทียน' => 6, 'ไฟฉายใช้ถ่าน' => 4]);
            }
            $rows[] = $row;
        }
        $db->query('DELETE FROM household_energy WHERE is_synthetic = 1');
        foreach (array_chunk($rows, 200) as $chunk) {
            $db->table('household_energy')->insertBatch($chunk);
        }
        echo 'household_energy: ' . count($rows) . " rows (synthetic) · subvillage_energy: " . count($subs) . " rows\n";
    }
}
