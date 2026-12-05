<?php

namespace App\Libraries;

/**
 * PDPA: การซ่อนเลขประจำตัว 13 หลัก การถอดรหัส AES-256 และ Audit Log
 */
class Pdpa
{
    public static function user(): ?array
    {
        return session()->get('user');
    }

    public static function role(): string
    {
        return self::user()['role'] ?? 'executive_viewer';
    }

    /** ผู้ใช้ภาคสนาม/ผู้บริหาร เห็นแบบซ่อนหลักแรกด้วยเสมอ */
    public static function displayCid(string $maskedCid): string
    {
        if (in_array(self::role(), ['super_admin', 'registrar_analyst'], true)) {
            return $maskedCid;
        }

        return 'X' . substr($maskedCid, 1);
    }

    public static function canReveal(array $resident): bool
    {
        $u = self::user();
        if (! $u) {
            return false;
        }
        if ($u['role'] === 'super_admin') {
            return true;
        }
        if ($u['role'] === 'registrar_analyst') {
            // เห็นเลขเต็มเฉพาะเคสในหมู่บ้านที่รับผิดชอบ (assigned_moo = NULL คือรับผิดชอบทุกหมู่)
            return $u['assigned_moo'] === null || (int) $u['assigned_moo'] === (int) ($resident['moo_no'] ?? 0);
        }

        return false;
    }

    public static function encryptCid(string $plain): string
    {
        return service('encrypter')->encrypt($plain);
    }

    public static function decryptCid(?string $cipher): ?string
    {
        if ($cipher === null || $cipher === '') {
            return null;
        }
        try {
            return service('encrypter')->decrypt($cipher);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function audit(string $action, ?string $sampleCode = null): void
    {
        $req = service('request');
        db_connect()->table('pdpa_audit_logs')->insert([
            'user_id'            => self::user()['id'] ?? null,
            'action_type'        => $action,
            'target_sample_code' => $sampleCode,
            'ip_address'         => $req->getIPAddress(),
            'user_agent'         => mb_substr((string) $req->getUserAgent(), 0, 250),
        ]);
    }
}
