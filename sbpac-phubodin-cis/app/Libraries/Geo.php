<?php

namespace App\Libraries;

/**
 * เรขาคณิตสำหรับขอบเขตแปลงกลุ่มบ้าน (GeoJSON, พิกัด [lng, lat] แบบ WGS84)
 * พื้นที่ไม่กี่ตารางกิโลเมตร จึงใช้การฉายแบบ equirectangular รอบจุดกลาง — คลาดเคลื่อนไม่ถึง 0.1%
 */
class Geo
{
    private const R = 6371008.8; // รัศมีโลกเฉลี่ย (ม.)

    /** กรอบพื้นที่โครงการ (ใช้ตรวจว่าพิกัดไม่ได้สลับ lat/lng หรืออยู่ผิดประเทศ) — ตรงกับการตรวจ gps_far ใน DataQuality */
    public const BBOX = ['lat' => [14.9, 15.9], 'lng' => [98.1, 99.0]];

    /**
     * ทำความสะอาดและตรวจ geometry จาก GeoJSON (Geometry / Feature / FeatureCollection ที่มี 1 รูป)
     *
     * @return array{0:?array, 1:?string} [geometry ที่สะอาดแล้ว, ข้อความผิดพลาด]
     */
    public static function clean(mixed $g): array
    {
        if (is_string($g)) {
            $g = json_decode($g, true);
        }
        if (! is_array($g)) {
            return [null, 'ไม่ใช่ GeoJSON ที่อ่านได้'];
        }
        if (($g['type'] ?? '') === 'FeatureCollection') {
            $polys = array_values(array_filter($g['features'] ?? [], static fn ($f) => in_array($f['geometry']['type'] ?? '', ['Polygon', 'MultiPolygon'], true)));
            if (count($polys) !== 1) {
                return [null, 'ไฟล์ต้องมีรูปปิด (Polygon) 1 รูปต่อกลุ่มบ้าน — พบ ' . count($polys) . ' รูป'];
            }
            $g = $polys[0];
        }
        if (($g['type'] ?? '') === 'Feature') {
            $g = $g['geometry'] ?? null;
        }
        $type = $g['type'] ?? '';
        if (! in_array($type, ['Polygon', 'MultiPolygon'], true)) {
            return [null, 'รองรับเฉพาะรูปปิด (Polygon/MultiPolygon) — พบ ' . ($type ?: 'ไม่ระบุชนิด')];
        }
        $polys = $type === 'Polygon' ? [$g['coordinates'] ?? []] : ($g['coordinates'] ?? []);
        $out   = [];
        foreach ($polys as $poly) {
            $rings = [];
            foreach ((array) $poly as $ring) {
                $pts = [];
                foreach ((array) $ring as $p) {
                    if (! is_array($p) || count($p) < 2 || ! is_numeric($p[0]) || ! is_numeric($p[1])) {
                        return [null, 'พิกัดไม่ถูกต้อง'];
                    }
                    $pt = [round((float) $p[0], 6), round((float) $p[1], 6)];
                    if ($pts && end($pts) === $pt) {
                        continue; // จุดซ้ำติดกัน
                    }
                    $pts[] = $pt;
                }
                if ($pts && $pts[0] !== end($pts)) {
                    $pts[] = $pts[0]; // ปิดวง
                }
                if (count($pts) < 4) {
                    return [null, 'รูปปิดต้องมีอย่างน้อย 3 จุด'];
                }
                $rings[] = $pts;
            }
            if ($rings) {
                $out[] = $rings;
            }
        }
        if (! $out) {
            return [null, 'ไม่มีพิกัด'];
        }
        foreach ($out as $poly) {
            foreach ($poly[0] as [$lng, $lat]) {
                if ($lat < self::BBOX['lat'][0] || $lat > self::BBOX['lat'][1] || $lng < self::BBOX['lng'][0] || $lng > self::BBOX['lng'][1]) {
                    $hint = ($lng >= self::BBOX['lat'][0] && $lng <= self::BBOX['lat'][1]) ? ' (พิกัดอาจสลับ lat/lng — GeoJSON ต้องเป็น [ลองจิจูด, ละติจูด])' : '';

                    return [null, sprintf('มีจุด %.5f, %.5f อยู่นอกพื้นที่โครงการ%s — ไฟล์ต้องใช้พิกัด WGS84 (EPSG:4326)', $lat, $lng, $hint)];
                }
            }
        }

        return [count($out) === 1 ? ['type' => 'Polygon', 'coordinates' => $out[0]] : ['type' => 'MultiPolygon', 'coordinates' => $out], null];
    }

