<?php

use App\Libraries\ThaiName;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ThaiNameTest extends CIUnitTestCase
{
    /** ชื่อที่สะกดต่างกันแต่ออกเสียงเหมือนกัน → คีย์เดียวกัน */
    public static function soundAlike(): array
    {
        return [
            'tone mark'        => ['หน่อเส่ง', 'หน่อเสง'],
            'leading ห'        => ['หน่อเส่ง', 'น่อเส่ง'],
            'พ/ภ'              => ['พะตี', 'ภะตี'],
            'short/long vowel' => ['พะตี', 'พาตี'],
            'ร/ล'              => ['ลาดี', 'ราดี'],
            'karan'            => ['สมศักดิ์', 'สมศัก'],
            'silent ร in ศรี'  => ['ศรีสุดา', 'สีสุดา'],
            'karan ทร์'        => ['จันทร์', 'จัน'],
            'ใ/ไ'              => ['ใจดี', 'ไจดี'],
        ];
    }

    /** @dataProvider soundAlike */
    public function testSoundAlikeNamesShareKey(string $a, string $b): void
    {
        $this->assertSame(ThaiName::key($a), ThaiName::key($b));
        $this->assertSame('sound', ThaiName::compare($a, 'ใจดี', $b, 'ใจดี')['level']);
    }

    public function testDifferentShortNamesAreNotMatched(): void
    {
        $this->assertNull(ThaiName::compare('มานพ', 'ใจดี', 'มานะ', 'ใจดี'));
        $this->assertNull(ThaiName::compare('สมชาย', 'ใจดี', 'สมหญิง', 'ใจดี'));
        $this->assertNull(ThaiName::compare('วิชัย', 'ใจดี', 'วิไล', 'ใจดี'));
    }

    public function testExactAndCloseLevels(): void
    {
        $this->assertSame('exact', ThaiName::compare('สมชาย', 'ใจดี', 'สมชาย', 'ใจดี')['level']);
        $this->assertSame('exact', ThaiName::compare('สมชาย', '(ไม่มีนามสกุล)', 'สมชาย', 'ใจดี')['level']);
        $this->assertSame('close', ThaiName::compare('ประเสริฐ', 'มีสุข', 'ประเสิด', 'มีสุข')['level']);
    }

    public function testEmptyAndPlaceholderSurnameGiveEmptyKey(): void
    {
        $this->assertSame('', ThaiName::key(''));
        $this->assertSame('', ThaiName::key('(ไม่มีนามสกุล)'));
    }

    public function testDistanceCountsCharactersNotBytes(): void
    {
        $this->assertSame(1, ThaiName::distance('สมชาย', 'สมชาญ'));
        $this->assertSame(0, ThaiName::distance('กขค', 'กขค'));
    }
}
