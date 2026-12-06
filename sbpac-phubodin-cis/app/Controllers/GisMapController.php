<?php

namespace App\Controllers;

use App\Libraries\Analytics;
use App\Libraries\Geo;
use App\Libraries\Pdpa;

class GisMapController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        return view('gis/index', ['s' => Analytics::forCurrentUser()->summary(), 'nav' => 'gis', 'title' => 'แผนที่ GIS หลายชั้นข้อมูล',
            'boundaryCount' => $db->table('subvillages')->where('boundary_geojson IS NOT NULL')->countAllResults(), 'subCount' => $db->table('subvillages')->countAllResults()]);
    }

    // ================================================================ ขอบเขตแปลงกลุ่มบ้าน

    /** หน้าจัดการขอบเขต: วาดบนแผนที่ / นำเข้า GeoJSON / ประมาณจากหมุดครัวเรือน */
    public function boundaries()
    {
        return view('gis/boundaries', ['subs' => self::subvillageRows(), 'nav' => 'gis', 'title' => 'ขอบเขตแปลงกลุ่มบ้าน']);
    }

    /** กลุ่มบ้านทั้งหมด + ขอบเขต (geometry ถอดเป็น array แล้ว) + จำนวนหมุดครัวเรือนในขอบเขต */
    public static function subvillageRows(): array
    {
        $db   = db_connect();
        $rows = $db->table('subvillages s')->select('s.id, s.subvillage_name_th, s.subvillage_name_en, s.base_lat, s.base_lng, s.boundary_geojson, s.boundary_source, s.boundary_area_rai, s.boundary_updated_at, v.moo_no, u.full_name AS updated_by_name')
            ->join('villages v', 'v.id = s.village_id')->join('users u', 'u.id = s.boundary_updated_by', 'left')->orderBy('v.moo_no')->orderBy('s.id')->get()->getResultArray();
        $hh = [];
        foreach ($db->table('households')->select('subvillage_id, latitude, longitude')->get()->getResultArray() as $h) {
            $hh[(int) $h['subvillage_id']][] = [(float) $h['longitude'], (float) $h['latitude']];
        }
        foreach ($rows as &$r) {
            $r['geom']     = $r['boundary_geojson'] ? json_decode($r['boundary_geojson'], true) : null;
            $pts           = $hh[(int) $r['id']] ?? [];
            $r['hh_total'] = count($pts);
            $r['hh_in']    = $r['geom'] ? count(array_filter($pts, static fn ($p) => Geo::contains($r['geom'], $p[0], $p[1]))) : null;
            unset($r['boundary_geojson']);
        }

        return $rows;
    }

    /** บันทึกขอบเขตหนึ่งกลุ่มบ้าน (จากการวาด หรือไฟล์ GeoJSON ที่มีรูปเดียว) */
    public function saveBoundary(int $id)
    {
        $in  = str_contains($this->request->getHeaderLine('Content-Type'), 'json') ? (array) $this->request->getJSON(true) : $this->request->getPost();
        $src = in_array($in['source'] ?? '', ['drawn', 'import'], true) ? $in['source'] : 'drawn';
        [$geom, $err] = Geo::clean($in['geometry'] ?? null);
        if ($err) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $err]);
        }
        if (! db_connect()->table('subvillages')->where('id', $id)->countAllResults()) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'ไม่พบกลุ่มบ้าน']);
        }
        $this->store($id, $geom, $src);

        return $this->response->setJSON(['ok' => true, 'row' => current(array_filter(self::subvillageRows(), static fn ($r) => (int) $r['id'] === $id))]);
    }

    public function deleteBoundary(int $id)
    {
        db_connect()->table('subvillages')->where('id', $id)->update(['boundary_geojson' => null, 'boundary_source' => null, 'boundary_area_rai' => null, 'boundary_updated_by' => session('user')['id'] ?? null, 'boundary_updated_at' => date('Y-m-d H:i:s')]);
        Pdpa::audit('DELETE_BOUNDARY', 'SV-' . $id);

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * นำเข้าไฟล์ GeoJSON หลายรูปพร้อมกัน (FeatureCollection)
     * จับคู่กับกลุ่มบ้านตามลำดับ: properties.subvillage_id/id → ชื่อกลุ่มบ้าน (ไทย/อังกฤษ) → รูปที่ครอบจุดกลางกลุ่มบ้าน
     */
    public function importBoundaries()
    {
        $file = $this->request->getFile('file');
        if (! $file || ! $file->isValid() || $file->getSize() > 5 * 1024 * 1024) {
            return redirect()->back()->with('error', 'กรุณาเลือกไฟล์ GeoJSON ขนาดไม่เกิน 5 MB');
        }
        $data = json_decode((string) file_get_contents($file->getTempName()), true);
        $feats = match ($data['type'] ?? '') {
            'FeatureCollection' => $data['features'] ?? [],
            'Feature'           => [$data],
            default             => [],
        };
        if (! $feats) {
            return redirect()->back()->with('error', 'ไฟล์ไม่ใช่ GeoJSON แบบ Feature/FeatureCollection (ถ้าเป็น Shapefile/KML ให้แปลงด้วย QGIS หรือ mapshaper.org แล้วเลือกพิกัด WGS84)');
        }
        $subs   = self::subvillageRows();
        $norm   = static fn ($s) => preg_replace('/[\s\.\-–]/u', '', mb_strtolower((string) $s));
        $done   = [];
        $failed = [];
        foreach ($feats as $i => $f) {
            $p    = $f['properties'] ?? [];
            $name = $p['subvillage_name_th'] ?? $p['name_th'] ?? $p['name'] ?? $p['NAME'] ?? ('รูปที่ ' . ($i + 1));
            [$geom, $err] = Geo::clean($f['geometry'] ?? null);
            if ($err) {
                $failed[] = $name . ': ' . $err;
                continue;
            }
            $match = null;
            foreach ($subs as $s) {
                $pid = $p['subvillage_id'] ?? $p['id'] ?? null;
                if (($pid !== null && (int) $pid === (int) $s['id'])
                    || in_array($norm($name), [$norm($s['subvillage_name_th']), $norm($s['subvillage_name_en'])], true)) {
                    $match = $s;
                    break;
                }
            }
            if (! $match) {
                $hits  = array_values(array_filter($subs, static fn ($s) => Geo::contains($geom, (float) $s['base_lng'], (float) $s['base_lat'])));
                $match = count($hits) === 1 ? $hits[0] : null;
            }
            if (! $match) {
                $failed[] = $name . ': จับคู่กลุ่มบ้านไม่ได้ (ใส่ properties.subvillage_id หรือชื่อกลุ่มบ้านให้ตรง)';
                continue;
            }
            $this->store((int) $match['id'], $geom, 'import');
            $done[] = $match['subvillage_name_th'];
        }
        Pdpa::audit('IMPORT_BOUNDARY', 'n=' . count($done));
        $msg = $done ? 'นำเข้าขอบเขต ' . count($done) . ' กลุ่มบ้าน: ' . implode(', ', array_unique($done)) : 'ไม่ได้นำเข้าขอบเขตใด';

        return redirect()->to(site_url('gis-map/boundaries'))->with($done ? 'success' : 'error', $msg)->with('import_failed', $failed);
    }

    /** ประมาณขอบเขตจากหมุดครัวเรือน (เปลือกนูน + ระยะเผื่อ) — เฉพาะกลุ่มบ้านที่ยังไม่มีขอบเขต หรือทั้งหมดถ้า overwrite=1 */
    public function autoBoundaries()
    {
        $buffer    = max(50, min(500, (int) ($this->request->getPost('buffer') ?: 150)));
        $overwrite = $this->request->getPost('overwrite') === '1';
        $n         = 0;
        foreach (self::subvillageRows() as $s) {
            if ($s['geom'] && ! ($overwrite && $s['boundary_source'] === 'auto')) {
                continue; // ไม่ทับขอบเขตที่วาด/นำเข้าเอง
            }
            $pts = array_map(static fn ($h) => [(float) $h['longitude'], (float) $h['latitude']],
                db_connect()->table('households')->select('latitude, longitude')->where('subvillage_id', $s['id'])->get()->getResultArray());
            $pts = $pts ?: [[(float) $s['base_lng'], (float) $s['base_lat']]];
            if ($geom = Geo::hullPolygon($pts, $buffer)) {
                $this->store((int) $s['id'], $geom, 'auto');
                $n++;
            }
        }

        return redirect()->to(site_url('gis-map/boundaries'))->with('success', $n ? "สร้างขอบเขตโดยประมาณ {$n} กลุ่มบ้าน (ระยะเผื่อ {$buffer} ม.) — ควรตรวจและปรับแนวให้ตรงพื้นที่จริง" : 'ทุกกลุ่มบ้านมีขอบเขตแล้ว');
    }

    /** ดาวน์โหลดขอบเขตทั้งหมดเป็น GeoJSON (เปิดใน QGIS / Google Earth ได้) */
    public function exportBoundaries()
    {
        $features = [];
        foreach (self::subvillageRows() as $s) {
            if ($s['geom']) {
                $features[] = ['type' => 'Feature', 'geometry' => $s['geom'], 'properties' => [
                    'subvillage_id' => (int) $s['id'], 'subvillage_name_th' => $s['subvillage_name_th'], 'subvillage_name_en' => $s['subvillage_name_en'],
                    'moo_no' => (int) $s['moo_no'], 'source' => $s['boundary_source'], 'area_rai' => (float) $s['boundary_area_rai'], 'updated_at' => $s['boundary_updated_at'],
                ]];
            }
        }

        return $this->response->setHeader('Content-Type', 'application/geo+json; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="sbpac_subvillage_boundaries_' . date('Ymd') . '.geojson"')
            ->setBody(json_encode(['type' => 'FeatureCollection', 'features' => $features], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function store(int $id, array $geom, string $source): void
    {
        db_connect()->table('subvillages')->where('id', $id)->update([
            'boundary_geojson'    => json_encode($geom),
            'boundary_source'     => $source,
            'boundary_area_rai'   => Geo::areaRai($geom),
            'boundary_updated_by' => session('user')['id'] ?? null,
            'boundary_updated_at' => date('Y-m-d H:i:s'),
        ]);
        Pdpa::audit('SAVE_BOUNDARY_' . strtoupper($source), 'SV-' . $id);
    }
}
