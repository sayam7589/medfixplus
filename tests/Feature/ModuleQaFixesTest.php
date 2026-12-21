<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Inventory;
use App\Models\Inventory_brand;
use Tests\Concerns\MedfixDatabase;
use Tests\TestCase;

/**
 * 2.15.15 — แก้ 3 ข้อที่ไม่ผ่านจากรอบอุซางิเทสทุกโมดูลบน production (21 ธ.ค. 2569)
 *  1) หน้าดูบัญชีสินทรัพย์ไม่แสดงชื่อเครื่อง/ผู้ถือครอง/หน่วย และแสดงลิขสิทธิ์/สถานะเป็นเลข 1
 *  2) ฟอร์มเพิ่มจำเลขครุภัณฑ์/Serial ของเครื่องก่อน → บันทึกเครื่องเลขซ้ำได้โดยไม่รู้ตัว
 *  3) ยี่ห้อชื่อซ้ำบันทึกได้
 */
class ModuleQaFixesTest extends TestCase
{
    use MedfixDatabase;

    private Department $dep;
    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMedfixDatabase();
        $this->dep = $this->makeDepartment('AAA', ['gong' => 'กองทดสอบ', 'panag' => 'แผนกทดสอบ']);
        $this->admin = $this->makeUser(['user', 'admin', 'superadmin', 'AAA']);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'inv_name' => 'เครื่องใหม่', 'project_id' => (string) $this->makeProject(), 'inv_type' => '1', 'inv_brand' => '1',
            'inv_model' => 'รุ่นเดิม', 'inv_rtaf_serial' => 'RTAF-NEW-1', 'inv_serial_number' => 'SN-NEW-1', 'inv_mac_address' => '02:00:00:00:00:99',
            'inv_cpu' => 'Intel Core i5', 'rec_prefix' => '1', 'rec_fname' => 'สมชาย', 'rec_lname' => 'ใจดี',
            'rec_organize' => (string) $this->dep->id,
        ], $over);
    }

    private function alertTitle(): ?string
    {
        $cfg = session('alert.config');

        return $cfg ? (json_decode($cfg, true)['title'] ?? null) : null;
    }

    public function test_view_page_shows_name_holder_unit_and_words_instead_of_1(): void
    {
        $inv = $this->makeInventory($this->dep, [
            'inv_name' => 'PC-ห้องตรวจ-01', 'rec_prefix' => 1, 'rec_fname' => 'สมหญิง', 'rec_lname' => 'รักงาน', 'rec_org_tel' => '2-1234',
            'inv_os_copyright' => 1, 'inv_msoffice_copyright' => 0, 'inv_antivirus_copyright' => null, 'inv_status' => 1,
        ]);
        $html = $this->actingAs($this->admin)->get("/inventorys/{$inv->id}")->assertOk()->getContent();
        $this->assertStringContainsString('id="mfInvWho"', $html);
        $this->assertStringContainsString('PC-ห้องตรวจ-01', $html);
        $this->assertStringContainsString('สมหญิง รักงาน', $html);
        $this->assertStringContainsString('กองทดสอบ แผนกทดสอบ', $html);
        $this->assertStringContainsString('โทร 2-1234', $html);
        foreach (['ลิขสิทธิ์ OS</label>' => 'มี', 'ลิขสิทธิ์ MS Office</label>' => 'ไม่มี', 'ลิขสิทธิ์โปรแกรมป้องกันไวรัส</label>' => 'ไม่ระบุ', 'สถานะ</label>' => 'ใช้งาน'] as $label => $word) {
            $this->assertMatchesRegularExpression('#' . preg_quote($label, '#') . '\s*<p>' . $word . '</p>#u', $html, $label);
        }
    }

    public function test_create_form_does_not_remember_per_device_numbers(): void
    {
        $this->actingAs($this->admin)->post('/inventorys', $this->payload())->assertRedirect(route('inventorys.create'));
        $html = $this->actingAs($this->admin)->get('/inventorys_create')->getContent();
        $this->assertStringNotContainsString('RTAF-NEW-1', $html);
        $this->assertStringNotContainsString('SN-NEW-1', $html);
        $this->assertStringNotContainsString('02:00:00:00:00:99', $html);
        $this->assertStringContainsString('value="รุ่นเดิม"', $html, 'ช่องทั่วไปยังจำไว้ช่วยกรอกเครื่องรุ่นเดียวกัน');
    }

    public function test_saving_duplicate_numbers_warns_but_unique_numbers_do_not(): void
    {
        $this->actingAs($this->admin)->post('/inventorys', $this->payload());
        $this->assertSame('เพิ่มข้อมูลเรียบร้อยแล้ว', $this->alertTitle(), 'เลขไม่ซ้ำ ไม่เตือน');

        $this->actingAs($this->admin)->post('/inventorys', $this->payload(['inv_name' => 'เครื่องเลขซ้ำ']));
        $this->assertSame(2, Inventory::where('inv_rtaf_serial', 'RTAF-NEW-1')->count(), 'ไม่บล็อก แต่เตือน');
        $this->assertStringContainsString('แต่พบเลขซ้ำ', (string) $this->alertTitle());

        $this->actingAs($this->admin)->post('/inventorys', $this->payload(['inv_rtaf_serial' => '-', 'inv_serial_number' => 'ไม่มี']));
        $this->actingAs($this->admin)->post('/inventorys', $this->payload(['inv_rtaf_serial' => '-', 'inv_serial_number' => 'ไม่มี']));
        $this->assertSame('เพิ่มข้อมูลเรียบร้อยแล้ว', $this->alertTitle(), 'ค่าว่างแบบ "-" / "ไม่มี" ไม่นับว่าซ้ำ');
    }

    public function test_missing_unit_says_choose_unit_not_blank_permission_message(): void
    {
        $this->actingAs($this->admin)->post('/inventorys', $this->payload(['rec_organize' => '']))->assertRedirect(route('inventorys.create'));
        $cfg = (string) session('alert.config');
        $this->assertStringContainsString('กรุณาเลือกหน่วยผู้ใช้', json_decode($cfg, true)['title'] ?? '');
    }

    public function test_brand_names_must_be_unique_ignoring_case_and_spaces(): void
    {
        $this->actingAs($this->admin)->post('/inventory_brands', ['brand' => 'QA Brand'])->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post('/inventory_brands', ['brand' => '  qa brand '])->assertSessionHasErrors('brand');
        $this->assertSame(1, Inventory_brand::whereRaw('LOWER(brand_name) = ?', ['qa brand'])->count());

        $b = Inventory_brand::where('brand_name', 'QA Brand')->first();
        $this->actingAs($this->admin)->put("/inventory_brands_update/{$b->id}", ['brand' => 'QA Brand'])->assertSessionHasNoErrors();
        $other = Inventory_brand::create(['brand_name' => 'Other']);
        $this->actingAs($this->admin)->put("/inventory_brands_update/{$other->id}", ['brand' => 'qa BRAND'])->assertSessionHasErrors('brand');
        $this->assertSame('Other', $other->fresh()->brand_name);
    }
}
