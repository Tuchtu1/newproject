<?php

namespace App\Libraries;

/**
 * ปรับแก้ครั้งที่ 1: การเข้าร่วมโครงการรายบุคคล (อาชีพย้ายไป Occupations)
 * ตาราง resident_occupations / project_participants (database/10_revision1_occupations_projects.sql)
 */
class Participation
{
    /**
     * โครงการ → [ชื่อ, ไอคอน, ช่องข้อมูล]
     * land = ไร่ทั้งหมด / MOU / ที่ดินส่วนกลาง / ไม่ใช่ทั้งสอง + ผลผลิต/ปี + รายได้/ปี
     * crops = สิ่งที่เพาะปลูก · registry = แสดงสถานะทางทะเบียน · school = ชื่อโรงเรียน
     */
    public const PROJECTS = [
        'nawruam'    => ['นารวม', 'leaf', ['land']],
        'coffee'     => ['กาแฟ', 'leaf', ['land']],
        'veg'        => ['ปลูกผัก', 'leaf', ['land']],
        'passion'    => ['เสาวรส', 'leaf', ['land']],
        'waterdrink' => ['น้ำเพื่อบริโภค', 'droplet', ['registry']],
        'wateragri'  => ['น้ำเพื่อการเกษตร', 'droplet', ['crops', 'land']],
        'solar'      => ['ไฟฟ้าโซล่าเซลล์', 'bolt', []],
        'youth'      => ['ยุววิจัย', 'cap', ['school']],
    ];

    public const EDIT_ROLES = ['super_admin', 'registrar_analyst', 'field_officer'];

    public static function has(string $project, string $field): bool
    {
        return in_array($field, self::PROJECTS[$project][2] ?? [], true);
    }
}
