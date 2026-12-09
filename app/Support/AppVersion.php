<?php

namespace App\Support;

/**
 * เวอร์ชันที่กำลังรันอยู่ (2.12.0)
 * - version: จาก config/medfix.php (อยู่ในโค้ด)
 * - commit / deployed_at: scripts/deploy.sh บันทึกไว้ใน storage/app/deployed.json หลัง deploy สำเร็จ
 *   (ไม่อ่าน .git ตอนรับ request — เร็วและไม่พึ่งสิทธิ์อ่านโฟลเดอร์ .git ของ www-data)
 */
class AppVersion
{
    public const RECORD = 'deployed.json';

    public static function version(): string
    {
        return (string) config('medfix.version', '0.0.0');
    }

    /** @return array{commit?: string, deployed_at?: string} */
    public static function record(): array
    {
        $file = storage_path('app/' . self::RECORD);
        if (! is_file($file)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($file), true);

        return is_array($data) ? array_intersect_key($data, array_flip(['commit', 'deployed_at'])) : [];
    }

    public static function commit(): ?string
    {
        $c = self::record()['commit'] ?? null;

        return is_string($c) && preg_match('/^[0-9a-f]{7,40}$/', $c) ? substr($c, 0, 7) : null;
    }

    public static function write(string $commit): void
    {
        file_put_contents(storage_path('app/' . self::RECORD), json_encode([
            'version' => self::version(),
            'commit' => $commit,
            'deployed_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT) . "\n");
    }
}
