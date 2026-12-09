<?php

namespace App\Console\Commands;

use App\Support\AppVersion;
use Illuminate\Console\Command;

/**
 * php artisan medfix:version            → แสดงเวอร์ชัน/commit/โหมดของระบบที่รันอยู่ (ไม่แสดงค่าลับใน .env)
 * php artisan medfix:version --record=X  → บันทึก commit X ว่า deploy แล้ว (scripts/deploy.sh เรียกตอนจบ)
 * php artisan medfix:version --field=url → ค่าเดียว ให้สคริปต์อ่าน (version | url)
 */
class MedfixVersion extends Command
{
    protected $signature = 'medfix:version
        {--record= : commit ที่เพิ่ง deploy (hex 7–40 ตัว)}
        {--field= : พิมพ์ค่าเดียวสำหรับสคริปต์: version | url}';

    protected $description = 'แสดงเวอร์ชัน MEDFIX+ ที่รันอยู่ หรือบันทึก commit หลัง deploy';

    public function handle(): int
    {
        if (($field = $this->option('field')) !== null) {
            $value = match ($field) {
                'version' => AppVersion::version(),
                'url' => rtrim((string) config('app.url'), '/'),
                default => null,
            };
            if ($value === null) {
                $this->error('field ที่รองรับ: version, url');

                return self::FAILURE;
            }
            $this->line($value);

            return self::SUCCESS;
        }

        if (($commit = $this->option('record')) !== null) {
            if (! preg_match('/^[0-9a-f]{7,40}$/', $commit)) {
                $this->error('commit ต้องเป็นเลขฐาน 16 ยาว 7–40 ตัว');

                return self::FAILURE;
            }
            AppVersion::write($commit);
            $this->info('บันทึกการ deploy แล้ว: ' . AppVersion::version() . ' (' . substr($commit, 0, 7) . ')');
        }

        $debug = (bool) config('app.debug');
        $this->table(['รายการ', 'ค่า'], [
            ['เวอร์ชัน', AppVersion::version()],
            ['commit ที่ deploy', AppVersion::commit() ?? '-'],
            ['deploy เมื่อ', AppVersion::record()['deployed_at'] ?? '-'],
            ['APP_ENV', (string) config('app.env')],
            ['APP_DEBUG', $debug ? 'เปิด (ควรปิดบน production)' : 'ปิด'],
            ['APP_URL', (string) config('app.url')],
        ]);

        return self::SUCCESS;
    }
}
