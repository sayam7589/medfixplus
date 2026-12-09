<?php

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.12.4 — production อยู่หลัง Cloudflare: ผู้ใช้ใช้ https แต่เซิร์ฟเวอร์ได้รับเป็น http
 * เดิมลิงก์/ฟอร์มที่ Laravel สร้างเป็น http:// → ปุ่ม "ทดลองนำเข้า" ขึ้นเตือนไม่ปลอดภัย แล้ว 419 PAGE EXPIRED
 */
class HttpsLinksTest extends TestCase
{
    use MedfixDatabase;

    private function absoluteHttp(string $html): array
    {
        preg_match_all('#(?:href|action|formaction|src)="(http://[^"]+)"#', $html, $m);

        return $m[1];
    }

    public function test_links_and_forms_are_https_behind_cloudflare(): void
    {
        $this->makeDepartment('SV');
        $super = $this->makeUser(['user', 'admin', 'superadmin', 'SV']);

        foreach ([['X-Forwarded-Proto' => 'https'], ['CF-Visitor' => '{"scheme":"https"}']] as $headers) {
            foreach (['/inventorys_index', '/dashboard', '/inventory_import', '/projects/create'] as $url) {
                $html = $this->actingAs($super)->withHeaders($headers)->get($url)->assertOk()->getContent();
                $this->assertSame([], $this->absoluteHttp($html), "$url: ไม่มีลิงก์/ฟอร์ม http:// เมื่อผู้ใช้มาทาง https (" . key($headers) . ')');
                $this->assertTrue(Str::contains($html, 'https://localhost/'), "$url: ลิงก์เป็น https");
            }
        }
        // login (ยังไม่เข้าสู่ระบบ) — deploy.sh ใช้หน้านี้ตรวจหลัง deploy
        $html = $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/login')->assertOk()->getContent();
        $this->assertSame([], $this->absoluteHttp($html));
    }

    public function test_plain_http_dev_still_uses_http(): void
    {
        $this->makeDepartment('SV');
        $html = $this->actingAs($this->makeUser(['user', 'admin', 'SV']))->get('/dashboard')->assertOk()->getContent();
        $this->assertStringContainsString('http://localhost/', $html, 'เครื่อง dev ไม่มี proxy ยังเป็น http ตามเดิม');
    }
}
