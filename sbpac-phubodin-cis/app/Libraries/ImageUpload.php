<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * อัปโหลดรูปภาพอย่างปลอดภัย: รับเฉพาะ JPG/PNG/WEBP ตรวจชนิดไฟล์จริง และตั้งชื่อใหม่แบบสุ่ม
 */
class ImageUpload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /**
     * @return string path relative to public/ (e.g. uploads/gallery/abc.jpg)
     *
     * @throws \RuntimeException
     */
    public static function store(?UploadedFile $file, string $folder, int $maxMb = 6): string
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            throw new \RuntimeException('ไม่พบไฟล์ หรือไฟล์อัปโหลดไม่สมบูรณ์');
        }
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            throw new \RuntimeException('ไฟล์ใหญ่เกิน ' . $maxMb . ' MB');
        }
        $mime = $file->getMimeType();
        if (! isset(self::TYPES[$mime]) || @getimagesize($file->getTempName()) === false) {
            throw new \RuntimeException('รองรับเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WEBP');
        }
        $dir = FCPATH . 'uploads/' . $folder;
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(10)) . '.' . self::TYPES[$mime];
        $file->move($dir, $name);

        return 'uploads/' . $folder . '/' . $name;
    }

    public static function delete(?string $relPath): void
    {
        if ($relPath && str_starts_with($relPath, 'uploads/') && ! str_contains($relPath, '..') && is_file(FCPATH . $relPath)) {
            @unlink(FCPATH . $relPath);
        }
    }
}
