<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/** โมมองกะ — งานสำรองฐานข้อมูลอัตโนมัติต้องยังอยู่ในตารางเวลา (ย้ายจากเซิร์ฟเวอร์เข้า repo 2026-12-08) */
class BackupScheduleTest extends TestCase
{
    public function test_weekly_db_backup_and_clean_are_scheduled(): void
    {
        $events = collect(app(Schedule::class)->events())->map(fn ($e) => [$e->command, $e->expression, $e->timezone]);
        $find = fn (string $cmd) => $events->first(fn ($e) => str_contains((string) $e[0], $cmd));

        $this->assertNotNull($run = $find('backup:run --only-db'));
        $this->assertSame(['0 2 * * 5', 'Asia/Bangkok'], [$run[1], $run[2]]);
        $this->assertNotNull($clean = $find('backup:clean'));
        $this->assertSame('15 2 * * 5', $clean[1]);
        $this->assertTrue(class_exists(\Spatie\Backup\BackupServiceProvider::class));
    }
}
