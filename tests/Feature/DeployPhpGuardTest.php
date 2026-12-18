<?php

namespace Tests\Feature;

use Tests\TestCase;

/** 2.15.12 — deploy.sh ต้องตรวจเวอร์ชัน PHP ก่อนดึงโค้ด (โค้ด Laravel 13 ต้องใช้ PHP 8.3) */
class DeployPhpGuardTest extends TestCase
{
    public function test_deploy_checks_php_version_before_pulling_code(): void
    {
        $sh = file_get_contents(base_path('scripts/deploy.sh'));
        $guard = strpos($sh, 'step "1.5) ตรวจเวอร์ชัน PHP ก่อนดึงโค้ด"');
        $this->assertNotFalse($guard);
        $this->assertLessThan(strpos($sh, 'git pull --ff-only'), $guard, 'ต้องตรวจก่อน git pull');
        $this->assertLessThan(strpos($sh, 'php artisan backup:run'), $guard, 'ต้องตรวจก่อนสำรอง (หยุดเร็ว)');
        $this->assertStringContainsString('git fetch', substr($sh, $guard, 2000));
        $this->assertStringContainsString('composer.json', substr($sh, $guard, 2000));
    }

    public function test_deploy_reloads_php_fpm_after_package_change(): void
    {
        $sh = file_get_contents(base_path('scripts/deploy.sh'));
        $this->assertMatchesRegularExpression('/systemctl reload "\$svc"/', $sh);
        $this->assertStringNotContainsString('systemctl restart', $sh, 'ใช้ reload ไม่ตัด request');
    }

    public function test_upgrade_runbook_exists(): void
    {
        $doc = file_get_contents(base_path('docs/upgrade-php83-laravel13.md'));
        foreach (['php-security-check.sh', 'php8.3-fpm', 'update-alternatives', 'upgrade/laravel13', 'ย้อนกลับ'] as $s) {
            $this->assertStringContainsString($s, $doc);
        }
    }
}
