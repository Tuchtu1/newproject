<?php

namespace App\Database\Seeds;

use App\Libraries\Pdpa;
use CodeIgniter\Database\Seeder;

/**
 * php spark db:seed SbpacSeeder
 *  - สร้างผู้ใช้งานตัวอย่าง 4 บทบาท (รหัสผ่าน: Sbpac@2569)
 *  - เข้ารหัสเลขประจำตัว 13 หลัก (ข้อมูลจำลองสำหรับสาธิต) ด้วย AES-256 ลงคอลัมน์ encrypted_cid
 */
class SbpacSeeder extends Seeder
{
    public function run()
    {
        $hash  = password_hash('Sbpac@2569', PASSWORD_DEFAULT);
        $users = [
            ['admin', 'ผู้ดูแลระบบกลาง ศอ.บต.', 'super_admin', 'SBPAC', null],
            ['analyst', 'นักวิเคราะห์ทะเบียนราษฎร อ.สังขละบุรี', 'registrar_analyst', 'DOPA', null],
            ['field6', 'บัณฑิตอาสาภาคสนาม หมู่ที่ 6', 'field_officer', 'PHUBODIN', 6],
            ['executive', 'ผู้บริหารระดับสูง / หน่วยงานภาคี', 'executive_viewer', 'SBPAC', null],
        ];
        foreach ($users as [$u, $name, $role, $agency, $moo]) {
            $row = ['username' => $u, 'password_hash' => $hash, 'full_name' => $name, 'role' => $role, 'agency_code' => $agency, 'assigned_moo' => $moo, 'is_active' => 1];
            if ($this->db->table('users')->where('username', $u)->countAllResults()) {
                $this->db->table('users')->where('username', $u)->update($row);
            } else {
                $this->db->table('users')->insert($row);
            }
        }

        mt_srand(2569);
        foreach ($this->db->table('sample_residents')->select('id, masked_cid')->get()->getResultArray() as $r) {
            $full = preg_replace_callback('/X+/', static fn ($m) => str_pad((string) mt_rand(0, 10 ** strlen($m[0]) - 1), strlen($m[0]), '0', STR_PAD_LEFT), $r['masked_cid']);
            $this->db->table('sample_residents')->where('id', $r['id'])->update(['encrypted_cid' => Pdpa::encryptCid($full)]);
        }
        echo "Seeded users + encrypted CIDs\n";
    }
}