    /** พื้นที่ (ตร.ม.) — วงนอกลบรู */
    public static function areaM2(array $geom): float
    {
        $polys = $geom['type'] === 'Polygon' ? [$geom['coordinates']] : $geom['coordinates'];
        $sum   = 0.0;
        foreach ($polys as $poly) {
            foreach ($poly as $i => $ring) {
                $sum += ($i === 0 ? 1 : -1) * abs(self::ringArea($ring));
            }
        }

        return $sum;
    }

    public static function areaRai(array $geom): float
    {
        return round(self::areaM2($geom) / 1600, 1); // 1 ไร่ = 1,600 ตร.ม.
    }

    private static function ringArea(array $ring): float
    {
        $lat0 = deg2rad(array_sum(array_column($ring, 1)) / count($ring));
        $a    = 0.0;
        for ($i = 0, $n = count($ring) - 1; $i < $n; $i++) {
            [$x1, $y1] = self::xy($ring[$i], $lat0);
            [$x2, $y2] = self::xy($ring[$i + 1], $lat0);
            $a += $x1 * $y2 - $x2 * $y1;
        }

        return $a / 2;
    }

    private static function xy(array $p, float $lat0): array
    {
        return [deg2rad($p[0]) * self::R * cos($lat0), deg2rad($p[1]) * self::R];
    }

    /** จุด [lng, lat] อยู่ในรูปหรือไม่ (ray casting, รองรับรู) */
    public static function contains(array $geom, float $lng, float $lat): bool
    {
        $polys = $geom['type'] === 'Polygon' ? [$geom['coordinates']] : $geom['coordinates'];
        foreach ($polys as $poly) {
            if (! self::inRing($poly[0], $lng, $lat)) {
                continue;
            }
            $inHole = false;
            foreach (array_slice($poly, 1) as $hole) {
                $inHole = $inHole || self::inRing($hole, $lng, $lat);
            }
            if (! $inHole) {
                return true;
            }
        }

        return false;
    }

    private static function inRing(array $ring, float $x, float $y): bool
    {
        $in = false;
        for ($i = 0, $j = count($ring) - 1; $i < count($ring); $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $in = ! $in;
            }
        }

        return $in;
    }

    /**
     * ขอบเขตโดยประมาณ: เปลือกนูน (convex hull) ของหมุดครัวเรือน ขยายออก $bufferM เมตร
     *
     * @param list<array{0:float,1:float}> $pts [lng, lat]
     */
    public static function hullPolygon(array $pts, float $bufferM = 150): ?array
    {
        if (! $pts) {
            return null;
        }
        $lat0 = deg2rad(array_sum(array_column($pts, 1)) / count($pts));
        $dLat = rad2deg($bufferM / self::R);
        $dLng = $dLat / cos($lat0);
        $cloud = [];
        foreach ($pts as [$lng, $lat]) {
            for ($k = 0; $k < 16; $k++) {
                $t       = 2 * M_PI * $k / 16;
                $cloud[] = [$lng + $dLng * cos($t), $lat + $dLat * sin($t)];
            }
        }
        $hull   = self::convexHull($cloud);
        $hull[] = $hull[0];

        return ['type' => 'Polygon', 'coordinates' => [array_map(static fn ($p) => [round($p[0], 6), round($p[1], 6)], $hull)]];
    }

    /** Andrew's monotone chain — คืนจุดทวนเข็มนาฬิกา (ไม่ปิดวง) */
    public static function convexHull(array $p): array
    {
        usort($p, static fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
        $cross = static fn ($o, $a, $b) => ($a[0] - $o[0]) * ($b[1] - $o[1]) - ($a[1] - $o[1]) * ($b[0] - $o[0]);
        $lower = $upper = [];
        foreach ($p as $pt) {
            while (count($lower) >= 2 && $cross($lower[count($lower) - 2], $lower[count($lower) - 1], $pt) <= 0) {
                array_pop($lower);
            }
            $lower[] = $pt;
        }
        foreach (array_reverse($p) as $pt) {
            while (count($upper) >= 2 && $cross($upper[count($upper) - 2], $upper[count($upper) - 1], $pt) <= 0) {
                array_pop($upper);
            }
            $upper[] = $pt;
        }
        array_pop($lower);
        array_pop($upper);

        return array_merge($lower, $upper);
    }

    /** จุดกลางของกรอบรูป [lat, lng] */
    public static function center(array $geom): array
    {
        $polys = $geom['type'] === 'Polygon' ? [$geom['coordinates']] : $geom['coordinates'];
        $pts   = array_merge(...array_map(static fn ($p) => $p[0], $polys));
        $lngs  = array_column($pts, 0);
        $lats  = array_column($pts, 1);

        return [(min($lats) + max($lats)) / 2, (min($lngs) + max($lngs)) / 2];
    }
}
