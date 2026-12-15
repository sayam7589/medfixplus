<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** 2.14.5 — ปุ่มสามขีดแสดงเฉพาะจอเล็ก + ใช้คำว่า "แดชบอร์ด" แทน "หน้าหลัก" ทั้งระบบ
 *  2.14.6 — ปุ่มแดชบอร์ดบนแถบบนมีไอคอน + สีหลัก และเป็น active เมื่ออยู่หน้าแดชบอร์ด */
class NavbarDashboardLabelTest extends TestCase
{
    use MedfixDatabase;

    public function test_hamburger_only_on_small_screens_and_dashboard_label(): void
    {
        $this->setUpMedfixDatabase();
        $this->makeDepartment('AAA');
        $sa = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);

        foreach (['/dashboard', '/inventorys_index', '/network_diagrams', '/inventory_duplicates', '/projects_index'] as $url) {
            $html = $this->actingAs($sa)->get($url)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('#<li class="nav-item d-lg-none">\s*<a class="nav-link" data-widget="pushmenu"#', $html, $url);
            $this->assertStringNotContainsString('หน้าหลัก', $html, $url);
            $this->assertMatchesRegularExpression('#<a href="/dashboard" class="nav-link mf-nav-home[^"]*"[^>]*><i\s+class="fas fa-tachometer-alt"[^>]*></i><span>แดชบอร์ด</span></a>#', $html, $url);
            $isDash = $url === '/dashboard';
            $this->assertSame($isDash, str_contains($html, 'mf-nav-home is-active'), $url);
            $this->assertSame($isDash, str_contains($html, 'aria-current="page"'), $url);
        }
    }

    public function test_no_view_uses_old_label(): void
    {
        $hits = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if ($f->isFile() && str_contains((string) file_get_contents($f->getPathname()), 'หน้าหลัก')) {
                $hits[] = $f->getPathname();
            }
        }
        $this->assertSame([], $hits);
    }
}
