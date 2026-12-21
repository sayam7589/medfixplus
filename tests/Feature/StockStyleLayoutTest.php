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
        // 2.15.5: ไม่มีช่องค้นหาเมนู · ชื่อระบบมีคำอธิบายใต้ชื่อ · ปุ่มรวมเมนูมีหมวดตั้งค่าระบบสำหรับ superadmin
        $this->assertStringNotContainsString('data-widget="sidebar-search"', $html);
        $this->assertStringContainsString('<small class="mf-brand-tag">ครุภัณฑ์สายสื่อสาร<br>กรมแพทย์ทหารอากาศ</small>', $html);
        $this->assertStringContainsString('<div class="mf-apps-head">ตั้งค่าระบบ</div>', $html);
        $this->assertSame(0, preg_match('#class="mf-app-ic is-#', $html), '2.15.6: ไอคอนในปุ่มรวมเมนูสีเดียวกัน ไม่แยกสีตามเมนู');
        $side = substr($html, strpos($html, '<aside class="main-sidebar'));
        $this->assertLessThan(strpos($side, 'รายการแจ้งซ่อม'), strpos($side, '<p>แดชบอร์ด</p>'), 'แดชบอร์ดเป็นเมนูแรกของเมนูซ้าย');
    }

    public function test_user_without_superadmin_does_not_see_settings_section(): void
    {
        $this->setUpMedfixDatabase();
        $this->makeDepartment('BBB');
        $u = $this->makeUser(['user', 'admin', 'BBB']);
        $html = $this->actingAs($u)->get('/inventorys_index')->assertOk()->getContent();
        $this->assertStringNotContainsString('<li class="nav-header">ตั้งค่าระบบ</li>', $html);
        $this->assertStringNotContainsString('<div class="mf-apps-head">ตั้งค่าระบบ</div>', $html, 'admin ไม่เห็นเมนูตั้งค่าในปุ่มรวมเมนู');
        $this->assertStringContainsString('<span class="mf-app-label">ผังเครือข่าย</span>', $html);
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
        // 2.15.5: การ์ดข้อมูลสินทรัพย์แบ่ง 6 หมวด ส่วนการ์ดผู้ถือครองยังเป็นตาราง 3 คอลัมน์
        $this->assertSame(1, substr_count($html, 'class="card-body mf-form-sections"'));
        $this->assertSame(6, preg_match_all('#<fieldset class="mf-fset" id="fsec-[1-6]">#', $html));
        $this->assertSame(1, substr_count($html, 'class="card-body mf-form-grid"'));
        $this->assertSame(2, substr_count($html, 'class="mf-sec-ic"'));
        $this->assertStringContainsString('<a href="/inventorys_index" class="btn btn-default btn-sm mf-hero-back">', $html);
        $this->assertStringNotContainsString('<h1>ผู้ถือครอง</h1>', $html);
        $this->assertLessThan(strpos($html, '<i class="fas fa-save mr-1"></i> บันทึก'), strpos($html, 'ล้างฟอร์ม</button>'), 'ล้างฟอร์มอยู่ซ้าย บันทึกอยู่ขวา');

        $this->assertStringContainsString('mf-hero-back', $this->actingAs($u)->get('/projects_create')->assertOk()->getContent());
        $this->assertStringContainsString('mf-hero-back', $this->actingAs($u)->get('/network_diagrams/create')->assertOk()->getContent());
    }

    /** 2.15.1 — ธีม: select2 ลูกศรอยู่ในกล่อง · ช่องเพิ่มแบบแถวเดียวขนาดเท่าช่องอื่น */
    public function test_theme_has_select2_and_add_row_fixes(): void
    {
        $css = public_path('css/medfix-theme.css');
        if (! is_file($css)) {
            $this->markTestSkipped('ไม่มีไฟล์ธีมในชุดนี้');
        }
        $s = file_get_contents($css);
        $this->assertStringContainsString('.select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow b { display: none !important; }', $s);
        $this->assertStringContainsString('.mf-add-row .form-control', $s);
    }

    /** 2.15.1 — หน้ายี่ห้อ: ช่องเพิ่มขนาดปกติ · หน้าต่างแก้ไขมีหัวเรื่องและปุ่มบันทึกชัด */
    public function test_master_data_pages_have_clear_add_row_and_edit_modal(): void
    {
        $u = $this->admin();
        foreach (['/inventory_brands_create' => 'แก้ไขยี่ห้อ', '/problem_issue_create' => null, '/problem_solving_create' => null] as $url => $title) {
            $html = $this->actingAs($u)->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('class="input-group mf-add-row"', $html, $url);
            $this->assertStringNotContainsString('input-group-sm', $html, $url);
            if ($title) {
                $this->assertStringContainsString('<h5 class="modal-title"><i class="fas fa-pen mr-2 text-muted"></i>' . $title . '</h5>', $html);
                $this->assertStringContainsString('บันทึกการแก้ไข</button>', $html);
            }
        }
    }

    /** 2.15.2 — ภาพหน้าเข้าสู่ระบบแบบ 3 มิติ · 2.15.13 วาดใหม่เป็นอุปกรณ์สื่อสาร (วิทยุมือถือเอียงแยกจากเสาสัญญาณ) */
    public function test_login_illustration_is_3d_with_clipboard_apart(): void
    {
        $this->setUpMedfixDatabase();
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('<filter id="mffDrop"', $html);
        $this->assertStringContainsString('<g transform="translate(34 168) rotate(-8)" filter="url(#mffDrop)">', $html);
        $this->assertSame(1, substr_count($html, 'class="mf-scene"'));
    }

    /** 2.15.3 — หน้าเข้าสู่ระบบ: ภาพอยู่ซ้าย ฟอร์มอยู่ขวา แต่ใน HTML ฟอร์มยังมาก่อน (กด Tab เข้าช่องอีเมลก่อน) */
    public function test_login_brand_left_form_right_but_form_first_in_tab_order(): void
    {
        $this->setUpMedfixDatabase();
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, '<aside class="mf-auth-brand"'), strpos($html, 'id="loginForm"'));

        $css = public_path('css/medfix-theme.css');
        if (! is_file($css)) {
            $this->markTestSkipped('ไม่มีไฟล์ธีมในชุดนี้');
        }
        $this->assertStringContainsString('grid-template-areas: "brand form";', file_get_contents($css));
    }

    /** 2.15.4 — ช่องรหัส OTP เป็น 6 ช่อง ช่องละหลัก แต่ยังส่งค่าเป็น input ช่องเดียว name="otp" (วาง/เติมอัตโนมัติได้) */
    public function test_otp_page_shows_six_digit_cells_over_one_real_input(): void
    {
        $this->setUpMedfixDatabase();
        \Illuminate\Support\Facades\Http::fake(['otp.rtaf.mi.th/*' => \Illuminate\Support\Facades\Http::response([
            'token' => 'fake-rtaf-token', 'user' => 'demo.user', 'rank' => 'น.ท.', 'fname' => 'ตัวอย่าง', 'lname' => 'ทดสอบ', 'user_position' => 'นายทหาร',
        ], 200)]);
        $this->post('/login', ['username' => 'demo.user', 'password' => 'fake-Passw0rd!'])->assertRedirect(route('otp.show'));

        $html = $this->get('/login/otp')->assertOk()->getContent();
        $this->assertSame(6, substr_count($html, '<span class="mf-otp-cell"></span>'));
        $this->assertSame(1, substr_count($html, 'name="otp"'));
        $this->assertMatchesRegularExpression('#<input type="text" id="otp" name="otp" class="otp-input mf-otp-real"\s+inputmode="numeric" pattern="\[0-9 \]\{6,7\}" autocomplete="one-time-code"#', $html);
        $this->assertStringNotContainsString('placeholder="••••••"', $html);
    }

    /** 2.15.7 — ฟอร์มแบบ E: สารบัญ 7 หมวดชี้ไปที่หมวดจริง + แถบความคืบหน้า ทั้งหน้าเพิ่มและหน้าแก้ไข */
    public function test_asset_forms_have_section_nav_with_progress(): void
    {
        $this->setUpMedfixDatabase();
        $d = $this->makeDepartment('AAA');
        $u = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
        $inv = $this->makeInventory($d, ['inv_name' => 'PC-NAV-01']);

        foreach (['/inventorys_create', route('inventorys.edit', $inv->id, false)] as $url) {
            $html = $this->actingAs($u)->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<aside class="mf-fnav" id="fNav"'), $url);
            for ($i = 1; $i <= 7; $i++) {
                $this->assertStringContainsString('href="#fsec-' . $i . '"', $html, "$url nav $i");
                $this->assertSame(1, substr_count($html, 'id="fsec-' . $i . '"'), "$url section $i");
            }
            $this->assertStringContainsString('id="fNavBar"', $html);
            $this->assertLessThan(strpos($html, 'id="fsec-1"'), strpos($html, 'id="fNav"'), 'สารบัญอยู่ก่อนฟอร์ม');
            $this->assertStringContainsString('<div class="mf-fgrid is-3">', $html, 'หมวดซอฟต์แวร์คง 3 คอลัมน์');
            // 2.15.8: ปุ่มล้างฟอร์มเดิมไม่ยิง event → สารบัญต้องตรวจใหม่หลังคลิก/รีเซ็ต
            $this->assertStringContainsString("form.addEventListener('reset'", $html, 'ตัวนับรีเฟรชหลังล้างฟอร์ม');
        }
    }

    /** 2.15.16 — popup ยืนยัน (เช่น ออกจากระบบ): ปุ่ม "ยกเลิก" กับปุ่มยืนยันสูงเท่ากัน ไม่มีวงเงาเทาตอนเปิด วงโฟกัสแสดงเฉพาะตอนกด Tab */
    public function test_swal_buttons_share_size_border_and_focus_ring(): void
    {
        $css = public_path('css/medfix-theme.css');
        if (! is_file($css)) {
            $this->markTestSkipped('ไม่มีไฟล์ธีมในชุดนี้');
        }
        $css = file_get_contents($css);
        $this->assertMatchesRegularExpression('#\.swal2-actions \.swal2-styled \{[^}]*border: 1px solid transparent !important;[^}]*box-shadow: none !important;#', $css);
        $this->assertStringContainsString('.swal2-actions .swal2-styled:focus { box-shadow: none !important; outline: none !important; }', $css);
        $this->assertStringContainsString('.swal2-actions .swal2-styled:focus-visible { outline: 2px solid var(--mf-primary) !important;', $css);
    }
}
