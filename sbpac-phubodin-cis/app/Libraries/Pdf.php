<?php

namespace App\Libraries;

use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

/**
 * สร้าง PDF ฝั่งเซิร์ฟเวอร์ด้วย mPDF + ฟอนต์ TH Sarabun (Sarabun, OFL — app/ThirdParty/fonts)
 * ใช้กับรายงานที่ต้องแนบอีเมลหรือดาวน์โหลดเป็นไฟล์ โดยไม่ต้องพึ่งการพิมพ์จากเบราว์เซอร์
 *
 * หมายเหตุ mPDF: รองรับ CSS เพียงบางส่วน (ไม่มี flex/grid) — แม่แบบ PDF จึงใช้ตารางและ CSS แบบเรียบ
 */
class Pdf
{
    /**
     * @param string $html  เนื้อหา HTML (ไม่ต้องมี <html>/<body>)
     * @return string       ไบต์ของไฟล์ PDF
     */
    public static function render(string $html, string $title, string $footer = ''): string
    {
        $tmp = WRITEPATH . 'cache/mpdf';
        if (! is_dir($tmp)) {
            mkdir($tmp, 0775, true);
        }
        $fontDirs  = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData  = (new FontVariables())->getDefaults()['fontdata'];
        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 15,
            'margin_right'  => 15,
            'margin_top'    => 14,
            'margin_bottom' => 16,
            'margin_footer' => 7,
            'tempDir'       => $tmp,
            'fontDir'       => array_merge($fontDirs, [APPPATH . 'ThirdParty/fonts']),
            'fontdata'      => $fontData + [
                'sarabun' => ['R' => 'Sarabun-Regular.ttf', 'B' => 'Sarabun-Bold.ttf', 'I' => 'Sarabun-Italic.ttf', 'BI' => 'Sarabun-BoldItalic.ttf'],
            ],
            'default_font'      => 'sarabun',
            'default_font_size' => 13,
            'useDictionaryLBR'  => true, // ตัดคำภาษาไทยด้วยพจนานุกรม
        ]);
        $mpdf->SetTitle($title);
        $mpdf->SetAuthor(Branding::get('site_short') ?: 'SBPAC CIS');
        $mpdf->SetCreator('SBPAC × Phu Bodin CIS');
        $mpdf->SetHTMLFooter('<table width="100%" style="font-size:10pt;color:#64748b;border:0"><tr><td style="border:0">' . esc($footer ?: $title) . '</td><td style="border:0;text-align:right">หน้า {PAGENO}/{nbpg}</td></tr></table>');
        if ($logo = self::logoPath()) {
            $mpdf->imageVars['logo'] = file_get_contents($logo); // ใช้ใน HTML เป็น <img src="var:logo">
        }
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    /** ไฟล์ตราสัญลักษณ์ที่อัปโหลด (PNG/JPG) · ไม่มี = '' (ตรา SVG เริ่มต้นใช้ gradient ที่ mPDF วาดไม่ได้ จึงไม่ใส่) */
    public static function logoPath(): string
    {
        $p = Branding::get('logo_path');

        return $p !== '' && is_file(FCPATH . $p) && preg_match('/\.(png|jpe?g|gif)$/i', $p) ? FCPATH . $p : '';
    }
}
