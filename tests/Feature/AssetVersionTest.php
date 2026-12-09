<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.10.1 — หลัง deploy 2.10.0 หน้ารายการพังบน production เพราะได้ medfix-theme.css ตัวเก่าจาก cache
 * (Cloudflare + เบราว์เซอร์ max-age 4 ชม.) · ไฟล์ธีมต้องมี ?v=<เวลาแก้ไข> ทุกหน้า
 */
class AssetVersionTest extends TestCase
{
    use MedfixDatabase;

    private string $file;
    private bool $createdDir = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = public_path('css/medfix-theme.css');
        if (!is_dir(dirname($this->file))) {
            mkdir(dirname($this->file), 0777, true);
            $this->createdDir = true;
        }
        if (!is_file($this->file)) {
            file_put_contents($this->file, '/* test */');
            touch($this->file, 1765000000);
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdDir) {
            unlink($this->file);
            @rmdir(dirname($this->file));
            @rmdir(public_path());
        }
        parent::tearDown();
    }

    public function test_asset_v_appends_file_mtime(): void
    {
        $this->assertSame(asset('css/medfix-theme.css') . '?v=' . filemtime($this->file), asset_v('css/medfix-theme.css'));
        $this->assertSame(asset('css/nope.css'), asset_v('css/nope.css'), 'ไฟล์ไม่มี → ไม่ใส่เลข');
    }

    public function test_theme_css_is_versioned_on_pages(): void
    {
        $v = 'css/medfix-theme.css?v=' . filemtime($this->file);
        $this->get('/login')->assertSee($v, false);

        $dep = $this->makeDepartment('SV');
        $admin = $this->makeUser(['user', 'admin', 'SV']);
        $html = $this->actingAs($admin)->get('/inventorys_index')->assertOk()->getContent();
        $this->assertStringContainsString($v, $html);
        $this->assertStringContainsString('class="mf-page-hero-art" width="260" height="149"', $html, 'ภาพไม่ขยายเต็มจอแม้ CSS ไม่โหลด');
        $this->assertDoesNotMatchRegularExpression('#medfix-theme\.css"#', $html, 'ไม่มีลิงก์ธีมที่ไม่มีเลขเวอร์ชันหลงเหลือ');
    }
}
