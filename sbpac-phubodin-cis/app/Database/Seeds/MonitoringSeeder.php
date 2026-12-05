<?php

namespace App\Database\Seeds;

use App\Libraries\VulnerabilityScorer;
use CodeIgniter\Database\Seeder;

/**
 * ข้อมูลสังเคราะห์สำหรับสาธิตการติดตามผล:
 * รอบสำรวจ 3 รอบ (2567/1, 2568/1, 2569/1) + ประวัติคะแนนย้อนหลัง + ความยินยอม + งานภาคสนาม + กฎเตือนภัยตัวอย่าง
 * ผู้ที่ได้รับการช่วยเหลือแล้ว มีแนวโน้มคะแนนลดลง (ดีขึ้น) เพื่อให้เห็นผลลัพธ์บนแดชบอร์ด
 *   php spark db:seed MonitoringSeeder
 */
class MonitoringSeeder extends Seeder
{
    public function run()
    {
        mt_srand(2569);
        $db = $this->db;
        $db->query('DELETE FROM resident_score_history');
        $db->query('DELETE FROM resident_changes');
        $db->query('DELETE FROM field_assignments');
        $db->query('DELETE FROM survey_rounds');
        $db->query('DELETE FROM alert_rules');

        $rounds = [
            ['2567/1', 'สำรวจข้อมูลประชากรประจำปี 2567', '2024-01-15', '2024-06-30', 0],
            ['2568/1', 'สำรวจข้อมูลประชากรประจำปี 2568', '2025-01-15', '2025-06-30', 0],
            ['2569/1', 'สำรวจข้อมูลประชากรประจำปี 2569', '2026-01-15', null, 1],
        ];
        $rid = [];
        foreach ($rounds as [$code, $title, $s, $e, $cur]) {
            $db->table('survey_rounds')->insert(['code' => $code, 'title' => $title, 'start_date' => $s, 'end_date' => $e, 'is_current' => $cur]);
            $rid[$code] = (int) $db->insertID();
        }

        $done = array_flip(array_column($db->query("SELECT DISTINCT resident_id FROM assistance_actions WHERE status IN ('done','completed','เสร็จสิ้น','ช่วยเหลือแล้ว')")->getResultArray(), 'resident_id'));
        if (! $done) {
            // โครงสร้างสถานะในตาราง assistance_actions อาจต่างกัน — ใช้รายการล่าสุดแบบ "done" จากไลบรารี
            foreach (\App\Libraries\Assistance::caseStatus() as $id => $c) {
                if (($c['status'] ?? '') === 'done') {
                    $done[$id] = true;
                }
            }
        }

        $rows  = $db->table('sample_residents')->select('id, age, vuln_score, created_at')->where('resident_status', 'active')->get()->getResultArray();
        $hist  = [];
        $upd   = [];
        $clamp = static fn ($v) => max(0, min(100, (int) $v));
        $methods = ['ลงนามในแบบฟอร์มยินยอม', 'ยินยอมด้วยวาจาต่อหน้าพยาน (บันทึกในแบบฟอร์ม)', 'ลงลายมือชื่อ/พิมพ์ลายนิ้วมือ'];
        $date  = static fn (string $from, string $to) => date('Y-m-d H:i:s', mt_rand(strtotime($from), strtotime($to)));

        foreach ($rows as $r) {
            $id  = (int) $r['id'];
            $now = (int) $r['vuln_score'];
            $age = (int) $r['age'];
            if (isset($done[$id])) {
                $s68 = $clamp($now + mt_rand(10, 26));
                $s67 = $clamp($s68 + mt_rand(-4, 8));
            } else {
                $s68 = $clamp($now + mt_rand(-7, 9));
                $s67 = $clamp($s68 + mt_rand(-6, 8));
            }
            if ($age >= 2) {
                $hist[] = [$id, $rid['2567/1'], $s67, $date('2024-01-20', '2024-06-20')];
            }
            if ($age >= 1) {
                $hist[] = [$id, $rid['2568/1'], $s68, $date('2025-01-20', '2025-06-20')];
            }
            $stale = mt_rand(1, 100) <= 14;
            $last  = $stale ? $date('2025-02-01', '2025-06-20') : $date('2026-01-20', '2026-11-28');
            if (! $stale) {
                $hist[] = [$id, $rid['2569/1'], $now, $last];
            }

            $p = mt_rand(1, 100);
            $consent = $p <= 87 ? 'given' : ($p <= 97 ? 'pending' : 'refused');
            $upd[] = [
                'id' => $id, 'last_surveyed_at' => $last, 'consent_status' => $consent,
                'consent_date' => $consent === 'given' ? substr($last, 0, 10) : null,
                'consent_method' => $consent === 'given' ? ($age < 20 ? 'ผู้ปกครองลงนามแทน (ผู้เยาว์)' : $methods[mt_rand(0, 2)]) : null,
            ];
        }
        foreach (array_chunk($hist, 500) as $chunk) {
            $db->table('resident_score_history')->insertBatch(array_map(static fn ($h) => [
                'resident_id' => $h[0], 'round_id' => $h[1], 'score' => $h[2],
                'tier' => VulnerabilityScorer::tierKey(VulnerabilityScorer::tierFor($h[2])), 'source' => 'seed', 'recorded_at' => $h[3],
            ], $chunk));
        }
        foreach (array_chunk($upd, 400) as $chunk) {
            $db->table('sample_residents')->updateBatch($chunk, 'id');
        }

        // งานภาคสนาม: ครัวเรือนหมู่ 6 ที่ยังไม่ได้สำรวจในรอบนี้ → มอบให้ field6
        $field = $db->table('users')->select('id')->where('role', 'field_officer')->get()->getRowArray();
        $admin = $db->table('users')->select('id')->where('role', 'super_admin')->get()->getRowArray();
        if ($field) {
            $hh = $db->query("SELECT h.id FROM households h JOIN villages v ON v.id = h.village_id
                WHERE v.moo_no = 6 AND EXISTS (SELECT 1 FROM sample_residents r WHERE r.household_id = h.id AND r.resident_status = 'active' AND r.last_surveyed_at < '2026-01-15')
                ORDER BY h.id LIMIT 18")->getResultArray();
            foreach ($hh as $i => $h) {
                $db->table('field_assignments')->insert([
                    'household_id' => $h['id'], 'user_id' => $field['id'], 'round_id' => $rid['2569/1'],
                    'due_date' => date('Y-m-d', strtotime('2026-12-01 +' . ($i % 6 * 3) . ' days')), 'status' => 'assigned',
                    'assigned_by' => $admin['id'] ?? null, 'note' => $i % 5 === 0 ? 'ติดตามซ้ำ: ข้อมูลรายได้ไม่ครบ' : null,
                ]);
            }
        }

        $rules = [
            ['เด็กวัยเรียน (6–17 ปี) อยู่นอกระบบการศึกษา', [['age_min', 6], ['age_max', 17], ['out_of_school', 1]], 'high', 1],
            ['ผู้สูงอายุอยู่ลำพังในบ้านที่ไม่มีไฟฟ้า', [['age_min', 60], ['alone', 1], ['no_power', 1]], 'high', 1],
            ['ไร้สิทธิการรักษาและมีโรคประจำตัว', [['no_health', 1], ['chronic', 1]], 'medium', 0],
            ['ผู้ใหญ่รายได้ต่ำกว่าเกณฑ์ จปฐ. และใช้น้ำจากลำห้วย', [['age_min', 18], ['low_income', 1], ['no_water', 1]], 'low', 0],
        ];
        foreach ($rules as [$name, $cond, $sev, $notify]) {
            $db->table('alert_rules')->insert(['name' => $name, 'conditions' => json_encode($cond), 'severity' => $sev, 'notify' => $notify, 'created_by' => $admin['id'] ?? null]);
        }
    }
}
