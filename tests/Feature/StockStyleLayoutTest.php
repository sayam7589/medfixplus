<?php

namespace Tests\Feature;

use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/** 2.15.0 — หน้าตาแนวเดียวกับ Stock Service: แถบบนลอย + คำทักทาย · เมนูแบ่งหมวด · ปุ่มไอคอนวงกลม · ฟอร์มมีหัวหมวด/3 คอลัมน์/ปุ่มกลับ */
class StockStyleLayoutTest extends TestCase
{
    use MedfixDatabase;

    private function admin()
    {
        $this->setUpMedfixDatabase();
        $d = $this->makeDepartment('AAA');
        $u = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
        $this->makeInventory($d, ['inv_name' => 'PC-STYLE-01', 'inv_rtaf_serial' => '7021-35-845-9999']);

        return $u;
    }

    public function test_top_bar_greets_and_sidebar_has_sections(): void
    {
        $html = $this->actingAs($this->admin())->get('/inventorys_index')->assertOk()->getContent();

        $this->assertStringContainsString('class="main-header navbar navbar-expand navbar-white navbar-light mf-topbar"', $html);
        $this->assertMatchesRegularExpression('#<b>สวัสดีตอน(เช้า|บ่าย|เย็น)</b>#u', $html);
        $this->assertMatchesRegularExpression('#<span data-mf-clock>\d{2}:\d{2}</span>#', $html);
        $this->assertStringContainsString('class="mf-avatar"', $html);
        foreach (['เมนู', 'ข้อมูลสินทรัพย์', 'ตั้งค่าระบบ', 'อื่น ๆ'] as $h) {
            $this->assertStringContainsString('<li class="nav-header">' . $h . '</li>', $html, $h);
        }
        $this->assertStringNotContainsString('class="user-panel', $html, 'ชื่อผู้ใช้ย้ายไปไว้บนแถบบน');
        $this->assertLessThan(strpos($html, 'รายการแจ้งซ่อม'), strpos($html, '<p>แดชบอร์ด</p>'), 'แดชบอร์ดเป็นเมนูแรก');
    }

    public function test_user_without_superadmin_does_not_see_settings_section(): void
    {
        $this->setUpMedfixDatabase();
        $this->makeDepartment('BBB');
        $u = $this->makeUser(['user', 'admin', 'BBB']);
        $html = $this->actingAs($u)->get('/inventorys_index')->assertOk()->getContent();
        $this->assertStringNotContainsString('<li class="nav-header">ตั้งค่าระบบ</li>', $html);
    }

    public function test_asset_list_uses_round_icon_actions_and_code_pill(): void
    {
        $html = $this->actingAs($this->admin())->get('/inventorys_index')->assertOk()->getContent();

        $this->assertStringContainsString('<span class="mf-idpill">7021-35-845-9999</span>', $html);
        foreach (['ดู PC-STYLE-01', 'ตรวจสอบ/แก้ไข PC-STYLE-01', 'QR ของ PC-STYLE-01', 'ลบ PC-STYLE-01'] as $label) {
            $this->assertMatchesRegularExpression('#class="mf-ibtn[^"]*"[^>]*aria-label="' . preg_quote($label, '#') . '"#u', $html, $label);
        }
        $this->assertMatchesRegularExpression('#class="mf-ibtn is-danger delete-btn" data-confirm-delete="true"#', $html, 'ปุ่มลบยังถามยืนยัน');
    }

    public function test_forms_have_section_heads_grid_and_back_button(): void
    {
        $u = $this->admin();
        $html = $this->actingAs($u)->get('/inventorys_create')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'class="card-body mf-form-grid"'));
        $this->assertSame(2, substr_count($html, 'class="mf-sec-ic"'));
        $this->assertStringContainsString('<a href="/inventorys_index" class="btn btn-default btn-sm mf-hero-back">', $html);
        $this->assertStringNotContainsString('<h1>ผู้ถือครอง</h1>', $html);
        $this->assertLessThan(strpos($html, '<i class="fas fa-save mr-1"></i> บันทึก'), strpos($html, 'ล้างฟอร์ม</button>'), 'ล้างฟอร์มอยู่ซ้าย บันทึกอยู่ขวา');

        $this->assertStringContainsString('mf-hero-back', $this->actingAs($u)->get('/projects_create')->assertOk()->getContent());
        $this->assertStringContainsString('mf-hero-back', $this->actingAs($u)->get('/network_diagrams/create')->assertOk()->getContent());
    }
}
