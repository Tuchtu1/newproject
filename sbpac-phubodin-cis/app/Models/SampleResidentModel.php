<?php

namespace App\Models;

use App\Libraries\ThaiName;
use App\Libraries\VulnerabilityScorer;
use CodeIgniter\Model;

class SampleResidentModel extends Model
{
    protected $table         = 'sample_residents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'sample_code', 'village_id', 'subvillage_id', 'house_no', 'masked_cid', 'encrypted_cid', 'prefix', 'first_name', 'last_name',
        'gender', 'age', 'birth_year_be', 'nationality', 'legal_card_type', 'ethnicity', 'education_level', 'thai_literacy', 'occupation',
        'monthly_income_thb', 'jpt_income_pass', 'household_size', 'health_right', 'chronic_disease', 'vulnerability_group', 'vuln_score',
        'alert_tier', 'electricity_source', 'water_source', 'road_access', 'telecom_signal', 'foundation_project', 'primary_urgent_need',
        'lead_agency', 'workflow_status', 'latitude', 'longitude', 'offline_uuid', 'created_by',
        'household_id', 'relation_to_head', 'is_sample', 'resident_status', 'registry_status', 'registry_checked_at',
        'school_status', 'school_id', 'grade_level', 'travel_mode', 'travel_minutes', 'dropout_reason', 'edu_support',
        'consent_status', 'consent_date', 'consent_method', 'consent_by', 'last_surveyed_at',
        'first_key', 'last_key',
    ];
    protected $beforeInsert = ['applyScore', 'applyNameKeys'];
    protected $beforeUpdate = ['applyScore', 'applyNameKeys'];

    /** คีย์เสียงของชื่อ (ใช้ตรวจข้อมูลซ้ำที่สะกดต่างกัน) — อัปเดตเมื่อชื่อเปลี่ยน */
    protected function applyNameKeys(array $data): array
    {
        static $hasCols = null;
        $hasCols ??= $this->db->fieldExists('first_key', $this->table);
        if ($hasCols) {
            if (array_key_exists('first_name', $data['data'])) {
                $data['data']['first_key'] = ThaiName::key($data['data']['first_name']);
            }
            if (array_key_exists('last_name', $data['data'])) {
                $data['data']['last_key'] = ThaiName::key($data['data']['last_name']);
            }
        }

        return $data;
    }

    /** คำนวณ vuln_score / alert_tier / jpt_income_pass อัตโนมัติทุกครั้งที่เพิ่มหรือแก้ไข */
    protected function applyScore(array $data): array
    {
        if (! isset($data['data']['age']) && ! isset($data['data']['health_right'])) {
            return $data; // อัปเดตเฉพาะสถานะ ไม่ต้องคำนวณใหม่
        }
        $row = $data['data'];
        if (isset($data['id'])) {
            $id  = is_array($data['id']) ? $data['id'][0] : $data['id'];
            $row = array_merge($this->db->table($this->table)->where('id', $id)->get()->getRowArray() ?? [], $row);
        }
        $e = VulnerabilityScorer::evaluate($row);
        $data['data']['vuln_score']      = $e['score'];
        $data['data']['alert_tier']      = $e['tier'];
        $data['data']['jpt_income_pass'] = $e['jpt_income_pass'];

        return $data;
    }

    public function nextSampleCode(): string
    {
        $last = $this->db->query("SELECT MAX(CAST(SUBSTRING(sample_code, 4) AS UNSIGNED)) AS m FROM sample_residents WHERE sample_code LIKE 'SP-%'")->getRow();

        return sprintf('SP-%03d', ((int) ($last->m ?? 0)) + 1);
    }
}
