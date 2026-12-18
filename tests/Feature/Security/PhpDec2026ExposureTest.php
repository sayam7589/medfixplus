<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

/**
 * โมมองกะ — PHP security release 17 ธ.ค. 2569 (5 ช่องโหว่วิกฤต)
 * ฝั่งโค้ดของ MEDFIX+ ต้องไม่เข้าเงื่อนไขของช่องโหว่ที่แอปคุมได้ ส่วนที่ขึ้นกับเซิร์ฟเวอร์ตรวจด้วย scripts/php-security-check.sh
 */
class PhpDec2026ExposureTest extends TestCase
{
    /** CVE-2026-151070: SQL injection เกิดเฉพาะการเชื่อมต่อ gb18030 + emulated prepares */
    public function test_mysql_connection_is_utf8mb4_with_native_prepares(): void
    {
        $mysql = require base_path('config/database.php');
        $mysql = $mysql['connections']['mysql'];
        $this->assertSame('utf8mb4', $mysql['charset']);
        $this->assertStringStartsWith('utf8mb4_', $mysql['collation']);
        $this->assertArrayNotHasKey(\PDO::ATTR_EMULATE_PREPARES, $mysql['options'] ?? [], 'ห้ามเปิด emulated prepares');

        $connector = file_get_contents(base_path('vendor/laravel/framework/src/Illuminate/Database/Connectors/Connector.php'));
        $this->assertMatchesRegularExpression('/PDO::ATTR_EMULATE_PREPARES\s*=>\s*false/', $connector, 'Laravel ปิด emulated prepares เป็นค่าเริ่มต้น');
    }

    /** CVE-2026-128988: command injection ผ่าน escapeshellcmd()/mail() เมื่อ locale หลายไบต์ */
    public function test_app_code_never_calls_shell_escaping_or_mail_directly(): void
    {
        $hits = [];
        foreach (['app', 'routes', 'config', 'resources/views'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir), \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (!str_ends_with($f->getFilename(), '.php')) {
                    continue;
                }
                $src = file_get_contents($f->getPathname());
                if (preg_match('/\b(escapeshellcmd|shell_exec|passthru|popen|proc_open)\s*\(|(?<![\w>:$])(mail|exec|system)\s*\(/', $src, $m)) {
                    $hits[] = str_replace(base_path() . '/', '', $f->getPathname()) . ': ' . $m[0];
                }
            }
        }
        $this->assertSame([], $hits, 'เจอการเรียกคำสั่ง shell/mail() ในโค้ดของระบบ');
    }

    public function test_server_check_script_is_read_only_and_never_reads_env(): void
    {
        $path = base_path('scripts/php-security-check.sh');
        $this->assertFileExists($path);
        $src = file_get_contents($path);
        foreach (['CVE-2026-151070', 'CVE-2026-128988', 'CVE-2026-151113', 'CVE-2026-150630', 'CVE-2026-150691'] as $cve) {
            $this->assertStringContainsString($cve, $src);
        }
        // ไม่มีคำสั่งที่เปลี่ยนเครื่อง (ข้อความแนะนำในเครื่องหมายคำพูดไม่นับ)
        $code = preg_replace('/"[^"\n]*"|\'[^\'\n]*\'|#.*$/m', '', $src);
        $this->assertDoesNotMatchRegularExpression('/\b(systemctl\s+(restart|stop|start|reload)|apt(-get)?\s+(install|upgrade|remove)|rm\s+-|sed\s+-i|tee\s|chmod|chown)\b/', $code);
        $this->assertDoesNotMatchRegularExpression('/(cat|source|\.)\s+[^\n]*\.env\b/', $code, 'ห้ามอ่าน .env');
    }
}
