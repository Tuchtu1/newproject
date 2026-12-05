<?php

namespace App\Libraries;

/**
 * รูปแบบหน้าตาระดับองค์กร (ผู้ดูแลระบบเลือก) — ใช้กับผู้ใช้ทุกคน
 *  - preset : ชุดดีไซน์ (โครงหน้า สี มุม ความหนาแน่น)
 *  - motion : ระดับอนิเมชัน off | subtle | lively
 *  - accent : สีหลักขององค์กร ('' = ตามชุดดีไซน์)
 *  - lock   : '1' = ผู้ใช้ปรับสี/ธีมเองไม่ได้ (ยังสลับสว่าง/มืดได้)
 * ผู้ใช้แต่ละคนปรับทับได้ในแผง "ปรับแต่งหน้าตา" (เก็บในเบราว์เซอร์) เว้นแต่ถูกล็อก
 */
class UiTheme
{
    public const PRESETS = [
        'civic' => [
            'name' => 'ราชการเรียบ', 'desc' => 'เรียบ เป็นทางการ แถบเมนูสีหลัก การ์ดขอบบาง — ค่ามาตรฐาน',
            'accent' => 'navy', 'tone' => 'warm', 'side' => 'brand', 'bar' => 'brand', 'radius' => 'normal', 'size' => 'md',
            'mock' => ['side' => '#1f3c88', 'bar' => '#1f3c88', 'bg' => '#f3f3ef', 'card' => '#ffffff', 'line' => '#e2e1da', 'r' => 4, 'accent' => '#1f3c88'],
        ],
        'soft' => [
            'name' => 'นุ่มนวลทันสมัย', 'desc' => 'เมนูลอยมุมโค้ง การ์ดไร้ขอบเงานุ่ม พื้นหลังอมสีหลัก ดูโปร่งสบายตา',
            'accent' => 'ocean', 'tone' => 'cool', 'side' => 'brand', 'bar' => 'plain', 'radius' => 'round', 'size' => 'md',
            'mock' => ['side' => '#0b5cad', 'bar' => 'transparent', 'bg' => '#eef3f9', 'card' => '#ffffff', 'line' => 'transparent', 'r' => 9, 'accent' => '#0b5cad', 'float' => true],
        ],
        'executive' => [
            'name' => 'ทางการผู้บริหาร', 'desc' => 'มุมเหลี่ยม เส้นทองคาดหัวการ์ดและหัวข้อ แถบบนมีเส้นทอง เหมาะนำเสนอ',
            'accent' => 'navy', 'tone' => 'cool', 'side' => 'brand', 'bar' => 'brand', 'radius' => 'sharp', 'size' => 'md',
            'mock' => ['side' => '#16295e', 'bar' => '#16295e', 'bg' => '#eef0f4', 'card' => '#ffffff', 'line' => '#d6dae3', 'r' => 1, 'accent' => '#c9a13b', 'gold' => true],
        ],
        'forest' => [
            'name' => 'ภูบดินทร์ ธรรมชาติ', 'desc' => 'โทนเขียวป่า ลายทิวเขาบนแถบเมนู มุมโค้งมน สื่อ “คนอยู่กับป่า”',
            'accent' => 'forest', 'tone' => 'warm', 'side' => 'brand', 'bar' => 'brand', 'radius' => 'round', 'size' => 'md',
            'mock' => ['side' => '#1f6a3b', 'bar' => '#1f6a3b', 'bg' => '#f2f1ea', 'card' => '#ffffff', 'line' => '#e2e1da', 'r' => 8, 'accent' => '#1f6a3b', 'hills' => true],
        ],
        'compact' => [
            'name' => 'กระชับ สำหรับนักวิเคราะห์', 'desc' => 'ระยะห่างน้อย ตัวอักษรเล็กลงเล็กน้อย เห็นข้อมูลได้มากในจอเดียว',
            'accent' => 'graphite', 'tone' => 'white', 'side' => 'light', 'bar' => 'plain', 'radius' => 'sharp', 'size' => 'md',
            'mock' => ['side' => '#ffffff', 'bar' => '#ffffff', 'bg' => '#ffffff', 'card' => '#ffffff', 'line' => '#e5e5e5', 'r' => 2, 'accent' => '#343a44', 'dense' => true],
        ],
        'contrast' => [
            'name' => 'อ่านง่าย คอนทราสต์สูง', 'desc' => 'ตัวอักษรใหญ่ เข้มชัด เส้นขอบหนา เหมาะผู้สูงอายุ/จอกลางแจ้ง',
            'accent' => 'navy', 'tone' => 'white', 'side' => 'brand', 'bar' => 'brand', 'radius' => 'normal', 'size' => 'lg',
            'mock' => ['side' => '#10224f', 'bar' => '#10224f', 'bg' => '#ffffff', 'card' => '#ffffff', 'line' => '#555555', 'r' => 4, 'accent' => '#10224f', 'bold' => true],
        ],
    ];

    public const MOTIONS = [
        'off'    => ['ปิดอนิเมชัน', 'นิ่งทั้งหมด เหมาะเครื่องรุ่นเก่า/ผู้ที่ไวต่อการเคลื่อนไหว'],
        'subtle' => ['พอดี', 'ค่อย ๆ ปรากฏ เลื่อนขึ้นเบา ๆ ตัวเลขนับขึ้น'],
        'lively' => ['เต็มที่', 'การ์ดเด้ง ยกตัวเมื่อชี้ ปุ่มมีระลอกคลื่น เปลี่ยนหน้าแบบเฟด กราฟทยอยวาดทีละแท่ง แถบความคืบหน้าการเลื่อน และอื่น ๆ'],
    ];

    public const ACCENTS = ['navy', 'ocean', 'teal', 'forest', 'plum', 'maroon', 'ochre', 'graphite'];

    /** ค่าที่ส่งให้เบราว์เซอร์ (ค่าตั้งต้นของทุกคน) */
    public static function org(): array
    {
        $preset = Branding::get('ui_preset');
        $p      = self::PRESETS[$preset] ?? self::PRESETS['civic'];
        $accent = Branding::get('ui_accent');
        $motion = Branding::get('ui_motion');

        return [
            'preset' => isset(self::PRESETS[$preset]) ? $preset : 'civic',
            'motion' => isset(self::MOTIONS[$motion]) ? $motion : 'lively',
            'lock'   => Branding::get('ui_lock') === '1',
            'bar'    => $p['bar'],
            'defaults' => [
                'mode' => 'auto', 'accent' => in_array($accent, self::ACCENTS, true) ? $accent : $p['accent'], 'custom' => '#1f3c88',
                'tone' => $p['tone'], 'side' => $p['side'], 'radius' => $p['radius'], 'size' => $p['size'], 'motion' => '',
            ],
        ];
    }
}
