<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        // สำรองฐานข้อมูลอัตโนมัติ (spatie/laravel-backup) — ตั้งไว้บนเซิร์ฟเวอร์เดิม นำเข้า repo 2026-12-08
        // ค่าปลายทาง/การแจ้งเตือนอยู่ใน config/backup.php บนเซิร์ฟเวอร์ · ต้องมี cron: * * * * * php artisan schedule:run
        $schedule->command('backup:run --only-db')
            ->timezone('Asia/Bangkok')
            ->fridays()
            ->at('02:00')
            ->onOneServer();

        $schedule->command('backup:clean')
            ->timezone('Asia/Bangkok')
            ->fridays()
            ->at('02:15')
            ->onOneServer();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
