<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * บัญชีจำลองสำหรับทดสอบบน production (2.12.5)
 *
 * - สร้าง/ลบด้วย `php artisan medfix:qa setup|status|teardown` บนเซิร์ฟเวอร์เท่านั้น
 * - ไม่มีรหัสผ่าน และเข้าสู่ระบบตรง ๆ ไม่ได้ (AuthController กันชื่อขึ้นต้น qa-test-)
 * - ใช้ได้ทางเดียว: superadmin ที่ล็อกอินจริงกด "สวมสิทธิ์" (QaImpersonateController)
 * - ต้องครบทั้ง 2 เงื่อนไขถึงจะนับเป็นบัญชี QA: ชื่อขึ้นต้น qa-test- และมี role qa-account
 */
class QaAccounts
{
    public const PREFIX = 'qa-test-';
    public const MARKER_ROLE = 'qa-account';
    public const SESSION_KEY = 'qa_impersonator';

    /** หน่วยทดสอบ (short_name => ชื่อกอง) — แยกจากข้อมูลจริงทั้งหมด */
    public const UNITS = [
        'QATESTA' => 'QA-TEST หน่วยทดสอบ A',
        'QATESTB' => 'QA-TEST หน่วยทดสอบ B',
    ];

    /** username => [คำอธิบาย, roles] */
    public const ACCOUNTS = [
        'qa-test-admin-a' => ['admin หน่วย QA-A', ['user', 'admin', 'QATESTA']],
        'qa-test-admin-b' => ['admin หน่วย QA-B', ['user', 'admin', 'QATESTB']],
        'qa-test-user-a'  => ['user หน่วย QA-A', ['user', 'QATESTA']],
        'qa-test-user'    => ['user ทั่วไป (ไม่มีหน่วย)', ['user']],
        'qa-test-norole'  => ['ไม่มีสิทธิ์ใด ๆ', []],
    ];

    public static function enabled(): bool
    {
        return (bool) config('medfix.qa_impersonate', true);
    }

    public static function isReservedUsername(?string $username): bool
    {
        return str_starts_with(strtolower(trim((string) $username)), self::PREFIX);
    }

    public static function isQa(?User $user): bool
    {
        return $user !== null
            && self::isReservedUsername($user->username)
            && self::markerExists()
            && $user->hasRole(self::MARKER_ROLE);
    }

    public static function label(?User $user): string
    {
        return self::ACCOUNTS[$user?->username][0] ?? 'บัญชีทดสอบ';
    }

    /** บัญชี QA ที่สวมสิทธิ์ได้ตอนนี้ (ว่างถ้าปิดฟีเจอร์หรือยังไม่ได้ setup) */
    public static function accounts(): Collection
    {
        if (!self::enabled() || !self::markerExists()) {
            return collect();
        }

        return User::role(self::MARKER_ROLE)
            ->where('username', 'like', self::PREFIX . '%')
            ->orderBy('username')
            ->get();
    }

    public static function impersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    private static function markerExists(): bool
    {
        return Role::where('name', self::MARKER_ROLE)->where('guard_name', 'web')->exists();
    }
}
